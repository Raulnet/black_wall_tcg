//! Les actes d'une partie (cyberpunk E17/2.9, `document/engine/counters.md#acte`) : chaque fait où une carte d'un siège prend ou
//! interdit quelque chose à l'autre, relevé au pas où il a lieu. **Il observe, il ne décide rien**, comme [`super::links`], à qui il
//! demande quel play a fait quoi.
//!
//! <a id="quand"></a>
//! **Quatre moments** :
//!
//! - **un effet** vainc, déplace, incline, affaiblit, défausse ou vole : la carte est la source de l'effet ;
//! - **une attaque** est bloquée, arrêtée avant son Steal Step, ou vole moins : ce qu'elle allait voler est relu après chaque pas
//!   tant qu'elle vise la Gig area ([`Attacked::gigs`]), puisqu'une fois arrêtée il n'y a plus rien à lire ;
//! - **une interdiction** retient une Unit : à la demande de la Main Phase adverse et au Ready Step, une fois par Unit et par tour ;
//! - **un surcoût** est payé avec le {Go Solo} qu'il renchérit.
//!
//! <a id="a-la-fin"></a>
//! **Une chaîne adverse cassée ne se sait qu'à la fin** (`counters.md#chaine`) : l'acte garde les plays adverses qu'il a retirés, et
//! [`Counters::settled`] lit ce que leurs chaînes sont devenues. Un combat qu'aucun blocage n'a ouvert attend la même réponse : sans
//! chaîne cassée, il n'est pas un counter (`counters.md#attaque`).
//!
//! <a id="au-present"></a>
//! **Il se lit comme si la partie continuait** : un acte du tour adverse est au propre tour suivant, qu'il ait lieu ou non, et la
//! fenêtre se juge ainsi ; il n'est ramené au dernier propre tour qu'à la fin (`counters.md#tour-absent`).

use std::collections::{HashMap, HashSet};

use serde::{Deserialize, Serialize};

use super::Lost;
use super::links::{Entry, Links, Reply, Told, WIDEST, bound};
use super::located;
use super::measured::{power_left, printed};
use crate::cards::CardBook;
use crate::cards::ast::{CardType, Keyword, Verb};
use crate::effect::ability;
use crate::effect::persistent::{self, Question};
use crate::fact::Fact;
use crate::referee::{FightDefeated, Guard, InstructionBody, InstructionMoved, Revealed, StepTaken};
use crate::request::ActionKind;
use crate::state::{GameState, RequestKind, ZoneKind};
use crate::turn::{attack_rules, play_rules, power, restrictions, steal};

#[cfg(test)]
mod tests;

/// Ce qu'un acte réduit, dans l'ordre de `reduced`.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Serialize, Deserialize)]
#[serde(rename_all = "lowercase")]
pub(crate) enum Target {
    Chain,
    Power,
    Gigs,
    Eddies,
    Cards,
    Tempo,
}

impl Target {
    pub(crate) const ALL: [Target; 6] = [
        Target::Chain,
        Target::Power,
        Target::Gigs,
        Target::Eddies,
        Target::Cards,
        Target::Tempo,
    ];

    pub(crate) fn name(self) -> &'static str {
        match self {
            Target::Chain => "chain",
            Target::Power => "power",
            Target::Gigs => "gigs",
            Target::Eddies => "eddies",
            Target::Cards => "cards",
            Target::Tempo => "tempo",
        }
    }
}

/// Un montant par cible, dans l'ordre de [`Target::ALL`].
pub(crate) type Amounts = [u16; 6];

/// La forme d'un acte, dans l'ordre alphabétique où les lignes se rangent.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Hash, Serialize, Deserialize)]
#[serde(rename_all = "lowercase")]
pub(crate) enum Stance {
    Attack,
    Control,
    Defend,
}

/// Un acte d'une partie finie : le play qui l'a fait, sa carte, le propre tour où elle est jouée, celui où il se range.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub(crate) struct Acted {
    pub(crate) play: u16,
    pub(crate) card: u16,
    pub(crate) start: u16,
    pub(crate) turn: u16,
    pub(crate) stance: Stance,
    pub(crate) reduced: Amounts,
    pub(crate) lost: Lost,
    /// Où en était l'adversaire.
    pub(crate) told: Told,
}

