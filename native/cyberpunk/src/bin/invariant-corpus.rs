//! `invariant-corpus` — la preuve des invariants de l'état (cyberpunk E11/2.2) sur le corpus de la fiche 1.2 : chaque
//! état exporté par le PHP (`cyberpunk:state:export`) est relu, puis vérifié par [`invariants::violations`] et comparé
//! à l'origine de sa partie (la première ligne de son fichier) par [`invariants::conservation`].
//!
//! ```text
//! invariant-corpus DOSSIER     # DOSSIER : celui de l'export, avec son manifest.json et son invariants.txt
//! ```
//!
//! Le PHP a écrit à côté du corpus ce que SES invariants y rapportent (`cyberpunk:invariants:vector --corpus`,
//! `invariants.txt`, une ligne `{fichier}:{ligne} {message}`). Le Rust écrit les mêmes lignes et doit les écrire à
//! l'identique : le corpus est celui du PHP, les invariants qu'il rompt aussi, et le Rust reproduit le PHP tel qu'il
//! est. Code 1 au premier écart avec le PHP — jamais parce qu'un état rompt un invariant que le PHP rompt aussi : ces
//! états sont publiés, comptés, et chaque ligne imprimée.
//!
//! La sortie publie ensuite, invariant par invariant, combien d'états portent ce qu'il inspecte (une attaque, une
//! demande de ce genre, un Gear équipé…) : un invariant à zéro n'est approché par aucun état du corpus, et seul son cas
//! du vecteur de test le tient.

use std::collections::BTreeMap;
use std::fs;
use std::path::Path;
use std::process::ExitCode;

use engine_cyberpunk::invariants::{self, Invariant};
use engine_cyberpunk::state::{self, GameState, RequestKind};
use serde_json::Value;

fn main() -> ExitCode {
    let Some(dir) = std::env::args().nth(1) else {
        eprintln!("usage : invariant-corpus DOSSIER");
        return ExitCode::from(2);
    };
    match run(Path::new(&dir)) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::from(1),
        Err(message) => {
            eprintln!("invariant-corpus : {message}");
            ExitCode::from(2)
        }
    }
}

#[derive(Default)]
struct Tally {
    states: usize,
    holding: usize,
    broken: usize,
}

fn run(dir: &Path) -> Result<bool, String> {
    let manifest = fs::read_to_string(dir.join("manifest.json")).map_err(|e| format!("manifest.json : {e}"))?;
    let manifest: Value = serde_json::from_str(&manifest).map_err(|e| format!("manifest.json : {e}"))?;
    let version = manifest["version"].as_str().ok_or("manifest.json : pas de version")?;
    let files = manifest["files"].as_array().ok_or("manifest.json : pas de fichiers")?;
    let mut tallies: BTreeMap<String, Tally> = BTreeMap::new();
    let mut written: Vec<String> = Vec::new();
    let mut approached: BTreeMap<&'static str, usize> = Invariant::ALL.iter().map(|one| (one.id(), 0)).collect();
    for file in files {
        let path = file["path"].as_str().ok_or("manifest.json : un fichier sans chemin")?;
        let group = path.split('/').next().unwrap_or(path).to_owned();
        let tally = tallies.entry(group).or_default();
        let content = fs::read_to_string(dir.join(path)).map_err(|e| format!("{path} : {e}"))?;
        let mut origin: Option<GameState> = None;
        for (index, line) in content.lines().enumerate() {
            let read = state::read(version, line).map_err(|refusal| format!("{path}:{} : {refusal}", index + 1))?;
            let origin = origin.get_or_insert_with(|| read.clone());
            let mut found = invariants::violations(&read);
            found.extend(invariants::conservation(origin, &read));
            for one in Invariant::ALL {
                if approaches(*one, &read) {
                    *approached.get_mut(one.id()).expect("chaque invariant compté") += 1;
                }
            }
            tally.states += 1;
            if found.is_empty() {
                tally.holding += 1;
            } else {
                tally.broken += 1;
                for one in &found {
                    println!("{path}:{} [{}] {}", index + 1, one.invariant.id(), one.message);
                    written.push(format!("{path}:{} {}", index + 1, one.message));
                }
            }
        }
    }
    print(version, &tallies, &approached);
    let php = fs::read_to_string(dir.join("invariants.txt")).map_err(|e| format!("invariants.txt : {e}"))?;
    let php: Vec<&str> = php.lines().collect();
    let same = php.len() == written.len() && php.iter().zip(&written).all(|(a, b)| a == b);
    println!();
    if same {
        println!(
            "Identiques au PHP : {} lignes sur {} (invariants.txt).",
            written.len(),
            php.len()
        );
    } else {
        let at = php.iter().zip(&written).take_while(|(a, b)| a == b).count();
        eprintln!(
            "Écart avec le PHP à la ligne {} : PHP « {} », Rust « {} » ({} lignes PHP, {} Rust)",
            at + 1,
            php.get(at).unwrap_or(&"(rien)"),
            written.get(at).map_or("(rien)", String::as_str),
            php.len(),
            written.len()
        );
    }
    Ok(same)
}

