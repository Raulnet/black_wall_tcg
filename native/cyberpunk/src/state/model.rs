//! L'état d'une partie hors des effets : la racine, un siège et ses neuf zones, une carte, un dé, la demande ouverte,
//! l'attaque, le résultat. Une `struct` par classe PHP de `Game/State/`, ses champs DANS L'ORDRE où le `toArray()` PHP
//! écrit ses clefs : `serde` écrit les champs d'une `struct` dans l'ordre de leur déclaration, et c'est tout ce qui
//! tient l'ordre des clefs à l'écriture.
//!
//! Trois attributs `serde` reviennent partout, et ensemble ils font ce que `StateReader::exactKeys()` fait en PHP :
//!
//! - `deny_unknown_fields` : une clef en trop fait échouer la lecture ;
//! - un champ sans `default` est obligatoire : une clef manquante fait échouer la lecture ;
//! - `deserialize_with = "Option::deserialize"` sur un `Option<…>` : sans lui, `serde` lirait une clef ABSENTE comme
//!   `null` ; avec lui, la clef doit être là, `null` compris (« toutes les clefs sont toujours écrites »).
//!
//! Les entiers sont des `i64`, l'`int` du PHP. `serde` refuse un nombre à virgule (`1.0`) là où il attend un entier,
//! comme `is_int()`. Ce que les constructeurs PHP vérifient (un siège vaut 0 ou 1, un dé ne dépasse pas ses faces…)
//! est dans [`check`](super::check), appelé après la lecture.

use serde::{Deserialize, Serialize};

use super::effects::Effects;
use super::vocabulary::{AttackStep, DieShape, GameEnd, Phase, PhaseStep, Readiness, RequestKind};
use crate::cards::CardName;
use crate::chance::{Draw, Source};

/// `GameState` — la racine. Ses quatorze clefs, dans l'ordre de `GameState::toArray()`.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct GameState {
    #[serde(deserialize_with = "Option::deserialize")]
    pub seed: Option<i64>,
    pub random_draws: RandomDraws,
    pub turn: i64,
    #[serde(deserialize_with = "Option::deserialize")]
    pub first_player: Option<i64>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub active_seat: Option<i64>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub phase: Option<Phase>,
    /// Exactement deux sièges, `0` puis `1` : la longueur et l'ordre sont vérifiés par `check`.
    pub seats: Vec<SeatState>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub request: Option<PendingRequest>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub attack: Option<Attack>,
    pub empty_fixer_turns: i64,
    pub overtime: bool,
    #[serde(deserialize_with = "Option::deserialize")]
    pub result: Option<GameResult>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub phase_step: Option<PhaseStep>,
    pub effects: Effects,
}

/// Combien de tirages chaque [source](crate::chance#les-sources) a déjà donnés, donc le rang de son prochain (1.16,
/// cyberpunk E14/0.1, ADR 0900).
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct RandomDraws {
    /// Les d20 qui désignent le joueur qui choisit (7.5.1).
    pub chooser: i64,
    /// Par siège, les mélanges de ses cartes.
    pub decks: [i64; 2],
    /// Les dés de Gig, des deux sièges ensemble.
    pub dice: i64,
}

impl RandomDraws {
    fn of(&mut self, source: Source) -> &mut i64 {
        match source {
            Source::Chooser => &mut self.chooser,
            Source::Deck(seat) => &mut self.decks[seat],
            Source::Dice => &mut self.dice,
        }
    }
}

impl GameState {
    /// Le prochain tirage de `source` : ce que [`Chance`](crate::chance::Chance) lit.
    pub fn next_draw(&self, source: Source) -> Draw {
        let mut draws = self.random_draws;

        Draw {
            seed: self.seed,
            source,
            // Un compteur négatif ne se relit pas (`check`) : la conversion ne peut pas échouer ici.
            rank: u64::try_from(*draws.of(source)).unwrap_or_default(),
        }
    }

    /// Ce tirage est fait : `source` en compte un de plus. Son rang est rendu.
    pub fn drawn(&mut self, source: Source) -> i64 {
        let count = self.random_draws.of(source);
        *count += 1;

        *count - 1
    }
}

/// `SeatState` — un siège : son index, ses neuf zones, ses deux actions d'une fois par tour.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct SeatState {
    pub seat: i64,
    pub zones: Zones,
    #[serde(deserialize_with = "Option::deserialize")]
    pub sold_this_turn: Option<String>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub called_this_turn: Option<String>,
}

