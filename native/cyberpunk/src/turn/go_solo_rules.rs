//! `Request\Turn\GoSoloRules` (fiche 3.11) : `go_solo` — 11.29.1 : « Pay this Legend's cost to play it as a ready
//! Unit. It can attack this turn. If it leaves the field, remove it from the game. », une action de la Main Phase à
//! côté de `play_legend` (4.5) : une Legend qui imprime {Go Solo} peut être jouée des deux façons (FAQ A11, A24,
//! A279). Offerte pour chaque Legend du Legends area **face visible** (son mot-clef est connu : 3.4.1, ADR 0694 ;
//! appelée ce tour ou non, FAQ A8), prête ou dépensée (FAQ A9), dont le coût n'est pas nul (4.5.3) et se paie en
//! entier **la Legend elle-même comprise** (FAQ A10).
//!
//! <a id="sans-l-offre-entiere"></a>
//! **Pourquoi `go_solo` se juge sans l'offre entière de la Main Phase.** En PHP (`TurnOffer::offer()`), les candidats
//! de `GoSoloRules` sont les corps du Legends area (`Board::bodies()` : ni un Gear équipé), gardés quand `refusal()`
//! rend `null` ; une action absente de l'offre est jugée par la PREMIÈRE règle dont `kinds()` contient son genre,
//! `GoSoloRules` seule pour `go_solo`. Or `refusal()` refuse toute carte qui n'est pas au Legends area ou qui y est
//! un Gear équipé : `refusal()` rend `null` ⇔ l'action est un candidat non refusé ⇔ elle est dans l'offre ⇔ elle est
//! acceptée ; sinon le verdict est ce refus. Aucune autre règle n'y prend part.
//!
//! <a id="le-cout"></a>
//! **Le coût** (`GoSoloRules::cost()`, `PlayACard::legend()`) : le coût imprimé, plus ce que les lignes du RIVAL
//! ajoutent (`Persistents::useCost()` → `useMore()` : chaque ligne persistante ACTIVE contrôlée par l'autre siège
//! dont l'instruction est `use` du mot-clef `go_solo` — « Rivals must pay +2 €$ to use {Go Solo} », imprimée par Riot
//! Shield), puis changé par un effet à durée qui nomme la Legend et dont le nœud est une instruction `use` de ce
//! mot-clef (« A friendly Legend may use {Go Solo} for -2 €$ this turn », E8/2.23.3) — lus depuis la fiche 3.25
//! par [`crate::effect::persistent::use_cost`], conditions et porteur compris (`Persistents::active()`).

use std::collections::BTreeMap;
use std::sync::LazyLock;

use serde_json::Value;

use super::index;
use crate::cards::TRACKED;
use crate::effect::persistent::Question;
use crate::pay::Payment;
use crate::referee::NotPorted;
use crate::request::{ActionVerdict, LegalAction};

/// Le verdict de `go_solo` à la demande `main_phase` du siège `seat` (déjà vérifié : c'est le siège demandé).
pub(crate) fn judge(question: &Question, seat: i64, action: LegalAction) -> Result<ActionVerdict, NotPorted> {
    Ok(match refusal(question, seat, &action)? {
        Some(refused) => refused,
        None => ActionVerdict::accept(action),
    })
}

/// `GoSoloRules::refusal()`, ses refus dans l'ordre du PHP : l'arité, une carte qui n'est pas une Legend du Legends
/// area du siège (ou qui y est un Gear équipé), une Legend face cachée, une Legend qui n'imprime pas {Go Solo}, un
/// coût `null`, un coût qui ne se paie pas en entier. `Err` quand le coût pourrait être changé par une ligne du
/// rival ou un effet à durée, ou que le lecteur des cartes ne sait pas décrire la carte (le PHP lève) : « non porté »
/// plutôt qu'un verdict inventé.
pub(crate) fn refusal(
    question: &Question,
    seat: i64,
    action: &LegalAction,
) -> Result<Option<ActionVerdict>, NotPorted> {
    let state = question.state();
    let designates = action.designates();
    if designates.len() != 1 {
        // `Board::arity($action, 1)`.
        return Ok(Some(ActionVerdict::refuse(
            action.kind().rule(),
            format!(
                "`{}` designates 1 piece(s), not {}.",
                action.kind().as_str(),
                designates.len()
            ),
        )));
    }
    let owner = &state.seats[index(seat)];
    let wanted = &designates[0];
    let Some(legend) =
        super::call_rules::legend(&owner.zones.legends, wanted).filter(|card| card.equipped_to.is_none())
    else {
        return Ok(Some(ActionVerdict::refuse(
            "11.29.1",
            format!("{wanted} is not a Legend of the Legends area."),
        )));
    };
    if !legend.face_up {
        return Ok(Some(ActionVerdict::refuse(
            "5.7.4.1",
            format!("{wanted} is face down: its keywords are not known."),
        )));
    }
    if go_solo_line(&legend.card)?.is_none() {
        return Ok(Some(ActionVerdict::refuse(
            "11.29",
            format!("{wanted} has no {{Go Solo}}."),
        )));
    }
    let printed = super::play_rules::characteristics(&legend.card)?;
    let Some(printed_cost) = printed.cost else {
        return Ok(Some(ActionVerdict::refuse(
            "4.5.3",
            format!("{wanted} has a null cost: it cannot be played."),
        )));
    };
    let cost = cost(question, seat, wanted, printed_cost)?;

    Payment::new(question.book())
        .shortfall(owner, cost, wanted, None)
        .map_err(|why| NotPorted::new(format!("la Sell Tag d'une Legend que le lecteur refuse ({why})")))
}

