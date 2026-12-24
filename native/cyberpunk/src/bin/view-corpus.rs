//! `view-corpus` — la preuve de la vue d'un siège (cyberpunk E12/2.4), sur l'export du PHP
//! (`cyberpunk:state:export --views`, fiche 1.3) : chaque état du corpus est envoyé à la route `view` pour le siège 0, le
//! siège 1 et sans siège, et la réponse est comparée À L'OCTET à ce que la projection PHP a écrit, clef par clef et dans
//! leur ordre.
//!
//! ```text
//! view-corpus DOSSIER     # DOSSIER : celui de l'export, avec son views.json
//! ```
//!
//! <a id="hors-comparaison"></a>
//! **Ce qui sort de la comparaison est une liste écrite**, jamais une tolérance : [`ELSEWHERE`] (la session et les autres
//! routes), [`TEXTS`] (les textes restés au PHP) et `view::UNSERVED` (les clefs que la vue dit ne pas rendre). Porter une
//! clef et la retirer d'`UNSERVED` suffit donc à la faire comparer.
//!
//! Et, sur les mêmes états :
//!
//! - **l'offre nommée pour le siège** (`mask::actions`) est celle du PHP, prix, gain et noms exceptés ;
//! - **démasquer** : chaque identifiant servi au siège interrogé, relu, rend les identités de l'offre du moteur ; et la
//!   réponse jouée au rang suivant, telle que le PHP l'a masquée pour ce siège, est envoyée dans `action` et doit rendre
//!   celle que le PHP a écrite sans masque ;
//! - **rien ne fuit** : aucune identité cachée au siège n'est une chaîne de sa vue, ni `seed` ni `randomDraws` une clef.
//!
//! La sortie compte aussi ce que le corpus exerce : une forme à zéro n'est tenue que par `tests/view_vector.rs`. Code 1
//! au premier écart, après avoir tout compté ; code 2 sur un corpus illisible ou périmé.

mod corpus;

use std::collections::BTreeMap;
use std::path::Path;
use std::process::ExitCode;
use std::time::Instant;

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::{Chance, DrawList};
use engine_cyberpunk::effect::sights;
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::state::{self, GameState};
use engine_cyberpunk::view::{self, Reading, mask};
use serde_json::{Map, Value, json};

use corpus::{READERS, member, members, read, strip};

/// Les clefs de la projection que la vue ne rend pas : à la session, ou à la route `step`.
const ELSEWHERE: &[&str] = &["game", "sequence", "step"];
/// Les textes que le PHP ajoute à la vue (`http.md#textes`).
const TEXTS: &[&str] = &[
    "cards",
    "awaiting.options",
    "awaiting.effect.name",
    "legalActions.names",
];
/// Ce que la vue ajoute à la projection.
const ADDED: &[&str] = &["action", "unserved"];
/// Ce que la fiche 2.6 ajoute à une action nommée pour le siège.
const PRICED: &[&str] = &["cost", "gain", "names"];

fn main() -> ExitCode {
    let Some(dir) = std::env::args().nth(1) else {
        eprintln!("usage : view-corpus DOSSIER");
        return ExitCode::from(2);
    };
    match run(Path::new(&dir)) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::from(1),
        Err(message) => {
            eprintln!("view-corpus : {message}");
            ExitCode::from(2)
        }
    }
}

/// Ce que le passage a compté.
#[derive(Default)]
struct Tally {
    views: BTreeMap<&'static str, [usize; 2]>,
    offers: usize,
    actions: usize,
    placed: usize,
    taken: usize,
    gaps: usize,
    exercised: BTreeMap<&'static str, usize>,
}

impl Tally {
    fn gap(&mut self, place: &str, message: &str) {
        self.gaps += 1;
        if self.gaps <= 20 {
            eprintln!("ÉCART {place} : {message}");
        }
    }

    fn exercise(&mut self, form: &'static str, seen: bool) {
        *self.exercised.entry(form).or_default() += usize::from(seen);
    }
}

