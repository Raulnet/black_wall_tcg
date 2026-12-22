//! `Turn\Steal` et `Turn\AttackAnswers::steal()` (fiche 3.15) : l'ouverture du Steal Step, le choix des Gigs et leur
//! déplacement ensemble. Le PHP fait foi, y compris lorsque `StealRules` offre un dé que `AttackReading::stealable()`
//! ne compte pas : les restrictions limitent le nombre à choisir, pas les candidats de l'offre.
//!
//! Le chemin servi reproduit l'état, `revealed` et la demande suivante à l'octet. Ce que les fiches ultérieures portent
//! reste nommé : restrictions portées par une ligne persistante (3.27) — celles d'un effet à durée sont lues
//! depuis la fiche 3.27 ([`super::restrictions`]) ; les lecteurs persistants de power et `StealsFewer` sont lus
//! depuis la fiche 3.25, les déclencheurs et marques d'événements servis depuis la fiche 3.29, les remplacements
//! (nouveaux, en attente ou déjà décidés) depuis la fiche 3.26 : `false` laisse le dé partir, `true` l'écrit dans
//! `revealed.prevented` et le laisse à sa place, nouveau ou en attente il ouvre le pas `open_replacement`.

use crate::cards::CardBook;
use crate::cards::ast::Verb;
use crate::effect::event::occurrence::{EventDie, Occurrence};
use crate::effect::event::seen::Seen;
use crate::fact::Fact;
use crate::referee::{ImposedStep, NotPorted, PreventedDie, Revealed, StepTaken, StolenDie, Unserved};
use crate::request::designation;
use crate::state::{Attack, DieIdentity, DieShape, GameState, GigDie, PendingRequest, RequestKind};
use crate::turn::skipped::SkippedEffect;

use super::play_rules::book;
use super::triggering::Triggering;
use super::{TurnStep, active, index, not_ported, overtime, power};

/// Le compte lu par `AttackReading::toSteal()` et la power montrée par `open_steal_step`.
#[derive(Debug, Clone, Copy)]
struct Reading {
    power: i64,
    steals: i64,
    to_choose: i64,
}

/// `Steal::next()` : tant que aucun dé n'est choisi et qu'il en reste à choisir, ouvrir la demande ; ensuite déplacer.
pub(crate) fn step(state: &GameState) -> Result<StepTaken, Unserved> {
    let Some(attack) = state.attack.clone() else {
        return Err(not_ported("le pas `steal` sans attaque en cours (le PHP lève)"));
    };
    if attack.target.is_some() {
        return Err(not_ported(
            "le pas `steal` contre une Unit : c'est le pas `fight` (fiche 3.14)",
        ));
    }
    let reading = reading(state, &attack)?;
    if attack.chosen.is_empty() && reading.to_choose > 0 {
        return Ok(open(state, reading));
    }

    move_chosen(state, &attack)
}

/// `Steal::open()` : la demande `steal` au joueur actif. `steals` est la formule brute ⌊P / 10⌋ + 1 ; seuls
/// `toChoose` tient compte des Gigs volables et de « steals 1 fewer Gig ».
fn open(state: &GameState, reading: Reading) -> StepTaken {
    let seat = active(state);
    let mut after = state.clone();
    after.request = Some(PendingRequest {
        seat,
        kind: RequestKind::Steal,
    });

    StepTaken {
        step: ImposedStep::Turn(TurnStep::OpenStealStep),
        seat: Some(seat),
        state: after,
        revealed: Revealed::OpenSteal {
            power: reading.power,
            steals: reading.steals,
            to_choose: reading.to_choose,
        },
        draws: Vec::new(),
        skipped: Vec::new(),
    }
}

/// `AttackAnswers::steal()` : ajouter le dé à `attack.chosen`, ne déplacer aucun dé, et laisser la demande ouverte
/// tant que `toSteal($chosenState) - count($chosen) - 1` est positif.
pub(crate) fn choose(state: &GameState, fact: &Fact) -> Result<GameState, NotPorted> {
    let Some(attack) = state.attack.clone() else {
        return Err(NotPorted::new(
            "un choix de Gig sans attaque en cours (`AttackReading::of()` lève en PHP)".to_owned(),
        ));
    };
    let Some(identity) = fact.designates().first().and_then(|one| designation::die_of(one)) else {
        return Err(NotPorted::new("un `steal_gig` qui ne désigne aucun dé".to_owned()));
    };
    let previous = attack.chosen.len() as i64;
    let mut chosen = attack.clone();
    chosen.chosen.push(identity);
    let mut after = state.clone();
    after.attack = Some(chosen.clone());
    let left = reading(&after, &chosen)?.to_choose - previous - 1;
    after.request = (left > 0).then_some(PendingRequest {
        seat: fact.seat(),
        kind: RequestKind::Steal,
    });

    Ok(after)
}

