//! Les comptes d'une partie de référence établis À LA MAIN, puis les cas qu'elle ne rencontre pas.
//!
//! <a id="a-la-main"></a>
//! **Comment l'attendu a été établi** : en lisant le journal de la partie — ses faits et ses pas, la main, les Legends,
//! le field, les cartes prêtes et les Gigs avant chaque choix — et en disant, par les règles, ce qui s'y offrait : une vente
//! (8.11.1, 11.12.2), un appel (11.14.1.1), ce que les cartes prêtes paient (11.7.1.1), une attaque (9.3.1.1, 9.3.2.2), une
//! activation (10.20.1, 11.19.1). Il a été écrit avant que le compteur ait tourné sur elle ; aucun nombre n'est recopié de lui.

use serde_json::Value;

use super::*;
use crate::deck;
use crate::effect::EffectStep;
use crate::policy::CpuBehaviour;
use crate::referee::{ImposedStep, InstructionDefeated, InstructionGig, Revealed};
use crate::request::PendingRequest;
use crate::setup::{self, Imposed, OpeningHand};
use crate::state::{
    EffectInstance, EffectSource, GameEnd, GameResult, ReplacedMark, ReplacedVerb, RequestKind, ZoneKind,
};
use crate::whole_game::{self, MAX_TURNS};

pub(super) const BASELINE: [CpuBehaviour; 2] = [CpuBehaviour::Baseline; 2];

/// Les deux parties de `counted-games.json`, chacune son origine et l'empreinte que `measure.md` publiait pour neuf listes.
pub(super) fn games() -> Vec<(GameState, String)> {
    let data: Value = serde_json::from_str(include_str!("../../tests/counted-games.json")).unwrap();
    let book = CardBook::shared().unwrap();
    let deck = |name: &Value| deck::read(data["lists"][name.as_str().unwrap()].as_str().unwrap(), book).unwrap();

    data["games"]
        .as_array()
        .unwrap()
        .iter()
        .map(|game| {
            let origin = setup::origin(
                &deck(&game["lists"][0]),
                &deck(&game["lists"][1]),
                game["seed"].as_i64(),
            );
            (origin, game["fingerprint"].as_str().unwrap().to_owned())
        })
        .collect()
}

fn counted(origin: &GameState, deck: i64) -> GameCount {
    whole_game::play_counted(origin, Imposed::NOTHING, BASELINE, deck, "", MAX_TURNS)
        .unwrap()
        .2
}

fn totals(measures: &Measures) -> [i64; 4] {
    [
        measures.power_played.total,
        measures.eddies_spent.total,
        measures.rival_power_defeated.total,
        measures.gigs_stolen.total,
    ]
}

/// `T3 play_unit 3/1 : 6th-street-recruits 3/1, rockn-rockerboy 1/0` — offert / choisi, un genre par ligne.
fn lines(position: &PositionCount) -> Vec<String> {
    let mut lines = Vec::new();
    for turn in &position.actions {
        for (kind, count) in &turn.kinds {
            let acts = |acts: &Acts| format!("{}/{}", acts.offered, acts.chosen);
            let cards: Vec<String> = count
                .cards
                .iter()
                .map(|(card, one)| format!("{card} {}", acts(one)))
                .collect();
            let cards = if cards.is_empty() {
                String::new()
            } else {
                format!(" : {}", cards.join(", "))
            };
            lines.push(format!("T{} {kind} {}{cards}", turn.turn, acts(&count.acts)));
        }
    }

    lines
}

