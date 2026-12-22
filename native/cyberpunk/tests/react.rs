//! La React Step (cyberpunk E11/3.13) : l'offre de la demande `react` servie par la route `legal-actions`, et ses
//! réponses — `react_call_legend`, `end_react_step`, `block`, `react_play_program` — servies par la route `answer`,
//! contre le vecteur que le moteur PHP a rendu (`tests/turn/react-vector.json`, écrit par
//! `tests/turn/react-vector.php`) — chaque offre à l'octet, chaque refus (`422`, sa règle et son message), chaque
//! réponse acceptée (`200` : le fait, `paid`, `skipped`, l'état). La ligne persistante d'un attaquant « can't be
//! blocked » est lue depuis la fiche 3.25 (`Gestures::unblockable()`, condition comprise) : le cas `mt0d12` (aucun
//! Gig, « Null is no number », la condition ne tient pas, le PHP accepte le blocage) et le cas `mt0d12-cred` (2 ☆
//! contre 5, la condition tient, le PHP refuse par la règle ordinaire 10.22 et ne l'offre pas) sont comparés à
//! l'octet, l'offre comprise ; ce qu'un blocage fait entendre est exécuté depuis la fiche 3.29. Le texte d'un
//! Program joué en réaction est servi depuis la 3.21 (proposition de la review 3.22) et comparé à l'octet, sa suite
//! aussi — chaque pas de la résolution jusqu'à la reprise de la React Step (review 3.21, point 5, le cas
//! `program-suite` du vecteur) ; `react_activate` est jugée depuis la 3.28, son contrôle de validité lisant les
//! cibles depuis la 3.20. Depuis la review 3.25 (lot 3, point A7), l'OFFRE sous coût changé est comparée à
//! l'octet : `next-program` / `next-program-short` (un effet « your next Program » d'Alt Cunningham écrit en
//! `effects.lasting` change le coût de Cyberpsychosis en main — offerte et payée de 2 €$ avec deux Eddies,
//! refusée en nommant le coût changé 2 avec une seule) et `panam-rival-turn` / `panam-rival-turn-paid`
//! (`react_call_legend` sous Panam chez le siège non actif : le coût normal 1 €$ est nommé au refus, payé d'une
//! Eddie à l'acceptation — au tour de son contrôleur il serait gratuit, cas `panam` du vecteur d'appel).

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/turn/react-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn handle(route: GameRoute, payload: &Value, extra: Value) -> Outcome {
    // `legal-actions` ne lit que l'état ; `advance` et `answer` lisent aussi la déclaration.
    let mut body = json!({ "state": { "version": CURRENT, "payload": payload } });
    if route != GameRoute::LegalActions {
        body.as_object_mut().unwrap().insert("declared".to_owned(), Value::Null);
    }
    if let Value::Object(more) = extra {
        body.as_object_mut().unwrap().extend(more);
    }
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest { route, body })
}

fn answer(payload: &Value, seat: i64, action: &str) -> Outcome {
    handle(GameRoute::Answer, payload, json!({"seat": seat, "action": action}))
}

fn offer(payload: &Value) -> Outcome {
    handle(GameRoute::LegalActions, payload, json!({}))
}

fn advance(payload: &Value) -> Outcome {
    handle(GameRoute::Advance, payload, json!({}))
}

fn not_migrated(outcome: &Outcome) -> bool {
    matches!(outcome, Outcome::NotMigrated { .. })
}

fn text(outcome: Outcome) -> String {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    text.as_str().to_owned()
}

fn result(outcome: Outcome) -> Value {
    serde_json::from_str(&text(outcome)).unwrap()
}

