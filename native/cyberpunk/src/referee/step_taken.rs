//! `Engine\StepTaken` : un pas imposé pris — son nom, le siège dont il parle (`null` pour les deux), l'état qu'il
//! laisse, et ce que l'état ne garde pas (`revealed`, les rangs des tirages `draws`).
//!
//! Écrit comme la route `advance` le rend (`document/engine/http.md#advance`) : `{"step": StepTaken::toArray(),
//! "skipped": [...], "state": {"version", "payload"}}`, à l'octet de `json_encode()`.

use serde::ser::{SerializeMap, SerializeSeq};
use serde::{Serialize, Serializer};

use crate::effect::EffectStep;
use crate::setup::SetupStep;
use crate::state::{CURRENT, FoughtFight, GameState, ReplacedVerb, ZoneKind, to_php_json};
use crate::turn::TurnStep;
use crate::turn::skipped::SkippedEffect;

/// L'interface PHP `ImposedStep` : un pas de la mise en place, du tour ou d'un effet. En Rust, un `enum` dont chaque
/// variante porte l'`enum` de sa famille : `Setup` (3.1), `Turn` (3.3), `Effect` (3.18).
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum ImposedStep {
    Setup(SetupStep),
    Turn(TurnStep),
    Effect(EffectStep),
}

impl ImposedStep {
    pub fn as_str(self) -> &'static str {
        match self {
            ImposedStep::Setup(step) => step.as_str(),
            ImposedStep::Turn(step) => step.as_str(),
            ImposedStep::Effect(step) => step.as_str(),
        }
    }

    pub fn rules(self) -> &'static [&'static str] {
        match self {
            ImposedStep::Setup(step) => step.rules(),
            ImposedStep::Turn(step) => step.rules(),
            ImposedStep::Effect(step) => step.rules(),
        }
    }
}

/// `$revealed` : ce que le pas a montré et que l'état oublie. Un `array` PHP, donc un objet quand il a des clefs et
/// `[]` quand il est vide — `json_encode([])` écrit une liste, jamais `{}`.
#[derive(Debug, Clone, PartialEq)]
pub enum Revealed {
    /// `[]` : un pas qui ne montre rien (un mélange, 7.6.1).
    Nothing,
    /// `['rolls' => [d20 du siège 0, d20 du siège 1], 'chooser' => siège ou null]` : un jet de 7.5.1.
    Throw { rolls: [i64; 2], chooser: Option<i64> },
    /// `['gigs' => $gigs]` : le nombre de Gigs du joueur du tour, `check_seven_gigs` (8.6.1).
    Gigs(i64),
    /// `['gigs' => [siège 0, siège 1]]` : le nombre de Gigs de chaque siège, `begin_overtime` (1.11.2).
    GigsBySeat([i64; 2]),
    /// `['kept' => [identités]]` : les cartes qu'une interdiction a gardées dépensées, `ready` (8.6.3, E8/2.23.2).
    Kept(Vec<String>),
    /// `['ended' => '9.6']` : l'attaque a pris fin au lieu d'ouvrir la React Step, `open_react_step` (9.6, fiche 3.12).
    Ended(&'static str),
    /// `['powers' => ['attacker' => int, 'defender' => int], 'losers' => [identités], 'defeated' => [{card, zone,
    /// gears}], 'replacement' => […]]` : le pas `fight` (11.4, fiche 3.14) — les powers comparées, les perdants dans
    /// l'ordre des côtés, chaque pièce vaincue avec la zone où elle est allée et les Gears qui l'ont suivie.
    /// `replacement` n'est écrit que quand un remplacement s'ouvre à ce pas (`Fight::step()`, fiche 3.26) — le pas
    /// reste `fight`, le remplacement montré dans `revealed`.
    Fight {
        powers: Powers,
        losers: Vec<String>,
        defeated: Vec<FightDefeated>,
        replacement: Option<ReplacementOpened>,
    },
    /// `['defeated' => [{card, zone, gears}], 'replaced' => [{verb, seat, cards, dice}]]` : le pas `fight` REPRIS
    /// (`Fight::resumed()` et `Fight::remainder()`, fiche 3.26) — les pièces vaincues maintenant et les actions
    /// remplacées, sans les powers ni les perdants, que le premier pas a montrés.
    FightResumed {
        defeated: Vec<FightDefeated>,
        replaced: Vec<InstructionReplaced>,
    },
    /// `['power' => int, 'steals' => int, 'toChoose' => int]` : l'ouverture du Steal Step (9.20.1, fiche 3.15).
    /// `steals` est la formule brute ; `toChoose` tient compte des Gigs volables et des effets qui réduisent le compte.
    OpenSteal { power: i64, steals: i64, to_choose: i64 },
    /// `['stolen' => [{die, owner, value}], 'prevented' => [{owner, shape}]]` : le pas `steal` (11.5.1.6, fiche 3.15).
    /// `prevented` est absente quand aucun remplacement décidé n'a empêché un dé de bouger, comme le tableau PHP.
    Steal {
        stolen: Vec<StolenDie>,
        prevented: Vec<PreventedDie>,
    },
    /// `['effects' => [ids]]` : les effets en attente du siège servi, dont l'ordre est demandé — `ask_effect_order`
    /// (10.12, fiche 3.18).
    EffectOrder { effects: Vec<i64> },
    /// `['effect' => id, 'card' => identité, 'printed' => carte, 'line' => ligne, 'condition' => null|bool]` :
    /// l'ouverture d'un effet (10.11.3, fiche 3.18). `condition` est la condition de tête lue — `null` quand aucune
    /// ne se lit, et le socle ne sert que ce cas (la lire est la fiche 3.19).
    OpenEffect {
        effect: i64,
        card: String,
        printed: String,
        line: i64,
        condition: Option<bool>,
    },
    /// `['effect' => id, 'card' => identité, 'printed' => carte, 'program' => {card, printed, to}]` : la fin d'un
    /// effet (10.11.3, fiche 3.18) — `program` seulement quand un Program tenu entre au trash ou sous le deck.
    /// `replacement` est écrit à la place de `program` pour une ligne de remplacement qui finit
    /// (`Replacements::finished()`, fiche 3.26) : `{effect, card, printed, replacement}`.
    FinishEffect {
        effect: i64,
        card: String,
        printed: String,
        program: Option<RevealedProgram>,
        replacement: Option<MarkRevealed>,
    },
    /// `['effect' => id, 'at' => place, 'request' => genre, 'instead' => place]` : une question ouverte —
    /// `ask_choice` (2.1.1, fiche 3.18). `instead` n'est écrite que pour un « may … instead » demandé avant.
    AskChoice {
        effect: i64,
        at: String,
        request: &'static str,
        instead: Option<String>,
    },
    /// `['effect' => id, 'at' => place, 'passed' => cause]` : une instruction passée over — `resolve_instruction`
    /// sans rien faire (10.6, 10.7, fiche 3.18).
    PassedInstruction {
        effect: i64,
        at: String,
        passed: &'static str,
    },
    /// `['expired' => [{source, card, cards, duration}]]` : les effets à durée qui finissent —
    /// `start_of_turn_effects` (8.6.2.1, fiche 3.29). Vide, le pas n'écrit que `[]`.
    Expired(Vec<EndedEffect>),
    /// `['fired' => [{card, printed, at, timing, controller, effect}]]` : les déclencheurs créés dus à la fin du
    /// tour, rendus en attente — `end_of_turn_triggers` (8.16.1, fiche 3.29). Vide, le pas n'écrit que `[]`.
    Fired(Vec<FiredTrigger>),
    /// `['expired' => [...], 'lapsed' => [...]]` : `end_of_turn_effects` (8.16.2, fiche 3.29) — les effets « this
    /// turn » qui finissent et les déclencheurs créés dont le moment ne peut plus venir. Chaque clef n'est écrite
    /// que quand sa liste ne l'est pas ; les deux vides, le pas n'écrit que `[]`.
    EndEffects {
        expired: Vec<EndedEffect>,
        lapsed: Vec<LapsedTrigger>,
    },
    /// `['effect' => id, 'at' => place, 'choice' => 'both'|int]` : l'option d'un choix prise —
    /// `resolve_instruction` (10.31, FAQ A215, A269, fiche 3.20) ; `both` pour « choose both », qui ne
    /// demande rien, le rang de l'option sinon.
    ChoiceTaken {
        effect: i64,
        at: String,
        choice: ChoiceRevealed,
    },
    /// `['effect' => id, 'at' => place, 'verb' => verbe, 'done' => bool, …]` : une instruction résolue par
    /// le gestionnaire de son verbe — `resolve_instruction` (10.2.1, 10.10, fiches 3.21 et 3.22). `done` dit si
    /// l'instruction a lié quel que chose à sa place (10.6.1) ; le corps porte ce que le gestionnaire a
    /// montré en plus, dans l'ordre des clefs du tableau PHP.
    InstructionResolved {
        effect: i64,
        at: String,
        verb: String,
        done: bool,
        body: InstructionBody,
    },
    /// `['effect' => id, 'at' => place, 'verb' => verbe, 'prevented' => true]` : « the Gig isn't stolen »
    /// (`Executor::prevented()`, E8/2.21, ADR 0528, fiche 3.26) — l'action de l'événement empêchée, liée sans
    /// gestionnaire ; pas de `done`, la liaison est celle de la cible de l'événement.
    PreventedInstruction { effect: i64, at: String, verb: String },
    /// `['effect' => id, 'at' => place, 'restricted' => [{cards, verb, modality, duration}, …]]` : le nœud
    /// `delayed` BORNÉ (`EffectNodes::bounded()`, E8/2.23.3, ADR 0702, fiche 3.27) — chaque effet du
    /// déclencheur résolu par `RestrictionHandler::resolve()` à `{at}.effects.N`, les entrées nulles
    /// filtrées (aucune pièce désignée, FAQ A184) ; pas de `verb` ni de `done`, comme le tableau du PHP.
    DelayedRestricted {
        effect: i64,
        at: String,
        restricted: Vec<RestrictedEntry>,
    },
    /// `['effect' => id, 'at' => place, 'created' => {card, printed, at, timing}]` : le nœud `delayed` qui
    /// CRÉE un déclencheur (`EffectNodes::delayed()`, 10.16, 8.16.1, fiche 3.27) — l'entrée ajoutée à
    /// `effects.delayed`, qui tirera à la fin d'un tour (fiche 3.29).
    TriggerCreated {
        effect: i64,
        at: String,
        created: CreatedTrigger,
    },
    /// Un remplacement ouvert par ce pas — `open_replacement` ou `ask_replacement_order` (10.24, 10.25, 10.28,
    /// fiche 3.26), ouvert par le pas `fight` repris, le pas `steal` ou l'exécuteur. `at` n'est écrit que par
    /// l'exécuteur, qui ouvre depuis une instruction (`['at' => $at, ...$revealed]` du PHP).
    ReplacementOpened {
        at: Option<String>,
        opened: ReplacementOpened,
    },
}

/// `revealed.restricted[]` du nœud `delayed` borné — une restriction écrite par `RestrictionHandler` :
/// `{cards, verb, modality, duration}`, les quatre clefs toujours écrites, dans l'ordre du tableau PHP.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct RestrictedEntry {
    pub cards: Vec<String>,
    pub verb: String,
    pub modality: Option<&'static str>,
    pub duration: &'static str,
}