/// `ola_rry` contre `ideal_blue_mono_bbb`, graine 47 : la plus courte des 81 de ces neuf listes, neuf tours. Le deck étudié est `ola_rry`,
/// qui joue premier et gagne à l'ouverture du tour 9, avec sept Gigs.
const BY_HAND: &str = "\
T0 go_first 1/1
T0 go_second 1/0
T0 keep_hand 1/1
T0 use_mulligan 1/0
T1 call_legend 2/1 : adam-smasher-ender-of-legends 2/0, dum-dum-maelstrom-triggerman 2/1, v-streetkid 2/0
T1 pass_turn 4/1
T1 play_gear 1/1 : mantis-blades 1/1
T1 play_program 3/0 : industrial-assembly 3/0
T1 roll_gig 1/1
T1 sell_for_turn 1/1 : industrial-assembly 1/0, over-the-edge 1/0, satori-sword-of-saburo 1/1
T3 call_legend 2/1 : adam-smasher-ender-of-legends 2/0, v-streetkid 2/1
T3 choose_targets 1/1 : v-streetkid 1/1
T3 pass_turn 4/1
T3 play_gear 1/0 : satori-sword-of-saburo 1/0
T3 play_program 3/0 : bonnie-and-clyde 3/0, industrial-assembly 3/0, over-the-edge 3/0
T3 play_unit 3/1 : 6th-street-recruits 3/1, rockn-rockerboy 1/0
T3 roll_gig 1/1
T3 sell_for_turn 1/1 : bonnie-and-clyde 1/0, industrial-assembly 1/0, over-the-edge 1/0, satori-sword-of-saburo 1/1
T5 activate 3/0 : dum-dum-maelstrom-triggerman 3/0
T5 attack 4/1 : 6th-street-recruits 4/1
T5 call_legend 2/1 : adam-smasher-ender-of-legends 2/1
T5 go_solo 3/0 : v-streetkid 3/0
T5 pass_turn 5/1
T5 play_legend 1/0 : v-streetkid 1/0
T5 play_program 3/0 : bonnie-and-clyde 3/0, carnage-at-the-colosseum 1/0, industrial-assembly 1/0, over-the-edge 3/0
T5 play_unit 3/1 : rockn-rockerboy 3/1
T5 roll_gig 1/1
T5 sell_for_turn 1/1 : bonnie-and-clyde 1/0, carnage-at-the-colosseum 1/0, industrial-assembly 1/1, over-the-edge 1/0
T5 steal_gig 1/1
T7 activate 2/0 : dum-dum-maelstrom-triggerman 2/0
T7 attack 4/2 : 6th-street-recruits 3/1, rockn-rockerboy 4/1
T7 choose_targets 1/1 : 6th-street-recruits 1/1
T7 go_solo 2/0 : v-streetkid 2/0
T7 pass_turn 5/1
T7 play_legend 2/1 : v-streetkid 2/1
T7 play_program 2/0 : bonnie-and-clyde 1/0, carnage-at-the-colosseum 2/0, over-the-edge 2/0
T7 play_unit 2/0 : 6th-street-recruits 2/0, yorinobu-arasaka-steel-dragon 1/0
T7 roll_gig 1/1
T7 sell_for_turn 1/1 : bonnie-and-clyde 1/1, carnage-at-the-colosseum 1/0, over-the-edge 1/0
T7 steal_gig 2/2";

#[test]
fn les_choix_d_une_partie_de_reference_sont_ceux_comptes_a_la_main() {
    let (origin, fingerprint) = games().swap_remove(0);
    let recorded = whole_game::play(origin.clone(), Imposed::NOTHING, BASELINE, false, "", MAX_TURNS).unwrap();
    assert!(
        recorded.fingerprint.starts_with(&fingerprint),
        "la partie comptée à la main"
    );

    let count = counted(&origin, 0);
    let position = &count.position;
    assert!(count.first);
    assert_eq!((position.games, position.wins, position.draws), (1, 1, 0));
    assert_eq!(lines(position), BY_HAND.lines().collect::<Vec<_>>());
    // Tous les tours atteints, ceux de l'adversaire et le dernier compris, sans un choix pour le deck étudié.
    let turns: Vec<(i64, i64, i64)> = position
        .actions
        .iter()
        .map(|one| (one.turn, one.games, one.wins))
        .collect();
    assert_eq!(turns, (0..=9).map(|turn| (turn, 1, 1)).collect::<Vec<_>>());
    let steal = position.actions[7].kinds["steal_gig"].acts;
    let twice_in_one_game = Acts {
        offered: 2,
        chosen: 2,
        games: 1,
        wins: 1,
    };
    assert_eq!(steal, twice_in_one_game);
}

