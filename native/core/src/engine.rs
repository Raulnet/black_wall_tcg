//! Le contrat qu'un moteur de jeu implémente (fiche 1.1), et la forme de ce qu'il rend (fiche 1.5).

use std::num::NonZeroUsize;
use std::path::Path;
use std::time::Duration;

use serde_json::{Map, Value};

use crate::bench::ReferenceGames;
use crate::contract::GameRoute;

/// Ce que le core remet à un moteur : la route de jeu et le corps de la requête SANS son enveloppe.
///
/// Pour `POST /cyberpunk_tcg/advance` et le corps `{"contract":"1.5","content":"3.2","state":{…}}`, le moteur de
/// `cyberpunk_tcg` reçoit `route = GameRoute::Advance` et `body = {"state":{…}}`. Le core a déjà vérifié la méthode,
/// la route et les deux versions ; ce qui reste du corps est le CONTENU de la route, opaque au core. `Map` est un objet
/// JSON (un tableau associatif PHP), ses clefs triées : l'ordre d'un objet reçu ne porte aucun sens.
#[derive(Debug, Clone, PartialEq)]
pub struct EngineRequest {
    pub route: GameRoute,
    pub body: Map<String, Value>,
}

/// Une réponse déjà écrite en JSON par le moteur — le texte exact que le service renvoie sous `"result"`.
///
/// Le moteur l'écrit lui-même, et le core la recopie à l'octet : c'est ce qui permet à un moteur d'écrire ses objets
/// dans l'ordre de clefs et avec les échappements de l'implémentation qu'il reproduit (pour Cyberpunk,
/// `json_encode()` du PHP). Passer par un `serde_json::Value` trierait les clefs et perdrait cet ordre. Le core
/// vérifie que le texte est du JSON avant de l'envoyer (sinon `500 engine_failure`).
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct RawJson(String);

impl RawJson {
    pub fn new(text: impl Into<String>) -> Self {
        Self(text.into())
    }

    pub fn as_str(&self) -> &str {
        &self.0
    }
}

/// Un refus de RÈGLE : le jeu a lu la requête et sa règle dit non — une action hors de l'offre, un deck refusé.
///
/// Le core n'en porte que la forme : le code, la règle et le message appartiennent au jeu, comme
/// `SessionActionRefusedException` côté PHP porte un code, une règle et un message. `rule` est `None` quand rien de
/// numéroté ne refuse (une ligne de liste illisible).
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Refusal {
    pub code: String,
    pub rule: Option<String>,
    pub message: String,
}

/// Ce qu'un moteur rend d'une requête : un `enum` à huit cas, que le core traduit chacun en un statut et une forme.
///
/// Rust oblige l'appelant à traiter chaque cas (`match`) : un refus ne peut pas passer pour une réponse, ni une route
/// pas encore migrée pour une erreur. Les quatre derniers cas sont des ERREURS (`{"error": …}`, statut 400), les quatre
/// premiers non.
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum Outcome {
    /// `200 {"result": …}` — le moteur a répondu ; une action acceptée en fait partie.
    Answered(RawJson),
    /// `200 {"result": …}`, le même corps qu'[`Outcome::Answered`] — et ce que le moteur a chronométré de son propre
    /// travail (cyberpunk E11/4.4). La durée part dans l'en-tête `Server-Timing`, jamais dans le corps : deux requêtes
    /// identiques gardent deux corps identiques. Ce qu'elle compte appartient au document du jeu.
    ///
    /// `peak_memory`, en octets ([`crate::memory`]), est la seule mesure qui parte DANS le corps, sous `peakMemory`, à côté du
    /// `result` : une réponse en flux n'a plus d'en-tête à la fin de son travail. `None`, la clef est absente.
    Measured {
        result: RawJson,
        engine: Duration,
        peak_memory: Option<u64>,
    },
    /// `422 {"refusal": {"code", "rule", "message"}}` — une règle du jeu refuse.
    Refused(Refusal),
    /// `501 {"not_migrated": {"route", "message"}}` — la requête est lisible, la route connue, mais ce moteur ne sait
    /// pas encore la servir. Une réponse NOMMÉE et comptable, jamais une erreur.
    NotMigrated { message: String },
    /// `400 {"error": {"code": "bad_request"}}` — le contenu n'a pas la forme de la route (une clef manquante, en trop,
    /// d'un mauvais type).
    BadRequest { message: String },
    /// `400 {"error": {"code": "unreadable_state"}}` — l'état reçu est refusé par le contrat d'état du jeu.
    UnreadableState { message: String },
    /// `400 {"error": {"code": "invalid_state", "message": "{guard} : {message}"}}` — l'état se lit, mais une garde du
    /// moteur dit qu'aucune partie ne peut l'avoir produit : l'appelant n'aurait jamais dû l'envoyer. `guard` la nomme.
    InvalidState { guard: String, message: String },
    /// `400 {"error": {"code": "unserved_form", "message": "{form} : {message}"}}` — l'état demande une forme que ce
    /// moteur ne sert pas, parce qu'aucune carte de son corpus ne l'imprime. `form` la nomme.
    UnservedForm { form: String, message: String },
}

