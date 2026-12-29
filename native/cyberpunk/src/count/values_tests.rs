//! Les values prises de tours joués depuis une position déclarée : le moteur sert chaque offre et chaque pas, le test ne
//! donne que les réponses. Chaque attendu est le total que les règles et le texte des cartes donnent, écrit à côté.

use serde_json::{Value, json};

use super::tests::{BASELINE, games};
use super::*;
use crate::chance::Chance;
use crate::referee::{Advanced, Referee};
use crate::setup::{Imposed, OpeningHand};
use crate::turn::power;
use crate::whole_game::{self, MAX_TURNS};

/// Une carte prête, face visible ; `s0-…` ou `s1-…` dit son siège.
pub(super) fn card(id: &str, slug: &str) -> Value {
    json!({"id": id, "card": slug, "owner": i64::from(id.starts_with("s1")), "faceUp": true, "state": "ready",
        "lag": false, "equippedTo": null})
}

/// La même, dans une main ou un deck : ni face ni orientation.
pub(super) fn hidden(id: &str, slug: &str) -> Value {
    json!({"id": id, "card": slug, "owner": i64::from(id.starts_with("s1")), "faceUp": false, "state": null,
        "lag": false, "equippedTo": null})
}

pub(super) fn with(mut card: Value, key: &str, value: Value) -> Value {
    card[key] = value;

    card
}

pub(super) fn spent(card: Value) -> Value {
    with(card, "state", json!("spent"))
}

pub(super) fn face_down(card: Value) -> Value {
    with(card, "faceUp", json!(false))
}

pub(super) fn eddies(seat: i64, count: usize) -> Vec<Value> {
    (0..count)
        .map(|rank| face_down(card(&format!("s{seat}-e{rank}"), "floor-it")))
        .collect()
}

pub(super) fn gig(owner: i64, shape: &str, value: i64) -> Value {
    json!({"owner": owner, "shape": shape, "value": value})
}

/// Un siège : les zones données, les autres vides, son deck de six Units sans texte.
pub(super) fn seat(seat: i64, zones: Value) -> Value {
    let deck: Vec<Value> = (0..6)
        .map(|rank| hidden(&format!("s{seat}-d{rank}"), "emergency-atlus"))
        .collect();
    let mut all = json!({"hand": [], "deck": deck, "field": [], "legends": [], "eddies": [], "trash": [], "fixer": [],
        "gig": [], "removed": []});
    for (zone, cards) in zones.as_object().unwrap() {
        all[zone] = cards.clone();
    }

    json!({"seat": seat, "zones": all, "soldThisTurn": null, "calledThisTurn": null})
}

/// Une partie au tour 3, dans la Main Phase du siège 0, qui a joué premier.
struct Table {
    referee: Referee,
    state: Option<GameState>,
    values: Values,
}

impl Table {
    fn new(zero: Value, one: Value) -> Table {
        Table::at(3, zero, one)
    }

    /// La même, à un autre tour du siège 0.
    fn at(turn: i64, zero: Value, one: Value) -> Table {
        let state = json!({"seed": 7, "randomDraws": {"chooser": 0, "decks": [0, 0], "dice": 0}, "turn": turn, "firstPlayer": 0,
            "activeSeat": 0, "phase": "main", "seats": [seat(0, zero), seat(1, one)],
            "request": {"seat": 0, "kind": "main_phase"}, "attack": null, "emptyFixerTurns": 0, "overtime": false,
            "result": null, "phaseStep": null, "effects": {"sequence": 0, "pending": [], "resolving": null, "lasting": [],
            "delayed": [], "oncePerTurn": [], "resolver": null, "replaced": [], "suspended": null}});
        let state: GameState = serde_json::from_value(state).unwrap();

        Table {
            referee: Referee::new(Chance::for_game(state.seed, None).unwrap()),
            values: Values::of(&state).unwrap(),
            state: Some(state),
        }
    }

    /// La boucle de `whole_game`, les réponses données : chacune doit être dans l'offre du moteur.
    fn play(&mut self, answers: &[&str]) -> &mut Table {
        for answer in answers {
            let state = self.state.take().unwrap();
            let offer = self.referee.offer(&state).unwrap().unwrap();
            let offered: Vec<&str> = offer.actions().iter().map(LegalAction::id).collect();
            assert!(offered.contains(answer), "{answer} n'est pas dans {offered:?}");
            self.values
                .choosing(&state, &offer, &PolicyAnswer::only_legal_action(answer))
                .unwrap();
            let given = self.referee.answer_owned(state, offer.request().seat, answer).unwrap();
            self.values
                .answered(&given.fact.unwrap(), &given.paid, &given.state)
                .unwrap();
            self.settle(given.state);
        }

        self
    }

