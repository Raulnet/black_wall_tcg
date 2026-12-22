//! Les verbes des Gigs et des Eddies (cyberpunk E11/3.23) comparés à l'octet au vecteur écrit par le
//! moteur PHP (`tests/gigs-vector.json`, script du même nom) : les pas `resolve_instruction` de `steal`,
//! `set`, `swap`, `reroll`, `adjust`, `increase`, `decrease`, `add`, `sell` et `pay` sur des états écrits
//! à la main, dont des parties DÉCLARÉES (sans graine, composées sur leur déclaration comme
//! `DeclaredGame::of()` le fait) et des tirages que la déclaration refuse ou ne donne pas — le PHP lève,
//! le test assert le même refus, même classe et même message.
//!
//! Les cas servis couvrent les branches que le harnais de parité ne rencontre JAMAIS — zéro occurrence,
//! l'aveu nommé que ce vecteur couvre : le `steal` par un joueur (sans acteur), le `steal` dont l'acteur est
//! le porteur d'un Gear, le `steal` entendu qui pend des lignes, le `steal` sans dé adverse, le `steal`
//! rencontrant une marque de remplacement DÉCIDÉE (appliquée, refusée, ou ne nommant qu'un des deux dés —
//! le corps à trois clefs `gigs` + `pending` + `replaced`), la forme « fewer » sans corps, le `steal` réduit
//! par « steals 1 fewer Gig » et le `swap` entendu par meredith-stout (servis depuis la fiche 3.25), le
//! `steal` qui fait gagner en overtime et son jumeau hors overtime (1.11, 1.13), le `swap` des deux dés d'un
//! même côté (FAQ A113), l'ajustement qui sortirait des faces, la direction « decrease » lue dans l'option de
//! la liaison, la cible `ref` d'un Gig, le `reroll` entendu (min ou max) et sous hasard déclaré (valeur
//! valide), l'`add` vide, l'`add` d'une Legend (retirée du jeu) et d'une Unit avec ses Gears, le `sell`
//! vide, et le verbe `pay` entier (payé, à découvert, entendu) — les 7 occurrences du harnais, refusées
//! jadis par la garde de genre, sont servies depuis la 3.26 et comparées à l'octet.
//!
//! Les cas que ce port ne sert pas y épinglent ce que le PHP rend : le test assert le « non porté » qui
//! Les cas que ce port ne sert pas y épinglent ce que le PHP rend : le test assert le « non porté » qui
//! nomme la fiche qui les portera. Depuis la fiche 3.25, le `steal` d'un acteur que « steals 1 fewer Gig »
//! réduit (lecture `StealsFewer`) et le `swap` entendu par meredith-stout (lecture de power persistante)
//! sont servis et comparés à l'octet ; depuis la fiche 3.26, le `steal` rencontrant le remplacement d'Alt
//! Cunningham, nouveau ou en attente, l'est aussi — aucun cas ne rend « non porté ». Les cas où le PHP lève
//! (`RefusedDraw`, `UndeclaredDraw` d'un `reroll` déclaré) épinglent l'exception : le test assert le refus
//! Rust de la même classe et du même message.

use engine_cyberpunk::chance::{Chance, ChanceError};
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::setup;
use engine_cyberpunk::state::{self, CURRENT, GameState};
use serde_json::{Map, Value};

