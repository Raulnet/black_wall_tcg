//! `Effect\Triggered` — un déclencheur rencontré devient en attente (E8/2.12, 10.16.1) : chaque ligne de la carte
//! que ce mot-clef déclenche ([`pend`]) ou UNE ligne rencontrée par un déclencheur écrit en mots ([`line`]) devient
//! un effet en attente (`effects.pending`, rangée après la dernière, `effects.sequence`), contrôlée par le
//! contrôleur de la carte (10.1.6), sa source la carte où elle se tient maintenant, sa Power gardée.
//!
//! **Seule une ligne que le moteur exécute est en attente** : son verdict lu dans l'export suivi des verdicts
//! ([`crate::cards::coverage`], le `EngineCoverage::verdict()` du PHP) ET le gestionnaire du mot-clef qui tire pour
//! son type. Toute autre ligne sur ce déclencheur reste sautée et comptée (ADR 0692) : `Pended::left` le dit au
//! geste qui la saute.

use crate::cards::ast::{CardType, Line, Trigger, TriggerKeyword};
use crate::cards::{CardBook, coverage};
use crate::referee::NotPorted;
use crate::state::{Binding, CardInstance, EffectInstance, EffectSource, GameState, ZoneKind};

use super::matching::characteristics;
use super::seen::{Seen, controller_of, current_power, zone_of};

/// `Effect\Pended` — ce que `pend()` rend : l'état, combien de lignes sont devenues en attente, et si une ligne a
/// été laissée sautée.
pub struct Pended {
    pub state: GameState,
    pub count: i64,
    pub left: bool,
}

/// `Effect\Triggered`.
pub struct Triggered<'a> {
    book: &'a CardBook,
}

/// D'où vient la Power gardée en source d'un effet rendu pending : `$power` donné — lu PARESSEUSEMENT sur l'état où
/// la pièce a été vue ([`Seen::power`]), retombant sur la lecture là où elle se tient maintenant quand il est nul,
/// comme le `$power ?? $this->power(...)` du PHP — ou lu là où elle se tient ([`PowerSource::Here`], un moment du
/// tour, `$read` nul). Une Power que personne ne lit ne se lit pas : elle ne se lit que ici.
pub enum PowerSource<'a> {
    Given(&'a GameState, &'a Seen),
    Here,
}