/// `revealed.created` du nœud `delayed` — le déclencheur créé : `{card, printed, at, timing}`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct CreatedTrigger {
    pub card: String,
    pub printed: String,
    pub at: String,
    pub timing: &'static str,
}

/// `revealed.expired[]` — un effet à durée qui finit : `{source, card, cards, duration}`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct EndedEffect {
    pub source: String,
    pub card: String,
    pub cards: Vec<String>,
    pub duration: &'static str,
}

/// `revealed.fired[]` — un déclencheur créé dû, avec l'effet qu'il apporte : `{card, printed, at, timing,
/// controller, effect}`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct FiredTrigger {
    pub card: String,
    pub printed: String,
    pub at: String,
    pub timing: &'static str,
    pub controller: i64,
    pub effect: i64,
}

/// `revealed.lapsed[]` — un déclencheur créé dont le moment ne peut plus venir : `{card, printed, at, timing,
/// controller}`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct LapsedTrigger {
    pub card: String,
    pub printed: String,
    pub at: String,
    pub timing: &'static str,
    pub controller: i64,
}

/// `revealed.choice` du pas d'un choix : `both` ou le rang de l'option prise.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum ChoiceRevealed {
    Both,
    Option(i64),
}

/// Le corps du `revealed` d'une instruction résolue — ce que le gestionnaire du verbe a montré outre
/// `effect`, `at`, `verb` et `done`, chaque variante dans l'ordre des clefs du tableau PHP (fiches 3.21
/// et 3.22).
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum InstructionBody {
    /// Rien de plus : le verbe `equip`, un don sans carte ni montant (`PowerGift::given` sur rien).
    Nothing,
    /// `[$verbe => [identités], 'pending' => int]` : les cartes tournées par `ready` ou `spend`
    /// (`OrientHandler`) ; `pending` n'est écrit que pour `spend`, qui entend ce qu'il dépense.
    Turned {
        verb: &'static str,
        turned: Vec<String>,
        pending: Option<i64>,
    },
    /// `['defeated' => [{card, zone, gears, seat}], 'pending' => int, 'replaced' => [{verb, seat, cards, dice}]]` :
    /// le verbe `defeat` (`DefeatHandler`), chaque pièce vaincue avec la zone où elle est allée, les Gears qui
    /// l'ont suivie et le siège qui la tenait ; `replaced` n'est écrit que quand des actions décidées ont été
    /// remplacées (`Replaced::revealed()`, fiche 3.26), après `pending`.
    Defeated {
        defeated: Vec<InstructionDefeated>,
        pending: i64,
        replaced: Vec<InstructionReplaced>,
    },
    /// `['given' => ['cards' => […], 'amount' => int, 'duration' => string]]` (`PowerGift::given`) ou
    /// `['given' => ['cards' => […], 'keyword' => string, 'duration' => string]]` (`PowerGift::keyword`) ou
    /// `['given' => ['cards' => […], 'fewer' => int, 'duration' => string]]` (`PowerGift::fewer`, le
    /// « steals 1 fewer Gig » d'un `steal`) : les verbes `give`, `have`, `gain_power`, `lose_power` et la
    /// forme « fewer » de `steal` (fiche 3.23).
    Given {
        cards: Vec<String>,
        amount: Option<i64>,
        keyword: Option<&'static str>,
        fewer: Option<i64>,
        duration: &'static str,
    },
    /// `['played' => ['cards' => […], 'holder' => string|null]]` : le verbe `play` (`PlayHandler`). `eddies`, les €$
    /// payés pour elles (0 « for free »), n'est PAS écrit : [`crate::count`] le lit.
    Played {
        cards: Vec<String>,
        holder: Option<String>,
        eddies: usize,
    },
    /// `['nextProgram' => ['seat' => int, 'change' => int]]` : « your next Program … » (`PlayHandler::next`).
    NextProgram { seat: i64, change: i64 },
    /// `['called' => ['card' => string, 'pending' => int]]` : le verbe `call` (`CallHandler`).
    Called { card: String, pending: i64 },
    /// Le `give` de « Give a friendly Unit these effects » : `['passed' => 'instead']` quand le choix qui
    /// suit l'instruction tient (`Executor::given()`).
    GivenEffects { passed: Option<&'static str> },
    /// `['moved' => [{card, from, to, seat}]]` : les verbes qui déplacent des cartes (`discard`,
    /// `trash`, `bottom_deck`, `return` — fiche 3.21 ; `add`, `sell` — fiche 3.23), chaque carte
    /// déplacée avec la zone quittée, celle atteinte (`removed` pour une Legend retirée du jeu) et
    /// son propriétaire. La clef est écrite même quand la liste est vide, comme le tableau du PHP.
    Moved { moved: Vec<InstructionMoved> },
    /// `['moved' => […], 'afterPlayed' => […]]` : « Bottom-deck it after you play it »
    /// (`BottomDeckHandler::after`, fiche 3.21) — les cartes déplacées maintenant, et les Programs
    /// tenus nommés pour plus tard (`afterPlayed`, écrit seulement quand il y en a).
    MovedAfterPlayed {
        moved: Vec<InstructionMoved>,
        after_played: Vec<String>,
    },
    /// `['equipped' => {card, from, to}]` : le verbe `move` (`MoveHandler`, fiche 3.21) — le Gear
    /// déplacé, la source dont il était équipé, l'Unit à qui il l'est maintenant.
    Equipped { card: String, from: String, to: String },
    /// `['shown' => {cards, seats}]` : les verbes qui ne déplacent rien (`search`, `look_at`,
    /// `reveal` — `Shown::resolve`, fiche 3.21), les cartes montrées et les sièges qui les voient.
    Shown { cards: Vec<String>, seats: Vec<i64> },
    /// `['gigs' => [{die, owner, from, to, before, after}], 'pending' => int, 'replaced' => […]]` : les
    /// verbes des Gigs — `set`, `swap`, `reroll`, `adjust`, `increase`, `decrease` et `steal` (fiche 3.23,
    /// `GigMoves::seen()`). `gigs` est absente quand aucun dé n'a bougé (un `steal` dont chaque action a
    /// été remplacée) ; `pending` est écrite quand le verbe entend son évènement — toujours, dans le moteur
    /// composé — ; `replaced` n'est écrite que pour un `steal` dont des actions décidées ont été remplacées
    /// (`Replaced::revealed()`), dans l'ordre des clefs du tableau PHP.
    Gigs {
        gigs: Option<Vec<InstructionGig>>,
        pending: Option<i64>,
        replaced: Vec<InstructionReplaced>,
    },
    /// `['paid' => int, 'spent' => [identités], 'pending' => int]` : le verbe `pay` (fiche 3.23,
    /// `PayHandler`). `spent` est absente quand le paiement ne se fait pas en entier (11.1.2 : le corps
    /// vaut `['paid' => 0]` seul) ; `pending` est écrite quand le paiement entend les cartes dépensées.
    Paid {
        paid: i64,
        spent: Option<Vec<String>>,
        pending: Option<i64>,
    },
    /// `['chosen' => string|null]` : le verbe `choose` (`ChooseHandler`, fiche 3.24) — le type choisi,
    /// `null` quand la liaison ne nomme aucun des quatre types.
    Chosen { type_: Option<&'static str> },
    /// `['used' => ['cards' => […], 'keyword' => string|null]]` : le verbe `use` (`UseHandler`,
    /// fiche 3.24) — les Legendes nommées par l'effet à durée écrit et le mot-clef lu brut.
    Used {
        cards: Vec<String>,
        keyword: Option<&'static str>,
    },
    /// `['ignored' => int]` : le verbe `ignore` (`IgnoreHandler`, fiche 3.24) — le compte des effets
    /// que le jet écarté avait rendus en attente et qui en sont retirés.
    Ignored { ignored: i64 },
    /// `['restricted' => ['cards' => […], 'verb' => string, 'modality' => string|null, 'duration' => string]]` :
    /// le gestionnaire `RestrictionHandler` (fiche 3.24) — l'interdiction, la permission ou l'obligation
    /// ÉCRITE : les pièces qu'elle nomme (aucune pour une classe), son verbe, sa modalité et sa durée.
    Restricted {
        cards: Vec<String>,
        verb: String,
        modality: Option<&'static str>,
        duration: &'static str,
    },
}

/// Une carte déplacée par un verbe de zone (fiche 3.21) ou par `add`/`sell` (fiche 3.23) — `Moves::move()`
/// rend `[card, from, to, seat]` par carte, ce que la vue du pas sert comme `moved`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct InstructionMoved {
    pub card: String,
    pub from: String,
    pub to: String,
    pub seat: i64,
}

/// Un Gig changé ou déplacé par un verbe de la fiche 3.23 — `GigMoves::seen()` : `{die, owner, from, to,
/// before, after}`, tout public (5.11.2, 5.12.2).
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct InstructionGig {
    pub die: String,
    pub owner: i64,
    pub from: String,
    pub to: String,
    pub before: i64,
    pub after: i64,
}

/// Une action d'un `steal` remplacée par un remplacement déjà décidé — `Action::toArray()` :
/// `{verb, seat, cards, dice}` (`Replaced::revealed()`).
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct InstructionReplaced {
    pub verb: &'static str,
    pub seat: i64,
    pub cards: Vec<String>,
    pub dice: Vec<InstructionReplacedDie>,
}

/// Le dé d'une action remplacée — `DieIdentity::toArray()` : `{owner, shape}`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct InstructionReplacedDie {
    pub owner: i64,
    pub shape: &'static str,
}

