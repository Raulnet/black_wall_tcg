//! La forme d'une demande, d'une offre et d'un verdict (cyberpunk E11/2.3). Les cas suivis sous `tests/requests/` :
//!
//! - `offers.jsonl` et `offers.probes.jsonl` — recopiés tels quels du corpus que `cyberpunk:state:export` écrit
//!   (`var/cyberpunk/state-corpus/offers/`, ignoré par git) : la première offre de chacune des douze demandes, plus
//!   l'origine d'une partie (rien n'est demandé, 7.4) et la fin d'une partie (8.1), chacune avec les identifiants que
//!   le PHP a jugés contre elle ;
//! - `php-vector.json` — la sortie de `php-vector.php`, exécuté sous PHP 8.4 contre `Game/Request/` tel qu'il est :
//!   les refus de construction et de relecture, `LegalAction::parse()` et `Designation`.
//!
//! Le corpus entier est la cible `make cyberpunk-rust-offer-check`, hors de `cargo test`.

use engine_cyberpunk::request::{
    ActionKind, ActionVerdict, EffectAsk, LegalAction, Offer, PendingRequest, RefusalReading, RequestKind,
    designation, read_pending, write_pending,
};
use engine_cyberpunk::state::{DieIdentity, DieShape};
use serde_json::{Value, json};

fn tracked(name: &str) -> String {
    let path = format!("{}/tests/requests/{name}", env!("CARGO_MANIFEST_DIR"));
    std::fs::read_to_string(path).expect("un cas suivi")
}

fn vector() -> Value {
    serde_json::from_str(&tracked("php-vector.json")).expect("le vecteur PHP")
}

/// Le message qu'a levé le PHP pour le cas nommé.
fn raised(name: &str) -> String {
    vector()[name]["message"].as_str().expect("un refus du PHP").to_owned()
}

fn pending(seat: i64, kind: RequestKind) -> PendingRequest {
    PendingRequest { seat, kind }
}

fn action(kind: ActionKind, designates: &[&str]) -> LegalAction {
    LegalAction::new(kind, designates.iter().map(|d| (*d).to_owned()).collect()).expect("une action")
}

#[test]
fn chaque_offre_suivie_se_reecrit_a_l_octet_et_juge_comme_le_php() {
    let offers = tracked("offers.jsonl");
    let probes = tracked("offers.probes.jsonl");
    let mut kinds = Vec::new();
    for (line, judged) in offers.lines().zip(probes.lines()) {
        let value: Value = serde_json::from_str(line).unwrap();
        let offer = match &value["offer"] {
            Value::Null => None,
            offer => Some(Offer::read_value(offer).expect("une offre du PHP")),
        };
        let written = offer.as_ref().map_or("null".to_owned(), Offer::write);
        assert_eq!(format!("{{\"offer\":{written}}}"), line);
        if let Some(offer) = &offer {
            kinds.push(offer.request().kind);
            for offered in offer.actions() {
                assert_eq!(offer.judge(offer.request().seat, offered.id()).action(), Some(offered));
            }
        }
        let judged: Value = serde_json::from_str(judged).unwrap();
        let turn = judged["turn"].as_i64().unwrap();
        for probe in judged["probes"].as_array().unwrap() {
            let (seat, id) = (probe["seat"].as_i64().unwrap(), probe["action"].as_str().unwrap());
            let verdict = match &offer {
                Some(offer) => offer.judge(seat, id),
                None => ActionVerdict::nothing_asked(turn, seat, id),
            };
            let form = &probe["form"];
            assert_eq!(verdict.rule(), form["rule"].as_str(), "{id}");
            assert_eq!(verdict.reason(), form["reason"].as_str(), "{id}");
            assert_eq!(verdict.action().map(LegalAction::id), form["accepted"].as_str(), "{id}");
        }
    }
    assert_eq!(
        kinds,
        RequestKind::ALL.to_vec(),
        "une offre suivie par genre de demande"
    );
}

