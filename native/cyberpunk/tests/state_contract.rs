//! Le contrat d'état (cyberpunk E11/1.2), sur six états du corpus exporté par le PHP et recopiés tels quels sous
//! `tests/states/` : chacun relu puis réécrit à l'octet, et chaque famille d'état altéré refusée — une version
//! inconnue, une valeur hors vocabulaire, une clef en trop ou manquante, un type faux, ce qu'un constructeur PHP
//! refuse —, et les versions antérieures relues comme le PHP les relit. Le corpus entier est la cible
//! `make cyberpunk-rust-state-check`, hors de `cargo test` : il pèse 400 Mo.

use engine_cyberpunk::state::{self, CURRENT, GameState};
use serde_json::{Value, json};

/// Une altération d'un payload, la ligne d'un cas de test.
type Alter = Box<dyn FnOnce(&mut Value)>;

const SAMPLES: [&str; 6] = [
    "setup-first-or-second",
    "overtime-won",
    "replacement-suspended",
    "delayed-trigger",
    "lasting-while",
    "steal-chosen",
];

fn bytes(name: &str) -> String {
    let path = format!("{}/tests/states/{name}.json", env!("CARGO_MANIFEST_DIR"));
    std::fs::read_to_string(path)
        .expect("un état suivi")
        .trim_end_matches('\n')
        .to_owned()
}

fn sample(name: &str) -> Value {
    serde_json::from_str(&bytes(name)).expect("du JSON")
}

/// Le payload altéré, relu sous la version donnée ; avant la 1.16, `randomDraws` y est un nombre.
fn read_altered(version: &str, name: &str, alter: impl FnOnce(&mut Value)) -> Result<GameState, String> {
    let mut payload = sample(name);
    if !["1.16", CURRENT].contains(&version) {
        payload["randomDraws"] = json!(2);
    }
    alter(&mut payload);
    state::read(version, &payload.to_string()).map_err(|refusal| refusal.message)
}

fn refused(name: &str, alter: impl FnOnce(&mut Value)) -> String {
    read_altered(CURRENT, name, alter).expect_err("l'état altéré doit être refusé")
}

#[test]
fn chaque_etat_suivi_se_relit_et_se_reecrit_a_l_octet() {
    for name in SAMPLES {
        let written = bytes(name);
        let read = state::read(CURRENT, &written).unwrap_or_else(|refusal| panic!("{name} : {refusal}"));
        assert_eq!(state::write(&read), written, "{name}");
    }
}

#[test]
fn l_ordre_des_clefs_est_celui_du_php_quel_que_soit_celui_du_payload() {
    // Un payload aux clefs dans un autre ordre (une base `jsonb` les range à sa façon) se relit et se réécrit dans
    // l'ordre de `toArray()`. `serde_json::Value` trie les clefs : `to_string()` les écrit dans l'ordre alphabétique.
    let sorted = sample("lasting-while").to_string();
    assert_ne!(sorted, bytes("lasting-while"));
    let read = state::read(CURRENT, &sorted).expect("même état, autre ordre");
    assert_eq!(state::write(&read), bytes("lasting-while"));
    let zones = state::write(&read);
    let zones = &zones[zones.find("\"zones\":").expect("des zones")..];
    let order: Vec<usize> = [
        "hand", "deck", "field", "legends", "eddies", "trash", "fixer", "gig", "removed",
    ]
    .iter()
    .map(|zone| zones.find(&format!("\"{zone}\":")).expect("chaque zone"))
    .collect();
    assert!(
        order.windows(2).all(|pair| pair[0] < pair[1]),
        "l'ordre de ZoneKind::cases()"
    );
}

#[test]
fn une_version_inconnue_est_refusee() {
    for version in ["1.18", "2.0", "1.014", "", "1.15 "] {
        let refusal = state::read(version, &bytes("setup-first-or-second")).expect_err(version);
        assert!(
            refusal.message.contains("is unknown"),
            "{version} : {}",
            refusal.message
        );
    }
}