/// `ReplacedMark::toArray()` — une marque de remplacement montrée (`ReplacementOrder::asked()`,
/// `Replacements::finished()`, fiche 3.26) : `{card, line, verb, cards, dice, applied, fight?}` — `fight`
/// seulement sur la marque d'un perdant qui a perdu son combat (1.15), écrite après `applied`.
#[derive(Debug, Clone, PartialEq)]
pub struct MarkRevealed {
    pub card: String,
    pub line: i64,
    pub verb: ReplacedVerb,
    pub cards: Vec<String>,
    pub dice: Vec<InstructionReplacedDie>,
    pub applied: Option<bool>,
    pub fight: Option<FoughtFight>,
}

/// Ce qu'un remplacement ouvert montre — `Replacements::open()` ou `ReplacementOrder::asked()` (fiche 3.26).
/// `step()` est le `ReplacementOrder::step()` du PHP : la clef `request` de la forme demandée fait le pas
/// `ask_replacement_order`, sinon `open_replacement`.
#[derive(Debug, Clone, PartialEq)]
pub enum ReplacementOpened {
    /// `['effect' => id, 'controller' => siège, 'card' => identité, 'printed' => carte, 'line' => ligne,
    /// 'optional' => bool, 'action' => {verb, seat, cards, dice}, 'suspended' => bool]` : le remplacement
    /// s'ouvre comme l'effet qui se résout, l'effet déjà en cours suspendu.
    Open {
        effect: i64,
        controller: i64,
        card: String,
        printed: String,
        line: i64,
        optional: bool,
        action: InstructionReplaced,
        suspended: bool,
    },
    /// `['controller' => siège, 'request' => 'order_replacements', 'action' => {…}, 'replacements' => [marques]]` :
    /// deux remplacements ou plus de même sorte rencontrent l'action, le joueur affecté choisit (10.28.1, 10.28.2).
    Asked {
        controller: i64,
        action: InstructionReplaced,
        replacements: Vec<MarkRevealed>,
    },
}

