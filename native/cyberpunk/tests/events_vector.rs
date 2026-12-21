//! Les événements entendus (cyberpunk E11/3.29) comparés à l'octet au vecteur écrit par le moteur PHP
//! (`tests/events-vector.json`, script du même nom) : les pas `end_of_turn_triggers` (moment, déclencheur créé dû —
//! `fired` —, déclencheur du Rival non dû), `end_of_turn_effects` (rien dû, `expired` et `lapsed`) et
//! `start_of_turn_effects` (moment, `expired`) ; les réponses dont le geste entend quelque chose — le {ATTACK} qui
//! se pend (pepe-najarro), le Gear hérité (kiroshi-optics), la dépense et sa marque `first_time_each_turn`
//! (rita-wheeler), « When a friendly ARASAKA Unit attacks » rencontrée et non rencontrée
//! (yorinobu-arasaka-embracing-destruction), le {Play} entendu par Jackie Welles de la main (marque seule) et du
//! terrain (marque et pendant), la Legend dépensée entendue par un Gear equipped (zetatech-faceplate), le jet
//! entendu par Kerry Eurodyne (`roll_in` puis `roll`) et le jet du Rival, l'usage de {Blocker} entendu par
//! goro-takemura-vengeful-bodyguard (même siège) et non entendu (Rival) —, et un refus épinglé à sa règle et sa
//! raison. Ces chemins ont ZERO occurrence comparée au harnais de parité : c'est l'aveu nommé que ce vecteur couvre.
//! Le cas `attack-pepe-saburo` épingle ce que le PHP sert et que le Rust rend « non porté » en nommant la fiche
//! 3.25 (la Power de la source pendante que saburo-arasaka modifierait). S'y ajoutent les pas du tour 1 sans rien
//! dû (`start-first-turn-nothing-due`, `end-first-turn-nothing-due`, `end-first-turn-triggers-passed`), le Gear
//! equipped à l'attaquant qui entend sa dépense (`attack-gear-heard-spent`), le {Play} de MaxTac AV
//! (`play-maxtac-av`) et Jackie Welles face cachée entendant un jeu d'Unit ou de Gear bleu (`play-jackie-face-down`,
//! `play-gear-jackie`).

use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/events-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn referee(state: &engine_cyberpunk::state::GameState) -> Referee {
    Referee::new(Chance::for_game(state.seed, None).unwrap())
}

/// Les cas que le Rust ne sert pas, et la fiche qui les portera — le « non porté » doit la nommer.
const NOT_SERVED: &[(&str, &str)] = &[("attack-pepe-saburo", "3.25")];

#[test]
fn les_pas_de_fin_et_de_debut_de_tour_sont_ceux_du_php() {
    let vector = vector();
    let cases = vector["advance"].as_object().unwrap();
    let mut served = 0;
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let expected = case["result"].as_str().unwrap();
        match referee(&state).advance(&state) {
            Ok(Some(step)) => {
                assert_eq!(step.write(), expected, "{name}");
                served += 1;
            }
            Ok(None) => panic!("{name} : aucun pas rendu"),
            Err(other) => panic!("{name} : {other}"),
        }
    }
    // Dix cas écrits à la main, tous servis et comparés à l'octet : rien dû, un moment de fin de tour, un
    // déclencheur créé dû (`fired`), le déclencheur du Rival non dû, `expired` et `lapsed`, un moment de début de
    // tour, un effet « until your next turn » qui finit (`expired`), le tour 1 sans rien dû au pas d'effets de
    // début comme de fin, et le pas `end_of_turn_triggers` déjà pris sans rien dû.
    assert_eq!(served, 10);
    assert_eq!(cases.len(), 10);
}

#[test]
fn les_reponses_qui_entendent_sont_celles_du_php() {
    let vector = vector();
    let cases = vector["answer"].as_object().unwrap();
    let (mut served, mut refused, mut not_served) = (0, 0, 0);
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let seat = case["seat"].as_i64().unwrap();
        let action = case["action"].as_str().unwrap();
        if let Some(fiche) = case["notPorted"].as_str() {
            // Le PHP sert ce cas ; le Rust doit rendre « non porté » en nommant la fiche épinglée.
            assert_eq!(
                NOT_SERVED.iter().find(|(not, _)| not == name).map(|(_, f)| *f),
                Some(fiche),
                "{name}"
            );
            match referee(&state).answer(&state, seat, action) {
                Err(Unserved::NotPorted(not_ported)) => {
                    assert!(
                        not_ported.what.contains(&format!("fiche {fiche}")),
                        "{name} : « {} » ne nomme pas la fiche {fiche}",
                        not_ported.what
                    );
                    not_served += 1;
                }
                other => panic!("{name} : servi ici, le vecteur l'épinglera comme non porté ({other:?})"),
            }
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
    // Dix-huit cas : seize réponses acceptées comparées à l'octet, un refus épinglé à sa règle et sa raison, et
    // `attack-pepe-saburo` rendu « non porté » en nommant la fiche 3.25.
    assert_eq!((served, refused, not_served), (16, 1, 1));
    assert_eq!(cases.len(), 18);
}