fn vector() -> Value {
    let path = format!("{}/tests/gigs-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

/// L'arbitre d'un cas : à graine, le hasard de la graine ; déclarée, le hasard composé sur la
/// déclaration comme `DeclaredGame::of()` et les routes le font — les tirages traduits
/// (`setup::declared_draws`) puis les jets du tour (`setup::declared_gig_rolls`).
fn referee(state: &GameState, declared: Option<&Map<String, Value>>) -> Referee {
    match declared {
        None => Referee::new(Chance::for_game(state.seed, None).unwrap()),
        Some(declaration) => {
            let draws = setup::declared_draws(declaration, state).unwrap();
            let rolls = setup::declared_gig_rolls(declaration).unwrap();
            Referee::new(Chance::for_game(state.seed, Some(draws)).unwrap().with_gig_rolls(rolls))
        }
    }
}

/// Les cas que ce port ne sert pas, et ce que le « non porté » doit nommer — la fiche qui portera la
/// lecture. Aucun depuis les fiches 3.25 et 3.26 : toute rencontre inattendue fait échouer le test.
const NOT_SERVED: &[(&str, &str)] = &[];

#[test]
fn les_verbes_des_gigs_et_des_eddies_sont_ceux_du_php() {
    let vector = vector();
    let cases = vector["advance"].as_object().unwrap();
    let (mut served, mut not_served, mut refused) = (0, 0, 0);
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let declared = case.get("declared").and_then(Value::as_object);
        match referee(&state, declared).advance(&state) {
            Ok(Some(step)) => {
                assert!(
                    case.get("error").is_none(),
                    "{name} : servi ici, le vecteur épingle une exception du PHP"
                );
                assert!(
                    !NOT_SERVED.iter().any(|(not, _)| not == name),
                    "{name} : servi ici, le vecteur l'épinglera comme non porté"
                );
                assert_eq!(step.write(), case["result"].as_str().unwrap(), "{name}");
                served += 1;
            }
            Ok(None) => panic!("{name} : aucun pas rendu"),
            Err(Unserved::NotPorted(not_ported)) => {
                assert!(
                    case.get("error").is_none(),
                    "{name} : non porté ici, le vecteur épingle une exception du PHP"
                );
                let fiche = NOT_SERVED
                    .iter()
                    .find(|(not, _)| not == name)
                    .unwrap_or_else(|| panic!("{name} : non porté inattendu ({})", not_ported.what));
                assert!(
                    not_ported.what.contains(fiche.1),
                    "{name} : « {} » ne nomme pas {}",
                    not_ported.what,
                    fiche.1
                );
                not_served += 1;
            }
            Err(Unserved::Chance(error)) => {
                // Le PHP lève : le refus Rust doit être de la même classe et porter le même message.
                let expected = case["error"]
                    .as_object()
                    .unwrap_or_else(|| panic!("{name} : refus inattendu ({error})"));
                let class = expected["class"].as_str().unwrap();
                let message = expected["message"].as_str().unwrap();
                let same = match (&error, class) {
                    (ChanceError::Refused { message: m, .. }, "RefusedDraw") => m == message,
                    (ChanceError::Undeclared { message: m, .. }, "UndeclaredDraw") => m == message,
                    _ => false,
                };
                assert!(same, "{name} : « {error} » n'est pas le {class} « {message} » du PHP");
                refused += 1;
            }
            Err(Unserved::Raised(raised)) => {
                // Le PHP lève une exception qui n'est pas un tirage (fiche 4.1) : même classe, même message.
                let expected = case["error"]
                    .as_object()
                    .unwrap_or_else(|| panic!("{name} : refus inattendu ({})", raised.message));
                assert_eq!(raised.class, expected["class"].as_str().unwrap(), "{name}");
                assert_eq!(raised.message, expected["message"].as_str().unwrap(), "{name}");
                refused += 1;
            }
        }
    }
    // Vingt-neuf cas écrits à la main : vingt-cinq pas servis comparés à l'octet — dont le `steal` par un
    // joueur, le `steal` du porteur d'un Gear et le `steal` entendu, le `steal` sans dé adverse, celui
    // rencontrant une marque décidée (appliquée, refusée, ou ne nommant qu'un des deux dés), la forme
    // « fewer » sans corps, le `steal` réduit par « steals 1 fewer Gig » et le `swap` entendu par
    // meredith-stout (servis depuis la fiche 3.25), le `steal` qui gagne en overtime et son jumeau hors
    // overtime, le `swap` des deux dés d'un même côté, l'ajustement hors des faces et sa direction lue dans
    // l'option, la cible `ref` d'un Gig, le `reroll` entendu et sous hasard déclaré, l'`add` vide, d'une
    // Legend et d'une Unit avec ses Gears, le `sell` vide, et le verbe `pay` entier —, et depuis la 3.26 le
    // `steal` rencontrant le remplacement d'Alt Cunningham, nouveau ou en attente —, aucun non porté, et deux
    // refus qui sont les exceptions du PHP, même classe et même message (`RefusedDraw` et `UndeclaredDraw`
    // d'un `reroll` déclaré).
    assert_eq!((served, not_served, refused), (27, 0, 2));
    assert_eq!(cases.len(), 29);
}
