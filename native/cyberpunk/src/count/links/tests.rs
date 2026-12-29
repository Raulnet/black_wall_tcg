//! Les liens que l'exemple de `combos.md` ne rencontre pas : un pas à la fois sur l'origine d'une partie de référence, dont on ne lit
//! que les identités ; puis des parties entières, où regarder ne change rien. L'exemple lui-même est tenu par la campagne
//! (`campaign-links-vector.json`).

use serde_json::Value;

use super::*;
use crate::count::Watch;
use crate::count::tests::games;
use crate::effect::EffectStep;
use crate::policy::{CpuBehaviour, CpuSeats};
use crate::referee::{CreatedTrigger, ImposedStep, InstructionDefeated, RestrictedEntry};
use crate::search::SearchSettings;
use crate::setup::Imposed;
use crate::state::{Binding, EffectSource, RequestKind, Resolution, ZoneKind};
use crate::whole_game::{self, MAX_TURNS};

/// Deux cartes dont une capacité se déclenche, et le verbe qu'elle attend de la carte de son événement.
const PLAYED: (&str, i64) = ("jackie-welles-pour-one-out-for-me", 0);
const SPENT: (&str, i64) = ("zetatech-faceplate", 1);
const DEFEATED: (&str, i64) = ("river-ward-detective-on-the-hunt", 1);

struct Table {
    links: Links,
    state: GameState,
}

impl Table {
    /// Le tour 1, au siège 0.
    fn new() -> Table {
        let mut state = games().swap_remove(0).0;
        state.active_seat = Some(0);

        Table {
            links: Links::new().unwrap(),
            state,
        }
    }

    fn step(&mut self, seat: i64, revealed: Revealed) {
        let taken = StepTaken {
            step: ImposedStep::Effect(EffectStep::ResolveInstruction),
            seat: Some(seat),
            state: self.state.clone(),
            revealed,
            draws: Vec::new(),
            skipped: Vec::new(),
        };
        self.links.stepped(&taken).unwrap();
    }

    /// Une instruction de l'effet `effect`, exécutée ; ce qu'elle a lié est `bound`.
    fn resolves(&mut self, seat: i64, effect: i64, body: InstructionBody, bound: &[&str]) {
        let at = "effects.0".to_owned();
        let of = born(effect, seat, ("", 0), "", None, None);
        self.state.effects.resolving = Some(Resolution {
            effect: of,
            next: String::new(),
            done: vec![binding(&at, bound)],
        });
        let revealed = Revealed::InstructionResolved {
            effect,
            at,
            verb: String::new(),
            done: true,
            body,
        };
        self.step(seat, revealed);
    }

    fn answers(&mut self, seat: i64, option: ActionKind, designated: &[&str]) {
        let designated = designated.iter().map(|&one| one.to_owned()).collect();
        let kind = match option {
            ActionKind::ReactPlayProgram | ActionKind::ReactCallLegend => RequestKind::React,
            _ => RequestKind::MainPhase,
        };
        let fact = Fact::new(seat, kind, option, designated).unwrap();
        self.links.answered(&fact, &self.state).unwrap();
    }

    /// Un effet du siège, dont la source est `source`, attend dès le pas suivant ; `event` est la carte de son événement.
    fn pends(&mut self, seat: i64, source: &str, line: Option<(&str, i64)>, event: &str) -> i64 {
        self.state.effects.sequence += 1;
        let id = self.state.effects.sequence;
        let one = born(id, seat, line.unwrap_or_default(), source, line.map(|_| event), None);
        self.state.effects.pending.push(one);

        id
    }

    /// Le tour passe à l'autre siège.
    fn passes(&mut self) {
        let active = self.state.active_seat.unwrap();
        self.links.turn_ended(usize::from(active == 1));
        self.state.active_seat = Some(1 - active);
    }

    /// Les liens du siège 0 : `(from, to, forme, tour)`.
    fn ends(self) -> Vec<(u16, u16, Form, u16)> {
        let [own, _] = self.links.settled([99, 99]);

        own.links
            .iter()
            .map(|link| (link.from, link.to, link.form, link.turn))
            .collect()
    }
}

fn binding(at: &str, cards: &[&str]) -> Binding {
    Binding {
        at: at.to_owned(),
        cards: cards.iter().map(|&card| card.to_owned()).collect(),
        dice: Vec::new(),
        seats: Vec::new(),
        amount: None,
        option: None,
    }
}

