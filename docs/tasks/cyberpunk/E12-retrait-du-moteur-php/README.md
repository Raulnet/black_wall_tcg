# Cyberpunk — E12 : Retrait du moteur PHP

**Chantier :** cyberpunk · **Étape :** E12 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E12, [ADR 0898](../../../adr/0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md), [ADR 0814](../../../adr/0814-le-moteur-rust-est-valide-par-quatre-criteres-cumules.md), [ADR 0709](../../../adr/0709-le-moteur-natif-s-ecrit-en-rust-et-remplace-le-php-jeu-par-jeu.md), [ADR 0894](../../../adr/0894-une-simulation-refuse-l-empreinte-d-une-partie-par-un-champ-de-la-requete.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> le moteur Rust de Cyberpunk TCG est validé contre le moteur PHP, le plateau et les sessions jouent sur lui, puis le moteur PHP est supprimé et le Rust fait foi.

*Recopié mot pour mot de la feuille de route du chantier.*

## Critère de sortie

> les quatre critères de l'ADR 0814 sont tenus ensemble — les 81 parties à l'octet, 1 620 parties sur d'autres graines, tous les scénarios des tests du moteur rejoués contre le Rust, le plateau joué sur le Rust ; le gel est posé ; `src/Plugin/CyberpunkTCG/Game/` n'existe plus et rien ne l'importe ; le Rust écrit `measure.md` ; le service ne répond plus « non migré » ; le contrat HTTP est en `1.1`.

*Recopié mot pour mot de la feuille de route du chantier.*

## Tasks

Vingt-sept tasks (vingt-six cadrées par Fable le 2026-12-23, sur les sept points tranchés par Raulnet ([ADR 0898](../../../adr/0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md)) et sur un inventaire du code fait le même jour ; la 3.6 ajoutée après la 0.1).

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-l-inventaire-de-ce-qui-lit-le-moteur-php.md) | L'inventaire de ce qui lit le moteur PHP | V0 |
| [1.1](1.1-les-routes-nouvelles-ecrites-au-contrat.md) | Les routes nouvelles écrites au contrat | V1 |
| [1.2](1.2-le-format-d-un-cas-de-scenario-cartes-comprises.md) | Le format d'un cas de scénario, cartes comprises | V1 |
| [1.3](1.3-le-corpus-des-vues-ecrit-par-le-php.md) | Le corpus des vues, écrit par le PHP | V1 |
| [2.1](2.1-l-origine-d-une-partie-en-rust.md) | L'origine d'une partie en Rust | V2 |
| [2.2](2.2-la-decision-d-un-siege-cpu-servie-par-le-rust.md) | La décision d'un siège CPU servie par le Rust | V2 |
| [2.3](2.3-le-comportement-qui-joue-au-hasard-en-php-et-en-rust.md) | Le comportement qui joue au hasard, en PHP et en Rust | V2 |
| [2.4](2.4-la-vue-d-un-siege-le-masque-et-ses-lectures.md) | La vue d'un siège : le masque et ses lectures | V2 |
| [2.5](2.5-le-board-de-la-vue.md) | Le board de la vue | V2 |
| [2.6](2.6-les-effets-et-les-offres-de-la-vue.md) | Les effets et les offres de la vue | V2 |
| [2.7](2.7-le-pas-d-un-rang-en-forme-d-ecran.md) | Le pas d'un rang en forme d'écran | V2 |
| [2.8](2.8-le-journal-d-une-partie-servi-par-le-rust.md) | Le journal d'une partie servi par le Rust | V2 |
| [2.9](2.9-l-export-des-scenarios-des-tests-du-moteur.md) | L'export des scénarios des tests du moteur | V2 |
| [3.1](3.1-les-graines-en-plus-comparees-a-l-octet.md) | Les graines en plus, comparées à l'octet | V3 |
| [3.2](3.2-les-scenarios-rejoues-par-le-rust.md) | Les scénarios rejoués par le Rust | V3 |
| [3.3](3.3-les-deux-erreurs-nommees.md) | Les deux erreurs nommées | V3 |
| [3.4](3.4-la-route-de-la-concession.md) | La route de la concession | V3 |
| [3.5](3.5-les-cartes-et-la-couverture-ecrites-sans-le-moteur-php.md) | Les cartes et la couverture écrites sans le moteur PHP | V3 |
| [3.6](3.6-le-rust-calcule-coverage-json.md) | Le Rust calcule `coverage.json` | V3 |
| [4.1](4.1-une-session-creee-et-jouee-sur-le-rust.md) | Une session créée et jouée sur le Rust | V4 |
| [4.2](4.2-la-projection-le-journal-et-la-concession-d-une-session-sur-le-rust.md) | La projection, le journal et la concession d'une session sur le Rust | V4 |
| [4.3](4.3-les-textes-d-affichage-lisent-la-vue.md) | Les textes d'affichage lisent la vue | V4 |
| [4.4](4.4-les-parties-declarees-et-les-fixtures-sur-le-rust.md) | Les parties déclarées et les fixtures sur le Rust | V4 |
| [4.5](4.5-la-mesure-et-l-export-ecrits-par-le-rust.md) | La mesure et l'export écrits par le Rust | V4 |
| [5.1](5.1-le-plateau-joue-sur-le-rust.md) | Le plateau joué sur le Rust | V5 |
| [5.0](5.0-les-listes-de-decks-portent-leurs-domaines.md) | Les listes de decks portent leurs domaines (ADR 0903, avant le gel) | V5 |
| [5.2](5.2-le-gel-la-derniere-reference-du-php.md) | Le gel : la dernière référence du PHP | V5 |
| [5.3](5.3-le-retrait-du-moteur-php.md) | Le retrait du moteur PHP | V5 |