#[test]
fn une_offre_mal_formee_est_refusee_par_les_messages_du_php() {
    let mulligan = || pending(0, RequestKind::Mulligan);
    let refused = |actions: Vec<LegalAction>| Offer::new(mulligan(), actions, None).expect_err("un refus").message;

    assert_eq!(refused(vec![]), raised("empty"));
    let twice = vec![
        LegalAction::bare(ActionKind::KeepHand),
        LegalAction::bare(ActionKind::KeepHand),
    ];
    assert_eq!(refused(twice), raised("twice"));
    assert_eq!(refused(vec![LegalAction::bare(ActionKind::GoFirst)]), raised("other"));
}

#[test]
fn une_designation_qui_n_est_pas_une_identite_est_refusee() {
    let refused = |kind, designates: &[&str]| {
        LegalAction::new(kind, designates.iter().map(|d| (*d).to_owned()).collect())
            .expect_err("un refus")
            .message
    };

    assert_eq!(refused(ActionKind::GoFirst, &["s0-m1,s0-m2"]), raised("identity"));
    assert_eq!(refused(ActionKind::Attack, &["s0-m1", ""]), raised("identity_empty"));
}

#[test]
fn la_demande_ouverte_se_relit_et_se_refuse_comme_pending_request_from_array() {
    assert_eq!(
        write_pending(&pending(1, RequestKind::OrderEffects)),
        vector()["pending"].as_str().unwrap()
    );
    let refusal = |payload: Value| read_pending(&payload).expect_err("un refus").message;

    assert_eq!(refusal(json!({"seat": 0})), raised("from_keys"));
    assert_eq!(refusal(json!({"seat": 0, "kind": "pass"})), raised("from_kind"));
    assert_eq!(refusal(json!({"seat": "0", "kind": "react"})), raised("from_seat"));
    assert_eq!(refusal(json!({"seat": 3, "kind": "react"})), raised("from_seat3"));
}

#[test]
fn un_identifiant_se_relit_comme_legal_action_parse() {
    for (id, expected) in vector()["parse"].as_object().unwrap() {
        let parsed = LegalAction::parse(id);
        match expected {
            Value::Null => assert_eq!(parsed, None, "{id:?}"),
            expected => {
                let parsed = parsed.unwrap_or_else(|| panic!("{id:?} se relit"));
                let written: Value = serde_json::from_str(&parsed.write()).unwrap();
                assert_eq!(&written, expected, "{id:?}");
            }
        }
    }
}

#[test]
fn les_designations_s_ecrivent_et_se_relisent_comme_le_php() {
    let php = &vector()["designation"];
    for (text, expected) in php["die"].as_object().unwrap() {
        let read = designation::die_of(text).map(|die| json!([die.owner, &designation::die(&die)[3..]]));
        assert_eq!(read.as_ref(), (!expected.is_null()).then_some(expected), "{text:?}");
    }
    for (text, expected) in php["gig"].as_object().unwrap() {
        assert_eq!(designation::gig_area_of(text), expected.as_i64(), "{text:?}");
    }
    for (case, expected) in php["index"].as_object().unwrap() {
        let (letter, text) = case.split_once('|').unwrap();
        assert_eq!(designation::index_of(letter, text), expected.as_i64(), "{case:?}");
    }
    let written = [
        designation::die(&DieIdentity {
            owner: 1,
            shape: DieShape::D12,
        }),
        designation::gig_area(0),
        designation::effect(4),
        designation::option(1),
        designation::number(-1),
        designation::replacement(2),
        designation::line(3),
    ];
    assert_eq!(json!(written), php["write"]);
}

/// La lecture des règles d'une offre, factice : elle nomme une condition pour `play_unit` seulement — comme la
/// `\Closure` que `Turn\TurnOffer` donne à son offre, qui rend `null` pour un genre qu'aucune de ses règles ne lit.
struct PlayUnitReading;

impl RefusalReading for PlayUnitReading {
    fn refusal(&self, action: &LegalAction) -> Option<ActionVerdict> {
        (action.kind() == ActionKind::PlayUnit)
            .then(|| ActionVerdict::refuse("4.6", format!("{} costs too much.", action.id())))
    }
}