fn born(
    id: i64,
    controller: i64,
    (card, line): (&str, i64),
    source: &str,
    event: Option<&str>,
    node: Option<&str>,
) -> EffectInstance {
    EffectInstance {
        id,
        controller,
        source: EffectSource {
            id: source.to_owned(),
            card: card.to_owned(),
            owner: controller,
            seat: None,
            zone: None,
            face_up: true,
            power: None,
        },
        line,
        trigger: event.map(|_| 0),
        node: node.map(str::to_owned),
        bound: event
            .map(|card| binding("triggers.0.event.target", &[card]))
            .into_iter()
            .collect(),
        thief: None,
    }
}

fn given(cards: &[&str]) -> InstructionBody {
    InstructionBody::Given {
        cards: cards.iter().map(|&card| card.to_owned()).collect(),
        amount: Some(1),
        keyword: None,
        fewer: None,
        duration: "this_turn",
    }
}

fn defeats(card: &str, gears: &[&str]) -> InstructionBody {
    InstructionBody::Defeated {
        defeated: vec![InstructionDefeated {
            card: card.to_owned(),
            from: ZoneKind::Field,
            zone: "trash",
            gears: gears.iter().map(|&gear| gear.to_owned()).collect(),
            seat: 0,
        }],
        pending: 0,
        replaced: Vec::new(),
    }
}

fn turned(verb: &'static str, card: &str) -> InstructionBody {
    InstructionBody::Turned {
        verb,
        turned: vec![card.to_owned()],
        pending: None,
    }
}

fn moved(card: &str, from: &str, to: &str) -> InstructionMoved {
    InstructionMoved {
        card: card.to_owned(),
        from: from.to_owned(),
        to: to.to_owned(),
        seat: 0,
    }
}

/// Une Legend qu'un effet appelle et un Gear qu'un effet joue sur elle : deux plays après leur source, et le porteur est lu.
#[test]
fn une_carte_qu_un_effet_appelle_ou_joue_est_liee_a_sa_source() {
    let mut table = Table::new();
    let program = table.pends(0, "program", None, "");
    table.answers(0, ActionKind::PlayProgram, &["program"]);
    let called = InstructionBody::Called {
        card: "legend".to_owned(),
        pending: 0,
    };
    table.resolves(0, program, called, &["legend"]);
    let played = InstructionBody::Played {
        cards: vec!["gear".to_owned()],
        holder: Some("legend".to_owned()),
        eddies: 0,
    };
    table.resolves(0, program, played, &["gear"]);

    let expected = [
        (0, 1, Form::Played, 1),
        (0, 2, Form::Played, 1),
        (2, 1, Form::Equipped, 1),
    ];
    assert_eq!(table.ends(), expected);
}

/// Chaque façon de toucher une carte est un lien, un seul par couple et par forme ; une carte adverse, une carte qui n'est pas en jeu,
/// un Gear parti avec son porteur, ou soi-même, non.
#[test]
fn une_carte_ciblee_est_liee_a_la_source_de_l_effet() {
    let mut table = Table::new();
    for unit in [
        "hurt", "bonus", "ready", "kept", "bottom", "granted", "next", "gear", "trashed",
    ] {
        table.answers(0, ActionKind::PlayUnit, &[unit]);
    }
    let source = table.pends(0, "source", None, "");
    table.answers(0, ActionKind::PlayUnit, &["source"]);
    table.resolves(0, source, defeats("hurt", &["gear"]), &["hurt"]);
    table.resolves(0, source, given(&["bonus", "rival", "source"]), &["bonus"]);
    table.resolves(0, source, given(&["bonus"]), &["bonus"]);
    table.resolves(0, source, turned("ready", "ready"), &["ready"]);
    let restricted = InstructionBody::Restricted {
        cards: vec!["kept".to_owned()],
        verb: "attack".to_owned(),
        modality: Some("cannot"),
        duration: "this_turn",
    };
    table.resolves(0, source, restricted, &["kept"]);
    let left = InstructionBody::Moved {
        moved: vec![moved("bottom", "field", "deck"), moved("gear", "field", "deck")],
    };
    table.resolves(0, source, left, &["bottom"]);
    let from_the_trash = InstructionBody::Moved {
        moved: vec![moved("trashed", "trash", "deck")],
    };
    table.resolves(0, source, from_the_trash, &["trashed"]);
    table.resolves(0, source, InstructionBody::GivenEffects { passed: None }, &["granted"]);
    let entry = RestrictedEntry {
        cards: vec!["next".to_owned()],
        verb: "steal".to_owned(),
        modality: None,
        duration: "next_time_this_turn",
    };
    table.step(
        0,
        Revealed::DelayedRestricted {
            effect: source,
            at: "effects.0".to_owned(),
            restricted: vec![entry],
        },
    );

    let touched: Vec<u16> = table
        .ends()
        .into_iter()
        .map(|(from, to, form, _)| {
            assert_eq!((from, form), (9, Form::Targeted));
            to
        })
        .collect();
    assert_eq!(touched, [0, 1, 2, 3, 4, 5, 6]);
}

