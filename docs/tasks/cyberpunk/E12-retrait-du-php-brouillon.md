# Cyberpunk — E12 : Retrait du moteur PHP — brouillon de cadrage

**Ce document est un BROUILLON, écrit par Fable le 2026-12-23.** Ses sept points sont tranchés par Raulnet ([ADR 0898](../../adr/0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md)) ; aucune fiche n'existe, aucun agent n'est lancé. Le jour où l'étape se cadre en fiches, il devient `E12-…/README.md` à la forme de [`.claude/DECOUPAGE.md`](../../../.claude/DECOUPAGE.md#gabarit-readme-etape) et ce fichier disparaît.

## Objectif proposé

> le moteur Rust de Cyberpunk TCG est validé contre le moteur PHP, le plateau et les sessions jouent sur lui, puis le moteur PHP est supprimé et le Rust fait foi.

## Critère de sortie proposé

> les quatre critères de l'ADR 0814 sont tenus ensemble — les 81 parties à l'octet, 1 620 parties sur d'autres graines, tous les scénarios des tests du moteur rejoués contre le Rust, le plateau joué sur le Rust ; le gel est posé ; `src/Plugin/CyberpunkTCG/Game/` n'existe plus et rien ne l'importe ; le Rust écrit `measure.md` ; le service ne répond plus « non migré » ; le contrat HTTP est en `1.1`.

<a id="mesure"></a>
## Ce qui est à retirer, mesuré le 2026-12-23

- Le moteur PHP : 303 fichiers, environ 30 000 lignes, sous `src/Plugin/CyberpunkTCG/Game/`.
- Ce qui le lit hors de son dossier : 40 fichiers de `Service/GameSetup/` (la vue masquée, le board, le journal, les effets, les offres), 7 de `Native/Parity/`, 5 de `Native/Measure/`, 4 de `Service/Native/`, 2 de `Service/MechanicsBacklog/`, `Schema/GameStateSchema.php` et cinq commandes.
- Ses tests de scénarios : 79 fichiers sous `tests/Plugin/CyberpunkTCG/Game/`.
- Ce qu'E11 lui laisse : [la liste](E11-moteur-rust/README.md#reste-pour-e12).

<a id="tranche"></a>
## Ce qui est tranché

| Point | Décision |
|---|---|
| La vue du plateau | portée en Rust ; les textes d'affichage restent en PHP |
| Les graines en plus | dix par paire avec `baseline`, dix avec un comportement au hasard par graine, écrit des deux côtés |
| Les scénarios des tests | tous exportés en cas que le Rust rejoue et garde |
| La référence | un gel, puis le Rust écrit `measure.md` ; le harnais de parité supprimé, les vecteurs figés |
| La concession | une route `concede` du service |
| Les « non migré » | deux erreurs nommées, « état invalide » et « forme non servie », en `400` |
| L'écart du vol de Gig | hors d'E12, une fiche à part après le retrait |
| Le contrat HTTP | `1.1` (ADR 0894) |
| L'ordre | E12, puis E14, puis E15 ([ADR 0897](../../adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)) |

<a id="fiches"></a>
## Les fiches proposées

| Vague | Fiche | Ce qu'elle livre |
|---|---|---|
| V0 | Les décisions de l'étape | l'ADR 0898, l'inventaire exact de ce qui lit le moteur PHP |
| V1 | Le contrat `1.1` | les routes de la vue, de la concession, les deux erreurs nommées, écrites avant d'être servies |
| V1 | Le format d'un cas de scénario | l'état de départ, l'action, le résultat attendu ; ce qu'un test sans action devient |
| V2 | La vue d'un siège en Rust | ce qu'un siège voit de l'état, prouvée à l'octet contre la projection PHP sur chaque état exporté |
| V2 | Le board et les effets de la vue | la Power courante, le Street Cred, la file et l'effet en cours |
| V2 | Les offres et leurs prix dans la vue | ce que l'écran lit d'une demande |
| V2 | Le journal servi par le Rust | les faits d'une partie masqués pour un siège |
| V2 | Le comportement au hasard | en PHP et en Rust, prouvé par un vecteur |
| V2 | L'export des scénarios | chaque test de scénario écrit son cas ; les tests sans action comptés |
| V3 | Les graines en plus comparées | 1 620 parties, le résultat publié |
| V3 | Les scénarios rejoués par le Rust | chaque cas vert, les écarts rapportés un par un |
| V3 | Les deux erreurs nommées | plus aucun `501`, le compte publié |
| V3 | La route `concede` | servie et branchée |
| V4 | Les sessions sur le Rust | créer, avancer, répondre, concéder, revenir en arrière : par le service |
| V4 | Les textes d'affichage sur la vue | le journal, les refus, les options ne lisent plus le moteur PHP |
| V5 | Le plateau joué sur le Rust | la suite e2e Cyberpunk verte sur le Rust, une partie entière à l'écran |
| V5 | Le gel | le dernier commit de référence du PHP, tout régénéré, tout vert |
| V5 | Le retrait | `Game/` supprimé, le harnais et son registre archivés, le Rust écrit `measure.md`, la documentation réécrite au présent |

**Après l'étape, hors d'elle** : la fiche du vol d'un Gig par un effet — le règlement et la FAQ relus, la correction en Rust, les empreintes qui bougent expliquées.

## Ce qu'il reste à regarder au cadrage en fiches

- Ce que la projection PHP fait exactement, fichier par fichier, pour découper la vue en fiches de taille égale.
- Les fixtures et les parties déclarées (`cyberpunk_declaration`, `make db-e2e`) : elles se créent aujourd'hui par le moteur PHP.
- Le retour en arrière et le journal d'une session : ce qu'ils lisent de l'état.
- `cyberpunk:game:init`, `cyberpunk:game:measure`, le registre de couverture du moteur et le backlog des mécaniques : ce que chacun devient.
- Un service `engine` arrêté : aujourd'hui le plateau n'en dépend pas ; après le retrait, il en dépend entièrement.

## Hors périmètre proposé

- Toute règle changée, y compris un défaut connu du PHP.
- Les simulations (E14) et le siège MCTS (E15).
- La migration des moteurs de One Piece et de Riftbound.
- Une optimisation de vitesse.
