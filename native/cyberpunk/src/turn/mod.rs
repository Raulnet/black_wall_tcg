//! Les pas imposés du tour, portés depuis `src/Plugin/CyberpunkTCG/Game/Turn/` — règle par règle, une fiche E11/3.x à
//! la fois, sur [le patron de la mise en place](crate::setup) : le CHOIX du pas est porté entier, chaque branche dont
//! le corps n'est pas encore écrit rend [`NotPorted`] en la nommant.
//!
//! | Rust | PHP | Fiche |
//! |---|---|---|
//! | [`TurnStep`] | `Turn\TurnStep` : les quinze pas imposés du tour, leur nom, leurs règles | 3.3 (les quinze déclarés) |
//! | [`next`] | `Turn\TurnSteps::next()` : quelle famille de pas l'état appelle | 3.3 |
//! | `start` | `Turn\StartPhaseSteps` : la Start Phase (8.6) | 3.3 : tout sauf `start_of_turn_effects` (3.29) |
//! | `end` | `Turn\EndOfTurnSteps` : `pass()` (8.9) et la fin du tour (8.16 → 8.18) | 3.3 : `begin_overtime`, `begin_turn` ; 3.5 : `pass()`, `lose_lag`, `reset_turn_actions` ; 3.29 : les deux autres |
//! | `pass_rules` | `Request\Turn\PassRules`, et `Offer::judge()` de la demande `main_phase` pour `pass_turn` | 3.5 ; les autres réponses : 3.6 et suivantes |
//! | `restrictions` | `Effect\Restriction\Restrictions` : `inForce`, `covers`, `forbids`, `barsSteal`, `obliged` — le lecteur entier, effets à durée ET lignes persistantes (rebase 3.27 sur main) | 3.3, 3.5 : un effet à durée qui nomme ses cartes ; 3.27 : le lecteur entier |
//! | `attack_reading` | `Turn\AttackReading::left()` : l'attaque finie dès qu'une de ses cartes quitte le terrain (9.13) | 3.3 |
//! | `roll_in_rules` | `Request\Turn\RollInRules` et l'offre de `roll_in` (`TurnOffer`) : `roll_gig`, ses refus | 3.4 |
//! | `roll_in` | `Turn\RollIn::consequence()` : le Gig choisi roulé et posé (8.6.5) | 3.4 |
//! | `sell_rules` | `Request\Turn\SellRules` : `sell_for_turn`, ses quatre refus, jugé sans l'offre entière | 3.6 |
//! | `sell` | `Turn\SellForTurn::consequence()` : la carte vendue, de la main à l'Eddies area (8.11, 11.12) | 3.6 |
//! | `play_rules` | `Request\Turn\PlayRules::refusal()` pour une carte de la main, et le coût (`ProgramCost::of()`) quand rien ne le change | 3.7 : `play_unit` ; 3.8, 3.9 : Gear, Program |
//! | `play` | `Turn\PlayACard::fromHand()`, `enter()` : la carte payée, révélée, posée par son type | 3.7 : une Unit ; 3.8 : un Gear ; 3.9 : un Program |
//! | `gear` | `PlayRules::holders()`, `holder()`, `PlayACard::equip()` : le porteur d'un Gear, son équipement | 3.8 |
//! | `program` | `Turn\PlayACard::enter()` d'un Program : son texte ([`program::text`], le point d'entrée des effets), sinon le trash | 3.9 ; 3.21 : le texte (proposition de la review 3.22) |
//! | `call_rules` | `Request\Turn\CallRules::refusal()` : `call_legend`, ses refus, jugé sans l'offre entière ; le coût (`callCost`) quand rien ne le change | 3.10 |
//! | `call` | `Turn\CallALegend::consequence()` : le coût payé, la Legend retournée face visible, `calledThisTurn` (11.14) | 3.10 |
//! | `play_rules` (aussi) | `Request\Turn\PlayRules::legend()` : `play_legend`, ses refus, jugé sans l'offre entière | 3.11 |
//! | `go_solo_rules` | `Request\Turn\GoSoloRules::refusal()` : `go_solo`, ses refus, jugé sans l'offre entière ; le coût (`Persistents::useCost()`) quand rien ne le change | 3.11 |
//! | `legend` | `Turn\PlayACard::legend()` puis `soloed()` : le coût payé, la Legend et ses Gears au field, Lag (prête pour un {Go Solo}), l'effet à durée « It can attack this turn » | 3.11 |
//! | `attack_rules` | `Request\Turn\AttackRules` : `attack`, ses refus, jugé sans l'offre entière ; l'interdiction, la restriction et les permissions d'`AttackPermits` lues depuis la 3.27 (rebase sur main : lignes persistantes comprises), {Adrenaline} et {Go Solo} depuis la 3.25 | 3.12 ; 3.27 : interdictions, restrictions, permissions ; 3.25 : les mots-clefs |
//! | `attack` | `Turn\AttackAnswers::declare()` (9.3, 9.4) et `AttackSteps::next()` jusqu'à `open_react_step` (9.6, 9.7) | 3.12 ; 3.13 : `react` ; 3.14 : `fight` ; 3.15 : `open_steal_step`, `steal` |
//! | `react_rules` | `Request\Turn\BlockRules`, `QuickRules` (ses branches `react_play_program` et `react_activate`), `GestureRules` (`end_react_step`) et le jugement d'une réponse à la demande `react`, sans l'offre entière ; l'offre de `react` | 3.13 ; 3.28 : `react_activate` |
//! | `activate_rules` | `Request\Turn\ActivateRules` : `activate`, ses refus jugés sans l'offre entière, le coût (`ActivationCost::eddies`) et le contrôle de validité ; la branche `react_activate` de `QuickRules` | 3.28 |
//! | `activate` | `Turn\ActivateAnEffect::consequence()` : les coûts payés dans l'ordre imprimé, la carte dépensée, les déclencheurs `spend` entendus, l'effet ouvert aussitôt | 3.28 |
//! | `react` | `Turn\AttackAnswers::endReactStep()` (9.12, 9.14) et `Turn\Block::consequence()` (9.9, 11.28) | 3.13 |
//! | `power` | `Card\CurrentPower::of()` : la power courante relue de l'état — imprimée, Gears équipés, modificateurs des effets à durée et des effets persistants | 3.14 ; 3.25 : les persistants |
//! | `defeat` | `Turn\Defeat::of()` : la pièce vaincue et ses Gears au trash de leur propriétaire, une Legend retirée du jeu | 3.14 |
//! | `fight` | `Turn\Fight::step()` : la comparaison des powers, les perdants, les défaites, la fin de l'attaque — chaque garde nomme ce qui n'est pas porté | 3.14 |
//! | `steal_rules` | `Request\Turn\StealRules` et l'offre de `steal` : chaque dé adverse non déjà choisi, les refus de `steal_gig` | 3.15 |
//! | `steal` | `Turn\Steal` et `Turn\AttackAnswers::steal()` : l'ouverture, les choix, les remplacements déjà décidés, le déplacement groupé, l'overtime et la fin de l'attaque — chaque garde nomme ce qui n'est pas porté | 3.15 |
//! | [`overtime`] | `Turn\OvertimeWin` : la victoire d'overtime (1.11, 1.13), lue là où un dé change de Gig area — le vol ([`steal`]) et, après chaque instruction, l'exécuteur des effets | 3.15 au vol ; 3.16 : le module partagé que l'exécuteur appellera (3.18+) |
//!
//! <a id="ce-qui-est-servi"></a>
//! **Ce que l'arbitre sert du tour à la fiche 3.5** : `check_seven_gigs`, `ready`, `draw`, `open_main_phase` (la Start
//! Phase moins ses effets), la réponse `pass_turn` à la demande `main_phase` (et ses refus qui ne lisent pas l'offre
//! entière, [`pass_rules`](self::pass_rules)), `lose_lag`, `reset_turn_actions`, `begin_overtime` et `begin_turn`, chacun
//! avec la fin de partie qu'il prononce (sept Gigs, l'overtime, un deck vide). Tout le reste rend « non porté » : un effet
//! en attente ou en cours (fiche 3.18), la Main Phase (une attaque, 3.12 → 3.15 ; la demande rouverte après un effet,
//! 3.18 ; l'offre de la demande et ses autres réponses, 3.6 et suivantes), `end_of_turn_triggers` /
//! `end_of_turn_effects` et `start_of_turn_effects` (3.29), un `ready` ou une obligation d'attaquer sous une
//! forme que [`restrictions`](self::restrictions) ne lit pas (3.27, garde défensive).
//!
//! **La réponse `sell_for_turn` à la fiche 3.6** : jugée entière, acceptée ou refusée ([`sell_rules`](self::sell_rules)),
//! et sa conséquence ([`sell`](self::sell)), servies par `Referee::answer()` ; la demande `main_phase` reste ouverte.
//!
//! **La réponse `play_unit` à la fiche 3.7** : jugée par `PlayRules::refusal()` sans l'offre entière, payée par
//! [`crate::pay::spend`], l'Unit posée au terrain avec Lag ; son `{Play}`, une carte qui entendrait `play` ou une Legend
//! dépensée sont entendus (fiche 3.29), et un coût que changerait un effet est lu (fiche 3.25).
//!
//! **La réponse `play_program` à la fiche 3.9** : jugée par `PlayRules::refusal()` sans l'offre entière, chacun de ses
//! refus servi ; acceptée, payée par [`crate::pay::spend`], chaque Program du corpus pose ses effets en attente
//! (fiche 3.21, proposition de la review 3.22), et un coût qu'un effet change est lu (fiche 3.25).
//!
//! **La réponse `call_legend` à la fiche 3.10** : jugée par `CallRules::refusal()` sans l'offre entière
//! ([`call_rules`](self::call_rules)), payée par [`crate::pay::spend`], la Legend retournée face visible
//! ([`call`](self::call)) ; son `{Call}`, une Legend dépensée qu'une carte entendrait et un coût qu'un effet rendrait
//! nul sont servis (fiches 3.29, 3.25).
//!
//! **La réponse `play_gear` à la fiche 3.8** : le même geste, son porteur jugé (4.10.1, 4.10.2) et le Gear équipé
//! dernier de la zone de son porteur ([`gear`](self::gear)) ; les mêmes temps sont servis (fiches 3.29, 3.25), et
//! une ligne héritée non exécutée est lue (fiche 3.25).
//!
//! **Les réponses `play_legend` et `go_solo` à la fiche 3.11** : une Legend face visible du Legends area jouée au
//! field, jugée par `PlayRules::legend()` et `GoSoloRules::refusal()` sans l'offre entière, payée par
//! [`crate::pay::spend`] (sans elle-même pour `play_legend`, elle-même comprise pour `go_solo`), posée dernière du
//! field avec ses Gears, avec Lag — prête pour un {Go Solo}, qui écrit aussi l'effet à durée « It can attack this
//! turn » ([`legend`](self::legend)) ; son `{Play}`, un évènement `play` ou une Legend dépensée qu'une carte
//! entendrait (une Legend du field est aussi une Unit, 4.2.1) sont entendus (fiche 3.29), et un coût que le rival ou
//! un effet à durée changerait est lu (fiche 3.25).
//!
//! **La réponse `attack` à la fiche 3.12** : jugée par `AttackRules::refusal()` sans l'offre entière
//! ([`attack_rules`](self::attack_rules)), l'attaquant dépensé et l'attaque déclarée ([`attack`](self::attack)), puis le
//! pas `open_react_step` servi par `advance` ; son `{ATTACK}`, un `attack` ou une dépense entendus le sont depuis la
//! fiche 3.29, une permission d'attaquer est lue depuis la 3.27 comme l'interdiction
//! ([`restrictions`](self::restrictions), ligne persistante comprise).
//!
//! **La demande `react` à la fiche 3.13** : son offre servie par `Referee::offer()` ([`react_rules::offer`](self::react_rules) —
//! `react_call_legend`, `block`, `react_play_program`, `end_react_step`, triés par identifiant), et ses réponses jugées
//! sans l'offre entière par [`react_rules::judge`](self::react_rules) puis jouées : `react_call_legend` comme un appel
//! (fiche 3.10, la demande `react` restant ouverte, 9.8), `end_react_step` ([`react::end_react_step`](self::react)),
//! `block` ([`react::block`](self::react), la demande restant ouverte si rien n'est entendu, 9.7) et `react_play_program`
//! comme un `play_program` (fiche 3.9, 11.30.3) ; `react_activate` est jugée depuis la fiche 3.28
//! ([`activate_rules::quick_refusal`](self::activate_rules)), et l'offre ne se sert pas dès qu'une ligne {Quick}
//! activée pourrait être offerte. Ce qu'un blocage ferait entendre (`spend`, `use` {Blocker}) est exécuté depuis la
//! fiche 3.29.
//!
//! **La demande `roll_in` à la fiche 3.4** : son offre et la réponse `roll_gig` (`roll_in_rules`, `roll_in`), servies par
//! `Referee::offer()` et `Referee::answer()` ; un jet qu'une carte entendrait est exécuté depuis la 3.29.
//!
//! **Le pas `fight` à la fiche 3.14** : servi par `advance` quand l'attaque est au pas `fight` contre une Unit et que
//! rien de ce que le pas entend ou rencontre n'est porté — les powers comparées ([`power`]), les perdants (la power
//! décide, 11.4.1), chaque perdant vaincu par l'Unit adverse si celle-ci a power positive ([`defeat`], 11.4.2.3),
//! `Lasting::fought()` ([`crate::effect::lasting`]), l'attaque finie et la demande `main_phase` rouverte, `revealed`
//! (`powers`, `losers`, `defeated`) à l'octet, les remplacements en attente ou rencontrant une défaite compris
//! (servis depuis la fiche 3.26). L'interdiction de défaite est lue depuis la 3.27
//! ([`restrictions`](self::restrictions)), ligne persistante comprise ; les lecteurs persistants (combat gagné,
//! power) sont lus depuis la 3.25, le combat retenu sur une marque depuis la 3.26, et ce qu'une carte entend est
//! exécuté depuis la 3.29.
//!
//! **Le Steal Step à la fiche 3.15** : `open_steal_step` montre la power, le nombre brut de vols et `toChoose`, puis
//! ouvre la demande `steal` ; son offre ([`steal_rules`]) contient chaque dé adverse non déjà choisi, trié par
//! identifiant — comme en PHP, les restrictions limitent le COMPTE à choisir, pas les candidats. `steal_gig` est jugée
//! par [`steal_rules::judge`](self::steal_rules) puis ajoute le dé à `attack.chosen` sans le déplacer
//! ([`steal::choose`](self::steal)). Quand les choix sont clos, [`steal::step`](self::steal) applique les remplacements
//! DÉJÀ décidés, efface leurs marques, déplace les dés ensemble dans l'ordre choisi en gardant propriétaire et valeur,
//! écrit `revealed.stolen` et, s'il y en a, `revealed.prevented`, puis prononce la victoire d'overtime ou rouvre
//! `main_phase`, les remplacements nouveaux ou en attente compris (servis depuis la fiche 3.26). Les restrictions de
//! vol sont lues depuis la 3.27 ([`restrictions`](self::restrictions)), ligne persistante comprise ; les lecteurs
//! persistants de power et `StealsFewer` sont lus depuis la 3.25, les déclencheurs et marques d'événements servis
//! depuis la 3.29.
//!
//! **La fin de partie à la fiche 3.16** : les conditions de fin étaient déjà servies — sept Gigs à la Start Phase et
//! un deck vide à la pioche (3.3, [`start`]), `begin_overtime` et sa victoire instantanée (3.3, [`end`]), la victoire
//! d'overtime au vol (3.15, [`steal`]) —, chacune comparée à l'octet par le harnais sur les parties qui la rencontrent.
//! La fiche 3.16 en fait le module partagé [`overtime`] (`OvertimeWin::winner()` / `checked()`, que l'exécuteur des
//! effets appellera, 3.18+) et porte la concession ([`crate::referee::concession`]), prouvée par son vecteur déclaré :
//! aucune des 90 parties rejouées ne concède.

