//! `Turn\SkippedEffect` et `Turn\SkippedGenre` — un effet qu'un pas n'a pas résolu, et sa cause (cyberpunk E8/2.7,
//! ADR 0692) : QUELLE carte (`card`, son identité dans la partie, et `printed`, la carte du corpus) et QUEL genre
//! d'effet (`genre`, avec sa règle). C'est la seule forme par laquelle un pas dit « effet sauté » : une réponse porte
//! la liste, la vue du pas la sert, la mesure d'une partie la compte par genre et par carte.
//!
//! Rien de tout cela n'est stocké dans l'état : l'effet sauté est redérivé en rejouant le fait depuis l'état
//! d'avant. Aucun pas servi par l'arbitre n'en émet encore (les déclencheurs entendus sont la fiche 3.29) : le type
//! est porté ici, sa forme à l'octet prouvée par le vecteur déclaré `tests/effects-vector.json` et ses tests.

use serde::Serialize;

use crate::state::GameState;

/// `Turn\SkippedGenre` — ce que le geste lui-même aurait RÉSOLU, nommé par le pas qui l'a sauté. La valeur est celle
/// du `case` PHP ; `rule()` est la règle que le genre cite.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum SkippedGenre {
    Call,
    Play,
    Program,
    Equip,
    Attack,
    Fight,
    Defeated,
    Steal,
    Spend,
    Adjust,
    Use,
    StartOfTurn,
    EndOfTurn,
}

impl SkippedGenre {
    /// La `value` du `case` PHP.
    pub fn as_str(self) -> &'static str {
        match self {
            SkippedGenre::Call => "call",
            SkippedGenre::Play => "play",
            SkippedGenre::Program => "program",
            SkippedGenre::Equip => "equip",
            SkippedGenre::Attack => "attack",
            SkippedGenre::Fight => "fight",
            SkippedGenre::Defeated => "defeated",
            SkippedGenre::Steal => "steal",
            SkippedGenre::Spend => "spend",
            SkippedGenre::Adjust => "adjust",
            SkippedGenre::Use => "use",
            SkippedGenre::StartOfTurn => "start_of_turn",
            SkippedGenre::EndOfTurn => "end_of_turn",
        }
    }

    /// `SkippedGenre::rule()` : la règle qui définit le genre.
    pub fn rule(self) -> &'static str {
        match self {
            SkippedGenre::Call => "11.14.1.4",
            SkippedGenre::Play => "11.24.1",
            SkippedGenre::Program => "4.14",
            SkippedGenre::Equip => "11.9.4",
            SkippedGenre::Attack => "11.25.2",
            SkippedGenre::Fight => "11.4.2.2.1",
            SkippedGenre::Defeated => "11.23.2",
            SkippedGenre::Steal => "11.5.1.7",
            SkippedGenre::Spend => "3.6",
            SkippedGenre::Adjust => "6.4",
            SkippedGenre::Use => "11.28.3",
            SkippedGenre::StartOfTurn => "8.6.2.2",
            SkippedGenre::EndOfTurn => "8.16.1",
        }
    }

    /// Tous les genres, dans l'ordre des `case` de l'enum PHP.
    pub const ALL: [SkippedGenre; 13] = [
        SkippedGenre::Call,
        SkippedGenre::Play,
        SkippedGenre::Program,
        SkippedGenre::Equip,
        SkippedGenre::Attack,
        SkippedGenre::Fight,
        SkippedGenre::Defeated,
        SkippedGenre::Steal,
        SkippedGenre::Spend,
        SkippedGenre::Adjust,
        SkippedGenre::Use,
        SkippedGenre::StartOfTurn,
        SkippedGenre::EndOfTurn,
    ];
}

/// `Turn\SkippedEffect` — un effet sauté : la carte qui l'imprime et son genre.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct SkippedEffect {
    pub card: String,
    pub printed: String,
    pub genre: SkippedGenre,
}

/// `SkippedEffect::toArray()`, ses clefs dans l'ordre PHP : `card`, `printed`, `genre`, `rule`.
#[derive(Serialize)]
struct SkippedPayload<'a> {
    card: &'a str,
    printed: &'a str,
    genre: &'static str,
    rule: &'static str,
}

