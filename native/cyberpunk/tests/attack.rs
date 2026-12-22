//! Attaquer (cyberpunk E11/3.12) : la réponse `attack` à la demande `main_phase`, servie par la route `answer`, puis le
//! pas `open_react_step` servi par `advance`, contre le vecteur que le moteur PHP a rendu
//! (`tests/turn/attack-vector.json`, écrit par `tests/turn/attack-vector.php`) — chaque refus (`422`, sa règle et son
//! message), chaque attaque déclarée (`200` : le fait, `paid`, `skipped`, l'état) et le pas qui la suit, à l'octet ;
//! l'obligation d'attaquer de `pass_turn`. Un mot-clef qu'une ligne persistante donne (« this Unit has
//! {Adrenaline} », lu par `Persistents::had()`) est servi depuis la fiche 3.25 — le cas `adrenaline` du vecteur
//! y est comparé à l'octet. Puis ce que ce port reconnaît sans l'exécuter et rend `501` (les permissions
//! d'attaquer lues via `Restrictions`, fiche 3.27).

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/turn/attack-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn handle(route: GameRoute, payload: &Value, extra: Value) -> Outcome {
    let mut body = json!({
        "state": { "version": CURRENT, "payload": payload },
        "declared": Value::Null,
    });
    if let Value::Object(more) = extra {
        body.as_object_mut().unwrap().extend(more);
    }
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest { route, body })
}

fn answer(payload: &Value, seat: i64, action: &str) -> Outcome {
    handle(GameRoute::Answer, payload, json!({"seat": seat, "action": action}))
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

/// Ce qu'une réponse servie a rendu en attente et marqué — (`effects.pending`, `effects.oncePerTurn`).
fn heard(played: &Value) -> (usize, usize) {
    let effects = &played["state"]["payload"]["effects"];
    (
        effects["pending"].as_array().unwrap().len(),
        effects["oncePerTurn"].as_array().unwrap().len(),
    )
}

/// L'état `main` du vecteur : le tour 3 du siège 0 ; au terrain du siège 0, Animals Wrecker `s0-m90` prête (qui porte
/// Mantis Blades `s0-m93`), Emergency Atlus `s0-m91` avec Lag, Psycho Squad `s0-m92` dépensée, Riding Nomad `s0-m94`
/// avec Lag ; au terrain du siège 1, Rockn Rockerboy `s1-m90` dépensée, Psycho Squad `s1-m91` prête ; un Gig au siège 1.
fn main_state() -> Value {
    serde_json::from_str(vector()["main"]["state"].as_str().unwrap()).unwrap()
}

#[test]
fn les_refus_les_attaques_declarees_et_le_pas_qui_suit_sont_ceux_du_php() {
    let vector = vector();
    let mut served = 0;
    for (name, case) in vector.as_object().unwrap() {
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        for expected in case["answers"].as_array().unwrap() {
            let seat = expected["seat"].as_i64().unwrap();
            let action = expected["action"].as_str().unwrap();
            let outcome = answer(&payload, seat, action);
            let Some(result) = expected["result"].as_str() else {
                let refusal = &expected["refusal"];
                let refused = Outcome::Refused(Refusal {
                    code: "action_refused".to_owned(),
                    rule: refusal["rule"].as_str().map(str::to_owned),
                    message: refusal["message"].as_str().unwrap().to_owned(),
                });
                assert_eq!(outcome, refused, "{name}, {action}");
                continue;
            };
            let answered = text(outcome);
            assert_eq!(answered, result, "{name}, {action}");
            served += 1;
            let Some(step) = expected["advance"].as_str() else {
                continue;
            };
            let after: Value = serde_json::from_str(&answered).unwrap();
            assert_eq!(
                text(advance(&after["state"]["payload"])),
                step,
                "{name}, {action}, open_react_step"
            );
        }
    }
    assert_eq!(served, 16);
}

#[test]
fn la_declaration_depense_l_attaquant_nomme_l_attaque_et_ferme_la_demande() {
    let state = main_state();
    let declared = result(answer(&state, 0, "attack:s0-m90,s1-gig"));
    assert_eq!(declared["paid"], json!([]));
    assert_eq!(declared["skipped"], json!([]));
    let mut expected = state.clone();
    expected["seats"][0]["zones"]["field"][0]["state"] = json!("spent");
    expected["attack"] = json!({"attacker": "s0-m90", "target": null, "step": "declare", "chosen": []});
    expected["request"] = Value::Null;
    assert_eq!(declared["state"]["payload"], expected);

    // `open_react_step` : l'attaque au pas `react`, le siège 1 demandé ; `phaseStep` ne bouge pas.
    let step = result(advance(&expected));
    let mut reacting = expected.clone();
    reacting["attack"]["step"] = json!("react");
    reacting["request"] = json!({"seat": 1, "kind": "react"});
    assert_eq!(step["state"]["payload"], reacting);
    // L'offre de la React Step et ses réponses sont servies depuis la fiche 3.13 : prouvées à l'octet par
    // `tests/react.rs` contre le vecteur `tests/turn/react-vector.json`.
    let Value::Object(body) = json!({"state": {"version": CURRENT, "payload": reacting}}) else {
        unreachable!()
    };
    let offer = CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::LegalActions,
        body,
    });
    assert!(!not_migrated(&offer), "{offer:?}");
    assert!(!not_migrated(&answer(&reacting, 1, "end_react_step")));
}