    /// L'offre ne dépend pas du relevé : sans cible, elle ne porte aucune attaque.
    fn offers_no_attack(&mut self) -> &mut Table {
        let offer = self.referee.offer(self.state.as_ref().unwrap()).unwrap().unwrap();
        assert!(offer.actions().iter().all(|one| one.kind() != ActionKind::Attack));

        self
    }

    /// Une Legend du siège 0 tournée hors de tout effet, d'une réponse à l'autre.
    fn turn_legend(&mut self, rank: usize, up: bool) {
        self.state.as_mut().unwrap().seats[0].zones.legends[rank].face_up = up;
    }

    fn settle(&mut self, mut state: GameState) {
        loop {
            match self.referee.advance_owned(state).unwrap() {
                Advanced::Taken(step) => {
                    self.values.stepped(&step).unwrap();
                    state = step.state;
                }
                Advanced::Rest(rest) => {
                    self.state = Some(rest);
                    return;
                }
            }
        }
    }

    /// Les six relevés pris au tour qui vient de finir : €$, cartes reçues, main, Power, Gigs, Gigs en jeu.
    fn read(&self, seat: usize, own: bool) -> [i64; 6] {
        let values = &self.values.seats[seat].values;
        let turns = if own {
            &values.own_turn_end
        } else {
            &values.rival_turn_end
        };
        let row = turns.last_key_value().expect("un tour fini").1;

        [
            row.eddies,
            row.cards_received,
            row.hand_size,
            row.attack_power,
            row.gigs,
            row.gigs_in_play,
        ]
        .map(|one| {
            assert_eq!(one.squares, one.sum * one.sum);
            one.sum
        })
    }

    /// La Power du joueur dont le tour vient de finir, celle de l'autre étant nulle.
    fn power(&self) -> i64 {
        assert_eq!(self.read(1, false)[3], 0, "on n'attaque que pendant son tour (9.2)");
        self.read(0, true)[3]
    }
}

impl Table {
    /// Au tour qui vient de finir, celui de `seat` : sa Power, ses Units qui ont pu attaquer, et les Gigs qu'elles peuvent voler. L'autre
    /// siège n'en a aucune.
    fn field(&self, seat: usize) -> [i64; 3] {
        let last = |seat: usize, own: bool| {
            let values = &self.values.seats[seat].values;
            let turns = if own {
                &values.own_turn_end
            } else {
                &values.rival_turn_end
            };
            let row = turns.last_key_value().expect("un tour fini").1;
            let field = row.field.expect("toujours relevé");

            [row.attack_power, field.attack_units, field.possible_steals].map(|one| {
                assert_eq!(one.squares, one.sum * one.sum);
                one.sum
            })
        };
        assert_eq!(last(1 - seat, false), [0; 3], "on n'attaque que pendant son tour (9.2)");

        last(seat, true)
    }
}

/// Le rival a un Gig : il y a toujours quelque chose à attaquer (9.3.2.2).
fn rival() -> Value {
    json!({"gig": [gig(1, "d6", 3)]})
}

#[test]
fn une_unit_compte_si_elle_a_pu_attaquer_qu_elle_l_ait_fait_ou_non() {
    let field = json!([card("s0-old", "emergency-atlus")]);
    let zero = json!({"field": field, "hand": [hidden("s0-new", "emergency-atlus")], "eddies": eddies(0, 3)});
    let mut table = Table::new(zero, rival());
    table.play(&["play_unit:s0-new", "pass_turn"]);
    assert_eq!(table.power(), 4, "celle entrée ce tour a Lag (4.7)");
}

#[test]
fn une_unit_que_quelque_chose_empeche_d_attaquer_ne_compte_pas() {
    let field = json!([card("s0-a", "corpo-security"), spent(card("s0-b", "emergency-atlus"))]);
    let mut table = Table::new(json!({"field": field}), rival());
    assert_eq!(
        table.play(&["pass_turn"]).power(),
        0,
        "« can't attack », et une Unit dépensée"
    );
}

/// L'exemple de Raulnet (fiche E17/2.10) : trois Units de Power 2 ont moins de Power qu'une de Power 9, et volent trois Gigs quand elle
/// en vole un (9.20.1.2).
#[test]
fn plus_d_units_et_moins_de_power_volent_plus() {
    let three = ["s0-a", "s0-b", "s0-c"].map(|id| card(id, "augmented-negotiators"));
    let mut table = Table::new(json!({"field": three}), json!({"field": [card("s1-a", "minotaur")]}));

    assert_eq!(table.play(&["pass_turn"]).field(0), [6, 3, 3]);
    assert_eq!(table.play(&["pass_turn"]).field(1), [9, 1, 1]);
}

