//! Les remplacements (cyberpunk E11/3.26) comparés à l'octet au vecteur écrit par le moteur PHP
//! (`tests/replacements-vector.json`, script du même nom) : ce que `Game/Effect/Replacement/` porte — la
//! rencontre, le passage, l'ouverture, l'ordre entre plusieurs remplacements d'une même action, ce qui
//! empêche et ce qui finit — sur des états écrits à la main, relus par les routes `advance`,
//! `legal-actions` et `answer` du moteur Rust.
//!
//! Le vecteur couvre d'abord la branche que le harnais de parité ne rencontre JAMAIS — zéro occurrence,
//! l'aveu nommé : le pas `ask_replacement_order` (registre `effect_step/ask_replacement_order`, 0
//! occurrence), qu'une action rencontrant deux remplacements non décidés de même sorte prend au lieu d'en
//! ouvrir un (10.28.1, E8/2.23.4), par l'exécuteur (`order-asked-executor`) et par le pas de vol
//! (`order-asked-steal-step`). Le harnais ne meet que la DEMANDE `order_replacements` (1 occurrence,
//! enveloppé dans le pas `fight` de la fixture `cyberpunk-replacements`), jamais le pas.
//!
//! La chaîne `open-one` → `optional-asked` → `discard-asked` → `discard-done` → `prevents-cannot` →
//! `finished-applied` (et son jumeau refusé `passed-declined` → `finished-declined`) dérive chaque état du
//! pas précédent rendu par le PHP : chaque pas y est comparé à l'octet depuis son propre état d'entrée —
//! une lecture fausse de l'ouverture, du « may », du `discard`, de `prevents()` ou de `finished()` change
//! les octets. Les réponses épinglent le jugement des offres : `r0` et `r1` gardent des marques
//! différentes, `r5` hors offre et le mauvais siège sont refusés, le `choose_targets` du `discard` retient
//! la carte dont le coût égale la valeur du Gig et refuse l'autre.
//!
//! Ajoutés par la review : la chaîne DEADMAN jusqu'au bout (`deadman-open` → `deadman-defeat-gear` →
//! `deadman-finished` appliquée sans « may » → `deadman-resumed`, l'effet suspendu repris et sa défaite
//! remplacée) ; l'ordre pour une DÉFAITE par l'exécuteur (`deadman-order-asked`) et au premier passage du
//! combat (`deadman-order-fight`, enveloppé dans le pas `fight`) avec offre, réponses et reprise
//! (`deadman-order-fight-open` sans `at` → `deadman-order-fight-resumed` toutes marques décidées) ;
//! l'ouverture du remplacement choisi après `apply_replacement:r1` (`order-chosen-open`) ; et les
//! désignations non canoniques (`r00`, `r01`, `r2`, nue, deux-points vide, deux désignations) refusées avec
//! le message exact du PHP.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/replacements-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn handle(route: GameRoute, payload: &Value, extra: Value) -> Outcome {
    let mut body = json!({ "state": { "version": CURRENT, "payload": payload } });
    if route != GameRoute::LegalActions {
        body.as_object_mut().unwrap().insert("declared".to_owned(), Value::Null);
    }
    if let Value::Object(more) = extra {
        body.as_object_mut().unwrap().extend(more);
    }
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest { route, body })
}

fn advance(payload: &Value) -> Outcome {
    handle(GameRoute::Advance, payload, json!({}))
}

fn offer(payload: &Value) -> Outcome {
    handle(GameRoute::LegalActions, payload, json!({}))
}

fn answer(payload: &Value, seat: i64, action: &str) -> Outcome {
    handle(GameRoute::Answer, payload, json!({"seat": seat, "action": action}))
}

fn text(outcome: Outcome) -> String {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    text.as_str().to_owned()
}

fn payload(case: &Value) -> Value {
    serde_json::from_str(case["state"].as_str().unwrap()).unwrap()
}

/// Le corps du pas que le moteur Rust SERT sur l'état du cas, relu dans sa réponse — ce que le test
/// assert en plus des octets (`stepTaken` enveloppe le corps dans `step`, à côté de `skipped` et de
/// l'état).
fn step_served(case: &Value) -> Value {
    let taken: Value = serde_json::from_str(&text(advance(&payload(case)))).unwrap();
    taken["step"].clone()
}

