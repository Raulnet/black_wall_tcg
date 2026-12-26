//! La preuve de l'entrée de la recherche (cyberpunk E15/1.1) sur UN état : le même état, ce qui est caché au siège battu
//! autrement, donne la même entrée à l'octet. Jouée par `search-corpus` sur le corpus, et par `tests/search_input.rs`.
//!
//! <a id="le-jumeau"></a>
//! **Un jumeau** garde chaque place et change ce qui s'y trouve : les cartes cachées d'un joueur échangent leurs places,
//! ses Legends entre elles et son main deck entre lui (3.4.1), la graine et les compteurs de tirages changent, et tout ce qui
//! nommait une carte cachée nomme celle qui a pris sa place. Le remplacement se fait dans le JSON de l'état, sur toute chaîne
//! égale à une identité : un champ que l'état gagnerait est échangé aussi, sans être déclaré ici.
//!
//! **Une seule carte cachée garde sa place : la source de l'effet qui se résout.** Son texte dit quelles cartes l'effet
//! montre ([`engine_cyberpunk::effect::sights`]) ; la changer changerait aussi ce que le siège VOIT.

use std::collections::{BTreeSet, HashMap};

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::deck::GameDeck;
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::search::SearchInput;
use engine_cyberpunk::state::{self, CURRENT, CardInstance, GameState, SeatState};
use engine_cyberpunk::view::{HiddenCards, Reading};
use serde_json::Value;

/// Les deux façons de battre des cartes cachées : chacune prend la place de la suivante, ou leur ordre s'inverse.
const SHUFFLES: [fn(&mut [Hidden]); 2] = [|cards| cards.rotate_left(cards.len().min(1)), |cards| cards.reverse()];

/// Une carte cachée : son identité et son slug.
type Hidden = (String, String);

/// Ce que la preuve a comparé.
#[derive(Debug, Default, Clone, Copy)]
pub struct Tally {
    /// Un état lu par un siège.
    pub readings: usize,
    pub twins: usize,
    /// Les jumeaux où une place au moins porte une AUTRE carte, et pas seulement un autre exemplaire.
    pub other_cards: usize,
    /// Les jumeaux que l'adversaire, lui, lit autrement : il voit sa main. Le témoin que l'échange se voit.
    pub told_apart: usize,
    /// Les entrées qui portent une offre.
    pub offers: usize,
    /// Parmi elles, celles où un effet, en attente, en cours ou à durée, a une source que le siège ne voit pas.
    pub hidden_sources: usize,
}

impl Tally {
    pub fn add(&mut self, other: Tally) {
        self.readings += other.readings;
        self.twins += other.twins;
        self.other_cards += other.other_cards;
        self.told_apart += other.told_apart;
        self.offers += other.offers;
        self.hidden_sources += other.hidden_sources;
    }
}

/// La preuve d'un état, pour ses deux sièges.
pub struct Proof<'a> {
    pub book: &'a CardBook,
    pub referee: &'a Referee,
    pub decks: [&'a GameDeck<'a>; 2],
}

impl Proof<'_> {
    pub fn of(&self, state: &GameState) -> Result<Tally, String> {
        let mut tally = Tally::default();
        for viewer in [0, 1] {
            tally.add(
                self.seat(state, viewer)
                    .map_err(|why| format!("siège {viewer} : {why}"))?,
            );
        }

        Ok(tally)
    }

    fn seat(&self, state: &GameState, viewer: i64) -> Result<Tally, String> {
        let hidden = HiddenCards::of(state, viewer, self.book).map_err(|guard| guard.to_string())?;
        // Un jumeau peut ne pas tenir la demande faite à l'AUTRE siège, qui vise parfois ce que lui seul voit : son offre,
        // qui n'entre pas dans l'entrée de celui-ci, n'y est pas recalculée.
        let asked = state.request.as_ref().is_some_and(|request| request.seat == viewer);
        let input = self.input(state, viewer, asked, Some(&hidden))?;
        let rival = self.input(state, 1 - viewer, false, None)?;
        let mut tally = Tally {
            readings: 1,
            offers: usize::from(asked),
            hidden_sources: usize::from(asked && sources(state).any(|id| hidden.hides(id))),
            ..Tally::default()
        };
        for shuffle in SHUFFLES {
            let (twin, other_cards) = twin(state, &hidden, shuffle)?;
            if self.input(&twin, viewer, asked, None)? != input {
                return Err("un jumeau donne une autre entrée".to_owned());
            }
            tally.twins += 1;
            tally.other_cards += usize::from(other_cards);
            tally.told_apart += usize::from(self.input(&twin, 1 - viewer, false, None)? != rival);
        }

        Ok(tally)
    }

    /// L'entrée écrite, l'offre recalculée de l'état donné si `offered`. Avec `hidden`, l'offre est toujours donnée et
    /// l'entrée est tenue à la vérité ([`told`]).
    fn input(
        &self,
        state: &GameState,
        viewer: i64,
        offered: bool,
        hidden: Option<&HiddenCards>,
    ) -> Result<String, String> {
        let offer = match offered || hidden.is_some() {
            true => self.referee.offer(state).map_err(|guard| guard.to_string())?,
            false => None,
        };
        let reading =
            Reading::of(state, self.book, Some(viewer), offer.as_ref()).map_err(|guard| guard.to_string())?;
        let input = SearchInput::of(&reading, self.decks).map_err(|guard| guard.to_string())?;
        if let Some(hidden) = hidden {
            told(state, &input, hidden)?;
        }

        Ok(input.write())
    }
}