#[test]
fn une_valeur_hors_vocabulaire_est_refusee() {
    let cases: Vec<(&str, Alter)> = vec![
        (
            "setup-first-or-second",
            Box::new(|p| p["request"]["kind"] = json!("pass")),
        ),
        ("overtime-won", Box::new(|p| p["result"]["cause"] = json!("surrender"))),
        ("overtime-won", Box::new(|p| p["phase"] = json!("middle"))),
        ("lasting-while", Box::new(|p| p["phaseStep"] = json!("untap"))),
        ("steal-chosen", Box::new(|p| p["attack"]["step"] = json!("block"))),
        (
            "steal-chosen",
            Box::new(|p| p["attack"]["chosen"][0]["shape"] = json!("d7")),
        ),
        (
            "overtime-won",
            Box::new(|p| p["seats"][0]["zones"]["gig"][0]["shape"] = json!("D6")),
        ),
        (
            "lasting-while",
            Box::new(|p| p["effects"]["lasting"][0]["duration"] = json!("forever")),
        ),
        (
            "lasting-while",
            Box::new(|p| p["effects"]["lasting"][0]["while"] = json!("when")),
        ),
        (
            "lasting-while",
            Box::new(|p| p["effects"]["lasting"][0]["source"]["zone"] = json!("graveyard")),
        ),
        (
            "delayed-trigger",
            Box::new(|p| p["effects"]["delayed"][0]["timing"] = json!("first_time_each_turn")),
        ),
        (
            "replacement-suspended",
            Box::new(|p| p["effects"]["replaced"][0]["verb"] = json!("play")),
        ),
    ];
    for (name, alter) in cases {
        let refusal = refused(name, alter);
        assert!(refusal.contains("unknown variant"), "{name} : {refusal}");
    }
    let refusal = refused("lasting-while", |p| {
        let card = p["seats"][0]["zones"]["field"]
            .as_array_mut()
            .and_then(|f| f.first_mut());
        card.expect("une carte au field")["state"] = json!("tapped");
    });
    assert!(refusal.contains("unknown variant"), "{refusal}");
}

#[test]
fn une_clef_en_trop_est_refusee() {
    let cases: Vec<(&str, Alter)> = vec![
        ("setup-first-or-second", Box::new(|p| p["score"] = json!(0))),
        (
            "setup-first-or-second",
            Box::new(|p| p["seats"][1]["streetCred"] = json!(3)),
        ),
        (
            "setup-first-or-second",
            Box::new(|p| p["seats"][0]["zones"]["sideboard"] = json!([])),
        ),
        (
            "setup-first-or-second",
            Box::new(|p| p["seats"][0]["zones"]["deck"][0]["power"] = json!(2)),
        ),
        (
            "overtime-won",
            Box::new(|p| p["seats"][0]["zones"]["gig"][0]["id"] = json!("d6")),
        ),
        (
            "setup-first-or-second",
            Box::new(|p| p["request"]["label"] = json!("Premier ou second")),
        ),
        ("setup-first-or-second", Box::new(|p| p["effects"]["queue"] = json!([]))),
        (
            "lasting-while",
            Box::new(|p| p["effects"]["lasting"][0]["source"]["name"] = json!("x")),
        ),
        (
            "replacement-suspended",
            Box::new(|p| p["effects"]["suspended"]["done"][0]["label"] = json!("")),
        ),
        ("overtime-won", Box::new(|p| p["result"]["rule"] = json!("1.11"))),
        (
            "replacement-suspended",
            Box::new(|p| {
                p["effects"]["replaced"][0]["fight"] =
                    json!({"attacker": "s0-m01", "target": "s1-m02", "step": "fight"})
            }),
        ),
    ];
    for (name, alter) in cases {
        let refusal = refused(name, alter);
        assert!(refusal.contains("unknown field"), "{name} : {refusal}");
    }
}

