//! `Effect\Persistent\Persistents` et `Standing` — le lecteur des effets persistants (cyberpunk E8/2.20, 10.22) :
//! ce qui s'applique MAINTENANT, relu de l'état à chaque lecture, jamais stocké. Ses consommateurs lui demandent,
//! jamais au CardAst directement : la power ([`super::power`], par `Card\CurrentPower`), les gestes du tour
//! ([`super::gestures`]), le coût d'utilisation d'un mot-clef (`Persistents::useCost()`), les mots-clefs
//! (`Persistents::hasKeyword()`, `soloed()`) et la ligne héritée non exécutée (`inheritsUnexecuted()`).
//!
//! **Où une ligne est active (10.22.3)** — le règlement ne liste pas les zones, on lit :
//!
//! - la ligne d'une Unit : au terrain (5.6.2.2), jamais en main, deck ou trash (FAQ A171) ;
//! - la ligne d'une Legend : au terrain ou face visible du Legends area (FAQ A233) ; une Legend face cachée
//!   n'a aucune ligne (3.4.1) ;
//! - la ligne HÉRITÉE d'un Gear (`bearer: equipped_card`, 3.18.3, 4.11.3) : tant que le Gear est équipé à une
//!   carte du terrain ou du Legends area, lue comme imprimée sur cette carte — elle suit le porteur et le quitte
//!   avec le Gear ; une ligne du Gear lui-même (`bearer: gear`) est un changement de coût, lu de la main
//!   (`ProgramCost`, [`super::cost`]) ;
//! - la ligne d'un Program : aucune — un changement de coût du Program lui-même, lu quand il est payé.
//!
//! Une instruction s'applique tant que sa condition tient (10.4.3), celle de la ligne et la sienne, lues
//! maintenant par [`standing_holds`] (`Standing::holds()`) — et seule une ligne que le registre dit exécutée
//! s'applique (ADR 0692) : [`prepared`] la filtre par le verdict suivi, une fois par carte, au chargement du livre
//! (E13/2.2). Ce qui reste à lire à chaque question est ce qui dépend de l'état : où la carte se tient, qui la porte,
//! quelles conditions tiennent.

use std::collections::BTreeMap;
use std::sync::LazyLock;

use serde::Serialize;

use crate::cards::ast::{
    Ability, BearerBy, CardAst, CardType, ConditionNode, Instruction, Keyword, Line, LineGenre, Node, Ref, Target,
    Verb,
};
use crate::cards::{Card, CardBook, CardKey, Characteristics, coverage};
use crate::effect::{ability, condition, paths};
use crate::referee::Guard;
use crate::state::{CardInstance, EffectInstance, EffectSource, GameState, LastingEffect, SeatState, ZoneKind};

use super::Question;

/// `Effect\Persistent\ActivePersistent` — une instruction persistante qui s'applique maintenant : son contrôleur
/// (le siège dont une zone tient sa source, 3.18.2), sa source, le porteur d'une ligne héritée d'un Gear
/// (4.11.3, `None` pour une ligne de la carte elle-même), sa ligne et l'instruction à sa place. Jamais stockée :
/// une nouvelle lecture la reconstruit de l'état (10.22).
pub struct Active<'a> {
    /// Le siège dont une zone tient la source.
    pub controller: i64,
    /// L'identité de la carte source, dans l'état.
    pub source_id: &'a str,
    /// Le slug de la carte source, dans l'état.
    pub source_card: &'a str,
    /// Le porteur d'une ligne héritée, `None` pour une ligne de la carte elle-même.
    pub holder: Option<&'a str>,
    /// L'index de la ligne.
    pub line: i64,
    /// L'instruction, dans la capacité de la ligne.
    pub effect: &'a Instruction,
    /// Sa place (`effects.N`).
    pub at: &'a str,
}

impl<'a> Active<'a> {
    /// « this » : la carte que la ligne lit comme imprimée dessus — le porteur d'un Gear, sinon la source.
    pub fn self_id(&self) -> &'a str {
        self.holder.unwrap_or(self.source_id)
    }
}

/// Où la ligne d'une carte est active — `holder()` du PHP : `Skip` quand aucune ne l'est (une carte face cachée,
/// un Gear équipé à rien ou à une carte face cachée), `Own` pour les lignes de la carte elle-même, `Inherited`
/// pour celles d'un Gear, lues sur son porteur.
enum Holder<'a> {
    Skip,
    Own,
    Inherited(&'a str),
}