/// Les actes d'un siège, dans l'ordre de la partie.
#[derive(Debug, Clone, Default, PartialEq, Eq)]
pub(crate) struct SeatActs {
    pub(crate) acts: Vec<Acted>,
    /// Pour chacun de ses plays, celui où la même carte est entrée en jeu : lui-même, sauf pour une activation.
    pub(crate) bodies: Vec<u16>,
    /// Chacun de ses plays, même sans propre tour où se ranger, puis chaque {Blocker} utilisé.
    pub(crate) replies: Vec<Reply>,
}

/// Un acte de la partie en cours.
#[derive(Debug, Clone, PartialEq, Eq)]
pub(super) struct Act {
    pub(super) seat: i64,
    pub(super) play: u16,
    /// Le tour du siège où le play est joué, et celui où l'acte se range, [comme si la partie continuait](self#au-present).
    start: u16,
    pub(super) turn: u16,
    pub(super) stance: Stance,
    pub(super) reduced: Amounts,
    /// Les Units adverses qu'il a retirées ou retenues, et ce qu'elles pouvaient voler. **Il n'en fait jamais un counter.**
    pub(super) lost: Lost,
    /// Les plays adverses dont la carte vient de quitter le jeu.
    pub(super) removed: Vec<u16>,
    /// Un combat qu'aucun blocage n'a ouvert : il ne compte que s'il casse une chaîne.
    pub(super) ordinary: bool,
    /// Fait pendant le tour adverse.
    pub(super) rival: bool,
    /// Le tour de l'adversaire à cet instant, et combien de plays il avait.
    told: Told,
    pub(super) step: usize,
}

impl Act {
    /// Hors de la fenêtre de sa carte : il n'est pas compté.
    pub(super) fn late(&self) -> bool {
        usize::from(self.turn - self.start) > WIDEST
    }
}

/// Une attaque en cours, ou la dernière : la défaite d'un combat peut attendre un remplacement après elle.
#[derive(Debug, Default)]
struct Attacked {
    attacker: String,
    seat: i64,
    /// L'Unit visée, le blocker une fois bloquée ; aucune pour la Gig area.
    target: Option<String>,
    /// En cours.
    live: bool,
    /// Ce qu'elle volerait à cet instant, zéro si elle ne vise pas la Gig area ou si son vol est ouvert.
    gigs: i64,
    /// Ce que des cartes l'empêchent de voler à cet instant : leur identité, et combien.
    withheld: Vec<steal::Withheld>,
    /// Son Steal Step est ouvert.
    opened: bool,
    /// Le play à qui est le dernier blocage.
    blocker: Option<Entry>,
}

/// Ce qu'un fait a réduit, avant de savoir de quel tour il est.
#[derive(Default)]
struct Taken {
    reduced: [i64; 6],
    lost: Lost,
    removed: Vec<u16>,
    ordinary: bool,
}

impl Taken {
    fn of(target: Target, amount: i64) -> Taken {
        let mut taken = Taken::default();
        taken.add(target, amount);

        taken
    }

    fn add(&mut self, target: Target, amount: i64) {
        self.reduced[target as usize] += amount;
    }

    /// La Power d'Units entières, chacune la sienne, et avec elle [les deux nombres du field](Lost).
    fn units(&mut self, target: Target, powers: &[i64]) {
        self.add(target, powers.iter().sum());
        self.lost.add(Lost::of(powers.iter().copied()));
    }
}

/// L'observateur, tenu par [`super::Plays`].
pub(super) struct Counters {
    book: &'static CardBook,
    acts: Vec<Act>,
    attack: Attacked,
    /// Le tour et l'Unit de chaque retenue déjà relevée.
    held: HashSet<(i64, String)>,
    /// Le play du dernier effet à durée de chaque carte : [celui de son activation](super::links#a-quel-play), s'il vient de là.
    lasting: HashMap<String, Entry>,
    /// Les {Blocker} utilisés, qui ne sont pas des plays (`combos.md#contre`) : à qui est le blocage, et où en était l'attaquant.
    blocks: Vec<(Entry, Told)>,
}

impl Counters {
    pub(super) fn new() -> Result<Counters, Guard> {
        Ok(Counters {
            book: play_rules::book()?,
            acts: Vec::new(),
            attack: Attacked::default(),
            held: HashSet::new(),
            lasting: HashMap::new(),
            blocks: Vec::new(),
        })
    }

