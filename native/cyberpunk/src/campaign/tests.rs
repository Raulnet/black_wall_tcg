//! La campagne jouée : sa graine et son rang épinglés, la même synthèse sur un fil, quatre et seize demandés, une partie rejouée
//! seule, ses values additionnées, et les synthèses suivies `tests/campaign-vector.json`, `campaign-values-vector.json`,
//! `campaign-search-vector.json`, `campaign-combos-vector.json`, `campaign-starts-vector.json`, `campaign-counters-vector.json`,
//! `campaign-rival-plays-vector.json`, `campaign-named-plays-vector.json`, `campaign-journeys-vector.json`, `campaign-after-vector.json` et `campaign-gains-vector.json`, que la
//! garde du plugin relit de son côté (`CyberpunkCampaignPlayedTest`).

use std::collections::BTreeMap;
use std::fs;

use engine_core::config::Config;
use serde::Deserialize;
use serde_json::{Map, Value, json};

use super::combos::Asked;
use super::combos::count::SeatCombos;
use super::combos::record::{Ended, Recorded};
use super::*;
use crate::count::{
    Form, Link, OwnTurn, Reading, SeatActs, SeatLinks, SeatPlays, Target, ValueCount, ValueTurn, catalogue,
};
use crate::routes::campaign::read;

/// Posée à la main pour réécrire les synthèses suivies au lieu de les tenir.
const WRITE: &str = "CAMPAIGN_WRITE";

fn threads(count: usize) -> NonZeroUsize {
    NonZeroUsize::new(count).unwrap()
}

/// `yyr` contre les trois autres listes de `counted-games.json`.
fn request(seeds: usize, variants: &Value, synthesis: &Value, threads: usize) -> Map<String, Value> {
    let data: Value = serde_json::from_str(include_str!("../../tests/counted-games.json")).unwrap();
    let list =
        |name: &str, signature: &str| json!({"name": name, "list": data["lists"][name], "signature": signature});
    let body = json!({
        "configuration": {
            "format": "1.0",
            "deck": "yyr",
            "opponents": {"lists": ["ola_rry", "gig_control_ggy", "ideal_blue_mono_bbb"]},
            "behaviours": {"deck": "baseline", "opponent": "random"},
            "seeds": seeds,
            "variants": variants,
            "synthesis": synthesis,
            "threads": threads
        },
        "seed": 11,
        "deck": list("yyr", "yyr"),
        "opponents": [list("ola_rry", "rry"), list("gig_control_ggy", "ggy"), list("ideal_blue_mono_bbb", "bbb")]
    });
    let Value::Object(body) = body else { unreachable!() };

    body
}

fn eight() -> Value {
    let mut variants = Vec::new();
    for first in ["opponent", "deck"] {
        for hands in [
            ["mulligan", "keep"],
            ["keep", "keep"],
            ["mulligan", "mulligan"],
            ["keep", "mulligan"],
        ] {
            variants.push(json!({"deckHand": hands[0], "opponentHand": hands[1], "first": first}));
        }
    }

    Value::Array(variants)
}

fn free() -> Value {
    json!([{"deckHand": null, "opponentHand": null, "first": null}])
}

fn all() -> Value {
    json!(["actions", "measures", "opening_hand", "variants"])
}

fn refused(body: &Map<String, Value>) -> String {
    match read(body).map(|_| ()).unwrap_err() {
        engine_core::Outcome::BadRequest { message } => message,
        other => panic!("{other:?}"),
    }
}

#[test]
fn la_graine_d_une_partie_est_epinglee() {
    // Relues hors du moteur : `printf '11:campaign:0' | sha256sum`, les seize premiers chiffres, divisés par 2048.
    assert_eq!(
        [game_seed(11, 0), game_seed(11, 1), game_seed(-3, 0)],
        [4_917_669_541_106_257, 4_155_137_084_468_458, 7_337_592_665_778_663]
    );
}

#[test]
fn le_rang_compte_les_graines_puis_les_listes_puis_les_variantes_par_leurs_noms() {
    let campaign = read(&request(2, &eight(), &all(), 1)).unwrap();
    let game = |rank| campaign.game(rank).unwrap();

    assert_eq!(campaign.games(), 48);
    assert_eq!(game(0).opponent, "gig_control_ggy");
    let imposed = |rank| to_json(&game(rank).variant);
    assert_eq!(
        imposed(0),
        json!({"deckHand": "keep", "opponentHand": "keep", "first": "deck"})
    );
    assert_eq!(
        imposed(1),
        json!({"deckHand": "keep", "opponentHand": "keep", "first": "opponent"})
    );
    assert_eq!(
        imposed(7),
        json!({"deckHand": "mulligan", "opponentHand": "mulligan", "first": "opponent"})
    );
    assert_eq!(game(8).opponent, "ideal_blue_mono_bbb");
    assert_eq!(game(23).opponent, "ola_rry");
    // Les vingt-quatre parties d'une graine la partagent.
    assert!((0..24).all(|rank| game(rank).seed == game_seed(11, 0)));
    assert!((24..48).all(|rank| game(rank).seed == game_seed(11, 1)));
    assert_eq!(campaign.game(48), None);
    assert!(campaign.replay(48, false).is_none());
}

fn to_json(value: &impl Serialize) -> Value {
    serde_json::to_value(value).unwrap()
}

#[test]
fn plus_de_graines_gardent_chaque_rang() {
    let (short, long) = (request(2, &eight(), &all(), 1), request(5, &eight(), &all(), 1));
    let (short, long) = (read(&short).unwrap(), read(&long).unwrap());

    assert!((0..short.games()).all(|rank| short.game(rank) == long.game(rank)));
}

/// 216 parties, trois fois. Seize fils demandés en jouent douze : le plafond de la machine.
#[test]
fn la_meme_synthese_a_l_octet_a_un_quatre_et_seize_fils_demandes() {
    let played = |asked| {
        let campaign = read(&request(9, &eight(), &all(), asked)).unwrap();
        let threads = campaign.threads(Config::defaults(&engine_core::Registry::new()).unwrap().ceiling());
        (threads.get(), campaign.play(threads).unwrap().write())
    };
    let (alone, expected) = played(1);
    assert_eq!(alone, 1);
    assert_eq!(serde_json::from_str::<Value>(&expected).unwrap()["games"], 216);

    for (asked, granted) in [(4, 4), (16, 12)] {
        let (threads, synthesis) = played(asked);
        assert_eq!(threads, granted);
        assert!(synthesis == expected, "{asked} fils demandés : une autre synthèse");
    }
}

#[test]
fn l_ordre_des_listes_et_des_variantes_de_la_requete_ne_change_rien() {
    let body = request(1, &eight(), &all(), 1);
    let mut turned = body.clone();
    for list in [
        "/opponents",
        "/configuration/opponents/lists",
        "/configuration/variants",
    ] {
        let mut whole = Value::Object(turned);
        whole.pointer_mut(list).unwrap().as_array_mut().unwrap().reverse();
        let Value::Object(object) = whole else { unreachable!() };
        turned = object;
    }
    let written = |body| read(body).unwrap().play(threads(1)).unwrap().write();

    assert_eq!(written(&body), written(&turned));
}

/// Chaque partie, rejouée seule depuis la graine de la campagne et son rang, finit comme la campagne l'a comptée : les
/// victoires et les égalités par signature, variante et position refont `results`, ligne à ligne.
#[test]
fn une_partie_se_rejoue_seule_depuis_la_graine_de_la_campagne_et_son_rang() {
    let campaign = read(&request(2, &eight(), &all(), 4)).unwrap();
    let synthesis: Value = serde_json::from_str(&campaign.play(threads(4)).unwrap().write()).unwrap();
    let mut counted = BTreeMap::new();
    for opponent in synthesis["opponents"].as_array().unwrap() {
        for row in opponent["variants"]["results"].as_array().unwrap() {
            let name = format!("{} {}", opponent["lists"][0], row["variant"]);
            counted.insert(
                name,
                [&row["games"], &row["wins"], &row["draws"]].map(|count| count.as_i64().unwrap()),
            );
        }
    }

    let mut replayed: BTreeMap<String, [i64; 3]> = BTreeMap::new();
    // Du dernier rang au premier : aucune partie ne tient à celles d'avant.
    for rank in (0..campaign.games()).rev() {
        let game = campaign.game(rank).unwrap();
        let end = campaign.replay(rank, false).unwrap().unwrap().end;
        let position = if end.first_player == Some(0) { "first" } else { "second" };
        let mut variant = to_json(&game.variant);
        variant["position"] = json!(position);
        let result = end.result.unwrap();
        let row = replayed.entry(format!("\"{}\" {variant}", game.opponent)).or_default();
        row[0] += 1;
        row[1] += i64::from(result.winner == Some(0));
        row[2] += i64::from(result.winner.is_none());
    }

    assert_eq!(replayed, counted);
}

#[test]
fn ce_que_la_configuration_ne_demande_pas_vaut_null() {
    let read_back = |synthesis: Value| -> Value {
        let campaign = read(&request(1, &free(), &synthesis, 1)).unwrap();
        serde_json::from_str(&campaign.play(threads(1)).unwrap().write()).unwrap()
    };
    let whole = read_back(all());
    let nothing = read_back(json!([]));
    for (against, bare) in whole["opponents"]
        .as_array()
        .unwrap()
        .iter()
        .zip(nothing["opponents"].as_array().unwrap())
    {
        assert!(against["variants"]["gaps"].as_array().unwrap().is_empty());
        assert!(bare["variants"].is_null());
        for position in ["first", "second"] {
            for count in ["games", "wins", "draws"] {
                assert_eq!(bare[position][count], against[position][count]);
            }
            for part in ["actions", "measures", "openingHand"] {
                assert!(bare[position][part].is_null());
                assert!(!against[position][part].is_null());
            }
        }
    }
}