#[test]
fn les_mesures_des_quatre_sieges_sont_celles_lues_dans_les_deux_parties() {
    let games = games();
    let measured = |game: usize, deck| {
        let count = counted(&games[game].0, deck);
        let measures = &count.position.measures;
        // La part des parties gagnées est toute la partie, ou rien.
        let part = |total| if count.position.wins == 1 { total } else { 0 };
        for one in [
            measures.power_played,
            measures.eddies_spent,
            measures.rival_power_defeated,
            measures.gigs_stolen,
        ] {
            assert_eq!(one.in_wins, part(one.total));
        }
        (count.first, count.position.wins, totals(measures))
    };

    // Mantis Blades 2, 6th Street Recruits 6, Rockn' Rockerboy 8, V: Streetkid 6. €$ : 1+1, 1+4, 1+5, 5. Trois vols.
    assert_eq!(measured(0, 0), (true, 1, [22, 18, 0, 3]));
    // V: Corporate Exile 8, seule posée. €$ : 1+2, 1+4, 1, 5 ; les trois {Spend} d'Alt Cunningham n'en paient aucun.
    assert_eq!(measured(0, 1), (false, 0, [8, 14, 0, 0]));
    // Bombus 0, Mandibular 0, Adrenaline Converter 3 (jouée par un effet, sans €$), 6th Street 6, Meredith Stout 5 et 5.
    // €$ : 1, 1+2+1, 1+4, 4, 4. Vols : un, deux, deux.
    assert_eq!(measured(1, 0), (true, 1, [19, 18, 0, 5]));
    // Corpo Security 2, Sandevistan 2, MaxTac 7 et 8, Sandayu Oda 8 ; un Program, sans Power, à 1 €$. €$ : 1+2, 1+3, 1+5,
    // 5+1, 7. Vaincues : Meredith Stout 5, puis Bombus 0 avec son Adrenaline Converter 3, dont l'une par une attaque adverse.
    assert_eq!(measured(1, 1), (false, 0, [27, 26, 8, 3]));
}

/// La même partie, comptée ou non : ses faits et sa fin. Et chaque position écrite tient les sommes de
/// `synthesis.md#sommes` qui la concernent, celles que `Simulation/SynthesisSums` tient d'une campagne.
#[test]
fn compter_ne_change_rien_a_la_partie_et_ses_comptes_tiennent_les_sommes() {
    for (origin, _) in games() {
        let (facts, end) = whole_game::play_unrecorded(&origin, BASELINE, "", MAX_TURNS).unwrap();
        for deck in [0, 1] {
            let (same_facts, same_end, count) =
                whole_game::play_counted(&origin, Imposed::NOTHING, BASELINE, deck, "", MAX_TURNS).unwrap();
            assert_eq!((&same_facts, &same_end), (&facts, &end));
            assert_eq!(count.first, end.first_player == Some(deck));

            sums(&serde_json::to_value(&count.position).unwrap());
            let choices: i64 = count
                .position
                .actions
                .iter()
                .flat_map(|turn| turn.kinds.values())
                .map(|one| one.acts.chosen)
                .sum();
            assert_eq!(
                choices,
                facts.iter().filter(|fact| fact.seat() == deck).count() as i64,
                "un choix par réponse"
            );
        }
    }
}