**Ordre de lancement** : la 0.1 ; les trois V1 ; puis les V2, la 2.4 avant les 2.5 à 2.8 ; les V3 ; les V4, la 4.1 d'abord ; les V5 dans l'ordre. Une fiche à la fois, relue et mergée par Fable avant la suivante.

<a id="mesure"></a>
### Ce qui est à retirer, mesuré au cadrage

- **Le moteur PHP** : 303 fichiers, environ 29 900 lignes, sous `src/Plugin/CyberpunkTCG/Game/`.
- **Ce qui l'importe dans `src/`** : 64 fichiers, tous dans le plugin — 40 des 47 de `Service/GameSetup/` (5 998 lignes), 7 de `Native/Parity/`, 5 de `Native/Measure/`, 4 de `Service/Native/`, 2 de `Service/MechanicsBacklog/`, `Schema/GameStateSchema.php`, 5 commandes. Aucun dans `src/Core`, `src/Api`, `src/Controller`.
- **Ce qui l'importe dans `tests/`** hors de ses propres tests : 35 fichiers.
- **Ses tests** : 79 fichiers, 524 méthodes, dont environ 236 jouent un geste ; 22 fichiers ne jouent que des cartes fictives, que le Rust ne connaît pas.
- **Hors de `src/` et de `tests/`** : 29 scripts `native/cyberpunk/tests/**/*-vector.php` qui écrivent les vecteurs du Rust.
- **Ce qu'il écrit et que d'autres lisent** : `measure.md`, `native/cyberpunk/data/cards.json` et `coverage.json`, les registres de couverture et de parité.
- **La lecture d'une session appelle le moteur** : chaque projection recalcule l'offre, rejoue le pas du rang lu, et le journal rejoue tous les pas imposés depuis le rang 0.
- **Le Rust n'a rien de la vue d'un siège**, ni route qui crée une partie sans la jouer, ni route de concession.
- **Les parties de fixture** : 34 points dans six fichiers, dont 43 des 44 scénarios e2e de session partent.

Ces comptes viennent d'une lecture du code sans exécution ; la 0.1 les recompte.

<a id="trous"></a>
### Les trous que la 0.1 a trouvés, à traiter avant la fiche qu'ils touchent

[Le rapport suivi](../../../../src/Plugin/CyberpunkTCG/document/engine/retrait.md) compte 370 dépendances au moteur PHP, dont 44 lignes qu'aucune fiche ne couvre. Les fiches 3.5, 4.1, 4.3, 4.5 et 5.3 sont ajustées (2026-12-23) ; `coverage.json` a reçu sa fiche, la 3.6. La 1.3 a aligné la table de la commande : 375 dépendances, aucun trou déclaré. Ce que la 0.1 avait trouvé :

- **`native/cyberpunk/data/coverage.json`** : le Rust le LIT pour savoir quelle ligne exécuter, et c'est le PHP qui l'écrit. La 3.5 et ⚖️ E12-b supposaient l'inverse ; tranché par Raulnet le 2026-12-23 — « le Rust calcule coverage.json, le PHP ce contente de faire l'AST » —, fiche 3.6.
- **Les 18 tests de `tests/Plugin/CyberpunkTCG/Service/GameSetup/`** : supprimés ou réécrits contre la vue du Rust, aucune fiche ne le dit.
- **`cyberpunk:chance:vector` et `cyberpunk:invariants:vector`**, leurs tests et leurs cibles : la 5.3 ne retire que les scripts.
- **`Schema/GameStateSchema.php`**, **`CyberpunkCards.php`**, **`CyberpunkSessionLifecycle.php`** : sans fiche.
- **`measure.md`** : la 4.5 le veut identique à l'octet, il contient des liens vers `Game/Measure/` que la 5.3 supprime ; sa section de la mise en place n'est mesurée que par le PHP.
- **`cards-vector.json`** est par définition « ce que le PHP lit » ; l'aide de test `ServicePlayedInPhp` importe le harnais que la 5.3 supprime.
- **Les liens de la documentation vers un `.php` supprimé** ne font pas rougir `make docs-check` ; 19 fichiers de code citent `Game/` en commentaire.
- **La commande de la 0.1 elle-même** : personne n'est chargé de la retirer à la fin.

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — 1.1, 1.2, 1.3
- **V2** services logiques — 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7, 2.8, 2.9
- **V3** services qui composent — 3.1, 3.2, 3.3, 3.4, 3.6, 3.5
- **V4** ce qui expose — 4.1, 4.2, 4.3, 4.4, 4.5
- **V5** ce qui consomme — 5.1, 5.0, 5.2, 5.3