/// La carte jouée déclenche celle qui l'attendait, quand une de ses instructions s'exécute et pas avant ; passée ou sans rien trouver
/// à faire, elle n'a servi à rien.
#[test]
fn une_capacite_se_lie_quand_une_de_ses_instructions_s_execute() {
    let mut table = Table::new();
    table.answers(0, ActionKind::CallLegend, &["listener"]);
    let effect = table.pends(0, "listener", Some(PLAYED), "unit");
    table.answers(0, ActionKind::PlayUnit, &["unit"]);
    table.step(
        0,
        Revealed::PassedInstruction {
            effect,
            at: "effects.0".to_owned(),
            passed: "declined",
        },
    );
    table.step(
        0,
        Revealed::InstructionResolved {
            effect,
            at: "effects.0".to_owned(),
            verb: "adjust".to_owned(),
            done: false,
            body: InstructionBody::Nothing,
        },
    );
    assert_eq!(table.links.seats[0].found.links, []);

    table.resolves(0, effect, InstructionBody::Nothing, &[]);
    table.resolves(0, effect, InstructionBody::Nothing, &[]);
    assert_eq!(table.ends(), [(1, 0, Form::Triggered, 1)]);
}

/// S'incliner pour sa propre ligne déclenche ; s'incliner pour payer une autre carte, pour attaquer ou pour un effet qui fait payer, non.
#[test]
fn un_paiement_ne_lie_rien() {
    let slug = "river-ward-detective-on-the-hunt";
    let mut table = Table::new();
    let river = table.state.seats[0].zones.legends[0].id.clone();
    table.state.seats[0].zones.legends[0].card = crate::cards::CardName::from(slug);
    table.answers(0, ActionKind::CallLegend, &[&river]);
    table.answers(0, ActionKind::PlayGear, &["faceplate", &river]);

    let paid = table.pends(0, "faceplate", Some(SPENT), &river);
    table.answers(0, ActionKind::PlayUnit, &["unit"]);
    table.resolves(0, paid, InstructionBody::Nothing, &[]);
    let attacked = table.pends(0, "faceplate", Some(SPENT), &river);
    table.answers(0, ActionKind::Attack, &[&river, "rival"]);
    table.resolves(0, attacked, InstructionBody::Nothing, &[]);
    assert_eq!(table.links.seats[0].found.links.len(), 1, "équipé, rien d'autre");

    let own = table.pends(0, "faceplate", Some(SPENT), &river);
    table.answers(0, ActionKind::Activate, &[&river, "l0"]);
    table.resolves(0, own, InstructionBody::Nothing, &[]);
    assert_eq!(table.ends(), [(1, 0, Form::Equipped, 1), (3, 1, Form::Triggered, 1)]);
}

/// Un effet qui incline ou qui vainc a fait l'événement ; un combat, non.
#[test]
fn un_effet_qui_incline_ou_vainc_declenche() {
    let mut table = Table::new();
    for card in ["unit", "faceplate", "river", "program"] {
        table.answers(0, ActionKind::PlayUnit, &[card]);
    }
    let program = table.pends(0, "program", None, "");
    table.step(0, Revealed::Nothing);
    let spent = table.pends(0, "faceplate", Some(SPENT), "unit");
    table.resolves(0, program, turned("spend", "unit"), &["unit"]);
    table.resolves(0, spent, InstructionBody::Nothing, &[]);
    let defeated = table.pends(0, "river", Some(DEFEATED), "unit");
    table.resolves(0, program, defeats("unit", &[]), &["unit"]);
    table.resolves(0, defeated, InstructionBody::Nothing, &[]);
    let fought = table.pends(0, "river", Some(DEFEATED), "faceplate");
    table.step(0, Revealed::Nothing);
    table.resolves(0, fought, given(&["unit"]), &["unit"]);

    let expected = [
        (3, 0, Form::Targeted, 1),
        (3, 1, Form::Triggered, 1),
        (3, 2, Form::Triggered, 1),
        (2, 0, Form::Targeted, 1),
    ];
    assert_eq!(table.ends(), expected);
}