/// `Persistents::active()` : ce qui s'applique maintenant, siège par siège, zone par zone, dans l'ordre des zones
/// (terrain puis Legends area).
pub fn active<'a>(state: &'a GameState, book: &'a CardBook) -> Result<Vec<Active<'a>>, Guard> {
    let mut found = Vec::new();
    for seat in &state.seats {
        for zone in [ZoneKind::Field, ZoneKind::Legends] {
            let area = area(seat, zone);
            for card in area {
                // `holder()` du PHP n'ouvre pas la carte d'une pièce face cachée.
                if !card.face_up {
                    continue;
                }
                let known = known(book, &card.card)?;
                let holder = holder(described(known)?, card, area);
                if matches!(holder, Holder::Skip) {
                    continue;
                }
                for line in known.persistents()? {
                    applying(state, book, seat.seat, zone, card, &holder, known, line, &mut found)?;
                }
            }
        }
    }

    Ok(found)
}

/// `Persistents::holder()` : où les lignes d'une carte face visible sont actives.
fn holder<'a>(printed: &Characteristics, card: &CardInstance, area: &'a [CardInstance]) -> Holder<'a> {
    if printed.card_type != CardType::Gear {
        return Holder::Own;
    }
    for one in area {
        if one.face_up && card.equipped_to.as_deref() == Some(one.id.as_str()) {
            return Holder::Inherited(&one.id);
        }
    }

    Holder::Skip
}

/// Une ligne persistante exécutée, telle que le chargement du livre la prépare.
#[derive(Debug, Clone)]
pub(crate) struct PersistentLine {
    /// Sa position dans `ast.lines`.
    position: usize,
    /// Ses instructions, dans l'ordre imprimé — autant que `ability.effects`.
    effects: Vec<PersistentEffect>,
}

/// Une instruction d'une ligne persistante : sa place, et si le moteur sert sa forme.
#[derive(Debug, Clone)]
struct PersistentEffect {
    /// `effects.N`.
    at: String,
    /// Le verdict du recensement, rendu par [`applying`] à qui LIT la ligne — jamais au chargement.
    served: Result<(), Guard>,
}

/// `Persistents::lines()` : les lignes persistantes de la carte que le registre dit exécutées, avec un effet, et le
/// verdict de chaque instruction. Ne dépend que de la carte : calculé une fois, au chargement du livre.
pub(crate) fn prepared(slug: &str, ast: &CardAst) -> Result<Vec<PersistentLine>, Guard> {
    let mut found = Vec::new();
    for (position, line) in ast.lines.iter().enumerate() {
        if line.genre != LineGenre::Persistent {
            continue;
        }
        let Some(ability) = line.ability.as_ref().filter(|ability| !ability.effects.is_empty()) else {
            continue;
        };
        if coverage::executed(slug, line.index)? {
            let effects = ability
                .effects
                .iter()
                .enumerate()
                .map(|(index, node)| PersistentEffect {
                    at: format!("effects.{index}"),
                    served: served(slug, line, ability, node),
                });
            found.push(PersistentLine {
                position,
                effects: effects.collect(),
            });
        }
    }

    Ok(found)
}

/// Le verdict d'une instruction d'une ligne exécutée. Recensement suivi (review 3.25) : une forme hors de l'ensemble
/// épinglé n'est PAS servie — le jour où une carte du corpus l'imprime, le test de recensement casse et cette garde
/// refuse tant que la forme n'a pas été portée et prouvée (harnais ou cas de vecteur discriminant).
fn served(slug: &str, line: &Line, ability: &Ability, node: &Node) -> Result<(), Guard> {
    let Node::Instruction(effect) = node else {
        return Err(Guard::unserved(
            "persistent/not_an_instruction",
            format!(
                "un nœud qui n'est pas une instruction dans la ligne persistante exécutée de `{slug}` (le registre \
             ne dit exécutée que des formes lues)"
            ),
        ));
    };

    check_served(&form_of(line, ability, effect), slug, line.index)
}

