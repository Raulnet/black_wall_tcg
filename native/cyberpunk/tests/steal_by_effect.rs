//! Le vol d'un Gig par un effet lit les interdictions de vol (cyberpunk E14/0.4, ADR 0904) : chaque carte qui vole ainsi —
//! Gorilla Arms, Appetite for Destruction — contre chaque interdiction du corpus — Chrome Fang, Westbrook Netrunner —, le Gig
//! interdit absent de l'offre et refusé, les autres volables. Le vol d'une attaque, qui les lit par le même code, y est rejoué.
//!
//! Le voleur est la pièce : l'Unit équipée de Gorilla Arms (4.11.3, FAQ A100), l'Unit d'Appetite for Destruction (FAQ A43),
//! l'attaquant (11.5.1.1.1). L'interdiction l'emporte (2.6, FAQ A57, A61, A293), avant le choix (11.5.1.3) ; un vol sans Gig
//! permis ne se demande pas (10.7).

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

const FANG: &str = "chrome-fang";
const NETRUNNER: &str = "westbrook-netrunner";

/// Une Unit de power 6 ; avec Gorilla Arms (+3), 9.
const UNIT: &str = "psycho-squad";
/// Une Legend de power 6 aussi, jouée sur le terrain.
const LEGEND: &str = "v-streetkid";

fn handle(route: GameRoute, state: &Value, extra: Value) -> Outcome {
    let mut body = json!({ "state": { "version": CURRENT, "payload": state } });
    let object = body.as_object_mut().unwrap();
    if route != GameRoute::LegalActions {
        object.insert("declared".to_owned(), Value::Null);
    }
    object.extend(extra.as_object().unwrap().clone());
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest { route, body })
}

fn served(outcome: Outcome) -> Value {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    serde_json::from_str(text.as_str()).unwrap()
}

/// Les pas imposés jusqu'à la prochaine demande : l'état, et ce que chaque pas a montré.
fn until_asked(mut state: Value) -> (Value, Vec<Value>) {
    let mut steps = Vec::new();
    for _ in 0..20 {
        if !state["request"].is_null() {
            return (state, steps);
        }
        let result = served(handle(GameRoute::Advance, &state, json!({})));
        steps.push(result["step"].clone());
        state = result["state"]["payload"].clone();
    }
    panic!("aucune demande en vingt pas : {steps:?}");
}

fn answer(state: &Value, action: &str) -> Outcome {
    handle(GameRoute::Answer, state, json!({ "seat": 0, "action": action }))
}

/// Les dés que la demande ouverte offre, triés par leur nom.
fn offered(state: &Value) -> Vec<String> {
    let offer = served(handle(GameRoute::LegalActions, state, json!({})));
    let mut dice: Vec<String> = offer["offer"]["legalActions"]
        .as_array()
        .unwrap()
        .iter()
        .map(|action| action["id"].as_str().unwrap().split_once(':').unwrap().1.to_owned())
        .collect();
    dice.sort();
    dice
}

fn die(shape: &str, value: i64) -> Value {
    json!({ "owner": 1, "shape": shape, "value": value })
}

fn piece(id: &str, card: &str, owner: i64, state: Value, equipped: Value) -> Value {
    json!({ "id": id, "card": card, "owner": owner, "faceUp": true, "state": state, "lag": false, "equippedTo": equipped })
}

fn lasting(card: &str) -> Value {
    json!({
        "source": { "id": "s1-m95", "card": card, "owner": 1, "seat": 1, "zone": "trash", "faceUp": true, "power": null },
        "controller": 1, "line": 0, "at": "effects.0", "cards": [], "amount": null,
        "duration": "until_your_next_turn", "while": null, "turn": 2
    })
}

/// Une attaque au pas `step`, l'attaquant `s0-m90` au siège 0, les Gigs du rival et l'interdiction donnés.
fn attacking(thief: &str, gigs: &[Value], bar: Option<&str>) -> Value {
    let vector: Value = serde_json::from_str(include_str!("turn/steal-vector.json")).unwrap();
    let mut state: Value = serde_json::from_str(vector["choice-one"]["state"].as_str().unwrap()).unwrap();
    state["request"] = Value::Null;
    state["attack"] = json!({ "attacker": "s0-m90", "target": null, "step": "steal", "chosen": [] });
    state["effects"]["lasting"] = bar.map(lasting).into_iter().collect();
    state["seats"][0]["zones"]["field"] = json!([piece("s0-m90", thief, 0, json!("spent"), Value::Null)]);
    state["seats"][0]["zones"]["gig"] = json!([]);
    state["seats"][1]["zones"]["field"] = json!([]);
    state["seats"][1]["zones"]["gig"] = json!(gigs);
    let left: Vec<Value> = [("d4", 4), ("d6", 6), ("d8", 8), ("d10", 10), ("d12", 12), ("d20", 20)]
        .into_iter()
        .filter(|(shape, _)| gigs.iter().all(|gig| gig["shape"] != *shape))
        .map(|(shape, value)| die(shape, value))
        .collect();
    state["seats"][1]["zones"]["fixer"] = json!(left);
    state
}