#[test]
fn une_attaque_dont_une_piece_a_quitte_le_terrain_prend_fin_au_pas_qui_ouvrirait_la_react_step() {
    // 9.6 : un état donné sans la boucle (`kept()` l'aurait déjà fini), l'attaquant absent du terrain.
    let mut state = main_state();
    state["request"] = Value::Null;
    state["attack"] = json!({"attacker": "s0-m99", "target": "s1-m90", "step": "declare", "chosen": []});
    let step = result(advance(&state));
    assert_eq!(
        step["step"],
        json!({"step": "open_react_step", "rules": ["9.6", "9.7"], "seat": 0, "revealed": {"ended": "9.6"}, "draws": []})
    );
    let mut expected = state.clone();
    expected["attack"] = Value::Null;
    expected["request"] = json!({"seat": 0, "kind": "main_phase"});
    assert_eq!(step["state"]["payload"], expected);
}

#[test]
fn les_pas_suivants_de_l_attaque() {
    let mut state = main_state();
    state["request"] = Value::Null;
    // `fight` est servi depuis la fiche 3.14 — le vecteur de la 3.14 (`tests/fight.rs`) le compare à l'octet.
    state["attack"] = json!({"attacker": "s0-m90", "target": "s1-m90", "step": "fight", "chosen": []});
    assert!(!not_migrated(&advance(&state)), "fight");
    // `steal` est servi depuis la fiche 3.15 contre le Gig area (`target` nulle) — le vecteur dédié le compare à l'octet.
    state["attack"] = json!({"attacker": "s0-m90", "target": null, "step": "steal", "chosen": []});
    assert!(!not_migrated(&advance(&state)), "steal");
    // La reprise de la React Step est servie depuis la fiche 3.18 : `resume_react_step` rouvre la demande `react`
    // du siège qui défend (9.11).
    state["attack"] = json!({"attacker": "s0-m90", "target": "s1-m90", "step": "react", "chosen": []});
    let step = result(advance(&state));
    assert_eq!(
        step["step"],
        json!({"step": "resume_react_step", "rules": ["9.11", "9.7"], "seat": 1, "revealed": [], "draws": []})
    );
    let mut expected = state.clone();
    expected["request"] = json!({"seat": 1, "kind": "react"});
    assert_eq!(step["state"]["payload"], expected);
    // Sans attaque, la demande `main_phase` rouverte (fiche 3.18) : `resume_main_phase` (10.11.1, 8.10).
    state["attack"] = Value::Null;
    let step = result(advance(&state));
    assert_eq!(
        step["step"],
        json!({"step": "resume_main_phase", "rules": ["10.11.1", "8.10"], "seat": 0, "revealed": [], "draws": []})
    );
    let mut expected = state.clone();
    expected["request"] = json!({"seat": 0, "kind": "main_phase"});
    assert_eq!(step["state"]["payload"], expected);
}

#[test]
fn un_effet_next_time_borne_reste_a_la_declaration() {
    // `Lasting::attacked()` ne finit pas un effet qu'un déclencheur créé a borné (`effects.N.effects.M`) : il finit à
    // son combat (fiche 3.14). Sa source n'imprime aucune instruction `attack`.
    let mut state = main_state();
    let lasting = json!([{
        "source": {"id": "s0-m95", "card": "emergency-atlus", "owner": 0, "seat": 0, "zone": "trash", "faceUp": true, "power": 4},
        "controller": 0, "line": 0, "at": "effects.0.effects.1", "cards": ["s0-m90"], "amount": null,
        "duration": "next_time_this_turn", "while": null, "turn": 3
    }]);
    state["effects"]["lasting"] = lasting.clone();
    let declared = result(answer(&state, 0, "attack:s0-m90,s1-gig"));
    assert_eq!(declared["state"]["payload"]["effects"]["lasting"], lasting);
}

