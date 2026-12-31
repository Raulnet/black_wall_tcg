//! Les cas du contrat que l'exemple ne rencontre pas (`document/engine/combos.md`) : des parties déclarées, dont la seule value est
//! la Power de fin de tour.

use serde_json::{Value, json};

use super::count::SeatCombos;
use super::record::{Ended, Recorded};
use super::*;
use crate::count::Form::{self, Equipped, Played, Targeted, Triggered};
use crate::count::{Acted, Amounts, Fielded, Lost, Reply, Told};
use crate::count::{Brought, Link, OwnTurn, Reading, SeatActs, SeatLinks, SeatPlays, Stance, Target, catalogue};

const A: &str = "6th-street-recruits";
const B: &str = "adam-smasher-ender-of-legends";
const C: &str = "mantis-blades";
const D: &str = "zetatech-faceplate";

/// L'avance d'un joueur est sa Power.
fn body() -> Value {
    let nothing = json!({"points": 0, "lines": []});

    json!({
        "limit": 100,
        "readings": {"eddies": nothing, "cards": nothing, "power": {"points": 1, "lines": []}, "gigs": nothing}
    })
}

fn asked(limit: usize) -> Asked {
    let mut body = body();
    body["limit"] = json!(limit);

    Asked::read(&body).unwrap()
}

type Turns<'a> = &'a [(&'a [&'a str], i64)];

/// Un lien : le play qui agit, celui qui reçoit, et comment ; fait au tour du second des deux.
type Links<'a> = &'a [(u16, u16, Form)];

/// Ce qu'un siège a joué : ses cartes et sa Power à la fin de chaque tour, ses liens. Chaque tour joue 1 de Power et dépense son
/// numéro en €$.
fn plays(turns: Turns, links: Links) -> SeatPlays {
    let played = turns.iter().enumerate().map(|(at, (cards, power))| OwnTurn {
        reading: ValueTurn {
            attack_power: Reading {
                sum: *power,
                squares: 0,
            },
            ..ValueTurn::default()
        },
        measures: [1, at as i64 + 1, 0, 0],
        cards: cards.iter().map(|card| number(card)).collect(),
        ahead: 0,
    });
    let ranks: Vec<u16> = turns
        .iter()
        .zip(1..)
        .flat_map(|((cards, _), turn)| cards.iter().map(move |_| turn))
        .collect();
    let links = links.iter().map(|&(from, to, form)| Link {
        from,
        to,
        form,
        turn: ranks[usize::from(from.max(to))],
        step: 0,
    });

    SeatPlays {
        turns: played.collect(),
        cut: false,
        links: SeatLinks {
            links: links.collect(),
            brought: Vec::new(),
        },
        acts: SeatActs::default(),
    }
}

fn number(card: &str) -> u16 {
    catalogue().binary_search(&card).unwrap() as u16
}

/// Un siège qui n'a rien joué.
fn nobody() -> SeatPlays {
    plays(&[], &[])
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

/// Les chaînes du siège 0, qui joue premier et gagne sa seule partie.
fn alone(own: Turns, links: Links, rival: Turns) -> Value {
    let mut recorded = Recorded::default();
    game(0, 0, Some(0), &[plays(own, links), plays(rival, &[])], &mut recorded);

    counted(&recorded, 100, 0)
}

fn counted(recorded: &Recorded, limit: usize, seat: usize) -> Value {
    let seat = SeatCombos::count(&asked(limit), recorded, seat, Position::First, false);

    serde_json::to_value(seat).unwrap()["chains"].take()
}

/// Les issues des débuts de ses chaînes.
fn issues(recorded: &Recorded) -> Vec<Value> {
    let seat = SeatCombos::count(&asked(100), recorded, 0, Position::First, true);
    let mut written = serde_json::to_value(seat).unwrap();
    let starts = written["chains"]["starts"].as_array_mut().unwrap();

    std::mem::take(starts)
}

fn start<'a>(of: &'a [Value], cards: &[&str]) -> &'a Value {
    let found = of.iter().find(|row| row["cards"] == json!(cards));

    found.unwrap_or_else(|| panic!("{cards:?} n'est pas un début écrit"))
}

/// Les parties d'un début : suivies, interrompues, finies avec la partie.
fn split(start: &Value) -> [i64; 3] {
    let games = |of: &Value| of["games"].as_i64().unwrap();
    let followed = start["followed"].as_array().unwrap().iter().map(games).sum();

    [followed, games(&start["interrupted"]), games(&start["gameOver"])]
}

/// Les liens d'une ligne, dits comme on les déclare.
fn links_of(row: &Value) -> Vec<(u64, u64, String)> {
    let rows = row["links"].as_array().unwrap().iter();
    let end = |link: &Value, key: &str| link[key].as_u64().unwrap();

    rows.map(|link| {
        (
            end(link, "from"),
            end(link, "to"),
            link["form"].as_str().unwrap().to_owned(),
        )
    })
    .collect()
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
    // `C` est au tour 5 : quatre tours après `A`, trois après rien.
    let chains = alone(
        &[(&[A], 1), (&[], 2), (&[], 3), (&[B], 9), (&[C], 9)],
        &[(1, 0, Equipped), (2, 1, Equipped), (2, 0, Triggered)],
        &[],
    );

    assert_eq!(suites(&chains), [vec![A, B], vec![B, C]]);
    assert_eq!(window(&chains, &[A, B]), [9, 1, 3]);
    let chain = row(&chains, &[A, B]);
    assert_eq!(
        chain["ways"],
        json!({"distinct": 1, "most": [{"turns": [[A], [], [], [B]], "games": 1, "wins": 1}]})
    );
    assert_eq!(
        chain["powerPlayed"],
        json!({"total": 4, "inWins": 4}),
        "tours sautés compris"
    );
    assert_eq!(chain["eddiesSpent"]["total"], 1 + 2 + 3 + 4);
}

/// Commencée pendant le tour adverse, une chaîne est comptée au tour où ses plays se rangent, et part de la fin du propre tour
/// d'avant : ce que le Gear a posé pendant le tour adverse y est (`combos.md#depart-adverse`).
#[test]
fn une_chaine_commencee_pendant_le_tour_adverse_garde_ce_qu_elle_y_a_pose() {
    // Le tour 2 : `D` activée et `C` posée pendant le tour adverse, puis `B` jouée.
    let chains = alone(
        &[(&[D, B], 1), (&[D, C, B], 12)],
        &[(2, 3, Played), (3, 1, Equipped), (3, 4, Equipped)],
        &[(&[], 0), (&[], 0)],
    );

    assert_eq!(window(&chains, &[D, C, B]), [12 - 1, 2, 0]);
    let links = [(0, 1, "played".to_owned()), (1, 2, "equipped".to_owned())];
    assert_eq!(links_of(row(&chains, &[D, C, B])), links);
}

/// Un nœud de DRIFT pendant le tour adverse (ADR 0939) : la même racine `D` y pose un Gear sur une Unit déjà en jeu, ou sur la Legend
/// `B`, jouée ensuite. Avec deux Gears, `A` et `C`, ce sont deux branches ; avec le même, la première est le début de la seconde, et
/// le porteur en place avant la racine n'est dans aucune des deux.
#[test]
fn la_meme_racine_ouvre_deux_branches_pendant_le_tour_adverse() {
    let protects: Links = &[(1, 2, Played), (2, 0, Equipped)];
    let powers: Links = &[(1, 2, Played), (2, 3, Equipped)];
    let of = |shield: &str| {
        let control = plays(&[(&[B], 0), (&[D, shield], 4)], protects);
        let power = plays(&[(&[A], 0), (&[D, C, B], 12)], powers);
        let mut recorded = Recorded::default();
        game(0, 0, Some(0), &[control, nobody()], &mut recorded);
        game(1, 0, Some(0), &[power, nobody()], &mut recorded);
        let chains = counted(&recorded, 100, 0);
        let tree = suites(&chains).into_iter().filter(|cards| cards[0] == D);

        tree.map(|cards| cards.iter().map(|&card| card.to_owned()).collect::<Vec<_>>())
            .collect::<Vec<_>>()
    };

    assert_eq!(
        of(A),
        [vec![D, A], vec![D, C], vec![D, C, B]],
        "deux Gears, deux branches"
    );
    assert_eq!(
        of(C),
        [vec![D, C], vec![D, C, B]],
        "le même Gear : la seconde prolonge la première"
    );
}

/// L'adversaire est relevé après sa réponse : son tour du même numéro s'il joue second, le suivant s'il joue premier.
#[test]
fn l_adversaire_est_releve_apres_sa_reponse() {
    let mine: Turns = &[(&[], 1), (&[A, B], 50), (&[], 50)];
    let theirs: Turns = &[(&[], 10), (&[A, B], 30), (&[], 70), (&[], 150)];
    let linked: Links = &[(1, 0, Equipped)];
    let mut recorded = Recorded::default();
    game(0, 0, None, &[plays(mine, linked), plays(theirs, linked)], &mut recorded);

    let deck = counted(&recorded, 100, 0);
    assert_eq!(window(&deck, &[A, B]), [(50 - 1) - (30 - 10), 2, 0]);
    let opponent = counted(&recorded, 100, 1);
    assert_eq!(
        window(&opponent, &[A, B]),
        [30 - 10, 2, 0],
        "de son tour 2 à son tour 3"
    );
    assert_eq!(row(&opponent, &[A, B])["wins"], 0, "une égalité (1.13.1)");
}

#[test]
fn un_tour_adverse_qui_n_a_pas_lieu_repete_la_derniere_avance() {
    let linked: Links = &[(1, 0, Equipped)];
    let seat = alone(&[(&[], 0), (&[A], 3), (&[B], 8)], linked, &[(&[], 4), (&[], 6)]);
    assert_eq!(window(&seat, &[A, B]), [8 - (6 - 4), 2, 1], "son tour 3 n'existe pas");

    let seat = alone(&[(&[A, B], 3)], linked, &[]);
    assert_eq!(window(&seat, &[A, B]), [3, 1, 0], "il n'en a joué aucun");
}

