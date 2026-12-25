//! La forme d'un fait (cyberpunk E11/2.1). Les cas suivis sous `tests/facts/` sont recopiés tels quels du corpus que
//! `cyberpunk:state:export` écrit (`var/cyberpunk/state-corpus/facts/`, ignoré par git) :
//!
//! - `exercised.jsonl` — un fait par genre que les 81 parties mesurées ou les six parties de fixture exercent (23),
//!   dans l'ordre des `case` d'`ActionKind`, chacun la première occurrence du corpus ;
//! - `log-cyberpunk-setup.json` — le journal entier de la partie de fixture `cyberpunk-setup` (une origine, 3 faits).
//!
//! Les six genres qu'aucune partie n'exerce (`go_second`, `use_mulligan`, `react_call_legend`, `react_play_program`,
//! `react_activate`, `choose_no_target`) sont écrits à la main d'après le PHP : chaque attendu est la sortie de
//! `json_encode((new Fact(…))->toArray())` sous PHP 8.4, les désignations reprises des tests PHP du moteur. Chaque
//! message de refus est celui que le PHP lève, relevé de la même façon. Le corpus entier est la cible
//! `make cyberpunk-rust-fact-check`, hors de `cargo test`.

use engine_cyberpunk::chance::Source;
use engine_cyberpunk::fact::{
    ActionKind, Fact, FactApplier, FactLog, FactNotApplied, REQUEST_KINDS, request_rule, request_str,
};
use engine_cyberpunk::state::{GameState, PendingRequest, RequestKind};
use serde_json::{Value, json};

fn tracked(name: &str) -> String {
    let path = format!("{}/tests/facts/{name}", env!("CARGO_MANIFEST_DIR"));
    std::fs::read_to_string(path).expect("un cas suivi")
}

fn refusal(payload: Value) -> String {
    Fact::read_value(&payload).expect_err("un refus").message
}

fn keep_hand() -> Value {
    json!({"seat": 0, "kind": "mulligan", "option": "keep_hand", "designates": [], "actionId": "keep_hand"})
}

#[test]
fn les_genres_sont_ceux_du_php_dans_leur_ordre() {
    let actions: Vec<(&str, &str)> = ActionKind::ALL
        .iter()
        .map(|kind| (kind.as_str(), request_str(kind.request())))
        .collect();
    // `ActionKind::cases()` et `request()` du PHP, recopiés à la main.
    let php = [
        ("go_first", "first_or_second"),
        ("go_second", "first_or_second"),
        ("keep_hand", "mulligan"),
        ("use_mulligan", "mulligan"),
        ("roll_gig", "roll_in"),
        ("sell_for_turn", "main_phase"),
        ("call_legend", "main_phase"),
        ("play_unit", "main_phase"),
        ("play_gear", "main_phase"),
        ("play_program", "main_phase"),
        ("play_legend", "main_phase"),
        ("attack", "main_phase"),
        ("pass_turn", "main_phase"),
        ("activate", "main_phase"),
        ("go_solo", "main_phase"),
        ("react_call_legend", "react"),
        ("end_react_step", "react"),
        ("block", "react"),
        ("react_play_program", "react"),
        ("react_activate", "react"),
        ("steal_gig", "steal"),
        ("apply_effect", "optional_effect"),
        ("decline_effect", "optional_effect"),
        ("choose_targets", "choose_targets"),
        ("choose_no_target", "choose_targets"),
        ("choose_option", "choose_option"),
        ("choose_number", "choose_number"),
        ("resolve_effect", "order_effects"),
        ("apply_replacement", "order_replacements"),
    ];
    assert_eq!(actions, php);
    assert_eq!(ActionKind::ALL.len(), 29);
    let requests: Vec<&str> = REQUEST_KINDS.iter().map(|kind| request_str(*kind)).collect();
    assert_eq!(
        requests,
        [
            "first_or_second",
            "mulligan",
            "roll_in",
            "main_phase",
            "react",
            "steal",
            "optional_effect",
            "choose_targets",
            "choose_option",
            "choose_number",
            "order_effects",
            "order_replacements"
        ]
    );
    for kind in ActionKind::ALL {
        assert_eq!(ActionKind::parse(kind.as_str()), Some(*kind));
    }
    // La chaîne d'un genre de demande est celle que l'état écrit (fiche 1.2) : le même `enum`, la même valeur.
    for kind in REQUEST_KINDS {
        assert_eq!(serde_json::to_value(kind).unwrap(), json!(request_str(kind)));
    }
}

#[test]
fn chaque_genre_exerce_par_le_corpus_se_relit_et_se_reecrit_a_l_octet() {
    let content = tracked("exercised.jsonl");
    let mut genres = Vec::new();
    for line in content.lines() {
        let fact = Fact::read(line).unwrap_or_else(|refusal| panic!("{line} : {refusal}"));
        assert_eq!(fact.write(), line);
        assert_eq!(fact.kind(), fact.option().request());
        genres.push(fact.option());
    }
    assert_eq!(genres.len(), 23);
    let never: Vec<&str> = ActionKind::ALL
        .iter()
        .filter(|kind| !genres.contains(kind))
        .map(|kind| kind.as_str())
        .collect();
    assert_eq!(
        never,
        [
            "go_second",
            "use_mulligan",
            "react_call_legend",
            "react_play_program",
            "react_activate",
            "choose_no_target"
        ]
    );
}