#[test]
fn une_clef_manquante_est_refusee_null_compris() {
    let cases: Vec<(&str, &str, Alter)> = vec![
        (
            "setup-first-or-second",
            "seed",
            Box::new(|p| drop(p.as_object_mut().unwrap().remove("seed"))),
        ),
        (
            "setup-first-or-second",
            "attack",
            Box::new(|p| drop(p.as_object_mut().unwrap().remove("attack"))),
        ),
        (
            "setup-first-or-second",
            "effects",
            Box::new(|p| drop(p.as_object_mut().unwrap().remove("effects"))),
        ),
        (
            "setup-first-or-second",
            "removed",
            Box::new(|p| drop(p["seats"][0]["zones"].as_object_mut().unwrap().remove("removed"))),
        ),
        (
            "setup-first-or-second",
            "equippedTo",
            Box::new(|p| {
                drop(
                    p["seats"][0]["zones"]["deck"][0]
                        .as_object_mut()
                        .unwrap()
                        .remove("equippedTo"),
                )
            }),
        ),
        (
            "setup-first-or-second",
            "resolver",
            Box::new(|p| drop(p["effects"].as_object_mut().unwrap().remove("resolver"))),
        ),
        (
            "lasting-while",
            "while",
            Box::new(|p| {
                drop(
                    p["effects"]["lasting"][1]["source"]
                        .as_object_mut()
                        .unwrap()
                        .remove("power"),
                )
            }),
        ),
    ];
    for (name, key, alter) in cases {
        let refusal = refused(name, alter);
        assert!(refusal.contains("missing field"), "{key} : {refusal}");
    }
}

#[test]
fn un_type_faux_est_refuse() {
    let cases: Vec<Alter> = vec![
        Box::new(|p| p["turn"] = json!("0")),
        Box::new(|p| p["turn"] = json!(0.0)),
        Box::new(|p| p["overtime"] = json!(0)),
        Box::new(|p| p["seed"] = json!(9_223_372_036_854_775_808_u64)),
        Box::new(|p| p["request"] = json!([])),
        Box::new(|p| p["seats"][0]["zones"]["deck"][0]["faceUp"] = json!(null)),
    ];
    for alter in cases {
        refused("setup-first-or-second", alter);
    }
}

#[test]
fn un_objet_vide_a_la_place_d_une_liste_est_refuse_ecart_nomme() {
    // ÉCART NOMMÉ : `json_decode($payload, true)` fait de `{}` un tableau vide, qu'`array_is_list()` tient pour une
    // liste — le PHP relit `"hand": {}` comme une main vide. Le Rust le refuse : `json_encode` n'écrit jamais `{}`
    // pour une liste, aucun état du PHP ne porte cette forme (fiche 1.2, « Livrée »).
    refused("setup-first-or-second", |p| {
        p["seats"][0]["zones"]["removed"] = json!({})
    });
}

#[test]
fn ce_qu_un_constructeur_php_refuse_est_refuse() {
    let cases: Vec<(&str, &str, Alter)> = vec![
        (
            "setup-first-or-second",
            "6.3.3",
            Box::new(|p| p["seats"][0]["zones"]["fixer"][0]["value"] = json!(21)),
        ),
        (
            "overtime-won",
            "6.3.3",
            Box::new(|p| p["seats"][0]["zones"]["gig"][0]["value"] = json!(0)),
        ),
        (
            "setup-first-or-second",
            "seat 0 or 1",
            Box::new(|p| p["request"]["seat"] = json!(2)),
        ),
        (
            "setup-first-or-second",
            "seat 0 or 1",
            Box::new(|p| p["seats"][0]["zones"]["deck"][0]["owner"] = json!(-1)),
        ),
        (
            "overtime-won",
            "seat 0 or 1",
            Box::new(|p| p["result"]["winner"] = json!(2)),
        ),
        (
            "setup-first-or-second",
            "in that order",
            Box::new(|p| p["seats"].as_array_mut().unwrap().reverse()),
        ),
        (
            "setup-first-or-second",
            "exactly two seats",
            Box::new(|p| drop(p["seats"].as_array_mut().unwrap().pop())),
        ),
        (
            "setup-first-or-second",
            "not negative",
            Box::new(|p| p["randomDraws"]["decks"][1] = json!(-1)),
        ),
        (
            "lasting-while",
            "not a place",
            Box::new(|p| p["effects"]["lasting"][0]["at"] = json!("Effects.0")),
        ),
        (
            "lasting-while",
            "not a place",
            Box::new(|p| p["effects"]["resolving"]["next"] = json!("effects.01")),
        ),
        (
            "lasting-while",
            "card identities",
            Box::new(|p| p["effects"]["lasting"][0]["cards"] = json!([""])),
        ),
        (
            "lasting-while",
            "from 1",
            Box::new(|p| p["effects"]["lasting"][0]["turn"] = json!(0)),
        ),
        (
            "replacement-suspended",
            "only by a replacement",
            Box::new(|p| p["effects"]["resolving"] = json!(null)),
        ),
        (
            "replacement-suspended",
            "one piece or one die",
            Box::new(|p| p["effects"]["replaced"][0]["cards"] = json!([])),
        ),
        (
            "replacement-suspended",
            "ranked from 1",
            Box::new(|p| p["effects"]["resolving"]["effect"]["id"] = json!(0)),
        ),
        (
            "lasting-while",
            "both or neither",
            Box::new(|p| p["effects"]["lasting"][0]["source"]["seat"] = json!(0)),
        ),
        (
            "lasting-while",
            "holds dice",
            Box::new(|p| {
                p["effects"]["lasting"][0]["source"]["seat"] = json!(0);
                p["effects"]["lasting"][0]["source"]["zone"] = json!("gig");
            }),
        ),
        (
            "replacement-suspended",
            "seat 0 or 1, not 2",
            Box::new(|p| p["effects"]["suspended"]["done"][0]["seats"] = json!([2])),
        ),
    ];
    for (name, expected, alter) in cases {
        let refusal = refused(name, alter);
        assert!(refusal.contains(expected), "{expected} : {refusal}");
    }
}

