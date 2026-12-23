//! Un verdict préparé au chargement se rend à la LECTURE (cyberpunk E13/2.2) : une carte que le moteur ne sait pas
//! décrire, ou dont une forme persistante n'est pas servie, ne refuse ni le livre ni une partie qui ne la lit pas ; la
//! question qui la lit reçoit le message d'avant, mot pour mot. Aucune carte du corpus suivi n'est dans ce cas (le
//! recensement de `effect/persistent/reader` le tient) : le livre d'ici en altère trois.
//!
//! Ce fichier n'emploie que ce qui existait avant la préparation : joué sur le commit d'avant, il rend la même chose.

use engine_cyberpunk::cards::{CardBook, TRACKED};
use engine_cyberpunk::effect::persistent;
use engine_cyberpunk::state::{self, CURRENT, GameState};
use serde_json::{Value, json};

/// Une ligne persistante exécutée, sa durée changée pour une forme hors du recensement.
const UNSERVED: &str = "corpo-security";
/// Une Unit sans coût : `CorpusCharacteristics` refuse de la décrire.
const UNDESCRIBED: &str = "ruthless-lowlife";
/// Une carte à ligne persistante que l'export des verdicts ne porte pas.
const UNJUDGED: &str = "carte-sans-verdict";

fn altered() -> CardBook {
    let mut export: Value = serde_json::from_str(TRACKED).unwrap();
    for card in export["cards"].as_array_mut().unwrap() {
        match card["printed"]["slug"].as_str().unwrap() {
            UNSERVED => card["ast"]["lines"][0]["ability"]["effects"][0]["duration"] = json!("during_your_turn"),
            UNDESCRIBED => card["printed"]["cost"] = Value::Null,
            "misty-olszewski-mender-of-broken-spirits" => {
                card["printed"]["slug"] = json!(UNJUDGED);
                card["ast"]["card"]["slug"] = json!(UNJUDGED);
            }
            _ => {}
        }
    }
    CardBook::read(&export.to_string()).expect("un refus préparé ne refuse pas le livre")
}

/// L'état suivi `delayed-trigger`, dont aucune carte n'a de ligne persistante, avec `card` à la place de sa première
/// pièce du terrain ou de la main du siège 0.
fn holding(zone: &str, card: &str, face_up: bool) -> GameState {
    let mut payload: Value = serde_json::from_str(include_str!("states/delayed-trigger.json")).unwrap();
    let piece = &mut payload["seats"][0]["zones"][zone][0];
    assert!(piece.is_object(), "une pièce dans {zone}");
    piece["card"] = json!(card);
    piece["faceUp"] = json!(face_up);
    state::read_value(CURRENT, payload).unwrap()
}

/// Les cartes dont une ligne s'applique, ou le refus de la lecture.
fn read(state: &GameState, book: &CardBook) -> Result<Vec<String>, String> {
    match persistent::active(state, book) {
        Ok(found) => Ok(found.into_iter().map(|one| one.source_card.to_owned()).collect()),
        Err(refused) => {
            assert_eq!(refused.raised, None);
            Err(refused.what)
        }
    }
}

#[test]
fn un_verdict_prepare_ne_refuse_que_qui_lit_la_carte() {
    let book = altered();
    let refusals = [
        (
            UNSERVED,
            "la forme persistante `attack | porteur own | acteur ref=This,types=[Unit] | while - | durée during_your_turn \
             | conditions -:-` de `corpo-security` (ligne 0) : hors du recensement suivi, une forme sans carte ni cas \
             n'est pas servie (garde défensive, aucune fiche)",
        ),
        (
            UNDESCRIBED,
            "la carte `ruthless-lowlife` (The corpus cannot describe the card ruthless-lowlife: only a Legend has a \
             null cost (3.11.2).)",
        ),
        (
            UNJUDGED,
            "la carte `carte-sans-verdict` est absente de l'export des verdicts suivi",
        ),
        ("aucune-carte", "la carte `aucune-carte`, absente du corpus suivi"),
    ];
    for (card, message) in refusals {
        // Dans une main, ou face cachée au terrain, sa ligne n'est pas active : personne ne la lit.
        assert_eq!(read(&holding("hand", card, true), &book), Ok(vec![]), "{card}");
        assert_eq!(read(&holding("field", card, false), &book), Ok(vec![]), "{card}");
        assert_eq!(
            read(&holding("field", card, true), &book),
            Err(message.to_owned()),
            "{card}"
        );
    }
}

#[test]
fn les_memes_cartes_non_alterees_sont_servies() {
    let book = CardBook::tracked().unwrap();
    for card in [UNSERVED, UNDESCRIBED] {
        assert_eq!(
            read(&holding("field", card, true), &book),
            Ok(vec![card.to_owned()]),
            "{card}"
        );
    }
}

#[test]
fn une_question_lit_une_fois_et_rend_son_refus_a_qui_le_demande() {
    // E13/2.6 : la lecture est faite par le premier qui la demande, la même ensuite.
    let tracked = CardBook::tracked().unwrap();
    let state = holding("field", UNSERVED, true);
    let question = persistent::Question::of(&state, &tracked);
    let first = question.actives().expect("une lecture servie");
    assert_eq!(first.len(), 1);
    assert_eq!(first[0].source_id, state.seats[0].zones.field[0].id);
    assert!(std::ptr::eq(first, question.actives().unwrap()));

    // Un refus n'arrive qu'à qui lit, et il est le même à chaque fois.
    let book = altered();
    let question = persistent::Question::of(&state, &book);
    let alone = read(&state, &book).unwrap_err();
    for _ in 0..2 {
        let refused = question.actives().err().expect("une forme non servie");
        assert_eq!(refused.what, alone);
    }
}