/// `Persistents::applying()` : les instructions de la ligne qui s'appliquent maintenant — le porteur doit
/// correspondre au porteur de la ligne (un Gear ne prête ses lignes héritées qu'équipé, une carte ne prête que
/// les siennes), et chaque condition tenir, celle de la capacité puis celle de l'instruction.
#[allow(clippy::too_many_arguments)]
fn applying<'a>(
    state: &GameState,
    book: &'a CardBook,
    seat: i64,
    zone: ZoneKind,
    card: &'a CardInstance,
    holder: &Holder<'a>,
    known: &'a Card,
    prepared: &'a PersistentLine,
    found: &mut Vec<Active<'a>>,
) -> Result<(), Guard> {
    let line = &known.ast.lines[prepared.position];
    let inherited = matches!(holder, Holder::Inherited(_));
    let equipped_card = line
        .bearer
        .as_ref()
        .is_some_and(|bearer| bearer.by == BearerBy::EquippedCard);
    if inherited != equipped_card {
        return Ok(());
    }
    let ability = line
        .ability
        .as_ref()
        .ok_or_else(|| Guard::no_ability(card.card.slug(), line.index))?;
    for (node, PersistentEffect { at, served }) in ability.effects.iter().zip(&prepared.effects) {
        // Le verdict préparé se rend ICI, à la place où la forme est lue : après les conditions des instructions
        // précédentes, jamais pour une ligne qui n'est pas active.
        served.clone()?;
        let Node::Instruction(effect) = node else {
            continue; // refusé par son verdict, juste au-dessus
        };
        let mut holds = true;
        for condition in [ability.condition.as_ref(), effect.condition.as_ref()]
            .into_iter()
            .flatten()
        {
            if !standing_holds(state, book, card, seat, zone, line, at, condition)? {
                holds = false;
                break;
            }
        }
        if !holds {
            continue;
        }
        found.push(Active {
            controller: seat,
            source_id: &card.id,
            source_card: &card.card,
            holder: match holder {
                Holder::Inherited(id) => Some(id),
                _ => None,
            },
            line: line.index,
            effect: effect.as_ref(),
            at,
        });
    }

    Ok(())
}

/// La FORME d'une instruction d'une ligne persistante exécutée — ce que le recensement suivi épingle
/// (review 3.25) : ce que l'instruction fait (un `have` distingué selon ce qu'il donne), le porteur de la
/// ligne, la forme de l'acteur champ par champ, le `while`, la durée, et les conditions (celle de la
/// capacité puis celle de l'instruction). Une forme hors de l'ensemble épinglé n'est pas servie.
#[derive(Debug, Clone, PartialEq, Eq, PartialOrd, Ord)]
struct Form {
    what: String,
    bearer: String,
    actor: String,
    during: String,
    duration: String,
    conditions: String,
}

impl std::fmt::Display for Form {
    fn fmt(&self, formatter: &mut std::fmt::Formatter<'_>) -> std::fmt::Result {
        write!(
            formatter,
            "{} | porteur {} | acteur {} | while {} | durée {} | conditions {}",
            self.what, self.bearer, self.actor, self.during, self.duration, self.conditions
        )
    }
}

/// Le nom JSON d'une valeur d'enum (`Verb::Attack` → `attack`), tel que serde l'écrit.
fn name<T: Serialize>(value: &T) -> String {
    match serde_json::to_value(value) {
        Ok(serde_json::Value::String(name)) => name,
        other => panic!("une valeur d'enum s'écrit comme une chaîne, pas {other:?}"),
    }
}

/// La forme d'un acteur, champ par champ dans l'ordre du schéma (le texte imprimé excepté) : deux acteurs
/// de même forme ont la même clef, et toute différence de forme la change.
fn actor_key(actor: Option<&Target>) -> String {
    let Some(actor) = actor else {
        return "-".to_owned();
    };
    macro_rules! field {
        ($parts:ident, $name:literal, $field:ident) => {
            if let Some(value) = &actor.$field {
                $parts.push(format!(concat!($name, "={:?}"), value));
            }
        };
    }
    let mut parts: Vec<String> = Vec::new();
    field!(parts, "ref", reference);
    field!(parts, "quantifier", quantifier);
    field!(parts, "other", other);
    field!(parts, "count", count);
    field!(parts, "players", players);
    field!(parts, "owner", owner);
    field!(parts, "allegiance", allegiance);
    field!(parts, "types", types);
    field!(parts, "states", states);
    field!(parts, "tags", tags);
    field!(parts, "colors", colors);
    field!(parts, "dice", dice);
    field!(parts, "keyword", keyword);
    field!(parts, "verb", verb);
    field!(parts, "name", name);
    field!(parts, "filters", filters);
    field!(parts, "zone", zone);
    field!(parts, "position", position);
    field!(parts, "chosenAt", chosen_at);
    field!(parts, "designates", designates);
    field!(parts, "antecedent", antecedent);
    field!(parts, "allegianceByRule", allegiance_by_rule);
    if parts.is_empty() {
        // Un acteur que seul son texte imprimé distingue.
        parts.push(format!("text={:?}", actor.text));
    }
    parts.join(",")
}

