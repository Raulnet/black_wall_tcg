//! Le socle des effets (cyberpunk E11/3.18) comparé à l'octet au vecteur écrit par le moteur PHP
//! (`tests/effects-vector.json`, script du même nom) : les pas de la file et de l'exécuteur, les offres
//! `order_effects` et `optional_effect` (dont le « each player … may » et sa place `.by.{seat}`), les réponses
//! `resolve_effect`, `apply_effect` et `decline_effect` — simple, d'un « may … instead » demandé avant, d'un
//! « each player … may » ; `decline_effect` n'a ZERO occurrence comparée au harnais de parité : c'est l'aveu
//! nommé que ce vecteur couvre —, les refus du PHP avec leur règle et leur raison, la mémoire d'un Program
//! (`Held::remembered`), les treize genres d'effet sauté et `Reached::closed()`.
//!
//! Les cas que le socle ne portait pas y épinglaient ce que le PHP rend : le test assertait le « non porté » qui
//! nommait la fiche qui les porterait (verbes 3.21 à 3.24 — dont le `draw` de lucyna, dont la condition
//! `control` est comptée depuis la 3.20). Depuis la 3.21, `verb-draw` et `passed-instead-condition` sont servis
//! et comparés à l'octet. Les conditions sont lues depuis la 3.19 et les cibles demandées
//! depuis la 3.20 : `open-effect-head-condition` (l'événement de ce tour de delamain-cab) et `ask-choice-targets`
//! (le `choose_targets` servi) y sont servis et comparés à l'octet.

use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
use engine_cyberpunk::turn::skipped::{Reached, SkippedEffect, SkippedGenre};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/effects-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn referee(state: &engine_cyberpunk::state::GameState) -> Referee {
    Referee::new(Chance::for_game(state.seed, None).unwrap())
}

/// Les cas que le socle ne porte pas encore, et la fiche qui les portera — le « non porté » doit la nommer.
/// Vides depuis la 3.21 : `verb-draw` et `passed-instead-condition`, que le socle épinglait « non porté
/// 3.21 », sont servis et comparés à l'octet.
const NOT_SERVED: &[(&str, &str)] = &[];

#[test]
fn les_pas_du_socle_sont_ceux_du_php() {
    let vector = vector();
    let cases = vector["advance"].as_object().unwrap();
    let (mut served, mut not_served) = (0, 0);
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let expected = case["result"].as_str().unwrap();
        match referee(&state).advance(&state) {
            Ok(Some(step)) => {
                assert!(
                    !NOT_SERVED.iter().any(|(not, _)| not == name),
                    "{name} : servi ici, le vecteur l'épinglera comme non porté"
                );
                assert_eq!(step.write(), expected, "{name}");
                served += 1;
            }
            Ok(None) => panic!("{name} : aucun pas rendu"),
            Err(Unserved::NotPorted(not_ported)) => {
                let fiche = NOT_SERVED
                    .iter()
                    .find(|(not, _)| not == name)
                    .unwrap_or_else(|| panic!("{name} : non porté inattendu ({})", not_ported.what));
                assert!(
                    not_ported.what.contains(fiche.1),
                    "{name} : « {} » ne nomme pas la fiche {}",
                    not_ported.what,
                    fiche.1
                );
                not_served += 1;
            }
            Err(other) => panic!("{name} : {other}"),
        }
    }
    // Vingt-six cas écrits à la main, tous servis comparés à l'octet — dont `open-effect-head-condition`,
    // la condition de tête lue depuis la 3.19, `ask-choice-targets`, les pas des choix servis depuis la
    // 3.20, `advance-ask-choice-card-type` (le « choose a card type » que le harnais ne rencontre jamais) et
    // `advance-ask-choice-each-player-no-candidate` (l'offre nulle d'un siège d'un « each player », zéro
    // occurrence au harnais — les deux aveux nommés que ces cas couvrent) —, depuis la 3.21 `verb-draw`
    // et `passed-instead-condition`, que le socle épinglait « non porté 3.21 », et depuis le rebase de la
    // 3.27 (B2) `advance-delayed-bounded` (reboot-optics, la forme bornée ADR 0702) et
    // `advance-delayed-created` (safety-override, la création simple d'un DelayedTrigger) — puis, review du
    // rebase (point 4), `advance-delayed-created-holder` (dying-night-v-s-pistol, la liaison `{at}.holder`
    // du porteur d'un Gear, échéance end_of_your_turn) et `advance-delayed-created-done` (cyberpsychosis,
    // le `resolution.done` non vide fusionné dans `bound`, échéance end_of_this_turn).
    assert_eq!((served, not_served), (26, 0));
    assert_eq!(cases.len(), 26);
}

