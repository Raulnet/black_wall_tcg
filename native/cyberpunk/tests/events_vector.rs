//! Les événements entendus (cyberpunk E11/3.29) comparés à l'octet au vecteur écrit par le moteur PHP
//! (`tests/events-vector.json`, script du même nom) : les pas `end_of_turn_triggers` (moment, déclencheur créé dû —
//! `fired` —, déclencheur du Rival non dû), `end_of_turn_effects` (rien dû, `expired` et `lapsed`) et
//! `start_of_turn_effects` (moment, `expired`) ; les réponses dont le geste entend quelque chose — le {ATTACK} qui
//! se pend (pepe-najarro), le Gear hérité (kiroshi-optics), la dépense et sa marque `first_time_each_turn`
//! (rita-wheeler), « When a friendly ARASAKA Unit attacks » rencontrée et non rencontrée
//! (yorinobu-arasaka-embracing-destruction), le {Play} entendu par Jackie Welles de la main (marque seule) et du
//! terrain (marque et pendant), la Legend dépensée pour payer entendue par un Gear equipped (zetatech-faceplate,
//! une Unit jouée `play-unit-heard-spent` comme un Gear `play-gear-heard-spent`), le jet entendu par Kerry
//! Eurodyne (`roll_in` puis `roll`) et le jet du Rival, l'usage de {Blocker} entendu par
//! goro-takemura-vengeful-bodyguard (même siège) et non entendu (Rival) —, et un refus épinglé à sa règle et sa
//! raison. Ces chemins ont ZERO occurrence comparée au harnais de parité : c'est l'aveu nommé que ce vecteur couvre.
//! Les cas `attack-pepe-saburo` (la Power de la source pendante que saburo-arasaka modifie, lue par
//! `PersistentPower::modifiers()`) et `play-gear-inherited-skipped` (le canal `skipped` non vide : le PHP sert le
//! jeu de Zhuo: Maine's Answer et nomme sa ligne héritée sautée, `genre: equip`, 11.9.4, lu par
//! `Persistents::inheritsUnexecuted()`), autrefois « non porté » en nommant la fiche 3.25, y sont SERVUS depuis
//! elle et comparés à l'octet. S'y ajoutent les pas du tour 1 sans rien
//! dû (`start-first-turn-nothing-due`, `end-first-turn-nothing-due`, `end-first-turn-triggers-passed`), le Gear
//! equipped à l'attaquant qui entend sa dépense (`attack-gear-heard-spent`), le {Play} de MaxTac AV
//! (`play-maxtac-av`) et Jackie Welles face cachée entendant un jeu d'Unit ou de Gear bleu (`play-jackie-face-down`,
//! `play-gear-jackie`).

use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/events-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn referee(state: &engine_cyberpunk::state::GameState) -> Referee {
    Referee::new(Chance::for_game(state.seed, None).unwrap())
}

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
    // Vingt cas écrits à la main, tous servis et comparés à l'octet : rien dû, un moment de fin de tour, un
    // déclencheur créé dû (`fired`), le déclencheur du Rival non dû, `expired` et `lapsed`, un moment de début de
    // tour, un effet « until your next turn » qui finit (`expired`), le tour 1 sans rien dû au pas d'effets de
    // début comme de fin, et le pas `end_of_turn_triggers` déjà pris sans rien dû ; puis les déclencheurs créés
    // entendus (`fight-awaited-met`, marge atteinte et manquée, marque `since: resolution`), un {DEFEATED}
    // equipped à l'Unit vaincue, le quantifieur `another` qui s'exclut lui-même, les échéances `end_of_your_turn`
    // dû et expiré, `end_of_this_turn` d'un autre tour, et une liste mêlée d'effets à durée (4 finissent,
    // 2 restent).
    assert_eq!(served, 20);
    assert_eq!(cases.len(), 20);
}

#[test]
fn les_reponses_qui_entendent_sont_celles_du_php() {
    let vector = vector();
    let cases = vector["answer"].as_object().unwrap();
    let (mut served, mut refused) = (0, 0);
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let seat = case["seat"].as_i64().unwrap();
        let action = case["action"].as_str().unwrap();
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
    // Vingt-quatre cas : vingt-trois réponses acceptées comparées à l'octet — dont `attack-pepe-saburo` (la Power
    // de la source pendante lue modifiée, `PersistentPower::modifiers()`) et `play-gear-inherited-skipped` (le
    // canal `skipped` non vide que le PHP rend : la ligne héritée de Zhuo sautée, `genre: equip`, 11.9.4), servis
    // depuis la fiche 3.25 —, et un refus épinglé à sa règle et sa raison.
    assert_eq!((served, refused), (23, 1));
    assert_eq!(cases.len(), 24);
}