#[test]
fn la_lecture_des_regles_ne_parle_que_pour_une_action_de_la_demande_qui_n_est_pas_offerte() {
    let offer = Offer::new(
        pending(0, RequestKind::MainPhase),
        vec![
            LegalAction::bare(ActionKind::PassTurn),
            action(ActionKind::PlayUnit, &["s0-m01"]),
        ],
        None,
    )
    .unwrap();
    let judged = |seat, id: &str| offer.judge_reading(seat, id, &PlayUnitReading);

    assert_eq!(
        judged(0, "play_unit:s0-m02").reason(),
        Some("play_unit:s0-m02 costs too much.")
    );
    assert_eq!(judged(0, "play_unit:s0-m02").rule(), Some("4.6"));
    assert!(judged(0, "play_unit:s0-m01").is_accepted());
    // Le siège passe avant tout ; une autre demande, un identifiant illisible et un genre que la lecture ne nomme pas
    // reviennent à la règle de la demande.
    assert_eq!(
        judged(1, "play_unit:s0-m02").reason(),
        Some("Seat 1 is not asked: the `main_phase` request waits for seat 0.")
    );
    for id in ["go_first", "play_unit:a b", "attack:s0-m01,s1-gig"] {
        assert_eq!(judged(0, id).rule(), Some("8.10"), "{id}");
    }
    assert_eq!(offer.judge(0, "play_unit:s0-m02").rule(), Some("8.10"));
}

#[test]
fn l_ordre_est_celui_des_octets_sauf_pour_une_demande_d_effet() {
    let sorted = Offer::new(
        pending(0, RequestKind::MainPhase),
        vec![
            LegalAction::bare(ActionKind::PassTurn),
            action(ActionKind::Attack, &["s0-m01", "s1-gig"]),
        ],
        None,
    )
    .unwrap();
    let served = Offer::new(
        pending(1, RequestKind::OrderEffects),
        vec![
            action(ActionKind::ResolveEffect, &["e9"]),
            action(ActionKind::ResolveEffect, &["e10"]),
        ],
        None,
    )
    .unwrap();

    let ids = |offer: &Offer| offer.actions().iter().map(|a| a.id().to_owned()).collect::<Vec<_>>();
    assert_eq!(ids(&sorted), ["attack:s0-m01,s1-gig", "pass_turn"]);
    assert_eq!(ids(&served), ["resolve_effect:e9", "resolve_effect:e10"]);
    assert!(
        served.write().contains("\"effect\":null"),
        "une demande d'effet écrit sa clef effect"
    );
    assert!(!sorted.write().contains("\"effect\""));
    assert_eq!(served.single(), None);
}

#[test]
fn une_demande_d_effet_ecrit_ce_sur_quoi_elle_porte() {
    let ask = EffectAsk {
        effect: 4,
        source: "s0-m05".to_owned(),
        card: "a-card".to_owned(),
        line: 0,
        at: "effects.0.target".to_owned(),
        text: "Défeat a/b".to_owned(),
        rule: "10.31.2".to_owned(),
        min: Some(0),
        max: None,
    };
    let offer = Offer::new(
        pending(0, RequestKind::ChooseTargets),
        vec![action(ActionKind::ChooseTargets, &["s1-m02"])],
        Some(ask),
    )
    .unwrap();

    let written = offer.write();
    assert!(written.contains(
        "\"effect\":{\"effect\":4,\"source\":\"s0-m05\",\"card\":\"a-card\",\"line\":0,\"at\":\"effects.0.target\",\
         \"text\":\"D\\u00e9feat a\\/b\",\"rule\":\"10.31.2\",\"min\":0,\"max\":null}"
    ));
    assert_eq!(Offer::read(&written).unwrap(), offer);
    assert_eq!(offer.single().map(LegalAction::id), Some("choose_targets:s1-m02"));
}

#[test]
fn chaque_genre_d_action_repond_a_une_seule_demande() {
    let answered: usize = RequestKind::ALL.iter().map(|kind| kind.answers().len()).sum();
    assert_eq!(answered, ActionKind::ALL.len());
    assert_eq!(
        RequestKind::Mulligan.answers(),
        [ActionKind::KeepHand, ActionKind::UseMulligan]
    );
    assert!(RequestKind::Mulligan.is_setup() && !RequestKind::Mulligan.is_effect());
    assert!(RequestKind::OrderReplacements.is_effect());
}