impl ReplacementOpened {
    /// `ReplacementOrder::step()` : la clef `request` de la forme demandée fait le pas `ask_replacement_order`.
    pub fn step(&self) -> EffectStep {
        match self {
            ReplacementOpened::Open { .. } => EffectStep::OpenReplacement,
            ReplacementOpened::Asked { .. } => EffectStep::AskReplacementOrder,
        }
    }

    /// Le siège que le pas montre (`$revealed['controller']`).
    pub fn controller(&self) -> i64 {
        match self {
            ReplacementOpened::Open { controller, .. } | ReplacementOpened::Asked { controller, .. } => *controller,
        }
    }
}

/// Une pièce vaincue par le verbe `defeat` : `{card, zone, gears, seat}`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct InstructionDefeated {
    pub card: String,
    /// La zone qu'elle a quittée, le field ou le Legends area (11.6.1). PAS écrite : [`crate::count`] la lit.
    pub from: ZoneKind,
    pub zone: &'static str,
    pub gears: Vec<String>,
    pub seat: i64,
}

/// `revealed.program` du pas `finish_effect` : le Program rendu à son propriétaire — `{card, printed, to}`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct RevealedProgram {
    pub card: String,
    pub printed: String,
    pub to: &'static str,
}

/// `revealed.powers` du pas `fight` : `{attacker, defender}`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Powers {
    pub attacker: i64,
    pub defender: i64,
}

/// Une pièce vaincue du pas `fight` : `{card, zone, gears}` — la zone où elle est allée (`trash` ou `removed`) et
/// les Gears qui l'ont suivie, dans leur ordre.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct FightDefeated {
    pub card: String,
    pub zone: &'static str,
    pub gears: Vec<String>,
}

/// Un Gig déplacé par le pas `steal` : sa désignation, son propriétaire inchangé et sa valeur conservée.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct StolenDie {
    pub die: String,
    pub owner: i64,
    pub value: i64,
}

/// Un Gig choisi dont un remplacement déjà appliqué a empêché le vol : `{owner, shape}`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct PreventedDie {
    pub owner: i64,
    pub shape: String,
}

