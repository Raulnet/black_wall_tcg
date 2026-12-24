//! Les verbes de zone (fiche 3.21), portés depuis `src/Plugin/CyberpunkTCG/Game/Effect/Handler/` :
//! `DrawHandler` (`draw`), `DiscardHandler` (`discard`), `TrashHandler` (`trash`),
//! `BottomDeckHandler` (`bottom_deck`, « Bottom-deck it after you play it » compris), `ReturnHandler`
//! (`return`), `MoveHandler` (`move`), et les trois verbes qui ne déplacent rien — `SearchHandler`
//! (`search`), `LookAtHandler` (`look_at`), `RevealHandler` (`reveal`) — par `Shown`, avec `Moves` le
//! déplacement commun. Ce port de `Moves` est PARTAGÉ avec la fiche 3.23 : ses verbes `sell` et `add`
//! y poussent les cartes vers l'Eddies area ou la main (`MoveTo::Eddies`, `MoveTo::Hand`) — un seul
//! port, aucun doublon. Chaque gestionnaire reproduit sa lecture du PHP, messages compris ; ce qu'il
//! lirait et que le Rust ne porte pas encore rend `NotPorted` en nommant la fiche qui le portera.
//!
//! **Les gardes sont amont, pas dans ce module** (review 3.21) : aucun de ces gestionnaires PHP ne lit
//! `Restrictions`, `Gestures`, `Replaced` ni `Replacements` au niveau du verbe. Les gardes qui précèdent
//! [`HANDLERS`] sont celles de l'exécuteur ([`super::executor`]) : une ligne de remplacement s'y résout depuis
//! la fiche 3.26, et `restriction_applies` sert AVANT le match des verbes une instruction que la modalité
//! confie à `RestrictionHandler` (3.24, qui ÉCRIT la restriction — [`super::choice_verbs`]), après
//! `prevents()` (3.26). Les refus de ce module sont défensifs : une forme que le registre des verdicts
//! a déjà écartée à la pendaison, le message du PHP à l'appui.
//!
//! Le hasard du mélange du bas de deck (11.15.1.3) est celui que l'arbitre a composé une fois et threadé
//! jusqu'ici (`Resolving::$chance` du PHP). En cours de tour, une partie déclarée lit ses jets de Gig À L'ÉTAT
//! (`DeclaredSetupDraws::at()` au tour 1 ou plus, jamais au rang) : le mélange y est refusé avec l'erreur
//! exacte du PHP — `RefusedDraw` si un jet y est déclaré, `UndeclaredDraw` sinon — que [`bottom`] fait
//! remonter par le canal du hasard (`Unserved::Chance`), prouvée par les deux cas d'erreur du vecteur
//! (review 3.21, doute 5 fermé).

use crate::cards::CardBook;
use crate::cards::ast::{
    Amount, CardType, Instruction, Link, Node, Order, Position, Ref, Resolution, Role, Target, TargetType, Verb, Zone,
    ZoneOwner,
};
use crate::cards::keys::Keyed;
use crate::chance::{Chance, Draw, GigRoll};
use crate::effect::event::seen;
use crate::referee::{InstructionBody, InstructionMoved, NotPorted, Unserved};
use crate::state::{CardInstance, EffectDuration, GameEnd, GameResult, GameState, LastingEffect, Readiness, ZoneKind};

use super::condition::{Frame, Resolving};
use super::forms::{self, Unread};
use super::handlers::VerbHandler;
use super::verbs::{self, Resolved, wrap};
use super::{asked, counting, designated, targets};

/// Les gestionnaires des verbes de zone : ce que chacun ne lit pas d'une instruction, et ce qu'il fait — la déclaration
/// et le code, d'une seule entrée ([`super::handlers`]). L'exécuteur a déjà résolu une ligne de remplacement (3.26) et
/// servi une instruction que la modalité confie à `RestrictionHandler` (3.24).
pub const HANDLERS: &[VerbHandler] = &[
    VerbHandler {
        verb: Verb::Draw,
        unread: draw_unread,
        resolve: |state, frame, _, node, at| Ok(wrap(draw(state, frame, node, at)?)),
    },
    VerbHandler {
        verb: Verb::Discard,
        unread: discard_unread,
        resolve: |state, frame, _, node, at| discard(state, frame, node, at).map(wrap),
    },
    VerbHandler {
        verb: Verb::Trash,
        unread: trash_unread,
        resolve: |state, frame, _, node, at| trash(state, frame, node, at).map(wrap),
    },
    VerbHandler {
        verb: Verb::BottomDeck,
        // L'`enum` fermée du CardAst n'a que l'ordre au hasard, celui que le verbe tire.
        unread: |instruction| forms::node(instruction, &["target", "order"]),
        resolve: |state, frame, _, node, at| bottom_deck(state, frame, node, at).map(wrap),
    },
    VerbHandler {
        verb: Verb::Return,
        unread: return_unread,
        resolve: |state, frame, _, node, at| return_verb(state, frame, node, at).map(wrap),
    },
    VerbHandler {
        verb: Verb::Move,
        unread: move_unread,
        resolve: |state, frame, _, node, at| move_verb(state, frame, node, at).map(wrap),
    },
    VerbHandler {
        verb: Verb::Search,
        unread: search_unread,
        resolve: |state, frame, _, node, at| Ok(wrap(shown(state, frame, node, at, vec![frame.effect.controller])?)),
    },
    VerbHandler {
        verb: Verb::LookAt,
        unread: |instruction| forms::node(instruction, &["target"]),
        resolve: |state, frame, _, node, at| Ok(wrap(shown(state, frame, node, at, vec![frame.effect.controller])?)),
    },
    VerbHandler {
        verb: Verb::Reveal,
        unread: |instruction| forms::node(instruction, &["target", "source"]),
        resolve: |state, frame, _, node, at| Ok(wrap(shown(state, frame, node, at, vec![0, 1])?)),
    },
];