#[test]
fn ce_que_l_attaque_fait_entendre_est_servi() {
    // Servi depuis la fiche 3.29, comparé à l'octet par le vecteur des événements entendus
    // (`tests/events_vector.rs`) : le {ATTACK} de l'attaquant (Pepe Najarro, cas `attack-pepe`), celui d'un Gear
    // qui lui est équipé (Kiroshi Optics, `attack-kiroshi`, et `attack-kiroshi-other` quand une autre Unit
    // attaque), « When a friendly ARASAKA Unit attacks » (Yorinobu Arasaka: Embracing Destruction,
    // `attack-yorinobu-friendly` et `attack-yorinobu-rival`), « When this Unit is spent » (Rita Wheeler,
    // `attack-rita`) et « When this Unit or Legend is spent » d'un Gear equipped à l'attaquant (Zetatech
    // Faceplate, `attack-gear-heard-spent`, et `attack-gear-other` pour une autre Unit). Ici la réponse SERVIE
    // est assertée, ce qui pend et ce qui se marque compris : un refus (422) ou un 400 ne la satisfait pas.
    let mut state = main_state();
    state["seats"][0]["zones"]["field"][0]["card"] = json!("pepe-najarro-working-doubles");
    assert_eq!(heard(&result(answer(&state, 0, "attack:s0-m90,s1-gig"))), (1, 0));
    let mut state = main_state();
    state["seats"][0]["zones"]["field"][1]["card"] = json!("kiroshi-optics");
    assert_eq!(heard(&result(answer(&state, 0, "attack:s0-m90,s1-gig"))), (1, 0));
    // Psycho Squad `s0-m92` attaque, Kiroshi Optics étant equipped à `s0-m90` : le Gear n'entend pas cette attaque.
    state["seats"][0]["zones"]["field"][3]["state"] = json!("ready");
    assert_eq!(heard(&result(answer(&state, 0, "attack:s0-m92,s1-gig"))), (0, 0));

    // Yorinobu au siège Rival : l'attaquant n'est pas une Unit friendly la sienne, rien n'est entendu.
    let mut state = main_state();
    state["seats"][1]["zones"]["field"].as_array_mut().unwrap().push(json!({
        "id": "s1-m96", "card": "yorinobu-arasaka-embracing-destruction", "owner": 1,
        "faceUp": true, "state": "ready", "lag": false, "equippedTo": Value::Null
    }));
    assert_eq!(heard(&result(answer(&state, 0, "attack:s0-m90,s1-gig"))), (0, 0));

    // Rita Wheeler qui attaque ; Zetatech Faceplate équipé à l'attaquant, pas à une autre Unit.
    let mut state = main_state();
    state["seats"][0]["zones"]["field"][0]["card"] = json!("rita-wheeler-no-stupid-questions");
    assert_eq!(heard(&result(answer(&state, 0, "attack:s0-m90,s1-gig"))), (1, 1));
    let mut state = main_state();
    state["seats"][0]["zones"]["field"][1]["card"] = json!("zetatech-faceplate");
    assert_eq!(heard(&result(answer(&state, 0, "attack:s0-m90,s1-gig"))), (1, 0));
    state["seats"][0]["zones"]["field"][3]["state"] = json!("ready");
    assert_eq!(heard(&result(answer(&state, 0, "attack:s0-m92,s1-gig"))), (0, 0));
}

