//! `decide` — la recherche (cyberpunk E15/2.2) : pour une demande faite au siège qui cherche, l'action la plus essayée, et ce
//! que ses tirages ont donné à chacune. Aucun plan, aucune value : un tirage ne rend que l'issue de sa partie (ADR 0912).
//!
//! <a id="un-tirage"></a>
//! **Un tirage** est un [monde](super::Worlds), une [descente dans l'arbre](super::tree#la-descente), puis la partie jouée
//! jusqu'à sa fin par une action légale tirée au hasard, pour les deux sièges. Dans l'arbre, chaque siège choisit pour SON
//! résultat : l'adversaire imaginé cherche aussi, dans le monde tiré.
//!
//! <a id="le-hasard"></a>
//! **Tout son hasard vient de sa graine** : le monde de rang `n` par `world:{graine}:{n}`, les choix du tirage `n` par
//! `playout:{graine}:{n}`. Rien n'est lu ni consommé des sources de la partie, que l'entrée ne porte pas. La même entrée, les
//! mêmes réglages et la même graine rendent la même décision et les mêmes comptes.
//!
//! Le hasard d'un tirage est [`random_place`], celui du comportement `random` : une action légale, toutes de même chance. Il
//! ne se tire pas de l'état comme le sien, qui l'écrit et le hache à chaque réponse.
//!
//! <a id="sans-fin"></a>
//! **Un tirage qui ne finit pas** — le tour [`MAX_TURNS`] dépassé, où le moteur arrête une partie — ne donne la victoire à
//! personne : il compte pour une nulle, et [`Decision::unfinished`] dit combien. Toute autre interruption est un défaut du
//! moteur : elle remonte, jamais avalée.

use std::collections::HashMap;
use std::num::NonZeroU32;

use sha2::{Digest, Sha256};

use super::tree::{Count, Followed, ROOT, Tree};
use super::{SearchInput, Worlds, key};
use crate::cards::CardBook;
use crate::chance::{Chance, Randomizer, Xoshiro256StarStar};
use crate::policy::random_place;
use crate::referee::{Advanced, Guard, Referee, Unserved};
use crate::request::{LegalAction, Offer};
use crate::state::GameState;
use crate::turn;
use crate::view::{HiddenCards, mask};
use crate::whole_game::{Interrupted, MAX_TURNS};

/// La constante d'exploration par défaut (ADR 0913).
pub const EXPLORATION: f64 = std::f64::consts::SQRT_2;

/// Les réglages d'une recherche.
#[derive(Debug, Clone, Copy, PartialEq)]
pub struct SearchSettings {
    /// Le budget : combien de tirages, jamais un temps (ADR 0897).
    pub playouts: NonZeroU32,
    /// La constante [d'UCB1](super::tree#ucb1), un nombre fini d'au moins 0.
    pub exploration: f64,
}

impl SearchSettings {
    /// Ce budget, à la constante par défaut.
    pub fn of(playouts: NonZeroU32) -> SearchSettings {
        SearchSettings {
            playouts,
            exploration: EXPLORATION,
        }
    }
}

/// Ce que la recherche rend.
#[derive(Debug, Clone, PartialEq)]
pub struct Decision {
    /// Chaque action offerte, dans l'ordre de l'offre. La somme de leurs tirages est le budget ; zéro sans choix à faire. Celles
    /// que [la clef](super::key#les-exemplaires) réunit n'en font qu'une, dont la première porte tous les tirages, les autres zéro.
    pub tried: Vec<Tried>,
    /// La place dans `tried` de celle à jouer.
    pub chosen: usize,
    /// Combien de tirages [n'ont pas fini](self#sans-fin), comptés parmi les nulles.
    pub unfinished: u32,
}

/// Une action offerte, ses cartes cachées nommées par leur place ([`crate::view::Reading::unmask`] rend celle à jouer), et ce
/// que ses tirages ont donné au siège qui cherche.
#[derive(Debug, Clone, PartialEq)]
pub struct Tried {
    pub action: LegalAction,
    pub count: Count,
}

impl Decision {
    pub fn action(&self) -> &LegalAction {
        &self.tried[self.chosen].action
    }

    /// L'action la plus essayée ; à égalité, la première de l'offre.
    fn of(tried: Vec<Tried>, unfinished: u32) -> Decision {
        let most = tried.iter().map(|one| one.count.playouts()).max();
        let chosen = tried.iter().position(|one| Some(one.count.playouts()) == most);

        Decision {
            chosen: chosen.unwrap_or_default(),
            tried,
            unfinished,
        }
    }
}

/// Décide la demande ouverte au siège qui cherche. Une seule action offerte se rend sans chercher.
pub fn decide(input: &SearchInput, settings: SearchSettings, seed: i64) -> Result<Decision, Interrupted> {
    let actions = input.actions();
    if actions.is_empty() {
        return Err(guard(
            "search_without_request",
            "aucune demande n'est faite au siège qui cherche",
        ));
    }
    if !settings.exploration.is_finite() || settings.exploration < 0.0 {
        return Err(guard(
            "search_exploration",
            "la constante d'exploration est un nombre fini d'au moins 0",
        ));
    }
    if actions.len() == 1 {
        return Ok(Decision::of(tried(actions, std::iter::repeat(Count::default())), 0));
    }
    let mut search = Search {
        input,
        book: turn::cards().ok_or_else(|| served(Guard::unreadable_cards()))?,
        referee: Referee::new(Chance::Seeded),
        tree: Tree::new(settings.exploration),
        root: Vec::new(),
        unfinished: 0,
    };
    let mut worlds = Worlds::of(input, seed);
    for rank in 0..settings.playouts.get() {
        let world = worlds.draw().map_err(served)?.state;
        let key: [u8; 32] = Sha256::digest(format!("playout:{seed}:{rank}")).into();
        search.playout(world, &mut Randomizer::new(Xoshiro256StarStar::from_seed(key)))?;
    }

    Ok(Decision::of(tried(actions, search.root()), search.unfinished))
}