fn draw_unread(instruction: &Instruction) -> Unread {
    let counted =
        |amount: &Amount| amount.value.is_some() && amount.only(&["value", "upTo"]) && amount.up_to != Some(false);
    if !instruction.amount.as_ref().is_some_and(counted) {
        return Some("draw: its amount".to_owned());
    }
    if !forms::counted(instruction) {
        return Some("draw: when it counts".to_owned());
    }

    forms::actor(instruction).or_else(|| forms::node(instruction, &["amount", "forEach", "countedAt", "actor"]))
}

fn discard_unread(instruction: &Instruction) -> Unread {
    if !instruction.amount.as_ref().is_none_or(forms::only_more) {
        return Some("discard: its amount".to_owned());
    }

    forms::actor(instruction).or_else(|| forms::node(instruction, &["actor", "target", "amount"]))
}

fn trash_unread(instruction: &Instruction) -> Unread {
    match (instruction.amount.as_ref(), instruction.target.as_ref()) {
        (Some(amount), None) if amount.value.is_some() && amount.only(&["value", "upTo"]) => {}
        (Some(_), _) => return Some("trash: its amount".to_owned()),
        (None, None) => return Some("trash: neither an amount nor a target".to_owned()),
        (None, Some(_)) => {}
    }

    forms::node(instruction, &["target", "source", "amount"])
}

fn return_unread(instruction: &Instruction) -> Unread {
    let owned = matches!(instruction.zone_owner, None | Some(ZoneOwner::Owner));
    if instruction.to != Some(Zone::Hand) || !owned {
        return Some("return: where to".to_owned());
    }

    forms::node(instruction, &["target", "to", "zoneOwner"])
}

fn move_unread(instruction: &Instruction) -> Unread {
    let from_this = instruction.source.as_ref().and_then(|source| source.reference) == Some(Ref::This);
    let gear = |target: &Target| forms::typed(target, &[TargetType::Gear]);
    if !from_this || !instruction.target.as_ref().is_some_and(gear) {
        return Some(format!("move: « {} », not a Gear from this card", instruction.text));
    }

    forms::target(instruction.object.as_ref(), false)
        .or_else(|| forms::node(instruction, &["target", "source", "object"]))
}

fn search_unread(instruction: &Instruction) -> Unread {
    if instruction.target.as_ref().and_then(|target| target.position) != Some(Position::Top) {
        return Some("search: its target".to_owned());
    }

    forms::node(instruction, &["target"])
}

/// La destination d'un `Moves::move()` — les clefs de `Moves::TO` que les fiches 3.21 et 3.23 servent :
/// `trash`, `hand` et `bottom` par les verbes de zone (3.21), `eddies` par les verbes `sell` et `add`
/// des Gigs et des Eddies (3.23), qui partagent ce port.
#[derive(Clone, Copy, PartialEq, Eq)]
pub(crate) enum MoveTo {
    Trash,
    Hand,
    Bottom,
    Eddies,
}

impl MoveTo {
    /// La valeur de `Moves::TO[$to]` — la zone atteinte, `removed` excepté (une Legend).
    fn zone(self) -> &'static str {
        match self {
            MoveTo::Trash => "trash",
            MoveTo::Hand => "hand",
            MoveTo::Bottom => "deck",
            MoveTo::Eddies => "eddies",
        }
    }
}