/// Power 0 : une Unit, aucun vol (9.20.1.1) ; Power 10 : deux vols (9.20.1.2). Sous Lag, ou sous « can't attack » : ni l'une ni l'autre,
/// comme pour la Power.
#[test]
fn les_vols_possibles_suivent_la_power_de_chaque_unit_qui_peut_attaquer() {
    let field = |units: Value| {
        let mut table = Table::new(json!({"field": units}), rival());
        table.play(&["pass_turn"]).field(0)
    };
    let lagging = |id: &str| with(card(id, "animals-wrecker"), "lag", json!(true));

    assert_eq!(field(json!([card("s0-a", "secondhand-bombus")])), [0, 1, 0]);
    assert_eq!(field(json!([card("s0-a", "minotaur")])), [9, 1, 1]);
    assert_eq!(field(json!([card("s0-a", "animals-wrecker")])), [10, 1, 2]);
    assert_eq!(
        field(json!([lagging("s0-a"), card("s0-b", "emergency-atlus")])),
        [4, 1, 1]
    );
    assert_eq!(field(json!([lagging("s0-a"), card("s0-b", "corpo-security")])), [0; 3]);
}

/// La dernière Power de l'Unit, bonus du tour compris, comme `attackPower` : 6 et 4 volent un Gig chacune, 14 et 4 en volent trois.
/// Partie du field après son attaque, une Unit compte toujours.
#[test]
fn les_vols_possibles_se_lisent_sur_la_power_du_releve() {
    let gears = |count: usize| -> Vec<Value> {
        let mut field = vec![card("s0-a", "6th-street-recruits"), card("s0-b", "emergency-atlus")];
        field.extend((0..count).map(|rank| {
            with(
                card(&format!("s0-g{rank}"), "satori-sword-of-saburo"),
                "equippedTo",
                json!("s0-a"),
            )
        }));
        field
    };
    let field = |count| {
        Table::new(json!({"field": gears(count)}), rival())
            .play(&["pass_turn"])
            .field(0)
    };

    assert_eq!(field(0), [10, 2, 2]);
    assert_eq!(field(1), [12, 2, 2]);
    assert_eq!(field(2), [14, 2, 3]);
}

/// Rien à attaquer (9.3.2) : l'offre ne porte aucune attaque, et la Power est la même (ADR 0910, point 15). Une carte
/// qui n'attaque qu'un genre de cible compte de même.
#[test]
fn une_unit_sans_cible_compte() {
    let ordinary = json!({"field": [card("s0-a", "emergency-atlus")]});
    let mut table = Table::new(ordinary, json!({}));
    assert_eq!(table.offers_no_attack().play(&["pass_turn"]).power(), 4);

    // « This Unit can only attack rival Units », et le rival n'a qu'un Gig.
    let limited = json!({"field": [card("s0-a", "ruthless-lowlife")]});
    let mut table = Table::new(limited, rival());
    assert_eq!(table.offers_no_attack().play(&["pass_turn"]).power(), 4);

    // « This Unit can attack rival Units the turn it's played ».
    let played = json!({"hand": [hidden("s0-a", "sandayu-oda-hanako-s-guardian")], "eddies": eddies(0, 7)});
    let mut table = Table::new(played, rival());
    table.play(&["play_unit:s0-a"]).offers_no_attack();
    assert_eq!(table.play(&["pass_turn"]).power(), 8);
}

/// Le premier tour de la partie : l'adversaire n'a ni Gig ni Unit.
#[test]
fn au_premier_tour_adrenaline_et_go_solo_comptent_et_pas_une_unit_ordinaire() {
    let hand = |slug: &str| json!({"hand": [hidden("s0-n", slug)], "eddies": eddies(0, 5)});
    let solo = json!({"legends": [card("s0-v", "v-streetkid")], "eddies": eddies(0, 5)});
    for (zero, play, power) in [
        (hand("riding-nomad"), "play_unit:s0-n", 4),
        (solo, "go_solo:s0-v", 6),
        (hand("emergency-atlus"), "play_unit:s0-n", 0),
    ] {
        let mut table = Table::at(1, zero, json!({}));
        table.play(&[play]).offers_no_attack();
        assert_eq!(table.play(&["pass_turn"]).power(), power, "{play}");
    }
}

