//! L'état modifié en place (cyberpunk E13/2.3) ne laisse jamais voir un état à moitié modifié : un refus de règle et une
//! erreur au milieu d'un effet laissent à l'appelant exactement l'état qu'il a donné.
//!
//! Deux façons d'entrer dans l'arbitre, deux garanties : `advance`/`answer` empruntent l'état et travaillent sur leur
//! copie ; `advance_owned`/`answer_owned` le prennent, le rendent tel quel quand rien n'a lieu (un refus, un repos), et le
//! consomment sur une erreur — il n'y a alors plus d'état à relire, le compilateur le garantit.

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::deck;
use engine_cyberpunk::policy::CpuBehaviour;
use engine_cyberpunk::referee::{Advanced, Referee, Unserved};
use engine_cyberpunk::setup;
use engine_cyberpunk::state::{self, CURRENT, GameState, to_php_json};
use serde_json::Value;

fn vector(name: &str) -> Value {
    let path = format!("{}/tests/{name}-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn referee(state: &GameState) -> Referee {
    Referee::new(Chance::for_game(state.seed, None).unwrap())
}

/// Un refus rend l'état reçu, par les deux entrées ; `true` quand la réponse est bien refusée.
fn refused(referee: &Referee, state: &GameState, seat: i64, action: &str) -> bool {
    let (given, written) = (state.clone(), to_php_json(state));
    let borrowed = referee.answer(&given, seat, action).unwrap();
    let owned = referee.answer_owned(given.clone(), seat, action).unwrap();
    assert_eq!(borrowed, owned, "{action}");
    if borrowed.fact.is_some() {
        return false;
    }
    assert_eq!(&given, state, "{action} : l'état de l'appelant");
    assert_eq!(&owned.state, state, "{action} : l'état rendu par le refus");
    assert_eq!(to_php_json(&owned.state), written, "{action} : à l'octet");

    true
}

/// Des parties entières : à chaque demande, une action inconnue, le mauvais siège, et chaque réponse déjà donnée dans la
/// partie — légale autrefois, refusée ou non maintenant — laissent l'état tel quel quand elles sont refusées ; à chaque
/// état, les deux entrées de `advance` disent la même chose.
#[test]
fn un_refus_rend_exactement_l_etat_recu() {
    let book = CardBook::tracked().unwrap();
    let vector = vector("whole-game");
    let deck = deck::read(vector["decks"]["accepted"]["text"].as_str().unwrap(), &book).unwrap();
    let profile = CpuBehaviour::Baseline.profile().unwrap();
    let (mut refusals, mut rests) = (0, 0);
    for seed in 0..3 {
        let mut state = setup::origin(&deck, &deck, Some(seed));
        let referee = referee(&state);
        let mut given: Vec<String> = Vec::new();
        while state.result.is_none() {
            let before = state.clone();
            let borrowed = referee.advance(&before).unwrap();
            assert_eq!(before, state, "`advance` a touché l'état de l'appelant");
            let rested = match (referee.advance_owned(state).unwrap(), borrowed) {
                (Advanced::Taken(step), Some(same)) => {
                    assert_eq!(step, same);
                    state = step.state;
                    continue;
                }
                (Advanced::Rest(rested), None) => rested,
                (owned, borrowed) => panic!("{owned:?} et {borrowed:?}"),
            };
            assert_eq!(rested, before, "un repos a touché l'état");
            rests += 1;
            let offer = referee.offer(&rested).unwrap().unwrap();
            let (seat, action) = (offer.request().seat, profile.answer(&offer).unwrap().action_id);
            assert!(refused(&referee, &rested, seat, "no_such_action"));
            assert!(refused(&referee, &rested, 1 - seat, &action));
            refusals += 2;
            // Les dernières réponses de la partie : chaque règle du tour a l'occasion de refuser la sienne.
            for old in given.iter().rev().take(12) {
                refusals += i32::from(refused(&referee, &rested, seat, old));
            }
            if !given.contains(&action) {
                given.push(action.clone());
            }
            state = referee.answer_owned(rested, seat, &action).unwrap().state;
        }
        // La partie finie : plus rien n'est demandé, ni pris.
        assert!(refused(&referee, &state, 0, "pass_turn"));
        assert_eq!(referee.advance_owned(state.clone()).unwrap(), Advanced::Rest(state));
    }
    assert!(rests > 200, "{rests} demandes");
    assert!(refusals > 1_000, "{refusals} refus");
}

/// Une erreur APRÈS la première écriture. Une carte que le corpus ne connaît pas, posée au fond du deck du siège 1, ne
/// gêne aucune règle jusqu'à ce qu'un évènement soit entendu : chaque carte de l'état est alors un auditeur possible, et
/// la lecture échoue — l'instruction, elle, a déjà écrit (dans `verb-spend-heard`, la pièce est dépensée AVANT que sa
/// dépense ne soit entendue).
#[test]
fn une_erreur_au_milieu_d_un_effet_rend_exactement_l_etat_recu() {
    let mut failed: Vec<String> = Vec::new();
    for name in ["effects", "events", "gigs", "replacements", "verbs", "zone-verbs"] {
        for (case, entry) in vector(name)["advance"].as_object().unwrap() {
            if entry.get("declared").is_some_and(|declared| !declared.is_null()) {
                continue; // sans graine : son hasard est une déclaration
            }
            let sound = state::read(CURRENT, entry["state"].as_str().unwrap()).unwrap();
            let mut broken = sound.clone();
            let deck = &mut broken.seats[1].zones.deck;
            let Some(mut unknown) = sound.seats.iter().find_map(|seat| {
                let zones = &seat.zones;
                [&zones.deck, &zones.hand, &zones.field, &zones.legends]
                    .into_iter()
                    .find_map(|zone| zone.first().cloned())
            }) else {
                continue;
            };
            unknown.id = "s1-unknown".to_owned();
            unknown.card = "no-such-card".into();
            unknown.equipped_to = None;
            deck.push(unknown);

            let (given, written) = (broken.clone(), to_php_json(&broken));
            let referee = referee(&broken);
            let Err(error) = referee.advance(&given) else {
                continue;
            };
            assert!(matches!(error, Unserved::NotPorted(_)), "{name}/{case} : {error}");
            assert!(error.to_string().contains("no-such-card"), "{name}/{case} : {error}");
            assert_eq!(given, broken, "{name}/{case} : l'état de l'appelant");
            assert_eq!(to_php_json(&given), written, "{name}/{case} : à l'octet");
            // Et l'état reste jouable : la carte inconnue retirée, le pas attendu est pris.
            let mut repaired = given;
            repaired.seats[1].zones.deck.pop();
            assert_eq!(repaired, sound, "{name}/{case}");
            let step = referee.advance(&repaired).unwrap().unwrap();
            assert_eq!(step.write(), entry["result"].as_str().unwrap(), "{name}/{case}");
            failed.push(format!("{name}/{case}"));
        }
    }
    assert!(failed.iter().any(|case| case == "verbs/verb-spend-heard"), "{failed:?}");
    assert!(failed.len() >= 10, "{failed:?}");
}
