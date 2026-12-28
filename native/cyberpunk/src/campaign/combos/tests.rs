//! Les cas du contrat que l'exemple ne rencontre pas (`document/engine/combos.md`) : des parties déclarées, dont la seule value est
//! la Power de fin de tour.

use serde_json::{Value, json};

use super::count::SeatCombos;
use super::record::{Ended, Recorded};
use super::*;
use crate::count::{OwnTurn, Reading, SeatPlays};

const A: &str = "6th-street-recruits";
const B: &str = "adam-smasher-ender-of-legends";
const C: &str = "mantis-blades";
const D: &str = "zetatech-faceplate";

/// L'avance d'un joueur est sa Power ; `A`, `B` et `C` sont liées en chaîne, `D` à elle-même.
fn body() -> Value {
    let nothing = json!({"points": 0, "lines": []});

    json!({
        "limit": 100,
        "links": [[A, B], [B, C], [D, D]],
        "readings": {"eddies": nothing, "cards": nothing, "power": {"points": 1, "lines": []}, "gigs": nothing}
    })
}

fn asked(limit: usize) -> Asked {
    let mut body = body();
    body["limit"] = json!(limit);

    Asked::read(&body).unwrap()
}

/// Les tours d'un siège : ses cartes, et sa Power à la fin. Chaque tour joue 1 de Power et dépense son numéro en €$.
fn turns(turns: &[(&[&str], i64)]) -> SeatPlays {
    turns
        .iter()
        .enumerate()
        .map(|(at, (cards, power))| OwnTurn {
            reading: ValueTurn {
                attack_power: Reading {
                    sum: *power,
                    squares: 0,
                },
                ..ValueTurn::default()
            },
            measures: [1, at as i64 + 1, 0, 0],
            cards: cards
                .iter()
                .map(|card| catalogue().binary_search(card).unwrap() as u16)
                .collect(),
        })
        .collect()
}

fn game(rank: usize, list: usize, winner: Option<u8>, turns: &[SeatPlays; 2], into: &mut Recorded) {
    let ended = Ended {
        rank,
        list,
        winner,
        position: Position::First,
        turns,
    };
    into.take_in(&asked(1), &ended);
}

/// Les suites du siège 0, qui joue premier et gagne sa seule partie.
fn alone(own: &[(&[&str], i64)], rival: &[(&[&str], i64)]) -> Value {
    let mut recorded = Recorded::default();
    game(0, 0, Some(0), &[turns(own), turns(rival)], &mut recorded);

    counted(&recorded, 100, 0)
}

fn counted(recorded: &Recorded, limit: usize, seat: usize) -> Value {
    let seat = SeatCombos::count(&asked(limit), recorded, seat, Position::First, true);

    serde_json::to_value(seat).unwrap()
}

fn suites(of: &Value) -> Vec<Vec<&str>> {
    let cards = |row: &'_ Value| -> Vec<String> { serde_json::from_value(row["cards"].clone()).unwrap() };
    let rows = of["suites"].as_array().unwrap().iter().map(cards);

    rows.map(|cards| {
        let place = |card: &String| catalogue().binary_search(&card.as_str()).unwrap();
        cards.iter().map(|card| catalogue()[place(card)]).collect()
    })
    .collect()
}

fn row<'a>(of: &'a Value, cards: &[&str]) -> &'a Value {
    let rows = of["suites"].as_array().unwrap();
    let found = rows.iter().find(|row| row["cards"] == json!(cards));

    found.unwrap_or_else(|| panic!("{cards:?} n'est pas écrite"))
}

/// `[value, tour de départ, écart]` d'une suite jouée dans une seule partie.
fn window(of: &Value, cards: &[&str]) -> [i64; 3] {
    ["value", "startTurn", "gap"].map(|key| row(of, cards)[key]["total"].as_i64().unwrap())
}

#[test]
fn un_tour_vide_compte_dans_l_ecart_et_dans_la_facon() {
    let seat = alone(&[(&[A], 1), (&[], 2), (&[], 3), (&[B], 9), (&[C], 9)], &[]);
    let graph = &seat["graph"];

    // `C` est au tour 5 : quatre tours après `A`, trois après rien.
    assert_eq!(suites(graph), [vec![A, B], vec![B, C]]);
    assert_eq!(window(graph, &[A, B]), [9, 1, 3]);
    let combo = row(graph, &[A, B]);
    assert_eq!(
        combo["ways"],
        json!({"distinct": 1, "most": [{"turns": [[A], [], [], [B]], "games": 1, "wins": 1}]})
    );
    assert_eq!(
        combo["powerPlayed"],
        json!({"total": 4, "inWins": 4}),
        "tours sautés compris"
    );
    assert_eq!(combo["eddiesSpent"]["total"], 1 + 2 + 3 + 4);
}

