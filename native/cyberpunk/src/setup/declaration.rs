//! La déclaration d'une partie SANS graine (une partie de fixture, ADR 0665), lue pour ce que la mise en place en tire :
//! ses jets de d20 (fiche 3.1), l'ordre de ses piles après leurs mélanges et après chaque mulligan (fiche 3.2).
//!
//! Trois classes PHP sont portées ici, dans l'ordre où le PHP les enchaîne :
//!
//! - `Declared\Declaration::fromArray()` — la FORME : les six clefs, une liste par siège pour `decks`, `legends`,
//!   `mulligans`, `answers` et `gigs`, les jets de `rolls` ; chaque refus porte le message de `DeclarationRefused` ;
//! - `Declared\DeclaredTops` — chaque ordre lu contre l'ORIGINE de la partie : une entrée devient l'identité d'une
//!   carte de la pile (`s0-m12`), ou la déclaration est refusée ;
//! - `Declared\DeclaredSetupDraws` — la traduction en RANGS, source par source : deux rangs par jet pour celle de qui
//!   choisit ; pour chaque siège deux mélanges et un mulligan, chacun un [`PileOrder`] qui reconnaît sa pile par ses
//!   cartes (`Declared\PileOrder`).
//!
//! <a id="l-origine"></a>
//! **L'origine se relit de l'état reçu, pendant la mise en place seulement.** En PHP, `DeclaredTops` reçoit l'état de
//! `GameOrigin::of()` ; le service ne reçoit que l'état courant. Les identités des cartes sont stables et numérotées
//! dans l'ordre de la liste (`GameOrigin`, ancre `identites` : `s{siège}-m01` … `s{siège}-m50`, `s{siège}-l1` … `l3`)
//! et, au tour 0, chaque carte est dans une zone de son siège (main, deck, Legends) : l'ordre de la liste est celui des
//! identités triées. Pendant un tour, une carte peut n'être dans aucune zone (un Program en cours de résolution) ; les
//! ordres des piles n'y servent plus, et ne sont donc ni relus ni jugés : une déclaration dont un ordre serait faux est
//! refusée (`400`) sur un état du tour 0, pas sur un état du tour (en PHP, refusée à la composition de la partie).

use std::sync::Arc;

use serde_json::{Map, Value};

use crate::chance::{ChanceError, Declared, Draw, DrawList, GigRolls};
use crate::state::{CardInstance, GameState};

/// Les clefs de `Declaration::KEYS`, dans leur ordre.
const KEYS: [&str; 6] = ["rolls", "decks", "legends", "mulligans", "answers", "gigs"];

/// Les mélanges d'un siège avant sa main de départ — son deck (7.6.1), ses Legends (7.7.1) ; après eux, un mulligan au
/// plus (7.9.2).
pub(crate) const SETUP_SHUFFLES: usize = 2;

/// `Declared\DeclaredPile` : ce qu'un ordre déclaré fixe. La valeur est la clef de la déclaration qui le porte.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
enum DeclaredPile {
    /// 7.6.1 : le deck principal, mélangé avant la partie.
    Deck,
    /// 7.7.1 : les trois Legends, mélangées de la même façon.
    Legends,
    /// 7.9.3.2 : le deck de nouveau, la main de départ rendue dedans.
    Mulligan,
}

impl DeclaredPile {
    /// `DeclaredPile::cases()`, dans l'ordre de l'`enum` PHP.
    const ALL: [DeclaredPile; 3] = [DeclaredPile::Deck, DeclaredPile::Legends, DeclaredPile::Mulligan];

    fn key(self) -> &'static str {
        match self {
            DeclaredPile::Deck => "decks",
            DeclaredPile::Legends => "legends",
            DeclaredPile::Mulligan => "mulligans",
        }
    }

    /// `zone()` : la zone dont la pile ordonne les cartes — un mulligan réordonne le deck principal.
    fn zone(self) -> Zone {
        match self {
            DeclaredPile::Legends => Zone::Legends,
            _ => Zone::Deck,
        }
    }

    /// `label()`, et `ucfirst(label())` quand `capital` : la phrase commence alors par une majuscule.
    fn label(self, seat: usize, capital: bool) -> String {
        let label = match self {
            DeclaredPile::Deck => format!("the main deck of seat {seat}"),
            DeclaredPile::Legends => format!("the Legends of seat {seat}"),
            DeclaredPile::Mulligan => format!("the main deck of seat {seat} after its mulligan"),
        };
        if capital { format!("T{}", &label[1..]) } else { label }
    }
}