impl<'a> Triggered<'a> {
    pub fn new(book: &'a CardBook) -> Triggered<'a> {
        Triggered { book }
    }

    /// `Triggered::pend()` — les lignes de `$cardId` sur ce mot-clef, rendues en attente là où la carte se tient
    /// maintenant. `$controller` et `$power` disent ce que la pièce ÉTAIT quand elle vient de quitter la zone qui
    /// les donnait (10.10.1, 11.23.3) ; `$equipped_to` est la carte à laquelle un Gear était équipé quand son
    /// porteur a été vaincu avec lui (E8/2.23.5, 11.6.3).
    pub fn pend(
        &self,
        mut state: GameState,
        keyword: TriggerKeyword,
        card_id: &str,
        controller: Option<i64>,
        power: Option<i64>,
        equipped_to: Option<&str>,
    ) -> Result<Pended, NotPorted> {
        let (holder, zone, card) = located(&state, card_id)?;
        let seat = match controller.or_else(|| controller_of(&state, card_id)) {
            Some(seat) => seat,
            None => {
                return Err(NotPorted::new(format!(
                    "{card_id} is in no area: its trigger has no controller (10.1.6)."
                )));
            }
        };
        let printed = characteristics(self.book, &card.card)?;
        let fires = fires(keyword, printed.card_type);
        let mut pended: Vec<EffectInstance> = Vec::new();
        let mut sequence = state.effects.sequence;
        let mut left = false;
        let book = self.book;
        let ast = book
            .card_of(&card.card)
            .ok_or_else(|| NotPorted::new(format!("la carte `{}`, absente du corpus suivi", card.card)))?;
        // La source — sa Power lue PARESSEUSEMENT, au premier pendant seulement : le PHP la construit avant la
        // boucle, mais une Power que aucune ligne ne garde n'a aucun effet sur ce que le geste rend.
        let mut source: Option<EffectSource> = None;
        for line in &ast.ast.lines {
            let Some(trigger) = trigger_index(line, keyword) else {
                continue;
            };
            if !fires || !coverage::executed(&card.card, line.index)? {
                left = true;
                continue;
            }
            if source.is_none() {
                source = Some(EffectSource {
                    id: card.id.clone(),
                    card: card.card.slug().to_owned(),
                    owner: card.owner,
                    seat: Some(holder),
                    zone: Some(zone),
                    face_up: card.face_up,
                    power: match power {
                        Some(power) => Some(power),
                        None => self.power(&state, card, zone)?,
                    },
                });
            }
            // E8/2.23.5 : la liaison gardée à la place du déclencheur.
            let bound = match equipped_to {
                Some(equipped_to) => vec![Binding {
                    at: format!("triggers.{trigger}"),
                    cards: vec![equipped_to.to_owned()],
                    dice: Vec::new(),
                    seats: Vec::new(),
                    amount: None,
                    option: None,
                }],
                None => Vec::new(),
            };
            sequence += 1;
            pended.push(EffectInstance {
                id: sequence,
                controller: seat,
                source: source.clone().expect("construite au premier pendant"),
                line: line.index,
                trigger: Some(trigger),
                node: None,
                bound,
            });
        }
        let count = pended.len() as i64;
        state.effects.pending.extend(pended);
        state.effects.sequence = sequence;

        Ok(Pended { state, count, left })
    }

    /// `Triggered::line()` — E8/2.18, 10.16.1 : UNE ligne rencontrée par un déclencheur écrit en mots — un
    /// événement entendu, ou un moment du tour — en attente une fois, son déclencheur `$trigger`, ce que
    /// l'événement a lié à ses places, sa source la carte où elle se tient maintenant, lue avec `$controller` et
    /// `$power` quand elle vient de quitter la zone qui les donnait (10.10.1). `None` quand le moteur n'exécute pas
    /// la ligne : le geste la nomme sautée (ADR 0692). Ne fait que LIRE : l'effet rendu porte son rang
    /// (`effects.sequence` + 1), à l'appelant de le ranger.
    #[allow(clippy::too_many_arguments)]
    pub fn line(
        &self,
        state: &GameState,
        card_id: &str,
        line: i64,
        trigger: i64,
        bound: Vec<Binding>,
        controller: Option<i64>,
        power: PowerSource,
    ) -> Result<Option<EffectInstance>, NotPorted> {
        let (holder, zone, card) = located(state, card_id)?;
        let book = self.book;
        let ast = book
            .card_of(&card.card)
            .ok_or_else(|| NotPorted::new(format!("la carte `{}`, absente du corpus suivi", card.card)))?;
        let printed = ast.ast.lines.iter().find(|one| one.index == line);
        let Some(printed) = printed else {
            return Ok(None);
        };
        if !coverage::executed(&card.card, printed.index)? {
            return Ok(None);
        }
        let seat = controller.or_else(|| controller_of(state, card_id)).unwrap_or(holder);
        // `$power ?? $this->power($state, ...)` : le donné lu paresseusement sur l'état d'avant, retombant sur la
        // lecture là où la carte se tient maintenant quand il est nul.
        let power = match power {
            PowerSource::Given(read, seen) => match seen.power(read)? {
                Some(power) => Some(power),
                None => self.power(state, card, zone)?,
            },
            PowerSource::Here => self.power(state, card, zone)?,
        };
        let source = EffectSource {
            id: card.id.clone(),
            card: card.card.slug().to_owned(),
            owner: card.owner,
            seat: Some(holder),
            zone: Some(zone),
            face_up: card.face_up,
            power,
        };

        Ok(Some(EffectInstance {
            id: state.effects.sequence + 1,
            controller: seat,
            source,
            line,
            trigger: Some(trigger),
            node: None,
            bound,
        }))
    }

    /// `Triggered::played()` — [le texte d'un Program](fiche 3.21) : E8/2.17, 4.14, 4.14.2 — chaque ligne
    /// `program_effect` que le moteur EXÉCUTE devient un effet en attente du siège qui l'a joué, sa source
    /// la carte hors de toute zone (`seat` et `zone` nuls, face visible, sans Power — le Program est tenu
    /// par ses effets, `Held`). `Pended::left` dit qu'une ligne est sautée. La file est réécrite
    /// (`Effects::queued`) : les effets en attente remplacés, celui qui se résout gardé, la séquence rangée,
    /// le résolveur inchangé.
    pub fn played(&self, mut state: GameState, card: &CardInstance, seat: i64) -> Result<Pended, NotPorted> {
        let source = EffectSource {
            id: card.id.clone(),
            card: card.card.slug().to_owned(),
            owner: card.owner,
            seat: None,
            zone: None,
            face_up: true,
            power: None,
        };
        let ast = self
            .book
            .card_of(&card.card)
            .ok_or_else(|| NotPorted::new(format!("la carte `{}`, absente du corpus suivi", card.card)))?;
        let mut pended: Vec<EffectInstance> = Vec::new();
        let mut sequence = state.effects.sequence;
        let mut left = false;
        for line in &ast.ast.lines {
            if line.genre != crate::cards::ast::LineGenre::ProgramEffect {
                continue;
            }
            if !coverage::executed(&card.card, line.index)? {
                left = true;
                continue;
            }
            sequence += 1;
            pended.push(EffectInstance {
                id: sequence,
                controller: seat,
                source: source.clone(),
                line: line.index,
                trigger: None,
                node: None,
                bound: Vec::new(),
            });
        }
        let count = pended.len() as i64;
        state.effects.pending.extend(pended);
        state.effects.sequence = sequence;

        Ok(Pended { state, count, left })
    }

    /// `Triggered::activated()` — E8/2.19, 10.20 : la ligne ACTIVÉE `$line` de `$cardId` comme un effet de `$seat`,
    /// rangée après la dernière (`effects.sequence`), sa source la carte où elle se tient maintenant avec sa Power —
    /// ce que 10.21 résout même si la source quitte cette zone. Jamais en attente : l'activation l'ouvre aussitôt
    /// (10.20.6, 11.19.3), par [`crate::effect::engine::activate`]. Le contrôleur est le siège qui active (`$seat`),
    /// comme le PHP le passe à `EffectInstance` — pas le `controllerOf()` de la carte.
    pub fn activated(
        &self,
        state: &GameState,
        card_id: &str,
        line: i64,
        seat: i64,
    ) -> Result<EffectInstance, NotPorted> {
        let (holder, zone, card) = located(state, card_id)?;
        let source = EffectSource {
            id: card.id.clone(),
            card: card.card.slug().to_owned(),
            owner: card.owner,
            seat: Some(holder),
            zone: Some(zone),
            face_up: card.face_up,
            power: self.power(state, card, zone)?,
        };

        Ok(EffectInstance {
            id: state.effects.sequence + 1,
            controller: seat,
            source,
            line,
            trigger: None,
            node: None,
            bound: Vec::new(),
        })
    }

    /// `Triggered::power()` — la Power gardée en source : lue sur le terrain et le Legends area, pour une Unit ou
    /// une Legend seulement, `None` ailleurs.
    fn power(&self, state: &GameState, card: &CardInstance, zone: ZoneKind) -> Result<Option<i64>, NotPorted> {
        let printed = characteristics(self.book, &card.card)?;
        let board = matches!(zone, ZoneKind::Field | ZoneKind::Legends);
        if board && matches!(printed.card_type, CardType::Unit | CardType::Legend) {
            return Ok(Some(current_power(state, &card.id)?));
        }

        Ok(None)
    }
}

/// `Triggered::located()` — le siège dont la zone tient la carte, cette zone, la carte. Le `LogicException` du PHP
/// (« is in no area of either seat ») est rendu « non porté » défensif : une partie jouée ne le rencontre pas.
fn located<'s>(state: &'s GameState, card_id: &str) -> Result<(i64, ZoneKind, &'s CardInstance), NotPorted> {
    for (index, seat) in state.seats.iter().enumerate() {
        let Some(zone) = zone_of(state, index, card_id) else {
            continue;
        };
        let area = match zone {
            ZoneKind::Hand => &seat.zones.hand,
            ZoneKind::Deck => &seat.zones.deck,
            ZoneKind::Field => &seat.zones.field,
            ZoneKind::Legends => &seat.zones.legends,
            ZoneKind::Eddies => &seat.zones.eddies,
            ZoneKind::Trash => &seat.zones.trash,
            ZoneKind::Removed => &seat.zones.removed,
            ZoneKind::Fixer | ZoneKind::Gig => continue,
        };
        if let Some(card) = area.iter().find(|card| card.id == card_id) {
            return Ok((seat.seat, zone, card));
        }
    }

    Err(NotPorted::new(format!(
        "{card_id} is in no area of either seat: nothing of it can trigger."
    )))
}

