//! La forme du contrat HTTP (cyberpunk E11/1.5) : sa version, et la liste fermée des routes de jeu.
//!
//! Le document suivi est `native/core/CONTRACT.md` ; ce module en est la partie que le compilateur vérifie.

/// La version de la FORME du contrat — l'enveloppe, les routes, les erreurs, les statuts —, `MAJEUR.MINEUR`.
///
/// Elle se lit dans `GET /health` (`"contract"`) et dans chaque réponse (`"contract"`, la première clef). Une requête
/// de jeu la porte aussi, et elle est refusée (`400 unsupported_contract`) si elle n'est pas acceptée par
/// [`accepts`]. Le CONTENU d'une route (ce que le moteur d'un jeu lit et rend) a sa propre version, celle du moteur
/// (`GameEngine::content()`), que le core vérifie de la même façon sans jamais lire ce contenu.
pub const CONTRACT: &str = "1.0";

/// Une route de jeu, `/{slug}/{route}`. Une liste FERMÉE — l'équivalent d'un `enum` PHP adossé à une chaîne : un
/// moteur ne peut pas en inventer une, et le core répond `404 no_route` à tout autre chemin.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum GameRoute {
    /// Avancer d'UN pas imposé : un état → l'état suivant et ce que le pas a montré.
    Advance,
    /// Répondre à la demande ouverte : un état, un siège, une action → l'état suivant, ou un refus de règle.
    Answer,
    /// Lister les actions légales de la demande ouverte d'un état.
    LegalActions,
    /// Jouer une partie entière : deux listes, une graine, un comportement par siège → la trace.
    Play,
    /// Bâtir l'état d'origine d'une partie sans la jouer : deux listes, et une graine ou une déclaration.
    Origin,
    /// Choisir pour un siège : un état, un siège, un comportement → l'action qu'il prend.
    Decide,
    /// Lire un état comme un siège le voit : ce qui lui est caché en moins, les lectures de l'écran en plus.
    View,
    /// Dire ce qui a mené d'un état au suivant, en forme d'écran, pour un siège.
    Step,
    /// Servir à un siège les lignes du journal d'une partie, masquées à la lecture.
    Journal,
    /// Concéder : un état, un siège → l'état terminé.
    Concede,
}

impl GameRoute {
    /// Toutes les routes, dans l'ordre du document.
    pub const ALL: [GameRoute; 10] = [
        GameRoute::Advance,
        GameRoute::Answer,
        GameRoute::LegalActions,
        GameRoute::Play,
        GameRoute::Origin,
        GameRoute::Decide,
        GameRoute::View,
        GameRoute::Step,
        GameRoute::Journal,
        GameRoute::Concede,
    ];

    /// Celles que le numéro [`CONTRACT`] annonce, et que le message d'un `404 no_route` énumère. Les autres sont
    /// reconnues sans être annoncées : elles s'ajoutent sous `1.0` sans changer un octet d'une réponse existante, et
    /// `1.1` les annoncera (cyberpunk E12/1.1, ADR 0894). Cette liste disparaît alors, [`GameRoute::ALL`] suffit.
    pub const ANNOUNCED: [GameRoute; 4] = [
        GameRoute::Advance,
        GameRoute::Answer,
        GameRoute::LegalActions,
        GameRoute::Play,
    ];

    /// Le segment de chemin de la route (`legal-actions` : le kebab-case des routes du dépôt).
    pub fn path(self) -> &'static str {
        match self {
            GameRoute::Advance => "advance",
            GameRoute::Answer => "answer",
            GameRoute::LegalActions => "legal-actions",
            GameRoute::Play => "play",
            GameRoute::Origin => "origin",
            GameRoute::Decide => "decide",
            GameRoute::View => "view",
            GameRoute::Step => "step",
            GameRoute::Journal => "journal",
            GameRoute::Concede => "concede",
        }
    }

    /// La route d'un segment de chemin, `None` s'il n'en nomme aucune — le `tryFrom()` d'un enum PHP.
    pub fn from_path(path: &str) -> Option<Self> {
        Self::ALL.into_iter().find(|route| route.path() == path)
    }
}

/// Dit si le service, à la version `served`, accepte une requête écrite pour la version `asked`.
///
/// Les deux s'écrivent `MAJEUR.MINEUR` (des chiffres seulement). Le MAJEUR doit être le même : il change quand une
/// forme existante change. Le MINEUR demandé ne doit pas dépasser celui du service : un mineur ajoute, et une requête
/// écrite pour un ajout que le service ne connaît pas ne serait pas lue en entier. Une version mal écrite n'est
/// jamais acceptée.
pub fn accepts(served: &str, asked: &str) -> bool {
    match (parse(served), parse(asked)) {
        (Some((served_major, served_minor)), Some((asked_major, asked_minor))) => {
            served_major == asked_major && asked_minor <= served_minor
        }
        _ => false,
    }
}

fn parse(version: &str) -> Option<(u32, u32)> {
    let (major, minor) = version.split_once('.')?;
    let digits = |part: &str| !part.is_empty() && part.bytes().all(|byte| byte.is_ascii_digit());
    if !digits(major) || !digits(minor) {
        return None;
    }

    Some((major.parse().ok()?, minor.parse().ok()?))
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn une_route_se_lit_de_son_chemin_et_seulement_de_lui() {
        for route in GameRoute::ALL {
            assert_eq!(GameRoute::from_path(route.path()), Some(route));
        }
        assert_eq!(GameRoute::from_path("journal"), Some(GameRoute::Journal));
        assert_eq!(GameRoute::from_path("legal_actions"), None);
        assert_eq!(GameRoute::from_path(""), None);
        assert_eq!(GameRoute::from_path("advance/again"), None);
    }

    #[test]
    fn le_majeur_doit_etre_le_meme_et_le_mineur_ne_pas_depasser_celui_du_service() {
        assert!(accepts("1.0", "1.0"));
        assert!(accepts("1.2", "1.0"));
        assert!(!accepts("1.0", "1.1"));
        assert!(!accepts("1.0", "2.0"));
        assert!(!accepts("2.0", "1.0"));
        assert!(!accepts("1.0", "1"));
        assert!(!accepts("1.0", "1.0.0"));
        assert!(!accepts("1.0", "1.x"));
        assert!(!accepts("1.0", " 1.0"));
        assert!(!accepts("1.0", "+1.0"));
    }
}
