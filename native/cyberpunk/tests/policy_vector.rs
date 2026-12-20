//! Les politiques CPU `baseline` (cyberpunk E11/3.17) : `CpuBehaviour::Baseline->profile()->answer()` comparée à
//! l'octet au vecteur écrit par le moteur PHP (`tests/policy-vector.json`, script du même nom) — l'identifiant de
//! l'action choisie et le nom de CE QUI a répondu (`decided_by`), sur des offres écrites à la main qui couvrent les
//! douze genres de demande et les deux formes d'aveu. Aucune route ne sert encore le profil (le branchement est la
//! fiche 4.1/4.2) : le vecteur est la parité.

use engine_cyberpunk::policy::CpuBehaviour;
use engine_cyberpunk::request::{LegalAction, Offer, PendingRequest, RequestKind};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/policy-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

#[test]
fn les_politiques_baseline_sont_celles_du_php() {
    let vector = vector();
    let profile = CpuBehaviour::Baseline.profile().unwrap();
    let mut count = 0;
    for (name, case) in vector.as_object().unwrap() {
        let seat = case["seat"].as_i64().unwrap();
        let kind = RequestKind::parse(case["kind"].as_str().unwrap()).unwrap();
        let ids: Vec<&str> = case["ids"]
            .as_array()
            .unwrap()
            .iter()
            .map(|id| id.as_str().unwrap())
            .collect();
        let actions: Vec<LegalAction> = ids
            .iter()
            .map(|id| LegalAction::parse(id).unwrap())
            .collect();
        let offer = Offer::new(PendingRequest { seat, kind }, actions, None).unwrap();
        let answer = profile.answer(&offer).unwrap();
        assert_eq!(answer.action_id, case["actionId"].as_str().unwrap(), "{name}");
        assert_eq!(answer.decided_by, case["decidedBy"].as_str().unwrap(), "{name}");
        count += 1;
    }
    // Trente-et-un cas écrits à la main, tous servis.
    assert_eq!(count, 31);
}

#[test]
fn une_offre_d_une_seule_action_n_est_pas_une_decision() {
    // Le vecteur épingle `only_legal_action` pour les offres d'une seule action.
    let vector = vector();
    let profile = CpuBehaviour::Baseline.profile().unwrap();
    for name in ["only-legal-action", "only-legal-action-steal"] {
        let case = &vector[name];
        let seat = case["seat"].as_i64().unwrap();
        let kind = RequestKind::parse(case["kind"].as_str().unwrap()).unwrap();
        let ids: Vec<&str> = case["ids"]
            .as_array()
            .unwrap()
            .iter()
            .map(|id| id.as_str().unwrap())
            .collect();
        let actions: Vec<LegalAction> = ids
            .iter()
            .map(|id| LegalAction::parse(id).unwrap())
            .collect();
        let offer = Offer::new(PendingRequest { seat, kind }, actions, None).unwrap();
        let answer = profile.answer(&offer).unwrap();
        assert_eq!(answer.decided_by, "only_legal_action", "{name}");
        assert!(!answer.is_decision(), "{name}");
    }
}

#[test]
fn l_ordre_de_construction_ne_change_pas_la_reponse() {
    // Les cas « reversed » du vecteur prouvent que l'ordre de construction de l'offre ne change pas la réponse,
    // pour les politiques qui suivent un ordre écrit (jamais pour FirstServed, où la place EST l'ordre).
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
        let answer_of = |name: &str| {
            let case = &vector[name];
            let seat = case["seat"].as_i64().unwrap();
            let kind = RequestKind::parse(case["kind"].as_str().unwrap()).unwrap();
            let ids: Vec<&str> = case["ids"]
                .as_array()
                .unwrap()
                .iter()
                .map(|id| id.as_str().unwrap())
                .collect();
            let actions: Vec<LegalAction> = ids
                .iter()
                .map(|id| LegalAction::parse(id).unwrap())
                .collect();
            let offer = Offer::new(PendingRequest { seat, kind }, actions, None).unwrap();
            profile.answer(&offer).unwrap()
        };
        let a = answer_of(direct);
        let b = answer_of(reversed);
        assert_eq!(a.action_id, b.action_id, "{direct} vs {reversed}");
        assert_eq!(a.decided_by, b.decided_by, "{direct} vs {reversed}");
    }
}