/// La forme d'une instruction de ligne persistante — [`Form`], lue dans le CardAst.
fn form_of(line: &Line, ability: &Ability, instruction: &Instruction) -> Form {
    let what = match instruction.verb {
        Verb::Have if instruction.power.is_some() => "have power".to_owned(),
        Verb::Have if instruction.keyword.is_some() => "have keyword".to_owned(),
        verb => name(&verb),
    };
    Form {
        what,
        bearer: line
            .bearer
            .as_ref()
            .map(|bearer| name(&bearer.by))
            .unwrap_or_else(|| "own".to_owned()),
        actor: actor_key(instruction.actor.as_ref()),
        during: instruction.during.as_ref().map(name).unwrap_or_else(|| "-".to_owned()),
        duration: instruction
            .duration
            .as_ref()
            .map(name)
            .unwrap_or_else(|| "-".to_owned()),
        conditions: format!(
            "{}:{}",
            if ability.condition.is_some() { "condition" } else { "-" },
            if instruction.condition.is_some() {
                "condition"
            } else {
                "-"
            },
        ),
    }
}

/// L'ENSEMBLE épinglé des formes persistantes exécutées du corpus suivi, avec le compte de chacune — la
/// liste que le test `les_formes_persistantes_execuees_sont_celles_du_recensement` confronte à l'export
/// suivi, dans les deux sens (review 3.25) : le jour où une carte imprime une forme nouvelle ou change une
/// forme, le test casse et [`applying`] refuse de la servir tant que personne ne l'a portée et prouvée.
static SERVED_FORMS: LazyLock<BTreeMap<Form, usize>> = LazyLock::new(|| {
    let pinned: &[(&str, &str, &str, &str, &str, &str, usize)] = &[
        // what, bearer, actor, while, duration, conditions, compte
        (
            "attack",
            "own",
            "allegiance=Rival,types=[Unit]",
            "-",
            "turn_played",
            "-:-",
            1,
        ),
        ("attack", "own", "ref=This,types=[Unit]", "-", "-", "-:-", 3),
        ("attack", "own", "ref=This,types=[Unit]", "-", "-", "-:condition", 2),
        ("attack", "own", "ref=This,types=[Unit]", "-", "turn_played", "-:-", 1),
        (
            "attack",
            "own",
            "ref=This,types=[Unit]",
            "-",
            "turn_played",
            "-:condition",
            1,
        ),
        ("block", "own", "-", "-", "-", "-:condition", 1),
        ("call", "own", "-", "-", "during_your_turn", "-:-", 1),
        (
            "have keyword",
            "equipped_card",
            "ref=This,types=[Unit],designates=EquippedCard",
            "-",
            "-",
            "-:condition",
            1,
        ),
        (
            "have power",
            "own",
            "allegiance=Friendly,types=[Unit],tags=[\"ARASAKA\"]",
            "while_attacking",
            "-",
            "-:-",
            1,
        ),
        (
            "have power",
            "own",
            "other=true,allegiance=Friendly,types=[Unit]",
            "while_attacking",
            "-",
            "-:-",
            1,
        ),
        (
            "have power",
            "own",
            "ref=This,types=[Legend]",
            "-",
            "during_your_turn",
            "-:-",
            1,
        ),
        (
            "have power",
            "own",
            "ref=This,types=[Unit]",
            "while_fighting",
            "-",
            "-:-",
            1,
        ),
        ("play", "own", "-", "-", "-", "-:-", 1),
        ("use", "equipped_card", "players=[Rival]", "-", "-", "-:-", 1),
        ("win_fight", "own", "ref=This,types=[Unit]", "-", "-", "-:-", 1),
    ];
    pinned
        .iter()
        .map(|&(what, bearer, actor, during, duration, conditions, count)| {
            (form([what, bearer, actor, during, duration, conditions]), count)
        })
        .collect()
});

/// Les formes servies qu'aucune carte n'imprime, chacune prouvée à l'octet par un cas de scénario (cyberpunk E12/3.3).
static PROVED_FORMS: LazyLock<[Form; 1]> = LazyLock::new(|| {
    // `EffectKeywordsTest::test_a_rival_line_makes_go_solo_dearer` : une Unit, et non un Gear, renchérit {Go Solo}.
    [form(["use", "own", "players=[Rival]", "-", "-", "-:-"])]
});

fn form([what, bearer, actor, during, duration, conditions]: [&str; 6]) -> Form {
    Form {
        what: what.to_owned(),
        bearer: bearer.to_owned(),
        actor: actor.to_owned(),
        during: during.to_owned(),
        duration: duration.to_owned(),
        conditions: conditions.to_owned(),
    }
}

/// L'ensemble épinglé des formes servies.
fn served_forms() -> &'static BTreeMap<Form, usize> {
    &SERVED_FORMS
}