#[test]
fn les_six_genres_jamais_exerces_s_ecrivent_comme_le_php_les_ecrit() {
    let cases = [
        (
            0,
            RequestKind::FirstOrSecond,
            ActionKind::GoSecond,
            vec![],
            r#"{"seat":0,"kind":"first_or_second","option":"go_second","designates":[],"actionId":"go_second"}"#,
        ),
        (
            1,
            RequestKind::Mulligan,
            ActionKind::UseMulligan,
            vec![],
            r#"{"seat":1,"kind":"mulligan","option":"use_mulligan","designates":[],"actionId":"use_mulligan"}"#,
        ),
        (
            1,
            RequestKind::React,
            ActionKind::ReactCallLegend,
            vec!["s1-l1"],
            r#"{"seat":1,"kind":"react","option":"react_call_legend","designates":["s1-l1"],"actionId":"react_call_legend:s1-l1"}"#,
        ),
        (
            1,
            RequestKind::React,
            ActionKind::ReactPlayProgram,
            vec!["s1-m8"],
            r#"{"seat":1,"kind":"react","option":"react_play_program","designates":["s1-m8"],"actionId":"react_play_program:s1-m8"}"#,
        ),
        (
            1,
            RequestKind::React,
            ActionKind::ReactActivate,
            vec!["s1-m2", "l0"],
            r#"{"seat":1,"kind":"react","option":"react_activate","designates":["s1-m2","l0"],"actionId":"react_activate:s1-m2,l0"}"#,
        ),
        (
            0,
            RequestKind::ChooseTargets,
            ActionKind::ChooseNoTarget,
            vec![],
            r#"{"seat":0,"kind":"choose_targets","option":"choose_no_target","designates":[],"actionId":"choose_no_target"}"#,
        ),
    ];
    for (seat, kind, option, designates, php) in cases {
        let fact = Fact::new(seat, kind, option, designates.into_iter().map(str::to_owned).collect()).unwrap();
        assert_eq!(fact.write(), php);
        assert_eq!(Fact::read(php).unwrap(), fact);
    }
}

#[test]
fn une_designation_s_echappe_comme_json_encode() {
    // Une identité peut porter `/` ou un caractère hors ASCII : `json_encode` les écrit `\/` et `é`.
    let fact = Fact::new(
        0,
        RequestKind::MainPhase,
        ActionKind::Activate,
        vec!["s0-m/05".to_owned(), "é".to_owned()],
    )
    .unwrap();
    let php = r#"{"seat":0,"kind":"main_phase","option":"activate","designates":["s0-m\/05","\u00e9"],"actionId":"activate:s0-m\/05,\u00e9"}"#;
    assert_eq!(fact.write(), php);
    assert_eq!(fact.action_id(), "activate:s0-m/05,é");
}

#[test]
fn un_fait_porte_la_regle_de_sa_demande() {
    let fact = Fact::new(1, RequestKind::FirstOrSecond, ActionKind::GoSecond, vec![]).unwrap();
    assert_eq!(fact.rule(), "7.5.2");
    assert_eq!(request_rule(RequestKind::MainPhase), "8.10");
    assert_eq!(request_rule(RequestKind::Steal), "11.5.1.4");
}

#[test]
fn la_relecture_refuse_ce_que_le_php_refuse_avec_son_message() {
    let with = |key: &str, value: Value| {
        let mut payload = keep_hand();
        payload[key] = value;
        payload
    };
    let cases = [
        (
            with("x", json!(1)),
            "A fact carries exactly the keys [actionId, designates, kind, option, seat], not [actionId, designates, kind, option, seat, x].",
        ),
        (
            with("option", json!("nope")),
            "\"nope\" is not a valid backing value for enum App\\Plugin\\CyberpunkTCG\\Game\\Request\\ActionKind",
        ),
        (
            with("kind", json!("nope")),
            "\"nope\" is not a valid backing value for enum App\\Plugin\\CyberpunkTCG\\Game\\Request\\RequestKind",
        ),
        (with("seat", json!("0")), "State key \"seat\" must be an integer."),
        (with("seat", json!(0.0)), "State key \"seat\" must be an integer."),
        (with("seat", json!(2)), "A fact is a seat's answer, seat 0 or 1, not 2."),
        (
            with("option", json!("go_first")),
            "The fact names the action \"keep_hand\", but its option and designations make \"go_first\".",
        ),
        (
            with("actionId", json!("use_mulligan")),
            "The fact names the action \"use_mulligan\", but its option and designations make \"keep_hand\".",
        ),
        (
            with("designates", json!([3])),
            "Fact key \"designates\" must be a list of identities.",
        ),
        (
            with("designates", json!("a")),
            "State key \"designates\" must be an array.",
        ),
        (
            with("actionId", json!(null)),
            "State key \"actionId\" must be a string.",
        ),
    ];
    for (payload, message) in cases {
        assert_eq!(refusal(payload), message);
    }
    let mut answered = keep_hand();
    answered["option"] = json!("go_first");
    answered["actionId"] = json!("go_first");
    assert_eq!(
        refusal(answered),
        "The option \"go_first\" does not answer a `mulligan` request."
    );
}