/// Où en est un long travail : ce qui est fini, sur ce qu'il y a à faire. L'unité est au jeu — une partie, pour une campagne.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub struct Progress {
    pub done: usize,
    pub total: usize,
}

/// Dit à l'appelant où en est la requête, pendant qu'elle se traite. **Le premier appel change la réponse en flux**
/// (`native/core/CONTRACT.md#flux`) : un moteur ne l'appelle que si la requête le demande.
pub type Tell<'a> = dyn Fn(Progress) + Sync + 'a;

/// Le moteur d'un jeu — un *trait*, c'est-à-dire une `interface` PHP.
///
/// `Send + Sync` disent au compilateur qu'un moteur peut être partagé entre fils d'exécution : le serveur appelle le même
/// moteur de plusieurs fils à la fois ([`crate::threads`]). Un moteur qui ne le permettrait pas est refusé à la
/// compilation, plutôt que de mélanger deux parties.
pub trait GameEngine: Send + Sync {
    /// Le slug du jeu servi, celui de la table `game` (`cyberpunk_tcg`).
    fn slug(&self) -> &str;

    /// La version du CONTENU de ses routes, `MAJEUR.MINEUR` — ce qu'il lit et rend, décrit par le document du jeu.
    /// Le core la publie (`/health`, chaque réponse) et la compare à celle de la requête, sans lire le contenu.
    fn content(&self) -> &str;

    /// Traite une requête. Le service ne garde aucun état entre deux appels : tout ce dont le moteur a besoin voyage
    /// dans `request`. Plusieurs appels courent en même temps : la réponse ne dépend ni d'eux, ni de leur ordre.
    fn handle(&self, request: &EngineRequest) -> Outcome;

    /// La même requête, traitée sur `ceiling` fils au plus : c'est elle que le service appelle. Seul un moteur qui partage le
    /// travail d'UNE requête entre plusieurs fils — une campagne ([`GameRoute::Campaign`], [`crate::threads::fold`]) — l'écrit ;
    /// les autres n'en savent rien. La réponse est celle de [`handle`](Self::handle), à l'octet, quel que soit `ceiling`, et que
    /// `tell` soit appelée ou non.
    fn handle_within(&self, request: &EngineRequest, ceiling: NonZeroUsize, tell: &Tell<'_>) -> Outcome {
        let _ = (ceiling, tell);
        self.handle(request)
    }

    /// Lit ses propres clefs de sa section de `native_config.json` ([`crate::config`]) et les rend toutes, une clef
    /// absente à son défaut ; `Err` dit laquelle est inconnue ou fausse. Le core a déjà retiré la sienne, le plafond de
    /// fils. Un moteur sans réglage à lui n'a rien à écrire : le défaut refuse toute clef.
    fn settings(&self, section: Map<String, Value>) -> Result<Map<String, Value>, String> {
        match section.keys().next() {
            None => Ok(section),
            Some(unknown) => Err(format!("clef inconnue « {unknown} »")),
        }
    }

    /// Ses parties de référence, celles que le banc de vitesse joue ([`crate::bench`], ADR 0892) ; aucune route ne
    /// l'appelle. `plugins` est le dossier `src/Plugin` du dépôt : le moteur y lit les siennes, là où son jeu les range.
    ///
    /// `None`, le défaut, dit « ce moteur n'a pas de partie de référence » ; `Some(Err(…))`, qu'il en a qui ne se
    /// lisent pas. Les deux ne se confondent pas, et un moteur qui n'est pas mesuré n'a rien à écrire.
    fn reference_games(&self, plugins: &Path) -> Option<ReferenceGames> {
        let _ = plugins;
        None
    }
}