    /// Les actes du pas qui vient de finir.
    pub(super) fn last(&self, links: &Links) -> impl Iterator<Item = &Act> {
        let last = links.steps().checked_sub(1);
        let first = self.acts.partition_point(|act| last.is_none_or(|last| act.step < last));

        self.acts[first..].iter()
    }

    fn act(&mut self, links: &Links, state: &GameState, by: Option<Entry>, stance: Stance, taken: Taken) {
        let Some(Entry { seat, play }) = by else { return };
        let Taken {
            reduced,
            lost,
            removed,
            ordinary,
        } = taken;
        if reduced.iter().all(|&amount| amount <= 0) && removed.is_empty() {
            return;
        }
        self.acts.push(Act {
            seat,
            play,
            start: links.played(seat, play),
            turn: links.turn(seat),
            stance,
            reduced: reduced.map(|amount| u16::try_from(amount.max(0)).unwrap_or(u16::MAX)),
            lost,
            removed,
            ordinary,
            rival: state.active_seat != Some(seat),
            told: links.told(1 - seat),
            step: links.steps(),
        });
    }

    /// Défendre si une attaque de l'autre siège est en cours, attaquer sinon.
    fn stance(&self, seat: i64) -> Stance {
        if self.attack.live && self.attack.seat != seat {
            Stance::Defend
        } else {
            Stance::Attack
        }
    }

    /// Le play à qui répond cette carte, dont l'effet `lasting` dure ou dont la ligne est en vigueur.
    fn source(&self, links: &Links, card: &str, lasting: bool) -> Option<Entry> {
        let lasting = self.lasting.get(card).filter(|_| lasting);

        lasting.copied().or_else(|| links.entry(card))
    }

    /// Avant que `links` ne voie le pas : ses plays et ses effets sont encore ceux d'avant.
    pub(super) fn stepped(&mut self, links: &Links, step: &StepTaken) -> Result<(), Guard> {
        let state = &step.state;
        match &step.revealed {
            Revealed::InstructionResolved {
                effect,
                at,
                verb,
                done: true,
                body,
            } => self.resolved(links, step, *effect, at, verb, body)?,
            Revealed::PreventedInstruction { effect, at, verb } if verb == "steal" => {
                let by = links.source(*effect);
                let resolving = state.effects.resolving.iter().flat_map(|one| &one.done);
                let dice = resolving.filter(|one| one.at == *at).map(|one| one.dice.len() as i64);
                if let Some(entry) = by {
                    let taken = Taken::of(Target::Gigs, dice.sum());
                    self.act(links, state, by, self.stance(entry.seat), taken);
                }
            }
            Revealed::Fight { defeated, .. } | Revealed::FightResumed { defeated, .. } => {
                for piece in defeated {
                    self.fought(links, state, piece)?;
                }
            }
            Revealed::OpenSteal { .. } => self.steals(links, state),
            Revealed::Steal { .. } if !self.attack.opened => self.steals(links, state),
            Revealed::Kept(cards) => self.kept(links, state, cards)?,
            _ => {}
        }

        self.look(links, state)
    }

    pub(super) fn answered(&mut self, links: &Links, fact: &Fact, after: &GameState) -> Result<(), Guard> {
        if let Some(card) = fact.designates().first() {
            match fact.option() {
                ActionKind::Block => self.blocked(links, after, fact.seat(), card)?,
                ActionKind::GoSolo => {
                    let question = Question::of(after, self.book);
                    for (source, more) in persistent::use_more(&question, fact.seat(), Keyword::GoSolo)? {
                        let taken = Taken::of(Target::Eddies, more);
                        self.act(links, after, links.entry(source), Stance::Control, taken);
                    }
                }
                _ => {}
            }
        }

        self.look(links, after)
    }

    /// `unit` bloque : les Gigs que l'attaque allait voler. Une attaque déjà bloquée n'en volait plus.
    fn blocked(&mut self, links: &Links, after: &GameState, seat: i64, unit: &str) -> Result<(), Guard> {
        let by = match self.lends_blocker(after, seat, unit)? {
            Some(gear) => links.entry(&gear),
            None => links.entry(unit),
        };
        let taken = Taken::of(Target::Gigs, std::mem::take(&mut self.attack.gigs));
        self.attack.blocker = by;
        self.blocks.extend(by.map(|by| (by, links.told(1 - seat))));
        self.act(links, after, by, Stance::Defend, taken);

        Ok(())
    }