/// Ce que l'arbitre dit ne pas porter, directement (`Referee::answer()` puis `Referee::offer()` :
/// `Unserved::NotPorted`) ; la route ne recopie pas ce nom dans son corps `501`.
fn not_ported_by_the_referee(payload: &Value, seat: i64, action: &str) -> String {
    let state = state::read(CURRENT, &payload.to_string()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    match referee.answer(&state, seat, action) {
        Err(Unserved::NotPorted(not_ported)) => not_ported.what,
        other => panic!("{action} : {other:?}"),
    }
}

fn offer_not_ported_by_the_referee(payload: &Value) -> String {
    let state = state::read(CURRENT, &payload.to_string()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    match referee.offer(&state) {
        Err(not_ported) => not_ported.what,
        other => panic!("l'offre : {other:?}"),
    }
}

/// L'état `main` du vecteur : le tour 3 du siège 0, l'attaque de `s0-m90` au pas `react` contre le Gig area, la
/// demande `react` ouverte au siège 1.
fn main_state() -> Value {
    serde_json::from_str(vector()["main"]["state"].as_str().unwrap()).unwrap()
}

#[test]
fn les_offres_et_les_reponses_sont_celles_du_php() {
    let vector = vector();
    let (mut offers, mut offers_not_ported, mut refused, mut served, mut not_ported) = (0, 0, 0, 0, 0);
    for (name, case) in vector.as_object().unwrap() {
        // `program-suite` a une forme à part (une réponse acceptée puis les pas chaînés) : elle est relue par
        // le test dédié `la_suite_d_un_program_joue_en_reaction_est_celle_du_php`.
        if !case["answers"].is_array() {
            continue;
        }
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        if let Some(fiche) = case["offerNotPorted"].as_str() {
            let outcome = offer(&payload);
            assert!(not_migrated(&outcome), "{name}, l'offre : {outcome:?}");
            let what = offer_not_ported_by_the_referee(&payload);
            assert!(what.contains(&format!("fiche {fiche}")), "{name}, l'offre : {what}");
            offers_not_ported += 1;
        } else {
            assert_eq!(
                text(offer(&payload)),
                case["offer"].as_str().unwrap(),
                "{name}, l'offre"
            );
            offers += 1;
        }
        for expected in case["answers"].as_array().unwrap() {
            let seat = expected["seat"].as_i64().unwrap();
            let action = expected["action"].as_str().unwrap();
            let outcome = answer(&payload, seat, action);
            if let Some(fiche) = expected["notPorted"].as_str() {
                assert!(not_migrated(&outcome), "{name}, {action} : {outcome:?}");
                let what = not_ported_by_the_referee(&payload, seat, action);
                assert!(what.contains(&format!("fiche {fiche}")), "{name}, {action} : {what}");
                not_ported += 1;
                continue;
            }
            if let Some(result) = expected["result"].as_str() {
                assert_eq!(text(outcome), result, "{name}, {action}");
                served += 1;
                continue;
            }
            let refusal = &expected["refusal"];
            assert_eq!(
                outcome,
                Outcome::Refused(Refusal {
                    code: "action_refused".to_owned(),
                    rule: refusal["rule"].as_str().map(str::to_owned),
                    message: refusal["message"].as_str().unwrap().to_owned(),
                }),
                "{name}, {action}"
            );
            refused += 1;
        }
    }
    // Quinze offres comparées à l'octet, aucune « non portée » ; vingt-quatre refus servis — dont celui
    // d'`react_activate` sur une Legend face cachée, jugé depuis la fiche 3.28, et depuis la fiche 3.25 celui du blocage sur un
    // attaquant « can't be blocked » dont la condition tient (`mt0d12-cred`, règle 10.22), et depuis la review 3.25
    // (lot 3) le refus d'un `react_play_program` dont le coût changé (2 €$, « your next Program » d'Alt Cunningham)
    // ne se paie pas (`next-program-short`, le message nommant le coût changé) et ceux de `react_call_legend`
    // sous Panam au tour du rival (`panam-rival-turn`, le coût normal 1 €$ nommé) —, seize réponses acceptées
    // comparées — dont, depuis la fiche 3.29, ce qu'un blocage entend (l'usage de {Blocker}, la
    // dépense), depuis la 3.20 branchée à la 3.28 l'activation de goro-takemura, depuis la 3.21 le texte d'un
    // Program {Quick} joué en réaction, et depuis la 3.25 le blocage sur un attaquant « can't be blocked » dont la
    // condition ne tient pas (`mt0d12`), et depuis la review 3.25 (lot 3) le `react_play_program` payé de son coût
    // changé (`next-program`, 2 Eddies) et le `react_call_legend` payé du coût normal sous Panam au tour du rival
    // (`panam-rival-turn-paid`, 1 Eddie) —, aucune réponse « non portée ».
    assert_eq!((offers, offers_not_ported), (15, 0));
    assert_eq!((refused, served, not_ported), (24, 16, 0));
}

#[test]
fn clore_la_react_step_passe_l_attaque_au_combat_ou_au_vol_et_ferme_la_demande() {
    let state = main_state();
    // Contre le Gig area (`target` nulle) : le pas `steal` (9.14), la demande fermée.
    let closed = result(answer(&state, 1, "end_react_step"));
    assert_eq!(closed["paid"], json!([]));
    assert_eq!(closed["skipped"], json!([]));
    let mut expected = state.clone();
    expected["attack"]["step"] = json!("steal");
    expected["request"] = Value::Null;
    assert_eq!(closed["state"]["payload"], expected);
    // Le pas qui suit est servi depuis la fiche 3.15 — `tests/steal.rs` le compare à l'octet.
    assert!(!not_migrated(&advance(&expected)), "steal servi depuis la 3.15");

    // Contre une Unit : le pas `fight`, servi depuis la fiche 3.14 — le pas lui-même est comparé à l'octet dans
    // `tests/fight.rs`.
    let mut unit = state.clone();
    unit["attack"]["target"] = json!("s1-m90");
    let closed = result(answer(&unit, 1, "end_react_step"));
    let mut expected = unit.clone();
    expected["attack"]["step"] = json!("fight");
    expected["request"] = Value::Null;
    assert_eq!(closed["state"]["payload"], expected);
    assert!(!not_migrated(&advance(&expected)), "fight servi depuis la 3.14");
}

#[test]
fn bloquer_depense_l_unit_la_cible_et_laisse_la_demande_ouverte() {
    let state = main_state();
    let blocked = result(answer(&state, 1, "block:s1-m95"));
    assert_eq!(blocked["paid"], json!([]));
    assert_eq!(blocked["skipped"], json!([]));
    let mut expected = state.clone();
    expected["seats"][1]["zones"]["field"][2]["state"] = json!("spent");
    expected["attack"]["target"] = json!("s1-m95");
    // 9.7 : la demande `react` reste ouverte, bloquer deux fois est permis (FAQ A3, A153).
    assert_eq!(blocked["state"]["payload"], expected);

    // L'appel d'une Legend en réaction paie, la retourne face visible et laisse la demande ouverte (9.8).
    let called = result(answer(&state, 1, "react_call_legend:s1-l1"));
    assert_eq!(called["paid"], json!(["s1-m07"]));
    let mut expected = state.clone();
    expected["seats"][1]["zones"]["eddies"][0]["state"] = json!("spent");
    expected["seats"][1]["zones"]["legends"][0]["faceUp"] = json!(true);
    expected["seats"][1]["calledThisTurn"] = json!("s1-l1");
    assert_eq!(called["state"]["payload"], expected);
}

#[test]
fn les_jugements_particuliers_de_la_react_step_sont_ceux_du_php() {
    let state = main_state();
    // `react_activate` est jugée depuis la fiche 3.28 : sur une Legend face cachée du Legends area, le refus
    // d'`activate` est servi (8.14, le message nommant l'action intérieure `activate:…`, comme le PHP).
    assert_eq!(
        answer(&state, 1, "react_activate:s1-l1,l0"),
        Outcome::Refused(Refusal {
            code: "action_refused".to_owned(),
            rule: Some("8.14".to_owned()),
            message: "`activate:s1-l1,l0` does not name a friendly face-up Unit or Legend, or a Gear equipped to one, and a line.".to_owned(),
        })
    );
    // Un Program {Quick} accepté : son texte devient en attente et la demande se ferme — servi depuis la
    // fiche 3.21 (proposition de la review 3.22), comme en Main Phase (3.9), comparé à l'octet par le cas
    // `main` du vecteur ci-dessus.
    let played = text(answer(&state, 1, "react_play_program:s1-m96"));
    let payload: Value = serde_json::from_str(&played).unwrap();
    assert_eq!(payload["state"]["payload"]["request"], Value::Null);
    let pending = payload["state"]["payload"]["effects"]["pending"].as_array().unwrap();
    assert_eq!(pending[0]["source"]["id"], "s1-m96");
    assert_eq!(pending[0]["source"]["zone"], Value::Null);
    // Un attaquant « can't be blocked » imprimé (MT0D12 Flathead) : sa ligne persistante est lue depuis la fiche
    // 3.25 (`Gestures::unblockable()`, condition comprise). Sur `mt0d12`, aucun Gig : « Null is no number »
    // (11.2.3, 2.10.2), la condition ne tient pas et le PHP accepte le blocage — servi, comparé à l'octet,
    // l'offre comprise. Sur `mt0d12-cred` (2 ☆ contre 5), la condition tient : le PHP refuse le blocage par la
    // règle ordinaire 10.22 et ne l'offre pas — servi aussi, comparé à l'octet. Les attendus viennent du vecteur.
    let mt0d12: Value = serde_json::from_str(vector()["mt0d12"]["state"].as_str().unwrap()).unwrap();
    let expected = &vector()["mt0d12"]["answers"][0];
    assert_eq!(expected["action"], "block:s1-m95");
    assert_eq!(
        text(answer(&mt0d12, 1, "block:s1-m95")),
        expected["result"].as_str().unwrap()
    );
    assert_eq!(text(offer(&mt0d12)), vector()["mt0d12"]["offer"].as_str().unwrap());
    let cred: Value = serde_json::from_str(vector()["mt0d12-cred"]["state"].as_str().unwrap()).unwrap();
    let expected = &vector()["mt0d12-cred"]["answers"][0];
    assert_eq!(expected["action"], "block:s1-m95");
    let refusal = &expected["refusal"];
    assert_eq!(
        answer(&cred, 1, "block:s1-m95"),
        Outcome::Refused(Refusal {
            code: "action_refused".to_owned(),
            rule: refusal["rule"].as_str().map(str::to_owned),
            message: refusal["message"].as_str().unwrap().to_owned(),
        })
    );
    assert_eq!(text(offer(&cred)), vector()["mt0d12-cred"]["offer"].as_str().unwrap());
    // Ce qu'un blocage entend — l'usage de {Blocker} (augmented-negotiators), la dépense (Rita Wheeler) — est
    // exécuté depuis la fiche 3.29 : les cas `heard` et `heard-spent` du vecteur le comparent à l'octet.
    // Une ligne {Quick} activée en jeu (goro-takemura) : son jugement lit les cibles du contrôle de validité
    // depuis la fiche 3.20 — la réponse est servie (acceptée, l'effet ouvert, comparée à l'octet par le cas
    // `quick-activated` du vecteur) et l'offre aussi.
    let mut goro = state.clone();
    goro["seats"][1]["zones"]["legends"][0]["card"] = json!("goro-takemura-vengeful-bodyguard");
    goro["seats"][1]["zones"]["legends"][0]["faceUp"] = json!(true);
    assert_eq!(
        text(answer(&goro, 1, "react_activate:s1-l1,l0")),
        vector()["quick-activated"]["answers"][0]["result"].as_str().unwrap()
    );
    // L'offre servie aussi, comparée à l'octet au rendu du PHP (nit de la review 3.28).
    assert_eq!(
        text(offer(&goro)),
        vector()["quick-activated"]["offer"].as_str().unwrap()
    );
}

/// La suite d'un Program {Quick} joué en réaction (review 3.21, point 5) : la réponse `react_play_program:s1-m96`
/// acceptée sur l'état `main`, puis chaque pas de la résolution de son texte jusqu'à la reprise de la React Step —
/// comparés à l'octet au rendu du PHP (le cas `program-suite` du vecteur, une forme à part).
#[test]
fn la_suite_d_un_program_joue_en_reaction_est_celle_du_php() {
    let vector = vector();
    let suite = &vector["program-suite"];
    let mut payload: Value = serde_json::from_str(suite["state"].as_str().unwrap()).unwrap();
    // La réponse acceptée : le texte du Program pend (source hors de toute zone), la demande se ferme.
    let served = text(answer(
        &payload,
        suite["answer"]["seat"].as_i64().unwrap(),
        suite["answer"]["action"].as_str().unwrap(),
    ));
    assert_eq!(
        served,
        suite["answer"]["result"].as_str().unwrap(),
        "la réponse acceptée"
    );
    let answered: Value = serde_json::from_str(&served).unwrap();
    payload = answered["state"]["payload"].clone();

    // Chaque pas chaîné : l'état d'entrée est le résultat du pas précédent, comme dans la boucle du PHP.
    let advances = suite["advances"].as_array().unwrap();
    assert_eq!(advances.len(), 4, "quatre pas jusqu'à la reprise de la React Step");
    let mut taken = Vec::new();
    for (index, entry) in advances.iter().enumerate() {
        let expected_in: Value = serde_json::from_str(entry["state"].as_str().unwrap()).unwrap();
        assert_eq!(payload, expected_in, "l'état d'entrée du pas {index}");
        let served = text(advance(&payload));
        assert_eq!(served, entry["result"].as_str().unwrap(), "le pas {index}");
        let step: Value = serde_json::from_str(&served).unwrap();
        payload = step["state"]["payload"].clone();
        taken.push(step);
    }
    let names: Vec<&str> = taken
        .iter()
        .map(|step| step["step"]["step"].as_str().unwrap())
        .collect();
    assert_eq!(
        names,
        [
            "open_effect",
            "resolve_instruction",
            "finish_effect",
            "resume_react_step"
        ]
    );

    // Le texte de Detonate (« Defeat a rival Gear with power 2 or less ») n'a aucune cible sur le terrain du
    // siège 0 : l'instruction est passée `no_choice`, sans demande.
    assert_eq!(taken[1]["step"]["revealed"]["passed"], json!("no_choice"));
    // La carte tenue par son effet va au trash (`Held::finished`), puis la demande `react` rouvre au siège 1
    // (9.11, 9.7) — la React Step reprend.
    assert_eq!(taken[2]["step"]["revealed"]["program"]["to"], json!("trash"));
    assert_eq!(payload["seats"][1]["zones"]["trash"][0]["id"], json!("s1-m96"));
    assert_eq!(payload["seats"][1]["zones"]["trash"][0]["faceUp"], json!(true));
    assert_eq!(payload["request"], json!({"seat": 1, "kind": "react"}));
    // La chaîne s'arrête là, comme le `null` du PHP : la demande ouverte attend une réponse — fiche 4.1,
    // `advance` rend la forme au repos `{"step":null,"skipped":[],"state":…}`, l'état reçu réécrit.
    let Outcome::Answered(rest) = advance(&payload) else {
        panic!("l'avance au repos n'est pas servie : {payload:?}")
    };
    let rest: Value = serde_json::from_str(rest.as_str()).unwrap();
    assert_eq!(rest["step"], Value::Null);
    assert_eq!(rest["skipped"], json!([]));
    assert_eq!(rest["state"]["payload"], payload);
}