/// « Friendly ARASAKA Units have +1 power while attacking » : qu'elle attaque, qu'elle n'attaque pas ou qu'elle n'ait
/// aucune cible (ADR 0910, point 17).
#[test]
fn un_bonus_pendant_l_attaque_compte_pour_toute_unit_qui_peut_attaquer() {
    let saburo = |slug: &str| {
        json!({"field": [card("s0-a", slug)],
            "legends": [card("s0-saburo", "saburo-arasaka-stubborn-patriarch")]})
    };
    let attack = ["attack:s0-a,s1-gig", "end_react_step", "steal_gig:s1-d6", "pass_turn"];
    for (slug, power) in [("field-operator", 2 + 1), ("emergency-atlus", 4)] {
        for (one, answers) in [
            (rival(), &attack[..]),
            (rival(), &attack[3..]),
            (json!({}), &attack[3..]),
        ] {
            let mut table = Table::new(saburo(slug), one);
            assert_eq!(table.play(answers).power(), power, "{slug}, {answers:?}");
        }
    }

    // Vaincue en attaquant une Unit de 9, elle garde la même.
    let mut table = Table::new(
        saburo("field-operator"),
        json!({"field": [spent(card("s1-m", "minotaur"))]}),
    );
    table.play(&["attack:s0-a,s1-m", "end_react_step", "pass_turn"]);
    assert_eq!(table.power(), 2 + 1);

    // Une Unit que rien ne laisse attaquer ne reçoit rien.
    let mut table = Table::new(
        json!({"hand": [hidden("s0-a", "field-operator")], "eddies": eddies(0, 3),
            "legends": [card("s0-saburo", "saburo-arasaka-stubborn-patriarch")]}),
        rival(),
    );
    assert_eq!(table.play(&["play_unit:s0-a", "pass_turn"]).power(), 0);
}

/// « Other friendly Units have +2 power while attacking » : 14 pour Saul, 4 + 2 pour l'autre.
#[test]
fn saul_ne_se_donne_pas_son_bonus() {
    let field = json!([
        card("s0-saul", "saul-bright-stormrider"),
        card("s0-a", "emergency-atlus")
    ]);
    let mut table = Table::new(json!({"field": field}), json!({}));
    assert_eq!(table.play(&["pass_turn"]).power(), 14 + 6);
}

#[test]
fn adrenaline_et_go_solo_comptent_ce_tour_sauf_face_a_maxtac_suppression_team() {
    let nomad = json!({"hand": [hidden("s0-n", "riding-nomad")], "eddies": eddies(0, 5)});
    let solo = json!({"legends": [card("s0-v", "v-streetkid")], "eddies": eddies(0, 5)});
    let maxtac = json!({"gig": [gig(1, "d6", 3)], "field": [card("s1-m", "maxtac-suppression-team")]});
    for (zero, play, power) in [(nomad, "play_unit:s0-n", 4), (solo, "go_solo:s0-v", 6)] {
        let mut table = Table::new(zero.clone(), rival());
        assert_eq!(table.play(&[play, "pass_turn"]).power(), power, "{play}");
        let mut table = Table::new(zero, maxtac.clone());
        assert_eq!(table.play(&[play, "pass_turn"]).power(), 0, "{play}, interdite");
    }
}

/// Dexter DeShawn donne +2 à une Unit de 4 ; Wakako Okada, appelée en réaction, lui en retire 2 (ADR 0910, point 14).
#[test]
fn la_power_est_la_somme_des_bonus_et_des_malus_du_tour() {
    let table = || {
        let dexter = face_down(card("s0-dexter", "dexter-deshawn-off-the-grid"));
        let wakako = face_down(card("s1-wakako", "wakako-okada-peace-and-harmony"));
        let zero = json!({"field": [card("s0-a", "emergency-atlus")], "legends": [dexter], "eddies": eddies(0, 1)});
        let one = json!({"gig": [gig(1, "d6", 3)], "legends": [wakako], "eddies": eddies(1, 1)});
        let mut table = Table::new(zero, one);
        table.play(&["call_legend:s0-dexter", "choose_option:o0", "choose_targets:s0-a"]);
        table
    };
    assert_eq!(table().play(&["pass_turn"]).power(), 6);

    let mut answered = table();
    answered.play(&["attack:s0-a,s1-gig", "react_call_legend:s1-wakako", "choose_option:o0"]);
    answered.play(&["choose_targets:s0-a", "end_react_step", "steal_gig:s1-d6", "pass_turn"]);
    assert_eq!(answered.power(), 4, "4 + 2 − 2");
    // Un €$ payé pendant le tour adverse a pu payer, comme celui de la Legend qui reste prête.
    assert_eq!(answered.read(1, false), [2, 0, 0, 0, 0, 1]);
}

