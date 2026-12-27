//! Ce qu'une cible lit d'une carte face cachée (3.4.1, ADR 0921) : rien d'autre que son dos et ce que sa zone dit.

use super::*;
use crate::cards::ast::{Comparison, Filter};
use crate::effect::ability;
use crate::state::{self, CURRENT};

/// L'état où *Pepe Najarro* demande au siège 1 ses Legends MERC : *Alt Cunningham*, MERC, est face visible, une autre MERC et
/// *Hanako Arasaka* sont face cachée. L'autre MERC devient *V: Corporate Exile*, qui a un coût (5) et une power (8).
fn asked() -> GameState {
    let mut state = state::read(CURRENT, include_str!("../../../tests/search-merc-legends.json").trim()).unwrap();
    state.seats[1].zones.legends[0].card = "v-corporate-exile".into();

    state
}

/// Les cartes que cette cible désigne chez le siège 1, le siège de l'effet : la lecture d'un choix comme d'un compte.
fn found(state: &GameState, target: Target) -> Vec<String> {
    let book = CardBook::shared().unwrap();
    let effect = &state.effects.resolving.as_ref().unwrap().effect;
    let line = ability::line(book, &effect.source.card, effect.line, effect.id).unwrap();
    let ability = line.ability.as_ref().unwrap();
    let friendly = Target {
        allegiance: Some(Allegiance::Friendly),
        ..target
    };
    let reading = Reading::counted(state, book, effect, line, ability, "effects.0", &[], "", friendly);

    reading.printed_candidates("target").unwrap().designations
}

fn of(target_type: TargetType) -> Target {
    Target {
        types: Some(vec![target_type]),
        ..Target::default()
    }
}

fn tagged(target_type: TargetType, tag: &str) -> Target {
    Target {
        tags: Some(vec![tag.to_owned()]),
        ..of(target_type)
    }
}

fn at_least(target_type: TargetType, property: Property, value: i64) -> Target {
    Target {
        filters: Some(vec![Filter {
            property: Some(property),
            comparison: Some(Comparison::Ge),
            value: Some(value),
            reference: None,
            keyword: None,
            text: String::new(),
        }]),
        ..of(target_type)
    }
}

fn in_state(target_type: TargetType, state: State) -> Target {
    Target {
        states: Some(vec![state]),
        ..of(target_type)
    }
}

fn in_legends_area(target_type: TargetType) -> Target {
    Target {
        zone: Some(Zone::LegendsArea),
        ..of(target_type)
    }
}

#[test]
fn une_legend_face_cachee_n_a_ni_classification_ni_cout_ni_power() {
    let criteria = [
        tagged(TargetType::Legend, "MERC"),
        at_least(TargetType::Legend, Property::Cost, 1),
        at_least(TargetType::Legend, Property::Power, 1),
    ];
    let mut state = asked();
    let hidden = criteria.clone().map(|one| found(&state, one));
    assert!(hidden.iter().flatten().all(|id| id == "s1-l1"), "{hidden:?}");

    state.seats[1].zones.legends[0].face_up = true;
    for one in criteria {
        assert!(found(&state, one).contains(&"s1-l3".to_owned()));
    }
}

/// Son dos dit la Legend (3.4.1) ; son état et sa place se voient : on la compte, on la redresse, on la choisit.
#[test]
fn une_legend_face_cachee_reste_une_legend() {
    let state = asked();
    let all = ["s1-l3", "s1-l1", "s1-l2"];
    assert_eq!(found(&state, of(TargetType::Legend)), all);
    assert_eq!(found(&state, in_legends_area(TargetType::Card)), all);
    assert_eq!(found(&state, in_state(TargetType::Legend, State::Spent)), all);
    let down = found(&state, in_state(TargetType::Legend, State::FaceDown));
    assert_eq!(down, ["s1-l3", "s1-l2"]);
}

/// La power la plus basse se cherche parmi celles qui se voient.
#[test]
fn une_legend_face_cachee_n_est_jamais_la_power_la_plus_basse() {
    let state = asked();
    assert_eq!(
        found(&state, in_state(TargetType::Legend, State::LowestPower)),
        ["s1-l1"]
    );
}

/// 5.8.1.1 : une carte vendue est un Eddie, et rien d'autre (*Memory Relapse*, un Program de coût imprimé, y est).
#[test]
fn un_eddie_face_cache_n_est_qu_un_eddie() {
    let state = asked();
    let eddies: Vec<&str> = state.seats[1]
        .zones
        .eddies
        .iter()
        .map(|card| card.id.as_str())
        .collect();
    assert_eq!(found(&state, of(TargetType::Eddie)), eddies);
    assert!(found(&state, at_least(TargetType::Eddie, Property::Cost, 0)).is_empty());
}
