//! La route `campaign` (cyberpunk E14/3.1) : une configuration, une graine et les listes → la synthèse seule.
//!
//! C'est la seule route qui prenne plusieurs fils pour elle : ceux que la configuration demande, ramenés à ce que le service
//! accorde. La synthèse n'en dépend pas ; le journal du service dit combien ont joué.
//!
//! C'est aussi la seule qui dise la mémoire prise ([`memory`], E17/2.7), à côté de la synthèse et jamais dedans.

use std::num::NonZeroUsize;
use std::sync::atomic::{AtomicUsize, Ordering::Relaxed};
use std::time::{Duration, Instant};

use engine_core::{Outcome, Progress, RawJson, Tell, memory, threads};
use serde_json::{Map, Value};

use super::{DeckList, Read, bad_request, integer, keys, read_deck, search, string};
use crate::campaign::{Broken, Campaign, Configuration, Listed, combos};
use crate::referee::Guard;
use crate::whole_game::Interrupted;

/// Le corps, jugé dans cet ordre : les clefs, la configuration, la graine, les listes (le deck étudié, puis les adversaires
/// comme ils sont donnés), leur accord avec la
/// configuration, enfin `search`, ce que `mcts` lit ([`super::search`]), et `combos`, ce dont la part `combos` se compte. Une liste que 7.3 refuse → `422 deck_refused`.
pub fn read(body: &Map<String, Value>) -> Read<Campaign> {
    keys(
        body,
        &["configuration", "seed", "deck", "opponents"],
        &["search", "combos", "progressEvery"],
    )?;
    let configuration = Configuration::read(&body["configuration"])
        .map_err(|why| bad_request(format!("« configuration » : {why}")))?;
    let seed = integer(body, "seed")?;
    let deck = listed(&body["deck"], "deck")?;
    let Value::Array(opponents) = &body["opponents"] else {
        return Err(bad_request("« opponents » est une liste de listes de deck".to_owned()));
    };
    let opponents = opponents
        .iter()
        .map(|list| listed(list, "opponents[]"))
        .collect::<Read<Vec<_>>>()?;

    let combos = body
        .get("combos")
        .map(combos::Asked::read)
        .transpose()
        .map_err(|why| bad_request(format!("« combos » : {why}")))?;

    Campaign::new(configuration, seed, deck, opponents, search(body)?, combos).map_err(bad_request)
}

/// `progressEvery` : au plus une ligne de progression toutes les tant de secondes ; `None`, la clef absente, aucune.
pub fn every(body: &Map<String, Value>) -> Read<Option<Duration>> {
    if !body.contains_key("progressEvery") {
        return Ok(None);
    }
    match u32::try_from(integer(body, "progressEvery")?) {
        Ok(seconds) if seconds > 0 => Ok(Some(Duration::from_secs(seconds.into()))),
        _ => Err(bad_request(
            "« progressEvery » est un nombre de secondes, au moins 1".to_owned(),
        )),
    }
}

/// `200`, la synthèse, et à côté le temps passé à la jouer et la mémoire du processus au plus haut, la synthèse écrite
/// comprise. Une partie qu'une garde arrête → son erreur nommée, le rang de la partie dans le message.
/// `told` : à quel rythme dire combien de parties sont finies, et à qui ; la synthèse n'en dépend pas.
///
/// # Panics
///
/// Sur un défaut du moteur, comme [`super::serve_play`] : `500 engine_failure`, le rang dans le journal du service.
pub fn serve(campaign: &Campaign, ceiling: NonZeroUsize, told: Option<(Duration, &Tell<'_>)>) -> Read<Outcome> {
    let granted = campaign.threads(ceiling);
    let watch = memory::watch();
    let started = Instant::now();
    let synthesis = match told {
        None => campaign.play(granted),
        Some((every, tell)) => {
            let done = AtomicUsize::new(0);
            let total = campaign.games();
            let beat = || {
                tell(Progress {
                    done: done.load(Relaxed),
                    total,
                })
            };
            threads::beating(every, beat, || campaign.play_counting(granted, &done))
        }
    }
    .map_err(interrupted)?;
    let engine = started.elapsed();
    eprintln!(
        "engine: campagne de {} parties jouée en {:.1} s sur {granted} fil(s)",
        campaign.games(),
        engine.as_secs_f64()
    );

    let result = RawJson::new(synthesis.write());

    Ok(Outcome::Measured {
        result,
        engine,
        peak_memory: watch.peak(),
    })
}

fn interrupted(Broken { rank, why }: Broken) -> Outcome {
    let at = |message: String| format!("partie de rang {rank} : {message}");
    match why {
        Interrupted::Guard(Guard::InvalidState { guard, message }) => Guard::invalid(guard, at(message)).into(),
        Interrupted::Guard(Guard::UnservedForm { form, message }) => Guard::unserved(form, at(message)).into(),
        Interrupted::Guard(Guard::Raised(raised)) => bad_request(at(raised.message)),
        Interrupted::Defect(message) => panic!("{}", at(message)),
    }
}

/// `{name, list, signature}`.
fn listed(value: &Value, key: &str) -> Read<Listed> {
    let Value::Object(object) = value else {
        return Err(bad_request(format!("« {key} » est un objet {{name, list, signature}}")));
    };
    super::exact_keys(object, &["name", "list", "signature"])?;
    let list = DeckList {
        name: string(&object["name"], &format!("{key}.name"))?,
        list: string(&object["list"], &format!("{key}.list"))?,
    };
    let signature = string(&object["signature"], &format!("{key}.signature"))?;
    let deck = read_deck(&list)?;

    Ok(Listed {
        name: list.name,
        signature,
        deck,
    })
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::referee::Raised;

    #[test]
    fn une_partie_qu_une_garde_arrete_dit_son_rang_sous_le_nom_de_l_erreur() {
        let stopped = |guard| {
            interrupted(Broken {
                rank: 7,
                why: Interrupted::Guard(guard),
            })
        };

        assert!(matches!(
            stopped(Guard::invalid("empty_offer", "rien")),
            Outcome::InvalidState { guard, message } if guard == "empty_offer" && message == "partie de rang 7 : rien"
        ));
        assert!(matches!(
            stopped(Guard::unserved("card:v", "rien")),
            Outcome::UnservedForm { form, message } if form == "card:v" && message == "partie de rang 7 : rien"
        ));
        let raised = Guard::Raised(Raised {
            class: "RefusedDraw".to_owned(),
            message: "rien".to_owned(),
        });
        assert!(matches!(stopped(raised), Outcome::BadRequest { message } if message == "partie de rang 7 : rien"));
    }

    #[test]
    #[should_panic(expected = "partie de rang 7 : sans fin")]
    fn un_defaut_du_moteur_panique_en_disant_le_rang() {
        interrupted(Broken {
            rank: 7,
            why: Interrupted::Defect("sans fin".to_owned()),
        });
    }
}