mod activate;
pub(crate) mod activate_rules;
mod attack;
mod attack_reading;
pub(crate) mod attack_rules;
mod call;
pub(crate) mod call_rules;
pub(crate) mod defeat;
mod end;
mod fight;
pub(crate) mod gear;
pub(crate) mod go_solo_rules;
mod legend;
mod main_phase_offer;
pub(crate) mod overtime;
mod pass_rules;
pub(crate) mod play;
pub(crate) mod play_rules;
pub(crate) mod power;
pub(crate) mod program;
mod react;
mod react_rules;
pub(crate) mod restrictions;
mod roll_in;
mod roll_in_rules;
mod sell;
mod sell_rules;
pub mod skipped;
mod start;
pub(crate) mod steal;
mod steal_rules;
pub(crate) mod triggering;

pub(crate) use activate::consequence as activate_effect;
pub(crate) use activate_rules::unread_cost_change;
pub(crate) use attack::declare as declare_attack;
pub use attack_reading::left;
pub(crate) use attack_rules::{granted, rival_units};
pub(crate) use call::consequence as call_legend;
pub(crate) use end::pass;
pub(crate) use fight::step as fight_step;
pub(crate) use legend::consequence as play_legend;
pub(crate) use main_phase_offer::offer as main_phase_offer;
pub(crate) use pass_rules::judge as judge_main_phase;
pub(crate) use play::consequence as play_from_hand;
pub(crate) use react::block as block_unit;
pub(crate) use react::end_react_step;
pub(crate) use react_rules::{judge as judge_react, offer as react_offer};
pub(crate) use roll_in::consequence as roll_in;
pub(crate) use roll_in_rules::{Reading as RollInReading, offer as roll_in_offer};
pub(crate) use sell::consequence as sell;
pub(crate) use steal::{choose as choose_steal, step as steal_step};
pub(crate) use steal_rules::{judge as judge_steal, offer as steal_offer};

