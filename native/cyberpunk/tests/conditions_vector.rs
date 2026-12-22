//! Les conditions (cyberpunk E11/3.19, cibles et comptes depuis la 3.20) comparées au vecteur écrit par le
//! moteur PHP (`tests/conditions-vector.json`, script du même nom) : le verdict de chaque gestionnaire de
//! `Game/Effect/Handler/*Condition.php` sur des états déclarés, lus par `condition::holds`.
//!
//! Les cas servis comparent le verdict ; les cas `refus-*` épinglent ce que le PHP rend et assert le
//! « non porté » qui nomme la fiche portée dans le cas (`fiche`) — depuis la review 3.19 les lectures que
//! `CurrentPower::of()` fait sans nous : lecteurs persistants de power (servis depuis la 3.25,
//! `compare-this-power-persistent`, verdict comparé à l'octet), combat retenu sur une marque de défaite
//! (servi depuis la 3.26, `compare-this-power-fight-retenu`, verdict comparé) et leur croisement (servi
//! depuis le rebase sur la 3.25, `compare-this-power-retenu-meredith` / `-saul` / `-saburo`, verdicts
//! comparés) — aucun cas ne rend « non porté ».
//! Les formes portées que le harnais de
//! parité ne rencontre jamais y sont produites : `empty`, le `control_more` par `gt` et par `margin`, le
//! `becomes` `min`/`max` (liaison vide, dé absent, dernière valeur gardée), la power de `this` (courante,
//! gardée, hors du terrain), le coût et le compte des `discard`, le Street Cred `odd`/`even`/nul, la
//! `difference` et le côté `rival`, le type choisi, `is` sur `this` (états, types, tags, forme `dice`), le
//! `control` « different », « within this effect » (option comprise), `since: resolution`, `this_turn` nié et
//! non nié, `has`/`named` sur `this`, les jointures `all`/`any` (court-circuits compris) — et depuis la 3.20
//! les formes qui demandaient `Counting`, `Designated` ou `GigValues` : `control` en `value_pair` et objet
//! compté, `is` à sujet décrit ou à antécédent, `has`/`named` sur antécédent ou `designates`, `compare` en
//! `referred` ou `gig`, la jointure qui évalue son second membre — et les quatre formes que nulle carte du
//! corpus ne porte (`compare` en `holder`, `is` à `designates: equipped_card`, `named` sur antécédent,
//! `event` `this_turn` sur une ligne à porteur), prouvées par des nœuds écrits à la main rendus par le PHP.
//! Le cas `advance` épingle l'`otherwise`
//! dont la précédente porte une condition (misty, seule carte du corpus en ce cas), que nulle partie ne
//! rencontre : la condition est lue depuis la 3.20, le verbe `trash` est servi depuis la 3.21 et le pas comparé
//! à l'octet.

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::cards::ast::ConditionNode;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::effect::{ability, condition};
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::state::{self, CURRENT, GameState};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/conditions-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

/// Le contexte `Resolving` d'un état déclaré : l'effet qui se résout, sa ligne et sa capacité dans le CardAst
/// suivi, ce qu'il a lié.
fn context<'a>(state: &'a GameState, book: &'a CardBook) -> condition::Resolving<'a> {
    let resolution = state.effects.resolving.as_ref().expect("un effet qui se résout");
    let effect = &resolution.effect;
    let line = ability::line(book, &effect.source.card, effect.line, effect.id).expect("la ligne de l'effet");
    condition::Resolving {
        state,
        book,
        effect,
        ability: line.ability.as_ref().expect("la capacité de la ligne"),
        line_index: effect.line,
        line_bearer: line.bearer.is_some(),
        next: &resolution.next,
        done: &resolution.done,
        // Le vecteur des conditions ne mélange rien : pas de hasard threadé (`Resolving::$chance` nul).
        chance: None,
    }
}