/// La garde du recensement (review 3.25) : une forme sans carte au corpus ni cas qui la prouve n'est pas servie, le
/// silence serait un écart.
fn check_served(form: &Form, card: &str, line: i64) -> Result<(), Guard> {
    if served_forms().contains_key(form) || PROVED_FORMS.contains(form) {
        return Ok(());
    }
    Err(Guard::unserved(
        format!("persistent:{form}"),
        format!("la ligne persistante {line} de `{card}` n'est pas du recensement suivi, et aucun cas ne la prouve"),
    ))
}

/// `Standing::holds()` : une condition d'une ligne qui ne se résout jamais, lue maintenant (10.4.3) — par les
/// mêmes gestionnaires qu'une résolution, sur la ligne posée comme si elle se résolvait à `at` depuis sa source
/// ([`standing_effect`]), un effet qui n'est jamais écrit dans l'état.
#[allow(clippy::too_many_arguments)]
pub fn standing_holds(
    state: &GameState,
    book: &CardBook,
    card: &CardInstance,
    seat: i64,
    zone: ZoneKind,
    line: &Line,
    at: &str,
    condition: &ConditionNode,
) -> Result<bool, Guard> {
    let ability = line
        .ability
        .as_ref()
        .ok_or_else(|| Guard::no_ability(card.card.slug(), line.index))?;
    let effect = standing_effect(state, card, seat, zone, line);
    let context = condition::Resolving {
        state,
        book,
        effect: &effect,
        ability,
        line_index: line.index,
        line_bearer: line.bearer.is_some(),
        next: at,
        done: &[],
        chance: None,
    };

    condition::holds(&context, condition)
}

/// `Standing::context()` : l'effet synthétique d'une ligne posée comme se résolvant — sa source telle qu'elle
/// est maintenant, son contrôleur le siège de la zone qui la tient, son rang la suite de la séquence.
pub(crate) fn standing_effect(
    state: &GameState,
    card: &CardInstance,
    seat: i64,
    zone: ZoneKind,
    line: &Line,
) -> EffectInstance {
    EffectInstance {
        id: state.effects.sequence + 1,
        controller: seat,
        source: EffectSource {
            id: card.id.clone(),
            card: card.card.slug().to_owned(),
            owner: card.owner,
            seat: Some(seat),
            zone: Some(zone),
            face_up: card.face_up,
            power: None,
        },
        line: line.index,
        trigger: None,
        node: None,
        bound: Vec::new(),
        thief: None,
    }
}

/// `Persistents::hasKeyword()` (E8/2.22, 11.26) : la carte a-t-elle ce mot-clef maintenant — imprimé sur elle ou
/// hérité d'un Gear équipé (4.11.3), donné par un effet à durée qui la nomme, ou eu par une ligne persistante
/// exécutée qui s'applique (« … this Unit has {Adrenaline} »).
pub fn has_keyword(question: &Question, id: &str, keyword: Keyword) -> Result<bool, Guard> {
    let (state, book) = (question.state(), question.book());
    Ok(prints_keyword(state, book, id, keyword)?
        || given(state, book, id)?.contains(&keyword)
        || had(question, id, keyword)?)
}

/// `Persistents::soloed()` (E8/2.22, 11.29.1) : la carte a-t-elle été jouée par {Go Solo} ce tour — « It can
/// attack this turn », une entrée de `effects.lasting` qui la nomme, son nœud le mot-clef `go_solo`.
pub fn soloed(state: &GameState, book: &CardBook, id: &str) -> Result<bool, Guard> {
    Ok(given(state, book, id)?.contains(&Keyword::GoSolo))
}

/// `Persistents::printsKeyword()` : imprimé sur la carte, ou hérité d'un Gear qui lui est équipé (4.11.3) — où
/// qu'ils soient, comme le PHP parcourt `allCards()`.
fn prints_keyword(state: &GameState, book: &CardBook, id: &str, keyword: Keyword) -> Result<bool, Guard> {
    for seat in &state.seats {
        for card in all_cards(seat) {
            let own = card.id == id;
            if !own && card.equipped_to.as_deref() != Some(id) {
                continue;
            }
            for line in ability::lines(book, &card.card)? {
                let inherited = own
                    || line
                        .bearer
                        .as_ref()
                        .is_some_and(|bearer| bearer.by == BearerBy::EquippedCard);
                if inherited
                    && line
                        .keywords
                        .as_ref()
                        .is_some_and(|keywords| keywords.contains(&keyword))
                {
                    return Ok(true);
                }
            }
        }
    }

    Ok(false)
}