    /// Le Gear qui donne {Blocker} à cette Unit, qui ne l'imprime pas.
    fn lends_blocker(&self, state: &GameState, seat: i64, unit: &str) -> Result<Option<String>, Guard> {
        let prints = |card: &_| -> Result<bool, Guard> {
            let lines = ability::lines(self.book, card)?;
            let keywords = lines.iter().filter_map(|line| line.keywords.as_ref());

            Ok(keywords.flatten().any(|keyword| *keyword == Keyword::Blocker))
        };
        if prints(&located(state, unit)?.card)? {
            return Ok(None);
        }
        let field = &state.seats[usize::from(seat == 1)].zones.field;
        for gear in field.iter().filter(|card| card.equipped_to.as_deref() == Some(unit)) {
            if prints(&gear.card)? {
                return Ok(Some(gear.id.clone()));
            }
        }

        Ok(None)
    }

    /// Une pièce vaincue au combat, par l'autre combattant. Le combat d'un blocage est à lui ; tout autre est ordinaire.
    fn fought(&mut self, links: &Links, state: &GameState, piece: &FightDefeated) -> Result<(), Guard> {
        let owner = located(state, &piece.card)?.owner;
        let attacked = piece.card == self.attack.attacker;
        let blocker = self.attack.blocker.filter(|_| attacked);
        let other = if attacked {
            self.attack.target.as_ref()
        } else {
            Some(&self.attack.attacker)
        };
        let ordinary = blocker.is_none();
        let by = blocker.or_else(|| other.and_then(|unit| links.entry(unit)));
        let mut taken = Taken {
            ordinary,
            ..Taken::default()
        };
        taken.units(
            Target::Power,
            power_left(self.book, state, &piece.card, &piece.gears)?.as_slice(),
        );
        taken.removed = links.plays_of(owner, std::iter::once(&piece.card).chain(&piece.gears));
        let stance = if attacked { Stance::Defend } else { Stance::Attack };
        if !(ordinary && taken.removed.is_empty()) {
            self.act(links, state, by, stance, taken);
        }

        Ok(())
    }

    /// Le vol s'ouvre, ou a lieu sans s'ouvrir : ce que des cartes lui ont retiré, lu de l'état d'avant.
    fn steals(&mut self, links: &Links, state: &GameState) {
        for one in std::mem::take(&mut self.attack.withheld) {
            let by = self.source(links, &one.source, one.lasting);
            // « can't steal » est une interdiction ; « steals 1 fewer » répond à l'attaque.
            let stance = if one.barred { Stance::Control } else { Stance::Defend };
            self.act(links, state, by, stance, Taken::of(Target::Gigs, one.gigs));
        }
        self.attack.opened = true;
    }

    /// Les cartes restées inclinées au Ready Step : chaque Unit qui, prête, aurait pu attaquer.
    fn kept(&mut self, links: &Links, state: &GameState, cards: &[String]) -> Result<(), Guard> {
        let Some(seat) = state.active_seat else { return Ok(()) };
        let question = Question::of(state, self.book);
        let field = &state.seats[usize::from(seat == 1)].zones.field;
        for unit in field.iter().filter(|unit| cards.contains(&unit.id)) {
            let kept = restrictions::forbids(&question, Verb::Ready, &unit.id, seat, None)?;
            let Some(kept) = kept.filter(|kept| kept.controller != seat) else {
                continue;
            };
            if attack_rules::unhindered(&question, seat, unit)? {
                let by = self.source(links, kept.source, kept.lasting());
                self.holds(links, &question, by, &unit.id)?;
            }
        }

        Ok(())
    }

    /// Cette Unit est retenue par ce play : sa Power, une fois par tour.
    fn holds(&mut self, links: &Links, question: &Question, by: Option<Entry>, unit: &str) -> Result<(), Guard> {
        let state = question.state();
        if by.is_some() && self.held.insert((state.turn, unit.to_owned())) {
            let mut taken = Taken::default();
            taken.units(Target::Tempo, &[power::summed(question, unit)?]);
            self.act(links, state, by, Stance::Control, taken);
        }

        Ok(())
    }

