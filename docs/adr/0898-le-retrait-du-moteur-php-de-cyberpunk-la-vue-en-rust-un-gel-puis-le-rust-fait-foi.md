# ADR 0898 — Le retrait du moteur PHP de Cyberpunk : la vue en Rust, un gel, puis le Rust fait foi

**Date** : 2026-12-23
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-23, sept points tranchés un par un sur la recommandation de Fable) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E12-retrait-du-moteur-php/README.md` (E12)

## Contexte

E11 a porté le moteur de Cyberpunk en Rust et E13 l'a accéléré. Le moteur PHP reste celui du plateau et la référence de toute preuve : il écrit `measure.md`, le harnais de parité le rejoue, les vecteurs viennent de lui. Hors de son dossier, quarante fichiers de `Service/GameSetup/` le lisent pour montrer une partie à un siège. L'ADR 0814 exige quatre critères avant son retrait ; E11 en tient un.

## Décision

Le moteur PHP de Cyberpunk est retiré après que la vue d'un siège est portée en Rust, que le Rust est comparé à lui sur des graines en plus et sur tous les scénarios de ses tests, et qu'un gel a fixé sa dernière référence ; ensuite le Rust fait foi.

## Conséquences

- **La vue d'un siège est portée en Rust** : le service rend ce qu'un siège voit. Les textes d'affichage restent en PHP et ne lisent que cette vue *(recommandation de Fable)*. C'est aussi la vue que le MCTS lira (ADR 0896).
- **Les graines en plus** : dix par paire de listes avec `baseline`, dix avec un comportement qui joue au hasard par graine, écrit à l'identique en PHP et en Rust. Ces parties se comparent une fois et ne sont pas suivies ; les 81 restent la référence.
- **Tous les scénarios des tests du moteur PHP sont exportés** — l'état de départ, l'action, le résultat attendu — en cas que le Rust rejoue et qui restent ses tests. Un test sans action du moteur est compté et nommé à part.
- **Le gel** : un dernier commit où le PHP régénère `measure.md` et les vecteurs, tout vert. Ensuite le Rust écrit `measure.md`, le harnais de parité et son registre sont supprimés, leur dernier résultat archivé, et les vecteurs restent des tests Rust figés.
- **Après le gel, « juste » ne veut plus dire « identique au PHP »** : un changement des 81 empreintes s'accompagne de la règle qui le motive.
- **Une route `concede`** s'ajoute au service ; PHP ne modifie plus un état lui-même.
- **Les gardes `501 not_migrated` deviennent deux erreurs nommées** — « état invalide », avec le nom de la garde, et « forme non servie », avec la forme — rendues en `400`. Le choix de la fiche E11/4.1 est confirmé.
- **Le contrat HTTP passe en `1.1`** avec ces ajouts (ADR 0894).
- **E12 ne change aucune règle** : le vol d'un Gig par un effet, qui ne lit aucune interdiction de vol, se traite dans une fiche à part après le retrait.
- **La vitesse du PHP ne se remesure plus** ; son dernier chiffre reste publié avec sa date.
- Précise l'ADR 0814, dont les quatre critères tiennent et qui dit 64 parties là où il y en a 81 ; fixe le nombre de graines qu'il laissait au cadrage.

## Corps

Les sept points posés par Fable et les réponses de Raulnet, mot pour mot :

| Point | Question | Réponse |
|---|---|---|
| 1 | Porter la vue d'un siège en Rust, les textes d'affichage restant en PHP | « Oui on porte la vue en Rust, point suivant » |
| 2 | Dix graines de plus par paire avec `baseline` et dix avec un comportement qui joue au hasard par graine | « ok pour ta reco » |
| 3 | Exporter tous les scénarios des tests PHP en cas rejoués par le Rust | « Oui on exporte tous les scénarios, point suivant » |
| 4 | Le Rust devient la référence après un gel, le harnais de parité supprimé, les vecteurs gardés figés | « Oui le Rust devient la référence après un gel, point suivant » |
| 5 | Une route `concede` dans le service | « Oui on ajoute la route concede, point suivant » |
| 6 | Deux erreurs nommées à la place des « non migré », et le `400` gardé | « Oui deux erreurs nommées et on garde le 400, point suivant » |
| 7 | Laisser l'écart du vol de Gig hors d'E12, dans une fiche à part après le retrait | « Oui on le laisse hors d'E12, fiche à part après » |

Puis, sur les quatre points que l'inventaire du code a posés au cadrage en fiches ([la liste](../tasks/cyberpunk/E12-retrait-du-moteur-php/README.md#e12-a)) — un cas de test porte son livre de cartes ; l'export des cartes reste en PHP du côté du compilateur et la couverture passe au Rust ; un réglage choisit le moteur des sessions tant que les deux existent ; les routes nouvelles s'ajoutent sous le contrat `1.0`, qui monte en `1.1` au retrait :

> « Oui je confirme les quatre »

Puis, la 0.1 ayant montré que `native/cyberpunk/data/coverage.json` est LU par le Rust et écrit par le moteur PHP — ce que le point E12-b supposait à l'envers —, sur la question « est-ce que j'ajoute une fiche à E12 où le Rust calcule lui-même `coverage.json` ? » :

> « Oui ajoute la fiche, le Rust calcule coverage.json, le PHP ce contente de faire l'AST »

Puis, le 2026-12-24, sur le format d'un cas de test livré par la fiche 1.2, qui écrivait le livre de cartes d'un cas dans le cas lui-même (point E12-a) :

> « pour les livres dédier pour les Test il faut créer des fixtures »

Le livre de cartes d'un cas vit donc dans un fichier de fixture nommé, que le cas désigne et que plusieurs cas peuvent partager *(lecture de Fable pour le partage)*.

## Origine

Rédigé le 2026-12-23 depuis la conversation, sans texte antérieur à recopier.