/// Les deux zones qu'une déclaration ordonne, dans l'ordre où `PileOrder::pileOf()` les cherche.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
enum Zone {
    Deck,
    Legends,
}

/// Une carte de l'origine telle qu'une déclaration la lit : son identité et sa clef de carte (son slug).
#[derive(Debug, Clone, PartialEq, Eq)]
struct OriginCard {
    id: String,
    card: String,
}

/// `DeclaredTops` résolu : pour chaque zone (deck, Legends) et chaque siège, la pile dans l'ordre de la liste ; pour
/// chaque `DeclaredPile` et chaque siège, les identités déclarées au sommet.
#[derive(Debug, PartialEq, Eq)]
struct Tops {
    /// `[zone][siège]`, zone 0 le deck, 1 les Legends.
    lists: [[Vec<OriginCard>; 2]; 2],
    /// `[pile][siège]`, dans l'ordre de `DeclaredPile::ALL`.
    tops: [[Vec<String>; 2]; 3],
}

impl Tops {
    fn list(&self, zone: Zone, seat: usize) -> &[OriginCard] {
        &self.lists[zone as usize][seat]
    }

    fn top(&self, pile: DeclaredPile, seat: usize) -> &[String] {
        &self.tops[pile as usize][seat]
    }
}

/// `Declared\PileOrder` : un ordre déclaré qui reconnaît sa pile par ce qui est mélangé. Seule la PHASE est donnée
/// (les mélanges de 7.6 et 7.7.1, ou celui d'un mulligan), parce que le même deck est mélangé dans les deux ; le siège
/// et la zone se lisent dans la première carte mélangée.
///
/// Les deux phases partagent le même `Tops` (un `Arc` : un pointeur partagé, sans copie — l'équivalent d'un objet PHP
/// passé à deux constructeurs).
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct PileOrder {
    tops: Arc<Tops>,
    mulligan: bool,
}

impl PileOrder {
    /// `positions($items, $rank)` : pour chaque place du nouvel ordre, l'indice dans `ids` de la carte qui y va — le
    /// sommet déclaré, puis chaque autre carte de la pile dans l'ordre de la liste. `DeclaredChance` vérifie ensuite que
    /// c'est une permutation de ce qui est mélangé.
    pub fn positions(&self, ids: &[&str], draw: Draw) -> Result<Vec<i64>, ChanceError> {
        let (zone, seat) = self.pile_of(ids, draw)?;
        let pile = match (zone, self.mulligan) {
            (Zone::Legends, _) => DeclaredPile::Legends,
            (Zone::Deck, true) => DeclaredPile::Mulligan,
            (Zone::Deck, false) => DeclaredPile::Deck,
        };
        let top = self.tops.top(pile, seat);
        // `[...$top, ...array_values(array_diff($list, $top))]`
        let rest = self
            .tops
            .list(zone, seat)
            .iter()
            .map(|card| card.id.as_str())
            .filter(|id| !top.iter().any(|named| named == id));
        let order = top.iter().map(String::as_str).chain(rest);

        order
            .map(|id| {
                // `array_flip($ids)[$id]` : la position de cette identité dans ce qui est mélangé.
                ids.iter()
                    .position(|shuffled| *shuffled == id)
                    .map(|index| index as i64)
                    .ok_or_else(|| {
                        ChanceError::refused(
                            draw,
                            format!(
                                "{} declares \"{id}\", which is not in the pile shuffled.",
                                pile.label(seat, true)
                            ),
                        )
                    })
            })
            .collect()
    }

    /// `pileOf()` : la zone et le siège de l'origine dont la première carte mélangée fait partie.
    fn pile_of(&self, ids: &[&str], draw: Draw) -> Result<(Zone, usize), ChanceError> {
        let first = ids.first();
        for zone in [Zone::Deck, Zone::Legends] {
            for seat in [0, 1] {
                if self
                    .tops
                    .list(zone, seat)
                    .iter()
                    .any(|card| Some(&card.id.as_str()) == first)
                {
                    return Ok((zone, seat));
                }
            }
        }

        Err(ChanceError::refused(
            draw,
            "the cards shuffled are no pile a declaration orders.".to_owned(),
        ))
    }
}

