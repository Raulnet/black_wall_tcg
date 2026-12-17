# ADR 0873 — Les choix techniques d'E11 sont tranchés par Fable et consignés

**Date** : 2026-12-17
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-17) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E11-moteur-rust/README.md`

## Contexte

Hors des fiches 5.* du plateau ([ADR 0870](0870-les-questions-de-forme-des-fiches-5-du-plateau-cyberpunk-suivent-la-recommandation-de-fable.md)),
toute question ouverte se pose à Raulnet une par une. Les fiches d'E11 n'ont aucune question de règle ouverte, mais
chacune fait des choix techniques : paquets Rust et versions, forme du contrat HTTP, forme du registre de parité,
noms des cibles `make`.

## Décision

Pour les fiches d'E11, Fable tranche les choix techniques, les écrit dans la fiche ou dans un ADR, et les rapporte à
la fusion.

## Conséquences

- Les questions de règle du jeu et les écarts trouvés dans le moteur PHP restent posés à Raulnet.
- Chaque dépendance Rust retenue est nommée avec sa version et sa raison ([ADR 0872](0872-les-telechargements-de-rust-sont-autorises-pour-toute-e11.md)).

## Corps

Raulnet a demandé le 2026-12-17 les questions ouvertes d'avance, pour que le travail continue sans interruption
(« dans moi les OQ pour que tu puisse continuer sans interuption »). Question posée :

> « E11 (Rust) : ses fiches n'ont aucune question de règle ouverte, mais chacune fera des choix techniques (quels
> paquets Rust et quelle version, forme du contrat HTTP, forme du registre de parité, nom des cibles make).
> Aujourd'hui je dois vous les poser un par un. Qui tranche ces choix techniques d'E11 ? »

Réponses proposées, sans recommandation : Fable tranche et consigne ; posés un par un ; seulement les structurants.

Réponse de Raulnet, mot pour mot :

> Fable tranche et consigne

## Origine

Message de Raulnet du 2026-12-17, après « Ok tu peux enchainner les Task pour la migration du Core moteur et du
Moteur Cyberpunk en rust ».
