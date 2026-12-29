//! Les actes que l'exemple de `counters.md` ne rencontre pas (`counters.md#exemple`) : une réaction, un combat, une défausse, un
//! surcoût, une chaîne cassée. Le moteur sert chaque offre et chaque pas depuis une position déclarée, le test ne donne que les
//! réponses ; l'attendu est ce que les règles et le texte des cartes donnent, écrit à côté.

use serde_json::{Value, json};

use super::Stance::{Attack, Control, Defend};
use super::*;
use crate::chance::Chance;
use crate::count::Watch;
use crate::count::plays::{Plays, catalogue};
use crate::count::values_tests::{card, eddies, face_down, gig, hidden, seat, spent};
use crate::referee::{Advanced, Referee};
use crate::request::LegalAction;
use crate::state::{GameEnd, GameResult};

/// Une partie au tour 3, dans la Main Phase du siège 0 ; pour le relevé, c'est le premier tour de chacun.
struct Table {
    referee: Referee,
    state: GameState,
    plays: Plays,
    /// Ce que la trace dit de chaque pas et de chaque réponse.
    noted: Vec<Value>,
}

/// Un acte, dit comme on l'attend : la carte, sa forme, le propre tour où elle est jouée, celui où il se range, ce qu'il réduit.
type Said = (&'static str, Stance, u16, u16, Vec<(&'static str, u16)>);

impl Table {
    fn new(zero: Value, one: Value) -> Table {
        let state = json!({"seed": 7, "randomDraws": {"chooser": 0, "decks": [0, 0], "dice": 0}, "turn": 3, "firstPlayer": 0,
            "activeSeat": 0, "phase": "main", "seats": [seat(0, zero), seat(1, one)],
            "request": {"seat": 0, "kind": "main_phase"}, "attack": null, "emptyFixerTurns": 0, "overtime": false,
            "result": null, "phaseStep": null, "effects": {"sequence": 0, "pending": [], "resolving": null, "lasting": [],
            "delayed": [], "oncePerTurn": [], "resolver": null, "replaced": [], "suspended": null}});
        let state: GameState = serde_json::from_value(state).unwrap();
        let mut plays = Plays::of(&state, true).unwrap();
        plays.open = true;

        Table {
            referee: Referee::new(Chance::for_game(state.seed, None).unwrap()),
            plays,
            state,
            noted: Vec::new(),
        }
    }

    /// Chaque réponse doit être dans l'offre du moteur.
    fn play(mut self, answers: &[&str]) -> Table {
        for answer in answers {
            let offer = self.referee.offer(&self.state).unwrap().unwrap();
            let offered: Vec<&str> = offer.actions().iter().map(LegalAction::id).collect();
            assert!(offered.contains(answer), "{answer} n'est pas dans {offered:?}");
            let given = self
                .referee
                .answer_owned(self.state, offer.request().seat, answer)
                .unwrap();
            self.plays
                .answered(&given.fact.unwrap(), &given.paid, &given.state)
                .unwrap();
            self.state = given.state;
            self.note();
            loop {
                match self.referee.advance_owned(self.state).unwrap() {
                    Advanced::Taken(step) => {
                        self.plays.stepped(&step).unwrap();
                        self.state = step.state;
                        self.note();
                    }
                    Advanced::Rest(rest) => {
                        self.state = rest;
                        break;
                    }
                }
            }
        }

        self
    }

    fn note(&mut self) {
        let noted = self.plays.noted();
        self.noted
            .extend(noted.map(|noted| serde_json::from_str::<Value>(&format!("{{{noted}}}")).unwrap()));
    }

    /// Les Units et les vols que chaque acte compté d'un siège a retirés ou retenus, la partie s'arrêtant là.
    fn lost(mut self, seat: usize) -> Vec<(&'static str, u16, u16)> {
        self.state.result = Some(GameResult {
            winner: Some(0),
            cause: GameEnd::Overtime,
        });
        let (seats, _) = self.plays.settled(&self.state, 0).unwrap();
        let acts = seats[seat].acts.acts.iter();

        acts.map(|act| (catalogue()[usize::from(act.card)], act.lost.units, act.lost.steals))
            .collect()
    }

    fn passes(self, turns: usize) -> Table {
        self.play(&vec!["pass_turn"; turns])
    }