    /// Ce que cet état dit de l'attaque en cours et des Units retenues.
    fn look(&mut self, links: &Links, state: &GameState) -> Result<(), Guard> {
        let Some(seat) = state.active_seat else { return Ok(()) };
        let Some(attack) = &state.attack else {
            self.attack.live = false;
            let request = state.request.as_ref();
            if request.is_some_and(|request| request.kind == RequestKind::MainPhase && request.seat == seat) {
                let question = Question::of(state, self.book);
                for (unit, held) in attack_rules::held(&question, seat)? {
                    let by = self.source(links, held.source, held.lasting());
                    self.holds(links, &question, by, &unit.id)?;
                }
            }
            return Ok(());
        };
        if !self.attack.live || self.attack.attacker != attack.attacker {
            self.attack = Attacked {
                attacker: attack.attacker.clone(),
                seat,
                live: true,
                ..Attacked::default()
            };
        }
        self.attack.target.clone_from(&attack.target);
        let field = &state.seats[usize::from(seat == 1)].zones.field;
        let steals =
            attack.target.is_none() && !self.attack.opened && field.iter().any(|card| card.id == attack.attacker);
        (self.attack.gigs, self.attack.withheld) = if steals {
            (steal::to_steal(state, attack)?, steal::withheld(state, attack)?)
        } else {
            (0, Vec::new())
        };

        Ok(())
    }

    /// Une instruction exécutée : ce qu'elle a pris à l'adversaire de sa source.
    fn resolved(
        &mut self,
        links: &Links,
        step: &StepTaken,
        effect: i64,
        at: &str,
        verb: &str,
        body: &InstructionBody,
    ) -> Result<(), Guard> {
        let state = &step.state;
        let Some(by) = links.source(effect) else { return Ok(()) };
        let rival = 1 - by.seat;
        let mut taken = Taken::default();
        match body {
            InstructionBody::Defeated { defeated, .. } => {
                for piece in defeated.iter().filter(|piece| piece.seat == rival) {
                    if piece.from == ZoneKind::Field {
                        let left = power_left(self.book, state, &piece.card, &piece.gears)?;
                        taken.units(Target::Power, left.as_slice());
                    }
                    let left = std::iter::once(&piece.card).chain(&piece.gears);
                    taken.removed.extend(links.plays_of(rival, left));
                    self.stopped(&piece.card, &mut taken);
                }
            }
            InstructionBody::Moved { moved } | InstructionBody::MovedAfterPlayed { moved, .. } => {
                let mut powers = Vec::new();
                for one in moved.iter().filter(|one| one.seat == rival) {
                    self.moved(links, state, at, one, &mut taken, &mut powers)?;
                }
                taken.units(Target::Power, &powers);
            }
            InstructionBody::Given {
                cards,
                amount: Some(amount),
                ..
            } => {
                self.lasts(state, by);
                if *amount < 0 && state.active_seat == Some(rival) {
                    weakened(state, rival, cards, *amount, &mut taken)?;
                }
            }
            InstructionBody::Given { .. } | InstructionBody::Restricted { .. } => self.lasts(state, by),
            InstructionBody::Turned { turned, .. } if verb == "spend" && state.active_seat == Some(rival) => {
                taken.units(Target::Tempo, &self.spent(state, rival, turned)?);
            }
            InstructionBody::Gigs { gigs: Some(gigs), .. } if verb == "steal" && step.seat == Some(by.seat) => {
                taken.add(Target::Gigs, gigs.len() as i64);
            }
            _ => {}
        }
        self.act(links, state, Some(by), self.stance(by.seat), taken);

        Ok(())
    }

    /// L'effet en cours vient de se donner une durée : c'est à ce play que répondra sa carte.
    fn lasts(&mut self, state: &GameState, by: Entry) {
        if let Some(resolving) = &state.effects.resolving {
            self.lasting.insert(resolving.effect.source.id.clone(), by);
        }
    }

    /// Cette carte quitte le jeu : si elle attaquait la Gig area, ses Gigs ne seront pas volés.
    fn stopped(&mut self, card: &str, taken: &mut Taken) {
        if self.attack.live && self.attack.attacker == card {
            taken.add(Target::Gigs, std::mem::take(&mut self.attack.gigs));
        }
    }

