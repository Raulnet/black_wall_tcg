//! `offer-corpus` — la preuve de la forme d'une demande, d'une offre et d'un verdict (cyberpunk E11/2.3), sur l'export
//! du PHP (`cyberpunk:state:export`) :
//!
//! 1. **les demandes ouvertes** : dans chaque état exporté (`manifest.json`, les fichiers de la fiche 1.2), la clef
//!    `request` relue par [`read_pending`] et réécrite par [`write_pending`], comparée aux octets qui suivent
//!    `"request":` dans la ligne exportée — la clef n'y figure qu'une fois, au premier niveau ;
//! 2. **les offres** : chaque ligne de `offers/…jsonl`, `{"offer":…}` tel que le harnais de parité l'attend de
//!    `legal-actions`, relue par [`Offer::read_value`] et réécrite à l'octet ;
//! 3. **les verdicts** : chaque identifiant que le PHP a jugé (`offers/…probes.jsonl`) jugé par [`Offer::judge`], ou,
//!    sans offre, par [`ActionVerdict::nothing_asked`], et comparé à `form`, le verdict du PHP sur l'offre sans sa
//!    lecture des règles ; chaque identifiant offert est en plus jugé accepté. Quand le verdict du moteur PHP diffère
//!    (`engine`), la lecture des règles de l'offre a parlé : c'est une règle d'action, comptée et laissée aux fiches
//!    3.x.
//!
//! ```text
//! offer-corpus DOSSIER     # DOSSIER : celui de l'export, avec son offers.json et son manifest.json
//! ```
//!
//! Sort en erreur (code 1) au premier écart, après avoir tout compté ; en code 2 sur un corpus illisible.

use std::collections::BTreeMap;
use std::fs;
use std::path::Path;
use std::process::ExitCode;

use engine_cyberpunk::request::{ActionKind, ActionVerdict, Offer, RequestKind, read_pending, write_pending};
use serde_json::Value;

/// Ce qu'un compte a donné : vus, identiques (ou égaux au PHP), écarts.
#[derive(Default, Clone, Copy)]
struct Tally {
    seen: usize,
    same: usize,
    gaps: usize,
}

impl Tally {
    fn add(&mut self, same: bool) {
        self.seen += 1;
        if same {
            self.same += 1;
        } else {
            self.gaps += 1;
        }
    }
}

#[derive(Default)]
struct Report {
    requests: BTreeMap<String, Tally>,
    offers: BTreeMap<String, Tally>,
    offers_by_kind: BTreeMap<&'static str, (usize, usize)>,
    offered_kinds: BTreeMap<&'static str, usize>,
    verdicts: BTreeMap<String, Tally>,
    read: BTreeMap<&'static str, usize>,
    raised: usize,
}

fn main() -> ExitCode {
    let Some(dir) = std::env::args().nth(1) else {
        eprintln!("usage : offer-corpus DOSSIER");
        return ExitCode::from(2);
    };
    let mut report = Report::default();
    let result = vocabularies(Path::new(&dir))
        .and_then(|same| Ok(requests(Path::new(&dir), &mut report)? && same))
        .and_then(|same| Ok(offers(Path::new(&dir), &mut report)? && same));
    match result {
        Ok(same) => {
            print(&report);
            if same { ExitCode::SUCCESS } else { ExitCode::from(1) }
        }
        Err(message) => {
            eprintln!("offer-corpus : {message}");
            ExitCode::from(2)
        }
    }
}

fn json(path: &Path) -> Result<Value, String> {
    let text = fs::read_to_string(path).map_err(|e| format!("{} : {e}", path.display()))?;
    serde_json::from_str(&text).map_err(|e| format!("{} : {e}", path.display()))
}

fn lines(path: &Path) -> Result<Vec<String>, String> {
    let text = fs::read_to_string(path).map_err(|e| format!("{} : {e}", path.display()))?;
    Ok(text.lines().map(str::to_owned).collect())
}