#[test]
fn les_pas_des_remplacements_sont_ceux_du_php() {
    let vector = vector();
    let cases = vector["advance"].as_object().unwrap();
    let mut served = 0;
    for (name, case) in cases {
        assert_eq!(
            text(advance(&payload(case))),
            case["result"].as_str().unwrap(),
            "{name}"
        );
        served += 1;
    }
    // Vingt et un pas servis comparés à l'octet : les deux `ask_replacement_order` que le harnais ne meet
    // jamais (par l'exécuteur et par le pas de vol), la chaîne d'un remplacement unique — ouverture, « may »
    // demandé, `choose_targets` du `discard`, `discard` résolu, « the Gig isn't stolen » empêché, fin
    // appliquée — avec son jumeau refusé (instruction liée passée, fin refusée), la chaîne DEADMAN jusqu'au
    // bout (ouverture, défaite du Gear, fin appliquée sans « may », effet suspendu repris et défaite
    // remplacée), l'ordre pour une défaite par l'exécuteur et au combat avec sa reprise (ouverture sans
    // `at`, défaite du Gear, fin appliquée, combat repris toutes marques décidées), et l'ouverture du
    // remplacement choisi après `apply_replacement:r1`.
    assert_eq!(served, 21);
    assert_eq!(cases.len(), 21);
}

#[test]
fn le_pas_ask_replacement_order_est_servi_la_ou_le_harnais_ne_le_meet_jamais() {
    // L'aveu nommé du registre (`effect_step/ask_replacement_order`, 0 occurrence) : le pas est servi, et
    // ce n'est pas un `open_replacement` — deux remplacements non décidés de même action sont rencontrés,
    // aucun ne s'ouvre, l'ordre est demandé au joueur affecté (10.28.1).
    let vector = vector();
    for name in ["order-asked-executor", "order-asked-steal-step"] {
        let step = step_served(&vector["advance"][name]);
        assert_eq!(step["step"], json!("ask_replacement_order"), "{name}");
        assert_eq!(step["revealed"]["request"], json!("order_replacements"), "{name}");
        let marks = step["revealed"]["replacements"].as_array().unwrap();
        assert_eq!(marks.len(), 2, "{name} : deux remplacements rencontrés");
        assert!(marks.iter().all(|mark| mark["applied"].is_null()), "{name}");
    }
}

#[test]
fn ce_qui_empeche_et_ce_qui_finit_sont_lus_comme_le_php() {
    // `prevents()` (E8/2.21, ADR 0528) : « the Gig isn't stolen » lie le dé de l'événement et l'empêche —
    // le pas montre `prevented`, pas un `steal` résolu.
    let vector = vector();
    let prevented = step_served(&vector["advance"]["prevents-cannot"]);
    assert_eq!(prevented["step"], json!("resolve_instruction"));
    assert_eq!(prevented["revealed"]["verb"], json!("steal"));
    assert_eq!(prevented["revealed"]["prevented"], json!(true));
    // `finished()` : la marque est décidée appliquée quand la liaison de l'instruction qui remplace est
    // écrite, refusée dans le jumeau où le « may » a été décliné — deux verdicts différents.
    let applied = step_served(&vector["advance"]["finished-applied"]);
    assert_eq!(applied["step"], json!("finish_effect"));
    assert_eq!(applied["revealed"]["replacement"]["applied"], json!(true));
    let declined = step_served(&vector["advance"]["finished-declined"]);
    assert_eq!(declined["step"], json!("finish_effect"));
    assert_eq!(declined["revealed"]["replacement"]["applied"], json!(false));
}