/// L'adversaire est relevé après sa réponse : son tour du même numéro s'il joue second, le suivant s'il joue premier.
#[test]
fn l_adversaire_est_releve_apres_sa_reponse() {
    let mine: &[(&[&str], i64)] = &[(&[], 1), (&[A, B], 50), (&[], 50)];
    let theirs: &[(&[&str], i64)] = &[(&[], 10), (&[A, B], 30), (&[], 70), (&[], 150)];
    let mut recorded = Recorded::default();
    game(0, 0, None, &[turns(mine), turns(theirs)], &mut recorded);

    let deck = counted(&recorded, 100, 0);
    assert_eq!(window(&deck["graph"], &[A, B]), [(50 - 1) - (30 - 10), 2, 0]);
    let opponent = counted(&recorded, 100, 1);
    assert_eq!(
        window(&opponent["graph"], &[A, B]),
        [30 - 10, 2, 0],
        "de son tour 2 à son tour 3"
    );
    assert_eq!(row(&opponent["graph"], &[A, B])["wins"], 0, "une égalité (1.13.1)");
}

#[test]
fn un_tour_adverse_qui_n_a_pas_lieu_repete_la_derniere_avance() {
    let seat = alone(&[(&[], 0), (&[A], 3), (&[B], 8)], &[(&[], 4), (&[], 6)]);
    assert_eq!(
        window(&seat["graph"], &[A, B]),
        [8 - (6 - 4), 2, 1],
        "son tour 3 n'existe pas"
    );

    let seat = alone(&[(&[A, B], 3)], &[]);
    assert_eq!(window(&seat["graph"], &[A, B]), [3, 1, 0], "il n'en a joué aucun");
}

/// La plus grande value, puis le départ le plus tôt, puis la fenêtre la plus courte.
#[test]
fn la_fois_retenue_est_celle_qui_creuse_le_plus() {
    let played = |leads: [i64; 4]| {
        let [one, two, three, four] = leads;
        alone(&[(&[A], one), (&[B], two), (&[A], three), (&[B], four)], &[])["graph"].take()
    };
    let of = |leads: [i64; 4]| window(&played(leads), &[A, B]);

    assert_eq!(of([0, 1, 1, 9]), [9, 1, 3], "tours 1 à 4");
    assert_eq!(of([0, 1, -5, 0]), [1, 1, 1], "tours 1 à 2");
    assert_eq!(of([0, -9, -5, 0]), [9, 3, 1], "tours 3 à 4");
    assert_eq!(of([0, 0, 0, 9]), [9, 1, 3], "à égalité : tôt");
    assert_eq!(of([0, 9, 9, 9]), [9, 1, 1], "puis court");
    let costly = played([-9, -8, -9, -20]);
    assert_eq!(suites(&costly), Vec::<Vec<&str>>::new());
    assert_eq!(
        costly["others"][0]["value"], -8,
        "elles coûtent toutes : la moins chère, et rien d'écrit"
    );
}

/// `D` est liée à elle-même, `A` non ; une suite qui mêle une carte liée et une qui ne l'est pas n'est d'aucune famille.
#[test]
fn une_carte_jouee_deux_fois_est_une_combo_ou_une_candidate_selon_son_lien() {
    let seat = alone(&[(&[A, A, D, D], 1)], &[]);
    assert_eq!(suites(&seat["graph"]), [[D, D]]);
    assert_eq!(suites(&seat["outside"]), [vec![A, A], vec![A, A, D], vec![A, D]]);
    assert!(row(&seat["outside"], &[A, A]).get("ways").is_none());

    let seat = alone(&[(&[A, D, B, C], 1)], &[]);
    assert_eq!(suites(&seat["graph"]), [vec![A, B], vec![A, B, C], vec![B, C]]);
    let outside = [vec![A, C], vec![A, D], vec![A, D, C], vec![D, B], vec![D, C]];
    assert_eq!(suites(&seat["outside"]), outside);

    // `C` d'abord n'est liée à aucune des deux quand `A` arrive, et `A → C` non plus : l'ordre décide.
    let seat = alone(&[(&[A, C, B], 1)], &[]);
    assert_eq!(suites(&seat["graph"]), [[A, B], [C, B]]);
}

