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
//! mot-clef (« A friendly Legend may use {Go Solo} for -2 €$ this turn », E8/2.23.3). Ce port ne lit ni
//! `Persistents` (la condition d'une ligne, le registre d'exécution : fiche 3.25) ni les nœuds des effets à durée :
//! il rend « non porté » dès qu'une de ces lectures POURRAIT changer le coût — une copie relevée face visible au
//! terrain ou au Legends area du RIVAL (un sur-ensemble de ce que `Persistents::active()` retient : un Gear lâche ou
//! équipé à une carte face cachée n'y est pas actif, `holder()`), ou un effet à durée qui nomme la Legend dont le
//! nœud n'est pas un mot-clef (`keywords.N`, que `useCost()` ne lit jamais comme une instruction). Il ne sert
//! jamais un coût faux.

use std::collections::{BTreeMap, BTreeSet};
use std::sync::LazyLock;

use serde_json::Value;

use super::index;
use crate::cards::TRACKED;
use crate::pay::Payment;
use crate::referee::NotPorted;
use crate::request::{ActionVerdict, LegalAction};
use crate::state::GameState;

/// Les cartes du corpus qui impriment une ligne persistante dont une instruction `use` porte le mot-clef `go_solo`
/// (« Rivals must pay +2 €$ to use {Go Solo} ») : relevées une fois dans l'export suivi, comme le fait
/// `call_rules.rs` pour « Call a Legend for free ».
static GO_SOLO_TOLLS: LazyLock<BTreeSet<String>> = LazyLock::new(|| go_solo_tolls(TRACKED));

/// Le verdict de `go_solo` à la demande `main_phase` du siège `seat` (déjà vérifié : c'est le siège demandé).
pub(crate) fn judge(state: &GameState, seat: i64, action: LegalAction) -> Result<ActionVerdict, NotPorted> {
    Ok(match refusal(state, seat, &action)? {
        Some(refused) => refused,
        None => ActionVerdict::accept(action),
    })
}

/// `GoSoloRules::refusal()`, ses refus dans l'ordre du PHP : l'arité, une carte qui n'est pas une Legend du Legends
/// area du siège (ou qui y est un Gear équipé), une Legend face cachée, une Legend qui n'imprime pas {Go Solo}, un
/// coût `null`, un coût qui ne se paie pas en entier. `Err` quand le coût pourrait être changé par une ligne du
/// rival ou un effet à durée, ou que le lecteur des cartes ne sait pas décrire la carte (le PHP lève) : « non porté »
/// plutôt qu'un verdict inventé.
pub(crate) fn refusal(state: &GameState, seat: i64, action: &LegalAction) -> Result<Option<ActionVerdict>, NotPorted> {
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
    let cost = cost(state, seat, wanted, printed_cost)?;

    Payment::new(super::play_rules::book()?)
        .shortfall(owner, cost, wanted, None)
        .map_err(|why| NotPorted::new(format!("la Sell Tag d'une Legend que le lecteur refuse ({why})")))
}

/// `GoSoloRules::cost()` — [le coût](self#le-cout) : le coût imprimé `printed`, ou « non porté » quand une ligne du
/// rival ou un effet à durée POURRAIT le changer.
pub(super) fn cost(state: &GameState, seat: i64, legend: &str, printed: i64) -> Result<i64, NotPorted> {
    // `Persistents::useMore()` : chaque ligne active du RIVAL. Lu sur les zones du siège adverse seul : une ligne
    // contrôlée par le siège qui paie ne compte pas (`$seat !== $active->controller`).
    let rival = &state.seats[index(1 - seat)];
    let tolling = rival
        .zones
        .field
        .iter()
        .chain(&rival.zones.legends)
        .find(|card| card.face_up && GO_SOLO_TOLLS.contains(&card.card));
    if let Some(card) = tolling {
        return Err(NotPorted::new(format!(
            "le coût de `{legend}`, majoré par « Rivals must pay … to use {{Go Solo}} » de `{}` (`Persistents::useCost()`, fiche 3.25)",
            card.card
        )));
    }
    // `Persistents::useCost()` pour la Legend : un effet à durée qui la nomme, son nœud une instruction `use` du
    // mot-clef. Un nœud `keywords.N` n'est jamais une instruction (`lastingNode()` le rend `null`) : seul un autre
    // nœud rend « non porté ».
    if let Some(lasting) = state
        .effects
        .lasting
        .iter()
        .find(|lasting| lasting.cards.iter().any(|card| card == legend) && !lasting.at.starts_with("keywords."))
    {
        return Err(NotPorted::new(format!(
            "le coût de `{legend}`, changé par l'effet à durée de `{}` en `{}` (`Persistents::useCost()`, fiche 3.25)",
            lasting.source.card, lasting.at
        )));
    }

    Ok(printed)
}

/// `GoSoloRules::printsGoSolo()` et `PlayACard::soloed()` lisent la même ligne : la ligne `keyword` de la carte dont
/// les mot-clefs portent `go_solo`, son index et la place du mot-clef dans les siens (`keywords.N`, contrat 1.10) —
/// `None` quand la carte ne l'imprime pas, `Err` quand l'export ne se lit pas ou que la carte y est absente.
pub(super) fn go_solo_line(slug: &str) -> Result<Option<(i64, i64)>, NotPorted> {
    match &*GO_SOLO_LINES {
        Ok(lines) => match lines.get(slug) {
            Some(line) => Ok(*line),
            None => Err(NotPorted::new(format!("la carte `{slug}`, absente du corpus suivi"))),
        },
        Err(why) => Err(NotPorted::new(why.clone())),
    }
}

/// Le relevé de [`go_solo_line`] : chaque slug de l'export suivi, sa ligne {Go Solo} — l'index de la ligne `keyword`
/// et la place du mot-clef dans les siens —, ou `None` quand la carte ne l'imprime pas.
type GoSoloLines = BTreeMap<String, Option<(i64, i64)>>;

/// Relevé une fois par processus, comme `GO_SOLO_TOLLS` (review 3.11) ; `Err` quand l'export suivi ne se lit pas.
static GO_SOLO_LINES: LazyLock<Result<GoSoloLines, String>> = LazyLock::new(|| go_solo_lines(TRACKED));

fn go_solo_lines(json: &str) -> Result<GoSoloLines, String> {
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

/// Relève les cartes de l'export qui impriment une ligne persistante dont une instruction `use` porte le mot-clef
/// `go_solo` — un sur-ensemble de ce que `Persistents::useMore()` retient (qui exige encore la ligne exécutée, sa
/// condition tenue et un porteur actif).
fn go_solo_tolls(json: &str) -> BTreeSet<String> {
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    let mut found = BTreeSet::new();
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        let persistent = card["ast"]["lines"]
            .as_array()
            .into_iter()
            .flatten()
            .filter(|line| line["genre"] == "persistent");
        let tolls = persistent
            .flat_map(|line| line["ability"]["effects"].as_array().into_iter().flatten())
            .any(|effect| effect["verb"] == "use" && effect["keyword"] == "go_solo");
        if tolls {
            found.insert(slug.to_owned());
        }
    }

    found
}

#[cfg(test)]
mod tests {
    use super::{GO_SOLO_TOLLS, go_solo_line};

    #[test]
    fn seul_riot_shield_fait_payer_plus_cher_le_go_solo_du_rival() {
        assert_eq!(
            GO_SOLO_TOLLS.iter().map(String::as_str).collect::<Vec<_>>(),
            ["riot-shield"]
        );
    }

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