#[cfg(test)]
pub(crate) use go_solo_rules::{GoSoloLines, go_solo_lines};
#[cfg(test)]
pub(crate) use react_rules::{Reactions, reactions};

use crate::cards::CardBook;
use crate::referee::{Advanced, ImposedStep, NotPorted, Revealed, StepTaken, Unserved};
use crate::state::{GameState, Phase};

/// Les cartes suivies (`data/cards.json`, le même export que lit le PHP), le livre partagé du processus
/// — le `CharacteristicsReader` que `SellRules`, `PlayRules`, `CallRules` et `Payment` reçoivent en PHP, partagé par
/// les règles du tour (fiches 3.6, 3.7, 3.10). `None` si l'export ne se lit pas (`cards_contract.rs` le tient lisible) :
/// chaque règle rend alors « non porté », en le nommant.
///
/// Dans les tests seulement, le livre du cas de scénario que ce fil joue ([`crate::scenarios`], cyberpunk E12/3.2).
pub(crate) fn cards() -> Option<&'static CardBook> {
    #[cfg(test)]
    if let Some(played) = crate::scenarios::book::cards() {
        return played;
    }

    CardBook::shared()
}

/// `Turn\TurnStep` : les pas imposés du tour, dans l'ordre des `case` de l'enum PHP.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum TurnStep {
    CheckSevenGigs,
    StartOfTurnEffects,
    Ready,
    Draw,
    OpenMainPhase,
    OpenReactStep,
    Fight,
    OpenStealStep,
    Steal,
    EndOfTurnTriggers,
    EndOfTurnEffects,
    LoseLag,
    ResetTurnActions,
    BeginOvertime,
    BeginTurn,
}