fn run(dir: &Path) -> Result<bool, String> {
    let started = Instant::now();
    let manifest = corpus::manifest(dir)?;
    let version = manifest["version"].as_str().ok_or("views.json : pas de version")?;
    let book = CardBook::shared().ok_or("l'export des cartes ne se lit pas")?;
    let mut tally = Tally::default();
    for file in manifest["files"].as_array().ok_or("views.json : pas de fichiers")? {
        let states = file["states"].as_str().ok_or("views.json : un fichier sans états")?;
        let name = states.strip_suffix(".jsonl").unwrap_or(states);
        let lines = read(dir, states, &file["statesSha256"])?;
        let mut views = Vec::new();
        for (_, reader, _) in READERS {
            let path = format!("views/{name}.{reader}.jsonl");
            let content = read(dir, &path, &file["sha256"][&path])?;
            if content.lines().count() != lines.lines().count() {
                return Err(format!("{path} n'a pas une ligne par état"));
            }
            views.push(content);
        }
        let game = Game {
            name,
            version,
            book,
            consecutive: name.starts_with("games/"),
            states: lines.lines().collect(),
            views: views.iter().map(|content| content.lines().collect()).collect(),
        };
        game.check(&mut tally)?;
    }
    print(version, &tally, started.elapsed().as_secs_f64());

    Ok(tally.gaps == 0)
}

/// Une partie du corpus : ses états, et la vue de chacun pour chaque lecteur.
struct Game<'a> {
    name: &'a str,
    version: &'a str,
    book: &'a CardBook,
    /// Une ligne par rang : la suivante dit ce qui a été répondu. Une partie de fixture n'a que ses points.
    consecutive: bool,
    states: Vec<&'a str>,
    views: Vec<Vec<&'a str>>,
}

impl Game<'_> {
    fn check(&self, tally: &mut Tally) -> Result<(), String> {
        for (rank, line) in self.states.iter().enumerate() {
            let payload: Value = serde_json::from_str(line).map_err(|e| format!("{} : {e}", self.name))?;
            let state = state::read_value(self.version, payload.clone()).map_err(|e| e.to_string())?;
            for (index, (label, _, seat)) in READERS.iter().enumerate() {
                let place = format!("{}:{} {label}", self.name, rank + 1);
                let taken = seat.and_then(|_| self.taken(rank, index));
                let php = self.views[index][rank];
                let same = self.view(&place, &payload, *seat, taken, php, tally);
                let counts = tally.views.entry(label).or_default();
                counts[0] += 1;
                counts[1] += usize::from(same);
                self.reading(&place, &state, *seat, php, tally);
            }
        }

        Ok(())
    }

    /// La réponse donnée au rang suivant par le siège `index`, `(masquée pour lui, telle que le moteur la juge)`.
    fn taken(&self, rank: usize, index: usize) -> Option<(String, String)> {
        let next = |views: &Vec<&str>| {
            let step: Value = serde_json::from_str(member(views.get(rank + 1)?, "step")?).ok()?;
            (step["kind"] == "answer" && step["seat"] == index)
                .then(|| step["actionId"].as_str().map(str::to_owned))?
        };
        if !self.consecutive {
            return None;
        }

        Some((next(&self.views[index])?, next(&self.views[2])?))
    }

    /// La réponse de la route comparée à la ligne du PHP.
    fn view(
        &self,
        place: &str,
        payload: &Value,
        seat: Option<i64>,
        taken: Option<(String, String)>,
        php: &str,
        tally: &mut Tally,
    ) -> bool {
        let mut body = Map::new();
        body.insert(
            "state".to_owned(),
            json!({ "version": self.version, "payload": payload }),
        );
        body.insert("seat".to_owned(), json!(seat));
        body.insert("action".to_owned(), json!(taken.as_ref().map(|(masked, _)| masked)));
        let served = match CyberpunkEngine.handle(&EngineRequest {
            route: GameRoute::View,
            body,
        }) {
            Outcome::Answered(served) => served,
            other => {
                tally.gap(place, &format!("la route ne répond pas : {other:?}"));
                return false;
            }
        };
        let rust = served.as_str();
        let action = member(rust, "action").and_then(|raw| serde_json::from_str::<Option<String>>(raw).ok());
        if action != Some(taken.as_ref().map(|(_, real)| real.clone())) {
            tally.gap(place, &format!("action : {action:?} pour {taken:?}"));
            return false;
        }
        if let Some((masked, real)) = &taken {
            tally.taken += 1;
            tally.exercise("réponse jouée, nommée par une place", masked != real);
        }
        let outside: Vec<&str> = [ELSEWHERE, TEXTS, view::UNSERVED].concat();
        let (expected, answered) = (strip(php, "", &outside), strip(rust, "", ADDED));
        if expected == answered {
            return true;
        }
        let (expected, answered) = (members(&expected), members(&answered));
        let gap = expected.iter().zip(&answered).find(|(php, rust)| php != rust);
        tally.gap(
            place,
            &match gap {
                Some((php, rust)) => format!("PHP {} = {}\n  Rust {} = {}", php.0, php.1, rust.0, rust.1),
                None => format!("{} clefs en PHP, {} en Rust", expected.len(), answered.len()),
            },
        );

        false
    }

    /// Ce que la vue lit sans le rendre encore, ce qu'elle ne doit jamais dire, et ce que l'état exerce.
    fn reading(&self, place: &str, state: &GameState, seat: Option<i64>, php: &str, tally: &mut Tally) {
        let source = Chance::for_game(state.seed, state.seed.is_none().then(DrawList::default));
        let offer = Referee::new(source.expect("le hasard d'un état lu")).offer(state);
        let offer = offer.expect("la route vient de servir cet état");
        let reading = Reading::of(state, self.book, seat, offer.as_ref()).expect("la route vient de servir cet état");
        let written = reading.write(None).expect("la route vient de servir cet état");
        exercises(&reading, &written, tally);
        if seat.is_none() {
            return;
        }
        if let Some(leak) = written.split('"').find(|text| reading.hidden().hides(text)) {
            tally.gap(place, &format!("l'identité cachée {leak} est dans la vue"));
        }
        if written.contains("\"seed\"") || written.contains("\"randomDraws\"") {
            tally.gap(place, "la graine ou le compte des tirages est dans la vue");
        }
        let Some(offer) = offer.as_ref().filter(|offer| Some(offer.request().seat) == seat) else {
            return;
        };
        let named = mask::actions(offer, reading.hidden()).expect("une place est une désignation");
        let rust: Vec<String> = named.iter().map(|action| action.write()).collect();
        let php = strip(member(php, "legalActions").unwrap_or("[]"), "", PRICED);
        if format!("[{}]", rust.join(",")) != php {
            tally.gap(place, &format!("l'offre nommée : PHP {php}\n  Rust {rust:?}"));
        }
        let mut read: Vec<String> = named.iter().map(|action| reading.unmask(action.id())).collect();
        let mut real: Vec<String> = offer.actions().iter().map(|action| action.id().to_owned()).collect();
        read.sort();
        real.sort();
        if read != real {
            tally.gap(
                place,
                &format!("démasquée, l'offre est {read:?}, celle du moteur {real:?}"),
            );
        }
        tally.offers += 1;
        tally.actions += named.len();
        tally.placed += named
            .iter()
            .filter(|action| reading.unmask(action.id()) != action.id())
            .count();
    }
}