pub(super) fn sums(position: &Value) {
    let keys: Vec<&String> = position.as_object().unwrap().keys().collect();
    assert_eq!(keys.len(), 6, "{keys:?}");
    let of = |row: &Value, key: &str| row[key].as_i64().unwrap_or_else(|| panic!("{key} : {row}"));
    let rows = |row: &Value, key: &str| row[key].as_array().unwrap().clone();
    let ordered = |rows: &[Value], key: &str| rows.is_sorted_by(|one, next| one[key].as_str() < next[key].as_str());
    assert!(of(position, "wins") + of(position, "draws") <= of(position, "games"));
    let mut before = position.clone();
    for (rank, turn) in (0..).zip(rows(position, "actions")) {
        assert_eq!(of(&turn, "turn"), rank);
        let least = if rank == 0 { of(position, "games") } else { 1 };
        assert!((least..=of(&before, "games")).contains(&of(&turn, "games")));
        assert!(of(&turn, "wins") <= of(&before, "wins"));
        assert!(ordered(&rows(&turn, "kinds"), "kind"));
        for kind in rows(&turn, "kinds") {
            let cards = rows(&kind, "cards");
            assert!(ordered(&cards, "card"));
            for one in cards.iter().chain([&kind]) {
                assert!(of(one, "offered") >= 1 && of(one, "chosen") <= of(one, "offered"));
                assert!(of(one, "offered") <= of(&kind, "offered"));
                assert_eq!(of(one, "games") > 0, of(one, "chosen") > 0);
                assert!(of(one, "wins") <= of(one, "games") && of(one, "games") <= of(&turn, "games"));
            }
            let chosen: i64 = cards.iter().map(|card| of(card, "chosen")).sum();
            assert!(cards.is_empty() || chosen == of(&kind, "chosen"), "{kind}");
        }
        before = turn;
    }
    hand_sums(position);
}

/// Celles d'`openingHand` : `hands` et `shapes` rangent chacun toutes les parties, deux fois ; `presence` se redérive.
fn hand_sums(position: &Value) {
    let of = |row: &Value| ["games", "wins"].map(|key| row[key].as_i64().unwrap());
    let summed = |rows: &[&Value], fates: &[&str]| {
        let all = rows.iter().flat_map(|row| fates.iter().map(|&fate| of(&row[fate])));
        all.fold([0, 0], |sum, one| [sum[0] + one[0], sum[1] + one[1]])
    };
    let rows = |grain: &str| position["openingHand"][grain].as_array().unwrap().clone();
    let cards = |hand: &Value| -> Vec<String> { serde_json::from_value(hand["hand"].clone()).unwrap() };
    for grain in ["hands", "shapes"] {
        let rows = rows(grain);
        for fates in [["kept", "mulliganed"], ["kept", "received"]] {
            assert_eq!(
                summed(&rows.iter().collect::<Vec<_>>(), &fates),
                of(position),
                "{grain} {fates:?}"
            );
        }
    }
    let hands = rows("hands");
    assert!(hands.is_sorted_by_key(&cards));
    let mut held: Vec<String> = hands.iter().flat_map(&cards).collect();
    held.sort_unstable();
    held.dedup();
    let presence = rows("presence");
    let named: Vec<&str> = presence.iter().map(|row| row["card"].as_str().unwrap()).collect();
    assert_eq!(named, held);
    for row in &presence {
        let card = row["card"].as_str().unwrap().to_owned();
        let holding: Vec<&Value> = hands.iter().filter(|hand| cards(hand).contains(&card)).collect();
        for fate in ["kept", "mulliganed", "received"] {
            assert_eq!(summed(&holding, &[fate]), of(&row[fate]), "{card} {fate}");
        }
    }
    let shape = |row: &Value| ["units", "gears", "programs"].map(|kind| row[kind].as_i64().unwrap());
    let shapes = rows("shapes");
    assert!(shapes.is_sorted_by_key(shape) && shapes.iter().all(|row| shape(row).iter().sum::<i64>() == 6));
}

/// Le compteur du siège 0, un pas à la fois, sur l'origine de la première partie : une carte y est où qu'elle soit.
struct Seen {
    counter: Counter,
    state: GameState,
}

impl Seen {
    fn new() -> Seen {
        Seen {
            counter: Counter::of(0).unwrap(),
            state: games().swap_remove(0).0,
        }
    }

    /// L'identité d'un exemplaire de cette carte chez ce siège.
    fn id(&self, seat: usize, card: &str) -> String {
        let mut cards = targets::all_cards(&self.state.seats[seat]);
        cards.find(|one| one.card.slug() == card).unwrap().id.clone()
    }