impl Serialize for Revealed {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        match self {
            Revealed::Nothing => serializer.serialize_seq(Some(0))?.end(),
            Revealed::Throw { rolls, chooser } => {
                // Les clefs dans l'ordre du tableau PHP : `rolls` puis `chooser`.
                let mut map = serializer.serialize_map(Some(2))?;
                map.serialize_entry("rolls", rolls)?;
                map.serialize_entry("chooser", chooser)?;
                map.end()
            }
            Revealed::Gigs(gigs) => {
                let mut map = serializer.serialize_map(Some(1))?;
                map.serialize_entry("gigs", gigs)?;
                map.end()
            }
            Revealed::GigsBySeat(gigs) => {
                let mut map = serializer.serialize_map(Some(1))?;
                map.serialize_entry("gigs", gigs)?;
                map.end()
            }
            Revealed::Kept(cards) => {
                let mut map = serializer.serialize_map(Some(1))?;
                map.serialize_entry("kept", cards)?;
                map.end()
            }
            Revealed::Ended(rule) => {
                let mut map = serializer.serialize_map(Some(1))?;
                map.serialize_entry("ended", rule)?;
                map.end()
            }
            Revealed::Fight {
                powers,
                losers,
                defeated,
                replacement,
            } => {
                // Les clefs dans l'ordre du tableau PHP : `powers`, `losers`, `defeated`, puis `replacement`
                // seulement quand un remplacement s'ouvre à ce pas.
                let mut map = serializer.serialize_map(Some(if replacement.is_some() { 4 } else { 3 }))?;
                map.serialize_entry("powers", powers)?;
                map.serialize_entry("losers", losers)?;
                map.serialize_entry("defeated", defeated)?;
                if let Some(replacement) = replacement {
                    map.serialize_entry("replacement", replacement)?;
                }
                map.end()
            }
            Revealed::FightResumed { defeated, replaced } => {
                // Les clefs dans l'ordre du tableau PHP : `defeated` puis `replaced`, écrites même vides.
                let mut map = serializer.serialize_map(Some(2))?;
                map.serialize_entry("defeated", defeated)?;
                map.serialize_entry("replaced", replaced)?;
                map.end()
            }
            Revealed::OpenSteal {
                power,
                steals,
                to_choose,
            } => {
                // Les clefs dans l'ordre du tableau PHP : `power`, `steals`, `toChoose`.
                let mut map = serializer.serialize_map(Some(3))?;
                map.serialize_entry("power", power)?;
                map.serialize_entry("steals", steals)?;
                map.serialize_entry("toChoose", to_choose)?;
                map.end()
            }
            Revealed::Steal { stolen, prevented } => {
                // `stolen` toujours, `prevented` seulement quand le PHP l'écrit (non vide).
                let mut map = serializer.serialize_map(Some(if prevented.is_empty() { 1 } else { 2 }))?;
                map.serialize_entry("stolen", stolen)?;
                if !prevented.is_empty() {
                    map.serialize_entry("prevented", prevented)?;
                }
                map.end()
            }
            Revealed::EffectOrder { effects } => {
                let mut map = serializer.serialize_map(Some(1))?;
                map.serialize_entry("effects", effects)?;
                map.end()
            }
            Revealed::OpenEffect {
                effect,
                card,
                printed,
                line,
                condition,
            } => {
                // Les clefs dans l'ordre du tableau PHP ; `condition` toujours écrite, `null` comprise.
                let mut map = serializer.serialize_map(Some(5))?;
                map.serialize_entry("effect", effect)?;
                map.serialize_entry("card", card)?;
                map.serialize_entry("printed", printed)?;
                map.serialize_entry("line", line)?;
                map.serialize_entry("condition", condition)?;
                map.end()
            }
            Revealed::FinishEffect {
                effect,
                card,
                printed,
                program,
                replacement,
            } => {
                let extra = usize::from(program.is_some()) + usize::from(replacement.is_some());
                let mut map = serializer.serialize_map(Some(3 + extra))?;
                map.serialize_entry("effect", effect)?;
                map.serialize_entry("card", card)?;
                map.serialize_entry("printed", printed)?;
                // `replacement` (une ligne de remplacement qui finit, fiche 3.26) ou `program`, jamais les deux.
                if let Some(replacement) = replacement {
                    map.serialize_entry("replacement", replacement)?;
                }
                if let Some(program) = program {
                    map.serialize_entry("program", program)?;
                }
                map.end()
            }
            Revealed::AskChoice {
                effect,
                at,
                request,
                instead,
            } => {
                let mut map = serializer.serialize_map(Some(if instead.is_some() { 4 } else { 3 }))?;
                map.serialize_entry("effect", effect)?;
                map.serialize_entry("at", at)?;
                map.serialize_entry("request", request)?;
                if let Some(instead) = instead {
                    map.serialize_entry("instead", instead)?;
                }
                map.end()
            }
            Revealed::PassedInstruction { effect, at, passed } => {
                let mut map = serializer.serialize_map(Some(3))?;
                map.serialize_entry("effect", effect)?;
                map.serialize_entry("at", at)?;
                map.serialize_entry("passed", passed)?;
                map.end()
            }
            Revealed::Expired(ended) => {
                if ended.is_empty() {
                    serializer.serialize_seq(Some(0))?.end()
                } else {
                    let mut map = serializer.serialize_map(Some(1))?;
                    map.serialize_entry("expired", ended)?;
                    map.end()
                }
            }
            Revealed::Fired(fired) => {
                if fired.is_empty() {
                    serializer.serialize_seq(Some(0))?.end()
                } else {
                    let mut map = serializer.serialize_map(Some(1))?;
                    map.serialize_entry("fired", fired)?;
                    map.end()
                }
            }
            Revealed::EndEffects { expired, lapsed } => {
                if expired.is_empty() && lapsed.is_empty() {
                    serializer.serialize_seq(Some(0))?.end()
                } else {
                    // Les clefs dans l'ordre du tableau PHP : `expired` puis `lapsed`, chacune absente quand vide.
                    let mut map = serializer
                        .serialize_map(Some(usize::from(!expired.is_empty()) + usize::from(!lapsed.is_empty())))?;
                    if !expired.is_empty() {
                        map.serialize_entry("expired", expired)?;
                    }
                    if !lapsed.is_empty() {
                        map.serialize_entry("lapsed", lapsed)?;
                    }
                    map.end()
                }
            }
            Revealed::ChoiceTaken { effect, at, choice } => {
                // Les clefs dans l'ordre du tableau PHP ; `choice` écrit « both » ou le rang de l'option.
                let mut map = serializer.serialize_map(Some(3))?;
                map.serialize_entry("effect", effect)?;
                map.serialize_entry("at", at)?;
                match choice {
                    ChoiceRevealed::Both => map.serialize_entry("choice", "both")?,
                    ChoiceRevealed::Option(option) => map.serialize_entry("choice", option)?,
                }
                map.end()
            }
            Revealed::InstructionResolved {
                effect,
                at,
                verb,
                done,
                body,
            } => {
                // Les clefs dans l'ordre du tableau PHP : `effect`, `at`, `verb`, `done`, puis le corps.
                let extra = match body {
                    InstructionBody::Nothing => 0,
                    InstructionBody::Turned { pending, .. } => 1 + usize::from(pending.is_some()),
                    InstructionBody::Defeated { replaced, .. } => 2 + usize::from(!replaced.is_empty()),
                    InstructionBody::Given { .. } => 1,
                    InstructionBody::Played { .. } => 1,
                    InstructionBody::NextProgram { .. } => 1,
                    InstructionBody::Called { .. } => 1,
                    InstructionBody::GivenEffects { passed } => usize::from(passed.is_some()),
                    InstructionBody::Moved { .. } => 1,
                    InstructionBody::MovedAfterPlayed { after_played, .. } => {
                        1 + usize::from(!after_played.is_empty())
                    }
                    InstructionBody::Equipped { .. } => 1,
                    InstructionBody::Shown { .. } => 1,
                    InstructionBody::Gigs {
                        gigs,
                        pending,
                        replaced,
                    } => {
                        usize::from(gigs.is_some())
                            + usize::from(pending.is_some())
                            + usize::from(!replaced.is_empty())
                    }
                    InstructionBody::Paid { spent, pending, .. } => {
                        1 + usize::from(spent.is_some()) + usize::from(pending.is_some())
                    }
                    InstructionBody::Chosen { .. } => 1,
                    InstructionBody::Used { .. } => 1,
                    InstructionBody::Ignored { .. } => 1,
                    InstructionBody::Restricted { .. } => 1,
                };
                let mut map = serializer.serialize_map(Some(4 + extra))?;
                map.serialize_entry("effect", effect)?;
                map.serialize_entry("at", at)?;
                map.serialize_entry("verb", verb)?;
                map.serialize_entry("done", done)?;
                match body {
                    InstructionBody::Nothing => {}
                    InstructionBody::Turned { verb, turned, pending } => {
                        map.serialize_entry(verb, turned)?;
                        if let Some(pending) = pending {
                            map.serialize_entry("pending", pending)?;
                        }
                    }
                    InstructionBody::Defeated {
                        defeated,
                        pending,
                        replaced,
                    } => {
                        map.serialize_entry("defeated", defeated)?;
                        map.serialize_entry("pending", pending)?;
                        if !replaced.is_empty() {
                            map.serialize_entry("replaced", replaced)?;
                        }
                    }
                    InstructionBody::Given {
                        cards,
                        amount,
                        keyword,
                        fewer,
                        duration,
                    } => {
                        map.serialize_entry(
                            "given",
                            &GivenBody {
                                cards,
                                amount,
                                keyword,
                                fewer,
                                duration,
                            },
                        )?;
                    }
                    InstructionBody::Played { cards, holder, .. } => {
                        map.serialize_entry("played", &PlayedBody { cards, holder })?;
                    }
                    InstructionBody::NextProgram { seat, change } => {
                        map.serialize_entry(
                            "nextProgram",
                            &NextProgramBody {
                                seat: *seat,
                                change: *change,
                            },
                        )?;
                    }
                    InstructionBody::Called { card, pending } => {
                        map.serialize_entry(
                            "called",
                            &CalledBody {
                                card,
                                pending: *pending,
                            },
                        )?;
                    }
                    InstructionBody::GivenEffects { passed } => {
                        if let Some(passed) = passed {
                            map.serialize_entry("passed", passed)?;
                        }
                    }
                    InstructionBody::Moved { moved } => {
                        map.serialize_entry("moved", moved)?;
                    }
                    InstructionBody::MovedAfterPlayed { moved, after_played } => {
                        // Les clefs dans l'ordre du tableau PHP : `moved` puis `afterPlayed`, cette
                        // dernière seulement quand le PHP l'écrit (non vide).
                        map.serialize_entry("moved", moved)?;
                        if !after_played.is_empty() {
                            map.serialize_entry("afterPlayed", after_played)?;
                        }
                    }
                    InstructionBody::Equipped { card, from, to } => {
                        map.serialize_entry("equipped", &EquippedBody { card, from, to })?;
                    }
                    InstructionBody::Shown { cards, seats } => {
                        map.serialize_entry("shown", &ShownBody { cards, seats })?;
                    }
                    InstructionBody::Gigs {
                        gigs,
                        pending,
                        replaced,
                    } => {
                        // Les clefs dans l'ordre du tableau PHP : `gigs`, `pending`, `replaced`.
                        if let Some(gigs) = gigs {
                            map.serialize_entry("gigs", gigs)?;
                        }
                        if let Some(pending) = pending {
                            map.serialize_entry("pending", pending)?;
                        }
                        if !replaced.is_empty() {
                            map.serialize_entry("replaced", replaced)?;
                        }
                    }
                    InstructionBody::Paid { paid, spent, pending } => {
                        // Les clefs dans l'ordre du tableau PHP : `paid`, `spent`, `pending`.
                        map.serialize_entry("paid", paid)?;
                        if let Some(spent) = spent {
                            map.serialize_entry("spent", spent)?;
                        }
                        if let Some(pending) = pending {
                            map.serialize_entry("pending", pending)?;
                        }
                    }
                    InstructionBody::Chosen { type_ } => {
                        // `chosen` toujours écrit, `null` comprise, comme le tableau du PHP.
                        map.serialize_entry("chosen", type_)?;
                    }
                    InstructionBody::Used { cards, keyword } => {
                        map.serialize_entry("used", &UsedBody { cards, keyword })?;
                    }
                    InstructionBody::Ignored { ignored } => {
                        map.serialize_entry("ignored", ignored)?;
                    }
                    InstructionBody::Restricted {
                        cards,
                        verb,
                        modality,
                        duration,
                    } => {
                        map.serialize_entry(
                            "restricted",
                            &RestrictedBody {
                                cards,
                                verb,
                                modality,
                                duration,
                            },
                        )?;
                    }
                }
                map.end()
            }
            Revealed::PreventedInstruction { effect, at, verb } => {
                // Les clefs dans l'ordre du tableau PHP : `effect`, `at`, `verb`, `prevented` — pas de `done`.
                let mut map = serializer.serialize_map(Some(4))?;
                map.serialize_entry("effect", effect)?;
                map.serialize_entry("at", at)?;
                map.serialize_entry("verb", verb)?;
                map.serialize_entry("prevented", &true)?;
                map.end()
            }
            Revealed::DelayedRestricted { effect, at, restricted } => {
                // Les clefs dans l'ordre du tableau PHP : `effect`, `at`, `restricted` — pas de `verb` ni
                // de `done` (`EffectNodes::step()` du PHP).
                let mut map = serializer.serialize_map(Some(3))?;
                map.serialize_entry("effect", effect)?;
                map.serialize_entry("at", at)?;
                map.serialize_entry("restricted", restricted)?;
                map.end()
            }
            Revealed::TriggerCreated { effect, at, created } => {
                // Les clefs dans l'ordre du tableau PHP : `effect`, `at`, `created`.
                let mut map = serializer.serialize_map(Some(3))?;
                map.serialize_entry("effect", effect)?;
                map.serialize_entry("at", at)?;
                map.serialize_entry("created", created)?;
                map.end()
            }
            Revealed::ReplacementOpened { at, opened } => {
                // `at` d'abord quand l'exécuteur l'écrit (`['at' => $at, ...$revealed]`), puis les clefs de la forme.
                let extra = usize::from(at.is_some());
                let mut map = serializer.serialize_map(Some(opened.len() + extra))?;
                if let Some(at) = at {
                    map.serialize_entry("at", at)?;
                }
                opened.serialize_entries(&mut map)?;
                map.end()
            }
        }
    }
}

