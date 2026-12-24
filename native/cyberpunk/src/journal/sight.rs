//! `CyberpunkJournalSight` — ce qu'un siège voit des cartes qu'une ligne du journal nomme.
//!
//! <a id="une-ligne"></a>
//! **Une ligne se lit contre les deux états qui l'entourent**, et une carte n'est cachée que si le siège ne la voit dans
//! AUCUN des deux : une carte que la réponse révèle est vue après, une carte qu'elle recache était vue avant. Cachée, elle
//! est nommée par sa place dans l'état que la ligne laisse. Une ligne refusée n'a écrit aucun état : le même sert deux
//! fois.
//!
//! **L'offre, elle, est nommée comme elle a été servie** : par l'état d'avant.

use crate::cards::CardBook;
use crate::referee::NotPorted;
use crate::state::GameState;
use crate::view::HiddenCards;

pub struct Sight<'a> {
    before: &'a GameState,
    after: &'a GameState,
    began: HiddenCards<'a>,
    left: HiddenCards<'a>,
}

impl<'a> Sight<'a> {
    /// `viewer` est `None` pour un appelant du serveur, à qui rien n'est caché.
    pub fn of(
        before: &'a GameState,
        after: &'a GameState,
        viewer: Option<i64>,
        book: &CardBook,
    ) -> Result<Sight<'a>, NotPorted> {
        let hidden = |state| match viewer {
            Some(viewer) => HiddenCards::of(state, viewer, book),
            None => Ok(HiddenCards::none()),
        };

        Ok(Sight {
            before,
            after,
            began: hidden(before)?,
            left: hidden(after)?,
        })
    }

    pub fn before(&self) -> &'a GameState {
        self.before
    }

    pub fn after(&self) -> &'a GameState {
        self.after
    }

    pub fn hides(&self, id: &str) -> bool {
        self.began.hides(id) && self.left.hides(id)
    }

    /// La pièce telle que la ligne la sert.
    pub fn name(&self, id: &str) -> String {
        if self.hides(id) { self.left.name(id) } else { id }.to_owned()
    }

    /// La pièce telle que l'offre l'a servie.
    pub fn offer_name(&self, id: &str) -> String {
        self.began.name(id).to_owned()
    }

    /// Cachée quand la ligne a été donnée : ce que la phrase lit d'un effet, d'un remplacement ou de la carte d'une ligne,
    /// même révélés depuis.
    pub fn hid(&self, id: &str) -> bool {
        self.began.hides(id)
    }
}