/// `GoSoloRules::cost()` — [le coût](self#le-cout) : le coût imprimé `printed`, changé par ce que
/// `Persistents::useCost()` lit — portée depuis la fiche 3.25 par [`crate::effect::persistent::use_cost`] : chaque
/// ligne « Rivals must pay … to use {Go Solo} » qui s'applique du rival, puis les effets à durée `use` qui nomment
/// la Legend.
pub(super) fn cost(question: &Question, seat: i64, legend: &str, printed: i64) -> Result<i64, NotPorted> {
    crate::effect::persistent::use_cost(
        question,
        seat,
        crate::cards::ast::Keyword::GoSolo,
        printed,
        Some(legend),
    )
}

/// `GoSoloRules::printsGoSolo()` et `PlayACard::soloed()` lisent la même ligne : la ligne `keyword` de la carte dont
/// les mot-clefs portent `go_solo`, son index et la place du mot-clef dans les siens (`keywords.N`, contrat 1.10) —
/// `None` quand la carte ne l'imprime pas, `Err` quand l'export ne se lit pas ou que la carte y est absente.
pub(super) fn go_solo_line(slug: &str) -> Result<Option<(i64, i64)>, NotPorted> {
    match lines_read() {
        Ok(lines) => match lines.get(slug) {
            Some(line) => Ok(*line),
            None => Err(NotPorted::new(format!("la carte `{slug}`, absente du corpus suivi"))),
        },
        Err(why) => Err(NotPorted::new(why.clone())),
    }
}

/// Le relevé de [`go_solo_line`] : chaque slug de l'export suivi, sa ligne {Go Solo} — l'index de la ligne `keyword`
/// et la place du mot-clef dans les siens —, ou `None` quand la carte ne l'imprime pas.
pub(crate) type GoSoloLines = BTreeMap<String, Option<(i64, i64)>>;

/// Le relevé lu : celui de l'export suivi ; dans les tests, celui du cas de scénario que ce fil joue.
fn lines_read() -> &'static Result<GoSoloLines, String> {
    #[cfg(test)]
    if let Some(lines) = crate::scenarios::book::go_solo_lines() {
        return lines;
    }

    &GO_SOLO_LINES
}

/// Relevé une fois par processus (review 3.11) ; `Err` quand l'export suivi ne se lit pas.
static GO_SOLO_LINES: LazyLock<Result<GoSoloLines, String>> = LazyLock::new(|| go_solo_lines(TRACKED));

pub(crate) fn go_solo_lines(json: &str) -> Result<GoSoloLines, String> {
    let document: Value = serde_json::from_str(json)
        .map_err(|error| format!("le jeu quand l'export suivi des cartes ne se lit pas ({error})"))?;
    let mut found = BTreeMap::new();
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        let mut printed = None;
        for line in card["ast"]["lines"].as_array().into_iter().flatten() {
            if line["genre"] != "keyword" {
                continue;
            }
            if let Some(at) = line["keywords"]
                .as_array()
                .into_iter()
                .flatten()
                .position(|keyword| keyword == "go_solo")
            {
                printed = Some((line["index"].as_i64().unwrap_or_default(), at as i64));
                break;
            }
        }
        found.insert(slug.to_owned(), printed);
    }

    Ok(found)
}

#[cfg(test)]
mod tests {
    use super::go_solo_line;

    #[test]
    fn la_ligne_go_solo_est_celle_du_corpus() {
        // Royce : la ligne 0, le mot-clef en place 0. V: Street Kid : {Call} en ligne 0, {Go Solo} en ligne 1.
        assert_eq!(go_solo_line("royce-psycho-on-the-edge").unwrap(), Some((0, 0)));
        assert_eq!(go_solo_line("v-streetkid").unwrap(), Some((1, 0)));
        // Kerry n'imprime pas {Go Solo} ; une carte absente du corpus est « non portée ».
        assert_eq!(go_solo_line("kerry-eurodyne-axe-attitude-audience").unwrap(), None);
        assert!(go_solo_line("zz-absente").is_err());
    }
}