/// Un déclencheur créé agit au nom de la carte qui l'a créé, telle qu'elle était jouée alors.
#[test]
fn un_declencheur_cree_agit_pour_la_carte_qui_l_a_cree() {
    let mut table = Table::new();
    table.answers(0, ActionKind::PlayUnit, &["unit"]);
    let program = table.pends(0, "program", None, "");
    table.answers(0, ActionKind::PlayProgram, &["program"]);
    let created = CreatedTrigger {
        card: "program".to_owned(),
        printed: String::new(),
        at: "effects.1".to_owned(),
        timing: "end_of_this_turn",
    };
    table.step(
        0,
        Revealed::TriggerCreated {
            effect: program,
            at: "effects.1".to_owned(),
            created,
        },
    );
    // Rejouée depuis, elle a un autre play : le déclencheur reste celui du premier.
    table.answers(0, ActionKind::PlayProgram, &["program"]);
    table.state.effects.sequence += 1;
    let fired = table.state.effects.sequence;
    let one = born(fired, 0, ("", 0), "program", None, Some("effects.1"));
    table.state.effects.pending.push(one);
    table.step(0, Revealed::Nothing);
    table.resolves(0, fired, defeats("unit", &[]), &["unit"]);

    assert_eq!(table.ends(), [(1, 0, Form::Targeted, 1)]);
}

/// Une réaction a un play, rangé au tour suivant : un lien fait pendant ce tour adverse est à l'heure si l'une des deux cartes y est
/// jouée, trop tardif entre deux cartes d'avant.
#[test]
fn une_reaction_lie_et_est_liee_au_tour_suivant() {
    let mut table = Table::new();
    for unit in ["early", "back"] {
        table.answers(0, ActionKind::PlayUnit, &[unit]);
    }
    let early = table.pends(0, "early", None, "");
    table.step(0, Revealed::Nothing);
    table.passes();
    let program = table.pends(0, "program", None, "");
    table.answers(0, ActionKind::ReactPlayProgram, &["program"]);
    table.answers(0, ActionKind::ReactCallLegend, &["legend"]);
    table.resolves(0, program, given(&["back"]), &["back"]);
    table.resolves(0, early, given(&["back", "legend"]), &["back"]);

    assert_eq!(
        table.ends(),
        [
            (2, 1, Form::Targeted, 2),
            (0, 1, Form::Targeted, 2),
            (0, 3, Form::Targeted, 2),
        ],
        "`early` et `back` sont du tour 1 : leur lien à elles est trop tardif"
    );
}

/// Une Legend jouée avec les Gears qu'elle portait : ce qui est posé sur elle l'est sur son nouveau play aussi.
#[test]
fn une_legend_entre_au_field_avec_ses_gears() {
    let mut table = Table::new();
    let legend = table.state.seats[0].zones.legends[0].id.clone();
    table.answers(0, ActionKind::CallLegend, &[&legend]);
    table.answers(0, ActionKind::PlayGear, &["gear", &legend]);
    let mut gear = table.state.seats[0].zones.deck[0].clone();
    gear.id = "gear".to_owned();
    gear.equipped_to = Some(legend.clone());
    table.state.seats[0].zones.field.push(gear);
    table.answers(0, ActionKind::GoSolo, &[&legend]);

    assert_eq!(table.ends(), [(1, 0, Form::Equipped, 1), (1, 2, Form::Equipped, 1)]);
}

/// Piochée ou prise ailleurs par un effet, puis jouée : `brought` le dit ; défaussée entre-temps, plus rien.
#[test]
fn une_carte_mise_en_main_est_suivie_jusqu_a_ce_qu_elle_la_quitte() {
    let mut table = Table::new();
    let hand = &mut table.state.seats[0].zones;
    let taken = hand.deck.drain(..2).collect::<Vec<_>>();
    let [drawn, lost] = [0, 1].map(|at: usize| taken[at].id.clone());
    hand.hand = taken;
    table.answers(0, ActionKind::CallLegend, &["listener"]);
    let effect = table.pends(0, "listener", Some(PLAYED), "unit");
    table.answers(0, ActionKind::PlayUnit, &["unit"]);
    table.resolves(0, effect, InstructionBody::Nothing, &[&drawn, &lost, "not-in-hand"]);
    let fetched = InstructionBody::Moved {
        moved: vec![moved("fetched", "deck", "hand")],
    };
    table.resolves(0, effect, fetched, &["fetched"]);
    let discarded = InstructionBody::Moved {
        moved: vec![moved(&lost, "hand", "trash")],
    };
    table.resolves(0, effect, discarded, &[&lost]);
    table.passes();
    table.passes();
    for card in ["fetched", &lost, "not-in-hand", &drawn] {
        table.answers(0, ActionKind::PlayUnit, &[card]);
    }
    let [own, _] = table.links.settled([99, 99]);
    let brought: Vec<_> = own
        .brought
        .iter()
        .map(|one| (one.play, one.by, one.with, one.turn, one.step))
        .collect();

    assert_eq!(brought, [(2, 0, Some(1), 1, 3), (5, 0, Some(1), 1, 2)]);
}