fn print(version: &str, tallies: &BTreeMap<String, Tally>, approached: &BTreeMap<&'static str, usize>) {
    println!(
        "Invariants de l'état — {} portés, vérifiés sur le corpus du contrat {version}",
        Invariant::ALL.len()
    );
    println!("| Groupe | États vérifiés | Tenus | Rompus |");
    println!("|---|---:|---:|---:|");
    let mut total = Tally::default();
    for (name, tally) in tallies {
        println!("| {name} | {} | {} | {} |", tally.states, tally.holding, tally.broken);
        total.states += tally.states;
        total.holding += tally.holding;
        total.broken += tally.broken;
    }
    println!(
        "| **total** | {} | {} | {} |",
        total.states, total.holding, total.broken
    );
    println!();
    println!("| Invariant | Place PHP | États qui portent ce qu'il inspecte |");
    println!("|---|---|---:|");
    for one in Invariant::ALL {
        println!("| `{}` | `{}` | {} |", one.id(), one.php(), approached[one.id()]);
    }
    let never: Vec<&str> = Invariant::ALL
        .iter()
        .filter(|one| approached[one.id()] == 0)
        .map(|one| one.id())
        .collect();
    println!();
    println!("Approchés par aucun état : {} — {}", never.len(), never.join(", "));
}