/// `Triggered::trigger()` — l'index du déclencheur de cette ligne qui est ce mot-clef, `None` quand aucun ne l'est
/// (10.17.1). Seuls les déclencheurs à mot-clef portent un `keyword`.
fn trigger_index(line: &Line, keyword: TriggerKeyword) -> Option<i64> {
    let ability = line.ability.as_ref()?;
    ability
        .triggers
        .iter()
        .position(|trigger| matches!(trigger, Trigger::Keyword(one) if one.keyword == keyword))
        .map(|index| index as i64)
}

/// `TriggerHandler` : un mot-clef de tête (10.17.1), et s'il tire pour ce type de carte.
pub struct TriggerHandler {
    pub keyword: TriggerKeyword,
    pub fires: fn(CardType) -> bool,
}

/// `PlayTrigger`, `CallTrigger`, `AttackTrigger`, `DefeatedTrigger` : un mot-clef hors de cette table n'est ni déclaré
/// ni rencontré ([`super::super::handlers`]).
pub static HANDLERS: [TriggerHandler; 4] = [
    TriggerHandler {
        keyword: TriggerKeyword::Play,
        fires: |card_type| card_type != CardType::Program,
    },
    TriggerHandler {
        keyword: TriggerKeyword::Call,
        fires: |card_type| card_type == CardType::Legend,
    },
    TriggerHandler {
        keyword: TriggerKeyword::Attack,
        fires: |card_type| card_type != CardType::Program,
    },
    TriggerHandler {
        keyword: TriggerKeyword::Defeated,
        fires: |card_type| card_type != CardType::Program,
    },
];

/// Le gestionnaire du mot-clef tire-t-il pour ce type de carte.
fn fires(keyword: TriggerKeyword, card_type: CardType) -> bool {
    HANDLERS
        .iter()
        .any(|handler| handler.keyword == keyword && (handler.fires)(card_type))
}
