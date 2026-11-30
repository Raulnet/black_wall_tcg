# ADR 0484 — Six réponses de Raulnet sur le coût d'un effet payé par un humain (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : fiche `4.24` de `docs/tasks/one-piece/E5-moteur/`

## Contexte

La E5/4.24 fait payer à un humain le coût d'un effet (une activation, un Événement, un « You may … : ») et sert les gestes, les mouvements et les lignes de journal qui vont avec. Sa livraison a enregistré six questions, le code portant l'option A de chacune.

## Décision

Les six questions, posées une par une le 2026-11-30, et les réponses de Raulnet :

1. **Les deux lignes de journal.** A — `main.activate` « {subject} activate {cardname} » / « {subject} active {cardname} », `effect.decline_cost` « {subject} do not pay the cost of {cardname} » / « {subject} ne paie pas le coût de {cardname} », mot pour mot ; B — une autre formulation. Réponse : « A ».
2. **`for.kind`.** A — le genre du fait réglé (`play_card`, `counter`, `activate_effect`, `respond_to_effect`) ; B — les noms de la fiche de cadrage (`counter_event`…). Réponse : « A ».
3. **La ligne d'un « Oui » payé.** A — l'aveu (`respond_to_effect`, `text: null`) ; B — une clef neuve, `effect.pay_cost`, « {subject} pay the cost of {cardname} ». Réponse : « B ».
4. **`decline_cost` dans le tampon d'un « You may … : ».** A — le geste vide le tampon sans rang ni ligne, la question revient, « Non » écrit le rang et sa ligne ; B — le geste vaut « Non » d'un geste (un rang, sa ligne). Réponse : « B ».
5. **L'ordre dans le rang d'un « Oui ».** A — `effect` puis les mouvements du coût ; B — le coût puis `effect`. Réponse : « B ».
6. **Refuser pendant les cartes d'un coût.** A — `choose_nothing` seul ; B — offrir aussi `decline_cost` à ce moment. Réponse : « B ».

## Conséquences

- Les deux lignes et les valeurs de `for.kind` ne bougent pas.
- Un « Oui » payé écrit `effect.pay_cost`, « {subject} pay the cost of {cardname} » en anglais, « {subject} paie le coût de {cardname} » en français ; les lignes sans gabarit de ces rangs disparaissent du compte.
- `decline_cost`, dans le tampon d'un coût facultatif, est un refus complet : un rang, la ligne `effect.decline_cost`. Il est offert aussi pendant la désignation des cartes d'un coût. L'offre du moteur change, celle qu'un CPU lit comprise.
- Dans le rang d'un « Oui », les mouvements du coût viennent avant `effect`.
- Une task E5 applique les points 3 à 6 ; les parties CPU contre CPU du protocole peuvent bouger par le point 4 ou le point 6, et la task publie l'écart.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