/// L'état porte-t-il ce que l'invariant inspecte ? Une lecture de l'état, sans verdict : c'est ce qui dit si le corpus
/// exerce un invariant ou si seul son cas du vecteur le tient.
fn approaches(invariant: Invariant, state: &GameState) -> bool {
    use Invariant::*;
    let cards = || {
        state.seats.iter().flat_map(|seat| {
            let z = &seat.zones;
            [&z.hand, &z.deck, &z.field, &z.legends, &z.eddies, &z.trash, &z.removed]
                .into_iter()
                .flat_map(|cards| cards.iter())
        })
    };
    let kind = state.request.as_ref().map(|request| request.kind);
    let is = |wanted: &[RequestKind]| kind.is_some_and(|kind| wanted.contains(&kind));
    let effects = &state.effects;
    let instances = effects.pending.len() + effects.resolving.iter().count() + effects.suspended.iter().count();
    let attack = state.attack.as_ref();
    match invariant {
        IdentityTwice | CardLeft | CardChanged | CardFromNowhere | CardReadiness | SixDice | EmptyFixerTurns => true,
        CardFaceUpHidden => state
            .seats
            .iter()
            .any(|s| !s.zones.hand.is_empty() || !s.zones.deck.is_empty()),
        PileFaceDown | PileOwner => state
            .seats
            .iter()
            .any(|s| !s.zones.trash.is_empty() || !s.zones.removed.is_empty()),
        FixedDieOwner | FixedDieValue => state.seats.iter().any(|s| !s.zones.fixer.is_empty()),
        BeforeFirstTurn | ActionsBeforeFirstTurn | EffectBeforeFirstTurn => state.turn == 0,
        TurnFields => state.turn > 0,
        FirstTurnFirstPlayer => state.turn == 1,
        LagOutside => cards().any(|card| card.lag),
        EquippedOutside | EquippedHolderMissing | EquippedToEquipped | EquippedLags => {
            cards().any(|card| card.equipped_to.is_some())
        }
        EquippedFaceDownLegend => state
            .seats
            .iter()
            .any(|s| s.zones.legends.iter().any(|card| card.equipped_to.is_some())),
        SoldNotOwn => state.seats.iter().any(|s| s.sold_this_turn.is_some()),
        EddiesFaceUp => state
            .seats
            .iter()
            .any(|s| s.zones.eddies.iter().any(|card| card.face_up)),
        CalledNotOwn => state.seats.iter().any(|s| s.called_this_turn.is_some()),
        AttackOutsideMain | AttackerNotInField | FightOrSteal => attack.is_some(),
        TargetNotInField => attack.is_some_and(|a| a.target.is_some()),
        ChosenOutsideSteal | ChosenTwice => attack.is_some_and(|a| !a.chosen.is_empty()),
        OvertimeTooSoon => state.overtime,
        EndedAsks | OvertimeWin => state.result.is_some(),
        TieNotEmptyDeck => state.result.as_ref().is_some_and(|r| r.winner.is_none()),
        StepOutsidePhase => state.phase_step.is_some(),
        TurnRequestBeforeTurn => kind.is_some() && !is(&[RequestKind::FirstOrSecond, RequestKind::Mulligan]),
        SetupRequestInTurn => is(&[RequestKind::FirstOrSecond, RequestKind::Mulligan]),
        FirstOrSecondDecided => is(&[RequestKind::FirstOrSecond]),
        MulliganUndecided => is(&[RequestKind::Mulligan]),
        RollInEmptyFixer | RollInBeforeDraw => is(&[RequestKind::RollIn]),
        MainPhaseInAttack => is(&[RequestKind::MainPhase]),
        RequestOutsidePhase | RequestToNonTurnPlayer => is(&[RequestKind::RollIn, RequestKind::MainPhase]),
        ReactOutsideStep | ReactToAttacker => is(&[RequestKind::React]),
        StealOutsideStep | StealToDefender | StealNothingLeft => is(&[RequestKind::Steal]),
        ChoiceWithoutResolution => is(&[
            RequestKind::OptionalEffect,
            RequestKind::ChooseTargets,
            RequestKind::ChooseOption,
            RequestKind::ChooseNumber,
        ]),
        OrderWhileResolving | OrderFewerThanTwo => is(&[RequestKind::OrderEffects]),
        ReplacementsNotSeveral => is(&[RequestKind::OrderReplacements]),
        PendingOutOfOrder => !effects.pending.is_empty(),
        ResolvingStillPending => instances >= 2,
        RankedBeyondSequence => instances > 0,
        ResolverIdle => effects.resolver.is_some(),
        SourceNotInGame => instances > 0 || !effects.lasting.is_empty() || !effects.delayed.is_empty(),
        NamedNotInGame => {
            effects
                .pending
                .iter()
                .any(|e| e.bound.iter().any(|b| !b.cards.is_empty()))
                || effects.resolving.is_some()
                || effects.suspended.is_some()
                || !effects.lasting.is_empty()
                || !effects.delayed.is_empty()
                || !effects.replaced.is_empty()
                || effects.once_per_turn.iter().any(|m| m.about.is_some())
        }
        TurnActionWhileBusy => {
            (!effects.pending.is_empty() || effects.resolving.is_some())
                && is(&[
                    RequestKind::RollIn,
                    RequestKind::MainPhase,
                    RequestKind::React,
                    RequestKind::Steal,
                ])
        }
        LastingOutlived => !effects.lasting.is_empty(),
        DelayedOutlived => !effects.delayed.is_empty(),
        MarkTwiceOrStale => !effects.once_per_turn.is_empty(),
    }
}
