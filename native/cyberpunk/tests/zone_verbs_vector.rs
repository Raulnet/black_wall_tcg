//! Les verbes de zone (cyberpunk E11/3.21) comparés à l'octet au vecteur écrit par le moteur PHP
//! (`tests/zone-verbs-vector.json`, script du même nom) : les pas rendus par `draw`, `discard`, `trash`,
//! `bottom_deck`, `return`, `move`, `search`, `look_at`, `reveal` sur des états écrits à la main, et le résidu
//! « Bottom-deck it after you play it » que `Held::finished` sert quand le Programme tenu finit.
//!
//! Les cas couvrent les branches que le harnais de parité ne rencontre JAMAIS — zéro occurrence, l'aveu nommé
//! que ce vecteur couvre : le verbe `move` entier et son corps `equipped`, les trois issues de « Bottom-deck it
//! after you play it » (tenu nommé pour plus tard, déjà au trash déplacé maintenant, rien joué) et le résidu du
//! `finish_effect` (`program.to: bottom`), une Legend déplacée retirée du jeu (`removed`), les Gears qui suivent
//! leur porteur, le bas de deck mélangé au hasard, le tirage qui fait perdre sur deck vide là où `trash` n'en
//! fait pas perdre, le siège qui refuse son « may » d'un « each player », le filtre du `return` qui lit la zone
//! chez le contrôleur, les sauts du `move`, les corps `shown` carte absente comprise, et la destination du
//! déplacement lue chez le PROPRIÉTAIRE (une Unit volée au terrain du contrôleur va sous le deck du rival).
//!
//! Deux écarts du PHP y sont épinglés tels quels, rapportés dans la fiche : le `move` dont l'Unit liée gît hors
//! du terrain déplace le Gear dans la zone où elle gît (`MoveHandler::where()` cherche toutes les zones, que son
//! docblock dise le contraire), et la branche `{at}.amount` du `draw` (« up to ») n'a aucune forme imprimée au
//! corpus.
//!
//! Deux cas d'ERREUR sous hasard déclaré (clefs `declared` + `error`, review 3.21) : le mélange du bas de deck en
//! cours de tour lit les jets de Gig à l'état (`DeclaredSetupDraws::at()` au tour 1 ou plus) et refuse avec
//! l'exception exacte du PHP — `RefusedDraw` si un jet y est déclaré, `UndeclaredDraw` sinon —, classe et message
//! affirmés.

use engine_cyberpunk::chance::{Chance, ChanceError};
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::setup;
use engine_cyberpunk::state::{self, CURRENT, GameState};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/zone-verbs-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn referee(state: &GameState) -> Referee {
    Referee::new(Chance::for_game(state.seed, None).unwrap())
}

/// L'arbitre d'une partie DÉCLARÉE : la déclaration du cas est traduite comme la route la traduit
/// (`setup::declared_draws` puis `declared_gig_rolls`, fiches 3.2/3.4), le hasard composé une fois.
fn declared_referee(state: &GameState, declared: &Value) -> Referee {
    let map = declared.as_object().expect("une déclaration");
    let draws = setup::declared_draws(map, state).expect("la déclaration est lue");
    let rolls = setup::declared_gig_rolls(map).expect("les jets sont lus");
    let chance = Chance::for_game(state.seed, Some(draws))
        .expect("sans graine, une déclaration")
        .with_gig_rolls(rolls);
    Referee::new(chance)
}

#[test]
fn les_verbes_de_zone_sont_ceux_du_php() {
    let vector = vector();
    let cases = vector["advance"].as_object().unwrap();
    let (mut served, mut errors) = (0, 0);
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        if let Some(error) = case.get("error") {
            // Cas d'erreur sous hasard déclaré : la classe et le message de l'exception du PHP, affirmés.
            let outcome = declared_referee(&state, &case["declared"]).advance(&state);
            let class = error["class"].as_str().unwrap();
            let message = error["message"].as_str().unwrap();
            let rank = u64::try_from(state.random_draws).unwrap();
            match outcome {
                Err(Unserved::Chance(ChanceError::Refused {
                    rank: obtained_rank,
                    message: obtained,
                })) => {
                    assert_eq!(class, "RefusedDraw", "{name}");
                    assert_eq!(obtained, message, "{name}");
                    assert_eq!(obtained_rank, rank, "{name}");
                }
                Err(Unserved::Chance(ChanceError::Undeclared {
                    rank: obtained_rank,
                    message: obtained,
                })) => {
                    assert_eq!(class, "UndeclaredDraw", "{name}");
                    assert_eq!(obtained, message, "{name}");
                    assert_eq!(obtained_rank, rank, "{name}");
                }
                other => panic!("{name} : {other:?}"),
            }
            errors += 1;
            continue;
        }
        let expected = case["result"].as_str().unwrap();
        match referee(&state).advance(&state) {
            Ok(Some(step)) => {
                assert_eq!(step.write(), expected, "{name}");
                served += 1;
            }
            Ok(None) => panic!("{name} : aucun pas rendu"),
            Err(Unserved::NotPorted(not_ported)) => {
                panic!("{name} : non porté inattendu ({})", not_ported.what)
            }
            Err(other) => panic!("{name} : {other:?}"),
        }
    }
    // Trente-cinq cas servis comparés à l'octet, deux cas d'erreur sous hasard déclaré affirmés (classe +
    // message de l'exception du PHP) — comptes assertés.
    assert_eq!((served, errors), (35, 2));
    assert_eq!(cases.len(), 37);
}