/// Gorilla Arms sur l'attaquant, qui a déjà choisi `chosen` : le vol de l'attaque, puis celui de l'effet demandé.
fn gorilla(thief: &str, gigs: &[Value], chosen: &[&str], bar: Option<&str>) -> (Value, Vec<Value>) {
    until_asked(gorilla_attacking(thief, gigs, chosen, bar))
}

/// Le même état, avant que rien ne soit volé.
fn gorilla_attacking(thief: &str, gigs: &[Value], chosen: &[&str], bar: Option<&str>) -> Value {
    let mut state = attacking(thief, gigs, bar);
    let field = state["seats"][0]["zones"]["field"].as_array_mut().unwrap();
    field.push(piece("s0-m93", "gorilla-arms", 0, Value::Null, json!("s0-m90")));
    state["attack"]["chosen"] = chosen
        .iter()
        .map(|shape| json!({ "owner": 1, "shape": shape }))
        .collect();
    state
}

/// Appetite for Destruction attend que l'attaquant gagne le combat qui se résout : il vole aussi un Gig.
fn appetite(thief: &str, gigs: &[Value], bar: Option<&str>) -> (Value, Vec<Value>) {
    let mut state = attacking(thief, gigs, bar);
    state["seats"][1]["zones"]["field"] = json!([piece(
        "s1-m90",
        "sasha-yakovleva-won-t-let-you-down",
        1,
        json!("spent"),
        Value::Null
    )]);
    state["attack"]["target"] = json!("s1-m90");
    state["attack"]["step"] = json!("fight");
    let actor = "effects.0.trigger.event.actor";
    state["effects"]["delayed"] = json!([{
        "source": { "id": "s0-m95", "card": "appetite-for-destruction", "owner": 0, "seat": 0, "zone": "trash", "faceUp": true, "power": null },
        "controller": 0, "line": 0, "at": "effects.0", "timing": "next_time_this_turn", "turn": 3,
        "bound": [{ "at": actor, "cards": ["s0-m90"], "dice": [], "seats": [], "amount": null, "option": null }]
    }]);
    until_asked(state)
}

/// Le Gig refusé l'est, le Gig permis est volé.
fn refuses_then_steals(state: &Value, barred: &str, allowed: &str) {
    assert_eq!(state["request"]["kind"], "choose_targets");
    let Outcome::Refused(refusal) = answer(state, &format!("choose_targets:{barred}")) else {
        panic!("{barred} est choisi malgré l'interdiction")
    };
    assert_eq!(refusal.code, "action_refused");
    let after = served(answer(state, &format!("choose_targets:{allowed}")));
    let (after, steps) = until_asked(after["state"]["payload"].clone());
    let stolen = steps.iter().find(|step| step["revealed"]["verb"] == "steal").unwrap();
    assert_eq!(stolen["revealed"]["gigs"][0]["die"], allowed);
    let gigs = after["seats"][0]["zones"]["gig"].as_array().unwrap();
    assert!(
        gigs.iter()
            .any(|gig| format!("s1-{}", gig["shape"].as_str().unwrap()) == allowed)
    );
}

/// Aucun Gig permis : rien ne se demande (10.7), aucun ne part par l'effet.
fn steals_nothing(state: &Value, steps: &[Value], left: usize) {
    assert_eq!(state["request"]["kind"], "main_phase", "{steps:?}");
    assert_eq!(state["seats"][1]["zones"]["gig"].as_array().unwrap().len(), left);
}

