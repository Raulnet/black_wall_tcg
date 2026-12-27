//! La main de départ dans les comptes (cyberpunk E14/2.4) : des mains lues à la main dans deux parties, puis ce qu'elles ne
//! montrent pas.
//!
//! <a id="a-la-main"></a>
//! **Comment l'attendu a été établi** : en lisant la trace des parties — la zone `hand` que laissent `shuffle_and_draw`
//! (7.9.1) et `mulligan_redraw` (7.9.3.3), et le vainqueur de leur fin —, le type de chaque carte étant la section
//! qui la porte dans la liste du deck (`Units`, `Gears`, `Programs`). Il a été écrit avant que le compteur existe ; aucun
//! nombre n'est recopié de lui. `baseline` ne change jamais sa main : les mulligans sont imposés ([`Imposed`]).

use super::tests::{BASELINE, games, sums};
use super::*;
use crate::setup::{Imposed, OpeningHand};
use crate::whole_game::{self, MAX_TURNS};

const KEPT: Option<OpeningHand> = None;
const CHANGED: Option<OpeningHand> = Some(OpeningHand::Mulligan);

fn counted(origin: &GameState, hands: [Option<OpeningHand>; 2], deck: i64) -> PositionCount {
    let imposed = Imposed { hands, first: None };
    let played = whole_game::play_counted(origin, imposed, BASELINE, deck, "", MAX_TURNS);

    played.unwrap().2.position
}

/// `kept 1/1` — les parties et les victoires de chaque sort qui en a.
fn fates(fates: &Fates) -> String {
    let named = [
        ("kept", fates.kept),
        ("mulliganed", fates.mulliganed),
        ("received", fates.received),
    ];
    let counted = named.iter().filter(|(_, one)| *one != Outcome::default());
    let written: Vec<String> = counted
        .map(|(name, one)| format!("{name} {}/{}", one.games, one.wins))
        .collect();

    written.join(", ")
}

fn hands(count: &OpeningHandCount) -> Vec<String> {
    let hands = count.hands.iter();
    let shapes = count.shapes.iter();
    hands
        .map(|(hand, one)| format!("{} : {}", hand.join(" + "), fates(one)))
        .chain(shapes.map(|(shape, one)| {
            let Shape { units, gears, programs } = shape;
            format!("{units} U, {gears} G, {programs} P : {}", fates(one))
        }))
        .collect()
}

fn presence(count: &OpeningHandCount) -> Vec<String> {
    count
        .presence
        .iter()
        .map(|(card, one)| format!("{card} : {}", fates(one)))
        .collect()
}

/// Graine 47, siège 0 (`ola_rry`) : gagnée, sa main gardée comme sa main changée. Satori y est en deux exemplaires.
#[test]
fn la_main_d_une_partie_de_reference_est_celle_lue_a_la_main() {
    let (origin, _) = games().swap_remove(0);

    let kept = counted(&origin, [KEPT, KEPT], 0).opening_hand.unwrap();
    assert_eq!(
        hands(&kept),
        [
            "industrial-assembly + over-the-edge + rockn-rockerboy + satori-sword-of-saburo + satori-sword-of-saburo \
             + yorinobu-arasaka-steel-dragon : kept 1/1",
            "2 U, 2 G, 2 P : kept 1/1",
        ]
    );
    assert_eq!(
        presence(&kept),
        [
            "industrial-assembly : kept 1/1",
            "over-the-edge : kept 1/1",
            "rockn-rockerboy : kept 1/1",
            "satori-sword-of-saburo : kept 1/1",
            "yorinobu-arasaka-steel-dragon : kept 1/1",
        ]
    );

    let changed = counted(&origin, [CHANGED, KEPT], 0).opening_hand.unwrap();
    assert_eq!(
        hands(&changed),
        [
            "all-is-lost + animals-wrecker + carnage-at-the-colosseum + industrial-assembly + satori-sword-of-saburo \
             + yorinobu-arasaka-steel-dragon : received 1/1",
            "industrial-assembly + over-the-edge + rockn-rockerboy + satori-sword-of-saburo + satori-sword-of-saburo \
             + yorinobu-arasaka-steel-dragon : mulliganed 1/1",
            "2 U, 1 G, 3 P : received 1/1",
            "2 U, 2 G, 2 P : mulliganed 1/1",
        ]
    );
    assert_eq!(
        presence(&changed),
        [
            "all-is-lost : received 1/1",
            "animals-wrecker : received 1/1",
            "carnage-at-the-colosseum : received 1/1",
            "industrial-assembly : mulliganed 1/1, received 1/1",
            "over-the-edge : mulliganed 1/1",
            "rockn-rockerboy : mulliganed 1/1",
            "satori-sword-of-saburo : mulliganed 1/1, received 1/1",
            "yorinobu-arasaka-steel-dragon : mulliganed 1/1, received 1/1",
        ]
    );
}