/// `Moves::move()` — les cartes (et les Gears qui les suivent) déplacées vers la zone de leur
/// PROPRIÉTAIRE (1.7.3), perdant ce que leur vieille zone leur donnait seulement (`Moves::loose`) :
/// une Legend envoyée à une main, un deck, un trash ou l'Eddies area est retirée du jeu à la place
/// (E8/2.22, 4.4, ADR 0878) ; le trash la reçoit face visible au sommet, la main face cachée en
/// dernier, l'Eddies area face cachée et prête en dernière (11.12.1.1, 11.12.2.1, ADR 0690 — les
/// verbes `sell` et `add` de la fiche 3.23), le bas du deck face cachée sous la dernière carte, dans
/// un ordre tiré au hasard quand deux cartes ou plus d'un même propriétaire y vont ensemble
/// (11.15.1.3). Each move answers `[card, from, to, seat]`.
pub(crate) fn moves(
    mut state: GameState,
    ids: &[String],
    to: MoveTo,
    chance: Option<&Chance>,
    book: &CardBook,
) -> Result<(GameState, Vec<InstructionMoved>), Unserved> {
    let mut taken: Vec<CardInstance> = Vec::new();
    let mut moved: Vec<InstructionMoved> = Vec::new();
    for id in ids {
        let (out, from) = take(&mut state, id)?;
        for card in out {
            let legend = targets::characteristics(book, &card.card)?.card_type == CardType::Legend;
            let (id, owner) = (card.id.clone(), card.owner);
            let to_zone = if legend {
                // E8/2.22, 4.4.1 : une Legend retirée du jeu, face visible, dernière de la pile.
                let mut card = card;
                card.face_up = true;
                state.seats[owner as usize].zones.removed.push(card);
                "removed"
            } else {
                taken.push(card);
                to.zone()
            };
            moved.push(InstructionMoved {
                card: id,
                from: zone_name(from).to_owned(),
                to: to_zone.to_owned(),
                seat: owner,
            });
        }
    }
    if to == MoveTo::Bottom {
        bottom(&mut state, taken, chance)?;
        return Ok((state, moved));
    }
    for card in taken {
        let owner = &mut state.seats[card.owner as usize];
        match to {
            MoveTo::Hand => {
                let mut card = card;
                card.face_up = false;
                owner.zones.hand.push(card);
            }
            // 11.12.1.1, 11.12.2.1, ADR 0690 : face cachée et PRÊTE, dernière de sa liste.
            MoveTo::Eddies => {
                let mut card = card;
                card.face_up = false;
                card.state = Some(Readiness::Ready);
                owner.zones.eddies.push(card);
            }
            // 5.9.3, 5.9.4 : face visible, AU SOMMET (index 0), chaque carte sur celle d'avant.
            MoveTo::Trash => {
                let mut card = card;
                card.face_up = true;
                owner.zones.trash.insert(0, card);
            }
            MoveTo::Bottom => unreachable!("le bas de deck est rendu plus haut"),
        }
    }
    Ok((state, moved))
}

/// `Moves::take()` — l'état après que la carte et chaque Gear équipé à elle ont quitté leur zone, la
/// carte d'ABORD puis les Gears dans leur ordre (le `usort` du PHP, stable), et cette zone. Une seule
/// étape pour toutes : une Legend retirée du jeu y est ajoutée avant que ses Gears ne soient posés
/// (E11/2.2.1, ADR 0878). Le `LogicException` du PHP (« lies in no area ») est rendu « non porté ».
fn take(state: &mut GameState, id: &str) -> Result<(Vec<CardInstance>, ZoneKind), NotPorted> {
    for index in 0..state.seats.len() {
        let Some(zone) = seen::zone_of(state, index, id) else {
            continue;
        };
        let area = verbs::cards_of_mut(&mut state.seats[index], zone);
        let mut left = Vec::new();
        let mut out = Vec::new();
        for card in area.drain(..) {
            let goes = card.id == id || card.equipped_to.as_deref() == Some(id);
            if goes {
                out.push(loose(card));
            } else {
                left.push(card);
            }
        }
        // `usort($out, static fn ($a, $b) => ($b->id === $id) <=> ($a->id === $id))` : la carte
        // désignée d'abord, les Gears dans leur ordre (le tri du PHP 8 est stable).
        out.sort_by_key(|card| std::cmp::Reverse(card.id == id));
        *area = left;
        return Ok((out, zone));
    }
    Err(NotPorted::new(format!("The card {id} lies in no area.")))
}

/// `Moves::loose()` — ce que la vieille zone donnait seulement est perdu : plus d'équipement, plus
/// d'orientation, plus de Lag. La face n'est pas touchée ici, c'est la pose qui la décide.
fn loose(card: CardInstance) -> CardInstance {
    CardInstance {
        equipped_to: None,
        state: None,
        lag: false,
        ..card
    }
}