    /// Une carte adverse déplacée : défaussée de sa main, ou partie du field ou du Legends area. `powers` : celle de chaque Unit partie du
    /// field, ses Gears compris.
    fn moved(
        &mut self,
        links: &Links,
        state: &GameState,
        at: &str,
        one: &InstructionMoved,
        taken: &mut Taken,
        powers: &mut Vec<i64>,
    ) -> Result<(), Guard> {
        match one.from.as_str() {
            "hand" if one.to == "trash" => taken.add(Target::Cards, 1),
            "field" | "legends" => {
                taken.removed.extend(links.plays_of(one.seat, [&one.card]));
                self.stopped(&one.card, taken);
                // Un Gear parti avec son porteur est montré sans être désigné ; parti seul, il n'est pas une Unit.
                let piece = located(state, &one.card)?;
                let gear = play_rules::characteristics(&piece.card)?.card_type == CardType::Gear;
                if one.from == "field" && !(gear && bound(state, at).any(|card| *card == one.card)) {
                    let power = printed(self.book, piece)?;
                    match powers.last_mut() {
                        // Un porteur est montré avant les Gears partis avec lui.
                        Some(unit) if gear => *unit += power,
                        _ => powers.push(power),
                    }
                }
            }
            _ => {}
        }

        Ok(())
    }

    /// La Power des Units que rien n'empêchait d'attaquer, et qui viennent d'être inclinées à leur propre tour.
    fn spent(&self, state: &GameState, seat: i64, turned: &[String]) -> Result<Vec<i64>, Guard> {
        let question = Question::of(state, self.book);
        let mut lost = Vec::new();
        for unit in &state.seats[usize::from(seat == 1)].zones.field {
            if turned.contains(&unit.id)
                && attack_rules::unhindered(&question, seat, unit)?
                && attack_rules::forbidding(&question, seat, unit)?.is_none()
            {
                lost.push(power::summed(&question, &unit.id)?);
            }
        }

        Ok(lost)
    }

    /// Les actes comptés de chaque siège : ceux de la fenêtre, chacun à un propre tour qui a eu lieu, et avec eux [les chaînes
    /// cassées](self#a-la-fin). `turns` dit combien de tours chaque siège a eus et si le dernier est coupé, `cards` la carte de
    /// chaque play. Un siège sans aucun propre tour n'en a pas : sa fenêtre n'a pas de value.
    pub(super) fn settled(self, links: &Links, turns: [(usize, bool); 2], cards: [&[u16]; 2]) -> [SeatActs; 2] {
        [0, 1].map(|seat| {
            let (played, _) = turns[seat];
            let mut acts = Vec::new();
            for act in self.acts.iter().filter(|act| act.seat == seat as i64) {
                let mut reduced = act.reduced;
                let broken = act
                    .removed
                    .iter()
                    .any(|&play| links.broken(1 - act.seat, play, act.told, act.step, turns[1 - seat]));
                reduced[Target::Chain as usize] = u16::from(broken);
                if played == 0 || act.late() || (act.ordinary && !broken) || reduced == [0; 6] {
                    continue;
                }
                let last = |turn: u16| turn.min(u16::try_from(played).unwrap_or(u16::MAX));
                acts.push(Acted {
                    play: act.play,
                    card: cards[seat][usize::from(act.play)],
                    start: last(act.start),
                    turn: last(act.turn),
                    stance: act.stance,
                    reduced,
                    lost: act.lost,
                    told: act.told,
                });
            }

            let blocks = self.blocks.iter().filter(|(by, _)| by.seat == seat as i64);
            let mut replies = links.replies(seat, cards[seat]);
            replies.extend(blocks.map(|&(by, told)| Reply {
                card: cards[seat][usize::from(by.play)],
                body: by.play,
                told,
            }));

            SeatActs {
                acts,
                bodies: links.bodies(seat),
                replies,
            }
        })
    }
}

/// La Power que ce `amount` négatif, qui vient d'être donné, retire vraiment à ces cartes de `seat` : une Power ne descend pas sous
/// zéro (3.17.2). L'Unit reste : elle ne perd que les vols de cette Power.
fn weakened(state: &GameState, seat: i64, cards: &[String], amount: i64, taken: &mut Taken) -> Result<(), Guard> {
    let mut before = state.clone();
    let given = before
        .effects
        .lasting
        .iter()
        .rposition(|one| one.amount == Some(amount));
    let Some(given) = given else { return Ok(()) };
    before.effects.lasting.remove(given);
    let field = &state.seats[usize::from(seat == 1)].zones.field;
    for unit in field.iter().filter(|unit| cards.contains(&unit.id)) {
        let (before, after) = (power::of(&before, &unit.id)?, power::of(state, &unit.id)?);
        taken.add(Target::Power, before - after);
        taken.lost.add(Lost::weakened(before, after));
    }

    Ok(())
}
