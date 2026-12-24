//! Ce qu'UN siège voit d'un état — la route `view` (cyberpunk E12/2.4), portée de
//! `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkProjection.php`, qui fait foi. Le contrat est
//! `src/Plugin/CyberpunkTCG/document/engine/http.md#view`.
//!
//! <a id="forme"></a>
//! **Une [`Reading`] est la question d'un lecteur à un état** : ce qu'il ne voit pas ([`HiddenCards`]), l'offre ouverte
//! et les effets persistants, lus une fois. Chaque clef de la vue est une fonction qui l'emprunte, dans son module :
//!
//! | Module | Clefs | PHP |
//! |---|---|---|
//! | [`hidden`] | — | `CyberpunkHiddenCards` |
//! | [`mask`] | `state` ; les actions nommées pour le siège | `CyberpunkSeatMask`, `CyberpunkEffectsMask` |
//! | [`awaiting`], [`arrivals`] | `awaiting` | `CyberpunkAwaiting`, `CyberpunkGigArrivals` |
//! | [`offers`], [`prices`] | `legalActions` | `CyberpunkSeatMask::actions()`, `CyberpunkOfferPrices` |
//! | [`acts`] | `acts` | `CyberpunkActs` |
//! | [`legend_call`] | `legendCall` | `CyberpunkLegendCall` |
//! | [`board`] | `board` | `CyberpunkBoard`, `CyberpunkSeatMask::board()` |
//! | [`effects`] | `effects` | `CyberpunkEffectsView` |
//! | [`readings`] | `costs`, `result` | `CyberpunkSeatReadings` |
//!
//! La vue ne joue rien : ni `advance`, ni `answer`, ni `play` ne passent par ici.

pub mod acts;
pub mod arrivals;
pub mod awaiting;
pub mod board;
pub mod effects;
pub mod hidden;
pub mod legend_call;
pub mod mask;
pub mod offers;
pub mod prices;
pub mod readings;

use serde::Serialize;

pub use hidden::HiddenCards;

use crate::cards::CardBook;
use crate::effect::persistent::Question;
use crate::referee::NotPorted;
use crate::request::{LegalAction, Offer};
use crate::state::{GameState, Phase, to_php_json};

/// La question d'un lecteur à un état, et ce que toutes les clefs de la vue en lisent.
pub struct Reading<'a> {
    question: Question<'a>,
    viewer: Option<i64>,
    hidden: HiddenCards<'a>,
    offer: Option<&'a Offer>,
}

impl<'a> Reading<'a> {
    /// `viewer` est le siège qui lit, `None` pour un appelant du serveur, à qui rien n'est caché. `offer` est
    /// l'offre de la demande ouverte de CET état.
    pub fn of(
        state: &'a GameState,
        book: &'a CardBook,
        viewer: Option<i64>,
        offer: Option<&'a Offer>,
    ) -> Result<Reading<'a>, NotPorted> {
        Ok(Reading {
            question: Question::of(state, book),
            viewer,
            hidden: match viewer {
                Some(seat) => HiddenCards::of(state, seat, book)?,
                None => HiddenCards::none(),
            },
            offer,
        })
    }

    pub fn state(&self) -> &'a GameState {
        self.question.state()
    }

    pub fn book(&self) -> &'a CardBook {
        self.question.book()
    }

    pub fn question(&self) -> &Question<'a> {
        &self.question
    }

    pub fn viewer(&self) -> Option<i64> {
        self.viewer
    }

    pub fn hidden(&self) -> &HiddenCards<'a> {
        &self.hidden
    }

    pub fn offer(&self) -> Option<&'a Offer> {
        self.offer
    }

    /// `CyberpunkSeatMask::unmask()` : l'identifiant composé depuis la vue, ses places relues en identités ; un
    /// identifiant qui ne nomme aucune action, ou qui ne désigne rien, revient tel quel.
    pub fn unmask(&self, action: &str) -> String {
        let Some(read) = LegalAction::parse(action) else {
            return action.to_owned();
        };
        let designates = read.designates().iter();
        let identities = designates.map(|name| self.hidden.identity(name).to_owned()).collect();

        LegalAction::new(read.kind(), identities).map_or_else(|_| action.to_owned(), |named| named.id().to_owned())
    }

    /// Le `result` de la route, à l'octet du PHP. `action` est l'identifiant à relire.
    pub fn write(&self, action: Option<&str>) -> Result<String, NotPorted> {
        let state = self.state();
        let offered = offers::of(self)?;

        Ok(to_php_json(&Payload {
            masked: self.viewer.is_some(),
            viewer: self.viewer,
            turn: state.turn,
            phase: state.phase,
            first_player: state.first_player,
            active_seat: state.active_seat,
            awaiting: awaiting::of(self)?,
            legal_actions: &offered,
            acts: acts::of(self, &offered)?,
            legend_call: legend_call::of(self)?,
            board: board::of(self)?,
            effects: effects::of(self)?,
            costs: readings::costs(self)?,
            result: readings::result(state),
            state: mask::state(self),
            action: action.map(|action| self.unmask(action)),
        }))
    }
}

/// Les clefs de la vue, dans l'ordre du contrat : celui de `CyberpunkProjection::project()`, puis `action`.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct Payload<'a> {
    masked: bool,
    viewer: Option<i64>,
    turn: i64,
    phase: Option<Phase>,
    first_player: Option<i64>,
    active_seat: Option<i64>,
    awaiting: Option<awaiting::Awaiting<'a>>,
    legal_actions: &'a [offers::Offered],
    acts: Option<acts::Acts<'a>>,
    legend_call: Option<legend_call::LegendCall>,
    board: board::Board<'a>,
    effects: effects::Panel<'a>,
    costs: Vec<readings::Cost<'a>>,
    result: Option<readings::Ending>,
    state: mask::Served<'a>,
    action: Option<String>,
}
