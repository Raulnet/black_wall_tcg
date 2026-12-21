//! `Effect\Event\Listener` — une copie d'une carte dont une ligne attend un événement (E8/2.18) : la copie (`id`,
//! `card`), le siège qui lit l'événement pour elle (son contrôleur en jeu, le siège dont la zone la tient ailleurs —
//! « friendly », « you », « a Rival »), et ce que « this » y désigne (`self` : la copie, ou la carte à laquelle un
//! Gear est équipé quand sa ligne est portée par la carte équipée, 4.11.3, ADR 0558). `in_play` dit si ses
//! déclencheurs travaillent là où elle se tient (10.22.3 lu pour les déclencheurs : le terrain, le Legends area face
//! visible, un Gear équipé là).

/// `Effect\Event\Listener`.
#[derive(Debug, Clone, PartialEq)]
pub struct Listener {
    /// L'identité de la copie dans la partie.
    pub id: String,
    /// La carte du corpus qu'elle imprime.
    pub card: String,
    /// Le siège qui lit l'événement pour elle.
    pub seat: i64,
    /// Ce que « this » désigne là.
    pub self_: String,
    /// Si ses déclencheurs travaillent là où elle se tient.
    pub in_play: bool,
}