/// Un écart se compte sur un même départ : les quatre issues font ses paires, et les deux victoires celles de ses lignes.
#[test]
fn un_ecart_compare_deux_variantes_du_meme_depart() {
    let campaign = read(&request(3, &eight(), &json!(["variants"]), 1)).unwrap();
    let synthesis: Value = serde_json::from_str(&campaign.play(threads(1)).unwrap().write()).unwrap();
    for opponent in synthesis["opponents"].as_array().unwrap() {
        let wins = |side: &Value| {
            let results = opponent["variants"]["results"].as_array().unwrap();
            results.iter().find(|row| row["variant"] == *side).unwrap()["wins"]
                .as_i64()
                .unwrap()
        };
        let gaps = opponent["variants"]["gaps"].as_array().unwrap();
        assert_eq!(gaps.len(), 28);
        for gap in gaps {
            let count = |key: &str| gap[key].as_i64().unwrap();
            assert_eq!(count("pairs"), 3);
            assert_eq!(count("bothWon") + count("fromOnly"), wins(&gap["from"]));
            assert_eq!(count("bothWon") + count("toOnly"), wins(&gap["to"]));
            assert_eq!(
                count("pairs") - count("bothWon") - count("fromOnly") - count("toOnly"),
                count("neitherWon")
            );
        }
    }
}

/// Les huit variantes rendent l'écart garder-changer lisible (`synthesis.md#garder-changer`) : les deux positions ont autant de
/// parties, chaque forme de main y est gardée et changée autant de fois, et ses victoires sont celles des variantes qui l'imposent.
#[test]
fn les_huit_variantes_gardent_et_changent_chaque_main_autant_de_fois() {
    let campaign = read(&request(5, &eight(), &json!(["opening_hand", "variants"]), 1)).unwrap();
    let synthesis: Value = serde_json::from_str(&campaign.play(threads(1)).unwrap().write()).unwrap();
    let count = |value: &Value| value.as_i64().unwrap();
    for opponent in synthesis["opponents"].as_array().unwrap() {
        let mut dealt = Vec::new();
        for position in ["first", "second"] {
            // Cinq graines, quatre mulligans.
            assert_eq!(opponent[position]["games"], 20);
            let shapes = opponent[position]["openingHand"]["shapes"].as_array().unwrap();
            let mut rows = Vec::new();
            for row in shapes {
                assert_eq!(row["kept"]["games"], row["mulliganed"]["games"], "{row}");
                if count(&row["kept"]["games"]) > 0 {
                    rows.push([&row["units"], &row["gears"], &row["programs"], &row["kept"]["games"]].map(count));
                }
            }
            dealt.push(rows);
            for (fate, hand) in [("kept", "keep"), ("mulliganed", "mulligan")] {
                let results = opponent["variants"]["results"].as_array().unwrap().iter();
                let imposed: i64 = results
                    .filter(|row| row["variant"]["position"] == position && row["variant"]["deckHand"] == hand)
                    .map(|row| count(&row["wins"]))
                    .sum();
                let won: i64 = shapes.iter().map(|row| count(&row[fate]["wins"])).sum();
                assert_eq!(won, imposed, "{position} {fate}");
            }
        }
        // Les mêmes mains distribuées aux deux positions.
        assert_eq!(dealt[0], dealt[1]);
    }
}

#[test]
fn une_configuration_qui_ne_tient_pas_est_refusee_avec_sa_raison() {
    let with = |pointer: &str, value: Value| {
        let mut body = Value::Object(request(1, &free(), &all(), 1));
        *body.pointer_mut(pointer).unwrap() = value;
        let Value::Object(body) = body else { unreachable!() };
        refused(&body)
    };
    let one = json!({"deckHand": null, "opponentHand": null, "first": null});

    for (pointer, value, said) in [
        ("/configuration/format", json!("2.0"), "ce moteur lit 1.0"),
        ("/configuration/seeds", json!(0), "configuration"),
        ("/configuration/threads", json!(0), "configuration"),
        ("/configuration/variants", json!([]), "au moins une"),
        (
            "/configuration/variants",
            json!([one, one]),
            "« variants » porte deux fois",
        ),
        (
            "/configuration/variants",
            json!([{"deckHand": null, "first": null}]),
            "opponentHand",
        ),
        (
            "/configuration/synthesis",
            json!(["actions", "actions"]),
            "« synthesis » porte deux fois",
        ),
        (
            "/configuration/synthesis",
            json!(["combos"]),
            "la synthèse demande « combos »",
        ),
        (
            "/configuration/synthesis",
            json!(["outside"]),
            "unknown variant `outside`",
        ),
        ("/configuration/synthesis", json!(["plans"]), "plans"),
        (
            "/configuration/synthesis",
            json!(["journeys"]),
            "« journeys » sans « combos »",
        ),
        (
            "/configuration/synthesis",
            json!(["after"]),
            "« after » sans « journeys »",
        ),
        ("/configuration/behaviours/deck", json!("mcts"), "mcts"),
        (
            "/configuration/opponents",
            json!({"lists": []}),
            "« opponents.lists » est vide",
        ),
        (
            "/configuration/opponents",
            json!({"lists": ["yyr"], "signature": "yyr"}),
            "configuration",
        ),
        (
            "/configuration/opponents",
            json!({"signature": "rry"}),
            "la configuration demande rry",
        ),
        (
            "/configuration/opponents",
            json!({"lists": ["ola_rry"]}),
            "la configuration demande [ola_rry]",
        ),
        (
            "/configuration/deck",
            json!("yyr_river"),
            "la configuration étudie yyr_river",
        ),
        ("/configuration/seeds", json!(i64::MAX), "plus de parties"),
        (
            "/opponents/0/name",
            json!("gig_control_ggy"),
            "deux fois la liste gig_control_ggy",
        ),
        ("/seed", json!("11"), "seed"),
    ] {
        let message = with(pointer, value);
        assert!(message.contains(said), "{pointer} : {message}");
    }
}

/// Une signature : toutes les listes données la portent, et se rangent sur une seule ligne.
#[test]
fn les_listes_d_une_signature_font_une_ligne() {
    let mut body = Value::Object(request(1, &free(), &json!(["variants"]), 1));
    body["configuration"]["opponents"] = json!({"signature": "xyz"});
    for list in body["opponents"].as_array_mut().unwrap() {
        list["signature"] = json!("xyz");
    }
    let Value::Object(mut body) = body else { unreachable!() };
    let synthesis: Value = serde_json::from_str(&read(&body).unwrap().play(threads(1)).unwrap().write()).unwrap();

    assert_eq!(synthesis["opponents"].as_array().unwrap().len(), 1);
    assert_eq!(
        synthesis["opponents"][0]["lists"],
        json!(["gig_control_ggy", "ideal_blue_mono_bbb", "ola_rry"])
    );
    body["opponents"] = json!([]);
    assert_eq!(refused(&body), "« opponents » est vide : aucune liste xyz à jouer");
}

/// Quatre variantes, dont une libre qui joue aux deux positions.
fn four() -> Value {
    json!([
        {"deckHand": "keep", "opponentHand": null, "first": "deck"},
        {"deckHand": "mulligan", "opponentHand": null, "first": "deck"},
        {"deckHand": "keep", "opponentHand": "mulligan", "first": "opponent"},
        {"deckHand": null, "opponentHand": null, "first": null}
    ])
}

/// 24 parties. Un fil les additionne une à une, quatre additionnent des sommes : la même synthèse, rejouée comprise.
#[test]
fn les_values_d_une_campagne_ne_dependent_ni_des_fils_ni_du_moment() {
    let campaign = read(&request(2, &four(), &json!(["values"]), 4)).unwrap();
    let played = |count| campaign.play(threads(count)).unwrap().write();
    let alone = played(1);

    assert_eq!(alone, played(1));
    assert_eq!(alone, played(4));
}

/// Les mêmes 24 parties, jouées seules puis additionnées ici, nombre par nombre sous son chemin : ce que la campagne écrit.
#[test]
fn les_values_d_une_campagne_sont_la_somme_de_celles_de_ses_parties() {
    let campaign = read(&request(2, &four(), &json!(["values", "units"]), 1)).unwrap();
    let synthesis: Value = serde_json::from_str(&campaign.play(threads(2)).unwrap().write()).unwrap();
    let mut written = BTreeMap::new();
    for opponent in synthesis["opponents"].as_array().unwrap() {
        for row in opponent["values"].as_array().unwrap() {
            let mut counts = row.clone();
            let variant = counts.as_object_mut().unwrap().remove("variant").unwrap();
            add_numbers(&mut written, &format!("{} {variant}", opponent["lists"][0]), &counts);
        }
    }

    let mut summed = BTreeMap::new();
    for rank in 0..campaign.games() {
        let game = campaign.game(rank).unwrap();
        let (first, values) = valued(&campaign, &game);
        let mut variant = to_json(&game.variant);
        variant["position"] = json!(if first { "first" } else { "second" });
        add_numbers(
            &mut summed,
            &format!("\"{}\" {variant}", game.opponent),
            &to_json(&values),
        );
    }

    assert!(!written.is_empty());
    assert_eq!(written, summed);
}

fn valued(campaign: &Campaign, game: &CampaignGame<'_>) -> (bool, ValueCount) {
    let (imposed, seats) = (game.variant.imposed(), campaign.seats);
    let (_, _, count, values) =
        whole_game::play_valued(&campaign.origin(game), imposed, seats, 0, "", MAX_TURNS).unwrap();

    (count.first, values)
}

/// Chaque nombre sous son chemin, une ligne de tour nommée par son tour.
fn add_numbers(into: &mut BTreeMap<String, i64>, path: &str, value: &Value) {
    match value {
        Value::Object(object) => {
            for (key, inner) in object.iter().filter(|(key, _)| *key != "turn") {
                add_numbers(into, &format!("{path}.{key}"), inner);
            }
        }
        Value::Array(rows) => {
            for row in rows {
                add_numbers(into, &format!("{path}[{}]", row["turn"]), row);
            }
        }
        number => *into.entry(path.to_owned()).or_default() += number.as_i64().unwrap(),
    }
}

