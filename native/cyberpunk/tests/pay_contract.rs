//! Le paiement (cyberpunk E11/2.4), confronté au PHP sur les sièges de ses tests :
//!
//! - `payments/php-vector.json` — figé, ce que le moteur PHP retiré rendait, sous PHP 8.4, contre
//!   `Request\Turn\Payment` et `Turn\Pay` tels qu'ils sont, les cartes lues par `SlugCharacteristics` comme les tests
//!   PHP les lisent. Chaque cas rejoue un appel (`spend`, `payable`, `payers`, `shortfall`) sur un siège du vecteur ;
//!   le résultat, ou le message levé, doit être celui du PHP mot pour mot.
//!
//! Les parties de référence et les fixtures sont la preuve de `make cyberpunk-rust-pay-check` ; ce vecteur tient les formes
//! qu'aucune partie n'exerce : une Legend face visible AVEC Sell Tag, la carte vendue du tour, un coût nul ou négatif,
//! une carte que le lecteur ne sait pas décrire.

use std::collections::BTreeMap;
use std::fs;
use std::path::PathBuf;

use engine_cyberpunk::cards::{CardBook, CardName};
use engine_cyberpunk::pay::{Payment, SellTags, Spent, spend};
use engine_cyberpunk::state::{SeatState, to_php_json};
use serde_json::{Value, json};

/// Le lecteur du vecteur : la Sell Tag que le PHP a lue, ou le message qu'il a levé.
struct VectorTags(BTreeMap<String, Result<bool, String>>);

impl SellTags for VectorTags {
    fn sell_tag(&self, card: &CardName) -> Result<bool, String> {
        self.0
            .get(card.slug())
            .cloned()
            .unwrap_or_else(|| panic!("le vecteur ne décrit pas {card}"))
    }
}

fn vector() -> Value {
    let path = PathBuf::from(env!("CARGO_MANIFEST_DIR")).join("tests/payments/php-vector.json");
    serde_json::from_str(&fs::read_to_string(path).expect("le vecteur PHP")).expect("du JSON")
}

fn seat_of(entry: &Value) -> (SeatState, VectorTags) {
    let seat: SeatState = serde_json::from_value(entry["seat"].clone()).expect("un siège");
    let tags = entry["sellTags"]
        .as_object()
        .expect("les Sell Tags")
        .iter()
        .map(|(card, tag)| {
            let read = match tag {
                Value::Bool(tag) => Ok(*tag),
                other => Err(other["raised"].as_str().expect("un message").to_owned()),
            };
            (card.clone(), read)
        })
        .collect();
    (seat, VectorTags(tags))
}

/// Le résultat d'un cas comme le vecteur l'écrit : `{"ok": …}` ou `{"message": …}`.
fn outcome(case: &Value, seat: &SeatState, tags: &VectorTags) -> Value {
    let payment = Payment::new(tags);
    let cost = case["cost"].as_i64();
    let what = case["what"].as_str();
    let except = case["except"].as_str();
    let raised = |message: String| json!({ "message": message });
    match case["call"].as_str().expect("un appel") {
        "spend" => match spend(&payment, seat, cost.expect("un coût"), except) {
            Ok((after, paid)) => {
                let after: Value = serde_json::from_str(&to_php_json(&after)).expect("un siège réécrit");
                json!({ "ok": { "after": after, "paid": paid } })
            }
            Err(Spent::Short(message) | Spent::Unreadable(message)) => raised(message),
        },
        "payable" => match payment.payable(seat, except) {
            Ok(payable) => json!({ "ok": payable }),
            Err(message) => raised(message),
        },
        "payers" => match payment.payers(seat, except) {
            Ok(payers) => json!({ "ok": payers.iter().map(|card| card.id.as_str()).collect::<Vec<_>>() }),
            Err(message) => raised(message),
        },
        "shortfall" => match payment.shortfall(seat, cost.expect("un coût"), what.expect("un libellé"), except) {
            Ok(None) => json!({ "ok": null }),
            Ok(Some(verdict)) => json!({ "ok": { "rule": verdict.rule(), "reason": verdict.reason() } }),
            Err(message) => raised(message),
        },
        other => panic!("appel inconnu {other}"),
    }
}

#[test]
fn chaque_cas_du_vecteur_rend_ce_que_le_php_rend() {
    let vector = vector();
    let cases = vector["cases"].as_array().expect("des cas");
    assert_eq!(cases.len(), 15, "le vecteur a changé : relire ses cas");
    for case in cases {
        let name = case["name"].as_str().expect("un nom");
        let (seat, tags) = seat_of(&vector["seats"][case["seat"].as_str().expect("un siège")]);
        let expected = match case.get("ok") {
            Some(ok) => json!({ "ok": ok }),
            None => json!({ "message": case["message"] }),
        };
        assert_eq!(outcome(case, &seat, &tags), expected, "{name}");
    }
}

#[test]
fn les_messages_de_refus_sont_ceux_du_php_mot_pour_mot() {
    let vector = vector();
    let by_name = |name: &str| {
        vector["cases"]
            .as_array()
            .unwrap()
            .iter()
            .find(|case| case["name"] == name)
            .cloned()
            .unwrap()
    };
    assert_eq!(
        by_name("main_play_unit_9")["ok"]["reason"],
        "Missing 6 €$: s0-m2 costs 9, seat 0 has 3 €$ payable. A cost is paid in full."
    );
    assert_eq!(
        by_name("main_spend_4")["message"],
        "Seat 0 cannot pay 4 €$ in full (11.1.2): the offer refuses that cost."
    );
}

#[test]
fn un_siege_se_relit_et_se_reecrit_tel_quel() {
    // Le vecteur est écrit lisible (indenté) : la comparaison est celle des valeurs ; l'octet est la preuve du corpus.
    let vector = vector();
    for (name, entry) in vector["seats"].as_object().expect("des sièges") {
        let (seat, _) = seat_of(entry);
        let rewritten: Value = serde_json::from_str(&to_php_json(&seat)).expect("un siège réécrit");
        assert_eq!(rewritten, entry["seat"], "{name}");
    }
}

#[test]
fn les_cartes_suivies_disent_leur_sell_tag_et_refusent_une_carte_inconnue() {
    let book = CardBook::tracked().expect("les cartes suivies");
    let with_tag = book
        .cards()
        .iter()
        .find(|card| card.printed.is_eddiable == Some(true))
        .expect("une carte avec Sell Tag");
    assert_eq!(book.sell_tag(&with_tag.printed.slug.as_str().into()), Ok(true));
    assert_eq!(
        book.sell_tag(&"no-such-card".into()),
        Err("No card no-such-card in the tracked corpus.".to_owned())
    );
}
