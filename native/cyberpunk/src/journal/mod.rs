//! Les lignes du journal d'une partie telles qu'UN siège les lit — la route `journal` (cyberpunk E12/2.8), portée de
//! `CyberpunkJournal` du moteur PHP retiré. Le contrat est
//! `src/Plugin/CyberpunkTCG/document/engine/http.md#journal`.
//!
//! | Module | Ce qu'il rend | PHP |
//! |---|---|---|
//! | [`line()`] | une ligne de décision, masquée | `CyberpunkJournalLine` |
//! | [`sight`] | ce que le siège voit des cartes que la ligne nomme | `CyberpunkJournalSight` |
//! | [`pieces`] | ce que la phrase nomme, sans la phrase | ce que `CyberpunkJournalText` lit des deux états |
//! | [`steps`] | les lignes d'un pas imposé | `CyberpunkJournalSteps` |
//!
//! <a id="sans-la-phrase"></a>
//! **La phrase reste en PHP** : ni `text`, ni `name`, ni le refus rendu lisible ne sont ici. [`pieces`] et `hand` portent
//! ce que la phrase lisait des états, pour que l'appelant l'écrive sans en ouvrir un.

pub mod pieces;
pub mod sight;
pub mod steps;

use std::collections::HashMap;

use serde::Serialize;

use crate::invariants::seat;
use crate::ordered::Ordered;
use crate::request::{LegalAction, RequestKind};
use pieces::Piece;
use sight::Sight;

/// `CyberpunkDecisionRow::CONCESSION` : le genre de la ligne d'une concession (1.16).
const CONCESSION: &str = "concede";

/// Une ligne stockée, ce que la route en lit.
#[derive(Debug, Clone, PartialEq)]
pub struct Row {
    pub sequence: i64,
    pub seat: i64,
    pub kind: String,
    pub rule: String,
    pub action_id: String,
    pub alternatives: Vec<Alternative>,
    /// Un objet, ou la liste vide que le PHP écrit d'un tableau vide.
    pub detail: Ordered,
    pub accepted: bool,
}

/// Une action de l'offre que la ligne garde, telle qu'elle a été stockée : ses mots et sa règle sont ceux du jour où la
/// ligne a été écrite, jamais recalculés.
#[derive(Debug, Clone, PartialEq)]
pub struct Alternative {
    pub id: String,
    pub designates: Vec<String>,
    /// L'action entière, `id` et `designates` compris, dans l'ordre de ses clefs.
    pub action: Ordered,
}

/// La ligne servie, dans l'ordre du contrat.
#[derive(Debug, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Served {
    sequence: i64,
    action_id: String,
    alternatives: Option<Vec<Ordered>>,
    detail: Ordered,
    public_by: Option<String>,
    masked: bool,
    turn: i64,
    pieces: Vec<Piece>,
    hand: usize,
}

/// <a id="un-refus-a-son-siege"></a>
/// Une ligne refusée n'est lue que du siège refusé (ADR 0822) ; un appelant sans siège lit tout.
pub fn reads(row: &Row, viewer: Option<i64>) -> bool {
    viewer.is_none_or(|viewer| row.accepted || row.seat == viewer)
}

/// `CyberpunkJournalLine::serve()`, sans la phrase.
pub fn line(row: &Row, sight: &Sight, viewer: Option<i64>) -> Served {
    let (action_id, alternatives, detail) = match viewer {
        None => {
            let whole = row.alternatives.iter().map(|one| one.action.clone()).collect();
            (row.action_id.clone(), Some(whole), row.detail.clone())
        }
        Some(viewer) => (
            LegalAction::rename(&row.action_id, |piece| sight.name(piece)),
            (asked(row) == Some(viewer)).then(|| offer(row, sight)),
            detail(row, sight, asked(row) == Some(viewer)),
        ),
    };

    Served {
        sequence: row.sequence,
        public_by: public_by(row),
        masked: action_id != row.action_id || detail != row.detail || withheld(row, alternatives.as_deref()),
        action_id,
        alternatives,
        detail,
        turn: sight.before().turn,
        pieces: pieces::of(row, sight),
        hand: seat(sight.before(), row.seat).zones.hand.len(),
    }
}

/// Le siège à qui l'offre de la ligne a été servie : celui qui a répondu, ou, pour un refus, celui qui était demandé.
fn asked(row: &Row) -> Option<i64> {
    if row.accepted {
        return Some(row.seat);
    }
    match row.detail.get("asked") {
        Some(Ordered::Integer(asked)) => Some(*asked),
        _ => None,
    }
}

