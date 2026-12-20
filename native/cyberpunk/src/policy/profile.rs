//! `SeatProfile` — un profil COMPLET (ADR 0087) : le comportement d'un siège CPU, une politique par genre de demande.
//!
//! **Répondre à une offre**, dans cet ordre :
//!
//! 1. la politique du genre de demande de l'offre est cherchée — un genre sans politique lève [`NoPolicyForRequest`]
//!    avec son nom, même quand l'offre ne tient qu'une action : un profil qui ne peut répondre à une demande est
//!    incomplet, et cela se dit la première fois que la demande est posée, pas la première fois qu'elle offre un
//!    choix ;
//! 2. une offre d'UNE action est répondue par cette action, `only_legal_action` : la politique n'est pas demandée,
//!    rien n'est décidé ;
//! 3. sinon la politique choisit.
//!
//! Il lit l'offre seule, jamais l'état (ADR 0065).

use std::collections::HashMap;

use super::{CpuBehaviour, NoPolicyForRequest, PolicyAnswer, PolicyError, SeatPolicy};
use crate::request::{Offer, RequestKind};

#[derive(Debug)]
pub struct SeatProfile {
    pub behaviour: CpuBehaviour,
    policies: HashMap<RequestKind, Box<dyn SeatPolicy>>,
}

impl SeatProfile {
    /// Le constructeur PHP : indexe les politiques par genre de demande, refuse deux politiques pour le même genre.
    pub fn new(
        behaviour: CpuBehaviour,
        policies: Vec<Box<dyn SeatPolicy>>,
    ) -> Result<SeatProfile, PolicyError> {
        let mut by_request: HashMap<RequestKind, Box<dyn SeatPolicy>> = HashMap::new();
        for policy in policies {
            let kind = policy.name().answers();
            if by_request.contains_key(&kind) {
                return Err(super::error(format!(
                    "The behaviour `{}` has two policies for the `{}` request.",
                    behaviour.as_str(),
                    kind.as_str()
                )));
            }
            by_request.insert(kind, policy);
        }
        Ok(SeatProfile {
            behaviour,
            policies: by_request,
        })
    }

    /// La politique d'un genre de demande — `SeatProfile::policyFor()`, qui lève `NoPolicyForRequest` quand il n'y en
    /// a pas.
    pub fn policy_for(&self, kind: RequestKind) -> Result<&dyn SeatPolicy, NoPolicyForRequest> {
        self.policies
            .get(&kind)
            .map(|policy| policy.as_ref())
            .ok_or_else(|| NoPolicyForRequest::of(self.behaviour, kind))
    }

    /// Répond à une offre — `SeatProfile::answer()` : une offre d'une seule action est répondue `only_legal_action`
    /// sans demander la politique ; sinon la politique choisit.
    pub fn answer(&self, offer: &Offer) -> Result<PolicyAnswer, PolicyError> {
        let policy = self
            .policy_for(offer.request().kind)
            .map_err(|error| super::error(error.message))?;
        if offer.actions().len() == 1 {
            return Ok(PolicyAnswer::only_legal_action(offer.actions()[0].id()));
        }
        policy.choose(offer)
    }
}