/// La déclaration lue (`Declaration::fromArray()`), résolue contre l'origine relue de `state` (`DeclaredTops`) et
/// traduite en rangs (`DeclaredSetupDraws`) : `Ok` la liste des tirages déclarés de la mise en place, `Err` le message
/// de `DeclarationRefused`.
///
/// La liste rendue porte, source par source et rang par rang, les jets (deux entiers par jet), puis pour chaque siège ses
/// deux mélanges (un [`PileOrder`] de la mise en place) et son mulligan (un [`PileOrder`] de mulligan) ; au-delà, rien
/// n'est déclaré. Les jets du tour
/// (`gigs`, lus par `DeclaredGigRolls` à l'état et non au rang) sont vérifiés ici et rendus par [`declared_gig_rolls`]
/// (fiche 3.4) : sur un état du tour, la liste rendue est vide.
pub fn declared_draws(declaration: &Map<String, Value>, state: &GameState) -> Result<DrawList, String> {
    let (orders, throws) = shape(declaration)?;

    // `DeclaredSetupDraws::at()` : un tirage du tour (l'état au tour 1 ou plus) est une Roll In, lue à l'état et non au
    // rang ([`declared_gig_rolls`], fiche 3.4) ; aucun rang n'y est déclaré ici. L'origine n'est relue que pendant la mise
    // en place (voir [l'origine](self#l-origine)).
    if state.turn > 0 {
        return Ok(DrawList::default());
    }
    let tops = Arc::new(resolve_tops(&orders, state)?);
    let setup = PileOrder {
        tops: Arc::clone(&tops),
        mulligan: false,
    };
    let mulligan = PileOrder { tops, mulligan: true };
    let mut deck = vec![Declared::Pile(setup); SETUP_SHUFFLES];
    deck.push(Declared::Pile(mulligan));

    Ok(DrawList {
        chooser: throws.into_iter().flatten().map(Declared::Int).collect(),
        decks: [deck.clone(), deck],
    })
}

/// `Declaration::fromArray()` seul : la FORME d'une déclaration, jugée avant qu'aucune origine n'existe (fiche E12/2.1).
pub fn check_declaration(declaration: &Map<String, Value>) -> Result<(), String> {
    shape(declaration).map(|_| ())
}

/// `DeclaredAnswers::at()` : la réponse que `seat` (0 ou 1) donne au rang `rank` des siennes, `None` au-delà de ce qui est
/// déclaré (fiche E12/2.2).
pub fn declared_answer(declaration: &Map<String, Value>, seat: i64, rank: u64) -> Result<Option<String>, String> {
    let [zero, one] = per_seat(declaration, "answers")?;
    let answers = if seat == 0 { zero } else { one };

    Ok(usize::try_from(rank)
        .ok()
        .and_then(|rank| answers.into_iter().nth(rank)))
}

/// Les trois ordres, dans l'ordre de `DeclaredPile::ALL`, et les jets de 7.5.1 d'une déclaration dont la forme est juste.
type Shape = (Vec<[Vec<String>; 2]>, Vec<[i64; 2]>);

fn shape(declaration: &Map<String, Value>) -> Result<Shape, String> {
    let unknown: Vec<&str> = declaration
        .keys()
        .map(String::as_str)
        .filter(|key| !KEYS.contains(key))
        .collect();
    if !unknown.is_empty() {
        return Err(refused(
            &unknown.join(", "),
            &format!("a declaration has the keys {} and nothing else.", KEYS.join(", ")),
        ));
    }
    // L'ordre des lectures est celui du PHP : les trois ordres, puis les jets, les réponses, les Gigs.
    let mut orders = Vec::with_capacity(DeclaredPile::ALL.len());
    for pile in DeclaredPile::ALL {
        orders.push(per_seat(declaration, pile.key())?);
    }
    let throws = rolls(declaration.get("rolls"))?;
    per_seat(declaration, "answers")?;
    gigs(declaration.get("gigs"))?;

    Ok((orders, throws))
}