#[test]
fn les_offres_du_socle_sont_celles_du_php() {
    let vector = vector();
    let cases = vector["offer"].as_object().unwrap();
    let (mut served, mut errors) = (0, 0);
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        if let Some(error) = case.get("error") {
            // Le PHP lève (review 4.1, P3) : l'arbitre porte l'exception dans `NotPorted::raised`, classe
            // et message — la route la rend `400 bad_request` (épinglé par restrictions_vector.rs).
            let class = error["class"].as_str().unwrap();
            let message = error["message"].as_str().unwrap();
            match referee(&state).offer(&state) {
                Err(not_ported) => {
                    let raised = not_ported
                        .raised
                        .as_ref()
                        .unwrap_or_else(|| panic!("{name} : {not_ported}"));
                    assert_eq!(
                        (raised.class.as_str(), raised.message.as_str()),
                        (class, message),
                        "{name}"
                    );
                }
                other => panic!("{name} : le PHP lève, le Rust doit porter son exception ({other:?})"),
            }
            errors += 1;
            continue;
        }
        let expected = case["result"].as_str().unwrap();
        let offer = referee(&state)
            .offer(&state)
            .unwrap_or_else(|not_ported| panic!("{name} : {not_ported}"))
            .unwrap_or_else(|| panic!("{name} : aucune offre"));
        assert_eq!(format!("{{\"offer\":{}}}", offer.write()), expected, "{name}");
        served += 1;
    }
    // Dix-neuf offres : les neuf du socle et des choix, les deux `another_player` sur liaison de carte
    // (review, section 1) qui épinglent `controllerOf` — en main tous les dés, sur le terrain adverse ceux
    // du siège contrôleur, jamais le propriétaire —, les cinq de la review section 3, chacune une
    // branche de `targets.rs` que nul autre cas n'atteint : `equipped_to_source`, le rôle `measured`, le
    // porteur étroit par l'`object` de l'`equip`, le filtre `eq` sur « the Gig's value », `reference_discarded`
    // —, et les trois de la review 4.1 (P3) : `offer-move-target-autre-legend` et
    // `offer-move-object-deja-equipee` (les filtres du `move` de panam) servies à l'octet, et
    // `offer-measured-rival-max` où le PHP LÈVE (le max Gig du rival ne compte pas, 10.7).
    assert_eq!((served, errors), (18, 1));
    assert_eq!(cases.len(), 19);
}

#[test]
fn les_reponses_du_socle_sont_celles_du_php() {
    let vector = vector();
    let cases = vector["answer"].as_object().unwrap();
    let (mut served, mut refused, mut errors) = (0, 0, 0);
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let seat = case["seat"].as_i64().unwrap();
        let action = case["action"].as_str().unwrap();
        if let Some(error) = case.get("error") {
            // Le PHP lève (review 4.1, P3) : `Referee::answer()` calcule l'offre d'abord, qui lève.
            let class = error["class"].as_str().unwrap();
            let message = error["message"].as_str().unwrap();
            match referee(&state).answer(&state, seat, action) {
                Err(Unserved::Raised(raised)) => {
                    assert_eq!(
                        (raised.class.as_str(), raised.message.as_str()),
                        (class, message),
                        "{name}"
                    );
                }
                other => panic!("{name} : le PHP lève, le Rust doit porter son exception ({other:?})"),
            }
            errors += 1;
            continue;
        }
        let answer = referee(&state)
            .answer(&state, seat, action)
            .unwrap_or_else(|unserved| panic!("{name} : {unserved}"));
        match case.get("result") {
            Some(result) => {
                assert_eq!(answer.write().unwrap(), result.as_str().unwrap(), "{name}");
                served += 1;
            }
            None => {
                let refusal = &case["refusal"];
                assert_eq!(answer.verdict.rule(), refusal["rule"].as_str(), "{name}");
                assert_eq!(answer.verdict.reason(), refusal["reason"].as_str(), "{name}");
                assert!(answer.fact.is_none(), "{name}");
                refused += 1;
            }
        }
    }
    // Vingt cas : onze réponses acceptées comparées à l'octet — `decline_effect` simple, d'un « may …
    // instead » demandé avant et d'un « each player … may » (sa place `.by.{seat}`), que le harnais ne
    // rencontre jamais servie, et depuis la 3.20 les choix (`choose_targets`, `choose_no_target` — zéro
    // occurrence au harnais, l'aveu nommé couvert —, `choose_option`, `choose_number` signé compris) —, huit
    // refus épinglés à leur règle et leur raison, dont les deux de la review section 3 : pièces nommées dans
    // le désordre, et compte hors du span — et `answer-measured-rival-max` (review 4.1, P3) où le PHP LÈVE.
    assert_eq!((served, refused, errors), (11, 8, 1));
    assert_eq!(cases.len(), 20);
}

#[test]
fn les_genres_d_effet_saute_sont_ceux_du_php() {
    let vector = vector();
    let cases = vector["skipped"].as_object().unwrap();
    assert_eq!(cases.len(), 13);
    for (genre, expected) in cases {
        let genre = SkippedGenre::ALL
            .iter()
            .find(|one| one.as_str() == genre.as_str())
            .unwrap_or_else(|| panic!("genre inconnu {genre}"));
        let skipped = SkippedEffect::new("s0-m05".to_owned(), "gorilla-arms".to_owned(), *genre);
        assert_eq!(skipped.write(), expected.as_str().unwrap(), "{}", genre.as_str());
    }
}

#[test]
fn reached_ferme_la_demande_quand_un_effet_est_en_attente() {
    let vector = vector();
    let cases = vector["reached"].as_object().unwrap();
    let state = state::read(
        CURRENT,
        vector["answer"]["answer-resolve-effect"]["state"].as_str().unwrap(),
    )
    .unwrap();
    // `closed()` sur un compte nul garde l'état tel quel ; sur un effet en attente, il ferme la demande (10.11.1).
    let kept = Reached {
        state: state.clone(),
        count: 0,
        skipped: Vec::new(),
    }
    .closed();
    assert_eq!(state::write(&kept), cases["kept"].as_str().unwrap());
    let closed = Reached {
        state,
        count: 1,
        skipped: Vec::new(),
    }
    .closed();
    assert_eq!(state::write(&closed), cases["closed"].as_str().unwrap());
    assert_eq!(closed.request, None);
}
