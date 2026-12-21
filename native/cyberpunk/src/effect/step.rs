//! `Effect\EffectStep` — les pas imposés des effets (cyberpunk E8/2.12), pris un à un par `/advance` avant tout pas de
//! la phase tant qu'un effet est en attente ou se résout (10.11.1), et ne laissant aucun `phaseStep`. Chacun cite les
//! règles qu'il applique.

/// `Effect\EffectStep` : les pas imposés des effets, dans l'ordre des `case` de l'enum PHP.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum EffectStep {
    AskEffectOrder,
    OpenEffect,
    OpenReplacement,
    AskReplacementOrder,
    AskChoice,
    ResolveInstruction,
    FinishEffect,
    ResumeMainPhase,
    ResumeReactStep,
}

impl EffectStep {
    /// La `value` du `case` PHP, celle que `StepTaken::toArray()` écrit sous `step`.
    pub fn as_str(self) -> &'static str {
        match self {
            EffectStep::AskEffectOrder => "ask_effect_order",
            EffectStep::OpenEffect => "open_effect",
            EffectStep::OpenReplacement => "open_replacement",
            EffectStep::AskReplacementOrder => "ask_replacement_order",
            EffectStep::AskChoice => "ask_choice",
            EffectStep::ResolveInstruction => "resolve_instruction",
            EffectStep::FinishEffect => "finish_effect",
            EffectStep::ResumeMainPhase => "resume_main_phase",
            EffectStep::ResumeReactStep => "resume_react_step",
        }
    }

    /// `EffectStep::rules()` : les règles numérotées que le pas applique, dans l'ordre où il les applique.
    pub fn rules(self) -> &'static [&'static str] {
        match self {
            EffectStep::AskEffectOrder => &["10.12", "10.13"],
            EffectStep::OpenEffect => &["10.11.3", "10.2", "10.16.1.1"],
            EffectStep::OpenReplacement => &["10.24", "10.25", "10.28"],
            EffectStep::AskReplacementOrder => &["10.28", "10.28.1", "10.28.2"],
            EffectStep::AskChoice => &["2.1.1", "10.31", "10.31.2", "10.31.3"],
            EffectStep::ResolveInstruction => &["10.2", "10.2.1", "10.3.3", "10.6", "10.7"],
            EffectStep::FinishEffect => &["10.11.3", "10.2.5"],
            EffectStep::ResumeMainPhase => &["10.11.1", "8.10"],
            EffectStep::ResumeReactStep => &["9.11", "9.7"],
        }
    }
}
