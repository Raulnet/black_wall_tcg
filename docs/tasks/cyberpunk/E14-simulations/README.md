# Cyberpunk — E14 : Simulations

**Chantier :** cyberpunk · **Étape :** E14 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E14, [ADR 0897](../../../adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md), [ADR 0900](../../../adr/0900-les-simulations-ont-un-hasard-par-source-des-variantes-imposees-et-une-synthese-par-adversaire-position-et-main.md), [ADR 0896](../../../adr/0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md), [ADR 0895](../../../adr/0895-le-service-natif-sert-plusieurs-requetes-a-la-fois.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> une campagne de simulations de Cyberpunk TCG se décrit par une configuration, se joue sur le moteur Rust, et rend une synthèse que l'on compare à celle d'une autre campagne, pour découvrir comment un deck doit se jouer selon son adversaire, sa position et sa main de départ.

*Recopié mot pour mot de la feuille de route du chantier.*

## Critère de sortie

> une campagne décrite en JSON se lance par une commande et depuis l'admin ; sa synthèse est en base avec sa configuration et sa graine, et se rejoue à l'identique ; elle se lit par adversaire, par position et par main de départ ; deux synthèses se comparent à l'écran ; une graine se joue en huit variantes ; le nombre de fils ne dépasse pas le plafond de la machine ; rien de ce qui est propre à Cyberpunk n'est dans le Core ni dans `native/core`.

*Recopié mot pour mot de la feuille de route du chantier.*

## Tasks

Quinze tasks cadrées par Fable le 2026-12-24, sur les huit ⚖️ de l'ADR 0897 et les six points de l'ADR 0900. Aucune ne se lance avant la fin d'[E12](../E12-retrait-du-moteur-php/README.md) : le Rust doit être seul à faire foi. **Ajouté le 2026-12-24, à la fermeture d'E12** : les 0.3 et 0.4, deux corrections du Rust décidées par l'[ADR 0903](../../../adr/0903-avant-le-gel-les-listes-portent-leurs-domaines-apres-e12-trois-fiches-precedent-e14.md), passent avant la 0.1 ; dix-sept tasks. **Ajouté le 2026-12-25** : la 4.2, sur [ADR 0905](../../../adr/0905-un-worker-joue-les-campagnes-les-eddies-d-un-may-pay-comptent-le-contrat-reste-en-1-3-une-graine-pour-tous-les-adversaires.md) — dix-huit tasks. La 4.3 s'y est ajoutée le même jour. **Ajouté le 2026-12-27** : la 5.3, sur la demande de Raulnet devant une campagne longue et muette — vingt tasks.

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-le-hasard-tire-par-source.md) | Le hasard tiré par source | V0 |
| [0.2](0.2-le-plafond-de-fils-mesure.md) | Le plafond de fils mesuré | V0 |
| [0.3](0.3-le-masquage-d-une-attaque-et-du-journal-corrige.md) | Le masquage d'une attaque et du journal corrigé | V0 |
| [0.4](0.4-le-vol-d-un-gig-par-un-effet-lit-les-interdictions.md) | Le vol d'un Gig par un effet lit les interdictions | V0 |
| [1.1](1.1-le-contrat-d-une-campagne.md) | Le contrat d'une campagne | V1 |
| [1.2](1.2-la-synthese-et-ses-comptes.md) | La synthèse et ses comptes | V1 |
| [1.3](1.3-native-config-json-genere-au-build.md) | `native_config.json`, généré au build | V1 |
| [2.1](2.1-la-signature-de-domaines-d-un-deck.md) | La signature de domaines d'un deck | V2 |
| [2.2](2.2-les-comptes-d-une-partie-en-rust.md) | Les comptes d'une partie, en Rust | V2 |
| [2.3](2.3-le-mulligan-et-le-premier-joueur-imposes.md) | Le mulligan et le premier joueur imposés | V2 |
| [2.4](2.4-la-main-de-depart-dans-les-comptes.md) | La main de départ dans les comptes | V2 |
| [3.1](3.1-la-campagne-jouee-par-le-service.md) | La campagne jouée par le service | V3 |
| [3.2](3.2-les-huit-variantes-d-une-graine.md) | Les huit variantes d'une graine | V3 |
| [3.3](3.3-le-lanceur-php.md) | Le lanceur PHP | V3 |
| [4.1](4.1-l-api-des-campagnes.md) | L'API des campagnes | V4 |
| [4.2](4.2-le-worker-des-campagnes-et-deux-restes.md) | Le worker des campagnes, et deux restes | V4 |
| [4.3](4.3-gorilla-arms-garde-pour-voleur-l-unit-partie.md) | Gorilla Arms garde pour voleur l'Unit partie | V4 |
| [5.1](5.1-l-ecran-des-campagnes.md) | L'écran des campagnes | V5 |
| [5.2](5.2-la-premiere-etude.md) | La première étude | V5 |
| [5.3](5.3-la-progression-d-une-campagne.md) | La progression d'une campagne | V5 |

<a id="forme"></a>
### La forme