/// `new DeclaredTops($declaration, $origin)` : chaque ordre, pile par pile puis siège par siège, résolu contre l'origine.
fn resolve_tops(orders: &[[Vec<String>; 2]], state: &GameState) -> Result<Tops, String> {
    let lists = [
        [origin(state, 0, 'm'), origin(state, 1, 'm')],
        [origin(state, 0, 'l'), origin(state, 1, 'l')],
    ];
    let mut tops: [[Vec<String>; 2]; 3] = Default::default();
    for (index, pile) in DeclaredPile::ALL.into_iter().enumerate() {
        for seat in [0, 1] {
            let cards = &lists[pile.zone() as usize][seat];
            tops[index][seat] = resolve(pile, seat, &orders[index][seat], cards)?;
        }
    }

    Ok(Tops { lists, tops })
}

/// La pile `s{siège}-{m|l}…` de l'origine, relue de l'état ([l'origine](self#l-origine)) : chaque carte de chaque zone
/// des deux sièges dont l'identité a ce préfixe, triées par identité.
fn origin(state: &GameState, seat: usize, pile: char) -> Vec<OriginCard> {
    let prefix = format!("s{seat}-{pile}");
    let mut cards: Vec<OriginCard> = state
        .seats
        .iter()
        .flat_map(|seat| {
            let zones = &seat.zones;
            [
                &zones.hand,
                &zones.deck,
                &zones.field,
                &zones.legends,
                &zones.eddies,
                &zones.trash,
                &zones.removed,
            ]
        })
        .flat_map(|zone: &Vec<CardInstance>| zone.iter())
        .filter(|card| card.id.starts_with(&prefix))
        .map(|card| OriginCard {
            id: card.id.clone(),
            card: card.card.slug().to_owned(),
        })
        .collect();
    cards.sort_by(|a, b| a.id.cmp(&b.id));

    cards
}

/// `DeclaredTops::resolve()` : les identités nommées d'abord (une identité d'une autre pile est refusée), un nom deux
/// fois refusé, puis chaque clef de carte prend la première copie de la liste qu'aucune entrée n'a nommée.
fn resolve(pile: DeclaredPile, seat: usize, entries: &[String], cards: &[OriginCard]) -> Result<Vec<String>, String> {
    let place = format!("{}.{seat}", pile.key());
    let mut named: Vec<Option<String>> = vec![None; entries.len()];
    for (index, entry) in entries.iter().enumerate() {
        if cards.iter().any(|card| &card.id == entry) {
            named[index] = Some(entry.clone());
        } else if looks_like_identity(entry) {
            return Err(refused(
                &place,
                &format!("\"{entry}\" is not a card of {}.", pile.label(seat, false)),
            ));
        }
    }
    refuse_twice(&place, &named)?;
    for (index, entry) in entries.iter().enumerate() {
        if named[index].is_none() {
            named[index] = Some(first_copy(&place, pile, seat, entry, cards, &named)?);
        }
    }

    Ok(named.into_iter().flatten().collect())
}

/// `preg_match('/^s\d-[ml]\d+$/', $entry)` : la forme d'une identité de l'origine.
fn looks_like_identity(entry: &str) -> bool {
    let bytes = entry.as_bytes();
    bytes.len() >= 5
        && bytes[0] == b's'
        && bytes[1].is_ascii_digit()
        && bytes[2] == b'-'
        && matches!(bytes[3], b'm' | b'l')
        && bytes[4..].iter().all(u8::is_ascii_digit)
}

/// `refuseTwice()` : `array_count_values()` compte dans l'ordre de première apparition.
fn refuse_twice(place: &str, named: &[Option<String>]) -> Result<(), String> {
    let identities: Vec<&String> = named.iter().flatten().collect();
    for (index, identity) in identities.iter().enumerate() {
        if identities[..index].contains(identity) {
            continue;
        }
        let times = identities.iter().filter(|other| *other == identity).count();
        if times > 1 {
            return Err(refused(place, &format!("\"{identity}\" is named {times} times.")));
        }
    }

    Ok(())
}

