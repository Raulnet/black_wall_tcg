//! Les politiques CPU `baseline` (cyberpunk E11/3.17) : `CpuBehaviour::Baseline->profile()->answer()` comparée à
//! l'octet au vecteur écrit par le moteur PHP (`tests/policy-vector.json`, script du même nom) — l'identifiant de
//! l'action choisie et le nom de CE QUI a répondu (`decided_by`), ou le message du refus, sur des offres écrites à la
//! main qui couvrent les douze genres de demande et les deux formes d'aveu. La route `play`
//! sert ce profil (fiche 4.2) ; ce vecteur-ci couvre les demandes qu'une partie ne pose pas.

use engine_cyberpunk::policy::CpuBehaviour;
use engine_cyberpunk::request::{LegalAction, Offer, PendingRequest, RequestKind};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/policy-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

/// Construit l'offre d'un cas du vecteur — le siège, le genre, les identifiants dans l'ordre servi.
fn offer_of(case: &Value) -> Offer {
    let seat = case["seat"].as_i64().unwrap();
    let kind = RequestKind::parse(case["kind"].as_str().unwrap()).unwrap();
    let ids: Vec<&str> = case["ids"]
        .as_array()
        .unwrap()
        .iter()
        .map(|id| id.as_str().unwrap())
        .collect();
    let actions: Vec<LegalAction> = ids.iter().map(|id| LegalAction::parse(id).unwrap()).collect();
    Offer::new(PendingRequest { seat, kind }, actions, None).unwrap()
}

#[test]
fn les_politiques_baseline_sont_celles_du_php() {
    let vector = vector();
    let profile = CpuBehaviour::Baseline.profile().unwrap();
    let (mut served, mut refused) = (0, 0);
    for (name, case) in vector.as_object().unwrap() {
        let offer = offer_of(case);
        match profile.answer(&offer) {
            Ok(answer) => {
                assert_eq!(answer.action_id, case["actionId"].as_str().unwrap(), "{name}");
                assert_eq!(answer.decided_by, case["decidedBy"].as_str().unwrap(), "{name}");
                served += 1;
            }
            Err(error) => {
                assert_eq!(error.message, case["error"].as_str().unwrap(), "{name}");
                refused += 1;
            }
        }
    }
    // Trente-trois cas écrits à la main : trente-et-un servis, deux refus épinglés au message du PHP.
    assert_eq!((served, refused), (31, 2));
}

#[test]
fn une_offre_d_une_seule_action_n_est_pas_une_decision() {
    // Le vecteur épingle `only_legal_action` pour les offres d'une seule action.
    let vector = vector();
    let profile = CpuBehaviour::Baseline.profile().unwrap();
    for name in ["only-legal-action", "only-legal-action-steal"] {
        let offer = offer_of(&vector[name]);
        let answer = profile.answer(&offer).unwrap();
        assert_eq!(answer.decided_by, "only_legal_action", "{name}");
        assert!(!answer.is_decision(), "{name}");
    }
}

#[test]
fn les_refus_sont_ceux_du_php() {
    // Les deux cas « refused » du vecteur épinglent le message du PHP : `GivesAnswer` qui ne trouve pas son action,
    // `OrderedPolicy::none()` quand aucune action n'a de rang dans l'ordre écrit.
    let vector = vector();
    let profile = CpuBehaviour::Baseline.profile().unwrap();
    for name in ["refused-no-end-react-step", "refused-no-ordered-action"] {
        let offer = offer_of(&vector[name]);
        let error = profile.answer(&offer).unwrap_err();
        assert_eq!(error.message, vector[name]["error"].as_str().unwrap(), "{name}");
    }
}

#[test]
fn l_ordre_des_octets_ne_change_pas_la_reponse() {
    // `Offer::new` (comme le constructeur PHP) TRIE par identifiant toute offre qui n'est pas une offre d'effet :
    // sur les paires « reversed » d'une demande triée, les deux offres arrivent dans le même ordre à la politique —
    // c'est le tri de l'offre qui est prouvé là, pas la politique. Seules les offres SERVIES (d'effet, non triées)
    // exercent la politique dans deux ordres réellement différents : `apply-effect` et `highest-number`.
    // Ce qui prouve l'ordre propre des politiques, ce sont les cas où il contredit l'ordre des octets (`d4` avant
    // `d10`, `l2` avant `l10`), épinglés par les cas du vecteur lui-même.
    let vector = vector();
    let profile = CpuBehaviour::Baseline.profile().unwrap();
    let pairs = [
        ("go-first", "go-first-reversed"),
        ("apply-effect", "apply-effect-reversed"),
        ("roll-smallest-gig", "roll-smallest-gig-reversed"),
        ("steal-first-gig", "steal-first-gig-reversed"),
        ("sell-before-play", "sell-before-play-reversed"),
        ("highest-number", "highest-number-reversed"),
    ];
    for (direct, reversed) in pairs {
        let a = profile.answer(&offer_of(&vector[direct])).unwrap();
        let b = profile.answer(&offer_of(&vector[reversed])).unwrap();
        assert_eq!(a.action_id, b.action_id, "{direct} vs {reversed}");
        assert_eq!(a.decided_by, b.decided_by, "{direct} vs {reversed}");
    }
}