    /// Ce que lit le contre d'un début de l'autre siège : la carte, le play où elle est entrée en jeu, et où en était cet autre siège,
    /// son tour et ses plays.
    fn replies(mut self, seat: usize) -> Vec<(&'static str, u16, u16, u16)> {
        self.state.result = Some(GameResult {
            winner: Some(0),
            cause: GameEnd::Overtime,
        });
        let (seats, _) = self.plays.settled(&self.state, 0).unwrap();
        let replies = seats[seat].acts.replies.iter();

        replies
            .map(|one| {
                (
                    catalogue()[usize::from(one.card)],
                    one.body,
                    one.told.turn,
                    one.told.plays,
                )
            })
            .collect()
    }

    /// Les actes d'un siège, la partie s'arrêtant là.
    fn acts(mut self, seat: usize) -> Vec<Said> {
        self.state.result = Some(GameResult {
            winner: Some(0),
            cause: GameEnd::Overtime,
        });
        let ([zero, one], _) = self.plays.settled(&self.state, 0).unwrap();
        let acts = if seat == 0 { zero.acts } else { one.acts };

        let said = acts.acts.into_iter().map(|act| {
            let reduced = Target::ALL
                .into_iter()
                .zip(act.reduced)
                .filter(|(_, amount)| *amount > 0);

            (
                catalogue()[usize::from(act.card)],
                act.stance,
                act.start,
                act.turn,
                reduced.map(|(target, amount)| (target.name(), amount)).collect(),
            )
        });
        said.collect()
    }
}

fn hand(cards: &[(&str, &str)]) -> Vec<Value> {
    cards.iter().map(|(id, slug)| hidden(id, slug)).collect()
}

/// Le siège 0 : ces cartes en main, de quoi les payer, deux Gigs à voler.
fn own(cards: &[(&str, &str)]) -> Value {
    json!({"hand": hand(cards), "eddies": eddies(0, 9), "gig": [gig(0, "d4", 1), gig(0, "d6", 2)]})
}

/// Le siège 1, ces Units prêtes sur son field.
fn rival(units: &[(&str, &str)]) -> Value {
    let field: Vec<Value> = units.iter().map(|(id, slug)| card(id, slug)).collect();

    json!({"field": field, "eddies": eddies(1, 9), "gig": [gig(1, "d6", 3)]})
}

const ATLUS: (&str, &str) = ("s1-a", "emergency-atlus");
const RAID: &str = "attack:s1-a,s0-gig";

/// *Secondhand Bombus*, Power 0, perd son combat contre une Unit de 4 : il reste le Gig qu'elle ne vole pas (9.9.1).
#[test]
fn un_blocage_garde_le_gig_que_l_attaque_volait() {
    let zero = own(&[("s0-b", "secondhand-bombus")]);
    let blocked = |zero| Table::new(zero, rival(&[ATLUS])).play(&["play_unit:s0-b", "pass_turn", RAID, "block:s0-b"]);
    let said = |turn| vec![("secondhand-bombus", Defend, 1, turn, vec![("gigs", 1)])];

    assert_eq!(
        blocked(zero.clone()).play(&["end_react_step"]).passes(2).acts(0),
        said(2)
    );
    // La partie finie pendant ce tour adverse : le dernier propre tour (`counters.md#tour-absent`).
    assert_eq!(blocked(zero).acts(0), said(1));
}

/// Le {Blocker} utilisé est au contre sans être un play (`combos.md#contre`) : la partie finit pendant ce tour adverse, le blocage y est.
#[test]
fn un_blocker_utilise_est_une_reponse() {
    let table = Table::new(own(&[("s0-b", "secondhand-bombus")]), rival(&[ATLUS]));
    let table = table.play(&["play_unit:s0-b", "pass_turn", RAID, "block:s0-b"]);

    assert_eq!(
        table.replies(0),
        [("secondhand-bombus", 0, 1, 0), ("secondhand-bombus", 0, 1, 0)],
        "jouée, puis utilisée, avant tout play de l'autre siège"
    );
}