/// Les neuf zones d'un siège. En PHP, `SeatState::toArray()` les écrit par une boucle sur `ZoneKind::cases()` : leur
/// ordre est donc celui des `case` de l'enum PHP (`hand`, `deck`, `field`, `legends`, `eddies`, `trash`, `fixer`,
/// `gig`, `removed`). C'est la seule clef de l'état dont l'ordre vient d'une boucle et non d'un tableau écrit à la
/// main ; ici il vient de l'ordre de ces champs, et un test le tient.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Zones {
    pub hand: Vec<CardInstance>,
    pub deck: Vec<CardInstance>,
    pub field: Vec<CardInstance>,
    pub legends: Vec<CardInstance>,
    pub eddies: Vec<CardInstance>,
    pub trash: Vec<CardInstance>,
    pub fixer: Vec<GigDie>,
    pub gig: Vec<GigDie>,
    pub removed: Vec<CardInstance>,
}

/// `CardInstance` — une carte dans la partie.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct CardInstance {
    pub id: String,
    /// Le slug de la carte, seul écrit et comparé, avec son numéro dans le livre ([`CardName`]).
    pub card: CardName,
    pub owner: i64,
    pub face_up: bool,
    /// La clef `state` : `ready`, `spent` ou `null` (`CardInstance::$readiness` en PHP).
    #[serde(deserialize_with = "Option::deserialize")]
    pub state: Option<Readiness>,
    pub lag: bool,
    #[serde(deserialize_with = "Option::deserialize")]
    pub equipped_to: Option<String>,
}

/// `GigDie` — un dé de Gig : son propriétaire, sa forme, sa face du dessus.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct GigDie {
    pub owner: i64,
    pub shape: DieShape,
    pub value: i64,
}

/// `DieIdentity` — un dé désigné sans sa valeur : `{owner, shape}`.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct DieIdentity {
    pub owner: i64,
    pub shape: DieShape,
}

/// `Request\PendingRequest` — la demande ouverte : `{seat, kind}`.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct PendingRequest {
    pub seat: i64,
    pub kind: RequestKind,
}

/// `Attack` — l'attaque en cours.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Attack {
    pub attacker: String,
    /// `null` quand le Gig area défend.
    #[serde(deserialize_with = "Option::deserialize")]
    pub target: Option<String>,
    pub step: AttackStep,
    pub chosen: Vec<DieIdentity>,
}

impl Attack {
    /// L'attaque que cette Unit déclarerait maintenant, sans dire contre quoi : ce que lit [`crate::turn::power::attacking`]
    /// de qui n'attaque pas. Jamais écrite dans un état.
    pub(crate) fn supposed(attacker: &str) -> Attack {
        Attack {
            attacker: attacker.to_owned(),
            target: None,
            step: AttackStep::Declare,
            chosen: Vec::new(),
        }
    }

    /// `Attack::fought()` (1.15, ADR 0880) — l'attaque qu'une lecture de power de `card` voit : l'attaque en
    /// cours, ou, une fois elle finie (9.13) pendant que `card` a perdu son combat et que sa défaite attend un
    /// remplacement, **le combat que ce perdant a perdu**, lu sur la marque de sa défaite, au pas `fight` : ses
    /// bonus « while fighting » et « while attacking » restent jusqu'à sa défaite (11.4.2.3.1, 11.23.3).
    /// `None` sinon. Seules les lectures de ce perdant le voient.
    pub fn fought(state: &GameState, card: &str) -> Option<Attack> {
        if let Some(attack) = &state.attack {
            return Some(attack.clone());
        }
        state.effects.replaced.iter().find_map(|mark| {
            (mark.fight.is_some() && mark.cards.iter().any(|one| one == card)).then(|| {
                let fight = mark.fight.clone().expect("la marque porte son combat, lu plus haut");
                Attack {
                    attacker: fight.attacker,
                    target: Some(fight.target),
                    step: AttackStep::Fight,
                    chosen: Vec::new(),
                }
            })
        })
    }
}

/// `GameResult` — la fin de la partie ; `winner` à `null` pour une égalité.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct GameResult {
    #[serde(deserialize_with = "Option::deserialize")]
    pub winner: Option<i64>,
    pub cause: GameEnd,
}