#[test]
fn les_verdicts_des_conditions_sont_ceux_du_php() {
    let vector = vector();
    let book = CardBook::tracked().expect("l'export suivi des cartes");
    let cases = vector["holds"].as_object().unwrap();
    let (mut served, mut refused) = (0, 0);
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let node: ConditionNode = serde_json::from_value(case["condition"].clone()).unwrap();
        let context = context(&state, &book);
        match condition::holds(&context, &node) {
            Ok(verdict) => {
                assert!(
                    !name.starts_with("refus-"),
                    "{name} : servi ici, le vecteur l'épinglera comme refus"
                );
                assert_eq!(verdict, case["verdict"].as_bool().unwrap(), "{name}");
                served += 1;
            }
            Err(not_ported) => {
                assert!(
                    name.starts_with("refus-"),
                    "{name} : non porté inattendu ({})",
                    not_ported.what
                );
                // La fiche que le « non porté » doit nommer : celle portée dans le cas.
                let fiche = case["fiche"].as_str().unwrap_or("3.20");
                assert!(
                    not_ported.what.contains(fiche),
                    "{name} : « {} » ne nomme pas la fiche {fiche}",
                    not_ported.what
                );
                refused += 1;
            }
        }
    }
    // Quatre-vingt-quinze cas : quatre-vingt-quinze verdicts servis comparés — les neuf formes qui demandaient
    // `Counting`, `Designated` ou `GigValues` comprises, servies depuis la 3.20, les quatre formes que
    // nulle carte du corpus ne porte (nœuds écrits à la main), les deux marques de `event-holder`, les
    // neuf cas VRAIS exigés par la review (section 2 : chaque cas doit discriminer), le lecteur persistant
    // de power servi depuis la 3.25 (`compare-this-power-persistent`, review 3.19 remarque 1), le combat
    // retenu sur une marque de défaite servi depuis la 3.26 (`compare-this-power-fight-retenu`) et le
    // croisement des deux fiches servi depuis le rebase (`compare-this-power-retenu-meredith`,
    // `compare-this-power-retenu-saul`, `compare-this-power-retenu-saburo` : le `while` d'un lecteur
    // persistant lu par la branche des marques d'`Attack::fought()`, cassé temporairement pour le prouver) —,
    // aucun refus.
    assert_eq!((served, refused), (95, 0));
    assert_eq!(cases.len(), 95);
}

#[test]
fn le_otherwise_dont_la_precedente_porte_une_condition_est_compare_a_loctet() {
    let vector = vector();
    let case = &vector["advance"]["advance-otherwise-condition"];
    // Le PHP rend son pas — la condition de la précédente est lue depuis la 3.20, et le verbe `trash` est servi
    // depuis la 3.21 : le pas est comparé à l'octet (il s'arrêtait au verbe tant que la 3.21 ne le portait pas).
    assert!(case["result"].is_string());
    let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    match referee.advance(&state) {
        Ok(Some(step)) => assert_eq!(step.write(), case["result"].as_str().unwrap()),
        other => panic!("advance-otherwise-condition : attendu un pas servi, rendu {other:?}"),
    }
}

#[test]
fn le_otherwise_dont_la_condition_tient_est_passe_otherwise_a_loctet() {
    let vector = vector();
    let case = &vector["advance"]["advance-otherwise-condition-tenante"];
    // Review, section 2 : la carte révélée EST du type choisi — la condition de la précédente TIENT, `did`
    // est vrai et le pas rendu est `resolve_instruction` passée `otherwise`, comparé à l'octet (le cas
    // faux ci-dessus s'arrêtait au verbe sans discriminer la relecture).
    assert!(case["result"].is_string());
    let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    match referee.advance(&state) {
        Ok(Some(step)) => assert_eq!(step.write(), case["result"].as_str().unwrap()),
        other => panic!("advance-otherwise-condition-tenante : attendu un pas servi, rendu {other:?}"),
    }
}