#[test]
fn une_designation_qui_n_est_pas_une_identite_est_refusee() {
    for identity in [
        "x y", "a\u{0b}b", "a=b", "a:b", "a,b", "", "a\tb", "a\nb", "a\u{0c}b", "a\rb",
    ] {
        let refused = Fact::new(0, RequestKind::MainPhase, ActionKind::Attack, vec![identity.to_owned()]).unwrap_err();
        assert_eq!(
            refused.message,
            format!("The action \"attack\" designates \"{identity}\", which is not an identity.")
        );
    }
    // Sans le drapeau `u`, `\s` ne voit pas une espace insécable : le PHP l'accepte, le Rust aussi.
    assert!(
        Fact::new(
            0,
            RequestKind::MainPhase,
            ActionKind::Attack,
            vec!["a\u{a0}b".to_owned()]
        )
        .is_ok()
    );
}

#[test]
fn un_journal_entier_se_relit_et_se_reecrit_a_l_octet() {
    let content = tracked("log-cyberpunk-setup.json");
    let line = content.strip_suffix('\n').unwrap();
    let log = FactLog::read(line).unwrap();
    assert_eq!(log.write(), line);
    assert_eq!(log.count(), 3);
    assert_eq!(log.origin().seed, None);

    let mut altered: Value = serde_json::from_str(line).unwrap();
    altered["extra"] = json!([]);
    assert_eq!(
        FactLog::read_value(&altered).unwrap_err().message,
        "A fact log carries exactly the keys [facts, origin], not [extra, facts, origin]."
    );
    let mut altered: Value = serde_json::from_str(line).unwrap();
    altered["facts"] = json!([1]);
    assert_eq!(
        FactLog::read_value(&altered).unwrap_err().message,
        "State key \"facts\" must list arrays."
    );
    let mut altered: Value = serde_json::from_str(line).unwrap();
    altered["facts"][2]["seat"] = json!(5);
    assert_eq!(
        FactLog::read_value(&altered).unwrap_err().message,
        "A fact is a seat's answer, seat 0 or 1, not 5."
    );
}

/// Un applicateur factice, celui du test PHP `FactTest` : il passe de demande en demande et compte ce qu'il applique
/// dans la source des dés. Le vrai est le moteur, que les fiches 3.x portent.
struct SetupStandIn;

impl FactApplier for SetupStandIn {
    fn apply(&self, state: &GameState, fact: &Fact) -> Result<GameState, FactNotApplied> {
        let mut next = state.clone();
        next.drawn(Source::Dice);
        if fact.kind() == RequestKind::FirstOrSecond {
            let first = if fact.option() == ActionKind::GoFirst {
                fact.seat()
            } else {
                1 - fact.seat()
            };
            next.first_player = Some(first);
            next.request = Some(request(first));
            return Ok(next);
        }
        if fact.kind() != RequestKind::Mulligan {
            return Err(FactNotApplied {
                message: format!("`{}` n'est pas de la mise en place", fact.action_id()),
            });
        }
        next.request = (Some(fact.seat()) == state.first_player).then(|| request(1 - fact.seat()));
        Ok(next)
    }
}

fn request(seat: i64) -> PendingRequest {
    PendingRequest {
        seat,
        kind: RequestKind::Mulligan,
    }
}

#[test]
fn le_journal_rejoue_dans_l_ordre_et_reste_immuable() {
    let content = tracked("log-cyberpunk-setup.json");
    let origin = FactLog::read(content.trim_end()).unwrap().origin().clone();
    let empty = FactLog::new(origin.clone(), vec![]);
    let log = empty
        .append(Fact::new(1, RequestKind::FirstOrSecond, ActionKind::GoSecond, vec![]).unwrap())
        .append(Fact::new(0, RequestKind::Mulligan, ActionKind::KeepHand, vec![]).unwrap())
        .append(Fact::new(1, RequestKind::Mulligan, ActionKind::UseMulligan, vec![]).unwrap());

    assert_eq!(empty.count(), 0, "append rend un nouveau journal");
    assert_eq!(FactLog::read(&log.write()).unwrap(), log);
    assert_eq!(log.count(), 3);
    assert_eq!(empty.replay(&SetupStandIn).unwrap(), origin, "sans fait, l'origine");
    let state = log.replay(&SetupStandIn).unwrap();
    assert_eq!(state.first_player, Some(0));
    assert_eq!(state.request, None);
    assert_eq!(
        state.random_draws.dice,
        origin.random_draws.dice + 3,
        "chaque fait appliqué une fois, dans l'ordre"
    );

    let refused = log.append(Fact::new(0, RequestKind::MainPhase, ActionKind::PassTurn, vec![]).unwrap());
    assert_eq!(
        refused.replay(&SetupStandIn).unwrap_err().message,
        "`pass_turn` n'est pas de la mise en place"
    );
}