impl SkippedEffect {
    pub fn new(card: String, printed: String, genre: SkippedGenre) -> SkippedEffect {
        SkippedEffect { card, printed, genre }
    }

    /// `json_encode($effect->toArray())`, à l'octet.
    pub fn write(&self) -> String {
        crate::state::to_php_json(&SkippedPayload {
            card: &self.card,
            printed: &self.printed,
            genre: self.genre.as_str(),
            rule: self.genre.rule(),
        })
    }
}

impl Serialize for SkippedEffect {
    /// `SkippedEffect::toArray()` dans une liste — les clefs dans l'ordre PHP : `card`, `printed`, `genre`, `rule`.
    fn serialize<S: serde::Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        SkippedPayload {
            card: &self.card,
            printed: &self.printed,
            genre: self.genre.as_str(),
            rule: self.genre.rule(),
        }
        .serialize(serializer)
    }
}

/// `Turn\Reached` — ce qu'un mot-clef de déclencheur rencontré a laissé : l'état avec les effets rendus en attente,
/// combien, et les effets laissés sautés. Un geste qui en a rendu un en attente ou plus ferme sa demande (10.11.1).
///
/// Le chemin qui remplit la file (`Triggering::reach()` avec le moteur des effets, `Triggered::pend()`) est la fiche
/// 3.29 : ici sont portés la forme et ce qui ne lit pas le moteur — `then()` et `closed()`.
#[derive(Debug, Clone, PartialEq)]
pub struct Reached {
    pub state: GameState,
    pub count: i64,
    pub skipped: Vec<SkippedEffect>,
}

impl Reached {
    /// L'état que rien n'a encore entendu : aucun effet en attente de plus, aucun sauté.
    pub fn quiet(state: GameState) -> Reached {
        Reached {
            state,
            count: 0,
            skipped: Vec::new(),
        }
    }

    /// `Reached::then()` : celui-ci, puis `$next` rencontré sur son état (E8/2.18 : un geste, plusieurs déclencheurs
    /// l'un après l'autre).
    pub fn then<E>(self, next: impl FnOnce(GameState) -> Result<Reached, E>) -> Result<Reached, E> {
        let Reached {
            state,
            count,
            mut skipped,
        } = self;
        let next = next(state)?;
        skipped.extend(next.skipped);

        Ok(Reached {
            state: next.state,
            count: count + next.count,
            skipped,
        })
    }

    /// `Reached::closed()` : l'état, sa demande fermée quand un effet est en attente (10.11.1) — tel quel sinon.
    pub fn closed(self) -> GameState {
        let mut state = self.state;
        if self.count > 0 {
            state.request = None;
        }

        state
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn les_treize_genres_et_leurs_regles_sont_ceux_du_php() {
        let attendus = [
            ("call", "11.14.1.4"),
            ("play", "11.24.1"),
            ("program", "4.14"),
            ("equip", "11.9.4"),
            ("attack", "11.25.2"),
            ("fight", "11.4.2.2.1"),
            ("defeated", "11.23.2"),
            ("steal", "11.5.1.7"),
            ("spend", "3.6"),
            ("adjust", "6.4"),
            ("use", "11.28.3"),
            ("start_of_turn", "8.6.2.2"),
            ("end_of_turn", "8.16.1"),
        ];
        let genres: Vec<(&str, &str)> = SkippedGenre::ALL
            .iter()
            .map(|genre| (genre.as_str(), genre.rule()))
            .collect();
        assert_eq!(genres, attendus);
    }

    #[test]
    fn un_effet_saute_s_ecrit_a_l_octet_comme_le_php() {
        let skipped = SkippedEffect::new("s0-m05".to_owned(), "gorilla-arms".to_owned(), SkippedGenre::Play);
        assert_eq!(
            skipped.write(),
            "{\"card\":\"s0-m05\",\"printed\":\"gorilla-arms\",\"genre\":\"play\",\"rule\":\"11.24.1\"}"
        );
    }
}