/// Ce que cette vue exerce, forme par forme : ce que le corpus ne montre pas est au vecteur.
fn exercises(reading: &Reading, written: &str, tally: &mut Tally) {
    let view: Value = serde_json::from_str(written).expect("la vue est du JSON");
    let state = reading.state();
    let (awaiting, masked) = (&view["awaiting"], &view["state"]["effects"]);
    let effect = &awaiting["effect"];
    let asked = effect.is_object();
    let shown = sights::of(state, reading.book()).expect("la vue vient de les lire");
    let shown = shown
        .iter()
        .filter(|(_, watcher)| reading.viewer().is_some_and(|seat| watcher.is(seat)));
    tally.exercise("un effet en cours montre une carte au siège", shown.count() > 0);
    tally.exercise(
        "demande d'effet : source cachée au siège",
        asked && effect["card"].is_null(),
    );
    tally.exercise(
        "demande d'effet : texte retiré au siège",
        asked && effect["text"].is_null(),
    );
    tally.exercise(
        "demande `order_effects`, `effect` à null",
        effect.is_null() && awaiting.get("effect").is_some(),
    );
    let dice = effect["dice"].as_array();
    tally.exercise(
        "nombre demandé, un dé déjà choisi",
        dice.is_some_and(|dice| !dice.is_empty()),
    );
    tally.exercise("nombre demandé, aucun dé", dice.is_some_and(Vec::is_empty));
    let target = awaiting["attack"]["target"].as_str();
    tally.exercise(
        "React Step contre une carte",
        target.is_some_and(|target| !target.ends_with("-gig")),
    );
    tally.exercise(
        "React Step contre le Gig area",
        target.is_some_and(|target| target.ends_with("-gig")),
    );
    let hidden = |value: &Value| value["source"].get("hidden").is_some();
    let any =
        |key: &str, test: &dyn Fn(&Value) -> bool| masked[key].as_array().is_some_and(|all| all.iter().any(test));
    tally.exercise("source cachée : `pending`", any("pending", &hidden));
    tally.exercise("source cachée : `resolving`", hidden(&masked["resolving"]["effect"]));
    tally.exercise("source cachée : `suspended`", hidden(&masked["suspended"]["effect"]));
    tally.exercise("source cachée : `lasting`", any("lasting", &hidden));
    tally.exercise("source cachée : `delayed`", any("delayed", &hidden));
    let differs = |rust: &Value, whole: Value| reading.viewer().is_some() && *rust != whole;
    let raw = serde_json::to_value(&state.effects).expect("les effets s'écrivent");
    for (form, at) in [
        ("carte par sa place : `resolving.done`", "/resolving/done"),
        ("carte par sa place : `suspended.done`", "/suspended/done"),
        ("carte par sa place : `replaced`", "/replaced"),
    ] {
        let of = |effects: &Value| effects.pointer(at).cloned().unwrap_or(Value::Null);
        tally.exercise(form, differs(&of(masked), of(&raw)));
    }
    let of = |effects: &Value, list: &str, key: &str| -> Value {
        let list = effects[list].as_array().expect("une liste");
        list.iter().map(|one| one[key].clone()).collect()
    };
    for (form, list, key) in [
        ("carte par sa place : `pending[].bound`", "pending", "bound"),
        ("carte par sa place : `lasting[].cards`", "lasting", "cards"),
        ("carte par sa place : `delayed[].bound`", "delayed", "bound"),
    ] {
        tally.exercise(form, differs(&of(masked, list, key), of(&raw, list, key)));
    }
    let marks = |effects: &Value| effects["oncePerTurn"].as_array().map_or(0, Vec::len);
    let kept = marks(masked) == marks(&raw);
    tally.exercise("première fois passée, servie", kept && marks(masked) > 0);
    tally.exercise("première fois passée, retirée au siège", !kept);
    let abouts = of(masked, "oncePerTurn", "about") != of(&raw, "oncePerTurn", "about");
    tally.exercise("première fois passée, `about` par sa place", kept && abouts);
    tally.exercise("fin de partie", !view["result"].is_null());
    let hands = state.seats.iter().flat_map(|seat| &seat.zones.hand);
    let printed: BTreeMap<&str, Option<i64>> = hands
        .filter_map(|card| Some((card.id.as_str(), reading.book().card_of(&card.card)?.printed.cost)))
        .collect();
    let costs = view["costs"].as_array().expect("une liste");
    let changed = |cost: &Value| cost["id"].as_str().map(|id| printed[id]) != Some(cost["cost"].as_i64());
    tally.exercise("coût d'une carte de la main changé", costs.iter().any(changed));
    exercises_board(&view["board"], tally);
}

