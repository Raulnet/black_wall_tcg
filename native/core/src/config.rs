//! `native_config.json`, les réglages du service sur une machine : une section par jeu, sous son slug (cyberpunk E14/1.3,
//! ADR 0900).
//!
//! Le core lit le fichier et une seule clef, [`CEILING`], le plafond de fils ; le reste d'une section appartient au
//! moteur du jeu ([`crate::GameEngine::settings`]).
//!
//! **Ce qui manque prend son défaut, ce qui est écrit et faux est refusé.** Le fichier n'est jamais écrasé : celui d'hier
//! ne porte ni le jeu ni la clef ajoutés aujourd'hui, et doit rester lisible. Une clef mal écrite, elle, serait un réglage
//! que personne n'applique : elle arrête le service.

use std::collections::BTreeMap;
use std::io::ErrorKind;
use std::num::NonZeroUsize;
use std::path::Path;

use serde_json::{Map, Value};

use crate::{GameEngine, Registry};

/// La variable d'environnement qui dit où est le fichier.
pub const VARIABLE: &str = "ENGINE_CONFIG";

/// La clef du plafond de fils, dans la section d'un jeu.
pub const CEILING: &str = "maxThreads";

/// Le plafond d'une section qui n'en dit rien : douze fils (ADR 0904).
const DEFAULT_CEILING: NonZeroUsize = NonZeroUsize::new(12).unwrap();

/// Les réglages de chaque jeu enregistré, complets : une valeur absente du fichier y est déjà remplacée par son défaut.
#[derive(Debug, Clone, PartialEq)]
pub struct Config {
    games: BTreeMap<String, Settings>,
}

#[derive(Debug, Clone, PartialEq)]
struct Settings {
    ceiling: NonZeroUsize,
    /// Les clefs du moteur, telles qu'il les a rendues ; opaques ici.
    game: Map<String, Value>,
}

impl Config {
    /// Lit le fichier. `Ok(None)` dit qu'il n'existe pas, une réponse et non une erreur ; un fichier illisible, malformé
    /// ou portant une clef inconnue est un `Err`, dont le message nomme le fichier.
    pub fn load(path: &Path, registry: &Registry) -> Result<Option<Self>, String> {
        let text = match std::fs::read_to_string(path) {
            Ok(text) => text,
            Err(error) if error.kind() == ErrorKind::NotFound => return Ok(None),
            Err(error) => return Err(format!("{} ne se lit pas : {error}", path.display())),
        };

        Self::parse(&text, registry)
            .map(Some)
            .map_err(|error| format!("{} est refusé : {error}", path.display()))
    }

    /// Les réglages d'un fichier qui ne dirait rien : ceux que `engine --default-config` écrit.
    pub fn defaults(registry: &Registry) -> Result<Self, String> {
        Self::parse("{}", registry)
    }

    /// Le texte d'un fichier, lu : ce qui y manque prend son défaut.
    pub fn parse(text: &str, registry: &Registry) -> Result<Self, String> {
        let mut sections: Map<String, Value> =
            serde_json::from_str(text).map_err(|error| format!("JSON attendu, un objet par jeu ({error})"))?;
        let mut games = BTreeMap::new();
        for engine in registry.engines() {
            let slug = engine.slug();
            let settings = match sections.remove(slug) {
                None => Settings::read(Map::new(), engine),
                Some(Value::Object(section)) => Settings::read(section, engine),
                Some(_) => Err("un objet est attendu".to_owned()),
            };
            games.insert(
                slug.to_owned(),
                settings.map_err(|error| format!("section « {slug} » : {error}"))?,
            );
        }
        if let Some(unknown) = sections.keys().next() {
            return Err(format!(
                "section « {unknown} » : aucun moteur pour ce jeu (enregistrés : {})",
                registry.slugs().join(", ")
            ));
        }

        Ok(Self { games })
    }

    /// Le plafond de fils du service : le plus petit de ceux des jeux. Ses fils servent tous les jeux, donc aucun ne
    /// tourne au-delà de ce que sa section permet. Sans moteur enregistré, le défaut.
    pub fn ceiling(&self) -> NonZeroUsize {
        self.games
            .values()
            .map(|settings| settings.ceiling)
            .min()
            .unwrap_or(DEFAULT_CEILING)
    }