impl ReplacementOpened {
    /// Le nombre de clefs de la forme, `request` comprise pour la forme demandée.
    fn len(&self) -> usize {
        match self {
            ReplacementOpened::Open { .. } => 8,
            ReplacementOpened::Asked { .. } => 4,
        }
    }

    /// Les clefs de la forme, dans l'ordre du tableau PHP, sans `at`.
    fn serialize_entries<S: SerializeMap>(&self, map: &mut S) -> Result<(), S::Error> {
        match self {
            ReplacementOpened::Open {
                effect,
                controller,
                card,
                printed,
                line,
                optional,
                action,
                suspended,
            } => {
                map.serialize_entry("effect", effect)?;
                map.serialize_entry("controller", controller)?;
                map.serialize_entry("card", card)?;
                map.serialize_entry("printed", printed)?;
                map.serialize_entry("line", line)?;
                map.serialize_entry("optional", optional)?;
                map.serialize_entry("action", action)?;
                map.serialize_entry("suspended", suspended)?;
            }
            ReplacementOpened::Asked {
                controller,
                action,
                replacements,
            } => {
                map.serialize_entry("controller", controller)?;
                map.serialize_entry("request", "order_replacements")?;
                map.serialize_entry("action", action)?;
                map.serialize_entry("replacements", replacements)?;
            }
        }
        Ok(())
    }
}

