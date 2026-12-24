//! Une carte en jeu désignée par son numéro (cyberpunk E13/2.5) : le numéro est celui de la carte dans l'export suivi,
//! que l'état soit bâti par le moteur ou relu de son JSON ; il ne s'écrit pas, ne se compare pas, ne vaut que pour cet
//! export, et un slug inconnu refuse où et quand il refusait.

use engine_cyberpunk::cards::{CardBook, CardName, TRACKED};
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::effect::persistent;
use engine_cyberpunk::policy::CpuBehaviour;
use engine_cyberpunk::referee::{Advanced, Referee};
use engine_cyberpunk::state::{self, CURRENT, GameState};
use engine_cyberpunk::{deck, setup};
use serde_json::{Value, json};

const UNKNOWN: &str = "aucune-carte";

/// Le nom de chaque carte de chaque zone, dans l'ordre.
fn names(state: &GameState) -> Vec<&CardName> {
    let mut found = Vec::new();
    for seat in &state.seats {
        let zones = &seat.zones;
        for zone in [
            &zones.hand,
            &zones.deck,
            &zones.field,
            &zones.legends,
            &zones.eddies,
            &zones.trash,
            &zones.removed,
        ] {
            found.extend(zone.iter().map(|card| &card.card));
        }
    }
    found
}

/// L'état suivi `delayed-trigger`, la première pièce de `zone` du siège 0 portant `card`.
fn holding(zone: &str, card: &str, face_up: bool) -> (GameState, Value) {
    let mut payload: Value = serde_json::from_str(include_str!("states/delayed-trigger.json")).unwrap();
    let piece = &mut payload["seats"][0]["zones"][zone][0];
    piece["card"] = json!(card);
    piece["faceUp"] = json!(face_up);
    (state::read_value(CURRENT, payload.clone()).unwrap(), payload)
}

/// L'export suivi, ses cartes dans l'ordre inverse et sans `without` : chaque numéro y désigne une autre carte.
fn reversed(without: &str) -> CardBook {
    let mut export: Value = serde_json::from_str(TRACKED).unwrap();
    let cards = export["cards"].as_array_mut().unwrap();
    cards.reverse();
    cards.retain(|card| card["printed"]["slug"] != without);
    export["header"]["count"] = json!(cards.len());
    CardBook::read(&export.to_string()).unwrap()
}

/// Une partie entière, à chaque état : le moteur et la relecture du JSON donnent les mêmes numéros, ceux du livre.
#[test]
fn un_etat_bati_et_le_meme_relu_portent_les_memes_numeros() {
    let book = CardBook::tracked().unwrap();
    let vector: Value = serde_json::from_str(include_str!("whole-game-vector.json")).unwrap();
    let deck = deck::read(vector["decks"]["accepted"]["text"].as_str().unwrap(), &book).unwrap();
    let profile = CpuBehaviour::Baseline.profile().unwrap();
    let referee = Referee::new(Chance::for_game(Some(0), None).unwrap());
    let mut state = setup::origin(&deck, &deck, Some(0));
    let mut seen = 0;
    while state.result.is_none() {
        let read = state::read(CURRENT, &state::write(&state)).unwrap();
        assert_eq!(read, state);
        let (built, read) = (names(&state), names(&read));
        assert_eq!(built.len(), read.len());
        for (built, read) in built.into_iter().zip(read) {
            let number = built.number().expect("une carte de l'export");
            assert_eq!(read.number(), Some(number), "{built}");
            assert_eq!(book.cards()[number].printed.slug, built.slug());
            assert!(std::ptr::eq(book.card_of(built).unwrap(), &book.cards()[number]));
            seen += 1;
        }
        state = match referee.advance_owned(state).unwrap() {
            Advanced::Taken(step) => step.state,
            Advanced::Rest(state) => {
                let open = referee.offer(&state).unwrap().unwrap();
                let (seat, action) = (open.request().seat, profile.answer(&open).unwrap().action_id);
                drop(open);
                referee.answer_owned(state, seat, &action).unwrap().state
            }
        };
    }
    assert!(seen > 1000, "{seen}");
}

/// L'état qui porte un slug hors de l'export se lit, se réécrit à l'octet et se compare ; seule la règle qui ouvre la
/// carte refuse.
#[test]
fn un_slug_inconnu_n_est_refuse_que_par_qui_lit_la_carte() {
    let book = CardBook::tracked().unwrap();
    for (zone, face_up, refused) in [("hand", true, false), ("field", false, false), ("field", true, true)] {
        let (state, payload) = holding(zone, UNKNOWN, face_up);
        let written: Value = serde_json::from_str(&state::write(&state)).unwrap();
        assert_eq!(written, payload);
        assert_eq!(names(&state).iter().filter(|name| name.number().is_none()).count(), 1);

        let read = persistent::active(&state, &book)
            .map(|_| ())
            .map_err(|error| error.to_string());
        let message = format!("unknown_card : la carte `{UNKNOWN}` est absente du corpus suivi");
        assert_eq!(read, if refused { Err(message) } else { Ok(()) }, "{zone}, {face_up}");
    }
}

/// Un livre lu d'un autre texte ignore les numéros : la carte rendue est celle du slug, ou aucune.
#[test]
fn un_numero_ne_sert_pas_dans_un_autre_livre() {
    let tracked = CardBook::tracked().unwrap();
    let gone = tracked.cards()[3].printed.slug.as_str();
    let other = reversed(gone);
    for card in tracked.cards() {
        let name = CardName::from(card.printed.slug.as_str());
        assert_eq!(tracked.card_of(&name).unwrap().printed.slug, name.slug());
        let found = other.card_of(&name).map(|card| card.printed.slug.as_str());
        assert_eq!(found, (name.slug() != gone).then_some(name.slug()));
    }
    assert!(tracked.card_of(&CardName::from(UNKNOWN)).is_none());

    // Une carte que seul cet autre livre porte : sans numéro, elle s'y trouve quand même.
    let renamed = TRACKED.replace(&format!("\"slug\":\"{gone}\""), &format!("\"slug\":\"{UNKNOWN}\""));
    let renamed = CardBook::read(&renamed).unwrap();
    let name = CardName::from(UNKNOWN);
    assert_eq!(renamed.card_of(&name).unwrap().printed.slug, UNKNOWN);
}

#[test]
fn un_nom_s_ecrit_et_se_compare_comme_son_slug() {
    let slug = CardBook::tracked().unwrap().cards()[0].printed.slug.clone();
    for slug in [slug.as_str(), UNKNOWN, ""] {
        let name = CardName::from(slug);
        assert_eq!(serde_json::to_value(&name).unwrap(), json!(slug));
        assert_eq!(serde_json::from_value::<CardName>(json!(slug)).unwrap(), name);
        assert_eq!(name.to_string(), slug);
    }
    assert!(CardName::from(UNKNOWN) != CardName::from(slug.as_str()));
    // Ce qui n'est pas une chaîne se refuse avec le message d'avant.
    let error = |value: Value| serde_json::from_value::<CardName>(value).unwrap_err().to_string();
    let before = |value: Value| serde_json::from_value::<String>(value).unwrap_err().to_string();
    assert_eq!(error(json!(3)), before(json!(3)));
    assert_eq!(error(Value::Null), before(Value::Null));
}