/// Ce que le plateau de cette vue exerce (fiche E12/2.5).
fn exercises_board(board: &Value, tally: &mut Tally) {
    let seats = board["seats"].as_array().expect("deux sièges");
    let all = |key: &str| -> Vec<&Value> { seats.iter().filter_map(|seat| seat[key].as_array()).flatten().collect() };
    let (bodies, away) = (all("bodies"), all("legendsAway"));
    let modifiers: Vec<&Value> = bodies
        .iter()
        .filter_map(|body| body["modifiers"].as_array())
        .flatten()
        .collect();
    let hidden = modifiers.iter().any(|modifier| modifier["card"].is_null());
    tally.exercise("plateau : modificateur, source par sa place", hidden);
    for (form, duration) in [
        ("plateau : modificateur `this_turn`", "this_turn"),
        ("plateau : modificateur `until_your_next_turn`", "until_your_next_turn"),
        ("plateau : modificateur `turn_played`", "turn_played"),
        ("plateau : modificateur `during_your_turn`", "during_your_turn"),
        ("plateau : modificateur `next_turn`", "next_turn"),
        ("plateau : modificateur `next_time_this_turn`", "next_time_this_turn"),
        ("plateau : modificateur `persistent`", "persistent"),
    ] {
        tally.exercise(form, modifiers.iter().any(|modifier| modifier["duration"] == duration));
    }
    let body = |test: &dyn Fn(&Value) -> bool| bodies.iter().any(|body| test(body));
    let lowered = |body: &Value| {
        let given = body["modifiers"].as_array().expect("une liste");
        given.iter().any(|one| one["amount"].as_i64() < Some(0))
    };
    tally.exercise(
        "plateau : power à 0, abaissée",
        body(&|body| body["power"] == 0 && lowered(body)),
    );
    tally.exercise(
        "plateau : corps qui tient un Gear",
        body(&|body| body["gears"] != json!([])),
    );
    tally.exercise(
        "plateau : interdiction d'attaquer (2.6)",
        body(&|body| body["cannotAttack"] == "2.6"),
    );
    tally.exercise(
        "plateau : Lag (9.3.1.1)",
        body(&|body| body["cannotAttack"] == "9.3.1.1"),
    );
    let lifted = |body: &Value| body["zone"] == "field" && body["lag"] == true && body["cannotAttack"].is_null();
    tally.exercise("plateau : Lag levé", body(&lifted));
    tally.exercise("plateau : badge Go Solo", body(&|body| !body["goSolo"].is_null()));
    for (form, text) in [
        ("plateau : Legend au field par Go Solo", "sur le field · Go Solo"),
        ("plateau : Legend au field sans Go Solo", "sur le field"),
        ("plateau : Legend hors du jeu", "hors du jeu"),
    ] {
        tally.exercise(form, away.iter().any(|legend| legend["text"] == text));
    }
    let withheld = |body: &Value| {
        let solo = |legend: &&Value| legend["card"] == body["id"] && legend["text"] == "sur le field · Go Solo";
        !body["cannotAttack"].is_null() && away.iter().any(solo)
    };
    tally.exercise("plateau : Go Solo sous une interdiction, sans badge", body(&withheld));
    let attack = &board["attack"];
    tally.exercise("plateau : attaque contre une Unit", attack["target"].is_i64());
    tally.exercise("plateau : attaque contre le Gig area", attack["toSteal"].is_i64());
    tally.exercise("plateau : attaque, un Gig déjà choisi", attack["chosen"][0].is_string());
    tally.exercise("plateau : attaque qui ne vole rien", attack["toSteal"] == 0);
    let gigs = |test: &dyn Fn(&Value) -> bool| {
        seats
            .iter()
            .filter_map(|seat| seat["dice"]["gig"].as_array())
            .flatten()
            .any(test)
    };
    tally.exercise("plateau : un Gig min", gigs(&|die| die["min"] == true));
    tally.exercise("plateau : un Gig max", gigs(&|die| die["max"] == true));
    tally.exercise(
        "plateau : Street Cred `null`",
        seats.iter().any(|seat| seat["streetCred"].is_null()),
    );
    let paying = seats.iter().any(|seat| seat["readyLegends"].as_u64() > Some(0));
    tally.exercise("plateau : une Legend qui paie", paying);
}

fn print(version: &str, tally: &Tally, seconds: f64) {
    println!("La vue d'un siège — contrat d'état {version}, chaque vue comparée à l'octet à la projection PHP");
    println!("| Lecteur | Vues | Identiques |");
    println!("|---|---:|---:|");
    for (reader, [seen, same]) in &tally.views {
        println!("| {reader} | {seen} | {same} |");
    }
    let total = |index: usize| tally.views.values().map(|counts| counts[index]).sum::<usize>();
    println!("| **total** | {} | {} |", total(0), total(1));
    println!();
    println!("Non servies, hors de la comparaison : {}", view::UNSERVED.join(", "));
    println!(
        "{} offres nommées pour leur siège, {} actions, dont {} par une place ; toutes démasquées",
        tally.offers, tally.actions, tally.placed
    );
    println!("{} réponses jouées, démasquées par la route comme en PHP", tally.taken);
    println!();
    println!("| Ce que le corpus exerce | Vues |");
    println!("|---|---:|");
    for (form, count) in &tally.exercised {
        println!("| {form} | {count} |");
    }
    println!();
    println!("{} écart(s), {seconds:.0} s", tally.gaps);
}