/// La limite compte les combos toutes longueurs confondues ; le début d'une combo gardée s'écrit en plus d'elles.
#[test]
fn la_limite_coupe_toutes_longueurs_confondues_et_garde_les_debuts() {
    let own: &[(&[&str], i64)] = &[(&[A], 0), (&[B], 0), (&[C], 7), (&[B], 27)];
    let mut recorded = Recorded::default();
    game(4, 0, Some(1), &[turns(own), turns(&[])], &mut recorded);
    let graph = |limit| counted(&recorded, limit, 0)["graph"].take();

    // À 27 : A→B, A→B→B, A→B→C→B, B→C→B, C→B. À 7 : A→B→C, B→C.
    assert_eq!(suites(&graph(1)), [[A, B]]);
    let three = graph(3);
    let value = |cards: &[&str]| window(&three, cards)[0];
    assert_eq!(
        suites(&three),
        [vec![A, B], vec![A, B, B], vec![A, B, C], vec![A, B, C, B]]
    );
    assert_eq!([value(&[A, B]), value(&[A, B, B]), value(&[A, B, C])], [27, 27, 7]);
    let others = |length: i64, distinct: i64, value: i64| json!({"length": length, "distinct": distinct, "plays": distinct, "value": value});
    let aside = [others(2, 2, 7 + 27), others(3, 1, 27), others(4, 0, 0)];
    assert_eq!(three["others"], json!(aside));
    assert_eq!(suites(&graph(7)).len(), 7);
    // B→B n'est liée à rien : une candidate, coupée à part.
    assert_eq!(suites(&counted(&recorded, 1, 0)["outside"]), [[B, B]]);
}

/// Une value nulle ou négative ne se garde à aucune limite (ADR 0933), sauf en début d'une combo gardée ; elle reste comptée.
#[test]
fn une_combo_sans_value_ne_s_ecrit_qu_en_debut_d_une_autre() {
    let graph = |own: &[(&[&str], i64)]| alone(own, &[])["graph"].take();

    let deeper = graph(&[(&[A], 0), (&[B], -3), (&[C], 4)]);
    assert_eq!(suites(&deeper), [vec![A, B], vec![A, B, C], vec![B, C]]);
    assert_eq!(window(&deeper, &[A, B]), [-3, 1, 1]);
    assert_eq!(window(&deeper, &[A, B, C]), [4, 1, 1 + 1]);

    for power in [0, -3] {
        let nothing = graph(&[(&[A], 0), (&[B], power)]);
        assert_eq!(suites(&nothing), Vec::<Vec<&str>>::new());
        let aside = json!({"length": 2, "distinct": 1, "plays": 1, "value": power});
        assert_eq!(nothing["others"][0], aside);
    }
}

/// Hors du graphe, rien ne se compte sans demande : la clef est absente, et le graphe est le même à l'octet.
#[test]
fn les_suites_hors_du_graphe_ne_sont_ecrites_que_demandees() {
    let mut recorded = Recorded::default();
    let own: &[(&[&str], i64)] = &[(&[A, A, D, D], 1), (&[B], 2)];
    game(0, 0, Some(0), &[turns(own), turns(&[])], &mut recorded);
    let written = |outside| {
        let seat = SeatCombos::count(&asked(100), &recorded, 0, Position::First, outside);
        serde_json::to_value(seat).unwrap()
    };
    let (bare, with) = (written(false), written(true));

    assert_eq!(bare.as_object().unwrap().keys().collect::<Vec<_>>(), ["graph"]);
    assert_eq!(bare["graph"], with["graph"]);
    assert!(!suites(&with["outside"]).is_empty());
}