/// Une Unit de 4 et son Gear de 2, +2 ce tour, vaincue en attaquant une Unit de 9 : ce qu'elle avait en quittant le field.
#[test]
fn une_unit_partie_garde_la_power_qu_elle_avait_en_partant() {
    let dexter = face_down(card("s0-dexter", "dexter-deshawn-off-the-grid"));
    let gear = with(card("s0-g", "sandevistan"), "equippedTo", json!("s0-a"));
    let zero = json!({"field": [card("s0-a", "emergency-atlus"), gear], "legends": [dexter], "eddies": eddies(0, 1)});
    let mut table = Table::new(zero, json!({"field": [spent(card("s1-m", "minotaur"))]}));
    table.play(&["call_legend:s0-dexter", "choose_option:o0", "choose_targets:s0-a"]);
    table.play(&["attack:s0-a,s1-m", "end_react_step", "pass_turn"]);
    assert!(table.state.as_ref().unwrap().seats[0].zones.field.is_empty());
    assert_eq!(table.power(), 8);
}

/// « This Unit has +2 power while fighting a Legend » (Meredith Stout, 5) tient à l'Unit combattue, pas à l'attaque : il ne
/// compte ni quand elle gagne contre une Power de 6, ni quand elle tombe avec une de 7.
#[test]
fn un_bonus_pendant_le_combat_ne_compte_pas() {
    for (legend, survives) in [("v-streetkid", true), ("goro-takemura-hands-unclean", false)] {
        let field = json!([card("s0-a", "meredith-stout-stone-cold-corpo")]);
        let mut table = Table::new(json!({"field": field}), json!({"field": [spent(card("s1-l", legend))]}));
        table.play(&["attack:s0-a,s1-l", "end_react_step", "pass_turn"]);
        assert_eq!(!table.state.as_ref().unwrap().seats[0].zones.field.is_empty(), survives);
        assert_eq!(table.power(), 5, "{legend}");
    }
}

/// Goro (4, ARASAKA) et ses Legends : « {Attack} If all friendly Legends are face-up, this Unit has +5 power this turn ».
fn goro(legends: Value) -> Table {
    Table::new(
        json!({"field": [card("s0-a", "goro-takemura-losing-his-way")], "legends": legends}),
        rival(),
    )
}

const STEALS: [&str; 3] = ["attack:s0-a,s1-gig", "end_react_step", "steal_gig:s1-d6"];

/// ADR 0910, point 19 : le bonus que son {Attack} lui donnerait compte sans qu'elle attaque, sa condition lue du moment.
#[test]
fn un_bonus_declenche_par_l_attaque_compte_sans_attaquer_si_sa_condition_tient() {
    let up = |id: &str| card(id, "dexter-deshawn-off-the-grid");
    for (legends, power, why) in [
        (json!([up("s0-l"), up("s0-m")]), 4 + 5, "toutes face visible"),
        (json!([up("s0-l"), face_down(up("s0-m"))]), 4, "une face cachée"),
        (json!([]), 4, "aucune Legend (FAQ A106)"),
        (
            json!([card("s0-l", "saburo-arasaka-stubborn-patriarch")]),
            4 + 5 + 1,
            "et le « while attacking » de Saburo",
        ),
    ] {
        assert_eq!(goro(legends).play(&["pass_turn"]).power(), power, "{why}");
    }

    // Il entre ce tour : rien ne le laisse attaquer.
    let hand = json!([hidden("s0-a", "goro-takemura-losing-his-way")]);
    let zero = json!({"hand": hand, "legends": [up("s0-l")], "eddies": eddies(0, 4)});
    assert_eq!(
        Table::new(zero, rival()).play(&["play_unit:s0-a", "pass_turn"]).power(),
        0
    );

    // Relue jusqu'à la fin du tour : tournée après la demande où il a pu attaquer, une Legend le change dans les deux sens.
    for (last_up, power) in [(false, 4), (true, 9)] {
        let legends = json!([up("s0-l"), with(up("s0-m"), "faceUp", json!(!last_up))]);
        let zero = json!({"field": [card("s0-a", "goro-takemura-losing-his-way")], "legends": legends,
            "hand": [hidden("s0-new", "emergency-atlus")], "eddies": eddies(0, 3)});
        let mut table = Table::new(zero, rival());
        table.play(&["play_unit:s0-new"]).turn_legend(1, last_up);
        assert_eq!(table.play(&["pass_turn"]).power(), power);
    }
}

/// ADR 0910, point 20 : attaquer ne fige rien. La Power du jeu, elle, garde le bonus reçu (FAQ A104) et ne prend pas après
/// coup celui qui a été refusé (FAQ A103).
#[test]
fn un_bonus_declenche_par_l_attaque_suit_sa_condition_apres_l_attaque() {
    for (attacked_up, then_up, value, game) in [
        (true, true, 9, 9),
        (true, false, 4, 9),
        (false, true, 9, 4),
        (false, false, 4, 4),
    ] {
        let legend = card("s0-l", "dexter-deshawn-off-the-grid");
        let mut table = goro(json!([with(legend, "faceUp", json!(attacked_up))]));
        table.play(&STEALS).turn_legend(0, then_up);
        assert_eq!(power::of(table.state.as_ref().unwrap(), "s0-a").unwrap(), game);
        let what = format!("{attacked_up} puis {then_up}");
        assert_eq!(table.play(&["pass_turn"]).power(), value, "{what}");
    }
}

