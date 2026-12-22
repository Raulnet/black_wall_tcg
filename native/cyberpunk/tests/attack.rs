//! Attaquer (cyberpunk E11/3.12) : la réponse `attack` à la demande `main_phase`, servie par la route `answer`, puis le
//! pas `open_react_step` servi par `advance`, contre le vecteur que le moteur PHP a rendu
//! (`tests/turn/attack-vector.json`, écrit par `tests/turn/attack-vector.php`) — chaque refus (`422`, sa règle et son
//! message), chaque attaque déclarée (`200` : le fait, `paid`, `skipped`, l'état) et le pas qui la suit, à l'octet ;
//! l'obligation d'attaquer de `pass_turn`. Un mot-clef qu'une ligne persistante donne (« this Unit has
//! {Adrenaline} », lu par `Persistents::had()`) est servi depuis la fiche 3.25 — le cas `adrenaline` du vecteur
//! y est comparé à l'octet. Depuis le rebase de la fiche 3.27 (B1), les lignes persistantes d'attaque et les
//! permissions (`AttackPermits`) sont lues par `Restrictions::inForce()` — les cas `corpo-self`, `jacked-in`,
//! `maxtac`, `sandayu`, `nadia`, `ruthless`, `valentino`, `gunpoint` et `order-persistent` du vecteur, rendus
//! par le PHP, les comparent à l'octet.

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