/// `AttackReading::toSteal()` et la power relue pour `open_steal_step`.
fn reading(state: &GameState, attack: &Attack) -> Result<Reading, NotPorted> {
    // Les lecteurs persistants de power sont lus par `power::of` depuis la fiche 3.25.
    let power = power::of(state, &attack.attacker)?;
    let steals = steals(power);
    let stealable = stealable(state, attack, power)?;
    let fewer = steals_fewer(state, &attack.attacker)?;
    let to_choose = (steals - fewer).max(0).min(stealable as i64);

    Ok(Reading {
        power,
        steals,
        to_choose,
    })
}

/// `AttackReading::steals()` : zéro à power 0, sinon ⌊P / 10⌋ + 1 (la power courante est déjà planchée à zéro).
fn steals(power: i64) -> i64 {
    if power == 0 { 0 } else { power / 10 + 1 }
}

/// `Steal::move()` : appliquer les remplacements des dés choisis (`Steal::protected()`, fiche 3.26), déplacer
/// les dés qui ont lieu dans leur ordre à la fin de la Gig area de l'attaquant, puis gagner en overtime ou
/// entendre le vol et finir l'attaque.
fn move_chosen(state: &GameState, attack: &Attack) -> Result<StepTaken, Unserved> {
    let seat = active(state);
    let book = book()?;
    let protected = protected(state, attack, book)?;
    // E8/2.21, 11.5.1.5 : un remplacement s'ouvre avant que le moindre dé ne bouge — le pas est celui du
    // remplacement, l'attaque attendant à ce pas.
    if let Some(open) = protected.open {
        return Ok(StepTaken {
            step: ImposedStep::Effect(open.step),
            seat: Some(open.seat),
            state: open.state,
            revealed: crate::effect::replacement::revealed_opened(open.opened),
            draws: Vec::new(),
            skipped: Vec::new(),
        });
    }
    let mut after = protected.state;
    let defending = index(1 - seat);
    let area = after.seats[defending].zones.gig.clone();
    let mut moved: Vec<GigDie> = Vec::new();
    for identity in &protected.chosen {
        let Some(die) = area.iter().find(|die| names(identity, die)) else {
            return Err(NotPorted::new(format!(
                "The {} of seat {} is not in the defending Gig area (11.5.1.4).",
                shape_str(identity.shape),
                identity.owner
            ))
            .into());
        };
        moved.push(die.clone());
    }
    after.seats[defending].zones.gig = area
        .iter()
        .filter(|die| !protected.chosen.iter().any(|identity| names(identity, die)))
        .cloned()
        .collect();
    after.seats[index(seat)].zones.gig.extend(moved.iter().cloned());

    let stolen = moved
        .iter()
        .map(|die| StolenDie {
            die: designation::die(&DieIdentity {
                owner: die.owner,
                shape: die.shape,
            }),
            owner: die.owner,
            value: die.value,
        })
        .collect();

    // `OvertimeWin::winner($after)` puis `checked($after->withAttack(null))` ([`overtime`], fiche 3.16) : la victoire
    // est instantanée et le vol n'est pas entendu. Sinon `Steal::heard()` ENTEND le vol sur l'état après le
    // déplacement, avant la fin de l'attaque (fiche 3.29).
    let mut skipped: Vec<SkippedEffect> = Vec::new();
    if overtime::winner(&after).is_some() {
        after.attack = None;
        after = overtime::checked(after);
    } else {
        let (heard, heard_skipped) = steal_heard(&after, &attack.attacker, &moved, seat)?;
        after = heard;
        skipped = heard_skipped;
    }

    Ok(StepTaken {
        step: ImposedStep::Turn(TurnStep::Steal),
        seat: Some(seat),
        state: after,
        revealed: Revealed::Steal {
            stolen,
            prevented: protected.prevented,
        },
        draws: Vec::new(),
        skipped,
    })
}

