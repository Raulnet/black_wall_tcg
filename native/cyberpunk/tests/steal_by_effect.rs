//! Le vol d'un Gig par un effet lit les interdictions de vol (cyberpunk E14/0.4, ADR 0904) : chaque carte qui vole ainsi —
//! Gorilla Arms, Appetite for Destruction — contre chaque interdiction du corpus — Chrome Fang, Westbrook Netrunner —, le Gig
//! interdit absent de l'offre et refusé, les autres volables. Le vol d'une attaque, qui les lit par le même code, y est rejoué.
//!
//! Le voleur est la pièce : l'Unit équipée de Gorilla Arms (4.11.3, FAQ A100), l'Unit d'Appetite for Destruction (FAQ A43),
//! l'attaquant (11.5.1.1.1). L'interdiction l'emporte (2.6, FAQ A57, A61, A293), avant le choix (11.5.1.3) ; un vol sans Gig
//! permis ne se demande pas (10.7).
//!
//! Parti avant la résolution, il reste le voleur, lu comme il était juste avant (10.10.1 ; cyberpunk E14/4.3, ADR 0906,
//! ADR 0907).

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
    until_asked(appetite_fighting(thief, gigs, bar))
}

/// Le même état, avant le combat.
fn appetite_fighting(thief: &str, gigs: &[Value], bar: Option<&str>) -> Value {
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
    state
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

/// Quatre Gigs, un sous chaque power que ces tests donnent au voleur : 6 imprimée, 9 avec un Gear, 11 avec un bonus de plus.
fn four_gigs() -> [Value; 4] {
    [die("d6", 5), die("d8", 8), die("d10", 10), die("d12", 12)]
}

/// Une carte de plus au terrain du siège 0.
fn joined(mut state: Value, card: Value) -> Value {
    state["seats"][0]["zones"]["field"].as_array_mut().unwrap().push(card);
    state
}

/// « When a friendly Unit steals a d6 » : elle entend un vol d'Unit, pas celui d'un joueur.
fn listening(state: Value) -> Value {
    joined(
        state,
        piece("s0-m94", "6th-street-recruits", 0, json!("ready"), Value::Null),
    )
}

/// Un Gear de power 3 sur le voleur, et « +2 power this turn ».
fn strengthened(state: Value) -> Value {
    let mut state = joined(state, piece("s0-m93", "gorilla-arms", 0, Value::Null, json!("s0-m90")));
    let bonus = json!({
        "source": { "id": "s0-m90", "card": state["seats"][0]["zones"]["field"][0]["card"], "owner": 0, "seat": 0, "zone": "field", "faceUp": true, "power": null },
        "controller": 0, "line": 0, "at": "effects.0", "cards": ["s0-m90"], "amount": 2,
        "duration": "this_turn", "while": null, "turn": 3
    });
    state["effects"]["lasting"].as_array_mut().unwrap().push(bonus);
    state
}

/// Les pas imposés jusqu'à ce que le vol de l'effet attende.
fn until_pending(mut state: Value) -> Value {
    while state["effects"]["pending"] == json!([]) {
        state = served(handle(GameRoute::Advance, &state, json!({})))["state"]["payload"].clone();
    }
    state
}

/// Un effet du siège `seat` ajouté à la main derrière ceux qui attendent ; aucune carte du corpus n'en met un à ce moment.
fn with_pending(mut state: Value, seat: i64, id: &str, card: &str, line: i64, trigger: Value) -> Value {
    let rank = state["effects"]["sequence"].as_i64().unwrap() + 1;
    state["effects"]["sequence"] = json!(rank);
    state["effects"]["pending"].as_array_mut().unwrap().push(json!({
        "id": rank, "controller": seat, "line": line, "trigger": trigger, "node": null, "bound": [],
        "source": { "id": id, "card": card, "owner": seat, "seat": seat, "zone": "trash", "faceUp": true, "power": null }
    }));
    state
}

/// Le vol de l'effet attend, et un autre effet du même siège, choisi d'abord (10.12), vainc le voleur : « Each player defeats
/// one of their Units » (Live with the Aftermath). C'est le moteur qui joue la défaite, et le Gear part avec l'Unit
/// (11.6.3). Rend l'état juste après elle, et celui où le vol se demande.
fn defeated_first(state: Value) -> (Value, Value) {
    let pending = with_pending(
        until_pending(state),
        0,
        "s0-m95",
        "live-with-the-aftermath",
        0,
        Value::Null,
    );
    let rank = pending["effects"]["sequence"].clone();
    let (ordering, _) = until_asked(pending);
    assert_eq!(ordering["request"]["kind"], "order_effects");
    let (defeating, _) = until_asked(accepted(&ordering, &format!("resolve_effect:e{rank}")));
    let mut left = accepted(&defeating, "choose_targets:s0-m90");
    let on_field = |state: &Value| state["seats"][0]["zones"]["field"].to_string().contains("\"s0-m90\"");
    while on_field(&left) {
        left = served(handle(GameRoute::Advance, &left, json!({})))["state"]["payload"].clone();
    }
    let (gone, _) = until_asked(left.clone());
    (left, gone)
}

fn accepted(state: &Value, action: &str) -> Value {
    served(answer(state, action))["state"]["payload"].clone()
}

/// Combien d'effets le vol de `gig` a fait attendre.
fn heard(state: &Value, gig: &str) -> i64 {
    let (_, steps) = until_asked(accepted(state, &format!("choose_targets:{gig}")));
    let stolen = steps.iter().find(|step| step["revealed"]["verb"] == "steal").unwrap();
    assert_eq!(stolen["revealed"]["gigs"][0]["die"], gig);
    stolen["revealed"]["pending"].as_i64().unwrap()
}

/// Le voleur est parti dans `zone` ; l'effet garde `field` et la power `power` ; seuls les Gigs `allowed` sont offerts, les
/// autres refusés, et le d6 volé est entendu comme le vol d'une Unit.
fn steals_as_it_was(state: Value, zone: &str, power: i64, allowed: &[&str]) {
    let (left, gone) = defeated_first(listening(state));
    assert!(gone["seats"][0]["zones"][zone].to_string().contains("\"s0-m90\""));
    assert_eq!(
        left["effects"]["pending"][0]["thief"],
        json!({ "zone": "field", "power": power })
    );

    assert_eq!(gone["request"]["kind"], "choose_targets");
    assert_eq!(offered(&gone), allowed);
    for gig in ["s1-d6", "s1-d8", "s1-d10", "s1-d12"] {
        if allowed.contains(&gig) {
            assert_eq!(heard(&gone, gig), i64::from(gig == "s1-d6"), "{gig}");
        } else {
            let Outcome::Refused(refusal) = answer(&gone, &format!("choose_targets:{gig}")) else {
                panic!("{gig} est choisi malgré l'interdiction")
            };
            assert_eq!(refusal.code, "action_refused");
        }
    }
}

#[test]
fn le_voleur_de_gorilla_arms_reste_l_unit_partie() {
    // Power 6, 9 avec Gorilla Arms : Chrome Fang protège ce qui est plus haut, Westbrook Netrunner ce qui est plus bas.
    let gigs = [[die("d4", 1)].as_slice(), &four_gigs()].concat();
    let state = |thief, bar| gorilla_attacking(thief, &gigs, &["d4"], Some(bar));
    steals_as_it_was(state(UNIT, FANG), "trash", 9, &["s1-d6", "s1-d8"]);
    steals_as_it_was(state(LEGEND, FANG), "removed", 9, &["s1-d6", "s1-d8"]);
    steals_as_it_was(state(LEGEND, NETRUNNER), "removed", 9, &["s1-d10", "s1-d12"]);
    // « rival Legends » : une Unit partie n'en est pas une.
    let all = ["s1-d10", "s1-d12", "s1-d6", "s1-d8"];
    steals_as_it_was(state(UNIT, NETRUNNER), "trash", 9, &all);
}

#[test]
fn le_voleur_d_appetite_for_destruction_reste_l_unit_partie() {
    let gigs = four_gigs();
    let state = |thief, bar| appetite_fighting(thief, &gigs, Some(bar));
    // Un Gear et un bonus à durée, perdus au départ, comptent encore : 6 + 3 + 2.
    let eleven = strengthened(state(UNIT, FANG));
    steals_as_it_was(eleven, "trash", 11, &["s1-d10", "s1-d6", "s1-d8"]);
    // Une Legend du terrain est une Unit (4.2.1), partie aussi.
    steals_as_it_was(state(LEGEND, FANG), "removed", 6, &["s1-d6"]);
    let eleven = strengthened(state(LEGEND, NETRUNNER));
    steals_as_it_was(eleven, "removed", 11, &["s1-d12"]);
}

#[test]
fn un_etat_1_16_dont_le_voleur_est_parti_se_relit_et_se_joue() {
    let (left, _) = defeated_first(strengthened(appetite_fighting(UNIT, &four_gigs(), Some(FANG))));
    let read = |version: &str, payload: &Value| {
        let body = json!({ "state": { "version": version, "payload": payload }, "declared": null });
        let Value::Object(body) = body else { unreachable!() };
        CyberpunkEngine.handle(&EngineRequest {
            route: GameRoute::Advance,
            body,
        })
    };
    let Outcome::UnreadableState { message } = read("1.16", &left) else {
        panic!("la clef de la 1.17 est lue dans un payload 1.16")
    };
    assert!(message.contains("since 1.17"), "{message}");

    let mut before = left;
    before["effects"]["pending"][0].as_object_mut().unwrap().remove("thief");
    let state = served(read("1.16", &before))["state"]["payload"].clone();
    // Sa dernière power, 11, n'y est pas : c'est l'imprimée, 6, qui se lit.
    assert_eq!(offered(&until_asked(state).0), ["s1-d6"]);
}

/// « another friendly Unit steals a Gig with value less than its power » (Rogue Amendiares: Queen of the Afterlife) lit la
/// dernière power du voleur parti, 9 : le d8 à 8 est entendu, le d10 à 10 non.
#[test]
fn rogue_amendiares_lit_la_derniere_power_du_voleur_parti() {
    let gigs = [[die("d20", 20)].as_slice(), &four_gigs()].concat();
    let rogue = piece(
        "s0-m94",
        "rogue-amendiares-queen-of-the-afterlife",
        0,
        json!("ready"),
        Value::Null,
    );
    for thief in [UNIT, LEGEND] {
        // Le vol de l'attaque prend le d20 à 20, qu'elle n'entend pas : le sien reste à venir ce tour.
        let state = joined(gorilla_attacking(thief, &gigs, &["d20"], None), rogue.clone());
        let (_, gone) = defeated_first(state);
        assert_eq!(heard(&gone, "s1-d8"), 1, "{thief}");
        assert_eq!(heard(&gone, "s1-d10"), 0, "{thief}");
    }
}

/// Le Gear vaincu à la React Step, avant le vol : l'Unit ne le porte plus quand elle vole, rien ne se déclenche (ADR 0907).
/// Detonate, le seul « Quick » du corpus qui vainc un Gear, s'arrête à une power de 2 ; l'effet du rival est donc celui de
/// Heywood Ripperdoc, « You may defeat a Gear », ajouté à la main.
#[test]
fn gorilla_arms_vaincu_pendant_la_reaction_ne_donne_aucun_second_vol() {
    let reacting = |defeated: bool| {
        let gigs = [die("d6", 5), die("d8", 8)];
        let mut state = gorilla_attacking(UNIT, &gigs, &[], None);
        state["attack"]["step"] = json!("react");
        if defeated {
            state["effects"]["resolver"] = Value::Null;
            state["seats"][1]["zones"]["trash"]
                .as_array_mut()
                .unwrap()
                .insert(0, piece("s1-m96", "heywood-ripperdoc", 1, Value::Null, Value::Null));
            state = with_pending(state, 1, "s1-m96", "heywood-ripperdoc", 0, json!(0));
        }
        let mut stolen = Vec::new();
        for _ in 0..20 {
            let (asked, steps) = until_asked(state);
            let taken = steps
                .iter()
                .filter(|step| step["step"] == "steal" || step["revealed"]["verb"] == "steal");
            stolen.extend(taken.cloned());
            let kind = asked["request"]["kind"].as_str().unwrap();
            if kind == "main_phase" {
                return (asked, stolen);
            }
            let offer = served(handle(GameRoute::LegalActions, &asked, json!({})));
            let actions = offer["offer"]["legalActions"].as_array().unwrap().clone();
            let ids: Vec<&str> = actions.iter().map(|action| action["id"].as_str().unwrap()).collect();
            let action = match kind {
                "react" => ids.iter().find(|id| **id == "end_react_step"),
                "optional_effect" => ids
                    .iter()
                    .find(|id| id.starts_with("apply") || id.starts_with("accept")),
                _ => ids.first(),
            };
            let action = action.unwrap_or_else(|| panic!("{kind} : {ids:?}"));
            let seat = asked["request"]["seat"].clone();
            let answered = handle(GameRoute::Answer, &asked, json!({ "seat": seat, "action": action }));
            state = served(answered)["state"]["payload"].clone();
        }
        panic!("l'attaque ne finit pas")
    };
    let gigs = |state: &Value| state["seats"][0]["zones"]["gig"].as_array().unwrap().len();
    let (witness, stolen) = reacting(false);
    assert_eq!((gigs(&witness), stolen.len()), (2, 2), "équipée, elle vole deux fois");

    let (after, stolen) = reacting(true);
    assert!(after["seats"][0]["zones"]["trash"].to_string().contains("\"s0-m93\""));
    assert!(after["seats"][0]["zones"]["field"].to_string().contains("\"s0-m90\""));
    assert_eq!((gigs(&after), stolen.len()), (1, 1), "sans son Gear, une fois");
}