/// Le format est le même dans les deux cas ; `values` n'ajoute que sa clef, et relever ne change aucun autre compte.
#[test]
fn demander_les_values_n_ajoute_que_leur_clef() {
    let played = |parts: &[&str]| -> Value {
        let campaign = read(&request(1, &four(), &json!(parts), 1)).unwrap();
        serde_json::from_str(&campaign.play(threads(1)).unwrap().write()).unwrap()
    };
    let others = ["actions", "measures", "opening_hand", "variants"];
    let bare = played(&others);
    let mut with = played(&[&others[..], &["values"]].concat());

    assert_eq!(bare["format"], "1.1");
    for opponent in with["opponents"].as_array_mut().unwrap() {
        let values = opponent.as_object_mut().unwrap().remove("values").unwrap();
        assert!(!values.as_array().unwrap().is_empty());
    }
    assert_eq!(with, bare);
}

/// Toutes les parts d'E14 : la synthèse que la garde PHP relit.
#[test]
fn la_synthese_suivie_est_celle_que_le_moteur_joue() {
    let what = "Une campagne de 36 parties et la synthèse que le moteur en rend (cyberpunk E14/3.1) ; CAMPAIGN_WRITE=1 la réécrit.";

    tracked("campaign-vector.json", what, &all());
}

/// Les mêmes parties, leurs values à la place des autres comptes.
#[test]
fn les_values_suivies_sont_celles_que_le_moteur_releve() {
    let what =
        "Les 36 parties de campaign-vector.json et leurs values (cyberpunk E16/3.1) ; CAMPAIGN_WRITE=1 la réécrit.";

    tracked("campaign-values-vector.json", what, &json!(["variants", "values"]));
}

/// Quatre parties où les deux sièges cherchent, à un budget de test (cyberpunk E15/3.2).
fn searching(behaviours: [&str; 2], playouts: u32) -> Map<String, Value> {
    let mut body = Value::Object(request(1, &four(), &json!(["actions"]), 4));
    body["configuration"]["behaviours"] = json!({"deck": behaviours[0], "opponent": behaviours[1]});
    body["configuration"]["opponents"]["lists"] = json!(["ola_rry"]);
    body["opponents"].as_array_mut().unwrap().truncate(1);
    body["search"] = json!({"playouts": playouts, "exploration": 1.5});
    let Value::Object(body) = body else { unreachable!() };

    body
}

#[test]
fn les_comptes_de_la_recherche_suivis_sont_ceux_que_le_moteur_compte() {
    let what = "Quatre parties de mcts contre mcts à 6 tirages et les comptes de leurs recherches (cyberpunk E15/3.2) ; \
                CAMPAIGN_WRITE=1 la réécrit.";

    held("campaign-search-vector.json", what, &searching(["mcts", "mcts"], 6));
}