/// Le résultat de `Steal::protected()` — l'état épuré de ses marques, les dés dont le vol a lieu, ceux empêchés,
/// et le remplacement ouvert s'il y en a un.
struct Protected {
    state: GameState,
    chosen: Vec<DieIdentity>,
    prevented: Vec<PreventedDie>,
    open: Option<OpenedSteal>,
}

/// Un remplacement ouvert par le pas `steal` — le pas à prendre, le siège qu'il montre, l'état ouvert et ce
/// qu'il montre.
struct OpenedSteal {
    step: crate::effect::EffectStep,
    seat: i64,
    state: GameState,
    opened: crate::referee::ReplacementOpened,
}

/// `Steal::protected()` (E8/2.21, 11.5.1.5, 11.5.1.6, ADR 0528) : chaque Gig choisi, **avant que aucun ne
/// bouge**, rencontre ses remplacements « would be stolen » (`Replacements::pass()`) : le premier encore à
/// décider s'ouvre (`open_replacement`, ou `order_replacements` demandé, 10.28.1), l'attaque attendant à ce
/// pas ; tous décidés, un Gig dont le vol a été remplacé reste où il est et les autres bougent ensemble.
fn protected(state: &GameState, attack: &Attack, book: &CardBook) -> Result<Protected, Unserved> {
    if attack.chosen.is_empty() {
        return Ok(Protected {
            state: state.clone(),
            chosen: Vec::new(),
            prevented: Vec::new(),
            open: None,
        });
    }
    let seat = 1 - active(state);
    let actions: Vec<crate::effect::replacement::Action> = attack
        .chosen
        .iter()
        .map(|die| crate::effect::replacement::Action::steal(seat, die.clone(), Some(attack.attacker.clone())))
        .collect();
    let pass = crate::effect::replacement::pass(state, &actions, book)?;
    if let (Some(mark), Some(for_action)) = (pass.open.clone(), pass.for_action.clone()) {
        let (opened, revealed) = crate::effect::replacement::open(&pass.state, &mark, &for_action, book)?;
        let step = revealed.step();
        let controller = revealed.controller();
        return Ok(Protected {
            state: opened.clone(),
            chosen: attack.chosen.clone(),
            prevented: Vec::new(),
            open: Some(OpenedSteal {
                step,
                seat: controller,
                state: opened,
                opened: revealed,
            }),
        });
    }
    // `array_values(array_filter($chosen, fn ($die) => !$pass->replaces(Action::steal($seat, $die, $attacker))))`.
    let kept: Vec<DieIdentity> = attack
        .chosen
        .iter()
        .filter(|die| {
            let action =
                crate::effect::replacement::Action::steal(seat, (*die).clone(), Some(attack.attacker.clone()));
            !pass.replaces(&action)
        })
        .cloned()
        .collect();
    // `$prevented = array_map(fn (Action $action) => $action->toArray()['dice'][0], $pass->replaced)`.
    let prevented: Vec<PreventedDie> = pass
        .replaced
        .iter()
        .filter_map(|action| action.die.as_ref())
        .map(|die| PreventedDie {
            owner: die.owner,
            shape: shape_str(die.shape).to_owned(),
        })
        .collect();

    Ok(Protected {
        state: crate::effect::replacement::cleared(&pass.state, &actions),
        chosen: kept,
        prevented,
        open: None,
    })
}

/// `AttackReading::stealable()` (E8/2.23.2, 11.5.1.3) : les Gigs de la Gig area défensive que l'attaquant peut
/// voler — tous, sauf ceux qu'une interdiction de vol en vigueur lui barre (`Restrictions::barsSteal()` et
/// `StealFilter`, lus par le lecteur des restrictions [`super::restrictions`], fiche 3.27 ; sa ligne
/// persistante reste « non portée », fiche 3.27). Une attaque sur la Gig area est toujours déclarée (FAQ A60) :
/// elle vole moins, ou rien. Le compte seulement est lu ici, comme `toSteal()` ne le compte.
fn stealable(state: &GameState, attack: &Attack, power: i64) -> Result<usize, NotPorted> {
    let active = active(state);
    let defending = &state.seats[index(1 - active)].zones.gig;
    let mut count = 0;
    for die in defending {
        if super::restrictions::bars_steal(state, &attack.attacker, active, power, die)?.is_none() {
            count += 1;
        }
    }

    Ok(count)
}

