# Cyberpunk — E11 : Moteur Rust

**Chantier :** cyberpunk · **Étape :** E11 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E11, [ADR 0700](../../../adr/0700-le-moteur-cyberpunk-sera-remplace-par-du-cpp-pour-la-vitesse-des-simulations.md), [ADR 0709](../../../adr/0709-le-moteur-natif-s-ecrit-en-rust-et-remplace-le-php-jeu-par-jeu.md), [ADR 0725](../../../adr/0725-l-ordre-cyberpunk-moteur-php-plateau-migration-rust-action-par-action-comparaison.md), [ADR 0812](../../../adr/0812-le-moteur-rust-est-un-service-qui-tourne-a-cote-du-php.md), [ADR 0813](../../../adr/0813-le-moteur-rust-lit-les-cardast-du-compilateur-php.md), [ADR 0814](../../../adr/0814-le-moteur-rust-est-valide-par-quatre-criteres-cumules.md), [ADR 0815](../../../adr/0815-le-moteur-rust-est-compile-par-son-conteneur-jamais-suivi.md), [ADR 0816](../../../adr/0816-baseline-est-portee-en-rust-a-l-identique.md), [ADR 0817](../../../adr/0817-la-migration-rust-suit-l-ordre-d-une-partie.md), [ADR 0818](../../../adr/0818-le-moteur-rust-a-un-core-que-php-appelle-et-qui-adresse-le-moteur-du-jeu.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> le moteur de Cyberpunk TCG est réécrit en Rust, action par action dans l'ordre d'une partie, chaque action prouvée identique à l'octet au moteur PHP, jusqu'à jouer une partie entière CPU contre CPU sans PHP.

*Recopié mot pour mot de la feuille de route du chantier.*

## Critère de sortie

> le registre de parité ne porte plus aucune ligne « non migré » ; les 81 parties de référence jouées entièrement en Rust sont identiques à l'octet à celles du PHP ; la vitesse du Rust est publiée contre celle du PHP ; le moteur PHP n'a pas bougé et reste celui des parties.

*Recopié mot pour mot de la feuille de route du chantier.*

<a id="resultat"></a>
**Étape fermée le 2026-12-23** : 48 tasks livrées sur 48. **Les 81 parties de référence jouées entièrement en Rust sont
celles du PHP, 81 sur 81 à l'octet** ([5.1](5.1-les-81-parties-a-l-octet-en-rust.md#livree)), tenues par
`make cyberpunk-game-measure-check ENGINE=rust` : le premier des quatre critères de
[ADR 0814](../../../adr/0814-le-moteur-rust-est-valide-par-quatre-criteres-cumules.md), et lui seul. Le moteur PHP fait
toujours foi ; aucune session ne passe par le Rust.

| Le critère de sortie dit | L'état |
|---|---|
| plus aucune ligne « non migré » au registre | **105 lignes migrées, une reste « non migrée » : `verb:cost`**, 0 occurrence. Ce n'est jamais une instruction résolue ([4.1](4.1-le-moteur-cyberpunk-servi-par-les-routes-de-jeu.md)) : aucun code ne manque, mais la ligne est là. La garder ou la retirer du registre est soumis à Raulnet |
| les 81 parties identiques à l'octet | tenu |
| la vitesse du Rust publiée contre celle du PHP | tenu ([4.4](4.4-la-vitesse-mesuree.md#mesures)) |
| le moteur PHP n'a pas bougé | **aucun portage ne l'a modifié, mais il a été corrigé pendant l'étape** : ADR 0878 (2.2.1), ADR 0879 et 0880 (2.2.2), les étiquettes comparées sans casse (review de la 3.14), [E8/2.23.13](../E8-moteur/2.23.13-un-remplacement-dont-la-carte-a-quitte-le-jeu-ne-s-offre-plus.md#livree) |
| il reste celui des parties | tenu |

La suite e2e n'est pas rejouée à cette fermeture : la 5.1 ne touche ni écran, ni route, ni session.

<a id="reste-pour-e12"></a>
### Ce qui reste pour E12

**Les trois autres critères de l'ADR 0814**, puis le retrait :

1. **Des parties en plus sur d'autres graines, à l'octet.** Leur nombre est à fixer au cadrage. `baseline` aux deux
   sièges ne bloque, ne réagit, ne refuse un effet et ne prend de mulligan jamais
   ([les actions](../../../../src/Plugin/CyberpunkTCG/document/engine/measure.md#actions)) : d'autres graines avec elle
   seule n'exerceront pas ces gestes, que le harnais ne compare qu'une à trois fois chacun.
2. **Les scénarios des tests du moteur rejoués contre le Rust.** Un trou constaté dit à quoi ils servent : un Rust qui
   vole un Gig de trop à partir de 30 de power passe les 81 parties, le harnais de parité et tous les tests Rust
   ([la casse](5.1-les-81-parties-a-l-octet-en-rust.md#casses)).
3. **Le plateau joué sur le Rust.** Aucune session n'y passe.
4. **Le retrait du moteur PHP**, une fois les quatre tenus. L'issue peut être un refus (ADR 0725). Le premier critère se
   lit dans `measure.md`, que le PHP écrit, et le harnais de parité rejoue le PHP : le retrait devra dire ce qui les
   remplace.

**Les points ouverts**, relevés par les fiches et leurs reviews, non tranchés :

- **La concession n'est branchée par aucune route.** Elle est portée et prouvée par son vecteur ; elle porte sur une
  session, et la liste des routes est fermée ([3.16](3.16-la-fin-de-partie.md), [4.3](4.3-le-pont-php.md#livree)).
- **145 sites où le PHP lève rendent encore `501 not_migrated`** au lieu de son message
  ([le compte](../../../../src/Plugin/CyberpunkTCG/document/engine/http.md), inventaire de la 4.1, non recompté ici ; la
  fiche 4.1 écrit 146 par endroits). Aucune partie rejouée n'en rencontre. S'y ajoutent les formes qu'aucune carte du
  corpus n'imprime. Une garde convertie rend `400 bad_request` : ce choix de la 4.1 est soumis à Raulnet.
- **La vitesse** : environ 23 ms par partie en Rust release, non profilé ; l'empreinte et ce qui entoure la partie font
  environ 30 % du temps du service ; le service sert une requête à la fois
  ([4.4](4.4-la-vitesse-mesuree.md#livree)).
- **Une quantité de liste qui déborde l'entier du PHP** : `TypeError` en PHP, liste refusée en `422` par le Rust.
- **Aucun refus de règle (`422`) n'est rejoué par le harnais** : il ne joue que des réponses acceptées. Les refus sont
  prouvés par les vecteurs.
- **Le vol de Gig par un effet ne lit aucune interdiction de vol**, en PHP comme en Rust ; seule l'attaque les lit
  ([3.27](3.27-les-restrictions.md)). Écart de règle du PHP rapporté à Raulnet, reproduit tel quel.

## Tasks

Quarante-six tasks cadrées par Fable le 2026-12-14, à la demande de Raulnet, sur ses sept réponses du jour (ADR 0812 à 0818). **Aucune ne se lance avant la fermeture du palier B du [plateau](../E9-plateau/README.md)** (ADR 0725), sauf la 0.2, qui ne touche ni au moteur ni à l'écran. Ce cadrage remplace celui du 2026-12-12 en C++ (vingt-sept fiches, jamais suivies dans git — ADR 0738).

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-rust-explique-a-raulnet.md) | Rust expliqué à Raulnet | V0 |
| [0.2](0.2-le-squelette-c-purge.md) | Le squelette C++ purgé | V0 |
| [1.1](1.1-le-workspace-rust-son-core-et-son-conteneur.md) | Le workspace Rust, son core et son conteneur | V1 |
| [1.2](1.2-le-contrat-d-etat-le-json-relu-et-reecrit-a-l-octet.md) | Le contrat d'état : le JSON relu et réécrit à l'octet | V1 |
| [1.3](1.3-le-contrat-du-tirage-seededchance-reproduit.md) | Le contrat du tirage : SeededChance reproduit | V1 |
| [1.4](1.4-le-contrat-des-cartes-les-cardast-et-les-caracteristiques-lus.md) | Le contrat des cartes : les CardAst et les caractéristiques lus | V1 |
| [1.5](1.5-le-contrat-http-du-service.md) | Le contrat HTTP du service | V1 |
| [1.6](1.6-le-harnais-de-parite-et-son-registre.md) | Le harnais de parité et son registre | V1 |
| [2.1](2.1-les-faits-et-leur-application.md) | Les faits et leur application | V2 |
| [2.2](2.2-les-invariants-de-l-etat.md) | Les invariants de l'état | V2 |
| [2.2.1](2.2.1-une-legend-equipee-renvoyee-sous-le-deck-est-retiree-du-jeu.md) | Une Legend équipée renvoyée sous le deck est retirée du jeu (correction du moteur PHP, ADR 0878) | V2 |
| [2.2.2](2.2.2-l-attaque-prend-fin-des-qu-une-de-ses-cartes-quitte-le-terrain.md) | L'attaque prend fin dès qu'une de ses cartes quitte le terrain (correction du moteur PHP, ADR 0879) | V2 |
| [2.3](2.3-les-offres-et-le-verdict-d-une-action.md) | Les offres et le verdict d'une action | V2 |
| [2.4](2.4-le-paiement.md) | Le paiement | V2 |
| [3.1](3.1-la-mise-en-place-qui-commence.md) | La mise en place : qui commence | V3 |
| [3.2](3.2-la-mise-en-place-le-mulligan.md) | La mise en place : le mulligan | V3 |
| [3.3](3.3-le-debut-du-tour.md) | Le début du tour | V3 |
| [3.4](3.4-le-roll-in.md) | Le Roll In | V3 |
| [3.5](3.5-passer-le-tour.md) | Passer le tour | V3 |
| [3.6](3.6-vendre-une-carte.md) | Vendre une carte | V3 |
| [3.7](3.7-jouer-une-unit.md) | Jouer une Unit | V3 |
| [3.8](3.8-jouer-un-gear.md) | Jouer un Gear | V3 |
| [3.9](3.9-jouer-un-program.md) | Jouer un Program | V3 |
| [3.10](3.10-appeler-une-legend.md) | Appeler une Legend | V3 |
| [3.11](3.11-une-legend-au-field.md) | Une Legend au field | V3 |
| [3.12](3.12-attaquer.md) | Attaquer | V3 |
| [3.13](3.13-la-react-step.md) | La React Step | V3 |
| [3.14](3.14-le-combat.md) | Le combat | V3 |
| [3.15](3.15-le-vol-d-un-gig.md) | Le vol d'un Gig | V3 |
| [3.16](3.16-la-fin-de-partie.md) | La fin de partie | V3 |
| [3.17](3.17-baseline-en-rust.md) | baseline en Rust | V3 |
| [3.18](3.18-le-socle-des-effets.md) | Le socle des effets | V3 |
| [3.19](3.19-les-conditions.md) | Les conditions | V3 |
| [3.20](3.20-les-cibles-et-les-comptes.md) | Les cibles et les comptes | V3 |
| [3.21](3.21-les-verbes-de-zone.md) | Les verbes de zone | V3 |
| [3.22](3.22-les-verbes-du-terrain.md) | Les verbes du terrain | V3 |
| [3.23](3.23-les-verbes-des-gigs-et-des-eddies.md) | Les verbes des Gigs et des Eddies | V3 |
| [3.24](3.24-les-verbes-de-choix-et-de-permission.md) | Les verbes de choix et de permission | V3 |
| [3.25](3.25-les-effets-persistants.md) | Les effets persistants | V3 |
| [3.26](3.26-les-remplacements.md) | Les remplacements | V3 |
| [3.27](3.27-les-restrictions.md) | Les restrictions | V3 |
| [3.28](3.28-activer-un-effet.md) | Activer un effet | V3 |
| [3.29](3.29-les-evenements-entendus.md) | Les événements entendus | V3 |
| [4.1](4.1-le-moteur-cyberpunk-servi-par-les-routes-de-jeu.md) | Le moteur Cyberpunk servi par les routes de jeu | V4 |
| [4.2](4.2-la-partie-entiere-jouee-en-rust.md) | La partie entière jouée en Rust | V4 |
| [4.3](4.3-le-pont-php.md) | Le pont PHP | V4 |
| [4.4](4.4-la-vitesse-mesuree.md) | La vitesse mesurée | V4 |
| [5.1](5.1-les-81-parties-a-l-octet-en-rust.md) | Les 81 parties à l'octet en Rust | V5 |

**Ordre de lancement** : celui d'une partie ([ADR 0817](../../../adr/0817-la-migration-rust-suit-l-ordre-d-une-partie.md)). Le socle — 0.2 ; 1.1 ; puis 1.2 ‖ 1.3 ‖ 1.4, deux de front au plus ; 1.5 ; 1.6 ; 2.1 ‖ 2.2 ; 2.3 ; 2.4. La mise en place — 3.1 ; 3.2. Le tour sans effet — 3.3 à 3.16, dans l'ordre. `baseline` — 3.17. Les effets — 3.18 ; 3.19 ‖ 3.20 ; 3.29 ; puis 3.21 à 3.28. Les exposants — 4.1 à 4.4. La fermeture — 5.1. Chaque fiche du tour et des effets se valide sur le registre de parité de la [1.6](1.6-le-harnais-de-parite-et-son-registre.md) : le nombre d'occurrences comparées à l'octet se lit ligne par ligne, et c'est lui l'avancement.

## Vagues

- **V0** questions ouvertes et décisions — 0.1, 0.2
- **V1** contrats — 1.1, 1.2, 1.3, 1.4, 1.5, 1.6
- **V2** logique — 2.1, 2.2, 2.3, 2.4
- **V3** métier — 3.1 à 3.29
- **V4** exposants — 4.1, 4.2, 4.3, 4.4
- **V5** consommateurs — 5.1

## ⚖️ à trancher au cadrage de l'étape

Aucun n'est ouvert : les sept points de cadrage sont tranchés par Raulnet le 2026-12-14 — le service à côté du PHP ([ADR 0812](../../../adr/0812-le-moteur-rust-est-un-service-qui-tourne-a-cote-du-php.md)), les CardAst du compilateur PHP ([ADR 0813](../../../adr/0813-le-moteur-rust-lit-les-cardast-du-compilateur-php.md)), les quatre critères de validation ([ADR 0814](../../../adr/0814-le-moteur-rust-est-valide-par-quatre-criteres-cumules.md)), la compilation par le conteneur ([ADR 0815](../../../adr/0815-le-moteur-rust-est-compile-par-son-conteneur-jamais-suivi.md)), `baseline` portée à l'identique ([ADR 0816](../../../adr/0816-baseline-est-portee-en-rust-a-l-identique.md)), l'ordre d'une partie ([ADR 0817](../../../adr/0817-la-migration-rust-suit-l-ordre-d-une-partie.md)), un core que PHP appelle et qui adresse le moteur du jeu ([ADR 0818](../../../adr/0818-le-moteur-rust-a-un-core-que-php-appelle-et-qui-adresse-le-moteur-du-jeu.md)). L'emplacement `native/core/` et `native/cyberpunk/` est le choix de Fable sur cette dernière réponse, à l'image de `src/Core` et `src/Plugin` ; il se corrige d'un mot de Raulnet avant la 1.1.

## Hors périmètre

- **La comparaison finale et le retrait du moteur PHP** : étape E12 — les graines en plus, les tests du moteur rejoués contre le Rust, le plateau joué sur le Rust, puis la suppression.
- **Le compilateur du texte des cartes**, qui reste en PHP ([ADR 0813](../../../adr/0813-le-moteur-rust-lit-les-cardast-du-compilateur-php.md)).
- **Toute correction de règle** : le Rust reproduit le PHP tel qu'il est ; un écart trouvé en portant devient une fiche d'E8.
- **One Piece et Riftbound** : leur moteur Rust vient après la validation de celui de Cyberpunk (ADR 0709), chacun dans son crate.
- **L'IA à quatre étages** (E10).
