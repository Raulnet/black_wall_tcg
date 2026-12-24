//! `CyberpunkSeatMask::step()` — le pas tel qu'un siège le lit : le hasard de la partie retiré (`draws`, le `rank` d'une
//! pile mélangée ou d'un Gig jeté), chaque carte cachée par sa place.
//!
//! <a id="plancher"></a>
//! **Un seul plancher là où le PHP nomme clef par clef.** Le PHP nomme `spent`, `readied`, `paid`, `unlagged`, `flipped`,
//! `drawn`, puis `revealed.shown`, `.moved` et `.program` par les cartes cachées de l'état d'APRÈS, et finit par un
//! plancher qui nomme de même toute chaîne qui est l'identité d'une carte cachée. Un nom de place n'est jamais une
//! identité : le plancher seul rend les mêmes octets, et une clef nouvelle ne le traverse pas. Restent à part ce qui se
//! nomme par l'état d'AVANT : `returned` et les pièces d'`actionId`.

use crate::cards::CardBook;
use crate::ordered::Ordered;
use crate::referee::NotPorted;
use crate::request::LegalAction;
use crate::state::GameState;
use crate::view::HiddenCards;

pub fn of(
    mut step: Ordered,
    before: &GameState,
    after: &GameState,
    viewer: i64,
    book: &CardBook,
) -> Result<Ordered, NotPorted> {
    let began = HiddenCards::of(before, viewer, book)?;
    let left = HiddenCards::of(after, viewer, book)?;
    step.unset("draws");
    if let Some(Ordered::List(piles)) = step.get_mut("shuffled") {
        piles.iter_mut().for_each(|pile| pile.unset("rank"));
    }
    if let Some(rolled) = step.get_mut("rolled") {
        rolled.unset("rank");
    }
    if let Some(returned) = step.get_mut("returned") {
        floor(returned, &began);
    }
    if let Some(Ordered::Text(action)) = step.get_mut("actionId") {
        *action = named(action, &began);
    }
    unprinted(&mut step, &began, &left);
    floor(&mut step, &left);

    Ok(step)
}

/// L'identifiant d'une action, ses pièces nommées ; tel quel quand il n'en désigne aucune (`concede`, `pass_turn`).
fn named(action: &str, hidden: &HiddenCards) -> String {
    let named = LegalAction::parse(action).and_then(|read| {
        let designates = read.designates().iter();
        let designates = designates.map(|piece| hidden.name(piece).to_owned()).collect();
        LegalAction::new(read.kind(), designates).ok()
    });

    named.map_or_else(|| action.to_owned(), |named| named.id().to_owned())
}

/// <a id="source-cachee"></a>
/// `unprinted()` : la carte du corpus d'une carte que le siège n'a vue ni au début ni à la fin du pas est `null` — servie
/// à côté d'une place, elle dirait ce que cette place tient. Un Program joué l'a été face visible (11.15.3) : le sien
/// reste.
fn unprinted(view: &mut Ordered, began: &HiddenCards, left: &HiddenCards) {
    let hidden = |view: &Ordered, key: &str| {
        let id = view.get(key).and_then(Ordered::text);
        id.is_some_and(|id| began.hides(id) && left.hides(id))
    };
    if view.get("printed").is_some() && hidden(view, "card") {
        view.set("printed", Ordered::Null);
    }
    if view.get("card").and_then(Ordered::text).is_some() && hidden(view, "source") {
        view.set("card", Ordered::Null);
    }
    match view {
        Ordered::Object(entries) => {
            for (key, value) in entries {
                if key != "program" {
                    unprinted(value, began, left);
                }
            }
        }
        Ordered::List(values) => values.iter_mut().for_each(|value| unprinted(value, began, left)),
        _ => {}
    }
}

/// `floor()` : toute chaîne qui EST l'identité d'une carte cachée devient son nom de place.
fn floor(view: &mut Ordered, hidden: &HiddenCards) {
    match view {
        Ordered::Object(entries) => entries.iter_mut().for_each(|(_, value)| floor(value, hidden)),
        Ordered::List(values) => values.iter_mut().for_each(|value| floor(value, hidden)),
        Ordered::Text(text) if hidden.hides(text) => *text = hidden.name(text).to_owned(),
        _ => {}
    }
}