/// `legal-actions` sur l'état : l'offre de la demande ouverte (fiche 4.1), comparée à l'octet au vecteur.
/// `handle` y ajouterait `declared`, clef que la route ne lit pas.
fn offer(payload: &Value) -> Outcome {
    let body = json!({ "state": { "version": CURRENT, "payload": payload } });
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::LegalActions,
        body,
    })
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
        // Fiche 4.1 : l'offre de la demande ouverte, rendue par le PHP, comparée à l'octet.
        match offer(&payload) {
            Outcome::Answered(text) => {
                assert_eq!(text.as_str(), case["offer"].as_str().unwrap(), "{name}, l'offre")
            }
            other => panic!("{name}, l'offre : {other:?}"),
        }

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
    // 23 servis : les 21 du rebase plus `ruthless` (une autre Unit sans Lag vers le Gig area, review point 1)
    // et `yorinobu` (LAGGING_UNITS à durée contre une Unit dépensée, review point 5).
    assert_eq!(served, 23);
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
fn les_lignes_persistantes_d_attaque_et_les_permissions_sont_lues() {
    // Rebase 3.27 (B1) : `Restrictions::inForce()` lit les lignes persistantes AVANT les effets à durée, et
    // `AttackPermits` (forbidding, restricted, grants) les sert — chaque verdict ci-dessous est celui du
    // vecteur, rendu par le moteur PHP et comparé à l'octet par
    // `les_refus_les_attaques_declarees_et_le_pas_qui_suit_sont_ceux_du_php`. Les paires de réponses
    // discriminent : la même attaque change de verdict selon ce que la lecture fauxirait.
    let vector = vector();
    let payload = |name: &str| -> Value { serde_json::from_str(vector[name]["state"].as_str().unwrap()).unwrap() };
    let refused = |name: &str, action: &str, rule: &str, message: &str| {
        assert_eq!(
            answer(&payload(name), 0, action),
            Outcome::Refused(Refusal {
                code: "action_refused".to_owned(),
                rule: Some(rule.to_owned()),
                message: message.to_owned(),
            }),
            "{name}, {action}"
        );
    };
    let accepted = |name: &str, action: &str| {
        let outcome = answer(&payload(name), 0, action);
        assert!(!not_migrated(&outcome), "{name}, {action} : {outcome:?}");
        assert!(
            matches!(outcome, Outcome::Answered(_)),
            "{name}, {action} : {outcome:?}"
        );
    };

    // « This Unit can't attack » (Corpo Security) couvre SON attaquant (2.6) et pas une autre Unit —
    // s0-m91 garde son refus de Lag (9.3.1.1), pas le 2.6 qu'une couverture large lui donnerait.
    refused(
        "corpo-self",
        "attack:s0-m90,s1-gig",
        "2.6",
        "s0-m90 can't attack: « This Unit can't attack » (corpo-security) takes precedence.",
    );
    refused(
        "corpo-self",
        "attack:s0-m91,s1-m90",
        "9.3.1.1",
        "s0-m91 is lagging: a lagging Unit can't attack.",
    );
    // Jacked-in Voodoo Boy : sa condition est lue par `Persistents::active()` — tenue ici, refus 2.6.
    refused(
        "jacked-in",
        "attack:s0-m90,s1-gig",
        "2.6",
        "s0-m90 can't attack: « This Unit can't attack » (jacked-in-voodoo-boy) takes precedence.",
    );
    // MaxTac (« Rival Units can't attack the turn they're played ») : `played || lag` — sans Lag l'attaque
    // est servie, avec Lag le refus 2.6.
    accepted("maxtac", "attack:s0-m90,s1-gig");
    refused(
        "maxtac",
        "attack:s0-m94,s1-gig",
        "2.6",
        "s0-m94 can't attack: « Rival Units can't attack the turn they're played » (maxtac-suppression-team) takes precedence.",
    );
    // Sandayu (« … can attack rival Units the turn it's played ») : Lag levé (LAGGING_UNITS) contre une
    // Unit, pas contre le Gig area — la même attaque avec Lag change de verdict selon la cible.
    accepted("sandayu", "attack:s0-m94,s1-m90");
    refused(
        "sandayu",
        "attack:s0-m94,s1-gig",
        "9.3.1.1",
        "s0-m94 is lagging: a lagging Unit can't attack.",
    );
    // Nadia (« … their Gig area the turn it's played ») : Lag levé (LAGGING_GIG_AREA) contre le Gig area,
    // pas contre une Unit.
    accepted("nadia", "attack:s0-m94,s1-gig");
    refused(
        "nadia",
        "attack:s0-m94,s1-m90",
        "9.3.1.1",
        "s0-m94 is lagging: a lagging Unit can't attack.",
    );
    // Ruthless Lowlife (« can only attack rival Units ») : refus 9.3.2.3 vers le Gig area, accepté vers
    // une Unit.
    refused(
        "ruthless",
        "attack:s0-m90,s1-gig",
        "9.3.2.3",
        "s0-m90 can only attack rival Units.",
    );
    accepted("ruthless", "attack:s0-m90,s1-m90");
    // Valentino (« … ready Units with {Blocker ») : sa condition de Street Cred tenue dans les deux cas,
    // la cible prête est acceptée quand elle a {Blocker} (Rita Wheeler), refusée 9.3.2.1 sans (Psycho Squad).
    accepted("valentino", "attack:s0-m94,s1-m91");
    refused(
        "valentino-no-blocker",
        "attack:s0-m94,s1-m91",
        "9.3.2.1",
        "s1-m91 is ready: only a spent rival Unit is a valid attack target.",
    );
    // Gunpoint Diplomacy (ADR 0543) : l'effet à durée borné au prochain attack donne READY_UNITS — la
    // cible prête est acceptée (le cas `main` la refuse 9.3.2.1 sans la permission).
    accepted("gunpoint", "attack:s0-m90,s1-m91");
    // L'ordre du PHP : la ligne persistante répond AVANT l'effet à durée — Corpo Security sur l'attaquant
    // et Chrome Reverie qui le nomme, le message nomme corpo-security (le cas `reverie` nomme chrome-reverie).
    refused(
        "order-persistent",
        "attack:s0-m90,s1-gig",
        "2.6",
        "s0-m90 can't attack: « This Unit can't attack » (corpo-security) takes precedence.",
    );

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