/// Le {Blocker} donné par un Gear est à lui, comme son combat ([`le_combat_d_un_blocage_est_au_gear_qui_donne_blocker`]).
#[test]
fn le_blocker_donne_par_un_gear_est_sa_reponse() {
    let zero = own(&[("s0-u", "emergency-atlus"), ("s0-g", "mandibular-upgrade")]);
    let table = Table::new(zero, rival(&[("s1-a", "augmented-negotiators")]));
    let table = table.play(&["play_unit:s0-u", "play_gear:s0-g,s0-u", "pass_turn", RAID, "block:s0-u"]);
    let gear = ("mandibular-upgrade", 1, 1, 0);

    assert_eq!(table.replies(0), [("emergency-atlus", 0, 1, 0), gear, gear]);
}

/// Une réaction garde où en était l'autre siège : ici après son premier play, pendant son propre tour, et sans propre tour à elle.
#[test]
fn une_reaction_garde_ou_en_etait_l_autre_siege() {
    let mut zero = own(&[("s0-g", "overwatch-panam-s-gift"), ("s0-h", "6th-street-recruits")]);
    zero["field"] = json!([card("s0-u", "emergency-atlus")]);
    let mut one = rival(&[RECRUITS]);
    one["hand"] = json!(hand(&[("s1-h", "secondhand-bombus")]));
    let table = Table::new(zero, one).play(&["play_gear:s0-g,s0-u", "pass_turn", "play_unit:s1-h"]);
    let table = table.play(&["attack:s1-r,s0-gig", "react_activate:s0-g,l1"]);
    let gear = |plays| ("overwatch-panam-s-gift", 0, 1, plays);

    assert_eq!(table.replies(0), [gear(0), gear(1)]);
}

#[test]
fn un_blocker_que_rien_n_attaque_n_est_pas_un_counter() {
    let table = Table::new(own(&[("s0-b", "secondhand-bombus")]), rival(&[ATLUS])).play(&["play_unit:s0-b"]);

    assert_eq!(table.passes(3).acts(0), []);
}

/// Le {Blocker} est à *Mandibular Upgrade*, l'Unit qui la porte ne l'imprime pas ; elle vaut 4 et bat une Unit de 2.
#[test]
fn le_combat_d_un_blocage_est_au_gear_qui_donne_blocker() {
    let zero = own(&[("s0-u", "emergency-atlus"), ("s0-g", "mandibular-upgrade")]);
    let table = Table::new(zero, rival(&[("s1-a", "augmented-negotiators")]));
    let table = table.play(&[
        "play_unit:s0-u",
        "play_gear:s0-g,s0-u",
        "pass_turn",
        RAID,
        "block:s0-u",
        "end_react_step",
    ]);
    let took = |target, amount| ("mandibular-upgrade", Defend, 1, 2, vec![(target, amount)]);

    assert_eq!(table.passes(2).acts(0), [took("gigs", 1), took("power", 2)]);
}

/// Une attaque contre une Unit ne visait aucun Gig : le blocage n'y prend que ce que son combat vainc.
#[test]
fn bloquer_pour_une_unit_ne_prend_pas_de_gig() {
    let mut zero = own(&[("s0-b", "meredith-stout-stone-cold-corpo")]);
    zero["field"] = json!([spent(card("s0-t", "emergency-atlus"))]);
    let table = Table::new(zero, rival(&[ATLUS])).play(&["play_unit:s0-b", "pass_turn"]);
    let table = table.play(&["attack:s1-a,s0-t", "block:s0-b", "end_react_step"]);

    assert_eq!(
        table.passes(2).acts(0),
        [("meredith-stout-stone-cold-corpo", Defend, 1, 2, vec![("power", 4)])]
    );
}

/// *Augmented Negotiators* : le Gig que le blocage garde, puis la carte que l'adversaire défausse, deux actes d'un même play.
#[test]
fn une_defausse_est_une_carte_prise() {
    let mut one = rival(&[ATLUS]);
    one["hand"] = json!(hand(&[("s1-h", "floor-it")]));
    let table = Table::new(own(&[("s0-b", "augmented-negotiators")]), one);
    let table = table.play(&[
        "play_unit:s0-b",
        "pass_turn",
        RAID,
        "block:s0-b",
        "choose_targets:s1-h",
        "end_react_step",
    ]);
    let took = |target| ("augmented-negotiators", Defend, 1, 2, vec![(target, 1)]);

    assert_eq!(table.passes(2).acts(0), [took("gigs"), took("cards")]);
}

const RECRUITS: (&str, &str) = ("s1-r", "6th-street-recruits");

