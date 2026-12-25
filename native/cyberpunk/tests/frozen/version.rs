//! Les empreintes des vecteurs figés ont été prises sous l'état 1.16. Une réponse y est donc hachée sous ce numéro : c'est
//! le seul octet que la 1.17 y change (cyberpunk E14/4.3, ADR 0907), et une empreinte tenue le prouve. Le numéro servi est
//! tenu par les vecteurs écrits en clair.

use engine_cyberpunk::state::CURRENT;

/// La réponse telle que l'empreinte figée l'a lue ; elle porte au moins un état versionné.
pub fn as_hashed(answer: &str) -> String {
    let served = format!(r#""version":"{CURRENT}""#);
    assert!(answer.contains(&served), "aucun état versionné à relire sous la 1.16");

    answer.replace(&served, r#""version":"1.16""#)
}