    fn resolved(&mut self, seat: i64, verb: &str, body: InstructionBody) -> [i64; 4] {
        let step = StepTaken {
            step: ImposedStep::Effect(EffectStep::ResolveInstruction),
            seat: Some(seat),
            state: self.state.clone(),
            revealed: Revealed::InstructionResolved {
                effect: 1,
                at: "effects.0".to_owned(),
                verb: verb.to_owned(),
                done: true,
                body,
            },
            draws: Vec::new(),
            skipped: Vec::new(),
        };
        self.counter.stepped(&step).unwrap();

        let Measured {
            power_played,
            eddies_spent,
            rival_power_defeated,
            gigs_stolen,
            ..
        } = self.counter.measured;
        [power_played, eddies_spent, rival_power_defeated, gigs_stolen]
    }

    fn defeated(&mut self, card: &str, from: ZoneKind, gears: &[&str]) -> [i64; 4] {
        let piece = InstructionDefeated {
            card: card.to_owned(),
            from,
            zone: "trash",
            gears: gears.iter().map(|&gear| gear.to_owned()).collect(),
            seat: i64::from(card.starts_with("s1")),
        };
        let body = InstructionBody::Defeated {
            defeated: vec![piece],
            pending: 0,
            replaced: Vec::new(),
        };

        // Quel que soit le siège dont l'effet vainc.
        self.resolved(1, "defeat", body)
    }
}

#[test]
fn une_legend_n_est_une_unit_vaincue_qu_au_field_et_un_gear_seul_ne_compte_pas() {
    let mut seen = Seen::new();
    let (legend, gear) = (seen.id(1, "v-corporate-exile"), seen.id(1, "tetratronic-rippler"));
    let own = seen.id(0, "rockn-rockerboy");

    assert_eq!(seen.defeated(&legend, ZoneKind::Legends, &[&gear]), [0; 4], "4.2.1");
    assert_eq!(seen.defeated(&gear, ZoneKind::Field, &[]), [0; 4]);
    assert_eq!(seen.defeated(&own, ZoneKind::Field, &[]), [0; 4], "la sienne");
    let gear_power = CardBook::shared()
        .unwrap()
        .card_of("tetratronic-rippler")
        .unwrap()
        .printed
        .power
        .unwrap();
    assert!(gear_power > 0);
    assert_eq!(
        seen.defeated(&legend, ZoneKind::Field, &[&gear]),
        [0, 0, 8 + gear_power, 0],
        "11.6.3"
    );
}

#[test]
fn une_carte_jouee_par_un_effet_compte_sa_power_et_ce_qu_elle_a_coute() {
    let mut seen = Seen::new();
    let unit = seen.id(0, "6th-street-recruits");
    let played = |eddies| InstructionBody::Played {
        cards: vec![unit.clone()],
        holder: None,
        eddies,
    };

    assert_eq!(
        seen.resolved(1, "play", played(4)),
        [0; 4],
        "l'effet de l'adversaire joue pour lui"
    );
    assert_eq!(seen.resolved(0, "play", played(0)), [6, 0, 0, 0], "for free");
    assert_eq!(seen.resolved(0, "play", played(4)), [12, 4, 0, 0]);
    let program = InstructionBody::Played {
        cards: vec!["s0-m99".to_owned()],
        holder: None,
        eddies: 3,
    };
    assert_eq!(
        seen.resolved(0, "play", program),
        [12, 7, 0, 0],
        "un Program tenu hors de toute zone (4.14.2)"
    );
}

/// « You may pay 2 €$ » d'El Sombrerón, « you may pay 1 €$ » de Jackie Welles: Mama's Favorite (ADR 0905).
#[test]
fn les_eddies_payes_pendant_un_effet_comptent() {
    let mut seen = Seen::new();
    let paid = |paid, spent: Option<&[&str]>| InstructionBody::Paid {
        paid,
        spent: spent.map(|cards| cards.iter().map(|&card| card.to_owned()).collect()),
        pending: spent.map(|_| 0),
    };

    assert_eq!(
        seen.resolved(1, "pay", paid(2, Some(&["s1-m01", "s1-m02"]))),
        [0; 4],
        "l'adversaire paie"
    );
    assert_eq!(
        seen.resolved(0, "pay", paid(2, Some(&["s0-m01", "s0-m02"]))),
        [0, 2, 0, 0]
    );
    assert_eq!(seen.resolved(0, "pay", paid(1, Some(&["s0-m03"]))), [0, 3, 0, 0]);
    assert_eq!(
        seen.resolved(0, "pay", paid(0, None)),
        [0, 3, 0, 0],
        "en entier ou pas du tout (11.1.2)"
    );
}