impl Serialize for ReplacementOpened {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(self.len()))?;
        self.serialize_entries(&mut map)?;
        map.end()
    }
}

impl Serialize for MarkRevealed {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        // Les clefs dans l'ordre du tableau PHP ; `fight` seulement quand la marque le porte, après `applied`.
        let mut map = serializer.serialize_map(Some(if self.fight.is_some() { 7 } else { 6 }))?;
        map.serialize_entry("card", &self.card)?;
        map.serialize_entry("line", &self.line)?;
        map.serialize_entry("verb", &self.verb)?;
        map.serialize_entry("cards", &self.cards)?;
        map.serialize_entry("dice", &self.dice)?;
        map.serialize_entry("applied", &self.applied)?;
        if let Some(fight) = &self.fight {
            map.serialize_entry("fight", fight)?;
        }
        map.end()
    }
}

impl Serialize for EndedEffect {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(4))?;
        map.serialize_entry("source", &self.source)?;
        map.serialize_entry("card", &self.card)?;
        map.serialize_entry("cards", &self.cards)?;
        map.serialize_entry("duration", self.duration)?;
        map.end()
    }
}

impl Serialize for FiredTrigger {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(6))?;
        map.serialize_entry("card", &self.card)?;
        map.serialize_entry("printed", &self.printed)?;
        map.serialize_entry("at", &self.at)?;
        map.serialize_entry("timing", self.timing)?;
        map.serialize_entry("controller", &self.controller)?;
        map.serialize_entry("effect", &self.effect)?;
        map.end()
    }
}

impl Serialize for LapsedTrigger {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(5))?;
        map.serialize_entry("card", &self.card)?;
        map.serialize_entry("printed", &self.printed)?;
        map.serialize_entry("at", &self.at)?;
        map.serialize_entry("timing", self.timing)?;
        map.serialize_entry("controller", &self.controller)?;
        map.end()
    }
}

impl Serialize for RevealedProgram {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(3))?;
        map.serialize_entry("card", &self.card)?;
        map.serialize_entry("printed", &self.printed)?;
        map.serialize_entry("to", self.to)?;
        map.end()
    }
}

impl Serialize for Powers {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(2))?;
        map.serialize_entry("attacker", &self.attacker)?;
        map.serialize_entry("defender", &self.defender)?;
        map.end()
    }
}

impl Serialize for FightDefeated {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(3))?;
        map.serialize_entry("card", &self.card)?;
        map.serialize_entry("zone", &self.zone)?;
        map.serialize_entry("gears", &self.gears)?;
        map.end()
    }
}

impl Serialize for StolenDie {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(3))?;
        map.serialize_entry("die", &self.die)?;
        map.serialize_entry("owner", &self.owner)?;
        map.serialize_entry("value", &self.value)?;
        map.end()
    }
}

impl Serialize for PreventedDie {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(2))?;
        map.serialize_entry("owner", &self.owner)?;
        map.serialize_entry("shape", &self.shape)?;
        map.end()
    }
}

impl Serialize for InstructionDefeated {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        // Les clefs dans l'ordre du tableau PHP : `card`, `zone`, `gears`, `seat`.
        let mut map = serializer.serialize_map(Some(4))?;
        map.serialize_entry("card", &self.card)?;
        map.serialize_entry("zone", self.zone)?;
        map.serialize_entry("gears", &self.gears)?;
        map.serialize_entry("seat", &self.seat)?;
        map.end()
    }
}

impl Serialize for InstructionMoved {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        // Les clefs dans l'ordre du tableau PHP : `card`, `from`, `to`, `seat`.
        let mut map = serializer.serialize_map(Some(4))?;
        map.serialize_entry("card", &self.card)?;
        map.serialize_entry("from", &self.from)?;
        map.serialize_entry("to", &self.to)?;
        map.serialize_entry("seat", &self.seat)?;
        map.end()
    }
}

/// `revealed.equipped` du verbe `move` : `['card' => string, 'from' => string, 'to' => string]`.
struct EquippedBody<'a> {
    card: &'a str,
    from: &'a str,
    to: &'a str,
}

impl Serialize for EquippedBody<'_> {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(3))?;
        map.serialize_entry("card", self.card)?;
        map.serialize_entry("from", self.from)?;
        map.serialize_entry("to", self.to)?;
        map.end()
    }
}

/// `revealed.shown` des verbes qui ne déplacent rien : `['cards' => […], 'seats' => […]]`.
struct ShownBody<'a> {
    cards: &'a Vec<String>,
    seats: &'a Vec<i64>,
}

impl Serialize for ShownBody<'_> {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(2))?;
        map.serialize_entry("cards", self.cards)?;
        map.serialize_entry("seats", self.seats)?;
        map.end()
    }
}

/// `revealed.given` : `['cards' => […], 'amount' => int, 'duration' => string]`, ou `keyword` à la place
/// d'`amount` pour un mot-clef donné, ou `fewer` pour un « steals N fewer Gig » — chaque clef absente
/// quand elle ne s'écrit pas.
struct GivenBody<'a> {
    cards: &'a Vec<String>,
    amount: &'a Option<i64>,
    keyword: &'a Option<&'static str>,
    fewer: &'a Option<i64>,
    duration: &'a &'static str,
}

impl Serialize for GivenBody<'_> {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(
            2 + usize::from(self.amount.is_some())
                + usize::from(self.keyword.is_some())
                + usize::from(self.fewer.is_some()),
        ))?;
        map.serialize_entry("cards", self.cards)?;
        if let Some(amount) = self.amount {
            map.serialize_entry("amount", amount)?;
        }
        if let Some(keyword) = self.keyword {
            map.serialize_entry("keyword", keyword)?;
        }
        if let Some(fewer) = self.fewer {
            map.serialize_entry("fewer", fewer)?;
        }
        map.serialize_entry("duration", self.duration)?;
        map.end()
    }
}

/// `revealed.played` : `['cards' => […], 'holder' => string|null]`.
struct PlayedBody<'a> {
    cards: &'a Vec<String>,
    holder: &'a Option<String>,
}

impl Serialize for PlayedBody<'_> {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(2))?;
        map.serialize_entry("cards", self.cards)?;
        map.serialize_entry("holder", self.holder)?;
        map.end()
    }
}

/// `revealed.nextProgram` : `['seat' => int, 'change' => int]`.
struct NextProgramBody {
    seat: i64,
    change: i64,
}

impl Serialize for NextProgramBody {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(2))?;
        map.serialize_entry("seat", &self.seat)?;
        map.serialize_entry("change", &self.change)?;
        map.end()
    }
}