/// `Moves::bottom()` — les cartes prises sous le deck de leur propriétaire, face cachée, dans un
/// ordre tiré au hasard DU HASARD DE LA PARTIE quand elles sont deux ou plus d'un même propriétaire
/// (11.15.1, 11.15.1.1, 11.15.1.3) — jamais un choix : aucune carte du corpus n'imprime « in any
/// order » (11.15.2). Le `LogicException` du PHP quand aucun hasard n'est composé est rendu
/// « non porté » défensif : l'arbitre compose toujours le sien.
fn bottom(state: &mut GameState, taken: Vec<CardInstance>, chance: Option<&Chance>) -> Result<(), Unserved> {
    for owner in [0i64, 1] {
        let own: Vec<CardInstance> = taken.iter().filter(|card| card.owner == owner).cloned().collect();
        let own = if own.len() > 1 {
            let chance = chance.ok_or_else(|| {
                NotPorted::new(
                    "11.15.1.3: two cards or more are bottom-decked in a random order, and no chance is composed."
                        .to_owned(),
                )
            })?;
            let draw = Draw {
                seed: state.seed,
                rank: u64::try_from(state.random_draws).unwrap_or_default(),
            };
            // `DeclaredSetupDraws::at()` : au tour 1 ou plus, une partie déclarée lit ses jets de Gig À L'ÉTAT
            // (`DeclaredGigRolls`), jamais au rang — le mélange y est refusé avec l'erreur exacte du PHP
            // (`RefusedDraw` si un jet y est déclaré, `UndeclaredDraw` sinon, review 3.21) ; à la mise en place,
            // la déclaration se lit par rang (`None`).
            let roll = (state.turn > 0).then(|| {
                let seat = usize::try_from(state.active_seat.unwrap_or_default()).unwrap_or_default();
                GigRoll::of(state.active_seat, state.seats[seat].zones.fixer.len())
            });
            let shuffled = chance
                .shuffle_identified(draw, roll, &own, |card| card.id.as_str())
                .map_err(Unserved::Chance)?;
            state.random_draws += 1;
            shuffled
        } else {
            own
        };
        let seat = &mut state.seats[owner as usize];
        for card in own {
            let mut card = card;
            card.face_up = false;
            seat.zones.deck.push(card);
        }
    }
    Ok(())
}

/// Le nom d'une zone comme le PHP l'écrit (`$zone->value`).
fn zone_name(zone: ZoneKind) -> &'static str {
    match zone {
        ZoneKind::Hand => "hand",
        ZoneKind::Deck => "deck",
        ZoneKind::Field => "field",
        ZoneKind::Legends => "legends",
        ZoneKind::Eddies => "eddies",
        ZoneKind::Trash => "trash",
        ZoneKind::Fixer => "fixer",
        ZoneKind::Gig => "gig",
        ZoneKind::Removed => "removed",
    }
}

/// `DrawHandler::resolve()` — le verbe `draw` (11.8) : le contrôleur de l'effet (10.1.6) déplace la
/// carte du dessus de son deck vers sa main, UNE CARTE À LA FOIS (11.8.2, 11.8.2.1), autant de fois
/// que le montant le dit — la valeur imprimée, ou le nombre choisi pour « up to » (11.8.2.2, répondu
/// à `{at}.amount`) —, fois les pièces comptées quand il lit « for each … » (`forEach`, compté à la
/// résolution, 10.3.3). **Qui pioche** est l'acteur (10.2.2) : le contrôleur, « a Rival », ou chaque
/// joueur le joueur du tour d'abord — un siège qui a refusé son « may » ne pioche rien. **Un deck vide
/// fait perdre aussitôt** (11.8.2.3, 1.14) : le Rival gagne par `empty_deck`, les cartes déjà piochées
/// restent piochées. Sa liaison liste les cartes piochées, dans l'ordre — aucune, aucune liaison
/// (10.6.1). Rien de plus n'est montré.
fn draw(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(
            "un `draw` qui n'est pas une instruction (garde défensive)".to_owned(),
        ));
    };
    // `DrawHandler::unread()` : le montant lu — une valeur entière, « up to » vrai quand il est là ;
    // le `forEach` compté à la résolution, et seulement là. Ces formes sont déjà écartées par le
    // registre des verdicts à la pendaison ; la garde est défensive.
    let Some(amount) = instruction.amount.as_ref() else {
        return Err(NotPorted::new(format!(
            "« {} » : draw: its amount (le PHP le nomme non lu, `DrawHandler::unread()`)",
            instruction.text
        )));
    };
    let Some(value) = amount.value else {
        return Err(NotPorted::new(format!(
            "« {} » : draw: its amount (le PHP le nomme non lu, `DrawHandler::unread()`)",
            instruction.text
        )));
    };
    if amount.up_to == Some(false) || amount.more.is_some() || amount.fewer.is_some() || amount.equal_to.is_some() {
        return Err(NotPorted::new(format!(
            "« {} » : draw: its amount (le PHP le nomme non lu, `DrawHandler::unread()`)",
            instruction.text
        )));
    }
    if instruction.for_each.is_some() != (instruction.counted_at == Some(Resolution::Resolution)) {
        return Err(NotPorted::new(format!(
            "« {} » : draw: when it counts (le PHP le nomme non lu, `DrawHandler::unread()`)",
            instruction.text
        )));
    }
    let times = context
        .bound(&format!("{at}.amount"))
        .and_then(|binding| binding.amount)
        .unwrap_or(value);
    let times = if instruction.for_each.is_some() {
        times * counting::times(context, node, at)?
    } else {
        times
    };
    let seats = asked::actors(&state, frame.effect, node);
    let mut state = state;
    let mut drawn: Vec<String> = Vec::new();
    for seat in seats {
        // `Asked::eachActs($node) && DECLINED === bound(placeOf(at, 'modality', …))->option` :
        // un siège qui a refusé son « may » ne pioche rien.
        let declined = asked::each_acts(node)
            && frame
                .bound(&asked::place_of(at, "modality", node, Some(seat)))
                .and_then(|binding| binding.option)
                == Some(super::answers::DECLINED);
        if !declined && state.result.is_none() {
            drawn.extend(drawn_cards(&mut state, seat, times));
        }
    }
    let binding = (!drawn.is_empty()).then(|| verbs::binding(at, drawn));

    Ok(Resolved {
        state,
        binding,
        body: InstructionBody::Nothing,
        skipped: Vec::new(),
    })
}