/// Le format et la part `search` ne viennent qu'avec un siège qui cherche ; l'autre siège y vaut `null`, jamais zéro.
#[test]
fn la_part_de_la_recherche_suit_les_sieges_qui_cherchent() {
    let written = |behaviours| -> Value {
        let campaign = read(&searching(behaviours, 2)).unwrap();
        let alone = campaign.play(threads(1)).unwrap().write();
        assert_eq!(alone, campaign.play(threads(4)).unwrap().write());
        serde_json::from_str(&alone).unwrap()
    };
    for (behaviours, null) in [(["mcts", "baseline"], "opponent"), (["random", "mcts"], "deck")] {
        let synthesis = written(behaviours);
        assert_eq!(synthesis["format"], WITH_SEARCH);
        for position in ["first", "second"] {
            let search = synthesis["opponents"][0][position]["search"].as_object().unwrap();
            assert_eq!(search.len(), 2);
            for (seat, counts) in search {
                assert_eq!(counts.is_null(), seat == null, "{behaviours:?} {position} {seat}");
            }
        }
    }

    let campaign = read(&request(1, &four(), &all(), 1)).unwrap();
    let synthesis = campaign.play(threads(1)).unwrap().write();
    assert!(synthesis.starts_with(&format!(r#"{{"format":"{WITHOUT_SEARCH}""#)));
    assert!(!synthesis.contains("search"));
}

/// La campagne de l'exemple de `combos.md`, telle que PHP la demande : son échelle est celle de `values.json`, qu'un test du plugin
/// recalcule (`ChainsExampleTest`).
fn example() -> Map<String, Value> {
    let data: Value = serde_json::from_str(include_str!("../../tests/campaign-combos-request.json")).unwrap();
    let Value::Object(body) = &data["request"] else {
        unreachable!()
    };

    body.clone()
}

/// Les deux sièges, les deux positions, deux listes d'une même signature.
fn combining(parts: &Value) -> Map<String, Value> {
    let mut body = Value::Object(request(2, &four(), parts, 4));
    body["configuration"]["opponents"] = json!({"signature": "xyz"});
    for list in body["opponents"].as_array_mut().unwrap() {
        list["signature"] = json!("xyz");
    }
    if parts.as_array().unwrap().contains(&json!("combos")) {
        body["combos"] = example()["combos"].clone();
    }
    let Value::Object(body) = body else { unreachable!() };

    body
}

#[test]
fn les_combos_d_une_campagne_ne_dependent_ni_des_fils_ni_du_moment() {
    let campaign = read(&combining(&json!(["combos"]))).unwrap();
    let played = |count| campaign.play(threads(count)).unwrap().write();
    let alone = played(1);

    assert_eq!(alone, played(1));
    assert_eq!(alone, played(5));
}

/// **Une limite plus haute ajoute des lignes et n'en change aucune** (cyberpunk E17/2.3) : à 20, chaque ligne écrite à 5 est là, avec
/// les mêmes nombres, et ce qui n'est pas écrit diminue d'autant.
#[test]
fn une_limite_plus_haute_garde_chaque_ligne_et_ses_nombres() {
    let played = |limit: usize| -> Value {
        let mut body = combining(&json!(["combos"]));
        body["combos"]["limit"] = json!(limit);
        let written = read(&body).unwrap().play(threads(4)).unwrap().write();

        serde_json::from_str(&written).unwrap()
    };
    let (narrow, wide) = (played(5), played(20));
    let mut added = 0;
    for position in ["first", "second"] {
        for seat in ["deck", "opponent"] {
            let counted = |of: &Value| of["opponents"][0][position]["combos"][seat]["chains"].clone();
            let (narrow, wide) = (counted(&narrow), counted(&wide));
            let rows = |of: &Value| of["suites"].as_array().unwrap().clone();
            let (fewer, more) = (rows(&narrow), rows(&wide));
            for (rows, limit) in [(&fewer, 5), (&more, 20)] {
                assert!(ranked(rows) <= limit, "{position}, {seat}, {limit}");
            }
            for row in &fewer {
                assert!(more.contains(row), "{position}, {seat} : {row}");
            }
            let aside = |of: &Value| -> i64 {
                let others = of["others"].as_array().unwrap().iter();
                others.map(|length| length["distinct"].as_i64().unwrap()).sum()
            };
            assert_eq!(fewer.len() as i64 + aside(&narrow), more.len() as i64 + aside(&wide));
            added += more.len() - fewer.len();
        }
    }
    assert!(
        added > 0,
        "aucun siège n'a plus de cinq chaînes : ce test ne garde rien"
    );
}

/// Les lignes qui tiennent une place de la limite : toutes, moins celles qui ne sont là qu'en début d'une autre — les moins grandes, et
/// celles sans value.
fn ranked(rows: &[Value]) -> usize {
    let list = |row: &Value, key: &str| row[key].as_array().unwrap().clone();
    let starts = |one: &Value| {
        let (start, links) = (list(one, "cards"), list(one, "links"));
        rows.iter().any(|row| {
            let suite = list(row, "cards");
            let inside = |link: &Value| {
                ["from", "to"]
                    .iter()
                    .all(|end| link[end].as_u64().unwrap() < start.len() as u64)
            };
            let mut kept = list(row, "links");
            kept.retain(inside);
            suite.len() > start.len() && suite.starts_with(&start) && kept == links
        })
    };
    let total = |row: &Value| row["value"]["total"].as_i64().unwrap();
    let least = rows.iter().filter(|row| !starts(row)).map(total).min().unwrap_or(1);
    assert!(least > 0, "une suite sans value n'est écrite qu'en début d'une autre");

    // À la value du dernier rang, un début peut être gardé ou ajouté : il n'est pas compté ici.
    rows.iter().filter(|row| total(row) > least || !starts(row)).count()
}

/// Les compter ne change aucun autre compte, les values comprises : seuls le format et la clef `combos` s'ajoutent.
#[test]
fn demander_les_combos_n_ajoute_que_leur_clef() {
    let played = |parts: &[&str]| -> Value {
        let campaign = read(&combining(&json!(parts))).unwrap();
        serde_json::from_str(&campaign.play(threads(2)).unwrap().write()).unwrap()
    };
    let others = ["actions", "measures", "opening_hand", "variants", "values"];
    let bare = played(&others);
    let mut with = played(&[&others[..], &["combos"]].concat());
    let mut written = 0;

    assert_eq!(
        (&bare["format"], &with["format"]),
        (&json!(WITHOUT_SEARCH), &json!(WITH_COMBOS))
    );
    with["format"] = bare["format"].clone();
    for opponent in with["opponents"].as_array_mut().unwrap() {
        for position in ["first", "second"] {
            let combos = opponent[position].as_object_mut().unwrap().remove("combos").unwrap();
            for seat in ["deck", "opponent"] {
                written += combos[seat]["chains"]["suites"].as_array().unwrap().len();
            }
        }
    }
    assert_eq!(with, bare);
    assert!(written > 0, "aucune chaîne écrite : ce test ne garde rien");
}

/// Chaque siège de chaque position, ses chaînes.
fn seats(synthesis: &mut Value) -> Vec<&mut Map<String, Value>> {
    let opponents = synthesis["opponents"].as_array_mut().unwrap().iter_mut();
    let positions = opponents.flat_map(|one| one.as_object_mut().unwrap().iter_mut());
    let combos = positions.filter_map(|(_, position)| position.get_mut("combos")?.as_object_mut());
    let seats = combos.flat_map(|combos| combos.iter_mut());

    seats
        .filter_map(|(_, seat)| seat.get_mut("chains")?.as_object_mut())
        .collect()
}

/// Les issues n'ajoutent que leur clef et leur format, et ne dépendent ni des fils ni du moment.
#[test]
fn demander_les_issues_n_ajoute_que_leur_clef() {
    let played = |parts: &[&str], count| {
        let campaign = read(&combining(&json!(parts))).unwrap();
        campaign.play(threads(count)).unwrap().write()
    };
    let bare: Value = serde_json::from_str(&played(&["combos", "measures"], 2)).unwrap();
    let written = played(&["combos", "measures", "starts"], 1);
    assert_eq!(written, played(&["combos", "measures", "starts"], 5));

    let mut with: Value = serde_json::from_str(&written).unwrap();
    assert_eq!(with["format"], WITH_STARTS);
    with["format"] = bare["format"].clone();
    let mut starts = 0;
    for chains in seats(&mut with) {
        starts += chains.remove("starts").unwrap().as_array().unwrap().len();
    }
    assert_eq!(with, bare);
    assert!(starts > 0, "aucun début écrit : ce test ne garde rien");
}

/// [`combining`], les counters demandés avec leur limite.
fn countering(parts: &[&str]) -> Map<String, Value> {
    let mut body = combining(&json!(parts));
    body["combos"]["countersLimit"] = json!(100);

    body
}

/// **Les counters n'ajoutent que leurs clefs et leur format** : la limite, la liste d'un siège, la marque d'une chaîne. Ils ne
/// dépendent ni des fils ni du moment, et la partie jouée est la même.
#[test]
fn demander_les_counters_n_ajoute_que_leurs_clefs() {
    let bare = combining(&json!(["combos", "starts", "values"]));
    let bare: Value = serde_json::from_str(&read(&bare).unwrap().play(threads(2)).unwrap().write()).unwrap();
    let campaign = read(&countering(&["combos", "counters", "starts", "values"])).unwrap();
    let written = campaign.play(threads(1)).unwrap().write();
    assert_eq!(written, campaign.play(threads(5)).unwrap().write());

    let mut with: Value = serde_json::from_str(&written).unwrap();
    assert_eq!(
        (&bare["format"], &with["format"]),
        (&json!(WITH_STARTS), &json!(WITH_COUNTERS))
    );
    with["format"] = bare["format"].clone();
    let mut lines = 0;
    for position in ["first", "second"] {
        let combos = with["opponents"][0][position]["combos"].as_object_mut().unwrap();
        assert_eq!(combos.remove("countersLimit"), Some(json!(100)));
        for seat in ["deck", "opponent"] {
            let counters = combos[seat].as_object_mut().unwrap().remove("counters").unwrap();
            lines += counters["lines"].as_array().unwrap().len();
        }
    }
    for chains in seats(&mut with) {
        for row in chains["suites"].as_array_mut().unwrap() {
            row.as_object_mut().unwrap().remove("counters");
        }
    }
    assert_eq!(with, bare);
    assert!(lines > 0, "aucun counter écrit : ce test ne garde rien");
}

/// Sans les issues, le format est le même : `3.2` dit que les counters sont là, chaque clef dit le reste.
#[test]
fn les_counters_se_demandent_sans_les_issues() {
    let written = read(&countering(&["combos", "counters"]))
        .unwrap()
        .play(threads(2))
        .unwrap()
        .write();

    assert!(written.starts_with(&format!(r#"{{"format":"{WITH_COUNTERS}""#)));
    assert!(!written.contains(r#""starts":"#));
}

/// **Le contre n'ajoute que ses clefs et son format** : `counter` sur chaque issue. Il ne dépend ni des fils ni du moment.
#[test]
fn demander_le_contre_n_ajoute_que_ses_clefs() {
    let bare = read(&countering(&["combos", "starts", "counters"])).unwrap();
    let bare: Value = serde_json::from_str(&bare.play(threads(2)).unwrap().write()).unwrap();
    let campaign = read(&countering(&["combos", "starts", "counters", "rival_plays"])).unwrap();
    let written = campaign.play(threads(1)).unwrap().write();
    assert_eq!(written, campaign.play(threads(5)).unwrap().write());

    let mut with: Value = serde_json::from_str(&written).unwrap();
    assert_eq!(
        (&bare["format"], &with["format"]),
        (&json!(WITH_COUNTERS), &json!(WITH_RIVAL_PLAYS))
    );
    with["format"] = bare["format"].clone();
    let (mut cards, mut marks) = (0, 0);
    for chains in seats(&mut with) {
        for start in chains["starts"].as_array_mut().unwrap() {
            let mut issues = vec![start["interrupted"].take(), start["gameOver"].take()];
            issues.extend(start["followed"].as_array_mut().unwrap().iter_mut().map(Value::take));
            for issue in &mut issues {
                let counter = issue.as_object_mut().unwrap().remove("counter").unwrap();
                let rows = counter["cards"].as_array().unwrap();
                assert_eq!(rows.is_empty(), counter["none"] == issue["games"], "{counter}");
                cards += rows.len();
                marks += rows.iter().filter(|row| row.get("counters").is_some()).count();
            }
            start["followed"] = Value::Array(issues.split_off(2));
            start["gameOver"] = issues.pop().unwrap();
            start["interrupted"] = issues.pop().unwrap();
        }
    }
    assert_eq!(with, bare);
    assert!(
        cards > 0 && marks > 0,
        "aucune carte, ou aucune marquée : ce test ne garde rien"
    );
}

/// Un nom : les cartes et les liens d'une ligne, ou ceux de son début et de la branche qui le prolonge.
fn named(cards: &Value, links: &Value, branch: Option<&Value>) -> String {
    let (mut cards, mut links) = (cards.as_array().unwrap().clone(), links.as_array().unwrap().clone());
    if let Some(branch) = branch {
        cards.push(branch["card"].clone());
        links.extend(branch["links"].as_array().unwrap().iter().cloned());
    }

    json!([cards, links]).to_string()
}

/// Les issues d'un début font ses parties et ses victoires, qui sont celles de sa ligne ; et une chaîne écrite a celles où elle a suivi son
/// début d'abord, plus celles où elle est venue ensuite (`combos.md#ensuite`).
#[test]
fn les_issues_d_un_debut_font_ses_parties_et_celles_de_ses_chaines() {
    let campaign = read(&combining(&json!(["combos", "starts"]))).unwrap();
    let mut synthesis: Value = serde_json::from_str(&campaign.play(threads(4)).unwrap().write()).unwrap();
    let score = |row: &Value| [&row["games"], &row["wins"]].map(|count| count.as_i64().unwrap());
    let add = |sum: &mut [i64; 2], [games, wins]: [i64; 2]| *sum = [sum[0] + games, sum[1] + wins];
    let mut later = 0;
    for chains in seats(&mut synthesis) {
        let mut held: BTreeMap<String, [i64; 2]> = BTreeMap::new();
        let mut starts = BTreeMap::new();
        for start in chains["starts"].as_array().unwrap() {
            let followed = start["followed"].as_array().unwrap();
            let mut sum = [0; 2];
            for issue in followed.iter().chain([&start["interrupted"], &start["gameOver"]]) {
                add(&mut sum, score(issue));
            }
            assert_eq!(sum, score(start), "{start}");
            starts.insert(named(&start["cards"], &start["links"], None), score(start));
            for branch in followed {
                let then = branch["then"].as_array().unwrap();
                later += then.len();
                for one in then.iter().chain([branch]) {
                    let name = named(&start["cards"], &start["links"], Some(one));
                    add(held.entry(name).or_default(), score(one));
                }
            }
        }
        for suite in chains["suites"].as_array().unwrap() {
            let name = named(&suite["cards"], &suite["links"], None);
            assert_eq!(held[&name], score(suite), "{name}");
            assert!(starts.get(&name).is_none_or(|start| *start == score(suite)), "{name}");
        }
    }
    assert!(later > 0, "aucune branche venue ensuite : ce test ne garde rien");
}

/// Une échelle qu'aucune synthèse ne lirait est refusée, comme une synthèse qui la demande sans elle.
#[test]
fn l_echelle_et_la_synthese_vont_ensemble() {
    let mut body = combining(&json!(["combos"]));
    body.remove("combos");
    assert!(refused(&body).contains("n'en porte pas l'échelle"));

    let mut body = combining(&json!(["actions"]));
    body.insert("combos".to_owned(), example()["combos"].clone());
    assert!(refused(&body).contains("ne se lit que d'une synthèse qui la demande"));

    let body = combining(&json!(["starts"]));
    assert!(refused(&body).contains("demande « starts » sans « combos »"));

    let body = combining(&json!(["counters"]));
    assert!(refused(&body).contains("demande « counters » sans « combos »"));
    let body = combining(&json!(["combos", "counters"]));
    assert!(refused(&body).contains("n'en porte pas « countersLimit »"));
    let body = countering(&["combos"]);
    assert!(refused(&body).contains("ne se lit que d'une synthèse qui demande « counters »"));
    for parts in [
        &["combos", "counters", "rival_plays"][..],
        &["combos", "starts", "rival_plays"],
    ] {
        assert!(refused(&countering(parts)).contains("demande « rival_plays » sans « starts »"));
    }
    for parts in [&["units"][..], &["actions", "units"]] {
        assert!(refused(&combining(&json!(parts))).contains("demande « units » sans « values » ni « combos »"));
    }
    for parts in [&["gains"][..], &["values", "units", "gains"]] {
        assert!(refused(&combining(&json!(parts))).contains("demande « gains » sans « combos »"));
    }
    let mut body = countering(&["combos", "counters"]);
    body["combos"]["countersLimit"] = json!(0);
    assert!(refused(&body).contains("« countersLimit » est un entier d'au moins 1"));
}

/// **L'exemple entier de la fiche E17/1.4.** Son attendu, `chains-example.json`, a été écrit avant ce compte ; il est sous `src/`, que
/// ce crate ne voit pas : la garde PHP le compare ligne à ligne à la synthèse tenue ici (`ChainsExampleTest`).
#[test]
fn les_chaines_suivies_sont_celles_que_le_moteur_compte() {
    let what = "Les deux parties de l'exemple de combos.md et leurs chaînes, à la limite de 20 (cyberpunk E17/2.8) ; \
                CAMPAIGN_WRITE=1 la réécrit.";

    held("campaign-combos-vector.json", what, &example());

    let synthesis: Value = serde_json::from_str(&read(&example()).unwrap().play(threads(1)).unwrap().write()).unwrap();
    let measures = &synthesis["opponents"][0]["first"]["measures"];
    let total = |key: &str| measures[key]["total"].as_i64().unwrap();
    assert_eq!(
        ["powerPlayed", "eddiesSpent", "rivalPowerDefeated", "gigsStolen"].map(total),
        [49, 59, 17, 7]
    );
}

/// **Les liens que l'agent de la fiche E17/1.4 a lus à la main dans les traces**, et ceux que le moteur relève : les trois parties de
/// l'exemple, chaque fait avec son tour et le pas de la trace qui le fonde. La même garde PHP les compare à `chains-example.json`.
#[test]
fn les_liens_suivis_sont_ceux_que_le_moteur_releve() {
    let mut body = example();
    body["configuration"]["seeds"] = json!(4);
    let campaign = read(&body).unwrap();
    let games: Vec<Value> = [0, 1, 3]
        .into_iter()
        .map(|rank| {
            let game = campaign.game(rank).unwrap();
            let played = campaign.count(&campaign.origin(&game), &game).unwrap();
            let [deck, opponent] = played.turns.as_ref().unwrap();
            let side = |plays: &SeatPlays| {
                let turns = plays.turns.iter().map(|turn| {
                    let [power, eddies, defeated, gigs] = turn.measures;
                    let cards = turn.cards.iter().map(|&card| catalogue()[usize::from(card)]);
                    json!({
                        "measures": {
                            "powerPlayed": power, "eddiesSpent": eddies, "rivalPowerDefeated": defeated, "gigsStolen": gigs
                        },
                        "plays": cards.collect::<Vec<_>>(),
                    })
                });

                json!({"turns": turns.collect::<Vec<_>>(), "links": plays.links.links, "brought": plays.links.brought})
            };
            json!({"rank": rank, "deck": side(deck), "opponent": side(opponent)})
        })
        .collect();
    let what = "Les trois parties de l'exemple de combos.md : ce que chaque siège y joue et les liens que le moteur y relève \
                (cyberpunk E17/2.8) ; CAMPAIGN_WRITE=1 la réécrit.";

    kept(
        "campaign-links-vector.json",
        &format!("{}\n", json!({"header": {"what": what}, "games": games})),
    );
}

/// **Les actes que l'agent de la fiche E17/1.5 a lus à la main dans les traces**, et ceux que le moteur relève : les trois parties de
/// l'exemple. La garde PHP les compare à `counters-example.json` (`CountersExampleTest`).
#[test]
fn les_actes_suivis_sont_ceux_que_le_moteur_releve() {
    let mut body = example();
    body["configuration"]["seeds"] = json!(4);
    body["configuration"]["synthesis"]
        .as_array_mut()
        .unwrap()
        .push(json!("counters"));
    body["combos"]["countersLimit"] = json!(100);
    let campaign = read(&body).unwrap();
    let games = [0, 1, 3].map(|rank| {
        let game = campaign.game(rank).unwrap();
        let played = campaign.count(&campaign.origin(&game), &game).unwrap();
        let [deck, opponent] =
            played.turns.as_ref().unwrap().each_ref().map(|plays| {
                let acts = plays.acts.acts.iter().map(|act| {
                let reduced = Target::ALL.into_iter().zip(act.reduced).filter(|(_, amount)| *amount > 0);
                let reduced = reduced.map(|(target, amount)| json!({"target": target, "amount": amount}));
                json!({
                    "play": act.play, "card": catalogue()[usize::from(act.card)], "start": act.start, "turn": act.turn,
                    "form": act.stance, "reduced": reduced.collect::<Vec<_>>(),
                })
            });
                acts.collect::<Vec<_>>()
            });
        json!({"rank": rank, "deck": deck, "opponent": opponent})
    });
    let what = "Les trois parties de l'exemple de counters.md : ce que les cartes de chaque siège y prennent à l'autre \
                (cyberpunk E17/2.9) ; CAMPAIGN_WRITE=1 la réécrit.";

    kept(
        "campaign-acts-vector.json",
        &format!("{}\n", json!({"header": {"what": what}, "games": games})),
    );
}

/// Les deux parties de l'exemple et leurs counters, que la même garde recalcule des actes de `counters-example.json`. La limite des
/// chaînes est celle d'une vraie campagne.
#[test]
fn les_counters_suivis_sont_ceux_que_le_moteur_compte() {
    let what = "Les deux parties de campaign-combos-vector.json et leurs counters (cyberpunk E17/2.9) ; CAMPAIGN_WRITE=1 la réécrit.";
    let mut body = example();
    body["configuration"]["synthesis"]
        .as_array_mut()
        .unwrap()
        .push(json!("counters"));
    body["combos"]["countersLimit"] = json!(100);

    held("campaign-counters-vector.json", what, &body);
}

/// Les deux parties de l'exemple et les issues de leurs débuts, que la garde PHP recalcule des faits de `chains-example.json`
/// (`ChainStartsExampleTest`).
#[test]
fn les_issues_suivies_sont_celles_que_le_moteur_compte() {
    let what = "Les deux parties de campaign-combos-vector.json et les issues des débuts de leurs chaînes (cyberpunk E17/2.1) ; \
                CAMPAIGN_WRITE=1 la réécrit.";
    let mut body = example();
    body["configuration"]["synthesis"]
        .as_array_mut()
        .unwrap()
        .push(json!("starts"));

    held("campaign-starts-vector.json", what, &body);
}

/// Les mêmes issues, chacune avec ce que l'adversaire a joué pendant elle, que la garde PHP refait des faits de `chains-example.json` et
/// des actes de `counters-example.json` (`RivalPlaysExampleTest`).
#[test]
fn les_contres_suivis_sont_ceux_que_le_moteur_compte() {
    let what = "Les deux parties de campaign-combos-vector.json, les issues de leurs débuts et le contre de chacune (cyberpunk E17/2.2) ; \
                CAMPAIGN_WRITE=1 la réécrit.";

    held("campaign-rival-plays-vector.json", what, &contested());
}

/// [`example`], tout ce qui se demande des chaînes demandé.
fn contested() -> Map<String, Value> {
    let mut body = example();
    let parts = body["configuration"]["synthesis"].as_array_mut().unwrap();
    parts.extend(["starts", "counters", "rival_plays"].map(|part| json!(part)));
    body["combos"]["countersLimit"] = json!(100);

    body
}

/// **L'exemple de la fiche E17/1.1**, écrit à la main sur les combos : les deux mêmes parties, leurs cartes liées par les paires sur le
/// papier que PHP envoyait alors, et non par ce qu'elles se sont fait. La garde PHP le compare à `starts-example.json`.
#[test]
fn les_issues_de_l_exemple_ecrit_sur_les_combos_sont_retrouvees() {
    let paper: Value = serde_json::from_str(include_str!("../../tests/campaign-format-2-0.json")).unwrap();
    let pairs: Vec<[&str; 2]> = Vec::deserialize(&paper["links"]).unwrap();
    let linked = |one: u16, other: u16| {
        let [one, other] = [one, other].map(|card| catalogue()[usize::from(card)]);
        pairs.contains(&[one, other]) || pairs.contains(&[other, one])
    };
    let campaign = read(&contested()).unwrap();
    let asked = campaign.combos.as_ref().unwrap();
    let mut recorded = Recorded::default();
    for rank in [0, 1] {
        let game = campaign.game(rank).unwrap();
        let played = campaign.count(&campaign.origin(&game), &game).unwrap();
        let winner = if played.count.position.wins == 1 { 0 } else { 1 };
        let mut turns = played.turns.unwrap();
        for seat in &mut turns {
            seat.links.links = on_paper(seat, linked);
        }
        let ended = Ended {
            rank,
            list: 0,
            winner: Some(winner),
            position: Position::First,
            turns: &turns,
        };
        recorded.take_in(asked, &ended);
    }
    let of = |seat| {
        let counted = SeatCombos::count(asked, &recorded, seat, Position::First, true);
        serde_json::to_value(counted).unwrap()["chains"]["starts"].take()
    };
    let what = "Les débuts des combos des deux parties de campaign-format-2-0.json, liées par ses paires : l'exemple de la fiche \
                E17/1.1 (cyberpunk E17/2.1) ; CAMPAIGN_WRITE=1 la réécrit.";
    let written = json!({"header": {"what": what}, "deck": of(0), "opponent": of(1)});

    kept("campaign-paper-starts-vector.json", &format!("{written}\n"));
}

/// Un lien par couple de plays dont les cartes font une paire ; la même forme pour tous, les cartes seules nommant alors une combo.
fn on_paper(plays: &SeatPlays, linked: impl Fn(u16, u16) -> bool) -> Vec<Link> {
    let turns = plays.turns.iter().zip(1..);
    let played: Vec<(u16, u16)> = turns
        .flat_map(|(turn, at)| turn.cards.iter().map(move |&card| (at, card)))
        .collect();
    let mut links = Vec::new();
    for (to, &(_, earlier)) in played.iter().enumerate() {
        for (from, &(turn, later)) in played.iter().enumerate().skip(to + 1) {
            if linked(earlier, later) {
                links.push(Link {
                    from: from as u16,
                    to: to as u16,
                    form: Form::Equipped,
                    turn,
                    step: 0,
                });
            }
        }
    }

    links
}

fn tracked(file: &str, what: &str, parts: &Value) {
    held(file, what, &request(3, &four(), parts, 4));
}

fn held(file: &str, what: &str, body: &Map<String, Value>) {
    let campaign = read(body).unwrap();
    let synthesis = campaign.play(threads(2)).unwrap().write();
    let written = format!(
        "{{\"header\":{},\"seed\":{},\"configuration\":{},\"synthesis\":{synthesis}}}\n",
        json!({"what": what}),
        body["seed"],
        body["configuration"]
    );
    kept(file, &written);
}

fn kept(file: &str, written: &str) {
    let path = format!("{}/tests/{file}", env!("CARGO_MANIFEST_DIR"));
    if std::env::var_os(WRITE).is_some() {
        return fs::write(path, written).unwrap();
    }

    assert!(
        fs::read_to_string(path).unwrap() == written,
        "tests/{file} n'est plus ce que le moteur joue"
    );
}

/// Le compte est celui des parties finies, chacune une fois ; le tenir ne change pas un octet de la synthèse.
#[test]
fn chaque_partie_finie_se_compte_une_fois_sans_changer_la_synthese() {
    let body = example();
    let campaign = read(&body).unwrap();
    let alone = campaign.play(threads(1)).unwrap().write();
    for count in [1, 4] {
        let done = AtomicUsize::new(0);

        assert_eq!(campaign.play_counting(threads(count), &done).unwrap().write(), alone);
        assert_eq!(done.into_inner(), campaign.games());
    }
}

/// [`contested`] à la limite d'une chaîne, deux plays nommés : une chaîne que la coupe écarte, une que personne ne joue.
fn naming() -> Map<String, Value> {
    let mut body = contested();
    let equipped = |from: usize| json!({"from": from, "to": 0, "form": "equipped"});
    body["combos"]["limit"] = json!(1);
    body["configuration"]["plays"] = json!([
        {
            "cards": ["river-ward-detective-on-the-hunt", "mantis-blades", "zetatech-faceplate", "mantis-blades"],
            "links": [equipped(1), equipped(2), equipped(3)],
        },
        {
            "cards": ["river-ward-detective-on-the-hunt", "satori-sword-of-saburo", "gorilla-arms"],
            "links": [equipped(1), equipped(2)],
        },
    ]);

    body
}

#[test]
fn les_plays_nommes_suivis_sont_ceux_que_le_moteur_ecrit() {
    let what = "Les deux parties de campaign-combos-vector.json à la limite d'une chaîne, deux plays nommés (cyberpunk E17/2.4) ; \
                CAMPAIGN_WRITE=1 la réécrit.";

    held("campaign-named-plays-vector.json", what, &naming());
}

/// **Nommer n'ajoute que des lignes, leurs débuts et le format** : à la limite de cinq, des plays pris hors de la coupe ont les nombres
/// qu'ils ont à la limite de cinq cents, chaque autre ligne est la même, et l'adversaire ne bouge pas. Rien ne dépend des fils.
#[test]
fn nommer_n_ajoute_que_des_lignes_du_deck_etudie() {
    let played = |limit: usize, plays: Option<&Value>, count| -> String {
        let mut body = countering(&["combos", "starts", "counters", "rival_plays"]);
        body["combos"]["limit"] = json!(limit);
        if let Some(plays) = plays {
            body["configuration"]["plays"] = plays.clone();
        }
        read(&body).unwrap().play(threads(count)).unwrap().write()
    };
    let value = |written: &str| -> Value { serde_json::from_str(written).unwrap() };
    let (mut narrow, mut wide) = (value(&played(5, None, 4)), value(&played(500, None, 4)));
    let identity = |row: &Value| json!({"cards": row["cards"], "links": row["links"]});
    let rows = |chains: &Map<String, Value>, key: &str| chains[key].as_array().unwrap().clone();
    let named: Vec<Value> = {
        let (few, all) = (seats(&mut narrow), seats(&mut wide));
        let few = rows(few[0], "suites");
        let cut = rows(all[0], "suites").into_iter().filter(|row| !few.contains(row));
        cut.step_by(3).take(3).map(|row| identity(&row)).collect()
    };
    assert_eq!(named.len(), 3, "la coupe n'écarte pas assez : ce test ne garde rien");
    let written = played(5, Some(&json!(named)), 1);
    assert_eq!(written, played(5, Some(&json!(named)), 5));

    let mut with = value(&written);
    assert_eq!(
        (&narrow["format"], &with["format"]),
        (&json!(WITH_RIVAL_PLAYS), &json!(WITH_NAMED_PLAYS))
    );
    let sides = seats(&mut narrow)
        .into_iter()
        .zip(seats(&mut wide))
        .zip(seats(&mut with));
    let mut compared = 0;
    for (at, ((narrow, wide), with)) in sides.enumerate() {
        if at % 2 == 1 {
            assert_eq!(with, narrow, "l'adversaire");
            continue;
        }
        for key in ["suites", "starts"] {
            let (few, all, mut found) = (rows(narrow, key), rows(wide, key), rows(with, key));
            let marked: Vec<Value> = found
                .iter()
                .filter(|row| row.get("named").is_some())
                .map(identity)
                .collect();
            assert_eq!(marked.len(), if key == "suites" { named.len() } else { 0 });
            assert!(marked.iter().all(|row| named.contains(row)));
            for row in &mut found {
                row.as_object_mut().unwrap().remove("named");
            }
            assert!(
                few.iter().all(|row| found.contains(row)),
                "{key} : une ligne gardée a changé"
            );
            // Pris à la première position : à la seconde, un play peut n'y être écrit à aucune limite.
            for row in &found {
                let elsewhere = all.iter().find(|one| identity(one) == identity(row));
                assert!(elsewhere.is_none_or(|one| one == row), "{key} : {}", identity(row));
                compared += usize::from(elsewhere.is_some() && !few.contains(row));
            }
        }
    }
    assert!(compared >= 2 * named.len(), "lignes et débuts : {compared}");
}

/// Les clefs que `units` ajoute, où qu'elles soient, et combien.
fn without_units(value: &mut Value) -> usize {
    const KEYS: [&str; 8] = [
        "attackUnits",
        "possibleSteals",
        "unitsGained",
        "rivalUnitsGained",
        "stealsGained",
        "rivalStealsGained",
        "unitsRemoved",
        "stealsRemoved",
    ];
    match value {
        Value::Object(object) => {
            let removed = KEYS.iter().filter(|key| object.remove(**key).is_some()).count();
            removed + object.values_mut().map(without_units).sum::<usize>()
        }
        Value::Array(rows) => rows.iter_mut().map(without_units).sum(),
        _ => 0,
    }
}

/// **Le nombre d'Units et les vols possibles n'ajoutent que leurs clefs et leur format** (cyberpunk E17/2.10) : chaque value, chaque
/// chaîne gardée et chaque counter sont les mêmes, à côté de quoi qu'ils soient demandés. Rien ne dépend des fils.
#[test]
fn demander_les_units_n_ajoute_que_leurs_clefs() {
    for (parts, format, named) in [
        (&["values", "actions"][..], WITHOUT_SEARCH, false),
        (&["combos"], WITH_COMBOS, false),
        (&["combos", "starts", "values"], WITH_STARTS, false),
        (&["combos", "counters"], WITH_COUNTERS, false),
        (
            &["combos", "starts", "counters", "rival_plays", "values"],
            WITH_RIVAL_PLAYS,
            false,
        ),
        (&["combos", "starts", "counters", "rival_plays"], WITH_NAMED_PLAYS, true),
    ] {
        let body = |parts: &[&str]| {
            let mut body = if parts.contains(&"counters") {
                countering(parts)
            } else {
                combining(&json!(parts))
            };
            if named {
                body["configuration"]["plays"] = naming()["configuration"]["plays"].clone();
            }
            read(&body).unwrap()
        };
        let bare: Value = serde_json::from_str(&body(parts).play(threads(3)).unwrap().write()).unwrap();
        let campaign = body(&[parts, &["units"]].concat());
        let written = campaign.play(threads(1)).unwrap().write();
        assert_eq!(written, campaign.play(threads(5)).unwrap().write());

        let mut with: Value = serde_json::from_str(&written).unwrap();
        assert_eq!((&bare["format"], &with["format"]), (&json!(format), &json!(WITH_UNITS)));
        with["format"] = bare["format"].clone();
        assert!(without_units(&mut with) > 0, "{parts:?} : ce test ne garde rien");
        assert_eq!(with, bare, "{parts:?}");
    }
}

/// Les deux nombres que l'agent de la fiche E17/2.10 a lus à la main dans les traces, à côté de chaque Power, et ceux que le moteur relève :
/// chaque tour des trois parties de l'exemple, puis les values, les chaînes et les counters des deux premières. La garde PHP les compare à
/// `chains-example.json` (`UnitsExampleTest`).
#[test]
fn les_units_suivies_sont_celles_que_le_moteur_releve() {
    let what = "Les trois parties de l'exemple de combos.md : la Power, le nombre d'Units et les vols possibles de chaque tour ; et la \
                synthèse des deux premières, avec leurs values et leurs counters (cyberpunk E17/2.10) ; CAMPAIGN_WRITE=1 la réécrit.";
    let mut body = example();
    let parts = body["configuration"]["synthesis"].as_array_mut().unwrap();
    parts.extend(["values", "counters", "units"].map(|part| json!(part)));
    body["combos"]["countersLimit"] = json!(100);
    let synthesis = read(&body).unwrap().play(threads(2)).unwrap().write();
    let mut longer = body.clone();
    longer["configuration"]["seeds"] = json!(4);
    let campaign = read(&longer).unwrap();
    let games = [0, 1, 3].map(|rank| {
        let game = campaign.game(rank).unwrap();
        let played = campaign.count(&campaign.origin(&game), &game).unwrap();
        let [deck, opponent] = played.turns.as_ref().unwrap().each_ref().map(|plays| {
            let turns = plays.turns.iter().map(|turn| {
                let field = turn.reading.field.unwrap();
                json!({
                    "attackPower": turn.reading.attack_power.sum, "attackUnits": field.attack_units.sum,
                    "possibleSteals": field.possible_steals.sum,
                })
            });
            turns.collect::<Vec<_>>()
        });
        json!({"rank": rank, "deck": deck, "opponent": opponent})
    });

    kept(
        "campaign-units-vector.json",
        &format!(
            "{{\"header\":{},\"seed\":{},\"configuration\":{},\"games\":{},\"synthesis\":{synthesis}}}\n",
            json!({"what": what}),
            body["seed"],
            body["configuration"],
            json!(games),
        ),
    );
}

/// La clef se lit entière, avec les chaînes, ou se refuse.
#[test]
fn une_configuration_ne_nomme_que_des_plays_qu_elle_ecrit() {
    let with = |parts: &[&str], plays: Value| {
        let mut body = combining(&json!(parts));
        body["configuration"]["plays"] = plays;
        refused(&body)
    };
    let one = naming()["configuration"]["plays"][0].clone();

    assert!(with(&["actions"], json!([one])).contains("« plays » sans « combos »"));
    assert!(with(&["combos"], json!([])).contains("« plays » est vide"));
    assert!(with(&["combos"], json!(null)).contains("configuration"));
    assert!(with(&["combos"], json!([one, one])).contains("nommée deux fois"));
    let mut more = one.clone();
    more["value"] = json!(3);
    assert!(with(&["combos"], json!([more])).contains("value"));
}

/// [`countering`], le parcours demandé, et les plays de l'exemple nommés : une chaîne sur deux dans `plays`, le reste dans `journeyPlays`.
fn following(parts: &[&str]) -> Map<String, Value> {
    let mut body = countering(parts);
    let named: Value = serde_json::from_str(include_str!("../../tests/campaign-journeys-plays.json")).unwrap();
    let (mut plays, mut journey_plays) = (Vec::new(), Vec::new());
    for (at, play) in named["plays"].as_array().unwrap().iter().enumerate() {
        let written = at % 2 == 0 && play["cards"].as_array().unwrap().len() > 1;
        if written { &mut plays } else { &mut journey_plays }.push(play.clone());
    }
    body["configuration"]["plays"] = json!(plays);
    body["configuration"]["journeyPlays"] = json!(journey_plays);

    body
}

/// **L'exemple de la fiche E18/1.1**, refait par le moteur : les trois parties lues à la main, puis la campagne des deux premières. La
/// garde PHP compare l'un à `journeys-example.json` et l'autre à ce que disent les faits de ces deux parties (`JourneysPlayedTest`).
#[test]
fn les_parcours_de_l_exemple_sont_ceux_que_le_moteur_releve() {
    let mut body = following(&["combos", "counters", "journeys"]);
    body["seed"] = example()["seed"].clone();
    for key in ["deck", "opponents"] {
        body[key] = example()[key].clone();
    }
    let (plays, journey_plays) = (
        body["configuration"]["plays"].clone(),
        body["configuration"]["journeyPlays"].clone(),
    );
    body["configuration"] = example()["configuration"].clone();
    body["configuration"]["synthesis"] = json!(["combos", "counters", "journeys"]);
    body["configuration"]["plays"] = plays;
    body["configuration"]["journeyPlays"] = journey_plays;
    body["combos"]["limit"] = json!(100);
    let mut longer = body.clone();
    longer["configuration"]["seeds"] = json!(4);
    let campaign = read(&longer).unwrap();
    let asked = campaign.combos.as_ref().unwrap();
    let mut recorded = Recorded::default();
    for rank in [0, 1, 3] {
        let game = campaign.game(rank).unwrap();
        let played = campaign.count(&campaign.origin(&game), &game).unwrap();
        let ended = Ended {
            rank,
            list: 0,
            winner: Some(u8::from(played.count.position.wins != 1)),
            position: Position::First,
            turns: &played.turns.unwrap(),
        };
        recorded.take_in(asked, &ended);
    }
    let of = |seat| {
        let counted = SeatCombos::count(asked, &recorded, seat, Position::First, false);
        serde_json::to_value(counted).unwrap()["journeys"].take()
    };
    let what = "Les parcours des trois parties de l'exemple, puis la campagne des deux premières, trente-cinq plays nommés (cyberpunk \
                E18/2.1) ; CAMPAIGN_WRITE=1 la réécrit.";
    let written = format!(
        "{{\"header\":{},\"deck\":{},\"opponent\":{},\"seed\":{},\"configuration\":{},\"synthesis\":{}}}\n",
        json!({"what": what}),
        of(0),
        of(1),
        body["seed"],
        body["configuration"],
        read(&body).unwrap().play(threads(2)).unwrap().write()
    );

    kept("campaign-journeys-vector.json", &written);
}

/// **Le parcours n'ajoute que sa clef et son format**, et les noms qui ne servent qu'à lui n'ajoutent aucune ligne : tout le reste est la
/// même synthèse, à côté de quoi qu'il soit demandé. Rien ne dépend des fils.
#[test]
fn demander_le_parcours_n_ajoute_que_sa_clef() {
    for (parts, format) in [
        (&["combos", "counters"][..], WITH_NAMED_PLAYS),
        (&["combos", "starts", "counters", "rival_plays"], WITH_NAMED_PLAYS),
        (
            &["combos", "starts", "counters", "rival_plays", "values", "units"],
            WITH_UNITS,
        ),
    ] {
        let mut bare = following(parts);
        bare["configuration"].as_object_mut().unwrap().remove("journeyPlays");
        for play in bare["configuration"]["plays"].as_array_mut().unwrap() {
            play.as_object_mut().unwrap().remove("intention");
        }
        let bare: Value = serde_json::from_str(&read(&bare).unwrap().play(threads(3)).unwrap().write()).unwrap();
        let campaign = read(&following(&[parts, &["journeys"]].concat())).unwrap();
        let written = campaign.play(threads(1)).unwrap().write();
        assert_eq!(written, campaign.play(threads(5)).unwrap().write());

        let mut with: Value = serde_json::from_str(&written).unwrap();
        assert_eq!(
            (&bare["format"], &with["format"]),
            (&json!(format), &json!(WITH_JOURNEYS))
        );
        with["format"] = bare["format"].clone();
        let mut steps = 0;
        let opponents = with["opponents"].as_array_mut().unwrap().iter_mut();
        let positions = opponents.flat_map(|one| one.as_object_mut().unwrap().values_mut());
        for combos in positions.filter_map(|position| position.get_mut("combos")) {
            for seat in ["deck", "opponent"] {
                let journeys = combos[seat].as_object_mut().unwrap().remove("journeys");
                let journeys = journeys.expect("chaque siège a son parcours");
                steps += journeys["rows"].as_array().unwrap().len();
            }
        }
        assert!(steps > 0, "{parts:?} : ce test ne garde rien");
        assert_eq!(with, bare, "{parts:?}");
    }
}

/// Chaque `interrupted` de cette synthèse, d'un parcours ou d'un début de chaîne.
fn breaks(value: &mut Value) -> Vec<&mut Value> {
    match value {
        Value::Object(object) => object
            .iter_mut()
            .flat_map(|(key, inner)| {
                if key == "interrupted" {
                    vec![inner]
                } else {
                    breaks(inner)
                }
            })
            .collect(),
        Value::Array(rows) => rows.iter_mut().flat_map(breaks).collect(),
        _ => Vec::new(),
    }
}

/// `[parties, victoires]` de ces lignes, ensemble.
fn scores<'a>(rows: impl IntoIterator<Item = &'a Value>) -> [i64; 2] {
    rows.into_iter().fold([0; 2], |[games, wins], row| {
        [
            games + row["games"].as_i64().unwrap(),
            wins + row["wins"].as_i64().unwrap(),
        ]
    })
}

/// **La suite d'un BREAK n'ajoute que sa clef et son format**, sur les parcours seuls ou sur les débuts des chaînes aussi, et rien ne dépend
/// des fils. **Chacun des deux faits fait à lui seul toutes les parties interrompues**, et les écarts d'une ligne les siennes.
#[test]
fn demander_la_suite_d_un_break_n_ajoute_que_sa_clef() {
    // Combien de lignes, puis de parties sans rien, pour chacun des deux faits.
    let mut told = [0; 4];
    for parts in [
        &["combos", "counters", "journeys"][..],
        &[
            "combos",
            "starts",
            "counters",
            "rival_plays",
            "values",
            "units",
            "journeys",
        ],
    ] {
        let bare = read(&following(parts)).unwrap().play(threads(3)).unwrap().write();
        let campaign = read(&following(&[parts, &["after"]].concat())).unwrap();
        let written = campaign.play(threads(1)).unwrap().write();
        assert_eq!(written, campaign.play(threads(5)).unwrap().write());

        let bare: Value = serde_json::from_str(&bare).unwrap();
        let mut with: Value = serde_json::from_str(&written).unwrap();
        assert_eq!(
            (&bare["format"], &with["format"]),
            (&json!(WITH_JOURNEYS), &json!(WITH_AFTER))
        );
        with["format"] = bare["format"].clone();
        for interrupted in breaks(&mut with) {
            let after = interrupted.as_object_mut().unwrap().remove("after");
            assert_eq!(after.is_some(), interrupted["games"] != 0, "{interrupted}");
            let Some(after) = after else { continue };
            for (at, [did, not]) in [["opened", "notOpened"], ["rejoined", "notRejoined"]]
                .into_iter()
                .enumerate()
            {
                let rows = after[did].as_array().unwrap();
                let all = scores(rows.iter().chain([&after[not]]));
                assert_eq!(all, scores([&*interrupted]), "{did} : {after}");
                for row in rows {
                    assert_eq!(scores(row["gaps"].as_array().unwrap()), scores([row]), "{row}");
                }
                told[2 * at] += rows.len();
                told[2 * at + 1] += scores([&after[not]])[0] as usize;
            }
        }
        assert_eq!(with, bare, "{parts:?}");
    }
    assert!(told.iter().all(|&count| count > 0), "{told:?} : ce test ne garde rien");
}

/// Un siège écrit à la main : l'avance de chaque tour, ses plays et leurs liens. Relevé par [`plainly`], sa Power EST son avance.
fn built(seat: &Value) -> SeatPlays {
    let of = |value: &Value| value.as_u64().unwrap() as u16;
    let place = |card: &Value| catalogue().binary_search(&card.as_str().unwrap()).unwrap() as u16;
    let turns = seat["turns"].as_array().unwrap().iter().map(|turn| OwnTurn {
        reading: ValueTurn {
            attack_power: Reading {
                sum: turn["lead"].as_i64().unwrap(),
                squares: 0,
            },
            ..ValueTurn::default()
        },
        measures: [0; 4],
        cards: turn["plays"].as_array().unwrap().iter().map(place).collect(),
        ahead: 0,
    });
    let turns: Vec<OwnTurn> = turns.collect();
    let links = seat["links"].as_array().unwrap().iter().map(|link| Link {
        from: of(&link["from"]),
        to: of(&link["to"]),
        form: Form::deserialize(&link["form"]).unwrap(),
        turn: of(&link["turn"]),
        step: 0,
    });
    let plays = turns.iter().map(|turn| turn.cards.len() as u16).sum();

    SeatPlays {
        links: SeatLinks {
            links: links.collect(),
            brought: Vec::new(),
        },
        acts: SeatActs {
            bodies: (0..plays).collect(),
            ..SeatActs::default()
        },
        turns,
        cut: false,
    }
}

/// Une échelle où une avance n'est que de la Power, un point chacune.
fn plainly() -> Asked {
    let nothing = json!({"points": 0, "lines": []});

    Asked::read(&json!({
        "limit": 100,
        "countersLimit": 100,
        "readings": {"eddies": nothing, "cards": nothing, "power": {"points": 1, "lines": []}, "gigs": nothing}
    }))
    .unwrap()
}

/// **L'exemple de la fiche E18/1.2**, refait par le moteur : les trois parties lues à la main, qu'il rejoue, et la quatrième, écrite à la
/// main, dont il relève les cartes et les liens sans la jouer ; puis la campagne des deux premières. La garde PHP les compare à
/// `after-a-break-example.json` et à ce que disent les faits de ces parties (`AfterABreakPlayedTest`).
#[test]
fn la_suite_des_breaks_de_l_exemple_est_celle_que_le_moteur_releve() {
    let named: Value = serde_json::from_str(include_str!("../../tests/campaign-after-plays.json")).unwrap();
    let mut body = contested();
    let configuration = &mut body["configuration"];
    let parts = configuration["synthesis"].as_array_mut().unwrap();
    parts.extend([json!("journeys"), json!("after")]);
    configuration["plays"] = named["plays"].clone();
    body["combos"]["limit"] = json!(100);
    let mut longer = body.clone();
    longer["configuration"]["seeds"] = json!(4);
    let campaign = read(&longer).unwrap();
    let asked = campaign.combos.as_ref().unwrap();
    let mut recorded = Recorded::default();
    for rank in [0, 1, 3] {
        let game = campaign.game(rank).unwrap();
        let played = campaign.count(&campaign.origin(&game), &game).unwrap();
        let ended = Ended {
            rank,
            list: 0,
            winner: Some(u8::from(played.count.position.wins != 1)),
            position: Position::First,
            turns: &played.turns.unwrap(),
        };
        recorded.take_in(asked, &ended);
    }
    let game = &named["built"];
    let ended = Ended {
        rank: game["rank"].as_u64().unwrap() as usize,
        list: 0,
        winner: Some(u8::from(game["winner"] != "deck")),
        position: Position::First,
        turns: &["deck", "opponent"].map(|seat| built(&game[seat])),
    };
    let mut plain = plainly();
    plain.rival_plays = true;
    recorded.take_in(&plain, &ended);
    let of = |seat| {
        let counted = SeatCombos::count(asked, &recorded, seat, Position::First, true);
        let mut counted = serde_json::to_value(counted).unwrap();
        json!({"journeys": counted["journeys"].take(), "starts": counted["chains"]["starts"].take()})
    };
    let what = "La suite des BREAK des quatre parties de l'exemple, sur les parcours et sur les débuts des chaînes, puis la campagne des \
                deux premières, vingt plays nommés (cyberpunk E18/2.2) ; CAMPAIGN_WRITE=1 la réécrit.";
    let written = format!(
        "{{\"header\":{},\"deck\":{},\"opponent\":{},\"seed\":{},\"configuration\":{},\"synthesis\":{}}}\n",
        json!({"what": what}),
        of(0),
        of(1),
        body["seed"],
        body["configuration"],
        read(&body).unwrap().play(threads(2)).unwrap().write()
    );

    kept("campaign-after-vector.json", &written);
}

/// Les huit clefs que `gains` ajoute à la ligne d'une chaîne, le siège avant l'autre, et les points de chaque paire.
const GAINED: [(&str, &str, i64); 4] = [
    ("eddiesGained", "rivalEddiesGained", 5),
    ("cardsGained", "rivalCardsGained", 5),
    ("gigsGained", "rivalGigsGained", 5),
    ("powerGained", "rivalPowerGained", 1),
];

/// Retire les huit sommes de cette ligne, qui les a toutes, et les tient à sa value (`combos.md#gains-garde`). Rend si l'une est négative.
fn weighed(row: &mut Value) -> bool {
    let row = row.as_object_mut().unwrap();
    let mut points = [0; 2];
    let mut lost = false;
    for (own, rival, worth) in GAINED {
        for (key, sign) in [(own, worth), (rival, -worth)] {
            let sum = row.remove(key).unwrap_or_else(|| panic!("{key} manque"));
            lost |= sum["total"].as_i64().unwrap() < 0;
            for (points, part) in points.iter_mut().zip(["total", "inWins"]) {
                *points += sign * sum[part].as_i64().unwrap();
            }
        }
    }

    assert_eq!(row["value"], json!({"total": points[0], "inWins": points[1]}));

    lost
}

/// **Ce qu'une chaîne rapporte n'ajoute que ses huit clefs, sur les seules chaînes, et son format** (cyberpunk E18/2.5) : chaque value,
/// chaque chaîne gardée et leur ordre sont les mêmes, à côté de quoi que ce soit demandé. **Pesées, les huit redonnent la value de chaque
/// ligne**, dans les victoires aussi. Rien ne dépend des fils.
#[test]
fn demander_ce_qu_une_chaine_rapporte_n_ajoute_que_ses_clefs() {
    let everything = [
        "combos",
        "starts",
        "counters",
        "rival_plays",
        "values",
        "units",
        "journeys",
        "after",
    ];
    // Les lignes où un joueur a reculé, et celles que personne n'a jouées.
    let (mut lost, mut unplayed) = (0, 0);
    for (parts, format) in [
        (&["combos"][..], WITH_COMBOS),
        (&["combos", "counters"], WITH_COUNTERS),
        (&["combos", "counters", "journeys"], WITH_JOURNEYS),
        (&everything, WITH_AFTER),
    ] {
        let body = |parts: &[&str]| {
            read(&if parts.contains(&"journeys") {
                following(parts)
            } else if parts.contains(&"counters") {
                countering(parts)
            } else {
                combining(&json!(parts))
            })
            .unwrap()
        };
        let bare: Value = serde_json::from_str(&body(parts).play(threads(3)).unwrap().write()).unwrap();
        let campaign = body(&[parts, &["gains"]].concat());
        let written = campaign.play(threads(1)).unwrap().write();
        assert_eq!(written, campaign.play(threads(5)).unwrap().write());

        let mut with: Value = serde_json::from_str(&written).unwrap();
        assert_eq!((&bare["format"], &with["format"]), (&json!(format), &json!(FORMAT)));
        with["format"] = bare["format"].clone();
        let mut rows = 0;
        for chains in seats(&mut with) {
            for row in chains["suites"].as_array_mut().unwrap() {
                lost += usize::from(weighed(row));
                rows += 1;
                unplayed += usize::from(row["games"] == 0);
            }
        }
        assert!(rows > 0, "{parts:?} : ce test ne garde rien");
        assert_eq!(with, bare, "{parts:?}");
    }
    assert!(lost > 0 && unplayed > 0, "{lost}, {unplayed} : ce test ne garde rien");
}

/// **L'exemple de la fiche E18/1.6**, refait par le moteur : les sept chaînes de `gains-example.json` sur les deux parties de l'exemple, puis
/// la campagne de ces parties. Les deux de l'adversaire n'ont pas de value et ne se nomment pas : les mêmes parties sont donc relevées une
/// seconde fois, les sièges échangés. La garde PHP les compare à l'exemple (`GainsPlayedTest`).
#[test]
fn ce_que_rapportent_les_chaines_de_l_exemple_est_ce_que_le_moteur_releve() {
    let named: Value = serde_json::from_str(include_str!("../../tests/campaign-gains-plays.json")).unwrap();
    let body = |seat: &str| {
        let mut body = example();
        body["configuration"]["synthesis"] = json!(["combos", "starts", "gains"]);
        body["configuration"]["plays"] = named[seat].clone();

        body
    };
    let of = |seat: &str| {
        let campaign = read(&body(seat)).unwrap();
        let asked = campaign.combos.as_ref().unwrap();
        let swapped = seat == "opponent";
        let position = if swapped { Position::Second } else { Position::First };
        let mut recorded = Recorded::default();
        for rank in [0, 1] {
            let game = campaign.game(rank).unwrap();
            let played = campaign.count(&campaign.origin(&game), &game).unwrap();
            let mut turns = played.turns.unwrap();
            let lost = played.count.position.wins != 1;
            if swapped {
                turns.reverse();
            }
            let ended = Ended {
                rank,
                list: 0,
                winner: Some(u8::from(lost != swapped)),
                position,
                turns: &turns,
            };
            recorded.take_in(asked, &ended);
        }
        let counted = SeatCombos::count(asked, &recorded, 0, position, false);
        let mut counted = serde_json::to_value(counted).unwrap();
        let mut rows = match counted["chains"]["suites"].take() {
            Value::Array(rows) => rows,
            other => panic!("{other}"),
        };
        rows.retain(|row| row.get("named").is_some());
        assert_eq!(rows.len(), named[seat].as_array().unwrap().len());

        json!(rows)
    };
    let what = "Les sept chaînes de l'exemple de combos.md#gains, telles que le moteur les relève sur ses deux parties, puis la campagne de \
                ces parties, cinq plays nommés (cyberpunk E18/2.5) ; CAMPAIGN_WRITE=1 la réécrit.";
    let campaign = body("deck");
    let written = format!(
        "{{\"header\":{},\"deck\":{},\"opponent\":{},\"seed\":{},\"configuration\":{},\"synthesis\":{}}}\n",
        json!({"what": what}),
        of("deck"),
        of("opponent"),
        campaign["seed"],
        campaign["configuration"],
        read(&campaign).unwrap().play(threads(2)).unwrap().write()
    );

    kept("campaign-gains-vector.json", &written);
}
