//! Le verdict de chaque ligne imprimée — `Game\Coverage\EngineCoverage::verdict()` du PHP, lu par
//! `Effect\Triggered` pour décider une ligne exécutée ou sautée (cyberpunk E11/3.29).
//!
//! **D'où vient le verdict.** De `native/cyberpunk/data/coverage.json`, suivi dans git et écrit par
//! `php bin/console cyberpunk:cards:native` (`make cyberpunk-cards-native`, garde `--check`) depuis E11/3.29 : le
//! moteur Rust ne peut pas lire `resources/engine-coverage/cyberpunk_tcg.json` (hors du contexte de construction de
//! l'image `engine`, qui ne voit que `native/`), et reportere le calcul du verdict — les capacités que les handlers
//! déclarent exécuter et les formes qu'ils lisent — serait porter la mécanique de couverture entière. Le fichier
//! porte donc le verdict BRUT que `Triggered::executes()` lit, ligne par ligne, avant l'ajustement `choice_options`
//! que le registre suivi applique : une entrée par carte, une par ligne, `{index, genre, state, cause?, missing?}`.
//!
//! Le fichier est compilé dans l'exécutable (`include_str!`), comme [`TRACKED`](super::TRACKED).

use std::collections::BTreeMap;
use std::sync::LazyLock;

use serde::Deserialize;

use crate::referee::NotPorted;

/// L'export suivi des verdicts, lu à la compilation.
const TRACKED: &str = include_str!("../../data/coverage.json");

/// Le document suivi : un en-tête, puis une entrée par carte.
#[derive(Debug, Deserialize)]
#[serde(deny_unknown_fields)]
struct Document {
    /// L'en-tête de l'export (`writtenBy`, `export`, `count`, `read`) — lu tel quel, sans le contraindre.
    #[allow(dead_code)]
    header: serde_json::Value,
    cards: Vec<Entry>,
}

/// L'entrée d'une carte : son slug et le verdict de chacune de ses lignes imprimées.
#[derive(Debug, Deserialize)]
#[serde(deny_unknown_fields)]
struct Entry {
    card: String,
    lines: Vec<Verdict>,
}

/// `Game\Coverage\LineVerdict` — l'état d'une ligne, son genre et sa cause quand elle est sautée.
#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
struct Verdict {
    index: i64,
    #[allow(dead_code)]
    genre: String,
    #[serde(rename = "state")]
    state: State,
    /// La cause d'une ligne sautée (`unparsed` aujourd'hui), absente des lignes exécutées.
    cause: Option<String>,
    /// Ce que la ligne sautée ne lit pas (`dimension:value`), émis par `LineVerdict::toArray()` dès que la
    /// liste n'est pas vide — absente des lignes exécutées et, aujourd'hui, de tout le corpus suivi.
    #[allow(dead_code)]
    missing: Option<Vec<String>>,
}

/// Les états du vocabulaire fermé de `LineVerdict::STATES`.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Deserialize)]
#[serde(rename_all = "snake_case")]
enum State {
    Executed,
    Skipped,
    NotAbility,
}

/// Les verdicts lus, indexés par carte puis par ligne.
pub(crate) struct Read {
    by_card: BTreeMap<String, BTreeMap<i64, Verdict>>,
}

static READ: LazyLock<Result<Read, String>> = LazyLock::new(|| {
    let document: Document =
        serde_json::from_str(TRACKED).map_err(|error| format!("le verdict suivi ne se lit pas: {error}"))?;
    Read::of(document.cards)
});

impl Read {
    fn of(cards: Vec<Entry>) -> Result<Read, String> {
        let mut by_card = BTreeMap::new();
        for entry in cards {
            let mut lines = BTreeMap::new();
            for verdict in entry.lines {
                let index = verdict.index;
                if lines.insert(index, verdict).is_some() {
                    return Err(format!("la ligne {index} de {} est en double", entry.card));
                }
            }
            if by_card.insert(entry.card.clone(), lines).is_some() {
                return Err(format!("la carte {} est en double", entry.card));
            }
        }
        Ok(Read { by_card })
    }

    /// Les verdicts du livre d'un cas de scénario (cyberpunk E12/3.2), dans les tests seulement : la forme de l'export.
    #[cfg(test)]
    pub(crate) fn of_scenario(cards: serde_json::Value) -> Result<Read, String> {
        Read::of(serde_json::from_value(cards).map_err(|error| error.to_string())?)
    }
}

