# Cyberpunk — E13 : Vitesse du moteur Rust

**Chantier :** cyberpunk · **Étape :** E13 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E13, [ADR 0891](../../../adr/0891-la-migration-rust-de-cyberpunk-sert-de-reference-aux-autres-jeux-sa-vitesse-recoit-une-etape.md), [ADR 0700](../../../adr/0700-le-moteur-cyberpunk-sera-remplace-par-du-cpp-pour-la-vitesse-des-simulations.md), [ADR 0709](../../../adr/0709-le-moteur-natif-s-ecrit-en-rust-et-remplace-le-php-jeu-par-jeu.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> le moteur Rust de Cyberpunk TCG joue ses simulations aussi vite que son profil le permet, chaque gain mesuré et gardé par les 81 parties à l'octet, et ce que la migration a appris est écrit pour le jeu suivant.

*Recopié mot pour mot de la feuille de route du chantier.*

## Critère de sortie

> le profil d'une partie est publié ; chaque optimisation porte sa mesure avant et après ; le débit des simulations est publié pour le moteur seul et pour le jeu en parallèle, contre le PHP ; les 81 parties restent identiques à l'octet ; le guide de migration d'un moteur en Rust existe et ne nomme Cyberpunk que comme exemple.

*Recopié mot pour mot de la feuille de route du chantier.*

## Tasks

Treize tasks cadrées par Fable le 2026-12-23, à la demande de Raulnet (ADR 0891) : sept au cadrage, puis cinq optimisations du moteur (2.2 à 2.6) sur [le profil de la 0.1](0.1-le-profil-d-une-partie-jouee-en-rust.md#liste), une par poste de temps, et la 2.7 (l'allocateur, ADR 0893). Le profil : copier et jeter l'état 36 % du temps, relire les effets persistants 29 %, chercher qui entend un événement 18 %.

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-le-profil-d-une-partie-jouee-en-rust.md) | Le profil d'une partie jouée en Rust | V0 |
| [1.1](1.1-le-banc-de-vitesse-du-core.md) | Le banc de vitesse du core | V1 |
| [1.2](1.2-la-partie-jouee-sans-empreinte.md) | La partie jouée sans empreinte | V1 |
| [2.1](2.1-le-profil-de-compilation-release.md) | Le profil de compilation release | V2 |
| [2.2](2.2-les-cartes-preparees-au-chargement.md) | Les cartes préparées au chargement | V2 |
| [2.3](2.3-l-etat-modifie-en-place.md) | L'état modifié en place | V2 |
| [2.4](2.4-les-auditeurs-filtres-avant-d-etre-batis.md) | Les auditeurs filtrés avant d'être bâtis | V2 |
| [2.5](2.5-une-carte-designee-par-son-numero.md) | Une carte désignée par son numéro | V2 |
| [2.6](2.6-les-effets-persistants-lus-une-fois-par-offre.md) | Les effets persistants lus une fois par offre | V2 |
| [2.7](2.7-l-allocateur-du-service.md) | L'allocateur du service | V2 |
| [3.1](3.1-les-parties-jouees-en-parallele.md) | Les parties jouées en parallèle | V3 |
| [4.1](4.1-le-debit-des-simulations-publie.md) | Le débit des simulations publié | V4 |
| [5.1](5.1-le-guide-de-migration-d-un-moteur-en-rust.md) | Le guide de migration d'un moteur en Rust | V5 |

**Ordre de lancement** : 0.1 ; puis 1.1 ; 2.1 ; 2.2 ; 2.3 ; 2.4 ; 2.6 ; 2.5 recadrée ; 2.7 ; 1.2 ; 3.1 ; 4.1 ; 5.1. Chacune se mesure sur une machine au repos. Une seule fiche tourne à la fois : deux mesures de vitesse en même temps se faussent l'une l'autre.

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — 1.1, 1.2
- **V2** logique — 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7
- **V3** métier — 3.1
- **V4** exposants — 4.1
- **V5** consommateurs — 5.1

## ⚖️ à trancher au cadrage de l'étape

Quatre points, chacun avec la recommandation de Fable. La 0.1 n'en dépend d'aucun ; les fiches suivantes sont écrites sur la recommandation et se corrigent d'un mot de Raulnet avant leur lancement.

**E13-1 — Un facteur visé, ou une mesure.** *Recommandation* : aucune cible ; le débit se publie, il ne se fixe pas d'avance (`docs/PROJECT_GUIDELINES.md`, « jamais un seuil choisi »). La 0.1 dira ce qui est atteignable.

**E13-2 — Où vit le jeu en parallèle.** Dans le service de `native/core`, qui servirait plusieurs requêtes à la fois, ou du côté PHP, qui lancerait plusieurs processus. *Recommandation* : dans `native/core`, sans nommer de jeu : un second moteur le reçoit sans rien écrire, et l'ADR 0812 garde un seul service.

**E13-3 — L'empreinte d'une partie.** Elle coûte environ 30 % du temps du service. *Recommandation* : `play` la calcule par défaut, une simulation la refuse par un champ de la requête ; le contrat passe en `1.1` avec son ADR, les corps d'aujourd'hui ne changent pas d'un octet.

**E13-4 — Où vit le guide de migration.** *Recommandation* : `native/MIGRATION.md`, à côté du code qu'un second jeu copiera en forme, lié depuis `.agent/plugin.md`.

**Tranché par Raulnet le 2026-12-23, à la lecture de la [2.1](2.1-le-profil-de-compilation-release.md#mesures)** (« *garde fat, et on décide l'allocateur après la 2.3* ») : `lto = "fat"` reste le profil du workspace ; l'allocateur du service (mimalloc ou jemalloc, 30 à 35 % mesurés avant les optimisations) se remesure après la 2.3 et lui est soumis alors.

**La 2.6 se décide après la 2.3** : après la [2.2](2.2-les-cartes-preparees-au-chargement.md#mesures), son poste pèse 4,7 % d'une partie, 0,55 ms, à peine au-dessus de la dispersion du banc.

**Après la [2.3](2.3-l-etat-modifie-en-place.md#mesures)** (une partie à 5,0 ms au banc, 36,8 copies de l'état au lieu de 1 187,7) : le moteur seul fait 5,5 ms par partie dans le service, le service 15,0 ms — l'empreinte et ce qui l'entoure pèsent désormais près des deux tiers du temps du service, ce que vise la [1.2](1.2-la-partie-jouee-sans-empreinte.md). Trois décisions attendent Raulnet sur les mesures de cette fiche : l'allocateur (mimalloc −20 %, jemalloc −19 %, environ 1 ms par partie), la [2.5](2.5-une-carte-designee-par-son-numero.md) (une copie d'état ne pèse plus : 0,2 ms par partie) et la [2.6](2.6-les-effets-persistants-lus-une-fois-par-offre.md) (0,56 ms, 11 % du temps).

**Après la [2.4](2.4-les-auditeurs-filtres-avant-d-etre-batis.md#mesures)** (une partie à 4,0 ms au banc) : le profil fait apparaître un poste qu'aucune fiche ne vise, `CardBook::card_of()`, la recherche d'une carte par son slug — 28 % d'une partie, environ 1,1 ms, sur un seul lancement de profil. Une carte désignée par sa position dans le livre le retirerait : c'est une part de la [2.5](2.5-une-carte-designee-par-son-numero.md), à recadrer si Raulnet la retient.

**Tranché par Raulnet le 2026-12-23, après la 2.4** (« *ok pour les 4 autres* », puis « *Oui on peut très bien utiliser un ID par cartes* », « *une list suffis pour 100 cartes* ») : la 2.6 se lance ; la 2.5 est recadrée — une carte désignée par son numéro dans le livre, dans un tableau ; l'allocateur du service sera mimalloc, remesuré une dernière fois avant d'être écrit ; E13-3 (l'empreinte par défaut, refusée par un champ, contrat `1.1`) et E13-2 (le parallélisme dans `native/core`) sont confirmés. Le moteur PHP ne reçoit ni mesure ni optimisation : il se retire après E13.

**Après la [2.6](2.6-les-effets-persistants-lus-une-fois-par-offre.md#mesures)** (une partie à 3,0 ms au banc) : `card_of()` ne pèse plus que 0,57 ms, la moitié de ses 1,1 ms venant des relectures que la 2.6 retire.

**Après la [2.5](2.5-une-carte-designee-par-son-numero.md#mesures)** (une partie à 2,4 ms au banc, `card_of()` à 0,04 ms) : la dernière mesure de l'allocateur donne mimalloc à 1,80 ms (−26 %), sans rien demander de plus aux images ; la [2.7](2.7-l-allocateur-du-service.md) l'écrit ([ADR 0893](../../../adr/0893-le-service-natif-alloue-par-mimalloc.md)).

**Après la [2.7](2.7-l-allocateur-du-service.md#mesures) et la [1.2](1.2-la-partie-jouee-sans-empreinte.md#mesures)** : une partie à 1,8 ms au banc avec mimalloc ; sans empreinte, le service ne coûte plus que 0,14 ms hors du moteur, et une partie vue de PHP passe de 12,1 à 2,9 ms. Hors du moteur, le premier poste est maintenant l'aller-retour HTTP et `json_decode()` côté PHP, 0,87 ms par partie. **Tranché par Raulnet le 2026-12-23** : le champ `fingerprint` reste optionnel sans montée de version, et le contrat passe en `1.1` après le retrait du PHP ([ADR 0894](../../../adr/0894-une-simulation-refuse-l-empreinte-d-une-partie-par-un-champ-de-la-requete.md)).

**Après la [3.1](3.1-les-parties-jouees-en-parallele.md#mesures)** : sur seize fils le moteur seul joue environ 3 400 parties par seconde contre 517 sur un (6,6 fois, les cœurs plafonnent), et un processus PHP en reçoit environ 1 500 du service. **Tranché par Raulnet le 2026-12-23** : « Important le multi coeur ne doit tourner que pour les simulations », sans condition ni exception à écrire — le service démarre à un fil, `ENGINE_THREADS=N` se pose au lancement d'une simulation ([ADR 0895](../../../adr/0895-le-service-natif-sert-plusieurs-requetes-a-la-fois.md)). Ces trois points sont tranchés depuis (voir plus bas).

**Après la [4.1](4.1-le-debit-des-simulations-publie.md#mesures)** : [le débit publié](../../../../src/Plugin/CyberpunkTCG/document/engine/speed.md) — 510 parties par seconde sur un fil et environ 3 300 sur seize pour le moteur seul, environ 1 500 vues d'un processus PHP, contre 12 pour le PHP. Une campagne longue sur seize fils retombe vers 2 000 parties par seconde quand le processeur chauffe. La copie corrigée de `tiny_http` est confirmée par Raulnet (ADR 0895) ; la route par lot et la méthode du Core sont tranchées pour E14 ([ADR 0897](../../../adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)).

**Le retrait du moteur PHP vient après cette étape** (Raulnet, 2026-12-23 : « *On pouirra retirer le php à la fin de l'optimisation de Rust pour Cyberpunik* ») : E12 se cadre une fois E13 fermée.

<a id="resultat"></a>
### Résultat — fermée le 2026-12-23

Treize fiches sur treize, chacune relue et mergée par Fable. Le critère de sortie est tenu : le profil est publié ([0.1](0.1-le-profil-d-une-partie-jouee-en-rust.md)), chaque optimisation porte sa mesure avant et après, [le débit est publié](../../../../src/Plugin/CyberpunkTCG/document/engine/speed.md) pour le moteur seul et pour le jeu en parallèle contre le PHP, les 81 parties sont identiques à l'octet après chaque fiche, et [le guide de migration](../../../../native/MIGRATION.md) existe.

| | À la fermeture d'E11 | À la fermeture d'E13 |
|---|---:|---:|
| Moteur seul, un fil, ms par partie au banc | 22,3 | 1,96 |
| Moteur seul, parties par seconde, un fil | 44 | 510 |
| Moteur seul, parties par seconde, seize fils | — | environ 3 300 |
| Vu de PHP, parties par seconde | 29 (avec empreinte) | environ 1 500 (sans empreinte, seize à la fois) |
| Moteur PHP, parties par seconde | 12 | 12 (non remesuré) |

Les nombres sont ceux de [`speed.md`](../../../../src/Plugin/CyberpunkTCG/document/engine/speed.md), mesurés sur une machine au repos ; une autre session en rend d'autres.

**Ce que l'étape laisse ouvert** :

- Une campagne longue sur seize fils retombe vers 2 000 parties par seconde quand le processeur chauffe.
- La moitié du temps d'une partie sert à bâtir les offres et les verdicts ; aucune fiche ne l'a visé.
- Le client PHP limite avant le moteur ; la route de campagne d'E14 le contourne ([ADR 0897](../../../adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)).
- Le guide n'a été relu à froid par personne, et aucun second moteur ne l'a encore suivi.
- Les contradictions entre fiches, ADR et commentaires du code que la [5.1](5.1-le-guide-de-migration-d-un-moteur-en-rust.md) a relevées sans les corriger.

## Hors périmètre

- **Le plateau, les routes de session et la suite e2e** : la vitesse du plateau est suffisante (ADR 0891).
- **Toute règle du jeu** : le Rust reproduit le PHP tel qu'il est ; un écart trouvé en optimisant se rapporte, il ne se corrige pas ici.
- **Les trois critères restants de l'ADR 0814 et le retrait du PHP** : étape E12.
- **La chaîne de décision** : étape E10.
- **La vitesse du moteur PHP.**
- **Le moteur Rust d'un autre jeu** : E13 écrit ce qu'il lira, elle ne le commence pas.