impl TurnStep {
    /// La `value` du `case` PHP, celle que `StepTaken::toArray()` écrit sous `step`.
    pub fn as_str(self) -> &'static str {
        match self {
            TurnStep::CheckSevenGigs => "check_seven_gigs",
            TurnStep::StartOfTurnEffects => "start_of_turn_effects",
            TurnStep::Ready => "ready",
            TurnStep::Draw => "draw",
            TurnStep::OpenMainPhase => "open_main_phase",
            TurnStep::OpenReactStep => "open_react_step",
            TurnStep::Fight => "fight",
            TurnStep::OpenStealStep => "open_steal_step",
            TurnStep::Steal => "steal",
            TurnStep::EndOfTurnTriggers => "end_of_turn_triggers",
            TurnStep::EndOfTurnEffects => "end_of_turn_effects",
            TurnStep::LoseLag => "lose_lag",
            TurnStep::ResetTurnActions => "reset_turn_actions",
            TurnStep::BeginOvertime => "begin_overtime",
            TurnStep::BeginTurn => "begin_turn",
        }
    }

    /// `TurnStep::rules()` : les règles numérotées que le pas applique, dans l'ordre où il les applique.
    pub fn rules(self) -> &'static [&'static str] {
        match self {
            TurnStep::CheckSevenGigs => &["1.11.1", "8.6.1", "1.10", "1.10.1"],
            TurnStep::StartOfTurnEffects => &["8.6.2"],
            TurnStep::Ready => &["8.6.3", "7.7.4"],
            TurnStep::Draw => &["8.6.4", "8.6.4.1", "1.14"],
            TurnStep::OpenMainPhase => &["8.8"],
            TurnStep::OpenReactStep => &["9.6", "9.7"],
            TurnStep::Fight => &["9.16", "11.4", "11.6", "9.17", "9.24"],
            TurnStep::OpenStealStep => &["9.20", "9.20.1"],
            TurnStep::Steal => &["11.5.1.6", "9.20.2", "9.24", "1.11", "1.13"],
            TurnStep::EndOfTurnTriggers => &["8.16", "8.16.1"],
            TurnStep::EndOfTurnEffects => &["8.16", "8.16.1", "8.16.2"],
            TurnStep::LoseLag => &["11.3.2"],
            TurnStep::ResetTurnActions => &["8.11.1", "11.12.1.1", "11.14.2"],
            TurnStep::BeginOvertime => &["8.17", "1.11.1", "1.11.2"],
            TurnStep::BeginTurn => &["8.18"],
        }
    }

    /// `TurnStep::leaves()` : ce que l'état garde du pas pris (`GameState::$phaseStep`) — `PhaseStep::tryFrom()`, donc
    /// `None` pour un pas qui n'est pas un pas de phase (`open_main_phase`, `begin_turn`, ceux d'une attaque).
    pub(crate) fn leaves(self) -> Option<crate::state::PhaseStep> {
        use crate::state::PhaseStep;
        match self {
            TurnStep::CheckSevenGigs => Some(PhaseStep::CheckSevenGigs),
            TurnStep::StartOfTurnEffects => Some(PhaseStep::StartOfTurnEffects),
            TurnStep::Ready => Some(PhaseStep::Ready),
            TurnStep::Draw => Some(PhaseStep::Draw),
            TurnStep::EndOfTurnTriggers => Some(PhaseStep::EndOfTurnTriggers),
            TurnStep::EndOfTurnEffects => Some(PhaseStep::EndOfTurnEffects),
            TurnStep::LoseLag => Some(PhaseStep::LoseLag),
            TurnStep::ResetTurnActions => Some(PhaseStep::ResetTurnActions),
            TurnStep::BeginOvertime => Some(PhaseStep::BeginOvertime),
            _ => None,
        }
    }
}