#[test]
fn un_vol_par_un_effet_compte_un_echange_non() {
    let mut seen = Seen::new();
    let gig = InstructionGig {
        die: "s1-d6".to_owned(),
        owner: 1,
        from: "s1-gig".to_owned(),
        to: "s0-gig".to_owned(),
        before: 5,
        after: 5,
    };
    let gigs = || InstructionBody::Gigs {
        gigs: Some(vec![gig.clone()]),
        pending: None,
        replaced: Vec::new(),
    };

    assert_eq!(seen.resolved(0, "swap", gigs()), [0; 4], "6.7.2");
    assert_eq!(seen.resolved(1, "steal", gigs()), [0; 4], "l'adversaire vole");
    assert_eq!(seen.resolved(0, "steal", gigs()), [0, 0, 0, 1]);
}

/// « {Quick} 1 €$, {Spend} » de Dum Dum : deux cartes tournées, dont une seule paie.
#[test]
fn la_carte_tournee_par_spend_ne_paie_pas() {
    let mut seen = Seen::new();
    let dum_dum = seen.id(0, "dum-dum-maelstrom-triggerman");
    let answer = |kind, option, designates: &[&str]| {
        Fact::new(0, kind, option, designates.iter().map(|&one| one.to_owned()).collect()).unwrap()
    };
    let activate = answer(RequestKind::MainPhase, ActionKind::Activate, &[&dum_dum, "l1"]);
    let paid = ["s0-m01".to_owned(), dum_dum.clone()];
    seen.counter.answered(&activate, &paid, &seen.state).unwrap();
    assert_eq!(seen.counter.measured.eddies_spent, 1);

    let call = answer(RequestKind::MainPhase, ActionKind::CallLegend, &[&dum_dum]);
    seen.counter.answered(&call, &paid[1..], &seen.state).unwrap();
    assert_eq!(
        seen.counter.measured.eddies_spent, 2,
        "une Legend paie son propre appel (ADR 0695)"
    );

    // Jamais choisis dans ces 81 parties : {Go Solo}, où la Legend se paie aussi elle-même, et les gestes de react.
    let streetkid = seen.id(0, "v-streetkid");
    let solo = answer(RequestKind::MainPhase, ActionKind::GoSolo, &[&streetkid]);
    let paid = ["s0-m01".to_owned(), "s0-m02".to_owned(), streetkid.clone()];
    seen.counter.answered(&solo, &paid, &seen.state).unwrap();
    assert_eq!(
        (seen.counter.measured.eddies_spent, seen.counter.measured.power_played),
        (5, 6)
    );
    let react = answer(RequestKind::React, ActionKind::ReactCallLegend, &[&dum_dum]);
    seen.counter.answered(&react, &paid[..2], &seen.state).unwrap();
    assert_eq!(
        (seen.counter.measured.eddies_spent, seen.counter.measured.power_played),
        (7, 6)
    );
}