struct Seen(usize);

impl Watch for Seen {
    fn stepped(&mut self, _: &StepTaken) -> Result<(), Guard> {
        self.0 += 1;
        Ok(())
    }

    fn answered(&mut self, _: &Fact, _: &[String], _: &GameState) -> Result<(), Guard> {
        self.0 += 1;
        Ok(())
    }
}

/// **Une recherche ne relève rien** : ses tirages jouent des centaines de pas, et l'observateur n'est prévenu que de ceux de la partie,
/// autant que sa trace a d'entrées. Regardée ou non, la partie et son empreinte sont les mêmes.
#[test]
fn les_tirages_d_une_recherche_ne_relevent_rien() {
    let mut linked = 0;
    for (behaviours, playouts) in [
        ([CpuBehaviour::Mcts, CpuBehaviour::Baseline], 6),
        ([CpuBehaviour::Baseline; 2], 0),
    ] {
        let search = std::num::NonZeroU32::new(playouts).map(SearchSettings::of);
        let seats = CpuSeats::new(behaviours, search).unwrap();
        let (origin, _) = games().swap_remove(0);
        let mut seen = Seen(0);
        whole_game::play_watched(&origin, seats, &mut seen, "").unwrap();
        let bare = whole_game::play(origin.clone(), Imposed::NOTHING, seats, true, "", MAX_TURNS).unwrap();
        let noted = whole_game::play_linked(origin.clone(), Imposed::NOTHING, seats, "").unwrap();

        assert_eq!((&bare.fingerprint, &bare.facts), (&noted.fingerprint, &noted.facts));
        let (bare, noted) = (bare.trace.unwrap(), noted.trace.unwrap());
        assert_eq!((bare.len(), noted.len()), (seen.0, seen.0));

        // Chaque lien relevé est à côté du pas qui le fonde, et rien d'autre n'est ajouté à la trace.
        let (_, _, plays) = whole_game::play_turned(&origin, Imposed::NOTHING, seats, 0, true, "").unwrap();
        let mut found: Vec<(usize, Value)> = Vec::new();
        for (step, (bare, noted)) in bare.iter().zip(&noted).enumerate() {
            let mut noted: Value = serde_json::from_str(noted).unwrap();
            let links = noted.as_object_mut().unwrap().remove("links");
            noted.as_object_mut().unwrap().remove("brought");
            noted.as_object_mut().unwrap().remove("turnEnd");
            assert_eq!(noted, serde_json::from_str::<Value>(bare).unwrap());
            for link in links.iter().flat_map(|links| links.as_array().unwrap()) {
                found.push((step, link.clone()));
            }
        }
        let mut expected = 0;
        for (seat, plays) in plays.iter().enumerate() {
            for link in &plays.links.links {
                let written = found.iter().any(|(step, one)| {
                    *step == link.step
                        && one["seat"] == seat
                        && one["from"]["play"] == link.from
                        && one["to"]["play"] == link.to
                        && one["form"] == serde_json::to_value(link.form).unwrap()
                });
                assert!(written, "{link:?}");
                expected += 1;
            }
        }
        assert_eq!(found.len(), expected);
        linked += expected;
    }
    assert!(linked > 0, "aucun lien dans ces parties : ce test ne garde rien");
}

/// Un tour sans Main Phase n'existe pas : ce qui y a été joué n'est d'aucune chaîne.
#[test]
fn un_play_sans_tour_n_a_pas_de_lien() {
    let mut table = Table::new();
    table.answers(0, ActionKind::PlayUnit, &["unit"]);
    table.answers(0, ActionKind::PlayGear, &["gear", "unit"]);

    assert_eq!(table.links.settled([1, 0])[0].links, []);
}
