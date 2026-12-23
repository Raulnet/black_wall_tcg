//! Une question posée à l'état — une offre, un verdict — et les effets persistants qu'elle lit (cyberpunk E13/2.6).
//!
//! En PHP, chaque règle rappelle `Persistents::active()`. Le Rust le rappelait de même, pour chaque couple attaquant et
//! cible et pour chacun des quatre refus d'une attaque : la même lecture, sur le même état. Une [`Question`] la fait une
//! fois et la donne à toutes les règles qui la demandent.
//!
//! **Une lecture ne survit pas à une écriture : le compilateur le refuse.** La question emprunte l'état tant qu'elle
//! vit, et une règle lit l'état PAR elle ([`Question::state`]) : elle ne peut pas recevoir la lecture d'un état avec un
//! autre. Écrire dans l'état, ou le céder au pas suivant, demande que la question soit finie ; l'état d'après demande
//! une autre question. Rien n'est rangé dans l'état, ni gardé d'une question à l'autre.
//!
//! ```compile_fail,E0505
//! use engine_cyberpunk::{cards::CardBook, effect::persistent::Question, state::GameState};
//!
//! fn step(mut state: GameState, book: &CardBook) {
//!     let question = Question::of(&state, book);
//!     let written = state; // l'état cédé au pas qui l'écrit
//!     question.actives();
//! }
//! ```
//!
//! **La lecture est paresseuse**, faite par la première règle qui en a besoin : une carte que le moteur ne sait pas lire
//! refuse à l'endroit où le PHP lève, jamais une question qui n'aurait rien lu. Un refus est gardé comme une lecture, et
//! rendu le même à chaque règle.

use std::cell::OnceCell;

use crate::cards::CardBook;
use crate::referee::NotPorted;
use crate::state::GameState;

use super::reader::{Active, active};

/// Une question posée à l'état, et ce qui s'y applique, lu au plus une fois.
pub struct Question<'a> {
    state: &'a GameState,
    book: &'a CardBook,
    actives: OnceCell<Result<Vec<Active<'a>>, NotPorted>>,
}

impl<'a> Question<'a> {
    /// Une question neuve : rien n'est encore lu.
    pub fn of(state: &'a GameState, book: &'a CardBook) -> Self {
        Self {
            state,
            book,
            actives: OnceCell::new(),
        }
    }

    /// L'état interrogé, le seul dont [`Question::actives`] parle.
    pub fn state(&self) -> &'a GameState {
        self.state
    }

    /// Le livre des cartes.
    pub fn book(&self) -> &'a CardBook {
        self.book
    }

    /// `Persistents::active()` sur cet état : lu au premier appel, le même ensuite.
    pub fn actives(&self) -> Result<&[Active<'a>], NotPorted> {
        match self.actives.get_or_init(|| active(self.state, self.book)) {
            Ok(actives) => Ok(actives),
            Err(refused) => Err(refused.clone()),
        }
    }
}