#[test]
fn l_ordre_des_effets_et_des_remplacements_nomme_la_source_de_chacun() {
    let mut seen = Seen::new();
    let effect = |id, card: &str| EffectInstance {
        id,
        controller: 0,
        source: EffectSource {
            id: "s0-m01".to_owned(),
            card: card.to_owned(),
            owner: 0,
            seat: Some(0),
            zone: None,
            face_up: true,
            power: None,
        },
        line: 0,
        trigger: None,
        node: None,
        bound: Vec::new(),
        thief: None,
    };
    seen.state.effects.pending = vec![
        effect(4, "mantis-blades"),
        effect(7, "over-the-edge"),
        effect(9, "mantis-blades"),
    ];
    let mark = |card: String| ReplacedMark {
        card,
        line: 0,
        verb: ReplacedVerb::Defeat,
        cards: Vec::new(),
        dice: Vec::new(),
        applied: None,
        fight: None,
    };
    seen.state.effects.replaced = vec![mark(seen.id(0, "v-streetkid")), mark(seen.id(0, "mantis-blades"))];
    for (kind, option, designated) in [
        (
            RequestKind::OrderEffects,
            ActionKind::ResolveEffect,
            &["e4", "e7", "e9"][..],
        ),
        (
            RequestKind::OrderReplacements,
            ActionKind::ApplyReplacement,
            &["r0", "r1"],
        ),
    ] {
        let actions = designated
            .iter()
            .map(|&one| LegalAction::new(option, vec![one.to_owned()]).unwrap())
            .collect();
        let offer = Offer::new(PendingRequest { seat: 0, kind }, actions, None).unwrap();
        let last = offer.actions().last().unwrap().id().to_owned();
        seen.counter
            .choosing(&seen.state, &offer, &PolicyAnswer::only_legal_action(&last))
            .unwrap();
    }

    seen.state.result = Some(GameResult {
        winner: None,
        cause: GameEnd::Overtime,
    });
    seen.state.first_player = Some(1);
    let count = seen.counter.settled(&seen.state).unwrap();
    assert_eq!(count.position.opening_hand, None, "aucune main n'y a été distribuée");
    // Deux effets de la même carte : elle est offerte une fois par choix.
    let expected = [
        "T0 apply_replacement 1/1 : mantis-blades 1/1, v-streetkid 1/0",
        "T0 resolve_effect 1/1 : mantis-blades 1/1, over-the-edge 1/0",
    ];
    assert_eq!(lines(&count.position), expected);
    // Une égalité (1.13.1) n'est ni une victoire ni une défaite.
    let PositionCount { games, wins, draws, .. } = count.position;
    assert_eq!((count.first, games, wins, draws), (false, 1, 0, 1));
}

#[test]
fn une_partie_sans_fin_n_a_pas_de_comptes() {
    let seen = Seen::new();
    assert!(seen.counter.settled(&seen.state).is_err());
}

/// Une réponse imposée est jouée sans être un choix (`synthesis.md#actions`) : la graine 47, où `ola_rry` commence et garde
/// sa main d'elle-même, rejouée en le lui imposant. Seules ses lignes du tour 0 s'en vont.
#[test]
fn une_reponse_imposee_n_est_pas_un_choix() {
    let (origin, _) = games().swap_remove(0);
    let free = counted(&origin, 0);
    let imposing = |hands, first| {
        let imposed = Imposed { hands, first };
        whole_game::play_counted(&origin, imposed, BASELINE, 0, "", MAX_TURNS)
            .unwrap()
            .2
    };
    let without = |gone: &[&str]| -> Vec<String> {
        let kept = BY_HAND
            .lines()
            .filter(|line| !gone.iter().any(|one| line.contains(one)));
        kept.map(str::to_owned).collect()
    };
    let keep = Some(OpeningHand::Keep);

    let all = imposing([keep, keep], Some(0));
    assert_eq!(lines(&all.position), without(&["T0 "]));
    assert_eq!(all.position.actions[0].games, 1, "le tour 0 est atteint quand même");
    assert_eq!((all.first, &all.position.measures), (true, &free.position.measures));
    let hand = &free.position.opening_hand;
    assert!(
        hand.is_some() && all.position.opening_hand == *hand,
        "gardée de force ou non"
    );
    sums(&serde_json::to_value(&all.position).unwrap());

    let hand = imposing([keep, None], None);
    assert_eq!(lines(&hand.position), without(&["keep_hand", "use_mulligan"]));
    let rival = imposing([None, keep], None);
    assert_eq!(rival, free, "ce qui est imposé à l'adversaire ne touche pas ses choix");

    let changed = imposing([Some(OpeningHand::Mulligan), None], Some(1));
    assert!(!changed.first);
    assert!(changed.position.actions[0].kinds.is_empty(), "le mulligan non plus");
}