/// `firstCopy()` : la première copie de la carte `key` que rien n'a encore nommée.
fn first_copy(
    place: &str,
    pile: DeclaredPile,
    seat: usize,
    key: &str,
    cards: &[OriginCard],
    named: &[Option<String>],
) -> Result<String, String> {
    let copies: Vec<&OriginCard> = cards.iter().filter(|card| card.card == key).collect();
    if copies.is_empty() {
        return Err(refused(
            place,
            &format!("{} has no card \"{key}\".", pile.label(seat, true)),
        ));
    }
    let taken = |id: &str| named.iter().flatten().any(|named| named == id);
    if let Some(copy) = copies.iter().find(|copy| !taken(&copy.id)) {
        return Ok(copy.id.clone());
    }

    Err(refused(
        place,
        &format!(
            "it names \"{key}\" more times than {} holds copies of it ({}).",
            pile.label(seat, false),
            copies.len()
        ),
    ))
}

/// `Declaration::perSeat()` : `[liste du siège 0, liste du siège 1]`, une clef absente ou `null` valant `[]`.
///
/// Un `array` PHP relu d'un JSON est une liste (`[…]`) ou un objet dont les clefs sont des entiers (`{"0": …}`) ; les
/// deux sont acceptés, avec les clefs `0` et `1` seulement.
fn per_seat(declaration: &Map<String, Value>, key: &str) -> Result<[Vec<String>; 2], String> {
    let [zero, one] = seats(declaration.get(key), key)?;

    Ok([strings(zero, &format!("{key}.0"))?, strings(one, &format!("{key}.1"))?])
}

/// Les deux entrées par siège d'une clef par siège, `None` pour une entrée absente ou `null` ; le message de refus de
/// `perSeat()` et de `gigs()`.
fn seats<'a>(value: Option<&'a Value>, key: &str) -> Result<[Option<&'a Value>; 2], String> {
    let wrong = || refused(key, "a list per seat, seat 0 then seat 1, is expected.");
    let present = |value: Option<&'a Value>| value.filter(|value| !value.is_null());
    match value {
        None | Some(Value::Null) => Ok([None, None]),
        Some(Value::Array(list)) if list.len() <= 2 => Ok([present(list.first()), present(list.get(1))]),
        Some(Value::Object(object)) if object.keys().all(|key| key == "0" || key == "1") => {
            Ok([present(object.get("0")), present(object.get("1"))])
        }
        _ => Err(wrong()),
    }
}

/// `Declaration::strings()` : une liste de chaînes non vides. Un objet vide (`{}`, un `array` vide en PHP) est une
/// liste vide ; tout autre objet est refusé, même aux clefs `"0"`, `"1"`… qu'`array_is_list()` accepterait (le PHP
/// n'envoie que des listes : `Declaration::toArray()`).
fn strings(value: Option<&Value>, place: &str) -> Result<Vec<String>, String> {
    let entries = match value {
        None => return Ok(Vec::new()),
        Some(Value::Object(object)) if object.is_empty() => return Ok(Vec::new()),
        Some(Value::Array(entries)) => entries,
        Some(_) => return Err(refused(place, "a list of identifiers is expected.")),
    };
    entries
        .iter()
        .map(|entry| match entry.as_str() {
            Some(text) if !text.is_empty() => Ok(text.to_owned()),
            _ => Err(refused(place, "every entry is a non-empty string.")),
        })
        .collect()
}

/// `Declaration::gigs()` : par siège, les valeurs de ses Roll In, chacune de 1 à 20 (8.6.5.2, 6.3.3), vérifiées puis
/// rendues ; leur lecture est celle de `DeclaredGigRolls` ([`GigRolls`], fiche 3.4). Un siège absent ou `{}` n'en
/// déclare aucune.
fn gigs(value: Option<&Value>) -> Result<GigRolls, String> {
    let [zero, one] = seats(value, "gigs")?;
    let mut rolls = GigRolls::default();
    for (seat, values) in [zero, one].into_iter().enumerate() {
        let place = format!("gigs.{seat}");
        let values = match values {
            None => continue,
            Some(Value::Object(object)) if object.is_empty() => continue,
            Some(Value::Array(values)) => values,
            Some(_) => return Err(refused(&place, "a list of values is expected.")),
        };
        let read: Option<Vec<i64>> = values
            .iter()
            .map(|roll| roll.as_i64().filter(|roll| (1..=20).contains(roll)))
            .collect();
        let Some(read) = read else {
            return Err(refused(&place, "a Gig shows a value from 1 to 20 (6.3.3)."));
        };
        rolls.0[seat] = read;
    }

    Ok(rolls)
}