/// `Persistents::given()` : les mots-clefs que les effets à durée qui nomment la carte lui donnent — le mot-clef
/// de la ligne pour une place `keywords.N`, le champ `keyword` de l'instruction pour une place `effects.N` (sauf
/// `use`, un mot-clef utilisé moins cher, E8/2.23.3).
pub fn given(state: &GameState, book: &CardBook, id: &str) -> Result<Vec<Keyword>, Guard> {
    let mut given = Vec::new();
    for lasting in &state.effects.lasting {
        if lasting.amount.is_some() || !lasting.cards.iter().any(|card| card == id) {
            continue;
        }
        for line in ability::lines(book, &lasting.source.card)? {
            if line.index != lasting.line {
                continue;
            }
            if let Some(index) = lasting.at.strip_prefix("keywords.") {
                // `(int) substr($at, 9)` puis `$line->keywords[…] ?? ''` — une place mal formée ne passe pas le
                // contrat d'état ; le PHP y lirait l'index 0, ici c'est un défaut nommé.
                let index = index.parse::<usize>().map_err(|_| {
                    Guard::invalid(
                        "unreadable_keyword_place",
                        format!(
                            "la place `{}` d'un effet à durée de `{}` (`Persistents::given()`, le PHP lève)",
                            lasting.at, lasting.source.card
                        ),
                    )
                })?;
                if let Some(keyword) = line.keywords.as_ref().and_then(|keywords| keywords.get(index)) {
                    given.push(*keyword);
                }
                continue;
            }
            let Some(ability) = line.ability.as_ref() else {
                continue;
            };
            // `Paths::node()` du PHP : une place mal formée lève (le message de la `LogicException`, mot
            // pour mot), une place après la dernière instruction de sa liste ne nomme rien — le PHP ne
            // donne alors aucun mot-clef (`null !== $node` faux).
            let node = paths::node_or_raise(ability, &lasting.at)?;
            let Some(node) = node else {
                continue;
            };
            let Node::Instruction(instruction) = node else {
                continue;
            };
            if instruction.verb == Verb::Use {
                continue;
            }
            if let Some(keyword) = instruction.keyword {
                given.push(keyword);
            }
        }
    }

    Ok(given)
}

/// `Persistents::had()` : « this Unit has {Adrenaline} » (`have` avec un `keyword`), s'appliquant maintenant à
/// la carte.
fn had(question: &Question, id: &str, keyword: Keyword) -> Result<bool, Guard> {
    for active in question.actives()? {
        if active.effect.verb == Verb::Have
            && active.effect.keyword == Some(keyword)
            && self_form(active.effect.actor.as_ref())
            && id == active.self_id()
        {
            return Ok(true);
        }
    }

    Ok(false)
}

/// `PersistentForms::self()` : « this Unit », « this Legend » — le `ref` vaut `this` et aucune clef au-delà de
/// `ref`, `types`, `designates` et `text` (toujours présente) n'est écrite.
pub(crate) fn self_form(actor: Option<&Target>) -> bool {
    let Some(actor) = actor else {
        return false;
    };
    actor.reference == Some(Ref::This)
        && actor.quantifier.is_none()
        && actor.other.is_none()
        && actor.count.is_none()
        && actor.players.is_none()
        && actor.owner.is_none()
        && actor.allegiance.is_none()
        && actor.states.is_none()
        && actor.tags.is_none()
        && actor.colors.is_none()
        && actor.dice.is_none()
        && actor.keyword.is_none()
        && actor.verb.is_none()
        && actor.name.is_none()
        && actor.filters.is_none()
        && actor.zone.is_none()
        && actor.position.is_none()
        && actor.chosen_at.is_none()
        && actor.antecedent.is_none()
        && actor.allegiance_by_rule.is_none()
}

/// `Persistents::useCost()` (E8/2.22, 11.29, 11.1.2.1) : ce que `$seat` paie pour utiliser `$keyword`, coût
/// imprimé `cost` — « Rivals must pay +2 €$ to use {Go Solo} », chaque ligne qui s'applique de son rival ; puis,
/// pour la carte `card_id`, « A friendly Legend may use {Go Solo} for -2 €$ this turn, to a minimum of 1 €$
/// » (E8/2.23.3, `UseHandler`), jamais sous son minimum ni 0.
pub fn use_cost(
    question: &Question,
    seat: i64,
    keyword: Keyword,
    cost: i64,
    card_id: Option<&str>,
) -> Result<i64, Guard> {
    let (state, book) = (question.state(), question.book());
    let more = use_more(question, seat, keyword)?;
    let mut paid = cost + more.iter().map(|(_, more)| more).sum::<i64>();
    if let Some(card_id) = card_id {
        for lasting in &state.effects.lasting {
            if !lasting.cards.iter().any(|card| card == card_id) {
                continue;
            }
            let Some(node) = lasting_node(book, lasting)? else {
                continue;
            };
            let Node::Instruction(instruction) = node else {
                continue;
            };
            if instruction.verb == Verb::Use && instruction.keyword == Some(keyword) {
                let minimum = instruction.minimum.unwrap_or(0);
                let changed = paid
                    + instruction
                        .cost_change
                        .as_ref()
                        .and_then(|change| change.value)
                        .unwrap_or(0);
                paid = paid.min(minimum).max(changed);
            }
        }
    }

    Ok(paid.max(0))
}