/// `revealed.called` : `['card' => string, 'pending' => int]`.
struct CalledBody<'a> {
    card: &'a str,
    pending: i64,
}

impl Serialize for CalledBody<'_> {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(2))?;
        map.serialize_entry("card", self.card)?;
        map.serialize_entry("pending", &self.pending)?;
        map.end()
    }
}

impl Serialize for InstructionGig {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        // Les clefs dans l'ordre du tableau PHP : `die`, `owner`, `from`, `to`, `before`, `after`.
        let mut map = serializer.serialize_map(Some(6))?;
        map.serialize_entry("die", &self.die)?;
        map.serialize_entry("owner", &self.owner)?;
        map.serialize_entry("from", &self.from)?;
        map.serialize_entry("to", &self.to)?;
        map.serialize_entry("before", &self.before)?;
        map.serialize_entry("after", &self.after)?;
        map.end()
    }
}

impl Serialize for InstructionReplaced {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        // Les clefs dans l'ordre du tableau PHP : `verb`, `seat`, `cards`, `dice`.
        let mut map = serializer.serialize_map(Some(4))?;
        map.serialize_entry("verb", self.verb)?;
        map.serialize_entry("seat", &self.seat)?;
        map.serialize_entry("cards", &self.cards)?;
        map.serialize_entry("dice", &self.dice)?;
        map.end()
    }
}

impl Serialize for InstructionReplacedDie {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        // Les clefs dans l'ordre du tableau PHP : `owner`, `shape`.
        let mut map = serializer.serialize_map(Some(2))?;
        map.serialize_entry("owner", &self.owner)?;
        map.serialize_entry("shape", self.shape)?;
        map.end()
    }
}

/// `revealed.used` du verbe `use` : `['cards' => […], 'keyword' => string|null]` — les deux clefs
/// toujours écrites, `keyword` nulle comprise, comme le tableau du PHP.
struct UsedBody<'a> {
    cards: &'a Vec<String>,
    keyword: &'a Option<&'static str>,
}

impl Serialize for UsedBody<'_> {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(2))?;
        map.serialize_entry("cards", self.cards)?;
        map.serialize_entry("keyword", self.keyword)?;
        map.end()
    }
}

/// `revealed.restricted` du gestionnaire `RestrictionHandler` : `['cards' => […], 'verb' => string,
/// 'modality' => string|null, 'duration' => string]` — les quatre clefs toujours écrites, dans l'ordre
/// du tableau du PHP.
struct RestrictedBody<'a> {
    cards: &'a Vec<String>,
    verb: &'a str,
    modality: &'a Option<&'static str>,
    duration: &'a &'static str,
}

impl Serialize for RestrictedBody<'_> {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(4))?;
        map.serialize_entry("cards", self.cards)?;
        map.serialize_entry("verb", self.verb)?;
        map.serialize_entry("modality", self.modality)?;
        map.serialize_entry("duration", self.duration)?;
        map.end()
    }
}

impl Serialize for RestrictedEntry {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(4))?;
        map.serialize_entry("cards", &self.cards)?;
        map.serialize_entry("verb", &self.verb)?;
        map.serialize_entry("modality", &self.modality)?;
        map.serialize_entry("duration", &self.duration)?;
        map.end()
    }
}

impl Serialize for CreatedTrigger {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        // Les clefs dans l'ordre du tableau PHP : `card`, `printed`, `at`, `timing`.
        let mut map = serializer.serialize_map(Some(4))?;
        map.serialize_entry("card", &self.card)?;
        map.serialize_entry("printed", &self.printed)?;
        map.serialize_entry("at", &self.at)?;
        map.serialize_entry("timing", &self.timing)?;
        map.end()
    }
}

#[derive(Debug, Clone, PartialEq)]
pub struct StepTaken {
    pub step: ImposedStep,
    pub seat: Option<i64>,
    pub state: GameState,
    pub revealed: Revealed,
    /// Les rangs des tirages pris au hasard de la partie, dans l'ordre (`$draws`).
    pub draws: Vec<i64>,
    /// `$skipped` : les effets que le pas a rencontrés sans les résoudre (fiche 3.29).
    pub skipped: Vec<SkippedEffect>,
}

/// `StepTaken::toArray()`, ses clefs dans l'ordre PHP.
#[derive(Serialize)]
pub(crate) struct StepPayload<'a> {
    step: &'static str,
    rules: &'static [&'static str],
    seat: Option<i64>,
    revealed: &'a Revealed,
    draws: &'a [i64],
}

/// Un état tel qu'il voyage : sa version à côté de son payload.
#[derive(Serialize)]
pub(crate) struct Versioned<'a> {
    version: &'static str,
    payload: &'a GameState,
}

impl<'a> Versioned<'a> {
    pub(crate) fn of(payload: &'a GameState) -> Versioned<'a> {
        Versioned {
            version: CURRENT,
            payload,
        }
    }
}

/// Le `result` de la route `advance`.
#[derive(Serialize)]
struct AdvancePayload<'a> {
    step: StepPayload<'a>,
    /// `$skipped`, les effets que le pas a rencontrés sans les résoudre (fiche 3.29).
    skipped: &'a [SkippedEffect],
    state: Versioned<'a>,
}

impl StepTaken {
    /// `json_encode()` du `result` d'`advance`, à l'octet.
    pub fn write(&self) -> String {
        to_php_json(&AdvancePayload {
            step: self.payload(),
            skipped: &self.skipped,
            state: Versioned::of(&self.state),
        })
    }

    /// `StepTaken::toArray()` : le pas sans son état ni ses effets sautés.
    pub(crate) fn payload(&self) -> StepPayload<'_> {
        StepPayload {
            step: self.step.as_str(),
            rules: self.step.rules(),
            seat: self.seat,
            revealed: &self.revealed,
            draws: &self.draws,
        }
    }
}

/// Le `result` de la route `advance` sur un état AU REPOS — `Referee::advance()` rend `null` (fiche 4.1) : la forme
/// `{"step":null,"skipped":[],"state":…}` que `http.md` décrit, qu'aucun encodeur PHP n'écrit (`ParityBodies`
/// l'écrit côté harnais à partir de ce `null`). L'état est **l'état reçu, réécrit** : sa version courante à côté de
/// son payload, comme toute réponse (http.md, « une réponse porte toujours la version courante ») — le harnais
/// compare à `json_encode($state->toArray())` sous `GameStateVersion::CURRENT`.
pub fn write_rest(state: &GameState) -> String {
    format!(
        "{{\"step\":null,\"skipped\":[],\"state\":{}}}",
        to_php_json(&Versioned::of(state))
    )
}

/// Le `result` de la route `origin` (fiche E12/2.1) : un état seul, `{"state": …}`.
pub fn write_state(state: &GameState) -> String {
    format!("{{\"state\":{}}}", to_php_json(&Versioned::of(state)))
}
