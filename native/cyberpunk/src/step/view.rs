//! `CyberpunkStepView` — la forme d'un pas : `imposed` (un pas des règles), `answer` (la réponse acceptée d'un siège) ou
//! `concession`. Le sens de chaque clef est dans `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkStepView.php#forme` ;
//! l'ordre des clefs est celui du PHP.
//!
//! Rien n'est masqué ici : c'est [`super::mask`].

use super::moved;
use crate::effect::EffectStep;
use crate::fact::Fact;
use crate::invariants::value;
use crate::ordered::Ordered;
use crate::referee::{Answer, ImposedStep, StepTaken};
use crate::request::{ActionKind, RequestKind, designation};
use crate::setup::SetupStep;
use crate::state::{GameState, ZoneKind};
use crate::turn::TurnStep;

/// `CyberpunkStepView::HEARD` : les verbes dont l'événement est entendu, leur vue porte `skipped` et `pending`.
const HEARD: [&str; 7] = ["defeat", "steal", "spend", "adjust", "increase", "decrease", "swap"];

/// `CyberpunkStepView::TIE`, l'égalité des deux d20 (7.5.1).
pub const TIE: &str = "Égalité · on relance";

/// `CyberpunkStepView::CONCEDE` : l'identifiant d'une concession, qu'aucune offre ne porte (1.16).
pub const CONCEDE: &str = "concede";

/// `CyberpunkStepView::PILES` : les piles de `shuffle_and_draw`, dans l'ordre de leurs tirages.
const PILES: [(ZoneKind, i64); 4] = [
    (ZoneKind::Deck, 0),
    (ZoneKind::Deck, 1),
    (ZoneKind::Legends, 0),
    (ZoneKind::Legends, 1),
];

/// `CyberpunkStepView::imposed()`.
pub fn imposed(taken: &StepTaken, before: &GameState) -> Ordered {
    let after = &taken.state;
    let mut view = Ordered::object([("kind", "imposed".into())]);
    if let Ordered::Object(entries) = Ordered::of(&taken.payload()) {
        for (key, value) in entries {
            view.set(&key, value);
        }
    }
    if let (None, Some(result)) = (&before.result, &after.result) {
        view.set("ended", Ordered::of(result));
    }
    match taken.step {
        ImposedStep::Setup(SetupStep::ShuffleAndDraw) => {
            view.set("shuffled", shuffled(&PILES, &taken.draws));
            drawn_with_label(&mut view, before, after);
        }
        ImposedStep::Setup(SetupStep::MulliganRedraw) => {
            let pile = (ZoneKind::Deck, taken.seat.unwrap_or(0));
            view.set("shuffled", shuffled(&[pile], &taken.draws));
            drawn_with_label(&mut view, before, after);
        }
        ImposedStep::Setup(SetupStep::SpendLegends) => view.set("spent", moved::spent(before, after)),
        ImposedStep::Setup(SetupStep::RollForChooser) => {
            let chooser = view.get("revealed").and_then(|revealed| revealed.get("chooser"));
            let tie = matches!(chooser, None | Some(Ordered::Null));
            view.set("label", tie.then_some(TIE));
        }
        ImposedStep::Turn(TurnStep::Ready) => view.set("readied", moved::readied(before, after)),
        ImposedStep::Turn(TurnStep::Draw) => drawn_with_label(&mut view, before, after),
        ImposedStep::Effect(EffectStep::ResolveInstruction) => resolved(&mut view, taken, before),
        ImposedStep::Turn(TurnStep::Fight) => {
            let fought = before.attack.as_ref().map(|attack| {
                Ordered::object([
                    ("attacker", attack.attacker.as_str().into()),
                    ("target", attack.target.as_deref().into()),
                ])
            });
            view.set("fought", fought);
            heard(&mut view, taken, before);
        }
        ImposedStep::Turn(TurnStep::Steal | TurnStep::StartOfTurnEffects | TurnStep::EndOfTurnTriggers) => {
            heard(&mut view, taken, before);
        }
        ImposedStep::Turn(TurnStep::LoseLag) => {
            let unlagged = moved::turned(before, after, |was, is| was.lag && !is.lag);
            view.set("unlagged", unlagged);
        }
        ImposedStep::Turn(TurnStep::ResetTurnActions) => {
            let flipped = moved::turned(before, after, |was, is| was.face_up && !is.face_up);
            view.set("flipped", flipped);
        }
        _ => {}
    }

    view
}

/// `resolve_instruction` : ce qu'un verbe `draw` a pioché, ce qu'un verbe entendu a sauté et mis en attente.
fn resolved(view: &mut Ordered, taken: &StepTaken, before: &GameState) {
    let verb = view.get("revealed").and_then(|revealed| revealed.get("verb"));
    let verb = verb.and_then(Ordered::text).unwrap_or_default().to_owned();
    if verb == "draw" {
        drawn_with_label(view, before, &taken.state);
    } else {
        view.set("drawn", Ordered::List(Vec::new()));
    }
    if HEARD.contains(&verb.as_str()) {
        heard(view, taken, before);
    }
}

fn heard(view: &mut Ordered, taken: &StepTaken, before: &GameState) {
    view.set("skipped", Ordered::of(&taken.skipped));
    view.set("pending", moved::pending(before, &taken.state));
}