/// *Overwatch* attaque à son tour et défend pendant une attaque : la même carte a deux formes (`counters.md#formes`). Arrêtée avant
/// son Steal Step, l'attaque n'a rien volé (9.6).
#[test]
fn overwatch_attaque_a_son_tour_et_defend_en_reaction() {
    let mut zero = own(&[("s0-g", "overwatch-panam-s-gift"), ("s0-h", "6th-street-recruits")]);
    zero["field"] = json!([card("s0-u", "emergency-atlus")]);
    let equips = ["play_gear:s0-g,s0-u"];
    let mut one = rival(&[]);
    one["field"] = json!([spent(card(RECRUITS.0, RECRUITS.1))]);
    let own_turn = Table::new(zero.clone(), one).play(&equips).play(&[
        "activate:s0-g,l1",
        "choose_targets:s0-h",
        "choose_targets:s1-r",
    ]);
    let reacting = Table::new(zero, rival(&[RECRUITS])).play(&equips);
    let reacting = reacting.play(&["pass_turn", "attack:s1-r,s0-gig"]).play(&[
        "react_activate:s0-g,l1",
        "choose_targets:s0-h",
        "choose_targets:s1-r",
    ]);
    // Activée pendant le tour adverse, elle y est un second play, au propre tour suivant.
    let took = |stance, turn, taken| ("overwatch-panam-s-gift", stance, turn, turn, taken);

    assert_eq!(own_turn.passes(2).acts(0), [took(Attack, 1, vec![("power", 6)])]);
    assert_eq!(
        reacting.passes(2).acts(0),
        [took(Defend, 2, vec![("power", 6), ("gigs", 1)])]
    );
}

/// {Adrenaline} (11.27.2) : sans l'interdiction, *Riding Nomad* attaquait. *Emergency Atlus* a Lag et n'attaquait pas ; celle qui
/// était déjà là attaque.
#[test]
fn maxtac_ne_retient_qu_une_unit_qui_aurait_attaque() {
    let held = |jouee: &[(&str, &str)]| {
        let mut one = rival(&[ATLUS]);
        one["hand"] = json!(hand(jouee));
        let table = Table::new(own(&[("s0-m", "maxtac-suppression-team")]), one);
        let plays: Vec<String> = jouee.iter().map(|(id, _)| format!("play_unit:{id}")).collect();
        let plays: Vec<&str> = plays.iter().map(String::as_str).collect();

        table
            .play(&["play_unit:s0-m", "pass_turn"])
            .play(&plays)
            .passes(2)
            .acts(0)
    };

    assert_eq!(held(&[("s1-l", "emergency-atlus")]), []);
    assert_eq!(
        held(&[("s1-l", "emergency-atlus"), ("s1-n", "riding-nomad")]),
        [("maxtac-suppression-team", Control, 1, 2, vec![("tempo", 4)])]
    );
}

/// *Riot Shield* : 2 €$ de plus pour {Go Solo}, payés une fois.
#[test]
fn riot_shield_fait_payer_deux_eddies_de_plus() {
    let mut one = rival(&[]);
    one["legends"] = json!([card("s1-v", "v-streetkid")]);
    let table = Table::new(own(&[("s0-u", "emergency-atlus"), ("s0-g", "riot-shield")]), one);
    let table = table.play(&["play_unit:s0-u", "play_gear:s0-g,s0-u", "pass_turn", "go_solo:s1-v"]);

    assert_eq!(
        table.passes(2).acts(0),
        [("riot-shield", Control, 1, 2, vec![("eddies", 2)])]
    );
}

/// « Steals 1 fewer Gig » répond à l'attaque, « can't steal » est une interdiction posée avant elle.
#[test]
fn un_gig_retire_au_vol_defend_et_un_vol_interdit_controle() {
    let zero = own(&[("s0-p", "take-control"), ("s0-c", "chrome-fang")]);
    let table = Table::new(zero.clone(), rival(&[ATLUS]));
    let fewer = table.play(&[
        "pass_turn",
        RAID,
        "react_play_program:s0-p",
        "choose_targets:s1-a",
        "end_react_step",
    ]);
    assert_eq!(
        fewer.passes(2).acts(0),
        [("take-control", Defend, 2, 2, vec![("gigs", 1)])]
    );

    let mut zero = zero;
    zero["gig"] = json!([gig(0, "d6", 5)]);
    let barred = Table::new(zero, rival(&[ATLUS])).play(&["play_unit:s0-c", "pass_turn", RAID, "end_react_step"]);
    assert_eq!(
        barred.passes(2).acts(0),
        [("chrome-fang", Control, 1, 2, vec![("gigs", 1)])]
    );
}

