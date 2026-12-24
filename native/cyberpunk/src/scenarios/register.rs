//! Le registre suivi `tests/scenarios-replay.json` : une ligne par cas, ce que son rejeu a donné. Le test le compare
//! entier à ce qu'il vient de jouer ; un cas qui cesse d'être rejoué, un cas de plus, une cause qui change le font
//! rougir.

use std::collections::BTreeMap;

use serde::Serialize;

use crate::ordered::Ordered;

/// Pourquoi un cas ne se rejoue pas aujourd'hui : une liste fermée. Une garde que rien ici ne nomme arrête le test.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Serialize)]
#[serde(rename_all = "snake_case")]
pub enum Cause {
    /// La route entière répond `501` : `concede`, jusqu'à la fiche E12/3.4.
    RouteNotServed,
    /// `PlayACard::enter()` envoie au trash un Program dont aucune ligne ne s'exécute ; aucun Program du corpus.
    ProgramWithoutExecutedLine,
    /// `StealHandler::actor()` prend la Unit ou la Legend source quand le nœud n'a pas de rôle `actor` ; aucune carte
    /// du corpus.
    StealWithoutActor,
    /// Une ligne persistante d'une forme qu'aucune carte du corpus n'imprime.
    PersistentFormOutsideTheCorpus,
}

impl Cause {
    /// Chaque garde, par un fragment de ce qu'elle dit.
    const GUARDS: &'static [(&'static str, Cause)] = &[
        ("dont aucune ligne ne pend", Cause::ProgramWithoutExecutedLine),
        ("est une Unit ou une Legend sans rôle `actor`", Cause::StealWithoutActor),
        ("hors du recensement suivi", Cause::PersistentFormOutsideTheCorpus),
    ];

    pub fn of(guard: &str) -> Result<Cause, String> {
        let named = Cause::GUARDS.iter().find(|(says, _)| guard.contains(says));

        named
            .map(|(_, cause)| *cause)
            .ok_or_else(|| format!("une garde sans cause déclarée : {guard}"))
    }
}

/// Ce que le rejeu d'un cas a donné ; `gesture` est le rang du geste qui l'a arrêté, à partir de 0, sur `of`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum Found {
    Replayed {
        gestures: usize,
    },
    Unplayable {
        gesture: usize,
        of: usize,
        route: String,
        cause: Cause,
        says: String,
    },
    Differs {
        gesture: usize,
        of: usize,
        route: String,
        difference: Difference,
    },
}

impl Found {
    /// La ligne du cas.
    fn line(&self, case: &str) -> String {
        let text = |text: &str| Ordered::Text(text.to_owned());
        let rank = |rank: &usize| Ordered::Integer(*rank as i64);
        let mut line = vec![("case", text(case))];
        match self {
            Found::Replayed { gestures } => line.push(("replayed", rank(gestures))),
            Found::Unplayable {
                gesture,
                of,
                route,
                cause,
                says,
            } => line.extend([
                ("unplayable", text(&cause.name())),
                ("gesture", rank(gesture)),
                ("of", rank(of)),
                ("route", text(route)),
                ("says", text(says)),
            ]),
            Found::Differs {
                gesture,
                of,
                route,
                difference,
            } => line.extend([
                ("differs", text(&difference.at)),
                ("gesture", rank(gesture)),
                ("of", rank(of)),
                ("route", text(route)),
                ("php", text(&difference.php)),
                ("rust", text(&difference.rust)),
            ]),
        }
        let line = line.into_iter().map(|(key, value)| (key.to_owned(), value));

        json(&Ordered::Object(line.collect()))
    }
}

impl Cause {
    fn name(self) -> String {
        json(&self).trim_matches('"').to_owned()
    }
}

/// Le premier endroit où deux réponses diffèrent, et ce que chacune y porte.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Difference {
    pub at: String,
    pub php: String,
    pub rust: String,
}

impl Difference {
    pub fn between(php: &str, rust: &str) -> Difference {
        let read =
            |text: &str| serde_json::from_str::<Ordered>(text).unwrap_or_else(|_| Ordered::Text(text.to_owned()));
        let mut at = String::new();
        let (php, rust) = first(&read(php), &read(rust), &mut at);

        Difference { at, php, rust }
    }
}

/// Descend tant que les deux côtés ont la même forme.
fn first(php: &Ordered, rust: &Ordered, at: &mut String) -> (String, String) {
    match (php, rust) {
        (Ordered::Object(left), Ordered::Object(right)) if keys(left).eq(keys(right)) => {
            for ((key, left), (_, right)) in left.iter().zip(right) {
                if left != right {
                    *at = format!("{at}/{key}");
                    return first(left, right, at);
                }
            }
        }
        (Ordered::List(left), Ordered::List(right)) if left.len() == right.len() => {
            for (rank, (left, right)) in left.iter().zip(right).enumerate() {
                if left != right {
                    *at = format!("{at}/{rank}");
                    return first(left, right, at);
                }
            }
        }
        _ => {}
    }

    (json(php), json(rust))
}

fn keys(entries: &[(String, Ordered)]) -> impl Iterator<Item = &String> {
    entries.iter().map(|(key, _)| key)
}

fn json<T: Serialize>(value: &T) -> String {
    serde_json::to_string(value).expect("une ligne du registre s'écrit")
}

/// Les comptes d'un rejeu : la tête du registre, et le résumé que la cible affiche.
#[derive(Debug, Serialize)]
pub struct Totals {
    cases: usize,
    gestures: usize,
    replayed: usize,
    #[serde(rename = "gesturesReplayed")]
    gestures_replayed: usize,
    unplayable: BTreeMap<Cause, usize>,
    differs: usize,
}

impl Totals {
    pub fn of(found: &[(String, Found)]) -> Totals {
        let mut totals = Totals {
            cases: found.len(),
            gestures: 0,
            replayed: 0,
            gestures_replayed: 0,
            unplayable: BTreeMap::new(),
            differs: 0,
        };
        for (_, one) in found {
            let (gestures, played) = match one {
                Found::Replayed { gestures } => {
                    totals.replayed += 1;
                    (gestures, gestures)
                }
                Found::Unplayable { gesture, of, cause, .. } => {
                    *totals.unplayable.entry(*cause).or_default() += 1;
                    (of, gesture)
                }
                Found::Differs { gesture, of, .. } => {
                    totals.differs += 1;
                    (of, gesture)
                }
            };
            totals.gestures += gestures;
            totals.gestures_replayed += played;
        }

        totals
    }

    pub fn summary(&self) -> String {
        let unplayable = self
            .unplayable
            .iter()
            .map(|(cause, cases)| format!("{} {cases}", cause.name()));

        format!(
            "{} cas, {} gestes dont {} comparés à l'octet : {} cas rejoués, {} non rejouables ({}), {} en écart",
            self.cases,
            self.gestures,
            self.gestures_replayed,
            self.replayed,
            self.unplayable.values().sum::<usize>(),
            unplayable.collect::<Vec<_>>().join(", "),
            self.differs,
        )
    }
}

/// Le registre entier, une ligne par cas, dans l'ordre de leurs chemins.
pub fn written(found: &[(String, Found)]) -> String {
    let lines: Vec<String> = found
        .iter()
        .map(|(case, one)| format!("    {}", one.line(case)))
        .collect();

    format!(
        "{{\n  \"writtenBy\": \"make cyberpunk-rust-scenarios\",\n  \"total\": {},\n  \"cases\": [\n{}\n  ]\n}}\n",
        json(&Totals::of(found)),
        lines.join(",\n")
    )
}