fn tried(actions: &[LegalAction], counts: impl Iterator<Item = Count>) -> Vec<Tried> {
    let tried = actions.iter().zip(counts).map(|(action, count)| Tried {
        action: action.clone(),
        count,
    });

    tried.collect()
}

struct Search<'a> {
    input: &'a SearchInput<'a>,
    book: &'a CardBook,
    referee: Referee,
    tree: Tree,
    /// La clef de chaque action de l'entrée, dans son ordre : la même dans tous les mondes, lue du premier.
    root: Vec<String>,
    unfinished: u32,
}

impl Search<'_> {
    /// [Un tirage](self#un-tirage). L'état passe de main en main, comme dans [`crate::whole_game`] : aucun pas ne le copie.
    fn playout(&mut self, world: GameState, chance: &mut Randomizer) -> Result<(), Interrupted> {
        let mut state = world;
        let mut path: Vec<Followed> = Vec::new();
        let mut node = Some(ROOT);
        while state.result.is_none() {
            if state.turn > MAX_TURNS {
                self.unfinished += 1;
                break;
            }
            state = match self.referee.advance_owned(state)? {
                Advanced::Taken(step) => {
                    state = step.state;
                    continue;
                }
                Advanced::Rest(state) => state,
            };
            let offer = self.referee.offer(&state).map_err(served)?;
            let offer = offer.ok_or_else(|| defect("le moteur ne demande rien sans avoir fini".to_owned()))?;
            let seat = offer.request().seat;
            let action = match node {
                None => &offer.actions()[random_place(offer.actions().len(), chance).map_err(broken)?],
                Some(at) => {
                    let (keys, actions) = self.keyed(at, &state, &offer)?;
                    let descent = self.tree.descend(at, seat, keys, chance).map_err(broken)?;
                    path.push(descent.followed);
                    node = descent.next;
                    actions[descent.action]
                }
            };
            state = self.answered(state, seat, action.id())?;
        }
        let winner = state.result.as_ref().and_then(|result| result.winner);
        self.tree.record(&path, winner);

        Ok(())
    }

    fn answered(&self, state: GameState, seat: i64, action: &str) -> Result<GameState, Interrupted> {
        let answer = self.referee.answer_owned(state, seat, action)?;
        if answer.fact.is_none() {
            return Err(defect(format!("{action}, offerte, est refusée")));
        }

        Ok(answer.state)
    }

    /// Ce que les tirages ont donné à chaque action de départ, celles de même clef comptées à la première.
    fn root(&self) -> impl Iterator<Item = Count> {
        let first = |at: &usize| !self.root[..*at].contains(&self.root[*at]);

        (0..self.root.len()).map(move |at| match first(&at) {
            true => self.tree.root(&self.root[at]),
            false => Count::default(),
        })
    }

    /// Les actions de l'offre et la [clef](key) de chacune. Au départ, dans l'ordre que l'entrée donne à ses actions : l'offre
    /// d'un monde les range par les identités de CE monde.
    fn keyed<'o>(
        &mut self,
        node: usize,
        state: &GameState,
        offer: &'o Offer,
    ) -> Result<(Vec<String>, Vec<&'o LegalAction>), Interrupted> {
        if node != ROOT {
            let keys = key::keys(state, offer, self.book).map_err(served)?;

            return Ok((keys, offer.actions().iter().collect()));
        }
        let hidden = HiddenCards::of(state, self.input.viewer(), self.book).map_err(served)?;
        let named = mask::actions(offer, &hidden)
            .map_err(|error| served(Guard::invalid("inconsistent_action", error.to_string())))?;
        if !named.iter().map(|(action, _)| action).eq(self.input.actions()) {
            return Err(guard(
                "another_root_offer",
                "un monde tiré n'offre pas les actions de l'entrée",
            ));
        }

        if self.root.is_empty() {
            let keys = key::keys(state, offer, self.book).map_err(served)?;
            let keys: HashMap<&str, String> = offer.actions().iter().map(LegalAction::id).zip(keys).collect();
            self.root = named.iter().map(|(_, judged)| keys[judged.id()].clone()).collect();
        }

        Ok((self.root.clone(), named.into_iter().map(|(_, judged)| judged).collect()))
    }
}

fn served(guard: Guard) -> Interrupted {
    Interrupted::from(Unserved::from(guard))
}

fn guard(name: &'static str, message: &str) -> Interrupted {
    served(Guard::invalid(name, message))
}

fn broken(message: &str) -> Interrupted {
    defect(message.to_owned())
}

fn defect(message: String) -> Interrupted {
    Interrupted::Defect(format!("Un tirage de la recherche : {message}."))
}
