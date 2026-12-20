//! `SellCallPlayActivateAttackPass` — `sell_call_play_activate_attack_pass`, la réponse de `baseline` à la Main Phase
//! ouverte (8.10) : la première action légale dans l'ordre écrit ICI (ADR 0693, ADR 0699), jamais la place d'une
//! action dans l'offre.
//!
//! 1. **sell** la première carte qu'il peut (`sell_for_turn`, 8.11.1) ;
//! 2. sinon **call** la première Legend face cachée qu'il peut (`call_legend`, 11.14.2.1) ;
//! 3. sinon **play** la première carte qu'il peut payer (`play_unit`, `play_gear`, `play_program`, `play_legend` —
//!    l'offre ne tient que les payables, 11.1.2) : la première carte par identité, puis, pour un Gear, le premier
//!    porteur ;
//! 4. sinon **activate** le premier effet qu'il peut (`activate`, 10.18, 8.14) : la première carte par identité, puis
//!    sa première ligne par index ;
//! 5. sinon **attack** dès qu'une cible existe, la zone de Gig d'abord (9.3.2.2), puis une Unit adverse dépensée
//!    (9.3.2.1) : le premier attaquant par identité, puis la première cible ;
//! 6. sinon **pass** le tour (`pass_turn`, 8.9), toujours offert.
//!
//! « Premier » parmi les cartes, Units et porteurs est l'ordre des octets de leurs identités (`strcmp`) : stable, et
//! indépendant de l'ordre dans lequel l'offre a été construite. La React Step n'est pas de cette politique : `baseline`
//! ne réagit jamais, donc n'appelle jamais une Legend en réaction (`react_call_legend`, 11.14.2.2 — `end_react_step`).
//!
//! **Une Main Phase de cette politique se termine tant qu'aucun effet ne tourne** : chaque action avant `pass_turn`
//! consomme quelque chose que la Main Phase ne rend pas — la vente du tour (8.11.1), l'appel du tour (11.14.2), une
//! carte qui quitte la main ou la zone des Legends, une Unit prête dépensée par son attaque (9.3.3), une activation
//! par sa source : chaque ligne activée que le registre exécute coûte {Spend} (11.20, E8/2.19), et rien ne redresse une
//! source pendant la Main Phase sinon un effet.

use super::{PolicyAnswer, PolicyError, PolicyName, RankKey, SeatPolicy, ordered};
use crate::request::{ActionKind, LegalAction, Offer, designation};

/// Les genres de « play » — `SellCallPlayActivateAttackPass::PLAYS`.
const PLAYS: [ActionKind; 4] = [
    ActionKind::PlayUnit,
    ActionKind::PlayGear,
    ActionKind::PlayProgram,
    ActionKind::PlayLegend,
];

#[derive(Debug)]
pub struct SellCallPlayActivateAttackPass;

impl SellCallPlayActivateAttackPass {
    /// La clef par laquelle une action est rangée : son pas, puis ses désignations par ordre d'octets — mais la ligne
    /// d'une activation par son index, pour que `l10` ne vienne pas avant `l2` — `SellCallPlayActivateAttackPass::rank()`.
    fn rank(action: &LegalAction) -> Vec<RankKey> {
        let step = Self::step(action).unwrap_or(0) as i64;
        if action.kind() == ActionKind::Activate {
            let line = action
                .designates()
                .get(1)
                .and_then(|d| designation::index_of("l", d))
                .unwrap_or(0);
            return vec![
                RankKey::Int(step),
                RankKey::Text(action.designates().first().cloned().unwrap_or_default()),
                RankKey::Int(line),
            ];
        }
        let mut key = vec![RankKey::Int(step)];
        for designation in action.designates() {
            key.push(RankKey::Text(designation.clone()));
        }
        key
    }

    /// Le rang d'une action dans l'ordre écrit, `None` pour une action que l'ordre ne prend jamais
    /// — `SellCallPlayActivateAttackPass::step()`.
    fn step(action: &LegalAction) -> Option<u8> {
        match action.kind() {
            ActionKind::SellForTurn => Some(1),
            ActionKind::CallLegend => Some(2),
            kind if PLAYS.contains(&kind) => Some(3),
            ActionKind::Activate => Some(4),
            ActionKind::Attack => {
                let is_gig_area = action
                    .designates()
                    .get(1)
                    .and_then(|d| designation::gig_area_of(d))
                    .is_some();
                if is_gig_area { Some(5) } else { Some(6) }
            }
            ActionKind::PassTurn => Some(7),
            _ => None,
        }
    }
}

impl SeatPolicy for SellCallPlayActivateAttackPass {
    fn name(&self) -> PolicyName {
        PolicyName::SellCallPlayActivateAttackPass
    }

    fn choose(&self, offer: &Offer) -> Result<PolicyAnswer, PolicyError> {
        let name = self.name();
        ordered::check(name, offer)?;
        let ordered_actions: Vec<_> = offer
            .actions()
            .iter()
            .filter(|action| Self::step(action).is_some())
            .cloned()
            .collect();
        let first = ordered::first(&ordered_actions, Self::rank);
        match first {
            None => Err(ordered::none(name, offer)),
            Some(action) => Ok(PolicyAnswer::decided(name, action.id())),
        }
    }
}
