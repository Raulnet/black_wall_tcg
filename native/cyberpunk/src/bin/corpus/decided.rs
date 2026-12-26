//! La preuve d'une décision de la recherche (cyberpunk E15/2.2) sur UNE demande. Jouée par `decision-corpus` sur le corpus,
//! et par `tests/search_decide.rs`.
//!
//! <a id="ce-qui-est-tenu"></a>
//! Une décision tient quand :
//!
//! - elle rend une action par action offerte, dans leur ordre, leurs tirages faisant le budget — aucun quand une seule est
//!   offerte —, et la plus essayée est choisie, la première à égalité ;
//! - rejouée à la même graine, elle est la même, chaque compte compris ;
//! - prise dans chacun de ses [jumeaux](crate::twin#le-jumeau), où ce qui est caché au siège est battu autrement, elle est la
//!   même : la recherche n'a rien lu de caché.

use std::num::NonZeroU32;

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::deck::GameDeck;
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::search::{self, Decision, SearchInput, SearchSettings};
use engine_cyberpunk::state::GameState;
use engine_cyberpunk::view::{HiddenCards, Reading};

use crate::twin::{SHUFFLES, twin};

/// Un état où une demande est ouverte, et les deux listes de sa partie.
pub struct Asked<'a> {
    pub book: &'a CardBook,
    pub decks: [&'a GameDeck<'a>; 2],
    pub state: &'a GameState,
}

impl Asked<'_> {
    /// Ce que `read` fait de l'entrée du siège demandé.
    pub fn read<T>(
        &self,
        state: &GameState,
        read: impl FnOnce(&SearchInput) -> Result<T, String>,
    ) -> Result<T, String> {
        let offer = Referee::new(Chance::Seeded)
            .offer(state)
            .map_err(|guard| guard.to_string())?;
        let seat = offer.as_ref().map(|offer| offer.request().seat);
        let reading = Reading::of(state, self.book, seat, offer.as_ref()).map_err(|guard| guard.to_string())?;

        read(&SearchInput::of(&reading, self.decks).map_err(|guard| guard.to_string())?)
    }

    pub fn decide(&self, playouts: NonZeroU32, seed: i64) -> Result<Decision, String> {
        self.decided(self.state, playouts, seed)
    }

    fn decided(&self, state: &GameState, playouts: NonZeroU32, seed: i64) -> Result<Decision, String> {
        self.read(state, |input| {
            search::decide(input, SearchSettings::of(playouts), seed).map_err(|interrupted| format!("{interrupted:?}"))
        })
    }

    /// La décision, tenue à [ce qu'elle doit](self#ce-qui-est-tenu), et combien de ses jumeaux portent d'autres cartes.
    pub fn held(&self, playouts: NonZeroU32, seed: i64) -> Result<(Decision, usize), String> {
        let decision = self.decide(playouts, seed)?;
        self.read(self.state, |input| sound(&decision, input, playouts))?;
        if self.decide(playouts, seed)? != decision {
            return Err("la même graine rend une autre décision".to_owned());
        }
        let seat = self.state.request.as_ref().map_or(0, |request| request.seat);
        let hidden = HiddenCards::of(self.state, seat, self.book).map_err(|guard| guard.to_string())?;
        let mut others = 0;
        for shuffle in SHUFFLES {
            let (twin, other_cards) = twin(self.state, &hidden, shuffle)?;
            if self.decided(&twin, playouts, seed)? != decision {
                return Err("un jumeau rend une autre décision".to_owned());
            }
            others += usize::from(other_cards);
        }

        Ok((decision, others))
    }
}

fn sound(decision: &Decision, input: &SearchInput, playouts: NonZeroU32) -> Result<(), String> {
    let tried = &decision.tried;
    if !tried.iter().map(|one| &one.action).eq(input.actions()) {
        return Err("d'autres actions que celles de l'offre".to_owned());
    }
    let counts: Vec<u32> = tried.iter().map(|one| one.count.playouts()).collect();
    let budget = if tried.len() == 1 { 0 } else { playouts.get() };
    if counts.iter().sum::<u32>() != budget {
        return Err(format!("{counts:?} : {budget} tirages attendus"));
    }
    let most = counts.iter().max();
    if counts.iter().position(|count| Some(count) == most) != Some(decision.chosen) {
        return Err(format!(
            "{counts:?} : la place {} n'est pas la plus essayée",
            decision.chosen
        ));
    }

    Ok(())
}