    /// Les réglages de chaque jeu sous son slug, chaque clef écrite : le contenu du fichier, et ce que rend `GET /health`.
    pub fn sections(&self) -> Value {
        let sections = self
            .games
            .iter()
            .map(|(slug, settings)| {
                let mut section = settings.game.clone();
                section.insert(CEILING.to_owned(), settings.ceiling.get().into());
                (slug.clone(), Value::Object(section))
            })
            .collect();

        Value::Object(sections)
    }

    /// Le texte du fichier.
    pub fn to_json(&self) -> String {
        format!("{:#}\n", self.sections())
    }
}

impl Settings {
    fn read(mut section: Map<String, Value>, engine: &dyn GameEngine) -> Result<Self, String> {
        let ceiling = match section.remove(CEILING) {
            None => DEFAULT_CEILING,
            Some(value) => serde_json::from_value(value.clone())
                .map_err(|_| format!("{CEILING} vaut {value}, il faut un nombre de fils d'au moins 1"))?,
        };

        Ok(Self {
            ceiling,
            // Le moteur n'énumère que ses clefs : sans ce rappel, « maxThread » serait refusé sans dire la bonne.
            game: engine
                .settings(section)
                .map_err(|error| format!("{error} (le plafond de fils s'écrit {CEILING})"))?,
        })
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::{EngineRequest, Outcome};

    /// Un moteur sans réglage à lui.
    struct Plain(&'static str);

    impl GameEngine for Plain {
        fn slug(&self) -> &str {
            self.0
        }

        fn content(&self) -> &str {
            "1.0"
        }

        fn handle(&self, _request: &EngineRequest) -> Outcome {
            Outcome::NotMigrated { message: String::new() }
        }
    }

    fn read(text: &str) -> Result<Config, String> {
        let mut registry = Registry::new();
        registry.register(Box::new(Plain("a_game"))).unwrap();
        registry.register(Box::new(Plain("b_game"))).unwrap();

        Config::parse(text, &registry)
    }

    #[test]
    fn ce_qui_manque_prend_son_defaut() {
        let defaults = read("{}").unwrap();

        assert_eq!(defaults.ceiling().get(), 12);
        assert_eq!(read(r#"{"a_game":{}}"#).unwrap(), defaults);
        assert_eq!(read(&defaults.to_json()).unwrap(), defaults);
        assert_eq!(
            defaults.to_json(),
            "{\n  \"a_game\": {\n    \"maxThreads\": 12\n  },\n  \"b_game\": {\n    \"maxThreads\": 12\n  }\n}\n"
        );
    }

    #[test]
    fn le_plafond_du_service_est_le_plus_petit_de_ceux_des_jeux() {
        let ceiling = |text| read(text).unwrap().ceiling().get();

        assert_eq!(ceiling(r#"{"a_game":{"maxThreads":4}}"#), 4);
        assert_eq!(
            ceiling(r#"{"a_game":{"maxThreads":16},"b_game":{"maxThreads":14}}"#),
            14
        );
    }

    #[test]
    fn ce_qui_est_ecrit_et_faux_est_refuse_en_le_nommant() {
        for (text, named) in [
            ("", "JSON attendu"),
            ("{\"a_game\":", "JSON attendu"),
            ("[]", "JSON attendu"),
            (r#"{"a_game":12}"#, "section « a_game » : un objet est attendu"),
            (r#"{"c_game":{}}"#, "section « c_game » : aucun moteur"),
            (
                r#"{"a_game":{"maxThread":4}}"#,
                "section « a_game » : clef inconnue « maxThread »",
            ),
            (r#"{"a_game":{"maxThreads":0}}"#, "maxThreads vaut 0"),
            (r#"{"a_game":{"maxThreads":-1}}"#, "maxThreads vaut -1"),
            (r#"{"a_game":{"maxThreads":1.5}}"#, "maxThreads vaut 1.5"),
            (r#"{"a_game":{"maxThreads":"4"}}"#, "maxThreads vaut \"4\""),
            (r#"{"a_game":{"maxThreads":null}}"#, "maxThreads vaut null"),
        ] {
            let refused = read(text).unwrap_err();
            assert!(refused.contains(named), "{text} : {refused}");
        }
    }
}