#[test]
fn le_dollar_de_pcre_tolere_un_saut_de_ligne_final_comme_le_php() {
    // `AbilityPath::check()` est `preg_match('/^…$/')` : le `$` accepte « effects.0\n ». Le PHP relit et réécrit une
    // telle place telle quelle ; le Rust aussi. Deux sauts de ligne, non.
    let read = read_altered(CURRENT, "lasting-while", |p| {
        p["effects"]["lasting"][0]["at"] = json!("effects.0\n")
    })
    .expect("le PHP l'accepte");
    assert!(state::write(&read).contains(r#""at":"effects.0\n""#));
    refused("lasting-while", |p| {
        p["effects"]["lasting"][0]["at"] = json!("effects.0\n\n")
    });
}

#[test]
fn une_liaison_qui_nomme_des_sieges_se_relit() {
    // Aucun état du corpus ne lie un joueur (`seats` d'une liaison toujours vide) : la forme est tenue ici.
    let read = read_altered(CURRENT, "replacement-suspended", |p| {
        p["effects"]["suspended"]["done"][0]["seats"] = json!([1, 0]);
    })
    .expect("deux sièges");
    assert!(state::write(&read).contains(r#""seats":[1,0]"#));
}

/// Un payload 1.0 : l'état de la mise en place privé de tout ce que les versions suivantes ont ajouté.
/// La 1.15 (E11/2.2.2, ADR 0880) : le fight retenu par la marque d'un perdant se relit et se réécrit à l'octet, après
/// `applied` comme le PHP l'écrit ; une marque sans lui n'en écrit aucun.
#[test]
fn le_fight_retenu_par_un_perdant_se_relit_a_l_octet() {
    let before = bytes("replacement-suspended");
    assert!(!before.contains("\"fight\""));
    let at = before.find("\"replaced\":[{").expect("une marque");
    let applied = at + before[at..].find("\"applied\":").expect("son applied");
    let end = applied + before[applied..].find('}').expect("la fin de la marque");
    let written = format!(
        "{},\"fight\":{{\"attacker\":\"s0-m01\",\"target\":\"s1-m02\"}}{}",
        &before[..end],
        &before[end..]
    );
    let read = state::read(CURRENT, &written).expect("1.15");
    assert_eq!(state::write(&read), written);
}

/// La 1.17 (E14/4.3, ADR 0907) : le voleur parti qu'un effet garde, sa zone du plateau et sa Power.
#[test]
fn le_voleur_parti_se_relit_et_se_reecrit() {
    let kept = |thief: Value| {
        read_altered(CURRENT, "lasting-while", |p| {
            p["effects"]["resolving"]["effect"]["thief"] = thief;
        })
    };
    let read = kept(json!({ "zone": "legends", "power": 9 })).expect("1.17");
    assert!(state::write(&read).contains(r#""thief":{"zone":"legends","power":9}"#));
    for wrong in [
        json!({ "zone": "trash", "power": 9 }),
        json!({ "zone": "field", "power": -1 }),
    ] {
        assert!(kept(wrong).expect_err("aucun départ").contains("A thief left"));
    }
}

fn first_payload(p: &mut Value) {
    let root = p.as_object_mut().unwrap();
    for key in [
        "attack",
        "emptyFixerTurns",
        "overtime",
        "result",
        "phaseStep",
        "effects",
    ] {
        root.remove(key);
    }
    for seat in root["seats"].as_array_mut().unwrap() {
        seat.as_object_mut().unwrap().remove("soldThisTurn");
        seat.as_object_mut().unwrap().remove("calledThisTurn");
        for (zone, pieces) in seat["zones"].as_object_mut().unwrap() {
            if zone != "fixer" && zone != "gig" {
                for card in pieces.as_array_mut().unwrap() {
                    card.as_object_mut().unwrap().remove("lag");
                    card.as_object_mut().unwrap().remove("equippedTo");
                }
            }
        }
    }
}

#[test]
fn les_versions_anterieures_se_relisent_comme_en_php() {
    let setup = bytes("setup-first-or-second");
    // 1.0 : chaque clef ajoutée depuis prend la valeur qui dit « rien encore ».
    let read = read_altered("1.0", "setup-first-or-second", first_payload).expect("un payload 1.0");
    assert_eq!(state::write(&read), setup);
    // 1.4 : sans `effects`, relu avec `Effects::none()`.
    let strip = |p: &mut Value| drop(p.as_object_mut().unwrap().remove("effects"));
    assert_eq!(
        state::write(&read_altered("1.4", "setup-first-or-second", strip).expect("1.4")),
        setup
    );
    // 1.5 et 1.6 : sans `resolver`, `replaced`, `suspended`.
    let strip = |p: &mut Value| {
        for key in ["resolver", "replaced", "suspended"] {
            p["effects"].as_object_mut().unwrap().remove(key);
        }
    };
    assert_eq!(
        state::write(&read_altered("1.6", "setup-first-or-second", strip).expect("1.6")),
        setup
    );
    // 1.7 et 1.8 : sans `replaced` ni `suspended`.
    let strip = |p: &mut Value| {
        for key in ["replaced", "suspended"] {
            p["effects"].as_object_mut().unwrap().remove(key);
        }
    };
    assert_eq!(
        state::write(&read_altered("1.8", "setup-first-or-second", strip).expect("1.8")),
        setup
    );
    // 1.9 à 1.15 : tels quels, les tirages exceptés.
    for version in ["1.9", "1.10", "1.11", "1.12", "1.13", "1.14", "1.15", "1.16"] {
        assert_eq!(
            state::write(&read_altered(version, "setup-first-or-second", |_| ()).expect(version)),
            setup
        );
    }
}

/// La 1.16 (E14/0.1) : un payload 1.15 compte ses tirages en un nombre, et reçoit par source le rang du prochain.
#[test]
fn les_tirages_d_un_payload_1_15_se_relisent_par_source() {
    let draws = |name: &str, seed: Value, count: i64| {
        let state = read_altered("1.15", name, |p| {
            p["seed"] = seed;
            p["randomDraws"] = json!(count);
        })
        .expect("1.15");
        serde_json::to_value(state.random_draws).unwrap()
    };
    let none = json!({"chooser": 0, "decks": [0, 0], "dice": 0});

    // Avec graine : aucune source n'a encore rien donné à cette partie.
    for name in ["setup-first-or-second", "setup-mulligan", "lasting-while"] {
        assert_eq!(draws(name, json!(7), 9), none, "{name}");
    }
    // Déclarée : la place où sa déclaration se lit — un jet relancé, puis l'ordre d'un mulligan, puis plus rien.
    let rolled = json!({"chooser": 4, "decks": [0, 0], "dice": 0});
    assert_eq!(draws("setup-first-or-second", Value::Null, 4), rolled);
    let dealt = json!({"chooser": 0, "decks": [2, 2], "dice": 0});
    assert_eq!(draws("setup-mulligan", Value::Null, 6), dealt);
    assert_eq!(draws("overtime-won", Value::Null, 18), none);

    for wrong in [json!(-1), json!("2"), Value::Null] {
        read_altered("1.15", "lasting-while", |p| p["randomDraws"] = wrong).expect_err("pas un compte");
    }
}

#[test]
fn une_version_anterieure_qui_porte_ce_qui_vient_apres_elle_est_refusee() {
    let cases: Vec<(&str, &str, &str, Alter)> = vec![
        ("1.0", "setup-first-or-second", "before 1.1", Box::new(|_| ())),
        ("1.4", "setup-first-or-second", "before 1.5", Box::new(|_| ())),
        (
            "1.6",
            "setup-first-or-second",
            "before 1.7",
            Box::new(|p| drop(p["effects"].as_object_mut().unwrap().remove("replaced"))),
        ),
        ("1.8", "setup-first-or-second", "before 1.9", Box::new(|_| ())),
        ("1.2", "setup-first-or-second", "before 1.3", Box::new(|_| ())),
        (
            "1.1",
            "setup-first-or-second",
            "since 1.2",
            Box::new(|p| p["request"]["kind"] = json!("roll_in")),
        ),
        (
            "1.5",
            "setup-first-or-second",
            "since 1.6",
            Box::new(|p| p["request"]["kind"] = json!("choose_targets")),
        ),
        (
            "1.12",
            "setup-first-or-second",
            "since 1.13",
            Box::new(|p| p["request"]["kind"] = json!("order_replacements")),
        ),
        (
            "1.7",
            "lasting-while",
            "since 1.8",
            Box::new(|p| {
                p["effects"].as_object_mut().unwrap().remove("replaced");
                p["effects"].as_object_mut().unwrap().remove("suspended");
                p["phaseStep"] = json!("end_of_turn_triggers");
            }),
        ),
        (
            "1.9",
            "lasting-while",
            "since 1.10",
            Box::new(|p| p["effects"]["lasting"][0]["at"] = json!("keywords.0")),
        ),
        (
            "1.10",
            "replacement-suspended",
            "since 1.11",
            Box::new(|p| p["effects"]["suspended"]["done"][0]["at"] = json!("effects.0.holder")),
        ),
        (
            "1.11",
            "replacement-suspended",
            "since 1.12",
            Box::new(|p| p["effects"]["suspended"]["done"][0]["at"] = json!("effects.0.target.by.1")),
        ),
        (
            "1.13",
            "lasting-while",
            "since 1.14",
            Box::new(|p| {
                p["effects"]["resolving"]["effect"]["bound"] =
                    json!([{"at": "triggers.0", "cards": [], "dice": [], "seats": [], "amount": null, "option": null}])
            }),
        ),
        (
            "1.13",
            "lasting-while",
            "since 1.14",
            Box::new(|p| p["effects"]["lasting"][0]["cards"] = json!(["nowhere"])),
        ),
        (
            "1.14",
            "replacement-suspended",
            "since 1.15",
            Box::new(|p| p["effects"]["replaced"][0]["fight"] = json!({"attacker": "s0-m01", "target": "s1-m02"})),
        ),
        (
            "1.15",
            "lasting-while",
            "since 1.16",
            Box::new(|p| p["randomDraws"] = json!({"chooser": 2, "decks": [2, 2], "dice": 0})),
        ),
        (
            "1.16",
            "lasting-while",
            "since 1.17",
            Box::new(|p| p["effects"]["resolving"]["effect"]["thief"] = json!({"zone": "field", "power": 9})),
        ),
    ];
    for (version, name, expected, alter) in cases {
        let refusal = read_altered(version, name, alter).expect_err(expected);
        assert!(refusal.contains(expected), "{version} {expected} : {refusal}");
    }
    let refusal = read_altered("1.0", "overtime-won", |p| {
        first_payload(p);
        p["phase"] = json!("end");
    })
    .expect_err("1.0 sans end");
    assert!(refusal.contains("no `end` phase"), "{refusal}");
}