#[test]
fn les_offres_et_les_reponses_sont_celles_du_php() {
    let vector = vector();
    let cases = vector["offer"].as_object().unwrap();
    let (mut offers, mut answered, mut refused) = (0, 0, 0);
    for (name, case) in cases {
        let payload = payload(case);
        assert_eq!(
            text(offer(&payload)),
            case["offer"].as_str().unwrap(),
            "{name}, l'offre"
        );
        offers += 1;
        for expected in case["answers"].as_array().unwrap() {
            let seat = expected["seat"].as_i64().unwrap();
            let action = expected["action"].as_str().unwrap();
            let outcome = answer(&payload, seat, action);
            if let Some(result) = expected["result"].as_str() {
                assert_eq!(text(outcome), result, "{name}, {action}");
                answered += 1;
                continue;
            }
            let refusal = &expected["refusal"];
            assert_eq!(
                outcome,
                Outcome::Refused(Refusal {
                    code: "action_refused".to_owned(),
                    rule: refusal["rule"].as_str().map(str::to_owned),
                    message: refusal["message"].as_str().unwrap().to_owned(),
                }),
                "{name}, {action}"
            );
            refused += 1;
        }
    }
    // Cinq offres comparées à l'octet : l'ordre des remplacements d'un vol (r0, r1 offerts), le « may »
    // (apply_effect, decline_effect), le `choose_targets` du `discard` (la carte au coût égal à la valeur
    // du Gig, `choose_no_target` en dernier), l'ordre pour une défaite par l'exécuteur et celui du combat ;
    // neuf réponses acceptées comparées à l'octet et onze refusées — r5 et r2 hors offre, les désignations
    // non canoniques (r00, r01, nue, deux-points vide, deux désignations), les mauvais sièges, la carte au
    // coût différent.
    assert_eq!(offers, 5);
    assert_eq!((answered, refused), (9, 11));
}

#[test]
fn la_chaine_deadman_va_jusquau_bout_sans_may() {
    // Review 3.26, point 2 : le remplacement OBLIGATOIRE du DEADMAN TRANSMITTER résolu jusqu'au bout.
    let vector = vector();
    let opened = step_served(&vector["advance"]["deadman-open"]);
    assert_eq!(opened["step"], json!("open_replacement"));
    assert_eq!(opened["revealed"]["optional"], json!(false), "sans « may » nulle part");
    assert_eq!(
        opened["revealed"]["suspended"],
        json!(true),
        "l'effet de la défaite suspendu"
    );
    // L'instruction « defeat its DEADMAN TRANSMITTER instead » résout : le Gear part au trash.
    let gear = step_served(&vector["advance"]["deadman-defeat-gear"]);
    assert_eq!(gear["step"], json!("resolve_instruction"));
    assert_eq!(gear["revealed"]["verb"], json!("defeat"));
    assert_eq!(gear["revealed"]["defeated"][0]["card"], json!("s1-g1"));
    // `finished()` décide la marque APPLICÉE (effect/replacement.rs ↔ Replacements.php:236).
    let finished = step_served(&vector["advance"]["deadman-finished"]);
    assert_eq!(finished["step"], json!("finish_effect"));
    assert_eq!(finished["revealed"]["replacement"]["applied"], json!(true));
    // L'effet suspendu reprend : sa défaite est REMPLACÉE, la Unit n'est pas vaincue.
    let resumed = step_served(&vector["advance"]["deadman-resumed"]);
    assert_eq!(resumed["step"], json!("resolve_instruction"));
    assert_eq!(resumed["revealed"]["defeated"], json!([]));
    assert_eq!(resumed["revealed"]["replaced"][0]["verb"], json!("defeat"));
}

#[test]
fn l_ordre_pour_une_defaite_est_demande_par_effet_et_au_combat() {
    // Review 3.26, point 3 : `order_replacements` pour une DÉFAITE, deux chemins.
    let vector = vector();
    // Par l'exécuteur (effect/verbs.rs -> replaced_of) : le pas `ask_replacement_order`.
    let asked = step_served(&vector["advance"]["deadman-order-asked"]);
    assert_eq!(asked["step"], json!("ask_replacement_order"));
    assert_eq!(asked["revealed"]["action"]["verb"], json!("defeat"));
    assert_eq!(asked["revealed"]["replacements"].as_array().unwrap().len(), 2);
    // Au premier passage du combat (turn/fight.rs ↔ Turn/Fight.php:56-96) : le pas `fight` ENVELOPPE la
    // demande — revealed.replacement porte request, les marques gardent le combat perdu dans `fight`.
    let fight = step_served(&vector["advance"]["deadman-order-fight"]);
    assert_eq!(fight["step"], json!("fight"));
    assert_eq!(fight["revealed"]["replacement"]["request"], json!("order_replacements"));
    // Les marques de l'ÉTAT gardent le combat perdu dans `fight` (1.15) — le revealed ne le montre pas.
    let taken: Value =
        serde_json::from_str(&text(advance(&payload(&vector["advance"]["deadman-order-fight"])))).unwrap();
    assert_eq!(
        taken["state"]["payload"]["effects"]["replaced"][0]["fight"]["attacker"],
        json!("s0-m90")
    );
    // Après la réponse r0, la reprise du combat ouvre le choisi SANS `at` (rien à suspendre)…
    let open = step_served(&vector["advance"]["deadman-order-fight-open"]);
    assert_eq!(open["step"], json!("open_replacement"));
    assert!(
        open["revealed"].get("at").is_none(),
        "pas de `at` sur le chemin du combat"
    );
    assert_eq!(open["revealed"]["suspended"], json!(false));
    assert_eq!(open["revealed"]["card"], json!("s1-g1"));
    // … puis le combat REPREND toutes marques décidées (Fight::resumed, turn/fight.rs:283) : la défaite
    // du perdant est remplacée, `defeated` vide.
    let resumed = step_served(&vector["advance"]["deadman-order-fight-resumed"]);
    assert_eq!(resumed["step"], json!("fight"));
    assert_eq!(resumed["revealed"]["defeated"], json!([]));
    assert_eq!(resumed["revealed"]["replaced"][0]["verb"], json!("defeat"));
}