#[test]
fn la_classe_sans_allegeance_et_l_ordre_des_interdictions_sont_ceux_du_php() {
    // Review 3.27 (C2) : `nocturne-class` — nocturne-op55-n1 (« A Unit can't attack until your next turn »,
    // L0, `effects.0.options.1.effects.0`) controlled par le siège 0, sans carte nommée : le bras SANS
    // allégeance de `ofClass()` (le côté vaut vrai par défaut) couvre l'attaquant du propre siège du
    // contrôleur — refus 2.6, et l'option 1 est résolue.
    let vector = vector();
    let payload: Value = serde_json::from_str(vector["nocturne-class"]["state"].as_str().unwrap()).unwrap();
    assert_eq!(
        answer(&payload, 0, "attack:s0-m90,s1-gig"),
        Outcome::Refused(Refusal {
            code: "action_refused".to_owned(),
            rule: Some("2.6".to_owned()),
            message: "s0-m90 can't attack: « A Unit can't attack until your next turn » (nocturne-op55-n1) takes precedence.".to_owned(),
        })
    );
    // Review 3.27 (C6) : `reverie-two` — deux interdictions `attack`/`cannot` en vigueur couvrant le même
    // attaquant (chrome-reverie qui le nomme, puis nocturne-op55-n1 en classe) : c'est la PREMIÈRE de
    // `effects.lasting` qui l'emporte (2.6) — le message nomme chrome-reverie, pas nocturne-op55-n1.
    let payload: Value = serde_json::from_str(vector["reverie-two"]["state"].as_str().unwrap()).unwrap();
    assert_eq!(
        answer(&payload, 0, "attack:s0-m90,s1-gig"),
        Outcome::Refused(Refusal {
            code: "action_refused".to_owned(),
            rule: Some("2.6".to_owned()),
            message: "s0-m90 can't attack: « A rival Unit can't attack until your next turn » (chrome-reverie) takes precedence.".to_owned(),
        })
    );
}

#[test]
fn une_permission_d_attaquer_n_est_pas_lue() {
    // Les permissions d'attaquer lues via `Restrictions` restent « non porté » : fiche 3.27.
    // « This Unit can't attack » (Corpo Security) sur l'attaquant ; sur une autre Unit, elle ne couvre qu'elle-même.
    // Ligne persistante : fiche 3.27.
    let mut state = main_state();
    state["seats"][0]["zones"]["field"][0]["card"] = json!("corpo-security");
    assert!(not_migrated(&answer(&state, 0, "attack:s0-m90,s1-gig")));
    let mut state = main_state();
    state["seats"][0]["zones"]["field"][3]["card"] = json!("corpo-security");
    assert!(!not_migrated(&answer(&state, 0, "attack:s0-m90,s1-gig")));

    // « Rival Units can't attack the turn they're played » (MaxTac Suppression Team) : sans Lag, l'attaque est servie
    // (le vecteur, `maxtac`) ; avec Lag, la ligne n'est pas lue (fiche 3.27).
    let mut state = main_state();
    let maxtac = json!({"id": "s1-m93", "card": "maxtac-suppression-team", "owner": 1, "faceUp": true, "state": "ready", "lag": false, "equippedTo": null});
    state["seats"][1]["zones"]["field"].as_array_mut().unwrap().push(maxtac);
    assert!(not_migrated(&answer(&state, 0, "attack:s0-m94,s1-gig")));

    // Un effet de Chrome Reverie (« A rival Unit can't attack until your next turn ») qui nomme l'attaquant le lui
    // interdit (2.6, le vecteur, `reverie`) ; sans carte nommée, sa CLASSE est lue depuis la fiche 3.27 et couvre
    // chaque Unit rivale du contrôleur — assertée SERVIE ici, le refus 2.6 du PHP (le vecteur, `reverie-class`,
    // et `reverie-class-friendly` pour le côté que la classe ne couvre pas).
    let mut state = main_state();
    state["effects"]["lasting"] = json!([{
        "source": {"id": "s1-m40", "card": "chrome-reverie", "owner": 1, "seat": 1, "zone": "trash", "faceUp": true, "power": null},
        "controller": 1, "line": 0, "at": "effects.0", "cards": [], "amount": null,
        "duration": "until_your_next_turn", "while": null, "turn": 2
    }]);
    assert_eq!(
        answer(&state, 0, "attack:s0-m90,s1-gig"),
        Outcome::Refused(Refusal {
            code: "action_refused".to_owned(),
            rule: Some("2.6".to_owned()),
            message: "s0-m90 can't attack: « A rival Unit can't attack until your next turn » (chrome-reverie) takes precedence.".to_owned(),
        })
    );

    // Adrenaline Converter (« … this Unit has {Adrenaline} ») équipé à une Unit qui a Lag est servi depuis la
    // fiche 3.25 (`Persistents::had()`) : le cas `adrenaline` du vecteur épingle ce que le PHP rend — la ligne
    // du Converter est conditionnée (« If a Rival controls at least 2 more Gigs than you »), non tenue ici, et
    // le PHP refuse l'attaque du Lag (9.3.1.1) — comparé à l'octet par
    // `les_refus_les_attaques_declarees_et_le_pas_qui_suit_sont_ceux_du_php`.
}