/// La suite que Raulnet a écrite : 4, puis 4 + 5 = 9, puis 9 − 2 = 7 quand Wakako réagit à l'attaque, puis 7 − 5 = 2 quand
/// la Legend part sous le deck. La dernière Legend : sans aucune, la condition ne tient plus (FAQ A106).
#[test]
fn la_power_de_goro_s_additionne_au_fur_et_a_mesure() {
    let table = |up: bool| {
        let legend = with(card("s0-l", "dexter-deshawn-off-the-grid"), "faceUp", json!(up));
        let wakako = face_down(card("s1-wakako", "wakako-okada-peace-and-harmony"));
        Table::new(
            json!({"field": [card("s0-a", "goro-takemura-losing-his-way")], "legends": [legend]}),
            json!({"gig": [gig(1, "d6", 3)], "legends": [wakako], "eddies": eddies(1, 1)}),
        )
    };
    let attacked = || {
        let mut table = table(true);
        table.play(&["attack:s0-a,s1-gig", "react_call_legend:s1-wakako", "choose_option:o0"]);
        table.play(&["choose_targets:s0-a", "end_react_step", "steal_gig:s1-d6"]);
        table
    };
    assert_eq!(table(false).play(&["pass_turn"]).power(), 4);
    assert_eq!(table(true).play(&["pass_turn"]).power(), 4 + 5);
    assert_eq!(attacked().play(&["pass_turn"]).power(), 4 + 5 - 2);

    let mut left = attacked();
    let zones = &mut left.state.as_mut().unwrap().seats[0].zones;
    let mut legend = zones.legends.remove(0);
    (legend.face_up, legend.state) = (false, None);
    zones.deck.push(legend);
    assert_eq!(
        power::of(left.state.as_ref().unwrap(), "s0-a").unwrap(),
        7,
        "la Power du jeu"
    );
    assert_eq!(left.play(&["pass_turn"]).power(), 4 + 5 - 2 - 5);
}

/// « {Attack} Give this Unit +2 power this turn for each friendly Gig with an even value. »
#[test]
fn un_bonus_declenche_par_l_attaque_compte_ce_que_l_etat_compte() {
    let table = |gigs: Value| {
        let field = json!([card("s0-a", "jackie-welles-ride-or-die-choom")]);
        Table::new(json!({"field": field, "gig": gigs}), json!({"gig": [gig(1, "d6", 4)]}))
    };
    let printed = table(json!([gig(0, "d4", 1)])).play(&["pass_turn"]).power();
    let two = json!([gig(0, "d4", 2), gig(0, "d6", 6), gig(0, "d8", 3)]);
    assert_eq!(table(two).play(&["pass_turn"]).power(), printed + 4);

    // Un Gig pair volé après son attaque compte dans la value, et pas dans la Power du jeu (FAQ A131).
    let mut stolen = table(json!([gig(0, "d4", 2)]));
    stolen.play(&STEALS);
    assert_eq!(power::of(stolen.state.as_ref().unwrap(), "s0-a").unwrap(), printed + 2);
    assert_eq!(stolen.play(&["pass_turn"]).power(), printed + 4);
}

/// Un coût qu'on peut refuser, une carte révélée du deck : le bonus n'est pas deviné (fiche E16/2.4).
#[test]
fn un_bonus_declenche_par_l_attaque_qui_demande_un_choix_ou_un_tirage_ne_compte_pas() {
    for (slug, power) in [
        ("el-sombrero-n-la-venganza-lenta", 4),
        ("sasha-yakovleva-won-t-let-you-down", 0),
    ] {
        let zero = json!({"field": [card("s0-a", slug)], "eddies": eddies(0, 2), "gig": [gig(0, "d4", 4)]});
        let mut table = Table::new(zero, rival());
        assert_eq!(table.play(&["pass_turn"]).power(), power, "{slug}");
        assert_eq!(table.read(0, true)[1], 0, "aucune carte n'est venue de l'essai");
    }
}