#[test]
fn la_reponse_choisie_ouvre_le_remplacement_choisi() {
    // Review 3.26, point 4 : après `apply_replacement:r1` sur l'ordre d'un vol, l'ÉTAT garde la marque
    // choisie (comparé à l'octet dans les_offres_et_les_reponses) et le pas suivant OUVRE ce remplacement.
    let vector = vector();
    let opened = step_served(&vector["advance"]["order-chosen-open"]);
    assert_eq!(opened["step"], json!("open_replacement"));
    assert_eq!(
        opened["revealed"]["card"],
        json!("s1-m91"),
        "le choisi, pas le premier rencontré"
    );
    assert_eq!(opened["revealed"]["suspended"], json!(true));
}

#[test]
fn les_designations_non_canoniques_sont_refusees_au_message_du_php() {
    // Review 3.26, point 5 : `Offer::judge()` n'accepte que l'égalité d'identifiant avec une action de
    // l'offre — r00, r01, r2, l'action nue, le deux-points vide et deux désignations sont refusés, avec
    // les deux messages exacts du PHP (comparés octet par octet dans les_offres_et_les_reponses).
    let vector = vector();
    let case = &vector["offer"]["deadman-order-offer"];
    let payload = payload(case);
    // Ce que le moteur SERT pour chaque réponse, comparé au message EXACT du PHP, action par action :
    // une désignation non canonique est refusée, jamais acceptée, et le refus nomme l'action fautive.
    let mut refused = 0;
    for expected in case["answers"].as_array().unwrap() {
        let action = expected["action"].as_str().unwrap();
        let seat = expected["seat"].as_i64().unwrap();
        let outcome = answer(&payload, seat, action);
        if let Some(r) = expected["refusal"].as_object() {
            let Outcome::Refused(refusal) = outcome else {
                panic!("{action} : accepté alors que le PHP refuse ({outcome:?})")
            };
            assert_eq!(refusal.message, r["message"].as_str().unwrap(), "{action}");
            assert_eq!(refusal.rule.as_deref(), r["rule"].as_str(), "{action}");
            refused += 1;
        }
    }
    assert_eq!(refused, 7, "sept refus épinglés dans ce cas");
}

#[test]
fn l_ordre_choisi_garde_la_marque_nommee_et_retire_les_autres() {
    // `ReplacementOrder::chosen()` : `r0` et `r1` acceptées rendent deux états DIFFÉRENTS — la marque
    // gardée n'est pas la même, les autres non décidées de même action sont retirées. Le cas discrimine :
    // une lecture qui garderait la première marque dans les deux cas rendrait des octets égaux.
    let vector = vector();
    let case = &vector["offer"]["order-asked-offer"];
    let payload = payload(case);
    let first = text(answer(&payload, 1, "apply_replacement:r0"));
    let second = text(answer(&payload, 1, "apply_replacement:r1"));
    assert_ne!(first, second, "r0 et r1 doivent garder des marques différentes");
    let kept = |result: &str| -> String {
        let answered: Value = serde_json::from_str(result).unwrap();
        answered["state"]["payload"]["effects"]["replaced"][0]["card"]
            .as_str()
            .unwrap()
            .to_owned()
    };
    assert_eq!(kept(&first), "s1-m90");
    assert_eq!(kept(&second), "s1-m91");
}