/// `DrawHandler::drawn()` — `$seat` pioche `$times` cartes, une à la fois (11.8.2.1) ; un deck vide
/// fait perdre aussitôt (11.8.2.3) : le Rival gagne par `empty_deck`, les cartes déjà piochées
/// restent — exactement le tirage du tour (`Turn\StartPhaseSteps`).
fn drawn_cards(state: &mut GameState, seat: i64, times: i64) -> Vec<String> {
    let mut drawn = Vec::new();
    for _ in 0..times.max(0) {
        if state.seats[seat as usize].zones.deck.is_empty() {
            state.result = Some(GameResult {
                winner: Some(1 - seat),
                cause: GameEnd::EmptyDeck,
            });
            return drawn;
        }
        let card = state.seats[seat as usize].zones.deck.remove(0);
        drawn.push(card.id.clone());
        state.seats[seat as usize].zones.hand.push(card);
    }
    drawn
}

/// `DiscardHandler::resolve()` — le verbe `discard` : les cartes que le rôle désigne, déplacées de la
/// main de leur joueur vers le trash de leur propriétaire, face visible, au sommet (5.9.3, 5.9.4) —
/// par `Moves`. Sa liaison liste les cartes designatees ; aucune, aucune (10.6.1). Le déplacement est
/// montré (`moved`).
fn discard(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Resolved, Unserved> {
    let context = &frame.on(&state);
    let cards = designated::cards(context, node, at, "target")?;
    let (state, moved) = moves(state, &cards, MoveTo::Trash, None, frame.book)?;
    let binding = (!cards.is_empty()).then(|| verbs::binding(at, cards));

    Ok(Resolved {
        state,
        binding,
        body: InstructionBody::Moved { moved },
        skipped: Vec::new(),
    })
}

/// `TrashHandler::resolve()` — le verbe `trash` (11.10.2), ses deux formes imprimées : « Trash X »
/// (un montant, pas de cible) révèle la carte du dessus du deck du contrôleur et la déplace vers son
/// trash, X fois (11.10.2.1), « up to X » le nombre choisi — un deck qui s'épuise ARRÊTE
/// l'instruction : autant que possible (10.2.1), trash n'est pas piocher, aucune partie n'est perdue
/// (1.14 lit un tirage) — ; « trash 1 », « trash it » (une cible) les cartes qu'une recherche a
/// rencontrées ou les pièces d'un antécédent, vers le trash de leur propriétaire. Sa liaison liste
/// les cartes mises au trash, dans l'ordre ; aucune, aucune (10.6.1).
fn trash(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Resolved, Unserved> {
    let context = &frame.on(&state);
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new("un `trash` qui n'est pas une instruction (garde défensive)".to_owned()).into());
    };
    // `TrashHandler::unread()` : un montant SANS cible, ou une cible SANS montant — les deux formes
    // seulement. Écartées par le registre des verdicts à la pendaison ; la garde est défensive.
    if instruction.amount.is_some() && instruction.target.is_some() {
        return Err(NotPorted::new(format!(
            "« {} » : trash: its amount (le PHP le nomme non lu, `TrashHandler::unread()`)",
            instruction.text
        ))
        .into());
    }
    if instruction.amount.is_none() && instruction.target.is_none() {
        return Err(NotPorted::new(format!(
            "« {} » : trash: neither an amount nor a target (le PHP le nomme non lu, `TrashHandler::unread()`)",
            instruction.text
        ))
        .into());
    }
    let cards = if instruction.amount.is_some() {
        trash_top(context, instruction, at)?
    } else {
        designated::cards(context, node, at, "target")?
    };
    let (state, moved) = moves(state, &cards, MoveTo::Trash, None, frame.book)?;
    let binding = (!cards.is_empty()).then(|| verbs::binding(at, cards));

    Ok(Resolved {
        state,
        binding,
        body: InstructionBody::Moved { moved },
        skipped: Vec::new(),
    })
}