/// « −1 Power this turn » ne prend quelque chose que pendant le tour adverse ; et pas plus que l'Unit n'en a (3.17.2).
#[test]
fn un_malus_du_tour_ne_compte_que_pendant_le_tour_adverse() {
    let zero = own(&[("s0-p", "floor-it"), ("s0-q", "floor-it")]);
    let table =
        Table::new(zero, rival(&[ATLUS])).play(&["play_program:s0-p", "choose_targets:s1-a", "pass_turn", RAID]);
    let table = table.play(&[
        "react_play_program:s0-q",
        "choose_targets:s1-a",
        "end_react_step",
        "steal_gig:s0-d4",
    ]);

    assert_eq!(
        table.passes(2).acts(0),
        [("floor-it", Defend, 2, 2, vec![("power", 1)])]
    );
}

/// *Padre*, appelé en réaction, incline une autre Unit qui allait attaquer.
#[test]
fn une_unit_inclinee_pendant_son_propre_tour_est_du_tempo() {
    let mut zero = own(&[]);
    zero["legends"] = json!([face_down(card("s0-l", "padre-man-of-the-cross"))]);
    let table = Table::new(zero, rival(&[ATLUS, RECRUITS]));
    let table = table.play(&[
        "pass_turn",
        RAID,
        "react_call_legend:s0-l",
        "choose_option:o0",
        "choose_targets:s1-r",
        "end_react_step",
        "steal_gig:s0-d4",
    ]);

    assert_eq!(
        table.passes(2).acts(0),
        [("padre-man-of-the-cross", Defend, 2, 2, vec![("tempo", 6)])]
    );
}

/// Jouée au tour 1, la carte bloque après le tour 4, puis après le tour 5 : le second est hors des quatre tours.
#[test]
fn un_acte_hors_de_la_fenetre_n_est_pas_compte() {
    let after = |turns: usize| {
        let table = Table::new(own(&[("s0-b", "secondhand-bombus")]), rival(&[ATLUS]));
        let table = table.play(&["play_unit:s0-b"]).passes(turns);

        table.play(&[RAID, "block:s0-b", "end_react_step"]).passes(2).acts(0)
    };

    assert_eq!(after(5), [("secondhand-bombus", Defend, 1, 4, vec![("gigs", 1)])]);
    assert_eq!(after(7), []);
}

/// Le siège 0 de quoi vaincre deux fois ; le siège 1 joue une Unit de 2, et lui pose un Gear de 2 : une chaîne de deux cartes.
fn linked() -> Table {
    let mut zero = own(&[
        ("s0-k", "bonnie-and-clyde"),
        ("s0-d", "detonate"),
        ("s0-u", "6th-street-recruits"),
    ]);
    zero["gig"] = json!([gig(0, "d6", 2)]);
    let mut one = rival(&[]);
    one["hand"] = json!(hand(&[
        ("s1-u", "augmented-negotiators"),
        ("s1-g", "dying-night-v-s-pistol"),
        ("s1-h", "mandibular-upgrade"),
        ("s1-x", "emergency-atlus"),
    ]));

    Table::new(zero, one)
}

const CHAIN: [&str; 2] = ["play_unit:s1-u", "play_gear:s1-g,s1-u"];
const KILL: [&str; 2] = ["play_program:s0-k", "choose_targets:s1-u"];

/// L'Unit et son Gear partent ; rien ne prolonge la chaîne, et sa fenêtre se ferme (`counters.md#chaine`).
#[test]
fn vaincre_un_maillon_casse_la_chaine_adverse() {
    let table = linked()
        .play(&["pass_turn"])
        .play(&CHAIN)
        .play(&["pass_turn"])
        .play(&KILL);

    assert_eq!(
        table.passes(8).acts(0),
        [("bonnie-and-clyde", Attack, 2, 2, vec![("chain", 1), ("power", 4)])]
    );
}