/// Les deux listes fermées, leur règle et leurs mots, égales au PHP dans l'ordre des `case`.
fn vocabularies(dir: &Path) -> Result<bool, String> {
    let manifest = json(&dir.join("offers.json"))?;
    let php_actions: Vec<String> = manifest["actionKinds"]
        .as_array()
        .ok_or("offers.json : pas de genres d'action")?
        .iter()
        .map(|kind| {
            format!(
                "{}|{}|{}|{}",
                kind["kind"], kind["request"], kind["rule"], kind["label"]
            )
        })
        .collect();
    let rust_actions: Vec<String> = ActionKind::ALL
        .iter()
        .map(|kind| {
            let quoted = |text: &str| Value::from(text).to_string();
            format!(
                "{}|{}|{}|{}",
                quoted(kind.as_str()),
                quoted(kind.request().as_str()),
                quoted(kind.rule()),
                quoted(kind.label())
            )
        })
        .collect();
    let php_requests: Vec<String> = manifest["requestKinds"]
        .as_array()
        .ok_or("offers.json : pas de genres de demande")?
        .iter()
        .map(|kind| {
            format!(
                "{}|{}|{}|{}|{}",
                kind["kind"], kind["rule"], kind["label"], kind["setup"], kind["effect"]
            )
        })
        .collect();
    let rust_requests: Vec<String> = RequestKind::ALL
        .iter()
        .map(|kind| {
            format!(
                "{}|{}|{}|{}|{}",
                Value::from(kind.as_str()),
                Value::from(kind.rule()),
                Value::from(kind.label()),
                kind.is_setup(),
                kind.is_effect()
            )
        })
        .collect();
    let same = php_actions == rust_actions && php_requests == rust_requests;
    println!(
        "Vocabulaires : {} genres d'action (PHP {}), {} genres de demande (PHP {}), règles et mots compris — {}",
        rust_actions.len(),
        php_actions.len(),
        rust_requests.len(),
        php_requests.len(),
        if same { "égaux" } else { "DIFFÉRENTS" }
    );
    Ok(same)
}

/// La demande ouverte de chaque état de la fiche 1.2, relue et réécrite.
fn requests(dir: &Path, report: &mut Report) -> Result<bool, String> {
    let manifest = json(&dir.join("manifest.json"))?;
    let mut sound = true;
    for file in manifest["files"].as_array().ok_or("manifest.json : pas de fichiers")? {
        let path = file["path"].as_str().ok_or("manifest.json : un fichier sans chemin")?;
        for (rank, line) in lines(&dir.join(path))?.iter().enumerate() {
            let state: Value = serde_json::from_str(line).map_err(|e| format!("{path}:{rank} : {e}"))?;
            let request = &state["request"];
            if request.is_null() {
                report.requests.entry("(aucune)".to_owned()).or_default().add(true);
                continue;
            }
            let kind = request["kind"].as_str().unwrap_or("?").to_owned();
            let same = match read_pending(request) {
                Ok(pending) => {
                    let written = format!("\"request\":{}", write_pending(&pending));
                    line.matches("\"request\":").count() == 1 && line.contains(&written)
                }
                Err(refused) => {
                    eprintln!("{path}:{rank} : demande refusée : {refused}");
                    false
                }
            };
            if !same {
                sound = false;
                eprintln!("{path}:{rank} : la demande ne se réécrit pas à ses octets");
            }
            report.requests.entry(kind).or_default().add(same);
        }
    }
    Ok(sound)
}

/// Chaque offre relue et réécrite, chaque identifiant jugé.
fn offers(dir: &Path, report: &mut Report) -> Result<bool, String> {
    let manifest = json(&dir.join("offers.json"))?;
    let mut sound = true;
    for file in manifest["files"].as_array().ok_or("offers.json : pas de fichiers")? {
        let path = file["path"].as_str().ok_or("offers.json : un fichier sans chemin")?;
        let group = path.split('/').next().unwrap_or(path).to_owned();
        let offers = lines(&dir.join("offers").join(format!("{path}.jsonl")))?;
        let probes = lines(&dir.join("offers").join(format!("{path}.probes.jsonl")))?;
        if offers.len() != probes.len() || file["states"].as_u64() != Some(offers.len() as u64) {
            return Err(format!("{path} : les lignes ne sont pas celles de offers.json"));
        }
        for (rank, (line, judged)) in offers.iter().zip(&probes).enumerate() {
            let offer = match read_line(line) {
                Ok(offer) => offer,
                Err(refused) => {
                    eprintln!("{path}:{rank} : offre refusée : {refused}");
                    report.offers.entry(group.clone()).or_default().add(false);
                    sound = false;
                    continue;
                }
            };
            let written = format!(
                "{{\"offer\":{}}}",
                offer.as_ref().map_or("null".to_owned(), Offer::write)
            );
            let same = written == *line;
            if !same {
                sound = false;
                eprintln!("{path}:{rank} : l'offre ne se réécrit pas à ses octets");
            }
            report.offers.entry(group.clone()).or_default().add(same);
            let judged: Value = serde_json::from_str(judged).map_err(|e| format!("{path}:{rank} : {e}"))?;
            sound &= verdicts(offer.as_ref(), &judged, report, &format!("{path}:{rank}"));
        }
    }
    Ok(sound)
}

