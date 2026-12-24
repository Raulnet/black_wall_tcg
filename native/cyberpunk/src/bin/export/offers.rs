//! Le corpus des offres, tel que `Service\Native\NativeOffers` l'écrit : la demande de chaque repos, et ce que le moteur
//! juge de quelques identifiants — `form`, le verdict de l'offre seule, et `engine`, celui de ses règles quand il en
//! diffère.

use engine_cyberpunk::referee::{Answer, Referee};
use engine_cyberpunk::request::{ActionKind, ActionVerdict, Offer};
use engine_cyberpunk::state::{GameState, RequestKind, to_php_json};
use serde::Serialize;

use super::walk::Recorder;

const NOTHING: &str = "{\"offer\":null}";

/// Un identifiant d'aucune action.
const UNKNOWN: &str = "nope";

pub struct Offers<'a> {
    referee: &'a Referee,
    started: bool,
    pub lines: Vec<String>,
    pub probes: Vec<String>,
    pub counts: Counts,
}

#[derive(Default)]
pub struct Counts {
    pub offers: i64,
    pub probes: i64,
    /// Les sondes que la lecture des règles juge autrement que l'offre seule.
    pub read: i64,
    pub raised: i64,
}

#[derive(Serialize)]
struct Turn {
    turn: i64,
    probes: Vec<Probe>,
}

#[derive(Serialize)]
struct Probe {
    seat: i64,
    action: String,
    form: Verdict,
    engine: Option<Judged>,
}

#[derive(Serialize)]
#[serde(untagged)]
enum Judged {
    Read(Verdict),
    Raised { raised: String },
}

#[derive(Serialize)]
struct Verdict {
    rule: Option<String>,
    reason: Option<String>,
    accepted: Option<String>,
}

impl Verdict {
    fn of(verdict: &ActionVerdict) -> Verdict {
        Verdict {
            rule: verdict.rule().map(str::to_owned),
            reason: verdict.reason().map(str::to_owned),
            accepted: verdict.action().map(|action| action.id().to_owned()),
        }
    }
}

impl<'a> Offers<'a> {
    pub fn new(referee: &'a Referee) -> Offers<'a> {
        Offers {
            referee,
            started: false,
            lines: Vec::new(),
            probes: Vec::new(),
            counts: Counts::default(),
        }
    }

    /// Un état sans offre : le refus d'un identifiant par siège.
    fn none(&mut self, state: &GameState) -> Result<(), String> {
        let judge = |(seat, id): (i64, &str)| {
            let answer = self.referee.answer(state, seat, id).map_err(|e| e.to_string())?;
            Ok(Probe {
                seat,
                action: id.to_owned(),
                form: Verdict::of(&answer.verdict),
                engine: None,
            })
        };
        let probes = [(0, "go_first"), (1, "pass_turn")]
            .into_iter()
            .map(judge)
            .collect::<Result<_, String>>()?;
        self.push(state, NOTHING.to_owned(), probes);

        Ok(())
    }

    fn push(&mut self, state: &GameState, line: String, probes: Vec<Probe>) {
        self.counts.offers += i64::from(line != NOTHING);
        self.counts.probes += probes.len() as i64;
        for probe in &probes {
            match probe.engine {
                Some(Judged::Read(_)) => self.counts.read += 1,
                Some(Judged::Raised { .. }) => self.counts.raised += 1,
                None => {}
            }
        }
        self.lines.push(line);
        self.probes.push(to_php_json(&Turn {
            turn: state.turn,
            probes,
        }));
    }

    fn probe(&self, state: &GameState, offer: &Offer, seat: i64, id: String) -> Probe {
        let form = offer.judge(seat, &id);
        // Un identifiant offert est accepté par les deux : l'arbitre l'appliquerait, ce qu'une sonde ne fait pas.
        let engine = if form.is_accepted() {
            None
        } else {
            match self.referee.answer(state, seat, &id) {
                Ok(answer) if answer.verdict == form => None,
                Ok(answer) => Some(Judged::Read(Verdict::of(&answer.verdict))),
                Err(raised) => Some(Judged::Raised {
                    raised: raised.to_string(),
                }),
            }
        };

        Probe {
            seat,
            action: id,
            form: Verdict::of(&form),
            engine,
        }
    }
}

impl Recorder for Offers<'_> {
    fn at(&mut self, state: &GameState) -> Result<(), String> {
        if !self.started {
            self.started = true;
            self.none(state)?;
        }

        Ok(())
    }

    fn answer(&mut self, state: &GameState, offer: &Offer, _answer: &Answer) -> Result<(), String> {
        let probes = identifiers(offer)
            .into_iter()
            .map(|(seat, id)| self.probe(state, offer, seat, id))
            .collect();
        self.push(state, format!("{{\"offer\":{}}}", offer.write()), probes);

        Ok(())
    }

    fn end(&mut self, state: &GameState) -> Result<(), String> {
        self.none(state)
    }
}

/// `NativeOffers::identifiers()` : le premier offert, par le siège demandé puis par l'autre ; un que rien ne nomme ; un
/// d'une autre demande ; chaque réponse de celle-ci non offerte nue ; le premier genre avec une désignation hors de
/// l'offre, puis avec une qui n'est pas une identité.
fn identifiers(offer: &Offer) -> Vec<(i64, String)> {
    let request = offer.request();
    let seat = request.seat;
    let first = &offer.actions()[0];
    let other = match request.kind {
        RequestKind::FirstOrSecond => ActionKind::KeepHand,
        _ => ActionKind::GoFirst,
    };
    let bare = request.kind.answers().into_iter().map(ActionKind::as_str);
    let absent = bare.filter(|kind| offer.actions().iter().all(|action| action.id() != *kind));
    let kind = first.kind().as_str();

    let mut ids = vec![
        (seat, first.id().to_owned()),
        (1 - seat, first.id().to_owned()),
        (seat, UNKNOWN.to_owned()),
        (seat, other.as_str().to_owned()),
    ];
    ids.extend(absent.map(|kind| (seat, kind.to_owned())));
    ids.push((seat, format!("{kind}:zz-off")));
    ids.push((seat, format!("{kind}:a=b")));

    ids
}