**Une campagne** est une ligne en base : le jeu, la configuration (un JSON que le Core stocke sans le lire), la graine, le nombre de parties, son état, les réglages recopiés et sa synthèse (un second JSON opaque). **Le brut n'est jamais stocké** : le service joue, compte au fil de l'eau et rend la synthèse seule ; une campagne se rejoue à l'octet depuis sa configuration et sa graine.

**Trois sortes de sources de hasard** : le deck (une par siège), les dés, qui commence. Une campagne en impose certaines — le mulligan de chaque siège, le premier joueur — et laisse la graine tirer les autres. **Huit variantes d'une graine** : aucun mulligan, un siège seul, l'autre seul, les deux, fois l'un puis l'autre siège qui commence.

**La synthèse** se lit par signature adverse, par position et par main de départ ; chaque chiffre a son échantillon, sans seuil.

**Le partage Core / plugin** : le Core et `native/core` portent l'enveloppe (la campagne, son stockage, son lancement, les fils et leur plafond, l'écran qui liste et compare) ; le plugin porte le contenu (le schéma de sa configuration, ce qu'il compte, sa signature, l'affichage de sa synthèse). Le pool de simulations est par jeu.

## Vagues

- **V0** le socle — 0.3, 0.4, 0.1, 0.2
- **V1** contrats — 1.1, 1.2, 1.3
- **V2** les pièces — 2.1, 2.2, 2.3, 2.4
- **V3** ce qui compose — 3.1, 3.2, 3.3
- **V4** l'API — 4.1, puis 4.2 après la 5.1, puis 4.3 après la 5.2
- **V5** l'écran et l'étude — 5.1, 5.2, puis 5.3

Une fiche à la fois par un agent Opus en worktree, relue et mergée par Fable ; les fiches d'une même vague sans dépendance entre elles peuvent aller de front.

## ⚖️ à trancher au cadrage de l'étape

**Tranchés par Raulnet le 2026-12-23**, un par un ([ADR 0897](../../../adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)) : les synthèses d'abord avec `baseline` ; E12 avant E14 ; le budget du MCTS en nombre de tirages ; les combos sur quatre tours au plus, sans seuil, avec leurs dérives et leurs quatre mesures ; deux étapes ; rien de brut, une graine par campagne, un résultat par adversaire ; la route de campagne et son contrat ; les neuf listes pour commencer.

**Tranchés par Raulnet le 2026-12-23 et le 2026-12-24** ([ADR 0900](../../../adr/0900-les-simulations-ont-un-hasard-par-source-des-variantes-imposees-et-une-synthese-par-adversaire-position-et-main.md)) : `native_config.json` par jeu, généré au build, non commité ; un plafond de fils ; un compteur de hasard par source — deck, dés, qui commence ; huit variantes d'une graine ; la main de départ et la position dans la synthèse.

**Dit par la fiche [0.1](0.1-le-hasard-tire-par-source.md#first)** : le hasard désigne qui choisit (7.5.1), ce joueur décide (7.5.2) ; une campagne qui impose le premier joueur impose donc aussi cette réponse.

## Hors périmètre

- **Le siège MCTS, les combos et leurs dérives** : E15, à cadrer après E14 ([la proposition](#e15)).
- **Les scénarios de hasard imposé** au-delà du mulligan et du premier joueur (tous les jets de Gig à 1, le deck trié par coût) : une suite que le compteur par source rend possible.
- La chaîne à quatre étages et les profils d'IA de Cyberpunk : E10. Ce que ces campagnes découvrent nourrit d'abord le playbook (E17) et les plans de jeu (E18), qu'E10 lit (ADR 0926).
- Les simulations de Riftbound et de One Piece : chacun aura les siennes, après la migration de son moteur.
- Les KPI qui identifient un archétype : l'analyse de deck.
- Une base d'analyse à part : PostgreSQL suffit tant que seules les synthèses sont gardées.

<a id="e15"></a>
### E15 — Le siège MCTS, proposée et non cadrée

| Vague | Fiche | Ce qu'elle livre |
|---|---|---|
| V0 | Les décisions | le budget, l'adversaire imaginé, ce qu'on publie |
| V1 | La vue de siège pour la recherche | ce qu'elle a le droit de lire (ADR 0896), prouvé |
| V2 | Le tirage de ce qui est caché | les mains et les decks tirés parmi les cartes des listes non visibles |
| V2 | La recherche | le MCTS sans plan, déterministe par la graine |
| V3 | Le comportement `mcts` | choisi dans une configuration et à la création d'une partie |
| V3 | Les comptes de la recherche | les tirages et l'estimation par action, dans la synthèse |
| V3 | Les combos | les suites comptées sur une fenêtre de tours, leurs dérives, enregistrées par adversaire et par position |
| V4 | Le plateau | un humain contre le MCTS, son délai mesuré |
| V5 | Les trois scénarios | recherche contre recherche, plan contre recherche et l'inverse (ADR 0706) |

Un MCTS guidé par un plan de jeu et un playbook est une suite possible, à côté du MCTS sans plan qui reste l'arbitre (ADR 0887) ; il attend le playbook d'E17 et les plans d'E18 (ADR 0926).