## ⚖️ à trancher au cadrage de l'étape

**Tranchés par Raulnet le 2026-12-23**, un par un, sur la recommandation de Fable ([ADR 0898](../../../adr/0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md)) : la vue d'un siège portée en Rust ; dix graines de plus par paire avec `baseline` et dix avec un comportement au hasard ; tous les scénarios des tests exportés ; le Rust référence après un gel ; une route `concede` ; deux erreurs nommées en `400` ; l'écart du vol d'un Gig hors de l'étape.

**Posés par l'inventaire et confirmés par Raulnet le 2026-12-23** (« Oui je confirme les quatre »), sur la recommandation de Fable :

<a id="e12-a"></a>
- **⚖️ E12-a — Les cartes fictives des tests.** Vingt-deux fichiers de test jouent des cartes que le corpus n'a pas ; le livre du Rust est compilé dans son exécutable. *Recommandation : un cas porte son livre de cartes, que le Rust lit dans ses tests seulement ; aucune route ne reçoit de carte.* Fiches 1.2, 3.2.
<a id="e12-b"></a>
- **⚖️ E12-b — Qui écrit les cartes et la couverture.** `cards.json`, que le Rust lit, et le registre de ce que le moteur exécute sont écrits par des classes du moteur PHP. *Recommandation : l'export des cartes reste en PHP, du côté du compilateur (ADR 0813), sorti de `Game/` ; la couverture est écrite par le Rust.* Fiche 3.5.
<a id="e12-c"></a>
- **⚖️ E12-c — La bascule.** *Recommandation : un réglage choisit le moteur des sessions tant que les deux existent, le PHP par défaut ; le défaut passe au Rust à la 5.1 et le réglage disparaît à la 5.3.* Fiches 4.1 à 5.3.
<a id="e12-d"></a>
- **⚖️ E12-d — Le numéro du contrat pendant l'étape.** Les routes nouvelles sont nécessaires avant le retrait, et le contrat ne passe en `1.1` qu'après (ADR 0894). *Recommandation : elles s'ajoutent sous `1.0`, puisqu'elles ne changent aucune réponse existante ; le numéro monte à la 5.3.* Fiches 1.1, 5.3.

## Hors périmètre

- **Trois fiches passent entre E12 et E14** ([ADR 0903](../../../adr/0903-avant-le-gel-les-listes-portent-leurs-domaines-apres-e12-trois-fiches-precedent-e14.md)) : le masquage et le vol d'un Gig par un effet, corrigés dans le Rust seul ; l'écriture d'un snapshot, dans le Core.
- **L'écriture d'un snapshot relit tous ceux de la partie** (`GameSession::addSnapshot()`, Core) : un pas coûte 17 ms en moyenne sur les cent premiers rangs et 73 ms du 200e au 300e, pour tout jeu. Trouvé par la 4.1, hors du moteur : une fiche à part, à proposer à Raulnet.
- **Deux fuites possibles du journal**, reproduites telles quelles par la 2.8 et qu'aucune partie du corpus ne joue : la phrase dit le texte de l'option choisie même quand la source de l'effet est cachée au lecteur (alors que `detail.effect.text` est tu dans la même ligne) ; un effet dont la source était cachée avant la réponse et visible après reste « Carte cachée ». Une fiche à part après l'étape, avec le masque d'une attaque.
- **Le masque d'une attaque en cours** : le PHP ne renomme ni `attack.attacker` et `attack.target`, ni les corps de `effects.replaced[].fight` ; un corps parti dans une zone cachée y serait nommé par son identité. La 2.4 le reproduit tel quel, aucun état du corpus ne le montre ; une fiche à part après l'étape, comme le vol d'un Gig par un effet.

- Toute règle changée, y compris un défaut connu du PHP : le vol d'un Gig par un effet reçoit une fiche à part après l'étape.
- Les simulations (E14) et le siège MCTS (E15).
- La migration des moteurs de One Piece et de Riftbound.
- Une optimisation de vitesse, y compris le nombre d'appels au service par lecture d'une session, qui se mesure et se rapporte.
- Le compilateur du texte des cartes, qui reste en PHP (ADR 0813).