/// `CyberpunkJournalLine::offer()` : l'offre telle qu'elle a été servie, ses pièces nommées par l'état d'avant, triée de
/// nouveau par identifiant sauf pour une demande d'effet. Deux actions du même nom n'en font qu'une, la seconde, à la
/// place de la première : la clef d'un tableau PHP.
fn offer(row: &Row, sight: &Sight) -> Vec<Ordered> {
    let mut served: Vec<(String, Ordered)> = Vec::with_capacity(row.alternatives.len());
    let mut places: HashMap<String, usize> = HashMap::new();
    for one in &row.alternatives {
        let id = LegalAction::rename(&one.id, |piece| sight.offer_name(piece));
        let designates: Vec<String> = one.designates.iter().map(|piece| sight.offer_name(piece)).collect();
        let mut action = one.action.clone();
        action.set("id", id.as_str());
        action.set("designates", designates);
        match places.get(&id) {
            Some(place) => served[*place].1 = action,
            None => {
                places.insert(id.clone(), served.len());
                served.push((id, action));
            }
        }
    }
    if !RequestKind::parse(&row.kind).is_some_and(|kind| kind.is_effect()) {
        served.sort_by(|a, b| a.0.cmp(&b.0));
    }

    served.into_iter().map(|(_, action)| action).collect()
}

/// `detail` pour le siège : l'identifiant du fait recomposé, la carte et le texte d'un effet dont la source est cachée
/// tus, les notes d'une recherche [comme l'offre](offer), puis toute chaîne qui est l'identité d'une carte cachée nommée par
/// sa place. `offered` : l'offre est servie à ce siège.
///
/// <a id="les-notes"></a>
/// **Les notes disent la main de qui a cherché** : leurs clefs sont les actions offertes, identités comprises. Un siège à qui
/// l'offre est tue lit `scores: null` ; celui qui l'a reçue en lit les clefs nommées comme elle, triées après avoir été
/// renommées : dans l'ordre des identités, elles diraient laquelle de ses Legends face cachée est à quelle place.
fn detail(row: &Row, sight: &Sight, offered: bool) -> Ordered {
    let mut detail = row.detail.clone();
    if let Some(Ordered::Text(id)) = detail.get_mut("fact").and_then(|fact| fact.get_mut("actionId")) {
        *id = LegalAction::rename(id, |piece| sight.name(piece));
    }
    if let Some(effect) = detail.get_mut("effect") {
        let hidden = effect.get("source").and_then(Ordered::text);
        if hidden.is_some_and(|source| sight.hides(source)) {
            effect.set("card", Ordered::Null);
            effect.set("text", Ordered::Null);
        }
    }
    if let Some(scores) = detail.get_mut("scores") {
        *scores = if offered { noted(scores, sight) } else { Ordered::Null };
    }
    floor(&mut detail, sight);

    detail
}

fn noted(scores: &Ordered, sight: &Sight) -> Ordered {
    let mut named = Ordered::Object(Vec::new());
    if let Ordered::Object(entries) = scores {
        for (id, score) in entries {
            named.set(&LegalAction::rename(id, |piece| sight.offer_name(piece)), score.clone());
        }
    }
    if let Ordered::Object(entries) = &mut named {
        entries.sort_by(|a, b| a.0.cmp(&b.0));
    }

    named
}

fn floor(view: &mut Ordered, sight: &Sight) {
    match view {
        Ordered::Object(entries) => entries.iter_mut().for_each(|(_, value)| floor(value, sight)),
        Ordered::List(values) => values.iter_mut().for_each(|value| floor(value, sight)),
        Ordered::Text(text) if sight.hides(text) => *text = sight.name(text),
        _ => {}
    }
}

/// `CyberpunkJournalLine::masked()`, sa part de l'offre : tue, ou une pièce qui n'y est plus au même rang sous le même
/// nom — un ordre qui change compte, comme en PHP.
fn withheld(row: &Row, served: Option<&[Ordered]>) -> bool {
    let Some(served) = served else {
        return !row.alternatives.is_empty();
    };
    let stored = row.alternatives.iter().map(|one| one.action.get("designates"));

    !stored.eq(served.iter().map(|action| action.get("designates")))
}

/// La règle qui rend l'action publique : celle de l'action jouée, celle de la ligne pour une concession, aucune pour un
/// refus.
fn public_by(row: &Row) -> Option<String> {
    if !row.accepted {
        return None;
    }
    if row.kind == CONCESSION {
        return Some(row.rule.clone());
    }

    LegalAction::parse(&row.action_id).map(|action| action.kind().rule().to_owned())
}