/// `TurnSteps::next()` : le pas imposé suivant du tour, pris — l'état rendu tel quel ([`Advanced::Rest`]) avant le premier tour, quand un siège est
/// demandé ou que la partie est finie (1.13, 1.17).
///
/// **Les effets d'abord** (10.11.1) : `EffectEngine::next()` prend le pas d'un effet en cours ou en attente avant
/// tout pas de la phase ([`crate::effect::engine`], fiche 3.18) — la file, l'exécuteur, et la demande de la Main
/// Phase ou de la React Step rouverte une fois plus rien en attente. Le hasard composé par l'arbitre est
/// threadé jusqu'aux gestionnaires d'effets qui mélangent (fiche 3.21, le bas de deck) ou tirent (fiche
/// 3.23, le `reroll`), comme `Resolving::$chance` du PHP.
pub fn next(state: GameState, chance: Option<&crate::chance::Chance>) -> Result<Advanced, Unserved> {
    if state.turn == 0 || state.request.is_some() || state.result.is_some() {
        return Ok(Advanced::Rest(state));
    }
    let state = match crate::effect::engine::next(state, cards(), chance)? {
        Advanced::Rest(state) => state,
        taken => return Ok(taken),
    };

    match state.phase {
        Some(Phase::Start) => start::next(state).map(Advanced::Taken),
        // En PHP : l'attaque en cours (`AttackSteps`, fiche 3.12 pour `open_react_step`, 3.13 → 3.15 ensuite), ou le
        // repos d'une Main Phase sans attaque ni remplacement en attente (`TurnSteps.php:65`, fiche 4.1).
        Some(Phase::Main) => attack::next(state),
        Some(Phase::End) => end::next(state).map(Advanced::Taken),
        None => Ok(Advanced::Rest(state)),
    }
}

/// « Non porté », nommé : la route le rend en `501`.
fn not_ported(what: &str) -> Unserved {
    NotPorted::new(what.to_owned()).into()
}

/// Le siège actif : `(int) $state->activeSeat` du PHP, où `null` vaudrait `0` (un tour a toujours son siège actif).
pub(crate) fn active(state: &GameState) -> i64 {
    state.active_seat.unwrap_or_default()
}

/// Un siège (`0` ou `1`) comme indice de `seats`.
fn index(seat: i64) -> usize {
    usize::from(seat == 1)
}

/// `StartPhaseSteps::taken()`, `EndOfTurnSteps::taken()` : le pas pris, l'état gardant ce pas (`withPhaseStep($step->leaves())`).
fn taken(step: TurnStep, seat: i64, mut state: GameState, revealed: Revealed) -> StepTaken {
    state.phase_step = step.leaves();

    StepTaken {
        step: ImposedStep::Turn(step),
        seat: Some(seat),
        state,
        revealed,
        draws: Vec::new(),
        skipped: Vec::new(),
    }
}
