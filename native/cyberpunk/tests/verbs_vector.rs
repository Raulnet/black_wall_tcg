//! Les verbes du terrain (cyberpunk E11/3.22) comparés à l'octet au vecteur écrit par le moteur PHP
//! (`tests/verbs-vector.json`, script du même nom) : les pas `resolve_instruction` de `ready`, `spend`,
//! `defeat`, `gain_power`, `lose_power`, `give`, `have`, `equip`, `play` et `call` sur des états écrits à la
//! main, et le `give` de « these effects » avec le choix `instead` qui suit.
//!
//! Les cas servis couvrent les branches que le harnais de parité ne rencontre JAMAIS — zéro occurrence,
//! l'aveu nommé que ce vecteur couvre : le verbe `equip` entier, les deux formes de `gain_power` (la valeur
//! d'un Gig mesuré, le coût de la carte nommée — zéro occurrence du verbe entier), le repli de `power` sur la
//! power mémorisée d'une source partie, le `give` de mot-clef, le don vide, le `have` sans `while` ni
//! `forEach`, le `call` qui retourne une Legend et ses deux sauts, le `spend` entendu avec un effet en
//! attente, le `ready` exclu par une interdiction qui nomme ses cartes, la défaite d'une pièce déjà partie
//! avec son porteur, le `play` payé (toutes les occurrences du harnais sont gratuites) et ses refus (Legend,
//! hors main/trash/deck, impayable, carte absente), et le `give` de « these effects » dont le choix `instead`
//! suit, tenu ou non.
//!
//! Les cas que ce port ne sert pas y épinglent ce que le PHP rend : le test assert le « non porté » qui nomme
//! la fiche qui les portera — le `ready` sous une interdiction lue par une classe (3.27). La défaite
//! rencontrant le remplacement du DEADMAN TRANSMITTER, autrefois refusée en nommant la fiche 3.26, y est
//! SERVIE depuis elle (`verb-defeat-deadman-open`) et comparée à l'octet. La marque « your first … each turn »
//! à écrire (`verb-play-gestures-guard`) et la dépense des effets « your next Program »
//! (`verb-play-program-next-program`), autrefois refusés en nommant la fiche 3.25, y sont SERVIS depuis elle
//! (`Gestures::played()` puis `Gestures::next()`) et comparés à l'octet. Le texte d'un Program joué, rattaché
//! à la 3.21 (proposition de la review 3.22), y est servi depuis la 3.21 et comparé à l'octet. Depuis la
//! review 3.25 (A5), le `play` payant y est prouvé sous un coût changé : son offre `choose_targets` filtrée
//! par `PayableTargets` au coût que les effets donnent (`offer-play-payable-changed`, section `offer`) et son
//! paiement réduit (`verb-play-paid-reduced`).

use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/verbs-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn referee(state: &engine_cyberpunk::state::GameState) -> Referee {
    Referee::new(Chance::for_game(state.seed, None).unwrap())
}

/// Les cas que ce port ne sert pas, et ce que le « non porté » doit nommer — la fiche qui portera la
/// lecture. `verb-play-program-text` n'y est plus depuis la 3.21 : le texte d'un Program joué par un
/// effet y est servi (proposition de la review 3.22) et comparé à l'octet ; `verb-ready-forbidden-class`
/// n'y est plus depuis la 3.27 : le `ready` sous une interdiction lue par une classe y est servi et
/// comparé à l'octet. Depuis les fiches 3.25 et 3.26, la marque « your first … each turn », la dépense
/// « your next Program » et la défaite rencontrant un remplacement y sont servis aussi : plus aucun cas
/// ne reste « non porté ».
const NOT_SERVED: &[(&str, &str)] = &[];

#[test]
fn les_verbes_du_terrain_sont_ceux_du_php() {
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
                    "{name} : « {} » ne nomme pas {}",
                    not_ported.what,
                    fiche.1
                );
                not_served += 1;
            }
            Err(other) => panic!("{name} : {other}"),
        }
    }
    // Trente-deux cas écrits à la main : trente-deux pas servis comparés à l'octet — dont le verbe `equip`
    // entier, les deux formes de `gain_power`, le `call` qui retourne une Legend, le `spend` entendu avec
    // un effet en attente, le `ready` exclu par une interdiction qui nomme ses cartes, le `ready` sous une
    // interdiction lue par une classe (depuis la 3.27, `verb-ready-forbidden-class`, et depuis la review
    // 3.27 C4 `verb-ready-forbidden-class-rival`, `verb-ready-forbidden-class-friendly` et
    // `verb-ready-forbidden-class-seat` — la classe « rival Units » de pacifica-netrunner lue sans carte
    // nommée, qui couvre l'Unit rivale du contrôleur, pas son amie, le siège passé à `forbids` étant celui
    // de la carte), le `play` payé et
    // ses refus, le `give` de « these effects » avec le choix `instead` tenu ou non, depuis la review
    // 3.22 la branche `ref` de `Counted::times` (`verb-give-foreach-ref`), la power courante d'une source
    // avec Gear équipé (`verb-lose-power-current`) et le canal `skipped` d'un Gear à ligne héritée non
    // exécutée (`verb-play-gear-skipped-equip`), depuis la 3.21 le texte d'un Program joué par un
    // effet (`verb-play-program-text`, proposition de la review 3.22), et depuis la fiche 3.25 la marque
    // « your first … each turn » écrite par `Gestures::played()` (`verb-play-gestures-guard`), la
    // dépense des effets « your next Program » (`verb-play-program-next-program`, la divergence latente
    // de la review, section 1, fermée dans l'ordre de lecture du PHP) et, depuis la review 3.25 (A5.2), le
    // paiement RÉDUIT d'un `play` payant sous « your next Program » (`verb-play-paid-reduced`), et depuis la fiche 3.26 le `defeat` qui rencontre le remplacement du DEADMAN TRANSMITTER (`verb-defeat-deadman-open`)
    // —, et depuis la review 4.1 (P3) les deux contre-cas des parties posées : le pay REFUSÉ d'el-sombrero,
    // le gain lié `if_you_do` passé (`verb-gain-power-pay-refused`), et le gain de sasha sans la liaison de
    // son antécédent (`verb-gain-power-cost-sans-liaison`, `done: false`) —, aucun non porté.
    assert_eq!((served, not_served), (34, 0));
    assert_eq!(cases.len(), 34);
}

#[test]
fn l_offre_du_play_payant_est_filtree_au_cout_change() {
    // Review 3.25, A5.1 — `offer-play-payable-changed` : le `choose_targets` du « Play a Program from your
    // trash » (alt-cunningham L1) sous l'effet « your next Program » (−1, plancher 1) offre les DEUX Programs
    // du trash — take-control (2 €$, coût changé 1) et appetite-for-destruction (3 €$, coût changé 2), 2 €$
    // payables —, quand le coût imprimée écarterait appetite (3 > 2). Comparé à l'octet.
    let vector = vector();
    let cases = vector["offer"].as_object().unwrap();
    let mut served = 0;
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let expected = case["result"].as_str().unwrap();
        let offer = referee(&state)
            .offer(&state)
            .unwrap_or_else(|not_ported| panic!("{name} : {not_ported}"))
            .unwrap_or_else(|| panic!("{name} : aucune offre"));
        assert_eq!(format!("{{\"offer\":{}}}", offer.write()), expected, "{name}");
        served += 1;
    }
    assert_eq!(served, 1);
    assert_eq!(cases.len(), 1);
}