/// La partie finit avant que la fenêtre se ferme : on ne sait pas, on ne compte que la Power.
#[test]
fn une_partie_finie_trop_tot_ne_casse_aucune_chaine() {
    let table = linked()
        .play(&["pass_turn"])
        .play(&CHAIN)
        .play(&["pass_turn"])
        .play(&KILL);

    assert_eq!(
        table.passes(4).acts(0),
        [("bonnie-and-clyde", Attack, 2, 2, vec![("power", 4)])]
    );
}

/// Le Gear parti, un autre vient sur la même Unit : la chaîne est suivie. *Detonate* n'a rien pris d'autre, et n'est pas un counter ;
/// sans ce second Gear, elle a cassé la chaîne et ne vaut aucun point.
#[test]
fn une_chaine_que_l_adversaire_prolonge_n_est_pas_cassee() {
    let table = || {
        linked().play(&["pass_turn"]).play(&CHAIN).play(&[
            "pass_turn",
            "play_program:s0-d",
            "choose_targets:s1-g",
            "pass_turn",
        ])
    };

    assert_eq!(table().play(&["play_gear:s1-h,s1-u"]).passes(8).acts(0), []);
    assert_eq!(
        table().passes(8).acts(0),
        [("detonate", Attack, 2, 2, vec![("chain", 1)])]
    );
}

#[test]
fn une_carte_seule_n_est_pas_une_chaine() {
    let table = linked().play(&["pass_turn", "play_unit:s1-u", "pass_turn"]).play(&KILL);

    assert_eq!(
        table.passes(8).acts(0),
        [("bonnie-and-clyde", Attack, 2, 2, vec![("power", 2)])]
    );
}

/// Le même combat gagné, avec et sans chaîne à casser : une attaque ordinaire n'est un counter que dans le premier cas
/// (`counters.md#attaque`).
#[test]
fn une_attaque_ordinaire_ne_compte_que_si_elle_casse_une_chaine() {
    let fought = |plays: &[&str]| {
        let table = linked().play(&["play_unit:s0-u", "pass_turn"]).play(plays);
        let table = table.play(&[
            "pass_turn",
            "pass_turn",
            "attack:s1-u,s0-gig",
            "end_react_step",
            "steal_gig:s0-d6",
        ]);

        table
            .play(&["pass_turn", "attack:s0-u,s1-u", "end_react_step"])
            .passes(8)
            .acts(0)
    };

    assert_eq!(fought(&["play_unit:s1-u"]), []);
    assert_eq!(
        fought(&["play_unit:s1-u", "play_gear:s1-h,s1-u"]),
        [("6th-street-recruits", Attack, 1, 3, vec![("chain", 1), ("power", 2)])]
    );
}

/// Une Unit vaincue part avec ses Gears : une Unit, et ce que leur Power à tous volait. Un Gear seul n'est pas une Unit.
#[test]
fn une_unit_vaincue_retire_ses_vols() {
    let table = linked()
        .play(&["pass_turn"])
        .play(&CHAIN)
        .play(&["pass_turn"])
        .play(&KILL);
    assert_eq!(table.passes(8).lost(0), [("bonnie-and-clyde", 1, 1)]);

    let table = linked().play(&["pass_turn"]).play(&CHAIN);
    let table = table.play(&["pass_turn", "play_program:s0-d", "choose_targets:s1-g"]);
    assert_eq!(table.passes(8).lost(0), [("detonate", 0, 0)]);
}

/// *Placide* met une Unit de 6 sous le deck, et ses deux Gears de 2 partent avec elle : une seule Unit de 10, qui en volait deux.
#[test]
fn une_unit_deplacee_retire_les_vols_de_sa_power_avec_ses_gears() {
    let mut one = rival(&[RECRUITS]);
    for id in ["s1-g", "s1-h"] {
        let mut gear = card(id, "sandevistan");
        gear["equippedTo"] = json!(RECRUITS.0);
        one["field"].as_array_mut().unwrap().push(gear);
    }
    let zero = own(&[("s0-v", "placide-voodoo-sentinel"), ("s0-p", "floor-it")]);
    let table = || {
        let table = Table::new(zero.clone(), one.clone()).play(&["play_unit:s0-v"]);
        table.play(&["apply_effect", "choose_targets:s0-p", "choose_targets:s1-r"])
    };

    assert_eq!(
        table().passes(2).acts(0),
        [("placide-voodoo-sentinel", Attack, 1, 1, vec![("power", 10)])]
    );
    assert_eq!(table().passes(2).lost(0), [("placide-voodoo-sentinel", 1, 2)]);
}