/// Les verdicts lus : ceux de l'export suivi ; dans les tests, ceux du cas de scénario que ce fil joue.
fn current() -> Result<&'static Read, NotPorted> {
    #[cfg(test)]
    if let Some(verdicts) = crate::scenarios::book::verdicts() {
        return Ok(verdicts);
    }

    READ.as_ref().map_err(|error| NotPorted::new(error.clone()))
}

/// `Triggered::executes()` : la ligne `$line` de la carte `$card` est-elle exécutée par le moteur — le verdict brut
/// que le PHP lit, `state === 'executed'`. Une carte absente de l'export, ou une ligne absente de la sienne, est un
/// défaut de l'export : « non porté » en le nommant, comme le `LogicException` du PHP sur une carte illisible.
pub fn executed(card: &str, line: i64) -> Result<bool, NotPorted> {
    Ok(verdict(card, line)?.executed)
}

/// Le verdict brut d'une ligne — `EngineCoverage::verdict()` tel que l'export suivi l'écrit : son état
/// (`executed`, `skipped`, `not_ability`) et sa cause quand elle est sautée, celle que le message de refus
/// d'`ActivateRules` écrit (`$verdict->cause->value ?? $verdict->state`, fiche 3.28).
pub struct LineVerdict {
    /// `state === 'executed'`.
    pub executed: bool,
    /// Le `state` du verdict, tel que le PHP l'écrit.
    pub state: &'static str,
    /// La cause d'une ligne sautée, `None` pour une ligne exécutée ou qui n'est pas une capacité.
    pub cause: Option<String>,
}

/// `EngineCoverage::verdict()` sur la ligne `$line` de la carte `$card`, lu dans l'export suivi.
pub fn verdict(card: &str, line: i64) -> Result<LineVerdict, NotPorted> {
    let lines = current()?
        .by_card
        .get(card)
        .ok_or_else(|| NotPorted::new(format!("la carte `{card}` est absente de l'export des verdicts suivi")))?;
    let verdict = lines.get(&line).ok_or_else(|| {
        NotPorted::new(format!(
            "la ligne {line} de `{card}` est absente de l'export des verdicts suivi"
        ))
    })?;

    Ok(LineVerdict {
        executed: verdict.state == State::Executed,
        state: match verdict.state {
            State::Executed => "executed",
            State::Skipped => "skipped",
            State::NotAbility => "not_ability",
        },
        cause: verdict.cause.clone(),
    })
}

#[cfg(test)]
mod tests {
    use super::executed;

    #[test]
    fn le_verdict_suivi_est_celui_du_registre() {
        // Les totaux du registre suivi (resources/engine-coverage/cyberpunk_tcg.json) : 201 lignes exécutées,
        // 2 sautées, 30 qui ne sont pas des capacités — le verdict brut les compte pareil, l'ajustement
        // `choice_options` du registre ne déplaçant aucun compte aujourd'hui.
        let document: serde_json::Value = serde_json::from_str(super::TRACKED).expect("le verdict suivi se lit");
        let mut executed = 0;
        let mut skipped = 0;
        let mut not_ability = 0;
        for card in document["cards"].as_array().into_iter().flatten() {
            for line in card["lines"].as_array().into_iter().flatten() {
                match line["state"].as_str() {
                    Some("executed") => executed += 1,
                    Some("skipped") => skipped += 1,
                    Some("not_ability") => not_ability += 1,
                    other => panic!("état inconnu {other:?}"),
                }
            }
        }
        assert_eq!((executed, skipped, not_ability), (201, 2, 30));
    }

    #[test]
    fn une_ligne_executee_et_une_sautee() {
        // 6th-street-recruits L0 est exécutée ; les deux lignes sautées du corpus (cause `unparsed`) ne le sont pas.
        assert!(executed("6th-street-recruits", 0).expect("verdict lu"));
        assert!(!executed("wired-reaver", 0).expect("verdict lu"));
        assert!(!executed("zhuo-maine-s-answer", 1).expect("verdict lu"));
        // Une ligne absente de l'export est un défaut nommé, pas un faux silencieux.
        assert!(executed("6th-street-recruits", 99).is_err());
        assert!(executed("carte-absente", 0).is_err());
    }
}