/// `TrashHandler::top()` — les cartes du dessus du deck du CONTRÔLEUR, une par fois, autant qu'il y
/// en a (`array_slice($deck, 0, max(0, $times))`).
fn trash_top(context: &Resolving, instruction: &Instruction, at: &str) -> Result<Vec<String>, NotPorted> {
    let amount = instruction
        .amount
        .as_ref()
        .expect("la forme à montant vient d'être lue");
    let value = amount.value.ok_or_else(|| {
        NotPorted::new(format!(
            "« {} » : trash: its amount (le PHP le nomme non lu, `TrashHandler::unread()`)",
            instruction.text
        ))
    })?;
    let times = context
        .bound(&format!("{at}.amount"))
        .and_then(|binding| binding.amount)
        .unwrap_or(value);
    let deck = &context.state.seats[context.effect.controller as usize].zones.deck;

    Ok(deck
        .iter()
        .take(times.max(0) as usize)
        .map(|card| card.id.clone())
        .collect())
}

/// `BottomDeckHandler::resolve()` — le verbe `bottom_deck` (11.15) : les cartes désignées sous le
/// deck de leur PROPRIÉTAIRE (11.15.1.2), face cachée (11.15.1.1), dans un ordre tiré au hasard
/// quand deux ou plus y vont ensemble (11.15.1.3) — par `Moves` et le hasard de la partie. « the
/// rest » — les cartes que la ligne a cherchées et qui gisent encore dans un deck — se lit par
/// `Designated` (3.20). « Bottom-deck it after you play it » (le lien `after`, 11.15.3) suit
/// [`bottom_after`]. Sa liaison liste les cartes mises sous le deck, Gears à part.
fn bottom_deck(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Resolved, Unserved> {
    let context = &frame.on(&state);
    let Node::Instruction(instruction) = node else {
        return Err(
            NotPorted::new("un `bottom_deck` qui n'est pas une instruction (garde défensive)".to_owned()).into(),
        );
    };
    if after_play(instruction) {
        return bottom_after(state, frame, instruction, at);
    }
    // `BottomDeckHandler::unread()` : l'ordre lu — `random` seulement (aucune carte n'imprime
    // « in any order », 11.15.2). Écarté par le registre des verdicts ; la garde est défensive.
    if instruction.order.is_some() && instruction.order != Some(Order::Random) {
        return Err(NotPorted::new(format!(
            "« {} » : bottom_deck: its order (le PHP le nomme non lu, `BottomDeckHandler::unread()`)",
            instruction.text
        ))
        .into());
    }
    let cards = designated::cards(context, node, at, "target")?;
    let (state, moved) = moves(state, &cards, MoveTo::Bottom, frame.chance, frame.book)?;
    let binding = (!cards.is_empty()).then(|| verbs::binding(at, cards));

    Ok(Resolved {
        state,
        binding,
        body: InstructionBody::Moved { moved },
        skipped: Vec::new(),
    })
}

/// `BottomDeckHandler::afterPlay()` — « Bottom-deck it after you play it » : le verbe `bottom_deck`,
/// le lien `after`, aucune modalité, la cible `it` dont l'antécédent est le `play` à son rôle
/// `target` — la carte que l'instruction d'avant a jouée. Lu aussi par `Held::afterPlayed()`
/// (`executor::after_played`) quand le Program tenu finit.
pub(crate) fn after_play(instruction: &Instruction) -> bool {
    instruction.verb == Verb::BottomDeck
        && instruction.link == Some(Link::After)
        && instruction.modality.is_none()
        && instruction
            .target
            .as_ref()
            .is_some_and(|target| target.reference == Some(Ref::It))
        && instruction
            .target
            .as_ref()
            .and_then(|target| target.antecedent.as_ref())
            .is_some_and(|antecedent| {
                antecedent.verbs.as_deref() == Some([Verb::Play].as_slice()) && antecedent.role == Role::Target
            })
}

/// `BottomDeckHandler::after()` — [après l'avoir joué] (11.15.3, E8/2.23.5 — Lizzy Wizzy, Alt
/// Cunningham: Soulkiller Architect) : le Program que l'instruction d'avant a joué va sous le deck de
/// son propriétaire AU LIEU du trash une fois ses effets résolus (FAQ A160 : il n'entre jamais au
/// trash). Tant qu'ils se résolvent, la carte est tenue par eux (`Held`) : l'instruction écrit un
/// effet à durée qui la nomme (`effects.lasting`, sa place à elle), que `Held::finished` lira — porté
/// dans `executor::held_finished`. Un Program dont aucune ligne ne s'est résolue est déjà au trash :
/// il y va sous le deck MAINTENANT. Pas joué, rien ne se passe (10.6.1).
fn bottom_after(state: GameState, frame: &Frame, instruction: &Instruction, at: &str) -> Result<Resolved, Unserved> {
    let antecedent = instruction
        .target
        .as_ref()
        .and_then(|target| target.antecedent.as_ref())
        .ok_or_else(|| {
            NotPorted::new("un « Bottom-deck it after you play it » sans antécédent (garde défensive)".to_owned())
        })?;
    // `preg_replace('/\.target$/', '', $antecedent['at'])` : la place de l'instruction qui a joué.
    let played_at = antecedent.at.strip_suffix(".target").unwrap_or(&antecedent.at);
    let held = crate::invariants::held_cards(&state);
    let mut state = state;
    let mut named: Vec<String> = Vec::new();
    let mut moved: Vec<InstructionMoved> = Vec::new();
    for id in frame
        .bound(played_at)
        .map(|binding| binding.cards.clone())
        .unwrap_or_default()
    {
        if held.iter().any(|card| card.id == id) {
            named.push(id);
            continue;
        }
        // `$state->seats[0]->zoneOf($id) ?? $state->seats[1]->zoneOf($id)`, lu sur l'état qui évolue.
        let zone = seen::zone_of(&state, 0, &id).or_else(|| seen::zone_of(&state, 1, &id));
        if zone == Some(ZoneKind::Trash) {
            let (after, one) = moves(
                state,
                std::slice::from_ref(&id),
                MoveTo::Bottom,
                frame.chance,
                frame.book,
            )?;
            state = after;
            moved.extend(one);
        }
    }
    if !named.is_empty() {
        let effect = frame.effect;
        let lasting = LastingEffect {
            source: effect.source.clone(),
            controller: effect.controller,
            line: effect.line,
            at: at.to_owned(),
            cards: named.clone(),
            amount: None,
            duration: EffectDuration::ThisTurn,
            while_: None,
            turn: state.turn,
        };
        state.effects.lasting.push(lasting);
    }
    // `$done = [...$named, ...array_column($moved, 'card')]`.
    let done: Vec<String> = named
        .iter()
        .cloned()
        .chain(moved.iter().map(|one| one.card.clone()))
        .collect();
    let binding = (!done.is_empty()).then(|| verbs::binding(at, done));
    let body = if named.is_empty() {
        InstructionBody::Moved { moved }
    } else {
        InstructionBody::MovedAfterPlayed {
            moved,
            after_played: named,
        }
    };

    Ok(Resolved {
        state,
        binding,
        body,
        skipped: Vec::new(),
    })
}

/// `ReturnHandler::resolve()` — le verbe `return … to its owner's hand`, sa seule ligne du corpus
/// (Modded Kusanagi) : la source, TANT QU'ELLE GÎT ENCORE AU TERRAIN, déplacée vers la main de son
/// propriétaire avec ses Gears équipés, qui n'y sont plus équipés (4.12, 4.12.1) — par `Moves`. Une
/// source déjà partie ne rend rien (10.6.1) : le filtre du PHP lit la zone de la carte chez son
/// CONTRÔLEUR (`controllerOf`, 1.7.2), jamais chez son propriétaire.
fn return_verb(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Resolved, Unserved> {
    let context = &frame.on(&state);
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new("un `return` qui n'est pas une instruction (garde défensive)".to_owned()).into());
    };
    // `ReturnHandler::unread()` : la destination lue — la main, du propriétaire. Écartée par le
    // registre des verdicts ; la garde est défensive.
    if instruction.to != Some(Zone::Hand) || instruction.zone_owner.unwrap_or(ZoneOwner::Owner) != ZoneOwner::Owner {
        return Err(NotPorted::new(format!(
            "« {} » : return: where to (le PHP le nomme non lu, `ReturnHandler::unread()`)",
            instruction.text
        ))
        .into());
    }
    let designated = designated::cards(context, node, at, "target")?;
    // `ZoneKind::Field === $state->seat((int) $state->controllerOf($id))->zoneOf($id)` : `(int) null`
    // vaut 0 — une carte tenue par aucune zone contrôlée est lue chez le siège 0, et n'y est pas au
    // terrain.
    let cards: Vec<String> = designated
        .into_iter()
        .filter(|id| {
            let controller = seen::controller_of(context.state, id).unwrap_or(0);
            seen::zone_of(context.state, controller as usize, id) == Some(ZoneKind::Field)
        })
        .collect();
    let (state, moved) = moves(state, &cards, MoveTo::Hand, None, frame.book)?;
    let binding = (!cards.is_empty()).then(|| verbs::binding(at, cards));

    Ok(Resolved {
        state,
        binding,
        body: InstructionBody::Moved { moved },
        skipped: Vec::new(),
    })
}