/// Les autres sièges : une main du second joueur (graine 47), perdue gardée et gagnée changée ; les deux de la graine 63.
#[test]
fn les_mains_des_autres_sieges_sont_celles_lues_a_la_main() {
    let games = games();
    let (origin, fingerprint) = &games[1];
    let recorded = whole_game::play(origin.clone(), Imposed::NOTHING, BASELINE, false, "", MAX_TURNS).unwrap();
    assert!(
        recorded.fingerprint.starts_with(fingerprint),
        "la partie comptée à la main"
    );
    let read = |game: usize, of, deck| hands(&counted(&games[game].0, of, deck).opening_hand.unwrap());

    let dealt = "placide-voodoo-sentinel + placide-voodoo-sentinel + reboot-optics + tetratronic-rippler + towerfall \
                 + unlikely-bond";
    assert_eq!(
        read(0, [KEPT, KEPT], 1),
        [format!("{dealt} : kept 1/0"), "2 U, 1 G, 3 P : kept 1/0".to_owned()]
    );
    let received = "judy-a-lvarez-nothing-to-doubt + les-e-le-mens + mox-inciters + mox-inciters + reboot-optics \
                    + tetratronic-rippler";
    assert_eq!(
        read(0, [KEPT, CHANGED], 1),
        [
            format!("{received} : received 1/1"),
            format!("{dealt} : mulliganed 1/1"),
            "2 U, 1 G, 3 P : mulliganed 1/1".to_owned(),
            "3 U, 1 G, 2 P : received 1/1".to_owned(),
        ]
    );
    // Le mulligan de l'adversaire ne touche pas la main : la même, gardée, et cette fois perdue.
    assert_eq!(
        read(0, [KEPT, CHANGED], 0)[1],
        "2 U, 2 G, 2 P : kept 1/0",
        "la main de `ola_rry`"
    );

    assert_eq!(
        read(1, [CHANGED, KEPT], 0),
        [
            "6th-street-recruits + dexter-deshawn-one-last-chance + dexter-deshawn-one-last-chance \
             + mandibular-upgrade + secondhand-bombus + zetatech-faceplate : received 1/1",
            "bootleg-black-sapphire-show + johnny-silverhand-never-stop-fighting + mantis-blades \
             + meredith-stout-stone-cold-corpo + meredith-stout-stone-cold-corpo + secondhand-bombus : mulliganed 1/1",
            "4 U, 1 G, 1 P : mulliganed 1/1",
            "4 U, 2 G, 0 P : received 1/1",
        ]
    );
    assert_eq!(
        read(1, [CHANGED, KEPT], 1),
        [
            "corpo-security + mandibular-upgrade + maxtac-suppression-team + sandayu-oda-hanako-s-guardian \
             + sandevistan + take-control : kept 1/0",
            "3 U, 2 G, 1 P : kept 1/0",
        ]
    );
}

/// Chaque main des deux parties, gardée ou changée par chacun, pour les deux sièges : les sommes de `synthesis.md#sommes`
/// tiennent dans chaque position, et les formes de toutes ensemble comptent chaque partie une fois.
#[test]
fn les_formes_comptent_chaque_partie_une_fois() {
    let (mut games_played, mut dealt, mut played) = (0, 0, 0);
    for (origin, _) in games() {
        for of in [[KEPT, KEPT], [CHANGED, KEPT], [KEPT, CHANGED], [CHANGED, CHANGED]] {
            for deck in [0, 1] {
                let position = counted(&origin, of, deck);
                sums(&serde_json::to_value(&position).unwrap());
                games_played += position.games;
                for fates in position.opening_hand.unwrap().shapes.values() {
                    dealt += fates.kept.games + fates.mulliganed.games;
                    played += fates.kept.games + fates.received.games;
                }
            }
        }
    }

    assert_eq!((games_played, dealt, played), (16, 16, 16));
}

fn named(cards: [&str; 6]) -> Vec<String> {
    cards.map(str::to_owned).to_vec()
}

/// Le mulligan peut rendre les six mêmes cartes : une seule ligne, sous ses deux sorts.
#[test]
fn une_main_recue_egale_a_la_main_rendue_garde_ses_deux_sorts() {
    let hand = named([
        "all-is-lost",
        "all-is-lost",
        "all-is-lost",
        "mantis-blades",
        "mantis-blades",
        "mantis-blades",
    ]);
    let count = OpeningHandCount::of(&hand, Some(&hand), false).unwrap();

    let both = "mulliganed 1/0, received 1/0";
    assert_eq!(
        hands(&count),
        [
            format!("{} : {both}", hand.join(" + ")),
            format!("0 U, 3 G, 3 P : {both}")
        ]
    );
    assert_eq!(
        presence(&count),
        [format!("all-is-lost : {both}"), format!("mantis-blades : {both}")]
    );
}

/// 7.3 et 7.7.3 : une Legend n'est jamais dans le deck d'où vient la main. Une main qui en aurait une n'a pas de forme.
#[test]
fn une_main_qui_n_est_pas_faite_de_six_cartes_du_deck_est_refusee() {
    let mut hand = named([
        "all-is-lost",
        "all-is-lost",
        "all-is-lost",
        "mantis-blades",
        "mantis-blades",
        "v-streetkid",
    ]);
    assert!(OpeningHandCount::of(&hand, None, true).is_err(), "une Legend");
    hand.pop();
    assert!(OpeningHandCount::of(&hand, None, true).is_err(), "cinq cartes");
}