#[test]
fn gorilla_arms_n_offre_pas_un_gig_que_chrome_fang_protege() {
    // Power 9 : le d12 à 12 est plus haut, le d20 à 9 est égal à la power, donc volable (FAQ A59).
    let gigs = [die("d4", 1), die("d6", 5), die("d12", 12), die("d20", 9)];
    let (free, _) = gorilla(UNIT, &gigs, &["d4"], None);
    assert_eq!(offered(&free), ["s1-d12", "s1-d20", "s1-d6"]);
    let (barred, _) = gorilla(UNIT, &gigs, &["d4"], Some(FANG));
    assert_eq!(offered(&barred), ["s1-d20", "s1-d6"]);
    refuses_then_steals(&barred, "s1-d12", "s1-d20");

    let (none, steps) = gorilla(UNIT, &[die("d4", 1), die("d12", 12)], &["d4"], Some(FANG));
    steals_nothing(&none, &steps, 1);
}

#[test]
fn gorilla_arms_n_offre_pas_un_gig_que_westbrook_netrunner_protege() {
    // Power 9, une Legend : le d6 à 5 est plus bas, le d10 à 9 est égal.
    let gigs = [die("d6", 5), die("d10", 9), die("d12", 12), die("d20", 20)];
    let (free, _) = gorilla(LEGEND, &gigs, &["d20"], None);
    assert_eq!(offered(&free), ["s1-d10", "s1-d12", "s1-d6"]);
    let (barred, _) = gorilla(LEGEND, &gigs, &["d20"], Some(NETRUNNER));
    assert_eq!(offered(&barred), ["s1-d10", "s1-d12"]);
    refuses_then_steals(&barred, "s1-d6", "s1-d10");
    // « rival Legends » : une Unit qui n'est pas une Legend n'est pas couverte.
    let (unit, _) = gorilla(UNIT, &gigs, &["d20"], Some(NETRUNNER));
    assert_eq!(offered(&unit), ["s1-d10", "s1-d12", "s1-d6"]);

    let (none, steps) = gorilla(LEGEND, &[die("d6", 5), die("d20", 20)], &["d20"], Some(NETRUNNER));
    steals_nothing(&none, &steps, 1);
}

#[test]
fn appetite_for_destruction_n_offre_pas_un_gig_que_chrome_fang_protege() {
    // Power 6.
    let gigs = [die("d6", 5), die("d8", 6), die("d12", 12)];
    let (free, _) = appetite(UNIT, &gigs, None);
    assert_eq!(offered(&free), ["s1-d12", "s1-d6", "s1-d8"]);
    let (barred, _) = appetite(UNIT, &gigs, Some(FANG));
    assert_eq!(offered(&barred), ["s1-d6", "s1-d8"]);
    refuses_then_steals(&barred, "s1-d12", "s1-d8");

    let (none, steps) = appetite(UNIT, &[die("d12", 12)], Some(FANG));
    steals_nothing(&none, &steps, 1);
}

#[test]
fn appetite_for_destruction_n_offre_pas_un_gig_que_westbrook_netrunner_protege() {
    // Power 6, une Legend.
    let gigs = [die("d6", 5), die("d8", 6), die("d12", 12)];
    let (free, _) = appetite(LEGEND, &gigs, None);
    assert_eq!(offered(&free), ["s1-d12", "s1-d6", "s1-d8"]);
    let (barred, _) = appetite(LEGEND, &gigs, Some(NETRUNNER));
    assert_eq!(offered(&barred), ["s1-d12", "s1-d8"]);
    refuses_then_steals(&barred, "s1-d6", "s1-d8");
    let (unit, _) = appetite(UNIT, &gigs, Some(NETRUNNER));
    assert_eq!(offered(&unit), ["s1-d12", "s1-d6", "s1-d8"]);

    let (none, steps) = appetite(LEGEND, &[die("d6", 5)], Some(NETRUNNER));
    steals_nothing(&none, &steps, 1);
}

#[test]
fn le_vol_d_une_attaque_n_offre_pas_un_gig_interdit() {
    let gigs = [die("d6", 5), die("d8", 6), die("d12", 12)];
    for (thief, bar, allowed, barred) in [
        (UNIT, FANG, ["s1-d6", "s1-d8"], "s1-d12"),
        (LEGEND, NETRUNNER, ["s1-d12", "s1-d8"], "s1-d6"),
    ] {
        let (free, _) = until_asked(attacking(thief, &gigs, None));
        assert_eq!(offered(&free), ["s1-d12", "s1-d6", "s1-d8"]);
        let (state, _) = until_asked(attacking(thief, &gigs, Some(bar)));
        assert_eq!(state["request"]["kind"], "steal");
        assert_eq!(offered(&state), allowed, "{bar}");
        let Outcome::Refused(refusal) = answer(&state, &format!("steal_gig:{barred}")) else {
            panic!("{barred} est choisi malgré {bar}")
        };
        assert_eq!(refusal.rule.as_deref(), Some("11.5.1.3"));
        assert!(refusal.message.contains(bar), "{}", refusal.message);
        served(answer(&state, &format!("steal_gig:{}", allowed[0])));
    }
}