/// Emergency Atlus vole, puis Wraith Marauders vole un Gig de valeur 4 et le redresse : il rattaque.
#[test]
fn une_unit_qui_attaque_deux_fois_compte_une_fois() {
    let field = json!([card("s0-a", "emergency-atlus"), card("s0-w", "wraith-marauders")]);
    let gigs = json!([gig(1, "d4", 1), gig(1, "d6", 4), gig(1, "d8", 1)]);
    let mut table = Table::new(json!({"field": field}), json!({"gig": gigs}));
    table.play(&["attack:s0-a,s1-gig", "end_react_step", "steal_gig:s1-d4"]);
    table.play(&[
        "attack:s0-w,s1-gig",
        "end_react_step",
        "steal_gig:s1-d6",
        "choose_targets:s0-a",
    ]);
    table.play(&["attack:s0-a,s1-gig", "end_react_step", "steal_gig:s1-d8", "pass_turn"]);
    assert_eq!(table.read(0, true), [0, 0, 0, 8, 3, 3]);
}

#[test]
fn un_gig_vole_pendant_le_tour_adverse_se_voit_a_sa_fin() {
    let zero = json!({"gig": [gig(0, "d4", 1), gig(0, "d6", 2)]});
    let one = json!({"gig": [gig(1, "d6", 3)], "field": [card("s1-a", "emergency-atlus")]});
    let mut table = Table::new(zero, one);
    table.play(&["pass_turn"]);
    assert_eq!(table.read(0, true)[4..], [2, 3]);
    table.play(&["attack:s1-a,s0-gig", "end_react_step", "steal_gig:s0-d4", "pass_turn"]);
    assert_eq!(table.read(0, false)[4..], [1, 3]);
    // La pioche de son tour (8.6.4), aucun €$, la Power de l'attaquant.
    assert_eq!(table.read(1, true), [0, 1, 1, 4, 2, 3]);
    // Le tour 3 de la partie est le 2e du premier joueur ; le tour 4, le 2e du second, et ce qui suit le 2e du premier.
    let turns = |seat: usize| {
        let values = &table.values.seats[seat].values;
        [&values.own_turn_end, &values.rival_turn_end].map(|rows| rows.keys().copied().collect::<Vec<_>>())
    };
    assert_eq!((turns(0), turns(1)), ([vec![2], vec![2]], [vec![2], vec![1]]));
}

/// « At the end of your turn, if this Unit stole a Gig this turn, ready 1 Eddie » (Delamain Cab).
#[test]
fn un_eddie_redresse_en_fin_de_tour_a_pu_payer() {
    let zero = json!({"field": [card("s0-cab", "delamain-cab")], "hand": [hidden("s0-new", "emergency-atlus")],
        "eddies": eddies(0, 3)});
    let mut table = Table::new(zero.clone(), rival());
    table.play(&["play_unit:s0-new", "pass_turn"]);
    assert_eq!(table.read(0, true)[0], 3, "sans vol, trois payés et aucun redressé");

    let mut table = Table::new(zero, rival());
    table.play(&[
        "play_unit:s0-new",
        "attack:s0-cab,s1-gig",
        "end_react_step",
        "steal_gig:s1-d6",
        "pass_turn",
        "choose_targets:s0-e0",
    ]);
    assert_eq!(table.read(0, true), [4, 1, 0, 4, 1, 1], "trois payés, un redressé");
}

/// Cinq €$ payés, la carte du dessus vendue ; « a Gig with an even value and a Gig with an odd value » pioche deux.
#[test]
fn bootleg_vend_toujours_et_ne_pioche_qu_avec_sa_condition() {
    for (gigs, received) in [
        (json!([gig(0, "d4", 1), gig(0, "d6", 3)]), 1),
        (json!([gig(0, "d4", 1), gig(0, "d6", 4)]), 3),
    ] {
        let hand = json!([hidden("s0-p", "bootleg-black-sapphire-show")]);
        let mut table = Table::new(json!({"hand": hand, "eddies": eddies(0, 5), "gig": gigs}), rival());
        table.play(&["play_program:s0-p", "resolve_effect:e1", "pass_turn"]);
        assert_eq!(table.read(0, true), [6, received, received - 1, 0, 2, 3]);
    }
}

fn valued(origin: &GameState, imposed: Imposed, deck: i64) -> (GameCount, ValueCount) {
    let (facts, end, count, values) = whole_game::play_valued(origin, imposed, BASELINE, deck, "", MAX_TURNS).unwrap();
    let counted = whole_game::play_counted(origin, imposed, BASELINE, deck, "", MAX_TURNS).unwrap();
    assert_eq!((facts, end, &count), (counted.0, counted.1, &counted.2));

    (count, values)
}