/// Les jets du tour d'une déclaration (`gigs`) — à lire APRÈS [`declared_draws`], qui refuse une déclaration fausse
/// avec le message du premier défaut que le PHP lirait.
pub fn declared_gig_rolls(declaration: &Map<String, Value>) -> Result<GigRolls, String> {
    gigs(declaration.get("gigs"))
}

/// `Declaration::rolls()` — 7.5.1, ADR 0670 : un jet au moins, chaque d20 dans [1, 20], chaque jet sauf le dernier une
/// égalité, le dernier non.
fn rolls(value: Option<&Value>) -> Result<Vec<[i64; 2]>, String> {
    let throws = match value {
        Some(Value::Array(throws)) if !throws.is_empty() => throws,
        _ => {
            return Err(refused(
                "rolls",
                "a list of one throw or more is required (7.5.1, ADR 0670).",
            ));
        }
    };
    let mut read = Vec::with_capacity(throws.len());
    for (index, throw) in throws.iter().enumerate() {
        let pair = match throw.as_array().map(Vec::as_slice) {
            Some([zero, one]) => [zero.as_i64(), one.as_i64()],
            _ => [None, None],
        };
        let [Some(zero), Some(one)] = pair else {
            return Err(not_a_throw(index));
        };
        if zero.min(one) < 1 || zero.max(one) > 20 {
            return Err(not_a_throw(index));
        }
        let last = index == throws.len() - 1;
        if last == (zero == one) {
            let why = if last {
                "the last throw is a tie: nobody would choose, and a tie is thrown again (ADR 0670)."
            } else {
                "only a tie is thrown again: this throw already names the seat that chooses (ADR 0670)."
            };
            return Err(refused(&format!("rolls.{index}"), why));
        }
        read.push([zero, one]);
    }

    Ok(read)
}

fn not_a_throw(index: usize) -> String {
    refused(&format!("rolls.{index}"), "a throw is two d20, [seat 0, seat 1].")
}

/// `new DeclarationRefused($where, $why)`.
fn refused(place: &str, why: &str) -> String {
    format!("Declaration refused at \"{place}\": {why}")
}

#[cfg(test)]
mod tests {
    use serde_json::json;

    use super::*;
    use crate::chance::Source;
    use crate::state::{CURRENT, read};

    /// L'origine de la fixture `cyberpunk-setup` (l'état suivi de la fiche 3.1, ses jets faits : l'origine se relit
    /// de n'importe quel état de la mise en place).
    fn origin() -> GameState {
        read(
            CURRENT,
            include_str!("../../tests/states/setup-first-or-second.json").trim_end(),
        )
        .unwrap()
    }

    fn read_with(declaration: Value) -> Result<DrawList, String> {
        declared_draws(declaration.as_object().unwrap(), &origin())
    }

    fn at(rank: u64) -> Draw {
        Draw {
            seed: None,
            source: Source::Deck(0),
            rank,
        }
    }

    fn order(draws: &DrawList, rank: usize) -> &PileOrder {
        match &draws.decks[0][rank] {
            Declared::Pile(order) => order,
            other => panic!("{other:?}"),
        }
    }

    fn deck() -> Vec<String> {
        (1..=40).map(|number| format!("s0-m{number:02}")).collect()
    }

    #[test]
    fn deux_rangs_par_jet_et_par_siege_deux_melanges_puis_un_mulligan() {
        let draws = read_with(json!({ "rolls": [[7, 7], [9, 14]], "answers": [[], []] })).unwrap();

        assert_eq!(draws.decks.each_ref().map(Vec::len), [3, 3]);
        assert_eq!(
            draws.chooser,
            [Declared::Int(7), Declared::Int(7), Declared::Int(9), Declared::Int(14)]
        );
        assert!(!order(&draws, 1).mulligan);
        assert!(order(&draws, 2).mulligan);
    }