/// **La limite du voleur parti** (`document/engine/README.md#le-voleur-parti`, ADR 0905) : figée ici, pas approuvée.
///
/// Gorilla Arms attend, son vol pas encore résolu, et un autre effet du même siège vainc l'Unit d'abord (10.12). Cet autre
/// effet, « Each player defeats one of their Units » (Live with the Aftermath), est ajouté à la main dans l'état ; c'est le
/// moteur qui joue la défaite, et le Gear part avec l'Unit (11.6.3).
#[test]
fn le_vol_de_gorilla_arms_est_celui_du_joueur_quand_l_unit_est_partie() {
    // Power 9 : Chrome Fang protège le d12 à 12 d'une Unit ; Westbrook Netrunner, le d6 à 5 d'une Legend.
    let gigs = [die("d4", 1), die("d6", 5), die("d12", 12)];
    let all = ["s1-d12", "s1-d6"];
    for (thief, bar, allowed, zone) in [(UNIT, FANG, "s1-d6", "trash"), (LEGEND, NETRUNNER, "s1-d12", "removed")] {
        let mut state = gorilla_attacking(thief, &gigs, &["d4"], Some(bar));
        // « When a friendly Unit steals a d6 » : elle entend un vol d'Unit, pas celui d'un joueur.
        let field = state["seats"][0]["zones"]["field"].as_array_mut().unwrap();
        field.push(piece("s0-m94", "6th-street-recruits", 0, json!("ready"), Value::Null));
        while state["effects"]["pending"] == json!([]) {
            state = served(handle(GameRoute::Advance, &state, json!({})))["state"]["payload"].clone();
        }

        let (stays, _) = until_asked(state.clone());
        assert_eq!(offered(&stays), [allowed], "{bar} : tant que l'Unit est là");

        state["effects"]["sequence"] = json!(2);
        let pending = state["effects"]["pending"].as_array_mut().unwrap();
        pending.push(json!({
            "id": 2, "controller": 0, "line": 0, "trigger": null, "node": null, "bound": [],
            "source": { "id": "s0-m95", "card": "live-with-the-aftermath", "owner": 0, "seat": 0, "zone": "trash", "faceUp": true, "power": null }
        }));
        let (ordering, _) = until_asked(state);
        assert_eq!(ordering["request"]["kind"], "order_effects");
        let defeating = served(answer(&ordering, "resolve_effect:e2"))["state"]["payload"].clone();
        let (defeating, _) = until_asked(defeating);
        let gone = served(answer(&defeating, "choose_targets:s0-m90"))["state"]["payload"].clone();
        let (gone, _) = until_asked(gone);
        let ids = |zone: &str| gone["seats"][0]["zones"][zone].to_string();
        assert!(ids(zone).contains("s0-m90") && ids("trash").contains("s0-m93"));

        assert_eq!(gone["request"]["kind"], "choose_targets");
        assert_eq!(offered(&gone), all, "{bar} ne couvre plus personne");
        // Le Gig protégé se vole ; le d6, sans qu'une Unit l'ait volé.
        for gig in all {
            let after = served(answer(&gone, &format!("choose_targets:{gig}")))["state"]["payload"].clone();
            let (_, steps) = until_asked(after);
            let stolen = steps.iter().find(|step| step["revealed"]["verb"] == "steal").unwrap();
            assert_eq!(stolen["revealed"]["gigs"][0]["die"], gig);
            assert_eq!(stolen["revealed"]["pending"], 0, "aucune Unit n'a volé");
        }
    }
    // Le témoin : volé par l'Unit encore là, le même d6 est entendu.
    let mut state = gorilla_attacking(UNIT, &gigs, &["d4"], Some(FANG));
    let field = state["seats"][0]["zones"]["field"].as_array_mut().unwrap();
    field.push(piece("s0-m94", "6th-street-recruits", 0, json!("ready"), Value::Null));
    let (state, _) = until_asked(state);
    let after = served(answer(&state, "choose_targets:s1-d6"))["state"]["payload"].clone();
    let (_, steps) = until_asked(after);
    let stolen = steps.iter().find(|step| step["revealed"]["verb"] == "steal").unwrap();
    assert_eq!(stolen["revealed"]["pending"], 1);
}