/// L'entrée contre l'état dont elle est tirée : les cartes qu'elle dit non vues sont exactement celles que l'état cache, et
/// aucune identité cachée n'est écrite ailleurs — une carte cachée s'y nomme par sa place.
fn told(state: &GameState, input: &SearchInput, hidden: &HiddenCards) -> Result<(), String> {
    for seat in &state.seats {
        let unseen = input.unseen(seat.seat);
        for (legends, pool) in [(true, &unseen.legends), (false, &unseen.main)] {
            let told = pool.cards.iter().map(|one| (one.id.clone(), one.card.clone()));
            let told: BTreeSet<Hidden> = told.collect();
            if told != hidden_of(seat, legends, hidden).into_iter().collect() {
                return Err(format!("siège {} : d'autres non vues que les cachées", seat.seat));
            }
        }
    }
    let mut written: Value = serde_json::from_str(&input.write()).map_err(|error| error.to_string())?;
    written["unseen"].take();

    match named(&written, hidden) {
        Some(id) => Err(format!("{id}, cachée, est nommée par son identité")),
        None => Ok(()),
    }
}

/// La première identité cachée écrite quelque part, l'identifiant d'une action (`genre:pièce,pièce`) compris.
fn named(value: &Value, hidden: &HiddenCards) -> Option<String> {
    match value {
        Value::String(text) => text.split([':', ',']).find(|id| hidden.hides(id)).map(str::to_owned),
        Value::Array(list) => list.iter().find_map(|one| named(one, hidden)),
        Value::Object(object) => object.values().find_map(|one| named(one, hidden)),
        _ => None,
    }
}

/// Les sources de tous les effets de l'état.
fn sources(state: &GameState) -> impl Iterator<Item = &str> {
    let effects = &state.effects;
    let resolutions = effects.resolving.iter().chain(&effects.suspended);
    let instances = effects.pending.iter().chain(resolutions.map(|one| &one.effect));

    instances
        .map(|effect| &effect.source)
        .chain(effects.lasting.iter().map(|effect| &effect.source))
        .chain(effects.delayed.iter().map(|effect| &effect.source))
        .map(|source| source.id.as_str())
}

/// Le [jumeau](self#le-jumeau), et s'il porte une autre carte quelque part.
pub fn twin(state: &GameState, hidden: &HiddenCards, shuffle: fn(&mut [Hidden])) -> Result<(GameState, bool), String> {
    let pinned = state
        .effects
        .resolving
        .as_ref()
        .map(|one| one.effect.source.id.as_str());
    let mut taken: HashMap<String, Hidden> = HashMap::new();
    let mut other_cards = false;
    for seat in &state.seats {
        for legends in [true, false] {
            let mut cards = hidden_of(seat, legends, hidden);
            cards.retain(|(id, _)| Some(id.as_str()) != pinned);
            let mut shuffled = cards.clone();
            shuffle(&mut shuffled);
            for ((id, card), by) in cards.into_iter().zip(shuffled) {
                other_cards |= card != by.1;
                taken.insert(id, by);
            }
        }
    }
    let mut value: Value = serde_json::from_str(&state::write(state)).map_err(|error| error.to_string())?;
    swap(&mut value, &taken);
    let mut twin = state::read(CURRENT, &value.to_string()).map_err(|error| error.to_string())?;
    twin.seed = twin.seed.map(|seed| seed + 1);
    twin.random_draws.decks[0] += 1;
    twin.random_draws.dice += 1;

    Ok((twin, other_cards))
}

/// Chaque identité échangée où qu'elle soit écrite, et le slug `card` de l'objet dont elle est l'`id`.
fn swap(value: &mut Value, taken: &HashMap<String, Hidden>) {
    match value {
        Value::String(text) => {
            if let Some((id, _)) = taken.get(text) {
                text.clone_from(id);
            }
        }
        Value::Array(list) => list.iter_mut().for_each(|one| swap(one, taken)),
        Value::Object(object) => {
            let by = object.get("id").and_then(Value::as_str).and_then(|id| taken.get(id));
            if let (Some((_, slug)), Some(card)) = (by, object.get_mut("card")) {
                *card = Value::from(slug.as_str());
            }
            object.values_mut().for_each(|one| swap(one, taken));
        }
        _ => {}
    }
}

/// Les cartes d'un siège que `hidden` cache, de son Legends area ou de ses autres zones.
fn hidden_of(seat: &SeatState, legends: bool, hidden: &HiddenCards) -> Vec<Hidden> {
    let zones = &seat.zones;
    let cards: Vec<&CardInstance> = if legends {
        zones.legends.iter().collect()
    } else {
        let others = [
            &zones.hand,
            &zones.deck,
            &zones.field,
            &zones.eddies,
            &zones.trash,
            &zones.removed,
        ];
        others.into_iter().flatten().collect()
    };

    cards
        .into_iter()
        .filter(|card| hidden.hides(&card.id))
        .map(|card| (card.id.clone(), card.card.slug().to_owned()))
        .collect()
}