/// La plus grande value, puis le départ le plus tôt, puis la fenêtre la plus courte.
#[test]
fn la_fois_retenue_est_celle_qui_creuse_le_plus() {
    let played = |leads: [i64; 4]| {
        let [one, two, three, four] = leads;
        let served: Links = &[(1, 0, Equipped), (3, 0, Equipped), (3, 2, Equipped)];
        let own: Turns = &[(&[A], one), (&[B], two), (&[A], three), (&[B], four)];
        let mut recorded = Recorded::default();
        game(0, 0, Some(0), &[plays(own, served), nobody()], &mut recorded);
        counted(&recorded, 100, 0)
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

/// Chaque carte après la première est liée à une d'avant, n'importe laquelle, dans un sens ou dans l'autre ; une carte liée à une plus
/// tardive seulement ne prolonge rien.
#[test]
fn une_carte_apres_la_premiere_est_liee_a_une_d_avant() {
    // `C` sert `A` ; `B` ne reçoit rien et n'agit sur rien ; `D` vient de `C`.
    let chains = alone(&[(&[A, B, C, D], 1)], &[(2, 0, Targeted), (2, 3, Played)], &[]);
    assert_eq!(suites(&chains), [vec![A, C], vec![A, C, D], vec![C, D]]);

    // `A` et `B` sans rapport se rejoignent sur `C` : deux chaînes, jamais une.
    let chains = alone(&[(&[A, B, C], 1)], &[(2, 0, Equipped), (1, 2, Triggered)], &[]);
    assert_eq!(suites(&chains), [[A, C], [B, C]]);
}

/// L'identité est les cartes et TOUT ce qui les lie ; les lignes des mêmes cartes suivent l'ordre de leurs liens, le plus court d'abord.
#[test]
fn les_memes_cartes_liees_autrement_sont_une_autre_chaine() {
    let ways: [Links; 5] = [
        &[(1, 0, Triggered)],
        &[(0, 1, Played), (1, 0, Equipped)],
        &[(1, 0, Equipped)],
        &[(0, 1, Played)],
        &[(1, 0, Equipped), (1, 0, Triggered)],
    ];
    let mut recorded = Recorded::default();
    for (rank, links) in ways.into_iter().enumerate() {
        game(
            rank,
            0,
            Some(0),
            &[plays(&[(&[A, B], 2)], links), nobody()],
            &mut recorded,
        );
    }
    let chains = counted(&recorded, 100, 0);
    let rows = chains["suites"].as_array().unwrap();
    let link = |from, to, form: &str| (from, to, form.to_owned());
    let (equipped, played, triggered) = (link(1, 0, "equipped"), link(0, 1, "played"), link(1, 0, "triggered"));

    assert_eq!(
        rows.iter().map(links_of).collect::<Vec<_>>(),
        [
            vec![equipped.clone()],
            vec![equipped.clone(), played.clone()],
            vec![equipped, triggered.clone()],
            vec![played],
            vec![triggered],
        ]
    );
    assert!(
        rows.iter()
            .all(|row| row["cards"] == json!([A, B]) && row["games"] == 1)
    );

    // Dans une ligne : par la plus tardive des deux cartes, puis par l'autre, puis par forme.
    let chains = alone(
        &[(&[A, B, C], 1)],
        &[(2, 1, Triggered), (1, 2, Played), (2, 0, Targeted), (0, 1, Triggered)],
        &[],
    );
    assert_eq!(
        links_of(row(&chains, &[A, B, C])),
        [
            link(0, 1, "triggered"),
            link(2, 0, "targeted"),
            link(1, 2, "played"),
            link(2, 1, "triggered")
        ]
    );
}

/// Un lien fait après le tour de la seconde carte n'existe pas pour une chaîne, ni pour ce qu'elle ouvre.
#[test]
fn un_lien_trop_tardif_ne_compte_pas() {
    let mut own = plays(&[(&[A, B], 1), (&[C], 2)], &[(1, 0, Targeted), (2, 1, Equipped)]);
    own.links.links[0].turn = 2;
    let mut recorded = Recorded::default();
    game(0, 0, Some(0), &[own, nobody()], &mut recorded);

    assert_eq!(suites(&counted(&recorded, 100, 0)), [[B, C]]);
}

/// La limite compte les chaînes toutes longueurs confondues ; le début d'une chaîne gardée, ses liens compris, s'écrit en plus d'elles.
#[test]
fn la_limite_coupe_toutes_longueurs_confondues_et_garde_les_debuts() {
    let own: Turns = &[(&[A], 0), (&[B], 0), (&[C], 7), (&[B], 27)];
    let links: Links = &[(1, 0, Equipped), (2, 1, Equipped), (3, 0, Equipped), (3, 2, Triggered)];
    let mut recorded = Recorded::default();
    game(4, 0, Some(1), &[plays(own, links), nobody()], &mut recorded);
    let chains = |limit| counted(&recorded, limit, 0);

    // À 27 : A→B, A→B→B, A→B→C→B, B→C→B, C→B. À 7 : A→B→C, B→C.
    assert_eq!(suites(&chains(1)), [[A, B]]);
    let three = chains(3);
    let value = |cards: &[&str]| window(&three, cards)[0];
    assert_eq!(
        suites(&three),
        [vec![A, B], vec![A, B, B], vec![A, B, C], vec![A, B, C, B]]
    );
    assert_eq!([value(&[A, B]), value(&[A, B, B]), value(&[A, B, C])], [27, 27, 7]);
    let others = |length: i64, distinct: i64, value: i64| json!({"length": length, "distinct": distinct, "plays": distinct, "value": value});
    let aside = [others(2, 2, 7 + 27), others(3, 1, 27), others(4, 0, 0)];
    assert_eq!(three["others"], json!(aside));
    assert_eq!(suites(&chains(7)).len(), 7);
}

/// Une value nulle ou négative ne se garde à aucune limite (ADR 0933), sauf en début d'une chaîne gardée ; elle reste comptée.
#[test]
fn une_chaine_sans_value_ne_s_ecrit_qu_en_debut_d_une_autre() {
    let chains = |own: Turns| alone(own, &[(1, 0, Equipped), (2, 1, Equipped)][..own.len() - 1], &[]);

    let deeper = chains(&[(&[A], 0), (&[B], -3), (&[C], 4)]);
    assert_eq!(suites(&deeper), [vec![A, B], vec![A, B, C], vec![B, C]]);
    assert_eq!(window(&deeper, &[A, B]), [-3, 1, 1]);
    assert_eq!(window(&deeper, &[A, B, C]), [4, 1, 1 + 1]);

    for power in [0, -3] {
        let nothing = chains(&[(&[A], 0), (&[B], power)]);
        assert_eq!(suites(&nothing), Vec::<Vec<&str>>::new());
        let aside = json!({"length": 2, "distinct": 1, "plays": 1, "value": power});
        assert_eq!(nothing["others"][0], aside);
    }
}

/// `B` met `C` en main au tour 2, servie par `A` ou par son propre effet ; `C`, jouée ensuite, est la racine de `C → D`.
fn opening(change: impl Fn(&mut Brought), links: Links) -> Vec<Value> {
    let own: Turns = &[(&[A], 1), (&[B], 2), (&[C], 3), (&[D], 4)];
    let mut own = plays(own, links);
    let mut brought = Brought {
        play: 2,
        by: 1,
        with: None,
        turn: 2,
        step: 0,
    };
    change(&mut brought);
    own.links.brought.push(brought);
    let mut recorded = Recorded::default();
    game(0, 0, Some(0), &[own, nobody()], &mut recorded);

    counted(&recorded, 100, 0)["suites"].as_array().unwrap().clone()
}

/// Les quatre conditions de `combos.md#ouvre`, une par une.
#[test]
fn une_chaine_ouvre_la_racine_que_sa_derniere_carte_a_mise_en_main() {
    let linked: Links = &[(1, 0, Equipped), (3, 2, Equipped)];
    let opened = |rows: &[Value]| -> Vec<(Value, Value)> {
        let rows = rows.iter().filter(|row| row["opens"] != json!([]));
        rows.map(|row| (row["cards"].clone(), row["opens"].clone())).collect()
    };
    let expected = vec![(json!([A, B]), json!([{"card": C, "games": 1, "wins": 1}]))];

    assert_eq!(opened(&opening(|_| {}, linked)), expected);
    let by_the_first = |one: &mut Brought| (one.by, one.with) = (0, Some(1));
    assert_eq!(
        opened(&opening(by_the_first, linked)),
        expected,
        "la dernière l'a déclenché"
    );
    assert_eq!(
        opened(&opening(|one| one.by = 0, linked)),
        [],
        "la dernière n'y est pour rien"
    );
    assert_eq!(
        opened(&opening(|one| one.turn = 3, linked)),
        [],
        "après le tour de la dernière"
    );
    assert_eq!(opened(&opening(|_| {}, &linked[..1])), [], "C n'est la racine de rien");
    let prolonged: Links = &[(1, 0, Equipped), (3, 2, Equipped), (2, 0, Equipped)];
    assert_eq!(
        opened(&opening(|_| {}, prolonged)),
        [],
        "liée à une carte d'avant : elle prolonge"
    );

    let mut late = plays(
        &[(&[A, B], 1), (&[], 1), (&[], 1), (&[], 1), (&[C, D], 2)],
        &[(1, 0, Equipped), (3, 2, Equipped)],
    );
    late.links.brought.push(Brought {
        play: 2,
        by: 1,
        with: None,
        turn: 1,
        step: 0,
    });
    let mut recorded = Recorded::default();
    game(0, 0, Some(0), &[late, nobody()], &mut recorded);
    let rows = counted(&recorded, 100, 0)["suites"].as_array().unwrap().clone();
    assert_eq!(opened(&rows), [], "jouée quatre tours après");
}

/// Une ouverture se compte une fois par partie, quelle que soit la fois retenue.
#[test]
fn une_ouverture_compte_une_fois_par_partie_a_toute_fois_de_la_chaine() {
    // `A → B` au tour 1, qui met `C` en main, et au tour 3, qui creuse le plus et n'ouvre rien.
    let mut own = plays(
        &[(&[A, B], 1), (&[C, D], 1), (&[A, B], 30)],
        &[(1, 0, Equipped), (3, 2, Equipped), (5, 4, Equipped)],
    );
    for step in [0, 1] {
        own.links.brought.push(Brought {
            play: 2,
            by: 1,
            with: None,
            turn: 1,
            step,
        });
    }
    let mut recorded = Recorded::default();
    game(0, 0, None, &[own, nobody()], &mut recorded);
    let chains = counted(&recorded, 100, 0);

    assert_eq!(window(&chains, &[A, B])[1], 3, "la fois retenue est la seconde");
    assert_eq!(
        row(&chains, &[A, B])["opens"],
        json!([{"card": C, "games": 1, "wins": 0}])
    );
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
            let place = |one: &str| cards.iter().position(|card| *card == one).unwrap() as u16;
            let mut links = vec![(place(B), place(A), Equipped)];
            if cards.contains(&C) {
                links.push((place(C), place(B), Triggered));
            }
            let own = plays(&[(cards, 2)], &links);
            game(rank, list, Some(winner), &[own, nobody()], &mut recorded);
        }
        recorded
    };
    let whole = recorded(&[5, 3, 0, 4, 1, 2]);
    let seat = counted(&whole, 100, 0);
    let chain = row(&seat, &[A, B]);

    assert_eq!((&chain["games"], &chain["wins"]), (&json!(6), &json!(4)));
    assert_eq!(chain["value"], json!({"total": 12, "inWins": 8}));
    assert_eq!(
        (&chain["opponentLists"], &chain["examples"]),
        (&json!(2), &json!([0, 1, 2]))
    );
    let way = |cards: &[&str], games: i64, wins: i64| json!({"turns": [cards], "games": games, "wins": wins});
    assert_eq!(
        chain["ways"],
        json!({"distinct": 4, "most": [way(&[A, B, C], 2, 1), way(&[A, B, D], 2, 1), way(&[A, B], 1, 1)]}),
        "à égalité, l'ordre de leurs tours : A B avant A B C D"
    );

    let mut merged = recorded(&[2, 0]);
    merged.add(recorded(&[1, 5, 4]));
    merged.add(recorded(&[3]));
    assert_eq!(counted(&merged, 100, 0), seat);
    for batch in [1, 7] {
        let batched = SeatCombos::batched(&asked(100), &whole, 0, Position::First, false, batch);
        assert_eq!(
            serde_json::to_value(batched).unwrap()["chains"],
            seat,
            "par lots de {batch}"
        );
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
    let lead = |position, turn| asked.lead(&reading, position, turn).0;

    assert_eq!(lead(Position::First, 1), 5 * 2 + 3);
    assert_eq!(lead(Position::First, 2), -5 + 3);
    assert_eq!(lead(Position::First, 9), -10 + 3);
    assert_eq!(lead(Position::Second, 1), 5 * 3 + 3);
    // Ce dont elle est faite, en unités : €$, cartes, Gigs, Power.
    assert_eq!(asked.lead(&reading, Position::First, 9).1, [0, 0, -2, 3]);
}

#[test]
fn une_demande_qui_ne_tient_pas_est_refusee_avec_sa_raison() {
    let line =
        |position: &str, from: i64| json!({"position": position, "fromTurn": from, "constant": 0, "perTurn": 0});
    for (pointer, value, said) in [
        ("/limit", json!(0), "« limit »"),
        ("/limit", json!(-1), "invalid value"),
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

/// Une partie qui joue `A → B`, écrite, à côté d'une autre dont seul le début est lu.
fn beside(own: SeatPlays) -> Vec<Value> {
    let mut recorded = Recorded::default();
    let chain = plays(&[(&[A, B], 9)], &[(1, 0, Equipped)]);
    game(0, 0, Some(0), &[chain, nobody()], &mut recorded);
    game(1, 0, Some(1), &[own, nobody()], &mut recorded);

    issues(&recorded)
}

/// `combos.md#fermeture` : le troisième propre tour après la première carte doit avoir lieu et finir ; coupé par la fin de la partie, ou
/// jamais ouvert, le début finit avec elle.
#[test]
fn un_debut_sans_suite_est_interrompu_ou_fini_avec_la_partie() {
    let of = |turns: usize, cut: bool| {
        let empty: &[&str] = &[];
        let own: Vec<(&[&str], i64)> = (0..turns)
            .map(|turn| (if turn == 0 { &[A] } else { empty }, 0))
            .collect();
        let mut own = plays(&own, &[]);
        own.cut = cut;
        let starts = beside(own);
        let one = start(&starts, &[A]);
        assert_eq!(one["games"], 2);
        assert_eq!(one["wins"], 1);

        split(one)
    };

    assert_eq!(of(3, false), [1, 0, 1], "le tour 4 n'a pas lieu");
    assert_eq!(of(4, true), [1, 0, 1], "la partie finit pendant lui");
    assert_eq!(of(4, false), [1, 1, 0], "il finit");
    assert_eq!(of(5, true), [1, 1, 0], "le cinquième, coupé, vient après la fermeture");
}

/// Une carte jouée le quatrième tour après la première est hors de la fenêtre ; une carte que rien ne lie au début n'est pas une suite.
#[test]
fn une_carte_trop_tardive_ou_sans_lien_ne_suit_pas() {
    let late: Turns = &[(&[A, C], 0), (&[], 0), (&[], 0), (&[], 0), (&[B], 0)];
    let starts = beside(plays(late, &[(2, 0, Equipped)]));

    assert_eq!(split(start(&starts, &[A])), [1, 1, 0]);
}

/// `combos.md#fois-suivie` : la première fois qui a une suite, même après une qui n'en a pas ; et la première carte liée, même quand une
/// autre vaut plus.
#[test]
fn la_fois_lue_est_la_premiere_qui_a_une_suite() {
    let own: Turns = &[(&[A], 1), (&[A], 2), (&[B], 5), (&[C], 30)];
    let mut recorded = Recorded::default();
    let linked = plays(own, &[(2, 1, Equipped), (3, 1, Triggered)]);
    game(0, 0, Some(0), &[linked, nobody()], &mut recorded);
    let starts = issues(&recorded);

    assert_eq!(
        *start(&starts, &[A]),
        json!({
            "cards": [A], "links": [], "games": 1, "wins": 1,
            "followed": [{
                "card": B, "links": [{"from": 1, "to": 0, "form": "equipped"}], "games": 1, "wins": 1,
                "value": {"total": 5 - 1, "inWins": 5 - 1},
                "then": [{
                    "card": C, "links": [{"from": 1, "to": 0, "form": "triggered"}], "games": 1, "wins": 1,
                    "value": {"total": 5 - 1, "inWins": 5 - 1}
                }]
            }],
            "interrupted": {"games": 0, "wins": 0}, "gameOver": {"games": 0, "wins": 0}
        }),
        "`C` est venue ensuite : la value est celle de `B`"
    );
}

/// Un nœud de DRIFT pendant le tour adverse (ADR 0939) : l'issue dit que la carte qui suit y a été jouée, et combien elle y a creusé.
#[test]
fn une_issue_dit_si_la_carte_qui_suit_a_ete_jouee_pendant_le_tour_adverse() {
    let mut recorded = Recorded::default();
    for (rank, ahead) in [(0, 0), (1, 1), (2, 2)] {
        // `D` puis `B` au tour 2 : jouées toutes deux au propre tour, puis `D` seule, puis les deux pendant le tour adverse.
        let mut own = plays(&[(&[A], 1), (&[D, B], 10 + rank)], &[(2, 0, Equipped)]);
        own.turns[1].ahead = ahead;
        game(rank as usize, 0, Some(0), &[own, nobody()], &mut recorded);
    }
    let starts = issues(&recorded);
    let followed = &start(&starts, &[A])["followed"][0];

    assert_eq!((&followed["card"], &followed["games"]), (&json!(B), &json!(3)));
    assert_eq!(followed["value"]["total"], 10 + 11 + 12);
    assert_eq!(
        followed["rivalTurn"],
        json!({"games": 1, "wins": 1, "value": {"total": 12, "inWins": 12}})
    );
}

/// Lecture 19 de l'ADR 0943 : avec le même Gear, la même racine tient la branche courte dans une partie et la longue dans l'autre. La courte
/// n'est pas un DRIFT : son début s'arrête là, interrompu.
#[test]
fn le_meme_gear_laisse_un_debut_interrompu() {
    let tail: [(&[&str], i64); 3] = [(&[], 4), (&[], 4), (&[], 4)];
    let shield = [&[(&[B][..], 0), (&[D, C][..], 4)][..], &tail].concat();
    let mut recorded = Recorded::default();
    let control = plays(&shield, &[(1, 2, Played), (2, 0, Equipped)]);
    let power = plays(&[(&[A], 0), (&[D, C, B], 12)], &[(1, 2, Played), (2, 3, Equipped)]);
    game(0, 0, Some(0), &[control, nobody()], &mut recorded);
    game(1, 0, Some(0), &[power, nobody()], &mut recorded);
    let starts = issues(&recorded);

    assert_eq!(split(start(&starts, &[D])), [2, 0, 0]);
    assert_eq!(split(start(&starts, &[D, C])), [1, 1, 0]);
}

/// Un début de plusieurs cartes est nommé par ses cartes et ses liens : lié autrement, c'est un autre début.
#[test]
fn un_debut_est_nomme_par_ses_cartes_et_ses_liens() {
    let own: Turns = &[(&[A, B, C], 5)];
    let mut recorded = Recorded::default();
    for (rank, form) in [(0, Equipped), (1, Triggered)] {
        let links = [(1, 0, form), (2, 1, Equipped)];
        game(rank, 0, Some(0), &[plays(own, &links), nobody()], &mut recorded);
    }
    let starts = issues(&recorded);
    let twice: Vec<_> = starts.iter().filter(|row| row["cards"] == json!([A, B])).collect();

    assert_eq!(
        twice.iter().map(|row| links_of(row)).collect::<Vec<_>>(),
        [[(1, 0, "equipped".to_owned())], [(1, 0, "triggered".to_owned())]]
    );
    assert!(twice.iter().all(|row| row["games"] == 1 && split(row) == [1, 0, 0]));
    assert_eq!(
        start(&starts, &[A])["followed"].as_array().unwrap().len(),
        2,
        "deux branches"
    );
}

/// Un acte : son play, son tour de départ, le sien, sa forme, ce qu'il réduit.
type Acts<'a> = &'a [(u16, u16, u16, Stance, &'a [(Target, u16)])];

/// Le même siège, et ce que ses cartes ont pris. `bodies` : le play où chacune est entrée en jeu.
fn acting(mut plays: SeatPlays, acts: Acts, bodies: &[u16]) -> SeatPlays {
    let cards: Vec<u16> = plays.turns.iter().flat_map(|turn| turn.cards.clone()).collect();
    let acts = acts.iter().map(|&(play, start, turn, stance, taken)| {
        let mut reduced = Amounts::default();
        for &(target, amount) in taken {
            reduced[target as usize] = amount;
        }
        Acted {
            play,
            card: cards[usize::from(play)],
            start,
            turn,
            stance,
            reduced,
            lost: Lost::default(),
            told: Told { turn: 0, plays: 0 },
        }
    });
    plays.acts = SeatActs {
        acts: acts.collect(),
        bodies: bodies.to_vec(),
        replies: Vec::new(),
    };

    plays
}

/// L'échelle de `values.json` : un point par Power, cinq par Gig, par €$ et par carte.
fn countering(limit: usize) -> Asked {
    let mut body = body();
    for (reading, points) in [("eddies", 5), ("cards", 5), ("gigs", 5)] {
        body["readings"][reading]["points"] = json!(points);
    }
    body["countersLimit"] = json!(limit);

    Asked::read(&body).unwrap()
}

/// Le siège 0 de ces parties, gagnées ou non, chacune contre une autre liste : ses chaînes et ses counters.
fn counters(limit: usize, games: Vec<(bool, SeatPlays)>) -> Value {
    let asked = countering(limit);
    // Deux relevés réunis, comme ceux de deux fils : les actes de chaque partie restent les siens.
    let mut threads = [Recorded::default(), Recorded::default()];
    for (rank, (won, plays)) in games.into_iter().enumerate() {
        let ended = Ended {
            rank,
            list: rank,
            winner: Some(u8::from(!won)),
            position: Position::First,
            turns: &[plays, nobody()],
        };
        threads[rank % 2].take_in(&asked, &ended);
    }
    let [mut recorded, other] = threads;
    recorded.add(other);

    serde_json::to_value(SeatCombos::count(&asked, &recorded, 0, Position::First, false)).unwrap()
}

/// Une partie en retient une fois : celle qui a le plus pris, et à égalité la première. Un play et tous ses actes de même forme n'en font
/// qu'une, dont les cibles s'ajoutent (`counters.md#fenetre`).
#[test]
fn une_partie_retient_le_counter_qui_a_le_plus_pris() {
    use Stance::{Attack, Defend};
    use Target::{Gigs, Power};
    let turns: Turns = &[(&[A, B], 1), (&[A, A], 2), (&[], 4)];
    let one = acting(
        plays(turns, &[]),
        &[
            (0, 1, 1, Defend, &[(Gigs, 1)]),
            (0, 1, 2, Defend, &[(Gigs, 1)]),
            (2, 2, 2, Defend, &[(Gigs, 1)]),
            (3, 2, 3, Defend, &[(Gigs, 1), (Power, 9)]),
            (1, 1, 1, Attack, &[(Power, 3)]),
        ],
        &[0, 1, 2, 3],
    );
    let two = acting(
        plays(turns, &[]),
        &[(2, 2, 2, Defend, &[(Gigs, 1)]), (3, 2, 3, Defend, &[(Gigs, 1)])],
        &[0, 1, 2, 3],
    );
    let counted = counters(100, vec![(true, one), (false, two)])["counters"].take();

    let said: Vec<Value> = counted["lines"]
        .as_array()
        .unwrap()
        .iter()
        .map(|line| {
            let keys = ["card", "form", "games", "wins"].map(|key| line[key].clone());
            let sums = ["taken", "startTurn", "gap"].map(|key| line[key].clone());
            let targets = line["reduced"]
                .as_array()
                .unwrap()
                .iter()
                .map(|one| one["target"].clone());
            json!([keys, targets.collect::<Vec<_>>(), sums])
        })
        .collect();
    let sum = |total: i64, wins: i64| json!({"total": total, "inWins": wins});
    assert_eq!(
        said,
        [
            // Deux Gigs dans la partie gagnée ; dans l'autre, un seul, au premier des deux plays.
            json!([[A, "defend", 2, 1], ["gigs"], [sum(15, 10), sum(3, 1), sum(1, 1)]]),
            json!([
                [A, "defend", 1, 1],
                ["power", "gigs"],
                [sum(14, 14), sum(2, 2), sum(1, 1)]
            ]),
            json!([[B, "attack", 1, 1], ["power"], [sum(3, 3), sum(1, 1), sum(0, 0)]]),
        ]
    );
    assert_eq!(counted["lines"][0]["opponentLists"], 2);
    assert_eq!(counted["lines"][0]["examples"], json!([0, 1]));
    assert_eq!(counted["others"], json!({"distinct": 0, "plays": 0, "taken": 0}));
}

/// La limite garde ceux qui ont le plus pris ; celui qui n'a cassé qu'une chaîne n'a rien pris, et n'a jamais de ligne.
#[test]
fn la_limite_des_counters_garde_ceux_qui_ont_le_plus_pris() {
    use Stance::{Attack, Control};
    use Target::{Chain, Eddies, Power, Tempo};
    let game = || {
        let acts: Acts = &[
            (0, 1, 1, Attack, &[(Chain, 1)]),
            (1, 1, 1, Attack, &[(Chain, 1), (Power, 4)]),
            (2, 1, 1, Control, &[(Eddies, 2)]),
            (3, 1, 1, Control, &[(Tempo, 7)]),
        ];
        (true, acting(plays(&[(&[A, B, C, D], 1)], &[]), acts, &[0, 1, 2, 3]))
    };
    let of = |limit| {
        let counted = counters(limit, vec![game(), game()])["counters"].take();
        let cards = counted["lines"]
            .as_array()
            .unwrap()
            .iter()
            .map(|line| line["card"].clone());
        (cards.collect::<Vec<_>>(), counted["others"].clone())
    };

    let others = |distinct: i64, plays: i64, taken: i64| json!({"distinct": distinct, "plays": plays, "taken": taken});
    assert_eq!(of(100), (vec![json!(B), json!(C), json!(D)], others(1, 2, 0)));
    assert_eq!(of(2), (vec![json!(C), json!(D)], others(2, 4, 8)));
}

/// *Overwatch*, l'exemple de Raulnet (`counters.md#raulnet`) : posée au tour 1 sur `A`, activée le même tour. Le play 2 est
/// l'activation, l'acte est à la carte, et la chaîne `A → C` le porte. Un acte fait après le dernier tour de la chaîne n'est pas à
/// elle ; la carte garde sa ligne.
#[test]
fn une_chaine_porte_ce_que_ses_cartes_ont_pris() {
    use Stance::{Attack, Defend};
    use Target::{Gigs, Power};
    let acts: Acts = &[(2, 1, 1, Attack, &[(Power, 6)]), (1, 1, 2, Defend, &[(Gigs, 1)])];
    let game = |acts| {
        acting(
            plays(&[(&[A, C, C], 5), (&[], 5)], &[(1, 0, Equipped)]),
            acts,
            &[0, 1, 1],
        )
    };
    let mut counted = counters(100, vec![(true, game(acts)), (false, game(&[]))]);

    let chain = row(&counted["chains"], &[A, C]).clone();
    assert_eq!(chain["games"], 2);
    let both = json!({"total": 6, "inWins": 6});
    let mark = json!({"form": "attack", "reduced": [{"target": "power", "total": 6, "inWins": 6}], "games": 1, "wins": 1, "taken": both});
    assert_eq!(chain["counters"], json!([mark]));
    assert_eq!(counted["counters"]["lines"].as_array().unwrap().len(), 2);

    // Sans aucun acte dans sa fenêtre, une chaîne n'a pas la clef.
    counted = counters(100, vec![(true, game(&acts[1..]))]);
    assert!(row(&counted["chains"], &[A, C]).get("counters").is_none());
}

/// Une fin de tour : la Power, les Units qui pouvaient attaquer, ce qu'elles pouvaient voler.
type Fields<'a> = &'a [[i64; 3]];

/// Un siège qui joue ces cartes, puis plus rien, et son field à chaque fin de tour.
fn fielding(cards: &[&str], links: Links, turns: Fields) -> SeatPlays {
    let powers: Vec<(&[&str], i64)> = turns
        .iter()
        .enumerate()
        .map(|(at, read)| (if at == 0 { cards } else { &[] }, read[0]))
        .collect();
    let mut plays = plays(&powers, links);
    for (turn, &[_, units, steals]) in plays.turns.iter_mut().zip(turns) {
        let [attack_units, possible_steals] = [units, steals].map(|sum| Reading { sum, squares: 0 });
        turn.reading.field = Some(Fielded {
            attack_units,
            possible_steals,
        });
    }

    plays
}

/// Trois Units de Power 2 contre une de Power 9, l'exemple de Raulnet (`combos.md#units`) : la chaîne pose moins de Power que
/// l'adversaire, elle a une value négative et n'est écrite que nommée ; elle a gagné trois Units et trois vols contre un et un. Demander
/// ces deux nombres ne change ni sa value, ni quelles chaînes sont gardées.
#[test]
fn les_deux_nombres_du_field_se_gagnent_sur_la_fenetre_de_la_value() {
    let gained = |units: bool, position| {
        let own = fielding(&[A, C], &[(1, 0, Equipped)], &[[6, 3, 3], [2, 1, 1]]);
        let rival = fielding(&[], &[], &[[9, 1, 1], [20, 2, 3]]);
        let mut asked = naming(100, &[play(&[A, C], &[(1, 0, "equipped")])]).unwrap();
        asked.units = units;
        let mut recorded = [Recorded::default(), Recorded::default()];
        for (rank, one) in recorded.iter_mut().enumerate() {
            let turns = [own.clone(), rival.clone()];
            let ended = Ended {
                rank,
                list: 0,
                winner: Some(rank as u8),
                position,
                turns: &turns,
            };
            one.take_in(&asked, &ended);
        }
        let [mut all, other] = recorded;
        all.add(other);
        let written = SeatCombos::count(&asked, &all, 0, position, false);
        let mut written = serde_json::to_value(written).unwrap()["chains"].take();
        let row = written["suites"][0].as_object_mut().unwrap();
        let keys = ["unitsGained", "rivalUnitsGained", "stealsGained", "rivalStealsGained"];
        let field = keys.map(|key| row.remove(key));

        (field, written)
    };
    let twice = |one: i64| Some(json!({"total": 2 * one, "inWins": one}));

    let (first, with) = gained(true, Position::First);
    assert_eq!(first, [3, 1, 3, 1].map(twice));
    assert_eq!(with["suites"][0]["value"], json!({"total": -6, "inWins": -3}));
    let (without, bare) = gained(false, Position::First);
    assert_eq!(without, [const { None }; 4]);
    assert_eq!(with, bare);

    // S'il joue second, l'adversaire est lu de sa fin de tour 1 à celle du tour 2, comme pour la value (`combos.md#moments`).
    let (second, with) = gained(true, Position::Second);
    assert_eq!(second, [3, 1, 3, 2].map(twice));
    assert_eq!(with["suites"][0]["value"], json!({"total": -10, "inWins": -5}));
}

/// Les Units et les vols retirés s'ajoutent d'un acte à l'autre d'un même play, sur la ligne du counter comme sur la chaîne qui le porte ;
/// ils n'entrent ni dans `taken`, ni dans le choix de la fois retenue, ni dans le classement (`counters.md#units`).
#[test]
fn un_counter_porte_les_units_et_les_vols_qu_il_retire_sans_se_classer_par_eux() {
    use Stance::Attack;
    use Target::Power;
    let acts: Acts = &[
        (0, 1, 1, Attack, &[(Power, 2)]),
        (0, 1, 1, Attack, &[(Power, 2)]),
        (1, 1, 1, Attack, &[(Power, 9)]),
        (2, 1, 1, Attack, &[(Power, 5)]),
    ];
    let mut seat = acting(plays(&[(&[A, C, A], 5)], &[(1, 0, Equipped)]), acts, &[0, 1, 2]);
    let lost = [(1, 1), (1, 1), (1, 1), (5, 9)];
    for (act, (units, steals)) in seat.acts.acts.iter_mut().zip(lost) {
        act.lost = Lost { units, steals };
    }
    let counted = |units: bool| {
        let mut asked = countering(1);
        asked.units = units;
        let mut recorded = Recorded::default();
        let ended = Ended {
            rank: 0,
            list: 0,
            winner: Some(0),
            position: Position::First,
            turns: &[seat.clone(), nobody()],
        };
        recorded.take_in(&asked, &ended);

        serde_json::to_value(SeatCombos::count(&asked, &recorded, 0, Position::First, false)).unwrap()
    };
    let mut with = counted(true);
    let both = |amount: i64| json!({"total": amount, "inWins": amount});

    let line = with["counters"]["lines"][0].as_object_mut().unwrap();
    assert_eq!((&line["card"], &line["taken"]), (&json!(C), &both(9)));
    assert_eq!(line.remove("unitsRemoved"), Some(both(1)));
    assert_eq!(line.remove("stealsRemoved"), Some(both(1)));
    let suites = with["chains"]["suites"].as_array_mut().unwrap();
    for row in suites {
        let row = row.as_object_mut().unwrap();
        for key in ["unitsGained", "rivalUnitsGained", "stealsGained", "rivalStealsGained"] {
            assert_eq!(row.remove(key), Some(both(0)), "aucun field relevé dans ces parties");
        }
        let mark = row["counters"][0].as_object_mut().unwrap();
        assert_eq!(mark["taken"], both(13));
        assert_eq!(mark.remove("unitsRemoved"), Some(both(3)));
        assert_eq!(mark.remove("stealsRemoved"), Some(both(3)));
    }
    assert_eq!(with, counted(false));
}

/// Une carte jouée par l'adversaire : le play où elle est entrée en jeu, puis où en était le siège du début, son tour et combien de plays
/// il avait faits.
type Answers<'a> = &'a [(&'a str, u16, u16, u16)];

/// Un acte de ces cartes : le play qui l'a fait, sa forme, où en était le siège du début, ce qu'il réduit.
type Marks<'a> = &'a [(u16, Stance, (u16, u16), &'a [(Target, u16)])];

fn answering(answers: Answers, marks: Marks) -> SeatPlays {
    let replies = answers.iter().map(|&(card, body, turn, plays)| Reply {
        card: number(card),
        body,
        told: Told { turn, plays },
    });
    let acts = marks.iter().map(|&(play, stance, (turn, plays), taken)| {
        let mut reduced = Amounts::default();
        for &(target, amount) in taken {
            reduced[target as usize] = amount;
        }
        Acted {
            play,
            card: number(answers[usize::from(play)].0),
            start: 1,
            turn: 1,
            stance,
            reduced,
            lost: Lost::default(),
            told: Told { turn, plays },
        }
    });
    let mut rival = nobody();
    rival.acts = SeatActs {
        acts: acts.collect(),
        bodies: answers.iter().map(|answer| answer.1).collect(),
        replies: replies.collect(),
    };

    rival
}

/// Les issues des débuts du siège 0 dans ces parties, chacune avec son contre.
fn answered(games: Vec<(SeatPlays, SeatPlays)>) -> Vec<Value> {
    let mut asked = countering(100);
    asked.rival_plays = true;
    // Deux relevés réunis, comme ceux de deux fils : les cartes de chaque partie restent les siennes.
    let mut threads = [Recorded::default(), Recorded::default()];
    for (rank, (own, rival)) in games.into_iter().enumerate() {
        let ended = Ended {
            rank,
            list: 0,
            winner: Some(0),
            position: Position::First,
            turns: &[own, rival],
        };
        threads[rank % 2].take_in(&asked, &ended);
    }
    let [mut recorded, other] = threads;
    recorded.add(other);
    let seat = SeatCombos::count(&asked, &recorded, 0, Position::First, true);

    serde_json::from_value(serde_json::to_value(seat).unwrap()["chains"]["starts"].take()).unwrap()
}

/// `none`, et chaque carte avec ses parties.
fn contre(issue: &Value) -> (i64, Vec<(String, i64)>) {
    let cards = issue["counter"]["cards"].as_array().unwrap().iter();
    let cards = cards.map(|row| (row["card"].as_str().unwrap().to_owned(), row["games"].as_i64().unwrap()));

    (issue["counter"]["none"].as_i64().unwrap(), cards.collect())
}

fn once(cards: &[&str]) -> (i64, Vec<(String, i64)>) {
    (
        i64::from(cards.is_empty()),
        cards.iter().map(|&card| (card.to_owned(), 1)).collect(),
    )
}

const AFTER: &str = "maman-brigitte-spirit-of-death";
const BEFORE: &str = "alt-cunningham-soulkiller-architect";
const LATER: &str = "pepe-najarro-working-doubles";

/// `combos.md#contre`, « l'ordre de jeu fait foi » : une réaction au tour même de la dernière carte du début y est ; ce qui est joué avant
/// elle, ou en réponse à la carte qui suit, n'y est pas, mais est au début d'une carte de plus.
#[test]
fn le_contre_va_de_la_derniere_carte_du_debut_a_celle_qui_suit() {
    // `A` est le premier play, `B` le deuxième, au même tour ; rien ne suit `A → B`, la fenêtre se ferme au tour 4.
    let own = plays(
        &[(&[A, B], 9), (&[], 9), (&[], 9), (&[], 9), (&[], 9)],
        &[(1, 0, Equipped)],
    );
    let rival = answering(
        &[
            (BEFORE, 0, 1, 0),
            (AFTER, 1, 1, 1),
            (LATER, 2, 1, 2),
            (C, 3, 4, 2),
            (D, 4, 5, 2),
        ],
        &[],
    );
    let starts = answered(vec![(own.clone(), rival), (own, nobody())]);

    let root = &start(&starts, &[A])["followed"][0];
    assert_eq!(contre(root), (1, vec![(AFTER.to_owned(), 1)]));
    assert_eq!(split(start(&starts, &[A])), [2, 0, 0]);
    assert_eq!(
        contre(&start(&starts, &[A])["interrupted"]),
        (0, vec![]),
        "aucune partie"
    );
}

/// Une chaîne de trois cartes a pour début ses deux premières : une réponse à la carte qui a suivi le début d'une carte est au contre de
/// celui de deux. Fermée à la fin du propre tour 4, la fenêtre ne prend rien du tour adverse d'après.
#[test]
fn le_contre_s_arrete_a_la_fermeture_de_la_fenetre() {
    let long = plays(&[(&[A, B, C], 9)], &[(1, 0, Equipped), (2, 1, Equipped)]);
    let own = plays(
        &[(&[A, B], 5), (&[], 5), (&[], 5), (&[], 5), (&[], 5)],
        &[(1, 0, Equipped)],
    );
    let rival = answering(
        &[(AFTER, 0, 1, 1), (LATER, 1, 1, 2), (BEFORE, 2, 4, 2), (D, 3, 5, 2)],
        &[],
    );
    let starts = answered(vec![(long, nobody()), (own, rival)]);

    let row = start(&starts, &[A, B]);
    assert_eq!(split(row), [1, 1, 0]);
    assert_eq!(contre(&row["interrupted"]), once(&[BEFORE, LATER]));
    assert_eq!(contre(&row["followed"][0]), once(&[]));
    assert_eq!(contre(&row["gameOver"]), (0, vec![]));
}

/// La partie finit la fenêtre ouverte : tout ce que l'adversaire a joué depuis y est, son dernier tour sans propre tour compris.
#[test]
fn le_contre_d_un_debut_fini_avec_la_partie_va_jusqu_a_elle() {
    let chain = plays(&[(&[A, B], 9)], &[(1, 0, Equipped)]);
    let rival = answering(&[(BEFORE, 0, 1, 0), (AFTER, 1, 2, 1), (AFTER, 1, 3, 1)], &[]);
    let starts = answered(vec![(chain, nobody()), (plays(&[(&[A], 1), (&[], 1)], &[]), rival)]);
    let row = start(&starts, &[A]);

    assert_eq!(split(row), [1, 0, 1]);
    assert_eq!(contre(&row["gameOver"]), once(&[AFTER]), "deux plays, une partie");
}

/// La fois lue est la première suivie : ce que l'adversaire a joué pendant une fois d'avant n'y est pas.
#[test]
fn le_contre_est_celui_de_la_fois_lue() {
    let own = plays(&[(&[A], 1), (&[A], 2), (&[B], 5)], &[(2, 1, Equipped)]);
    let rival = answering(&[(BEFORE, 0, 2, 1), (AFTER, 1, 3, 2)], &[]);
    let starts = answered(vec![(own, rival)]);

    assert_eq!(contre(&start(&starts, &[A])["followed"][0]), once(&[AFTER]));
}

/// `combos.md#contre-marque` : les actes que la carte a faits dans l'intervalle, à chacun de ses corps qui y a été joué, par forme. Une
/// carte jouée avant, ou un acte fait après, n'y marque rien.
#[test]
fn le_contre_marque_les_cartes_qui_ont_fait_un_counter() {
    use Stance::{Attack, Defend};
    let own = || plays(&[(&[A], 1), (&[B], 9)], &[(1, 0, Equipped)]);
    let rival = answering(
        // `AFTER` jouée puis activée ; `LATER` jouée sans rien prendre ; `BEFORE` jouée avant `A`.
        &[(BEFORE, 0, 1, 0), (AFTER, 1, 2, 1), (AFTER, 1, 2, 1), (LATER, 3, 2, 1)],
        &[
            (0, Attack, (2, 1), &[(Target::Power, 9)]),
            (1, Attack, (2, 1), &[(Target::Power, 4)]),
            (2, Attack, (2, 1), &[(Target::Chain, 1), (Target::Power, 2)]),
            (1, Defend, (2, 1), &[(Target::Gigs, 1)]),
            (3, Attack, (2, 2), &[(Target::Cards, 1)]),
        ],
    );
    let again = answering(&[(AFTER, 0, 2, 1)], &[(0, Defend, (2, 1), &[(Target::Gigs, 2)])]);
    let starts = answered(vec![(own(), rival), (own(), again), (own(), nobody())]);

    assert_eq!(
        start(&starts, &[A])["followed"][0]["counter"],
        json!({"none": 1, "cards": [
            {"card": AFTER, "games": 2, "counters": [
                {"form": "attack", "reduced": [{"target": "chain", "total": 1}, {"target": "power", "total": 6}], "games": 1},
                {"form": "defend", "reduced": [{"target": "gigs", "total": 3}], "games": 2}
            ]},
            {"card": LATER, "games": 1}
        ]})
    );
}

/// La clef `plays` d'une configuration, un play par ses cartes et ses liens.
fn play(cards: &[&str], links: &[(usize, usize, &str)]) -> Value {
    let links: Vec<Value> = links
        .iter()
        .map(|&(from, to, form)| json!({"from": from, "to": to, "form": form}))
        .collect();

    json!({"cards": cards, "links": links})
}

fn naming(limit: usize, plays: &[Value]) -> Result<Asked, String> {
    let plays: Vec<NamedPlay> = serde_json::from_value(json!(plays)).map_err(|error| error.to_string())?;
    let mut asked = asked(limit);
    asked.name(&plays, &[], false)?;

    Ok(asked)
}

/// Un siège compté avec les issues de ses débuts, ses chaînes nommées.
fn counted_naming(recorded: &Recorded, limit: usize, seat: usize, plays: &[Value]) -> Value {
    let asked = naming(limit, plays).unwrap();
    let seat = SeatCombos::count(&asked, recorded, seat, Position::First, true);

    serde_json::to_value(seat).unwrap()["chains"].take()
}

/// Une partie où les deux sièges jouent les mêmes chaînes, l'adversaire sans Power ; le deck étudié la gagne. À 27 : A→B, A→B→B, A→B→C→B, B→C→B, C→B ; à 7 : A→B→C, B→C ; à −2 : D→A.
fn both_seats() -> Recorded {
    let own: Turns = &[(&[A], 0), (&[B], 0), (&[C], 7), (&[B], 27), (&[D], 25), (&[A], 25)];
    let powerless = own.iter().map(|&(cards, _)| (cards, 0)).collect::<Vec<_>>();
    let links: Links = &[
        (1, 0, Equipped),
        (2, 1, Equipped),
        (3, 0, Equipped),
        (3, 2, Triggered),
        (5, 4, Played),
    ];
    let mut recorded = Recorded::default();
    game(
        4,
        0,
        Some(0),
        &[plays(own, links), plays(&powerless, links)],
        &mut recorded,
    );

    recorded
}

/// Hors des lignes gardées, une chaîne nommée s'écrit avec les nombres d'une limite plus haute, et ses débuts avec elle ; ses liens se
/// disent dans n'importe quel ordre. `others` la perd, l'adversaire ne bouge pas.
#[test]
fn une_chaine_nommee_hors_de_la_limite_a_les_nombres_d_une_limite_plus_haute() {
    let recorded = both_seats();
    let named = [play(
        &[A, B, C, B],
        &[
            (3, 2, "triggered"),
            (3, 0, "equipped"),
            (2, 1, "equipped"),
            (1, 0, "equipped"),
        ],
    )];
    let (bare, with) = (
        counted_naming(&recorded, 1, 0, &[]),
        counted_naming(&recorded, 1, 0, &named),
    );
    let wide = counted_naming(&recorded, 100, 0, &[]);

    assert_eq!(suites(&bare), [[A, B]]);
    assert_eq!(suites(&with), [vec![A, B], vec![A, B, C], vec![A, B, C, B]]);
    for cards in [&[A, B][..], &[A, B, C], &[A, B, C, B]] {
        let mut written = row(&with, cards).clone();
        let flag = written.as_object_mut().unwrap().remove("named");
        assert_eq!(flag, (cards.len() == 4).then_some(json!(true)), "{cards:?}");
        assert_eq!(&written, row(&wide, cards));
    }
    let aside = |of: &Value| {
        of["others"]
            .as_array()
            .unwrap()
            .iter()
            .map(|one| one["distinct"].as_i64().unwrap())
            .sum::<i64>()
    };
    assert_eq!(aside(&with), aside(&bare) - 2);
    let (starts, all) = (with["starts"].as_array().unwrap(), wide["starts"].as_array().unwrap());
    assert_eq!(starts.len(), 3);
    assert!(starts.iter().all(|start| all.contains(start)));

    let rival = |plays: &[Value]| counted_naming(&recorded, 1, 1, plays);
    assert_eq!(rival(&named), rival(&[]));
}

/// Gardée par la coupe, elle ne gagne que sa marque ; à value négative, elle s'écrit quand même.
#[test]
fn une_chaine_nommee_s_ecrit_quelle_que_soit_sa_value() {
    let recorded = both_seats();
    let mut kept = counted_naming(&recorded, 100, 0, &[play(&[A, B], &[(1, 0, "equipped")])]);
    let place = suites(&kept).iter().position(|cards| cards == &[A, B]).unwrap();
    assert_eq!(
        kept["suites"][place].as_object_mut().unwrap().remove("named"),
        Some(json!(true))
    );
    assert_eq!(kept, counted_naming(&recorded, 100, 0, &[]));

    let negative = counted_naming(&recorded, 100, 0, &[play(&[D, A], &[(1, 0, "played")])]);
    assert!(!suites(&kept).contains(&vec![D, A]));
    assert_eq!(row(&negative, &[D, A])["value"]["total"], -2);
}

/// Jamais jouée, une chaîne nommée et ses débuts s'écrivent à zéro partie : le play est nommé et personne ne l'a joué. Les mêmes cartes
/// liées autrement en sont une autre, qui n'a pas ses parties.
#[test]
fn une_chaine_nommee_jamais_jouee_s_ecrit_a_zero_partie() {
    let recorded = both_seats();
    let named = [
        play(&[D, C, B], &[(1, 0, "equipped"), (2, 1, "played")]),
        play(&[A, B], &[(1, 0, "targeted")]),
    ];
    let bare = counted_naming(&recorded, 1, 0, &[]);
    let mut with = counted_naming(&recorded, 1, 0, &named);

    assert_eq!(suites(&with), [vec![A, B], vec![A, B], vec![D, C], vec![D, C, B]]);
    let zero = json!({"total": 0, "inWins": 0});
    for (cards, flag) in [(&[D, C][..], None), (&[D, C, B], Some(true))] {
        let mut wanted = json!({
            "cards": cards, "links": row(&with, cards)["links"], "games": 0, "wins": 0,
            "value": zero, "startTurn": zero, "gap": zero, "powerPlayed": zero, "eddiesSpent": zero,
            "rivalPowerDefeated": zero, "gigsStolen": zero,
            "opponentLists": 0, "examples": [], "opens": [], "ways": {"distinct": 0, "most": []},
        });
        if let Some(flag) = flag {
            wanted["named"] = json!(flag);
        }
        assert_eq!(row(&with, cards), &wanted);
    }
    let start = start(with["starts"].as_array().unwrap(), &[D, C]);
    assert_eq!(
        (&start["games"], split(start), &start["followed"]),
        (&json!(0), [0; 3], &json!([]))
    );

    assert_eq!(with["others"], bare["others"], "rien de joué n'est sorti du reste");
    with["suites"].as_array_mut().unwrap().retain(|row| row["games"] != 0);
    assert_eq!(with["suites"], bare["suites"]);
}

/// Sans une partie, une chaîne nommée s'écrit encore ; sans chaîne nommée, rien.
#[test]
fn un_siege_sans_partie_ecrit_ses_chaines_nommees() {
    let nothing = Recorded::default();
    assert_eq!(
        suites(&counted_naming(&nothing, 1, 0, &[play(&[A, B], &[(1, 0, "equipped")])])),
        [[A, B]]
    );
    assert!(suites(&counted_naming(&nothing, 1, 0, &[])).is_empty());
}

#[test]
fn un_play_qui_n_est_pas_une_chaine_est_refuse_avec_sa_raison() {
    let linked = [(1, 0, "equipped")];
    for (plays, said) in [
        (vec![play(&[], &[])], "« plays[0] » : 0 carte(s)"),
        (vec![play(&[A], &[])], "« plays[0] » : une carte seule n'a pas de ligne"),
        (vec![play(&[A, B, C, D, A], &linked)], "5 carte(s)"),
        (vec![play(&[A, B], &[])], "rien ne lie la carte 1"),
        (vec![play(&[A, B, C], &linked)], "rien ne lie la carte 2"),
        (vec![play(&[A, B], &[(1, 1, "equipped")])], "un lien de 1 à 1"),
        (vec![play(&[A, B], &[(2, 0, "equipped")])], "un lien de 2 à 0"),
        (
            vec![play(&[A, B], &[linked[0], linked[0]])],
            "le même lien de 1 à 0 deux fois",
        ),
        (vec![play(&[A, "inconnue"], &linked)], "« inconnue » est inconnue"),
        (vec![play(&[A, B], &[(1, 0, "near")])], "unknown variant `near`"),
        (
            vec![play(&[A, B], &linked), play(&[A, B], &linked)],
            "« plays[1] » : la même chaîne est nommée deux fois",
        ),
    ] {
        let why = naming(1, &plays).unwrap_err();
        assert!(why.contains(said), "{said} : {why}");
    }
}

/// Un play de `journeyPlays` : le même, et son intention.
fn meant(cards: &[&str], links: &[(usize, usize, &str)], intention: Value) -> Value {
    let mut play = play(cards, links);
    play["intention"] = intention;

    play
}

fn chain() -> Value {
    json!({"categories": ["chain"]})
}

fn attacking() -> Value {
    json!({"categories": ["counter"], "counters": [{"form": "attack", "targets": ["power"]}]})
}

fn following(mut asked: Asked, plays: &[Value], journey_plays: &[Value]) -> Result<Asked, String> {
    let [plays, journey_plays]: [Vec<NamedPlay>; 2] =
        serde_json::from_value(json!([plays, journey_plays])).map_err(|error| error.to_string())?;
    asked.name(&plays, &journey_plays, true)?;

    Ok(asked)
}

/// Le parcours du siège 0 dans ces parties, gagnées ou non, contre un adversaire qui ne joue rien.
fn journeys(asked: &Asked, games: &[(bool, SeatPlays)]) -> Value {
    let mut recorded = Recorded::default();
    for (rank, (won, plays)) in games.iter().enumerate() {
        let ended = Ended {
            rank,
            list: rank,
            winner: Some(u8::from(!won)),
            position: Position::First,
            turns: &[plays.clone(), nobody()],
        };
        recorded.take_in(asked, &ended);
    }
    let seat = SeatCombos::count(asked, &recorded, 0, Position::First, false);

    serde_json::to_value(seat).unwrap()["journeys"].take()
}

/// Les pools d'un parcours, ses parties, et ses trois issues.
type ToldRow<'a> = (Vec<Vec<&'a str>>, i64, [i64; 3]);

/// Chaque ligne, dite par les pools de ses pas, et ses parties : toutes, suivies, interrompues, finies avec la partie.
fn told(journeys: &Value) -> Vec<ToldRow<'_>> {
    let rows = journeys["rows"].as_array().unwrap().iter();
    let pool = |step: &'_ Value| -> Vec<String> { serde_json::from_value(step["pool"].clone()).unwrap() };
    let known = |card: String| catalogue()[usize::from(number(&card))];

    rows.map(|row| {
        let steps = row["steps"].as_array().unwrap().iter();
        let steps = steps.map(|step| pool(step).into_iter().map(known).collect()).collect();
        (steps, row["games"].as_i64().unwrap(), split(row))
    })
    .collect()
}

/// **Un counter d'une seule carte n'est un pas que s'il a agi**, du tour où elle est jouée à son dernier acte, quelle qu'en soit la forme ;
/// et pas quand elle est déjà dans une chaîne.
#[test]
fn un_counter_d_une_seule_carte_est_un_pas_quand_il_a_agi() {
    let named = [
        meant(&[A], &[], attacking()),
        meant(&[B, C], &[(1, 0, "equipped")], chain()),
        meant(&[C], &[], attacking()),
    ];
    let asked = following(countering(100), &[], &named).unwrap();
    let power: &[(Target, u16)] = &[(Target::Power, 4)];
    let seat = |acts: Acts| {
        let own: Turns = &[(&[A], 1), (&[B], 2), (&[C], 4), (&[], 8), (&[], 16)];
        acting(plays(own, &[(2, 1, Equipped)]), acts, &[0, 1, 2])
    };

    let silent = journeys(&asked, &[(true, seat(&[]))]);
    assert_eq!(told(&silent), [(vec![vec![B, C]], 1, [0, 1, 0])]);

    let acts: Acts = &[
        (0, 1, 2, Stance::Attack, power),
        (0, 1, 4, Stance::Defend, power),
        (2, 3, 3, Stance::Attack, power),
    ];
    let acted = journeys(&asked, &[(true, seat(acts))]);
    assert_eq!(
        told(&acted),
        [(vec![vec![A]], 1, [1, 0, 0]), (vec![vec![A], vec![B, C]], 1, [0, 1, 0]),]
    );
    let alone = &acted["rows"][0];
    assert_eq!(alone["steps"][0]["intention"], attacking());
    assert_eq!(alone["gap"], json!({"total": 3, "inWins": 3}));
    assert_eq!(alone["value"], json!({"total": 8, "inWins": 8}));
}

/// Depuis chaque carte le plus long ; pas celui dont toutes les cartes servent à un plus long ; le même pas une seule fois.
#[test]
fn un_pas_est_le_plus_long_play_nomme_et_ne_s_ecrit_qu_une_fois() {
    let equipped = [(1, 0, "equipped")];
    let named = [
        meant(&[A, B], &equipped, chain()),
        meant(&[A, B, C], &[(1, 0, "equipped"), (2, 1, "equipped")], chain()),
        meant(&[B, C], &equipped, chain()),
        meant(&[C, D], &equipped, chain()),
    ];
    let asked = following(countering(100), &named[..2], &named[2..]).unwrap();
    let own: Turns = &[(&[A], 0), (&[B], 0), (&[C], 0), (&[D], 0), (&[C], 0), (&[D], 0)];
    let links: Links = &[(1, 0, Equipped), (2, 1, Equipped), (3, 2, Equipped), (5, 4, Equipped)];
    let read = journeys(&asked, &[(true, plays(own, links)), (false, plays(&[(&[D], 0)], &[]))]);

    assert_eq!(read["named"], json!(4));
    assert_eq!(read["none"], json!({"games": 1, "wins": 0}));
    assert_eq!(
        told(&read),
        [
            (vec![vec![A, B, C]], 1, [1, 0, 0]),
            (vec![vec![A, B, C], vec![C, D]], 1, [0, 1, 0]),
        ]
    );
}

/// La fenêtre du dernier pas se ferme à la fin du troisième tour propre après celui de sa première carte : un pas venu après laisse la
/// partie dans `interrupted`, et dans la ligne plus longue.
#[test]
fn un_pas_venu_apres_la_fermeture_laisse_le_debut_interrompu() {
    let equipped = [(1, 0, "equipped")];
    let named = [
        meant(&[A, B], &equipped, chain()),
        meant(&[C, D], &equipped, Value::Null),
    ];
    let asked = following(countering(100), &[], &named).unwrap();
    let late: Turns = &[(&[A, B], 0), (&[], 0), (&[], 0), (&[], 0), (&[C, D], 0)];
    let timely: Turns = &[(&[A, B], 0), (&[], 0), (&[], 0), (&[C, D], 0)];
    let links: Links = &[(1, 0, Equipped), (3, 2, Equipped)];
    let both = |own| -> Vec<[i64; 3]> {
        let read = journeys(&asked, &[(true, plays(own, links))]);

        told(&read).into_iter().map(|row| row.2).collect()
    };

    assert_eq!(both(late), [[0, 1, 0], [0, 0, 1]]);
    assert_eq!(both(timely), [[1, 0, 0], [0, 0, 1]]);
}

/// La coupe : les plus joués d'abord, puis les plus courts ; ce qui n'est pas écrit se compte par nombre de pas.
#[test]
fn la_limite_coupe_les_parcours_les_moins_joues() {
    let equipped = [(1, 0, "equipped")];
    let named = [meant(&[A, B], &equipped, chain()), meant(&[C, D], &equipped, chain())];
    let mut limited = countering(100);
    limited.limit = 2;
    let asked = following(limited, &[], &named).unwrap();
    let links: Links = &[(1, 0, Equipped), (3, 2, Equipped)];
    let long: Turns = &[(&[A, B], 1), (&[C, D], 5)];
    let games = [
        (true, plays(long, links)),
        (true, plays(&[(&[A, B], 3)], &links[..1])),
        (false, plays(&[(&[C, D], 9)], &links[..1])),
    ];
    let read = journeys(&asked, &games);

    assert_eq!(
        told(&read),
        [(vec![vec![A, B]], 2, [1, 0, 1]), (vec![vec![C, D]], 1, [0, 0, 1])]
    );
    assert_eq!(
        read["others"],
        json!([{"length": 2, "distinct": 1, "plays": 1, "value": 5}])
    );
}

/// Demandé sans play nommé, le parcours est vide et le dit.
#[test]
fn sans_play_nomme_toutes_les_parties_sont_sans_parcours() {
    let asked = following(asked(100), &[], &[]).unwrap();
    let games = [(true, plays(&[(&[A, B], 3)], &[(1, 0, Equipped)])), (false, nobody())];

    assert_eq!(
        journeys(&asked, &games),
        json!({"named": 0, "none": {"games": 2, "wins": 1}, "rows": [], "others": []})
    );
}

#[test]
fn un_play_du_parcours_qui_ne_tient_pas_est_refuse_avec_sa_raison() {
    let linked = [(1, 0, "equipped")];
    let known = meant(&[A, B], &linked, chain());
    for (plays, journey_plays, said) in [
        (
            vec![play(&[A, B], &linked)],
            vec![],
            "« plays[0] » : sans « intention »",
        ),
        (
            vec![],
            vec![play(&[A, B], &linked)],
            "« journeyPlays[0] » : sans « intention »",
        ),
        (
            vec![meant(&[A], &[], attacking())],
            vec![],
            "elle se nomme dans « journeyPlays »",
        ),
        (
            vec![],
            vec![meant(&[A], &[], chain())],
            "si son intention est « counter »",
        ),
        (
            vec![],
            vec![meant(&[A], &[], Value::Null)],
            "si son intention est « counter »",
        ),
        (
            vec![],
            vec![meant(&[A, B], &linked, json!({"categories": []}))],
            "une catégorie au moins",
        ),
        (
            vec![],
            vec![meant(&[A, B], &linked, json!({"categories": ["counter"]}))],
            "des counters avec « counter » seulement",
        ),
        (
            vec![known.clone()],
            vec![known.clone()],
            "« journeyPlays[0] » : la même chaîne est nommée deux fois",
        ),
    ] {
        let why = following(countering(100), &plays, &journey_plays).unwrap_err();
        assert!(why.contains(said), "{said} : {why}");
    }
    let alone = [meant(&[A], &[], attacking())];
    let why = following(asked(100), &[], &alone).unwrap_err();
    assert!(why.contains("se nomme avec « counters »"), "{why}");
    let why = naming(1, &[known]).unwrap_err();
    assert!(why.contains("ne se lit qu'avec « journeys »"), "{why}");
}

/// La suite du BREAK d'un parcours d'un seul pas, le premier, dans cette partie : ses `opened`, ses `rejoined`, l'un et l'autre écrits.
fn sequel(named: &[Value], seat: SeatPlays) -> [Vec<Value>; 2] {
    let mut asked = following(countering(100), &[], named).unwrap();
    asked.after = true;
    let read = journeys(&asked, &[(true, seat)]);
    let after = &read["rows"][0]["interrupted"]["after"];

    ["opened", "rejoined"].map(|fact| after[fact].as_array().unwrap().clone())
}

/// Un retour écrit : sa façon, sa carte, son écart, son pont, et si le nouveau plan avait commencé avant.
fn back(row: &Value) -> (&str, Option<&str>, i64, Vec<&str>, i64) {
    let bridge = row["bridge"]["cards"].as_array().unwrap().iter();
    let bridge: Vec<&str> = bridge.map(|one| one["card"].as_str().unwrap()).collect();
    assert_eq!(row["bridge"]["none"], json!(i64::from(bridge.is_empty())));

    (
        row["from"].as_str().unwrap(),
        row.get("card").map(|card| card.as_str().unwrap()),
        row["gaps"][0]["turns"].as_i64().unwrap(),
        bridge,
        row["afterOpened"]["games"].as_i64().unwrap(),
    )
}

/// `A`, `B` au tour 1 : sa fenêtre se ferme à la fin du tour 4. Sans fenêtre ensuite, un retour huit tours plus tard compte ; un pas
/// rejoué avant la fermeture ne compte nulle part.
#[test]
fn un_plan_rejoue_apres_la_fermeture_est_rejoint_depuis_sa_premiere_carte() {
    let named = [meant(&[A, B], &[(1, 0, "equipped")], chain())];
    let again = |turn: usize| {
        let mut own: Vec<(&[&str], i64)> = vec![(&[], 0); 13];
        own[0].0 = &[A, B];
        own[turn - 1].0 = &[A, B];
        own[turn - 1].1 = 7;
        sequel(&named, plays(&own, &[(1, 0, Equipped), (3, 2, Equipped)]))
    };

    let [opened, rejoined] = again(12);
    assert!(opened.is_empty(), "le même plan n'est jamais nouveau");
    assert_eq!(back(&rejoined[0]), ("start", None, 8, vec![], 0));
    assert_eq!(rejoined[0]["value"], json!({"total": 7, "inWins": 7}));
    assert_eq!(
        again(4),
        [Vec::<Value>::new(), vec![]],
        "avant la fermeture, il n'y a pas encore de BREAK"
    );
}

/// Une carte se lie à l'ancien plan : `left`, et laquelle ; un lien fait trop tard n'en est pas un. Seul le premier retour s'écrit.
#[test]
fn une_carte_liee_apres_la_fermeture_rejoint_la_ou_le_plan_a_ete_quitte() {
    let named = [meant(&[A, B], &[(1, 0, "equipped")], chain())];
    let own: Turns = &[
        (&[A, B], 0),
        (&[], 0),
        (&[], 0),
        (&[], 0),
        (&[D, D], 0),
        (&[C], 4),
        (&[A, B], 9),
    ];
    let links: Links = &[(1, 0, Equipped), (4, 0, Equipped), (6, 5, Equipped)];

    let [_, rejoined] = sequel(&named, plays(own, links));
    assert_eq!(rejoined.len(), 1);
    assert_eq!(back(&rejoined[0]), ("left", Some(C), 2, vec![D], 0));
    assert_eq!(rejoined[0]["value"]["total"], json!(4));

    let mut late = plays(own, links);
    late.links.links[1].turn = 7;
    let [_, rejoined] = sequel(&named, late);
    assert_eq!(back(&rejoined[0]), ("start", None, 3, vec![C, D], 0));
}

/// Au même tour, la première carte jouée dit l'ordre ; si une seule carte ouvre et rejoint, le retour est premier.
#[test]
fn un_nouveau_plan_et_un_retour_au_meme_tour_se_rangent_par_leur_premiere_carte() {
    let equipped = [(1, 0, "equipped")];
    let named = [meant(&[A, B], &equipped, chain()), meant(&[C, D], &equipped, chain())];
    let at_five = |cards, links: &[(u16, u16, Form)]| {
        let own: Turns = &[(&[A, B], 0), (&[], 0), (&[], 0), (&[], 0), (cards, 5)];
        sequel(&named, plays(own, &[&[(1, 0, Equipped)], links].concat()))
    };

    let [opened, rejoined] = at_five(&[C, D, C], &[(3, 2, Equipped), (4, 0, Equipped)]);
    assert_eq!(
        (&opened[0]["pool"], opened[0]["gaps"][0]["turns"].as_i64()),
        (&json!([C, D]), Some(1))
    );
    assert_eq!(back(&rejoined[0]), ("left", Some(C), 1, vec![C, D], 1));

    let [opened, rejoined] = at_five(&[C, D], &[(3, 2, Equipped), (2, 0, Equipped)]);
    assert_eq!(opened.len(), 1);
    assert_eq!(back(&rejoined[0]), ("left", Some(C), 1, vec![], 0), "la même carte");
}

/// La même carte rejoue le plan et se lie à l'ancien : depuis sa première carte l'emporte.
#[test]
fn la_meme_carte_qui_rejoint_des_deux_facons_rejoint_depuis_le_debut() {
    let named = [meant(&[A, B], &[(1, 0, "equipped")], chain())];
    let own: Turns = &[(&[A, B], 0), (&[], 0), (&[], 0), (&[], 0), (&[A], 1), (&[B], 3)];
    let links: Links = &[(1, 0, Equipped), (2, 1, Triggered), (3, 2, Equipped)];

    let [_, rejoined] = sequel(&named, plays(own, links));
    assert_eq!(rejoined.len(), 1);
    assert_eq!(back(&rejoined[0]), ("start", None, 1, vec![], 0));
    assert_eq!(rejoined[0]["value"]["total"], json!(3), "jusqu'à sa dernière carte");
}

/// Un parcours de deux pas est rejoint par son dernier, rejoué, là où il a été quitté ; et par son premier, depuis le début.
#[test]
fn un_parcours_de_deux_pas_est_rejoint_par_l_un_ou_par_l_autre() {
    let equipped = [(1, 0, "equipped")];
    let named = [meant(&[A, B], &equipped, chain()), meant(&[C, D], &equipped, chain())];
    let mut asked = following(countering(100), &[], &named).unwrap();
    asked.after = true;
    let of = |cards| {
        let own: Turns = &[(&[A, B], 0), (&[C, D], 0), (&[], 0), (&[], 0), (&[], 0), (cards, 0)];
        let links: Links = &[(1, 0, Equipped), (3, 2, Equipped), (5, 4, Equipped)];
        let read = journeys(&asked, &[(true, plays(own, links))]);
        let row = &read["rows"][1];
        assert_eq!(row["steps"].as_array().unwrap().len(), 2);
        row["interrupted"]["after"]["rejoined"][0].clone()
    };

    assert_eq!(back(&of(&[C, D])), ("left", Some(C), 1, vec![], 0));
    assert_eq!(back(&of(&[A, B])), ("start", None, 1, vec![], 0));
}

/// Un début de chaîne a son BREAK à sa première fois ; son nouveau plan est un pas nommé qui n'est pas lui.
#[test]
fn la_suite_d_un_debut_part_de_sa_premiere_fois() {
    let equipped = [(1, 0, "equipped")];
    let named = [meant(&[A, B], &equipped, chain()), meant(&[C, D], &equipped, chain())];
    let mut asked = following(countering(100), &[], &named).unwrap();
    asked.after = true;
    // `A` suivi de `B` dans l'autre partie : `A`, `B` est une chaîne, et `A` son début. Ici `A` est seul, deux fois.
    let own: Turns = &[(&[A], 0), (&[], 0), (&[], 0), (&[], 0), (&[C, D], 1), (&[A], 2)];
    let games = [
        plays(own, &[(2, 1, Equipped)]),
        plays(&[(&[A, B], 5)], &[(1, 0, Equipped)]),
    ];
    let mut recorded = Recorded::default();
    for (rank, seat) in games.into_iter().enumerate() {
        let ended = Ended {
            rank,
            list: 0,
            winner: Some(0),
            position: Position::First,
            turns: &[seat, nobody()],
        };
        recorded.take_in(&asked, &ended);
    }
    let seat = SeatCombos::count(&asked, &recorded, 0, Position::First, true);
    let written = serde_json::to_value(seat).unwrap();
    let starts = written["chains"]["starts"].as_array().unwrap();
    let interrupted = &start(starts, &[A])["interrupted"];

    assert_eq!(interrupted["games"], json!(1));
    assert_eq!(interrupted["after"]["opened"][0]["pool"], json!([C, D]));
    assert_eq!(
        back(&interrupted["after"]["rejoined"][0]),
        ("start", None, 2, vec![C, D], 1)
    );
}