/// Les deux parties entières : relever ne change ni un fait, ni la fin, ni un compte, et les relevés tiennent ce que
/// `synthesis.md#sommes` en dit.
#[test]
fn les_values_d_une_partie_entiere_tiennent_leurs_sommes() {
    for (origin, _) in games() {
        for deck in [0, 1] {
            let (count, values) = valued(&origin, Imposed::NOTHING, deck);
            let last = count.position.actions.last().unwrap().turn;
            let (first, second) = if count.first {
                (&values.deck, &values.opponent)
            } else {
                (&values.opponent, &values.deck)
            };
            assert_eq!(values.games, 1);
            // Le dernier tour, que la victoire interrompt, n'a pas de relevé ; chacun des autres en a deux.
            for ended in 1..last {
                let (own, rival) = if ended % 2 == 1 {
                    (
                        &first.own_turn_end[&((ended + 1) / 2)],
                        &second.rival_turn_end[&((ended - 1) / 2)],
                    )
                } else {
                    (&second.own_turn_end[&(ended / 2)], &first.rival_turn_end[&(ended / 2)])
                };
                assert_eq!(own.gigs_in_play, rival.gigs_in_play);
                assert_eq!(own.gigs.sum + rival.gigs.sum, own.gigs_in_play.sum);
                assert_eq!(rival.attack_power, Reading::default());
            }
            let rows = [first, second].map(|seat| seat.own_turn_end.len() + seat.rival_turn_end.len());
            assert_eq!(rows.iter().sum::<usize>() as i64, 2 * (last - 1));

            let mirrored = valued(&origin, Imposed::NOTHING, 1 - deck).1;
            assert_eq!((&mirrored.deck, &mirrored.opponent), (&values.opponent, &values.deck));
        }
    }
}

/// `ola_rry` à la graine 47, dont `tests.rs` écrit chaque choix : à la fin de ses quatre tours, lu de ce journal.
#[test]
fn les_values_d_une_partie_de_reference_sont_celles_lues_dans_son_journal() {
    let (origin, _) = games().swap_remove(0);
    let values = valued(&origin, Imposed::NOTHING, 0).1;
    let read = |of: fn(&ValueTurn) -> Reading| -> Vec<i64> {
        values.deck.own_turn_end.values().map(|row| of(row).sum).collect()
    };
    // Payés 2, 5, 6 et 5 ; un seul reste prêt, au dernier tour.
    assert_eq!(read(|row| row.eddies), [2, 5, 6, 6]);
    // Six, une pioche par tour, une carte de Dum Dum au premier et une de V: Streetkid au deuxième.
    assert_eq!(read(|row| row.cards_received), [8, 10, 11, 12]);
    // 6th Street Recruits 6, qui a Lag le tour où elle entre, puis Rockn' Rockerboy 8.
    assert_eq!(read(|row| row.attack_power), [0, 0, 6, 14]);
    // Un par tour, un volé au troisième, deux au quatrième.
    assert_eq!(read(|row| row.gigs), [1, 2, 4, 7]);
}

#[test]
fn un_mulligan_n_ajoute_aucune_carte_recue() {
    let (origin, _) = games().swap_remove(0);
    let imposed = Imposed {
        hands: [Some(OpeningHand::Keep), Some(OpeningHand::Mulligan)],
        first: Some(0),
    };
    // Il n'a pas encore joué, d'où son tour 0 (7.9.1, 7.9.3.3).
    let before = valued(&origin, imposed, 0).1.opponent.rival_turn_end[&0];
    assert_eq!(
        (before.cards_received.sum, before.hand_size.sum, before.gigs.sum),
        (6, 6, 0)
    );
}

/// Les clefs du schéma, dans son ordre.
#[test]
fn une_ligne_s_ecrit_dans_l_ordre_du_schema() {
    let row = ValueTurn {
        games: 1,
        eddies: Reading { sum: 2, squares: 4 },
        ..ValueTurn::default()
    };
    let mut values = ValueCount {
        games: 1,
        ..ValueCount::default()
    };
    values.deck.own_turn_end.insert(1, row);
    let zero = r#"{"sum":0,"squares":0}"#;
    assert_eq!(
        serde_json::to_string(&values).unwrap(),
        format!(
            r#"{{"games":1,"deck":{{"ownTurnEnd":[{{"turn":1,"games":1,"eddies":{{"sum":2,"squares":4}},"cardsReceived":{zero},"handSize":{zero},"attackPower":{zero},"gigs":{zero},"gigsInPlay":{zero}}}],"rivalTurnEnd":[]}},"opponent":{{"ownTurnEnd":[],"rivalTurnEnd":[]}}}}"#
        )
    );
}

#[test]
fn une_partie_sans_fin_n_a_pas_de_values() {
    let origin = games().swap_remove(0).0;
    assert!(Values::of(&origin).unwrap().settled(&origin, 0).is_err());
}