    #[test]
    fn un_ordre_met_son_sommet_puis_le_reste_dans_l_ordre_de_la_liste() {
        let draws = read_with(json!({
            "rolls": [[3, 4]],
            "decks": [["corpo-security", "s0-m01"], []],
            "legends": [["s0-l3"], []],
            "mulligans": [["maxtac-av"], []]
        }))
        .unwrap();
        let deck = deck();
        let ids: Vec<&str> = deck.iter().map(String::as_str).collect();
        // `corpo-security` prend la première copie que l'identité `s0-m01` n'a pas nommée : `s0-m02`.
        assert_eq!(order(&draws, 0).positions(&ids, at(0)).unwrap()[..4], [1, 0, 2, 3]);
        assert_eq!(
            order(&draws, 1).positions(&["s0-l1", "s0-l2", "s0-l3"], at(1)),
            Ok(vec![2, 0, 1])
        );
        // Le mulligan : `maxtac-av` est `s0-m09`, quel que soit l'ordre de ce qui est mélangé.
        let mut shuffled = ids.clone();
        shuffled.reverse();
        assert_eq!(order(&draws, 2).positions(&shuffled, at(2)).unwrap()[..2], [31, 39]);
        assert_eq!(
            order(&draws, 2).positions(&["z"], at(2)).unwrap_err().to_string(),
            "Draw 2 of deck0: the cards shuffled are no pile a declaration orders."
        );
        assert_eq!(
            order(&draws, 0).positions(&ids[..39], at(0)).unwrap_err().to_string(),
            "Draw 0 of deck0: The main deck of seat 0 declares \"s0-m40\", which is not in the pile shuffled."
        );
    }

    #[test]
    fn les_refus_de_declaration_sont_ceux_du_php() {
        let cases = [
            (
                json!({ "dice": [] }),
                "Declaration refused at \"dice\": a declaration has the keys rolls, decks, legends, mulligans, answers, gigs and nothing else.",
            ),
            (
                json!({ "rolls": [] }),
                "Declaration refused at \"rolls\": a list of one throw or more is required (7.5.1, ADR 0670).",
            ),
            (
                json!({ "rolls": [[0, 3]] }),
                "Declaration refused at \"rolls.0\": a throw is two d20, [seat 0, seat 1].",
            ),
            (
                json!({ "rolls": [[3, 3]] }),
                "Declaration refused at \"rolls.0\": the last throw is a tie: nobody would choose, and a tie is thrown again (ADR 0670).",
            ),
            (
                json!({ "rolls": [[3, 4], [5, 6]] }),
                "Declaration refused at \"rolls.0\": only a tie is thrown again: this throw already names the seat that chooses (ADR 0670).",
            ),
            (
                json!({ "rolls": [[3, 4]], "decks": [[], [], []] }),
                "Declaration refused at \"decks\": a list per seat, seat 0 then seat 1, is expected.",
            ),
            (
                json!({ "rolls": [[3, 4]], "answers": [[""], []] }),
                "Declaration refused at \"answers.0\": every entry is a non-empty string.",
            ),
            (
                json!({ "rolls": [[3, 4]], "legends": ["s0-l1"] }),
                "Declaration refused at \"legends.0\": a list of identifiers is expected.",
            ),
            (
                json!({ "rolls": [[3, 4]], "gigs": [[21], []] }),
                "Declaration refused at \"gigs.0\": a Gig shows a value from 1 to 20 (6.3.3).",
            ),
            (
                json!({ "rolls": [[3, 4]], "decks": [["s0-l1"], []] }),
                "Declaration refused at \"decks.0\": \"s0-l1\" is not a card of the main deck of seat 0.",
            ),
            (
                json!({ "rolls": [[3, 4]], "decks": [["take-control", "take-control", "take-control"], []] }),
                "Declaration refused at \"decks.0\": it names \"take-control\" more times than the main deck of seat 0 holds copies of it (2).",
            ),
            (
                json!({ "rolls": [[3, 4]], "mulligans": [["s0-m02", "s0-m02"], []] }),
                "Declaration refused at \"mulligans.0\": \"s0-m02\" is named 2 times.",
            ),
            (
                json!({ "rolls": [[3, 4]], "legends": [["z"], []] }),
                "Declaration refused at \"legends.0\": The Legends of seat 0 has no card \"z\".",
            ),
        ];
        for (declaration, message) in cases {
            assert_eq!(read_with(declaration), Err(message.to_owned()));
        }
    }
}