/// `StealsFewer::of()` (fiche 3.25) : combien de Gigs l'attaquant vole en moins maintenant — porté par
/// [`crate::effect::persistent::steals_fewer`].
pub(crate) fn steals_fewer(state: &GameState, attacker: &str) -> Result<i64, NotPorted> {
    let book = super::play_rules::book()?;
    crate::effect::persistent::steals_fewer(state, book, attacker)
}

/// `Steal::heard()` (E8/2.18, 11.5.1.7, 9.20.2) : les Gigs déplacés, le vol ENTENDU — l'attaquant acteur, chaque dé
/// avec sa valeur APRÈS et le siège qui le controlled AVANT (`1 - $active`, 11.5.1.6.2) — puis l'attaque finie.
/// Chaque ligne rencontrée devient en attente ou reste sautée et nommée ; la demande rouverte par
/// `AttackReading::ended()` reste fermée si un effet est en attente (`$heard->count > 0`, 9.23, 9.24, 10.11.1).
fn steal_heard(
    state: &GameState,
    attacker: &str,
    moved: &[GigDie],
    active: i64,
) -> Result<(GameState, Vec<SkippedEffect>), NotPorted> {
    // `[] === $moved` : rien à entendre, l'attaque finit (`AttackReading::ended($after)`).
    if moved.is_empty() {
        return Ok((ended(state, active), Vec::new()));
    }
    let book = book()?;
    let triggering = Triggering::new(book);
    // `$dice = array_map(fn ($die) => ['die' => new DieIdentity($die->owner, $die->shape), 'value' => $die->value,
    // 'seat' => 1 - $active], $moved)`.
    let dice: Vec<EventDie> = moved
        .iter()
        .map(|die| EventDie {
            die: DieIdentity {
                owner: die.owner,
                shape: die.shape,
            },
            value: die.value,
            seat: 1 - active,
        })
        .collect();
    // `$seen = $this->triggering?->seen($after, $attacker)` ; `$event = null === $seen ? null : new
    // Occurrence('steal', $active, $seen, null, $dice)` — l'attaquant ACTEUR, aucune cible.
    let Some(seen) = Seen::of(state, attacker)? else {
        // Le chemin « palier B » du PHP (`AttackReading::skipped()`) : corpus-mort, l'attaquant est au terrain.
        return Err(NotPorted::new(format!(
            "l'attaquant `{attacker}`, absent de l'état après le vol (`Seen::of()` le nulle — le PHP bascule
            alors sur la lecture sautée du palier B, non portée)"
        )));
    };
    let event = Occurrence {
        verb: Verb::Steal,
        seat: active,
        actor: Some(seen),
        target: None,
        dice,
        keyword: None,
    };
    let heard = triggering.heard(state, &event, None)?;
    // `$ended = AttackReading::ended($heard->state)` ; `$heard->count > 0 ? $ended->withRequest(null) : $ended`.
    let mut after = ended(&heard.state, active);
    if heard.count > 0 {
        after.request = None;
    }

    Ok((after, heard.skipped))
}

/// `AttackReading::ended()` : l'attaque finie, la demande `main_phase` du joueur du tour rouverte (9.21 → 9.24).
fn ended(state: &GameState, active: i64) -> GameState {
    let mut after = state.clone();
    after.attack = None;
    after.request = Some(PendingRequest {
        seat: active,
        kind: RequestKind::MainPhase,
    });
    after
}

/// `DieIdentity::names()` : même propriétaire et même forme.
fn names(identity: &DieIdentity, die: &GigDie) -> bool {
    identity.owner == die.owner && identity.shape == die.shape
}

/// La chaîne de `DieShape`, celle des désignations et du JSON.
pub(crate) fn shape_str(shape: DieShape) -> &'static str {
    match shape {
        DieShape::D4 => "d4",
        DieShape::D6 => "d6",
        DieShape::D8 => "d8",
        DieShape::D10 => "d10",
        DieShape::D12 => "d12",
        DieShape::D20 => "d20",
    }
}