/// `CyberpunkStepView::conceded()`.
pub fn conceded(seat: i64, after: &GameState) -> Ordered {
    Ordered::object([
        ("kind", "concession".into()),
        ("seat", seat.into()),
        ("rule", "1.16".into()),
        ("actionId", CONCEDE.into()),
        ("ended", Ordered::of(&after.result)),
    ])
}

/// `CyberpunkStepView::answer()`, sur la réponse rejouée.
pub fn answer(fact: &Fact, decided_by: Option<&str>, before: &GameState, answer: &Answer) -> Ordered {
    let mut view = Ordered::object([
        ("kind", "answer".into()),
        ("seat", fact.seat().into()),
        ("request", fact.kind().as_str().into()),
        ("rule", fact.option().rule().into()),
        ("actionId", fact.action_id().into()),
        ("decidedBy", decided_by.into()),
    ]);
    if fact.kind().is_effect() {
        view.set("about", about(fact, before));
        view.set("chosen", fact.designates().to_vec());
        return view;
    }
    gesture(&mut view, fact, before, answer);

    view
}

/// Ce qu'un geste de la mise en place ou du tour a fait.
fn gesture(view: &mut Ordered, fact: &Fact, before: &GameState, answer: &Answer) {
    let after = &answer.state;
    let piece = || fact.designates().first().map(String::as_str).unwrap_or_default();
    let attack = after.attack.as_ref();
    match fact.option() {
        ActionKind::UseMulligan => view.set("returned", moved::hand(before, fact.seat())),
        ActionKind::RollGig => return view.set("rolled", moved::rolled(before, after, fact.seat())),
        ActionKind::SellForTurn => return view.set("sold", piece()),
        ActionKind::EndReactStep => return view.set("next", attack.map(|attack| value(&attack.step))),
        ActionKind::StealGig => return view.set("chosen", piece()),
        ActionKind::CallLegend | ActionKind::ReactCallLegend => {
            view.set("paid", answer.paid.clone());
            view.set("called", moved::called(after, fact.seat(), piece()));
        }
        ActionKind::PlayUnit
        | ActionKind::PlayGear
        | ActionKind::PlayProgram
        | ActionKind::PlayLegend
        | ActionKind::GoSolo
        | ActionKind::ReactPlayProgram => {
            view.set("paid", answer.paid.clone());
            view.set("played", moved::Played::of(after, fact.seat(), piece()).written());
        }
        ActionKind::Attack => {
            let gig_area = || designation::gig_area(1 - after.active_seat.unwrap_or(0));
            let target = attack.and_then(|attack| attack.target.clone()).unwrap_or_else(gig_area);
            let attacker = attack.map(|attack| attack.attacker.as_str()).unwrap_or_default();
            view.set(
                "attack",
                Ordered::object([("attacker", attacker.into()), ("target", target.into())]),
            );
        }
        ActionKind::Block => {
            let from = before.attack.as_ref().and_then(|attack| attack.target.clone());
            let blocked = Ordered::object([
                ("unit", piece().into()),
                ("attacker", attack.map(|attack| attack.attacker.as_str()).into()),
                (
                    "from",
                    from.unwrap_or_else(|| designation::gig_area(fact.seat())).into(),
                ),
            ]);
            view.set("blocked", blocked);
        }
        ActionKind::Activate | ActionKind::ReactActivate => {
            view.set("paid", answer.paid.clone());
            let resolving = after.effects.resolving.as_ref();
            view.set(
                "activated",
                resolving.map(|resolution| moved::effect(&resolution.effect)),
            );
        }
        _ => return,
    }
    if fact.option() != ActionKind::UseMulligan {
        view.set("skipped", Ordered::of(&answer.skipped));
        view.set("pending", moved::pending(before, after));
    }
}

/// `CyberpunkStepView::effectAnswer()` : l'effet qui se résolvait à la demande, `null` pour `order_effects`, qui nomme
/// celui qu'elle ouvre.
fn about(fact: &Fact, before: &GameState) -> Ordered {
    let Some(resolution) = &before.effects.resolving else {
        return Ordered::Null;
    };
    if fact.kind() == RequestKind::OrderEffects {
        return Ordered::Null;
    }
    let mut about = moved::effect(&resolution.effect);
    about.set("at", resolution.next.as_str());

    about
}

fn shuffled(piles: &[(ZoneKind, i64)], draws: &[i64]) -> Vec<Ordered> {
    let pile = |(index, (zone, seat)): (usize, &(ZoneKind, i64))| {
        Ordered::object([
            ("seat", (*seat).into()),
            ("zone", value(zone).into()),
            ("rank", draws.get(index).copied().into()),
        ])
    };

    piles.iter().enumerate().map(pile).collect()
}

/// `drawn` et son `label`, « Pioche N » : `null` quand rien n'est pioché ou que deux sièges n'en ont pas pioché autant.
fn drawn_with_label(view: &mut Ordered, before: &GameState, after: &GameState) {
    let drawn = moved::drawn(before, after);
    let count = drawn.first().map(|(_, cards)| cards.len());
    let same = count.filter(|count| drawn.iter().all(|(_, cards)| cards.len() == *count));
    let written: Vec<Ordered> = drawn
        .into_iter()
        .map(|(seat, cards)| Ordered::object([("seat", seat.into()), ("cards", cards.into())]))
        .collect();
    view.set("drawn", written);
    view.set("label", same.map(|count| format!("Pioche {count}")));
}