/// `Persistents::useMore()` : ce que `$seat` paie en plus pour utiliser `$keyword` — chaque ligne qui
/// s'applique de son rival, avec l'identité de sa carte.
pub(crate) fn use_more<'a>(
    question: &Question<'a>,
    seat: i64,
    keyword: Keyword,
) -> Result<Vec<(&'a str, i64)>, Guard> {
    let mut more = Vec::new();
    for active in question.actives()? {
        if active.effect.verb == Verb::Use && active.effect.keyword == Some(keyword) && seat != active.controller {
            let change = active.effect.cost_change.as_ref().and_then(|change| change.value);
            more.push((active.source_id, change.unwrap_or(0)));
        }
    }

    Ok(more)
}

/// `Persistents::lastingNode()` : l'instruction qu'un effet à durée écrit, `None` pour un mot-clef d'une ligne
/// ou une place qui ne nomme rien — une place mal formée rend le message de la `LogicException` du PHP
/// (`Paths::node()`), mot pour mot.
pub fn lasting_node<'a>(book: &'a CardBook, lasting: &LastingEffect) -> Result<Option<&'a Node>, Guard> {
    for line in ability::lines(book, &lasting.source.card)? {
        if line.index == lasting.line && !lasting.at.starts_with("keywords.") {
            let Some(ability) = line.ability.as_ref() else {
                continue;
            };
            return paths::node_or_raise(ability, &lasting.at);
        }
    }

    Ok(None)
}

/// `Persistents::inheritsUnexecuted()` (11.9.4) : le texte du bas d'un Gear tient-il une ligne persistante
/// héritée que le registre ne dit pas exécutée — sautée entière, elle ne s'appliquera jamais.
pub fn inherits_unexecuted(book: &CardBook, card: &str) -> Result<bool, Guard> {
    for line in ability::lines(book, card)? {
        if line.genre == LineGenre::Persistent
            && line
                .bearer
                .as_ref()
                .is_some_and(|bearer| bearer.by == BearerBy::EquippedCard)
            && !coverage::executed(card, line.index)?
        {
            return Ok(true);
        }
    }

    Ok(false)
}

/// `CharacteristicsReader::characteristics()` : ce que le moteur lit d'une carte, une garde quand le corpus
/// suivi ne la décrit pas (le PHP lève) — les mêmes messages que `turn::play_rules::characteristics`.
pub(crate) fn characteristics<'a, K: CardKey + ?Sized>(
    book: &'a CardBook,
    slug: &K,
) -> Result<&'a Characteristics, Guard> {
    described(known(book, slug)?)
}

/// La carte du corpus suivi, une garde quand il ne la porte pas.
fn known<'a, K: CardKey + ?Sized>(book: &'a CardBook, slug: &K) -> Result<&'a Card, Guard> {
    book.card_of(slug).ok_or_else(|| Guard::unknown_card(slug.slug()))
}

/// Ce que le moteur lit de la carte, une garde quand il ne sait pas la décrire.
fn described(card: &Card) -> Result<&Characteristics, Guard> {
    card.characteristics()
        .map_err(|error| Guard::undescribed_card(&card.printed.slug, error))
}

/// La zone d'un siège qui tient des cartes, par son genre.
pub(crate) fn area(seat: &SeatState, zone: ZoneKind) -> &Vec<CardInstance> {
    match zone {
        ZoneKind::Hand => &seat.zones.hand,
        ZoneKind::Deck => &seat.zones.deck,
        ZoneKind::Field => &seat.zones.field,
        ZoneKind::Legends => &seat.zones.legends,
        ZoneKind::Eddies => &seat.zones.eddies,
        ZoneKind::Trash => &seat.zones.trash,
        ZoneKind::Removed => &seat.zones.removed,
        ZoneKind::Fixer | ZoneKind::Gig => unreachable!("une zone de dés ne tient pas de carte"),
    }
}