/// `MoveHandler::resolve()` — le verbe `move`, sa seule forme imprimée (« Move a Gear from this
/// Legend to an unequipped friendly Unit », Panam Palmer: Nomad Cavalry) : le Gear équipé à la source
/// (`source: this`) est choisi, puis l'Unit, et le Gear est équipé à elle — DERNIER de la zone de
/// l'Unit (11.9.1.3), son `equippedTo` l'Unit (4.10), son orientation et sa face conservées. Un Gear
/// qui n'est plus équipé à la source, ou une Unit qui n'est plus en jeu, ne fait rien. Sa liaison
/// liste le Gear déplacé ; le déplacement est montré (`equipped`).
fn move_verb(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Resolved, Unserved> {
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new("un `move` qui n'est pas une instruction (garde défensive)".to_owned()).into());
    };
    // `MoveHandler::unread()` : la seule forme lue — un Gear DE CETTE CARTE (`source: this`, le champ brut
    // de l'instruction, que `Designated::role()` lit sans la synthèse d'`Asked`). Écartée
    // par le registre des verdicts ; la garde est défensive.
    let from_this = instruction
        .source
        .as_ref()
        .is_some_and(|source| source.reference == Some(Ref::This));
    let a_gear = designated::role_of(node, "target")
        .is_some_and(|target| target.types.as_deref() == Some([TargetType::Gear].as_slice()));
    if !from_this || !a_gear {
        return Err(NotPorted::new(format!(
            "move: « {} », not a Gear from this card (le PHP le nomme non lu, `MoveHandler::unread()`)",
            instruction.text
        ))
        .into());
    }
    let gear = frame
        .bound(&format!("{at}.target"))
        .and_then(|binding| binding.cards.first())
        .cloned();
    let unit = frame
        .bound(&format!("{at}.object"))
        .and_then(|binding| binding.cards.first())
        .cloned();
    let from = gear.as_deref().and_then(|id| where_card(&state, id));
    let to = unit.as_deref().and_then(|id| where_card(&state, id));
    let source = frame.effect.source.id.clone();
    let nothing = |state: GameState| {
        Ok(Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        })
    };
    let (Some((from_seat, from_zone, from_card)), Some((to_seat, to_zone, _))) = (from, to) else {
        return nothing(state);
    };
    if from_card.equipped_to.as_deref() != Some(source.as_str()) {
        return nothing(state);
    }
    let gear = gear.expect("la cible lue plus haut");
    let unit = unit.expect("l'objet lu plus haut");
    let mut after = state;
    verbs::cards_of_mut(&mut after.seats[from_seat as usize], from_zone).retain(|card| card.id != gear);
    // `$from[2]->withEquippedTo($unit)` : seul l'équipement change — orientation, Lag et face conservés.
    let mut moved = from_card;
    moved.equipped_to = Some(unit.clone());
    verbs::cards_of_mut(&mut after.seats[to_seat as usize], to_zone).push(moved);

    Ok(Resolved {
        state: after,
        binding: Some(verbs::binding(at, vec![gear.clone()])),
        body: InstructionBody::Equipped {
            card: gear,
            from: source,
            to: unit,
        },
        skipped: Vec::new(),
    })
}