/// `{"offer":…}` : une offre, ou `null`.
fn read_line(line: &str) -> Result<Option<Offer>, String> {
    let value: Value = serde_json::from_str(line).map_err(|e| e.to_string())?;
    let object = value
        .as_object()
        .filter(|o| o.len() == 1)
        .ok_or("pas un objet à la seule clef offer")?;
    match object.get("offer").ok_or("pas de clef offer")? {
        Value::Null => Ok(None),
        offer => Offer::read_value(offer).map(Some).map_err(|e| e.message),
    }
}

fn verdicts(offer: Option<&Offer>, judged: &Value, report: &mut Report, at: &str) -> bool {
    let mut sound = true;
    if let Some(offer) = offer {
        let kind = offer.request().kind.as_str();
        let entry = report.offers_by_kind.entry(kind).or_default();
        entry.0 += 1;
        entry.1 += offer.actions().len();
        for action in offer.actions() {
            *report.offered_kinds.entry(action.kind().as_str()).or_default() += 1;
            let accepted = offer.judge(offer.request().seat, action.id()).action() == Some(action);
            report
                .verdicts
                .entry("offert, accepté".to_owned())
                .or_default()
                .add(accepted);
            sound &= accepted;
        }
    }
    let turn = judged["turn"].as_i64().unwrap_or(-1);
    for probe in judged["probes"].as_array().into_iter().flatten() {
        let seat = probe["seat"].as_i64().unwrap_or(-1);
        let id = probe["action"].as_str().unwrap_or("");
        let rust = match offer {
            Some(offer) => offer.judge(seat, id),
            None => ActionVerdict::nothing_asked(turn, seat, id),
        };
        let form = &probe["form"];
        let same = form["rule"].as_str() == rust.rule()
            && form["reason"].as_str() == rust.reason()
            && form["accepted"].as_str() == rust.action().map(|action| action.id());
        if !same {
            eprintln!("{at} : « {id} » du siège {seat} jugé autrement que par le PHP : {rust:?}");
        }
        sound &= same;
        report.verdicts.entry(category(&rust)).or_default().add(same);
        match &probe["engine"] {
            Value::Null => {}
            engine if engine.get("raised").is_some() => report.raised += 1,
            _ => {
                let kind = offer.map_or("?", |offer| offer.request().kind.as_str());
                *report.read.entry(kind).or_default() += 1;
            }
        }
    }
    sound
}

fn category(verdict: &ActionVerdict) -> String {
    match verdict {
        ActionVerdict::Accepted(_) => "accepté (premier offert)".to_owned(),
        ActionVerdict::Refused { rule, reason } if reason.starts_with("No seat is asked") => {
            format!("rien n'est demandé ({rule})")
        }
        ActionVerdict::Refused { reason, .. } if reason.starts_with("Seat ") => "siège non demandé".to_owned(),
        ActionVerdict::Refused { .. } => "hors de l'offre, règle de la demande".to_owned(),
    }
}

fn table(title: &str, rows: &BTreeMap<String, Tally>) {
    println!();
    println!("| {title} | Vus | Identiques | Écarts |");
    println!("|---|---:|---:|---:|");
    let mut total = Tally::default();
    for (name, tally) in rows {
        println!("| {name} | {} | {} | {} |", tally.seen, tally.same, tally.gaps);
        total.seen += tally.seen;
        total.same += tally.same;
        total.gaps += tally.gaps;
    }
    println!("| **total** | {} | {} | {} |", total.seen, total.same, total.gaps);
}

fn print(report: &Report) {
    table("Demande ouverte d'un état", &report.requests);
    table("Ligne d'offre", &report.offers);
    table("Verdict", &report.verdicts);
    println!();
    println!("| Demande | Offres | Actions servies | Lues par la règle (3.x) |");
    println!("|---|---:|---:|---:|");
    let mut never = Vec::new();
    for kind in RequestKind::ALL {
        let (offers, actions) = report.offers_by_kind.get(kind.as_str()).copied().unwrap_or_default();
        if offers == 0 {
            never.push(kind.as_str());
        }
        let read = report.read.get(kind.as_str()).copied().unwrap_or(0);
        println!("| `{}` | {offers} | {actions} | {read} |", kind.as_str());
    }
    let unoffered: Vec<&str> = ActionKind::ALL
        .iter()
        .map(|kind| kind.as_str())
        .filter(|kind| !report.offered_kinds.contains_key(kind))
        .collect();
    println!();
    println!(
        "Demandes jamais offertes : {} ; genres d'action jamais offerts : {} ; lectures qui lèvent : {}",
        if never.is_empty() {
            "aucune".to_owned()
        } else {
            never.join(", ")
        },
        if unoffered.is_empty() {
            "aucun".to_owned()
        } else {
            unoffered.join(", ")
        },
        report.raised
    );
}