/// `SeatState::allCards()` : chaque carte du siège, dés exclus.
pub(crate) fn all_cards(seat: &SeatState) -> impl Iterator<Item = &CardInstance> {
    [
        &seat.zones.hand,
        &seat.zones.deck,
        &seat.zones.field,
        &seat.zones.legends,
        &seat.zones.eddies,
        &seat.zones.trash,
        &seat.zones.removed,
    ]
    .into_iter()
    .flatten()
}

/// Un siège (`0` ou `1`) comme indice de `seats`.
pub(crate) fn index(seat: i64) -> usize {
    usize::from(seat == 1)
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::cards::CardBook;

    /// Le recensement des formes persistantes EXECUTEES de l'export suivi, compté comme [`applying`] le
    /// fait : lignes `persistent` au verdict `executed`, instruction par instruction.
    fn recensements() -> BTreeMap<Form, usize> {
        let book = CardBook::tracked().unwrap();
        let mut counts: BTreeMap<Form, usize> = BTreeMap::new();
        for card in book.cards() {
            let slug = &card.printed.slug;
            for line in &card.ast.lines {
                if line.genre != LineGenre::Persistent {
                    continue;
                }
                if !coverage::executed(slug, line.index).unwrap() {
                    continue;
                }
                let Some(ability) = line.ability.as_ref() else {
                    continue;
                };
                for node in &ability.effects {
                    let Node::Instruction(instruction) = node else {
                        panic!("un nœud qui n'est pas une instruction chez {slug}");
                    };
                    *counts.entry(form_of(line, ability, instruction.as_ref())).or_insert(0) += 1;
                }
            }
        }
        counts
    }

    #[test]
    fn les_formes_persistantes_execuees_sont_celles_du_recensement() {
        // Épinglé contre l'export suivi, dans les deux sens (review 3.25) : le jour où une carte imprime une
        // forme nouvelle ou change une forme, le test casse et rappelle de la porter et de la prouver.
        let found = recensements();
        assert_eq!(found, *served_forms());
        // Les comptes par verbe, ceux de la review : 8 `attack`, 4 `have power`, 1 `have keyword`,
        // 1 `win_fight`, 1 `block`, 1 `use`, 1 `call`, 1 `play` — 18 instructions, 15 formes.
        let par_verbe = |what: &str| -> usize {
            found
                .iter()
                .filter(|(form, _)| form.what == what)
                .map(|(_, count)| count)
                .sum()
        };
        assert_eq!(par_verbe("attack"), 8);
        assert_eq!(par_verbe("have power"), 4);
        assert_eq!(par_verbe("have keyword"), 1);
        assert_eq!(par_verbe("win_fight"), 1);
        assert_eq!(par_verbe("block"), 1);
        assert_eq!(par_verbe("use"), 1);
        assert_eq!(par_verbe("call"), 1);
        assert_eq!(par_verbe("play"), 1);
        assert_eq!(found.values().sum::<usize>(), 18);
        assert_eq!(found.len(), 15);
    }

    #[test]
    fn le_lecteur_refuse_une_forme_hors_du_recensement() {
        // Une forme que AUCUNE carte du corpus n'imprime et qu'aucun cas ne prouve n'est pas servie :
        // « have power » d'une classe sans `while`, hérité d'un Gear, ou donné par `had()` — les formes que
        // le lecteur général saurait lire mais que rien n'éprouve (review 3.25, B2/B3).
        let hors_recensement = [
            Form {
                what: "have power".to_owned(),
                bearer: "own".to_owned(),
                actor: "allegiance=Friendly,types=[Unit]".to_owned(),
                during: "-".to_owned(),
                duration: "-".to_owned(),
                conditions: "-:-".to_owned(),
            },
            Form {
                what: "have power".to_owned(),
                bearer: "equipped_card".to_owned(),
                actor: "ref=This,types=[Unit]".to_owned(),
                during: "-".to_owned(),
                duration: "-".to_owned(),
                conditions: "-:-".to_owned(),
            },
            Form {
                what: "have keyword".to_owned(),
                bearer: "own".to_owned(),
                actor: "ref=This,types=[Unit]".to_owned(),
                during: "-".to_owned(),
                duration: "-".to_owned(),
                conditions: "-:-".to_owned(),
            },
        ];
        for form in &hors_recensement {
            assert!(!served_forms().contains_key(form), "{form}");
            let refus = check_served(form, "synthetique", 0).unwrap_err();
            assert!(
                refus.to_string().starts_with(&format!("persistent:{form} : ")),
                "{refus}"
            );
        }
        // Une forme épinglée passe la garde.
        let epinglee = served_forms().keys().next().unwrap();
        assert!(check_served(epinglee, "synthetique", 0).is_ok());
    }
}