/// Un acte sans Power prise ne retire ni Unit ni vol : les Gigs qu'un blocage garde sont déjà dans `reduced`.
#[test]
fn un_blocage_ne_retire_aucune_unit() {
    let table = Table::new(own(&[("s0-b", "secondhand-bombus")]), rival(&[ATLUS]));
    let table = table.play(&["play_unit:s0-b", "pass_turn", RAID, "block:s0-b", "end_react_step"]);

    assert_eq!(table.passes(2).lost(0), [("secondhand-bombus", 0, 0)]);
}

/// Retenue ou inclinée à son propre tour : l'Unit et ses vols manquent à ce tour-là.
#[test]
fn une_unit_retenue_ou_inclinee_retire_ses_vols() {
    let mut one = rival(&[ATLUS]);
    one["hand"] = json!(hand(&[("s1-n", "riding-nomad")]));
    let table = Table::new(own(&[("s0-m", "maxtac-suppression-team")]), one);
    let table = table.play(&["play_unit:s0-m", "pass_turn", "play_unit:s1-n"]);
    assert_eq!(table.passes(2).lost(0), [("maxtac-suppression-team", 1, 1)]);

    let spent = |unit: &'static str| {
        let mut zero = own(&[]);
        zero["legends"] = json!([face_down(card("s0-l", "padre-man-of-the-cross"))]);
        let table = Table::new(zero, rival(&[ATLUS, ("s1-r", unit)]));
        let table = table.play(&["pass_turn", RAID, "react_call_legend:s0-l", "choose_option:o0"]);

        table
            .play(&["choose_targets:s1-r", "end_react_step", "steal_gig:s0-d4"])
            .passes(2)
            .lost(0)
    };
    assert_eq!(spent("6th-street-recruits"), [("padre-man-of-the-cross", 1, 1)]);
    assert_eq!(spent("animals-wrecker"), [("padre-man-of-the-cross", 1, 2)]);
    // Power 0 : rien n'est pris, il n'y a pas d'acte à compléter (`counters.md#units`).
    assert_eq!(spent("secondhand-bombus"), []);
}

/// −1 Power sur une Unit qui reste : aucune Unit retirée, et un vol de moins seulement si elle passe sous dix (9.20.1.2).
#[test]
fn une_power_affaiblie_ne_retire_que_les_vols_qu_elle_perd() {
    let weakened = |unit: &'static str| {
        let table = Table::new(own(&[("s0-q", "floor-it")]), rival(&[("s1-a", unit)]));
        let table = table.play(&["pass_turn", RAID, "react_play_program:s0-q", "choose_targets:s1-a"]);
        let table = table.play(&["end_react_step", "steal_gig:s0-d4"]);

        table.passes(2).lost(0)
    };

    assert_eq!(weakened("emergency-atlus"), [("floor-it", 0, 0)]);
    assert_eq!(weakened("animals-wrecker"), [("floor-it", 0, 1)]);
}

/// La trace dit les deux nombres à côté de la Power : sur l'acte, et à la fin de chaque tour.
#[test]
fn la_trace_dit_les_units_et_les_vols_a_cote_de_la_power() {
    let table = linked()
        .play(&["pass_turn"])
        .play(&CHAIN)
        .play(&["pass_turn"])
        .play(&KILL)
        .play(&["pass_turn"]);
    let acts: Vec<&Value> = table.noted.iter().filter_map(|noted| noted.get("counters")).collect();
    let turns: Vec<&Value> = table.noted.iter().filter_map(|noted| noted.get("turnEnd")).collect();

    assert_eq!(acts.len(), 1);
    assert_eq!(acts[0][0]["reduced"], json!([{"target": "power", "amount": 4}]));
    assert_eq!(acts[0][0]["lost"], json!({"units": 1, "steals": 1}));
    assert_eq!(turns.len(), 3);
    assert_eq!(
        turns[0],
        &json!({"seat": 0, "turn": 1, "attackPower": 0, "attackUnits": 0, "possibleSteals": 0})
    );
}