/// `MoveHandler::where()` — la pièce et sa zone, cherchées dans les deux sièges, dans l'ordre.
fn where_card(state: &GameState, id: &str) -> Option<(i64, ZoneKind, CardInstance)> {
    for (index, seat) in state.seats.iter().enumerate() {
        let Some(zone) = seen::zone_of(state, index, id) else {
            continue;
        };
        if let Some(card) = targets::cards_of(seat, zone).iter().find(|card| card.id == id) {
            return Some((seat.seat, zone, card.clone()));
        }
    }
    None
}

/// `Shown::resolve()` — les trois verbes qui ne déplacent RIEN (`search`, `look_at`, `reveal` —
/// 11.17.3, 11.18.2, FAQ A98, A258) : les cartes restent où elles gisent, dans leur ordre, et
/// l'instruction les écrit dans sa liaison — ce qu'une instruction plus tardive de la ligne choisit
/// parmi (`source`, ADR 0537) ou désigne (« add it »). **Qui les voit** n'est pas stocké : le pas sert
/// `shown`, les cartes et les sièges qui les voient — le contrôleur seul pour une recherche ou un
/// coup d'œil, les deux sièges pour une révélation. Aucune carte, rien n'est lié ni montré (10.6.1).
fn shown(state: GameState, frame: &Frame, node: &Node, at: &str, seats: Vec<i64>) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(
            "un verbe qui montre qui n'est pas une instruction (garde défensive)".to_owned(),
        ));
    };
    // `SearchHandler::unread()` : la seule forme imprimée — « the top X cards of your deck »
    // (`position: top`). Écartée par le registre des verdicts ; la garde est défensive.
    if instruction.verb == Verb::Search
        && designated::role_of(node, "target").is_some_and(|target| target.position != Some(Position::Top))
    {
        return Err(NotPorted::new(format!(
            "« {} » : search: its target (le PHP le nomme non lu, `SearchHandler::unread()`)",
            instruction.text
        )));
    }
    let cards = designated::cards(context, node, at, "target")?;
    if cards.is_empty() {
        return Ok(Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        });
    }

    Ok(Resolved {
        state,
        binding: Some(verbs::binding(at, cards.clone())),
        body: InstructionBody::Shown { cards, seats },
        skipped: Vec::new(),
    })
}