/// Six parties, cinq façons, deux listes, dans un ordre puis dans l'autre, à un fil ou à deux, par lots de une ou de toutes.
#[test]
fn une_ligne_porte_ses_trois_facons_les_plus_jouees_et_ses_trois_plus_petits_rangs() {
    let played: [(&[&str], usize, u8); 6] = [
        (&[A, B], 1, 0),
        (&[A, D, B], 0, 1),
        (&[A, B, D], 1, 0),
        (&[A, B, C], 0, 0),
        (&[C, A, B], 1, 1),
        (&[A, B, C, D], 0, 0),
    ];
    let recorded = |ranks: &[usize]| {
        let mut recorded = Recorded::default();
        for &rank in ranks {
            let (cards, list, winner) = played[rank];
            game(
                rank,
                list,
                Some(winner),
                &[turns(&[(cards, 2)]), turns(&[])],
                &mut recorded,
            );
        }
        recorded
    };
    let whole = recorded(&[5, 3, 0, 4, 1, 2]);
    let seat = counted(&whole, 100, 0);
    let combo = row(&seat["graph"], &[A, B]);

    assert_eq!((&combo["games"], &combo["wins"]), (&json!(6), &json!(4)));
    assert_eq!(combo["value"], json!({"total": 12, "inWins": 8}));
    assert_eq!(
        (&combo["opponentLists"], &combo["examples"]),
        (&json!(2), &json!([0, 1, 2]))
    );
    let way = |cards: &[&str], games: i64, wins: i64| json!({"turns": [cards], "games": games, "wins": wins});
    assert_eq!(
        combo["ways"],
        json!({"distinct": 4, "most": [way(&[A, B, C], 2, 1), way(&[A, B, D], 2, 1), way(&[A, B], 1, 1)]}),
        "à égalité, l'ordre de leurs tours : A B avant A B C D"
    );

    let mut merged = recorded(&[2, 0]);
    merged.add(recorded(&[1, 5, 4]));
    merged.add(recorded(&[3]));
    assert_eq!(counted(&merged, 100, 0), seat);
    for batch in [1, 7] {
        let batched = SeatCombos::batched(&asked(100), &whole, 0, Position::First, true, batch);
        assert_eq!(serde_json::to_value(batched).unwrap(), seat, "par lots de {batch}");
    }
}

/// Ce que la règle donne est retiré avant les points, tour par tour et position par position.
#[test]
fn l_avance_se_compte_contre_ce_que_la_regle_donne() {
    let mut body = body();
    body["readings"]["gigs"] = json!({"points": 5, "lines": [
        {"position": "first", "fromTurn": 1, "toTurn": 1, "constant": 2, "perTurn": 0},
        {"position": "first", "fromTurn": 2, "constant": 3, "perTurn": 1, "maximum": 6},
        {"position": "second", "fromTurn": 1, "constant": 0, "perTurn": 1}
    ]});
    let asked = Asked::read(&body).unwrap();
    let reading = ValueTurn {
        attack_power: Reading { sum: 3, squares: 9 },
        gigs: Reading { sum: 4, squares: 16 },
        ..ValueTurn::default()
    };
    let lead = |position, turn| asked.lead(&reading, position, turn);

    assert_eq!(lead(Position::First, 1), 5 * 2 + 3);
    assert_eq!(lead(Position::First, 2), -5 + 3);
    assert_eq!(lead(Position::First, 9), -10 + 3);
    assert_eq!(lead(Position::Second, 1), 5 * 3 + 3);
}

#[test]
fn une_demande_qui_ne_tient_pas_est_refusee_avec_sa_raison() {
    let line =
        |position: &str, from: i64| json!({"position": position, "fromTurn": from, "constant": 0, "perTurn": 0});
    for (pointer, value, said) in [
        ("/limit", json!(0), "« limit »"),
        ("/limit", json!(-1), "invalid value"),
        ("/links/0/1", json!("a-card"), "a-card, qui n'est pas une carte"),
        ("/readings/power/points", json!(-1), "invalid value"),
        (
            "/readings/gigs/lines",
            json!([line("first", 1)]),
            "« readings.gigs » : 0 ligne(s) au tour 1, position Second",
        ),
        (
            "/readings/gigs/lines",
            json!([line("first", 2), line("second", 1)]),
            "0 ligne(s) au tour 1, position First",
        ),
        (
            "/readings/gigs/lines",
            json!([line("first", 1), line("first", 3), line("second", 1)]),
            "2 ligne(s) au tour 3",
        ),
        ("/readings", json!({}), "eddies"),
    ] {
        let mut wrong = body();
        *wrong.pointer_mut(pointer).unwrap() = value;
        let message = Asked::read(&wrong).unwrap_err();
        assert!(message.contains(said), "{pointer} : {message}");
    }
}
