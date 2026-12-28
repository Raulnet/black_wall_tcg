# Porter le moteur d'un jeu en Rust — le guide

Ce guide se lit **avant** d'ouvrir le crate d'un second jeu. Il dit ce qui est déjà fait, dans quel ordre porter le reste,
ce qui tient chaque marche, et ce qui coûte cher à changer après coup.

Un seul moteur a été porté : celui de Cyberpunk TCG, à l'étape [E11](../docs/tasks/cyberpunk/E11-moteur-rust/README.md#resultat), puis accéléré à l'étape
[E13](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/README.md). Chaque règle est donc dite pour « un jeu », et **Cyberpunk n'est que l'exemple** qui la suit. Les
chiffres sont les siens. Le guide résume et renvoie : le détail, les tables et les essais écartés sont dans les fiches.

**Par où commencer, en quatre lignes** :

1. Lire [les règles tranchées](#regles), puis poser à Raulnet [les questions qui restent propres au jeu](#a-demander).
2. Ouvrir un crate vide, l'enregistrer, le voir répondre `501` ([la marche 0](#marche-0)).
3. Porter **l'état**, et lui seul. **La première garde** est la sienne : chaque état d'un corpus écrit par le PHP, relu et
   réécrit par le Rust, est identique à l'octet ([la marche 1](#marche-1)).
4. Prendre [les choix qui font la vitesse](#vitesse) avant la première règle, pas après la dernière.

| Section | Ce qu'elle répond |
|---|---|
| [Les mots de Rust](#mots) | crate, trait, workspace… en une phrase chacun |
| [1. Ce qui est déjà là](#recu) | ce qu'un moteur reçoit, et ce qu'il fournit |
| [2. L'ordre du portage](#ordre) | les marches, leur preuve, leur piège, leur coût |
| [3. Les choix qui font la vitesse](#vitesse) | ce qu'il a fallu défaire chez Cyberpunk |
| [4. Mesurer](#mesurer) | la méthode, et ce qu'une mesure ne dit pas |
| [5. Les pièges](#pieges) | ce qui a fait perdre du temps, ou donné un résultat faux |
| [6. Les règles tranchées](#regles) | les décisions, chacune avec son ADR |
| [7. Ce que ce guide ne couvre pas](#hors) | et les trous de preuve connus |
| [8. La liste de contrôle](#liste) | à cocher |

<a id="mots"></a>
## Les mots de Rust employés ici

Une introduction plus longue est dans [Rust expliqué](../docs/tasks/cyberpunk/E11-moteur-rust/0.1-rust-explique-a-raulnet.md).

| Mot | Ce que c'est |
|---|---|
| **crate** | un paquet, l'équivalent d'un paquet Composer |
| **workspace** | plusieurs crates construits ensemble, avec un seul fichier de versions : le dossier `native/` |
| **trait** | une interface PHP |
| **`struct`, `enum`** | une classe de données ; une liste fermée de cas, dont chacun peut porter ses propres données |
| **`Result`, `Option`** | une valeur qui est soit un succès soit une erreur ; soit présente soit absente. L'appelant doit traiter les deux cas |
| **emprunter, posséder** | lire la donnée d'un autre (`&etat`), ou la recevoir pour soi (`etat`). Le compilateur refuse de modifier ce qu'un autre lit |
| **`clone()`** | une copie complète, toujours écrite en toutes lettres |
| **panique** | l'équivalent d'une exception que personne n'attendait |
| **feature** | une option de compilation, éteinte si on ne la demande pas |
| **LTO** | une optimisation faite à la fin de la compilation, sur tous les crates à la fois |
| **allocateur** | le code qui donne et reprend la mémoire à chaque création de chaîne ou de liste |
| **fil** | un traitement qui avance en même temps que d'autres dans le même programme |

<a id="recu"></a>
## 1. Ce qui est déjà là

Le workspace a trois crates : `native/core`, qui ne nomme aucun jeu ; `native/cyberpunk`, le moteur d'un jeu ;
`native/service`, les exécutables. Il en faut trois parce que Cargo, l'équivalent de Composer, refuse un cycle : le core
ne peut pas dépendre du moteur qui dépend de lui ([ADR 0818](../docs/adr/0818-le-moteur-rust-a-un-core-que-php-appelle-et-qui-adresse-le-moteur-du-jeu.md), [E11/1.1](../docs/tasks/cyberpunk/E11-moteur-rust/1.1-le-workspace-rust-son-core-et-son-conteneur.md)).

<a id="sans-rien-ecrire"></a>
### Ce qu'un moteur reçoit sans rien écrire

| Ce qui est reçu | Où | Ce que cela lui donne |
|---|---|---|
| le serveur et ses routes | `native/core/src/http.rs`, `registry.rs` | `GET /health`, et `POST /{jeu}/advance`, `answer`, `legal-actions`, `play`, adressées par le slug du jeu ; six autres sont [écrites](core/CONTRACT.md#routes-ajoutees), et un moteur qui ne les sert pas répond `501` |
| la forme du contrat, sa version | `native/core/src/contract.rs`, [`CONTRACT.md`](core/CONTRACT.md) | l'enveloppe, les quatre formes de réponse, les erreurs, le contrôle des versions, la durée annoncée en en-tête |
| la panique rattrapée | `native/core/src/http.rs` | un moteur qui panique rend `500`, et le service continue |
| le banc de vitesse | `native/core/src/bench.rs`, `make engine-bench GAME={slug}` | le temps par partie et le débit, dès que le moteur fournit ses parties de référence ([E13/1.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/1.1-le-banc-de-vitesse-du-core.md#extension)) |
| plusieurs parties à la fois | `native/core/src/threads.rs`, `ENGINE_THREADS`, `THREADS=` | rien à écrire pour cela, à condition de ne rien partager entre deux parties ([E13/3.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md#second-jeu)) |
| les réglages de la machine | `native/core/src/config.rs`, `native/config/native_config.json` | sa section du fichier et son plafond de fils, écrits au build ([les réglages](core/CONTRACT.md#reglages)) |
| le profil de compilation | `[profile.release]` de `native/Cargo.toml` | la LTO sur tous les crates ([E13/2.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.1-le-profil-de-compilation-release.md#second-jeu)) |
| l'allocateur | `native/service/src/lib.rs` | mimalloc, dans `engine` et dans `bench`, et ce qui lui fait rendre sa mémoire libre avant une campagne ([E13/2.7](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.7-l-allocateur-du-service.md#second-jeu)) |
| la mémoire d'un travail long | `native/core/src/memory.rs` | son pic, que le moteur demande par `memory::watch()` et rend dans `Outcome::Measured` ([la clef](core/CONTRACT.md#memoire)) |
| l'image et les conteneurs | `native/Dockerfile`, services `engine` et `cargo` de `compose.yaml` | rien n'est compilé sur l'hôte, aucun exécutable n'entre dans git ([ADR 0815](../docs/adr/0815-le-moteur-rust-est-compile-par-son-conteneur-jamais-suivi.md)) |
| les tests et l'analyse du workspace | `make cyberpunk-rust-test`, `make cyberpunk-rust-lint` | malgré leur nom, elles passent `--workspace` : elles couvrent tout crate ajouté |
| le contrat du côté PHP | `src/Core/Contract/NativeGameEngineInterface.php` et `NativeGameEngineService` | la porte par laquelle le PHP interroge le moteur d'un jeu ([ADR 0888](../docs/adr/0888-le-moteur-natif-d-un-jeu-est-un-contrat-optionnel-du-core.md)) |

**Le profil d'échantillonnage n'est pas reçu.** L'outil qui dit *où* va le temps,
`native/service/examples/profile_games.rs`, nomme les fonctions de Cyberpunk. Un second jeu écrit le sien, dans le même
dossier `native/service/examples/` : là seulement il mesure l'allocateur du service ([E13/2.7](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.7-l-allocateur-du-service.md#second-jeu)).

<a id="fournit"></a>
### Ce qu'un moteur fournit

**L'implémentation du trait `GameEngine`** (`native/core/src/engine.rs`) :

| Méthode | Ce qu'elle rend |
|---|---|
| `slug()` | le slug de la table `game` |
| `content()` | la version du contenu de ses routes, `MAJEUR.MINEUR` |
| `handle(&requête)` | un `Outcome` : une réponse, un refus de règle, « pas encore porté », ou une requête illisible |
| `settings(section)` | *optionnelle* : ses propres clefs de `native_config.json`, complétées et contrôlées. Sans elle, toute clef autre que le plafond est refusée |
| `reference_games(dossier)` | *optionnelle* : ses parties de référence, pour le banc ([ADR 0892](../docs/adr/0892-un-moteur-natif-fournit-ses-parties-de-reference-au-banc-du-core.md)). Sans elle, le banc refuse le jeu en le disant |

`Outcome::NotMigrated` est ce qui permet de porter morceau par morceau : le service répond `501`, qui n'est ni une erreur
ni un refus ([les réponses](core/CONTRACT.md#reponses)). Une fois tout porté, chaque garde restante passe à l'une des
[deux erreurs nommées](core/CONTRACT.md#erreurs-nommees), comme Cyberpunk l'a fait
([E12/3.3](../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/3.3-les-deux-erreurs-nommees.md#livree)).

<a id="enregistrer"></a>
**Son enregistrement, en quatre endroits** :

| Fichier | Ce qui s'ajoute | L'exemple en place |
|---|---|---|
| `native/Cargo.toml`, `members` | le dossier du crate | `"cyberpunk"` |
| `native/Cargo.toml`, `[workspace.dependencies]` | son nom et son chemin | `engine-cyberpunk = { path = "cyberpunk" }` |
| `native/service/Cargo.toml`, `[dependencies]` | le crate, repris du workspace | `engine-cyberpunk.workspace = true` |
| `native/service/src/lib.rs` | un `use`, et une ligne dans `registry()` | `registry.register(Box::new(CyberpunkEngine))?;` |

`native/Cargo.lock` change alors, et se commite avec : les cibles `make` compilent avec `--locked`, qui échoue plutôt que
de le réécrire.

**Et, sous son plugin** : le document du contenu de ses routes (chez Cyberpunk, [`http.md`](../src/Plugin/CyberpunkTCG/document/engine/http.md)), son client HTTP, son
harnais de parité, ses commandes d'export. Cyberpunk a son client dans `src/Plugin/CyberpunkTCG/Native/` ; son harnais et ses
exports sont partis avec son moteur PHP et se lisent sous l'étiquette git `cyberpunk-e12-gel-php` (commit `2c0654008`). Ils se lisent comme modèles et **ne s'importent pas**
([ADR 0064](../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).

<a id="ordre"></a>
## 2. L'ordre du portage

Le socle d'abord, puis les règles dans l'ordre où une partie les rencontre, les effets de cartes en dernier
([ADR 0817](../docs/adr/0817-la-migration-rust-suit-l-ordre-d-une-partie.md)). Chaque marche a sa garde **avant** que la suivante commence.

| Marche | Ce qui est porté | Ce qui la prouve | Chez Cyberpunk |
|---|---|---|---|
| [0](#marche-0) | un crate vide, enregistré | `/health` le nomme, ses routes répondent `501` | [1.1](../docs/tasks/cyberpunk/E11-moteur-rust/1.1-le-workspace-rust-son-core-et-son-conteneur.md) |
| [1](#marche-1) | l'état | **la première garde** : chaque état du corpus, identique à l'octet | [1.2](../docs/tasks/cyberpunk/E11-moteur-rust/1.2-le-contrat-d-etat-le-json-relu-et-reecrit-a-l-octet.md) |
| [2](#marche-2) | le hasard | un vecteur de tirages écrit par le PHP | [1.3](../docs/tasks/cyberpunk/E11-moteur-rust/1.3-le-contrat-du-tirage-seededchance-reproduit.md) |
| [3](#marche-3) | les cartes | le recensement du PHP égal à la lecture du Rust | [1.4](../docs/tasks/cyberpunk/E11-moteur-rust/1.4-le-contrat-des-cartes-les-cardast-et-les-caracteristiques-lus.md) |
| [4](#marche-4) | le contenu des routes | des tests sur les routes | [1.5](../docs/tasks/cyberpunk/E11-moteur-rust/1.5-le-contrat-http-du-service.md) |
| [5](#marche-5) | le harnais de parité et son registre | le registre suivi, zéro écart | [1.6](../docs/tasks/cyberpunk/E11-moteur-rust/1.6-le-harnais-de-parite-et-son-registre.md) |
| [6](#marche-6) | les formes : faits, invariants, offres, paiement | un corpus ou un vecteur pour chacune | [2.1](../docs/tasks/cyberpunk/E11-moteur-rust/2.1-les-faits-et-leur-application.md) à [2.4](../docs/tasks/cyberpunk/E11-moteur-rust/2.4-le-paiement.md) |
| [7](#marche-7) | les règles, action par action, puis les effets | une ligne du registre passe à « migrée » | [3.1](../docs/tasks/cyberpunk/E11-moteur-rust/3.1-la-mise-en-place-qui-commence.md) à [3.29](../docs/tasks/cyberpunk/E11-moteur-rust/3.29-les-evenements-entendus.md) |
| [8](#marche-8) | la partie entière | des parties entières égales à celles du PHP | [4.1](../docs/tasks/cyberpunk/E11-moteur-rust/4.1-le-moteur-cyberpunk-servi-par-les-routes-de-jeu.md), [4.2](../docs/tasks/cyberpunk/E11-moteur-rust/4.2-la-partie-entiere-jouee-en-rust.md#livree) |
| [9](#marche-9) | le pont PHP | le PHP reçoit la réponse par le contrat du Core | [4.3](../docs/tasks/cyberpunk/E11-moteur-rust/4.3-le-pont-php.md#livree) |
| [10](#marche-10) | les parties de référence | le rapport suivi du PHP, rejoué par le Rust à l'octet | [5.1](../docs/tasks/cyberpunk/E11-moteur-rust/5.1-les-81-parties-a-l-octet-en-rust.md#livree) |

**Un vecteur** est un petit fichier suivi par git : des cas, et la réponse que **le PHP** a donnée à chacun. Un test Rust le
relit. **Un corpus** est la même chose en grand : tout ce que des parties réelles ont produit, exporté dans `var/` et
jamais suivi. L'attendu d'un vecteur ne s'écrit jamais à la main.

<a id="prealables"></a>
### Ce que le moteur PHP doit déjà avoir

Le port de Cyberpunk s'est appuyé sur quatre choses que son moteur PHP avait avant. Un jeu à qui l'une manque commence par
elle, en PHP :

- **un état complet et versionné**, qui suffit seul à reprendre une partie ([`state.md`](../src/Plugin/CyberpunkTCG/document/engine/state.md)) ;
- **un hasard rejouable** : la graine et le nombre de tirages déjà faits sont dans l'état ([1.3](../docs/tasks/cyberpunk/E11-moteur-rust/1.3-le-contrat-du-tirage-seededchance-reproduit.md)) ;
- **des parties de référence suivies**, dont le rapport rougit au premier octet changé ([`measure.md`](../src/Plugin/CyberpunkTCG/document/engine/measure.md#partie-entiere)) ;
- **une politique déterministe** pour jouer ces parties sans humain ([ADR 0816](../docs/adr/0816-baseline-est-portee-en-rust-a-l-identique.md)).

<a id="marche-0"></a>
### Marche 0 — un crate vide, enregistré

`slug()`, `content()`, et un `handle()` qui rend toujours `NotMigrated`. Enregistrer le moteur aux
[quatre endroits](#enregistrer), reconstruire l'image, et lire `/health`. Le port `8080` n'est pas publié sur l'hôte :

```bash
make cyberpunk-rust-build && docker compose up -d engine
docker compose exec php curl -s http://engine:8080/health
```

<a id="marche-1"></a>
### Marche 1 — l'état, et la première garde

**Ce qui est porté** : la lecture et l'écriture de l'état, sans aucune règle. Une `struct` par objet et une `enum` par liste
fermée ; une clef inconnue est refusée.

**Ce qui le prouve** : une commande PHP rejoue les parties de référence et exporte chaque état ; un petit exécutable Rust
les relit, les réécrit et compare les octets. Chez Cyberpunk, `make cyberpunk-rust-state-check`. L'export vérifie d'abord
que ses parties sont bien celles du rapport suivi : un corpus faux ne prouverait rien.

**Les pièges** ([1.2](../docs/tasks/cyberpunk/E11-moteur-rust/1.2-le-contrat-d-etat-le-json-relu-et-reecrit-a-l-octet.md)) :

- L'ordre des clefs est celui du tableau PHP. En Rust, c'est l'ordre de déclaration des champs.
- `json_encode` écrit `/` en `\/`, et tout caractère non ASCII en `\uXXXX` ; Rust non. Il faut un formateur à soi. Le corpus
  de Cyberpunk n'en contenait aucun : seul un test écrit pour cela le tient.
- Une clef absente et une clef à `null` ne disent pas la même chose, et la lecture automatique les confond.
- Un tableau PHP vide s'écrit `[]`, même quand on le pense comme un objet.
- Les versions anciennes que le PHP relit encore se relisent aussi.

<a id="marche-2"></a>
### Marche 2 — le hasard

**Ce qui est porté** : l'algorithme du PHP, à l'identique, jusqu'au mélange et au tirage d'un entier borné. Chez Cyberpunk,
chaque tirage hache la graine et son rang ; rien n'est gardé en mémoire d'un tirage à l'autre.

**Ce qui le prouve** : un vecteur de tirages écrit par le PHP, relu par `cargo test`. Chez Cyberpunk, 1 120 tirages
([1.3](../docs/tasks/cyberpunk/E11-moteur-rust/1.3-le-contrat-du-tirage-seededchance-reproduit.md)), et `native/cyberpunk/tests/chance-vector.json`, figé depuis.

**Le piège** : la bibliothèque de hasard de PHP fait partie du contrat. Le vecteur nomme la version de PHP qui l'a écrit, et
sa garde rougit quand elle change.

<a id="marche-3"></a>
### Marche 3 — les cartes

**Ce qui est porté** : la lecture des CardAst du compilateur PHP, qui reste en PHP ([ADR 0813](../docs/adr/0813-le-moteur-rust-lit-les-cardast-du-compilateur-php.md)), et celle des
valeurs imprimées. Les cartes voyagent dans un export **suivi**, posé sous `native/` et compilé dans l'exécutable : l'image et
le conteneur `cargo` ne voient que ce dossier ([1.4](../docs/tasks/cyberpunk/E11-moteur-rust/1.4-le-contrat-des-cartes-les-cardast-et-les-caracteristiques-lus.md)).

**Ce qui le prouve** : le PHP compte chaque clef des artefacts sans les interpréter, le Rust les lit en types, et les deux
comptes sont égaux. Deux lectures typées pourraient oublier le même champ ; un comptage aveugle ne le peut pas.

**Le piège** : une valeur inconnue doit refuser le chargement en nommant la carte. C'est ce qui fait rougir une garde le jour
où le schéma des cartes monte, au lieu d'ignorer un effet en silence.

**À faire ici pour la vitesse** : préparer les cartes au chargement et leur donner un numéro ([le choix 1](#choix-cartes),
[le choix 5](#choix-numero)).

<a id="marche-4"></a>
### Marche 4 — le contenu des routes

**Ce qui est porté** : ce que le `body` de chaque route contient pour ce jeu, dans un document sous son plugin. La forme
autour est celle du core et ne bouge pas.

**Ce qui le prouve** : des tests qui passent par les routes, et `501` pour tout ce qui n'est pas porté.

**Le piège** : décider dès maintenant ce qui fait monter un numéro de version. Chaque réponse commence par les deux
numéros : en monter un change donc toutes les réponses, donc toutes les comparaisons à l'octet ([les versions](core/CONTRACT.md#versions),
[E13/1.2](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/1.2-la-partie-jouee-sans-empreinte.md#second-jeu)). Décider aussi dès maintenant qu'une simulation peut
[refuser une preuve coûteuse](#choix-empreinte).

<a id="marche-5"></a>
### Marche 5 — le harnais de parité et son registre

**Ce qui est écrit** : une commande PHP qui rejoue les parties sur le moteur PHP et envoie au service chaque pas, chaque offre,
chaque réponse et chaque partie entière. Le PHP fait foi. Le premier écart est nommé par son chemin dans le JSON. Un registre
**suivi** compte, pour chaque genre de pas, d'action, de demande et d'instruction, s'il est migré, partiel ou non migré.
Chez Cyberpunk, `src/Plugin/CyberpunkTCG/Native/Parity/` et `resources/engine-parity/cyberpunk_tcg.json`, retirés avec le moteur PHP
et lisibles sous l'étiquette `cyberpunk-e12-gel-php` ; une fois tout porté, un `501` y était un écart.

**Pourquoi avant la première règle** : le registre est ce qui dit qu'une règle est portée. Ensuite, chaque fiche ne fait que
déplacer des lignes ([1.6](../docs/tasks/cyberpunk/E11-moteur-rust/1.6-le-harnais-de-parite-et-son-registre.md)).

**Les pièges** :

- **Une ligne que rien n'exerce n'est pas migrée.** Quatorze lignes de Cyberpunk n'avaient aucune occurrence dans les
  parties rejouées ; il a fallu déclarer des parties exprès pour les atteindre ([1.6](../docs/tasks/cyberpunk/E11-moteur-rust/1.6-le-harnais-de-parite-et-son-registre.md), [4.1](../docs/tasks/cyberpunk/E11-moteur-rust/4.1-le-moteur-cyberpunk-servi-par-les-routes-de-jeu.md)).
- **Le harnais ne rejoue aucun refus** : une partie ne contient que des réponses acceptées. Les refus se prouvent par des
  vecteurs.
- **Un service muet est une erreur**, jamais un écart ni un zéro : la commande sort non nulle et n'écrit rien.
- **L'image se reconstruit avant de juger**, sinon le verdict porte sur l'ancien code.

<a id="marche-6"></a>
### Marche 6 — les formes que toutes les règles partagent

**Ce qui est porté** : la forme des faits du journal, les invariants de l'état, la forme d'une offre et d'un verdict, le
paiement. Chacune a son corpus ou son vecteur : `make cyberpunk-rust-fact-check`, `-invariant-check`, `-offer-check` et
`-pay-check`.

**Les pièges** :

- **Découper par la forme, pas par l'application.** « Appliquer un fait » était, en PHP, le moteur entier ; « payer » n'était
  qu'un appel au milieu d'une action. Les deux fiches ont été recadrées avant la première ligne de code
  ([2.1](../docs/tasks/cyberpunk/E11-moteur-rust/2.1-les-faits-et-leur-application.md#recadrage), [2.4](../docs/tasks/cyberpunk/E11-moteur-rust/2.4-le-paiement.md#recadrage)). Lire l'implémentation PHP avant de découper évite ce détour.
- **Le corpus peut rompre des invariants du PHP lui-même** ([2.2](../docs/tasks/cyberpunk/E11-moteur-rust/2.2-les-invariants-de-l-etat.md)). La garde compare donc les messages des deux
  moteurs ; elle n'exige pas zéro violation.
- **Juger une offre demande parfois une règle.** Séparer la forme du jugement et la lecture de règle qu'il appelle
  ([2.3](../docs/tasks/cyberpunk/E11-moteur-rust/2.3-les-offres-et-le-verdict-d-une-action.md#juger-sans-regle)).

<a id="marche-7"></a>
### Marche 7 — les règles, une action à la fois

**L'ordre** : la mise en place, le début du tour, chaque action du joueur, l'attaque et sa résolution, la fin de partie, la
politique de référence, puis les effets de cartes — leur socle d'abord, chaque famille ensuite. Une règle, une fiche.

**Ce qui le prouve** : la fiche fait répondre `200` à la route, relance la parité, et commite le registre avec le code. Les cas
qu'aucune partie ne rencontre passent par un vecteur.

**Ce que Cyberpunk a appris** :

- **« Pas encore porté » se dit au cas près.** Dès qu'une carte ou un effet non porté pourrait changer la réponse, elle est
  `501`, avec le nom de ce qui manque. Une réponse servie « probablement juste » est la seule chose interdite
  ([3.5](../docs/tasks/cyberpunk/E11-moteur-rust/3.5-passer-le-tour.md), [3.12](../docs/tasks/cyberpunk/E11-moteur-rust/3.12-attaquer.md)).
- **Une branche que rien ne prouve n'est pas servie** ([3.25](../docs/tasks/cyberpunk/E11-moteur-rust/3.25-les-effets-persistants.md)). C'est la règle que les relectures ont le plus
  souvent rappelée ([3.18](../docs/tasks/cyberpunk/E11-moteur-rust/3.18-le-socle-des-effets.md), [3.19](../docs/tasks/cyberpunk/E11-moteur-rust/3.19-les-conditions.md), [3.27](../docs/tasks/cyberpunk/E11-moteur-rust/3.27-les-restrictions.md)) : un code juste sans cas qui le montre redevient `501`,
  ou reçoit son cas.
- **Casser exprès.** Un test ne prouve quelque chose que si une faute volontaire le fait rougir. Chaque cas ajouté est vérifié
  ainsi, puis la faute est retirée ([3.27](../docs/tasks/cyberpunk/E11-moteur-rust/3.27-les-restrictions.md), [4.1](../docs/tasks/cyberpunk/E11-moteur-rust/4.1-le-moteur-cyberpunk-servi-par-les-routes-de-jeu.md)).
- **Un défaut trouvé dans le PHP se rapporte, avec la carte et le texte.** Le Rust reproduit le PHP tel qu'il est. Quand Raulnet
  tranche pour une correction, elle se fait en PHP, et le Rust suit ([ADR 0878](../docs/adr/0878-la-legend-perdue-sous-le-deck-se-corrige-dans-le-moteur-php-avant-son-port-en-rust.md), [ADR 0879](../docs/adr/0879-l-attaque-qui-survit-a-une-de-ses-cartes-se-corrige-dans-le-moteur-php-avant-le-port-du-combat.md)).

<a id="marche-8"></a>
### Marche 8 — la partie entière

**Ce qui est porté** : l'offre complète de chaque demande, l'état au repos, puis la boucle qui joue une partie depuis deux
listes et une graine.

**Ce qui le prouve** : un vecteur de parties entières, et la route `play` du harnais. **Jouer aussi des parties hors des
références** : environ deux mille parties supplémentaires ont révélé un défaut du PHP que les références ne rencontraient pas
([4.2](../docs/tasks/cyberpunk/E11-moteur-rust/4.2-la-partie-entiere-jouee-en-rust.md#ecart)).

**Les pièges** : le texte d'une liste de deck passe par des expressions régulières du PHP, dont les classes de caractères ne
sont pas celles de Rust ([4.2](../docs/tasks/cyberpunk/E11-moteur-rust/4.2-la-partie-entiere-jouee-en-rust.md#livree)). Et là où le PHP lève une exception, il faut décider ce que répond la route :
Cyberpunk convertit ces sites un à un, et il en reste ([4.1](../docs/tasks/cyberpunk/E11-moteur-rust/4.1-le-moteur-cyberpunk-servi-par-les-routes-de-jeu.md)).

<a id="marche-9"></a>
### Marche 9 — le pont PHP

**Ce qui est écrit** : une classe du plugin qui implémente `NativeGameEngineInterface`. Le Core y transporte la question et la
réponse sans les lire. Deux réponses restent distinctes : `null`, ce jeu n'a pas de moteur natif ; une exception, il en a un qui
ne répond pas. **Il n'y a pas de repli sur le PHP** ([ADR 0888](../docs/adr/0888-le-moteur-natif-d-un-jeu-est-un-contrat-optionnel-du-core.md), [4.3](../docs/tasks/cyberpunk/E11-moteur-rust/4.3-le-pont-php.md#livree)).

**La limite** : cette porte pose une question à la fois. Une simulation en parallèle passe par le client du plugin
([E13/3.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md#second-jeu)).

<a id="marche-10"></a>
### Marche 10 — les parties de référence à l'octet

**Ce qui le prouve** : la commande qui garde le moteur PHP, rejouée sur le moteur Rust contre **le même** rapport suivi. Chez
Cyberpunk, `make cyberpunk-game-measure-check` : 81 parties sur 81 à sa livraison ([5.1](../docs/tasks/cyberpunk/E11-moteur-rust/5.1-les-81-parties-a-l-octet-en-rust.md#livree)).

**Ce qu'elle ne prouve pas** : que le moteur est juste partout. Une faute posée exprès y est restée invisible, comme dans tous
les autres tests ([les trous connus](#trous)).

**À faire à ce moment** : mesurer la vitesse du moteur PHP sur ces parties, pendant qu'il existe
([E13/4.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/4.1-le-debit-des-simulations-publie.md#second-jeu)).

<a id="cout"></a>
### Ce que le portage a coûté, et où

- **48 fiches** ([E11](../docs/tasks/cyberpunk/E11-moteur-rust/README.md#resultat)), dont 29 numérotées pour les règles (marche 7) et six pour le socle (marches 0 à 5).
- **Les effets de cartes sont le plus gros morceau.** Dans `native/cyberpunk/src`, `effect/` compte 14 690 lignes et `turn/`
  6 701, sur 34 907. `state/`, `chance/` et `cards/` réunis en comptent 3 952. *(Lignes des fichiers `.rs`, commentaires
  compris, comptées par `wc -l` à l'écriture de ce guide, le 23 décembre 2026, donc après E13.)*
- **Peu de dépendances** : cinq pour le service et le moteur, plus l'allocateur et un échantillonneur optionnel. `native/Cargo.toml` et
  `native/service/Cargo.toml` les nomment, avec leur raison.
- **Le PHP a été corrigé en route** : le port relit chaque règle, et trouve des défauts que les parties n'avaient pas montrés
  ([la liste](../docs/tasks/cyberpunk/E11-moteur-rust/README.md#resultat)). Un second jeu doit prévoir ces allers-retours.
- **La vitesse a demandé une étape de plus**, de treize fiches, ce guide compris. Trois d'entre elles ont
  retouché chacune des dizaines de fichiers déjà prouvés : 40 pour l'état ([E13/2.3](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.3-l-etat-modifie-en-place.md#second-jeu)), 22 pour les effets persistants ([E13/2.6](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.6-les-effets-persistants-lus-une-fois-par-offre.md)), 31 pour le
  numéro des cartes ([E13/2.5](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.5-une-carte-designee-par-son-numero.md)). C'est ce que la section suivante évite.

<a id="vitesse"></a>
## 3. Les choix qui font la vitesse, à prendre dès le portage

Porté fidèlement du PHP, le moteur de Cyberpunk jouait une partie en environ 22 ms ; il en met environ 2 aujourd'hui, sans
qu'une règle ait changé ([le chemin, fiche par fiche](../src/Plugin/CyberpunkTCG/document/engine/speed.md#avant-apres)). Presque tout ce temps venait de la **forme** du code :
copier l'état à chaque écriture est gratuit à écrire en PHP, et coûte cher en Rust.

**Ces gains sont ceux de ce jeu, pas une promesse.** Chacun se lit seul, au banc, sur un fil, avec son avant et son après pris
dans la même session ; ils ne s'additionnent pas. Un autre jeu a un autre profil, et commence par [le mesurer](#mesurer).

| Choix | Avant → après, par partie | Source |
|---|---|---|
| [1. Les cartes préparées au chargement](#choix-cartes) | 20,5 → 11,8 ms | [E13/2.2](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.2-les-cartes-preparees-au-chargement.md#mesures) |
| [2. L'état qui voyage par valeur](#choix-etat) | 11,6 → 4,96 ms | [E13/2.3](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.3-l-etat-modifie-en-place.md#mesures) |
| [3. Filtrer avant de construire](#choix-filtre) | 4,90 → 3,98 ms | [E13/2.4](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.4-les-auditeurs-filtres-avant-d-etre-batis.md#mesures) |
| [4. Une lecture dérivée, une fois par question](#choix-question) | 3,75 → 2,93 ms | [E13/2.6](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.6-les-effets-persistants-lus-une-fois-par-offre.md#mesures) |
| [5. Une carte désignée par un numéro](#choix-numero) | 2,99 → 2,41 ms | [E13/2.5](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.5-une-carte-designee-par-son-numero.md#mesures) |
| [6. Une simulation refuse la preuve](#choix-empreinte) | 12,07 → 2,87 ms, vu de PHP | [E13/1.2](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/1.2-la-partie-jouee-sans-empreinte.md#mesures) |
| *reçu* : le profil de compilation | 22,00 → 20,48 ms | [E13/2.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.1-le-profil-de-compilation-release.md#mesures) |
| *reçu* : l'allocateur | 2,46 → 1,84 ms | [E13/2.7](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.7-l-allocateur-du-service.md#mesures) |

<a id="choix-cartes"></a>
### 1. Préparer les cartes une fois, au chargement

Tout ce qui ne dépend que de la carte — ses lignes, ses mots-clefs, ses coûts lus — se calcule une fois, quand les cartes se
chargent, et se rend ensuite par référence. Une carte a un seul constructeur, qui bâtit aussi ces lectures : aucune ne peut
être oubliée. Une lecture qui échoue se range comme les autres, erreur comprise, et l'erreur sort au moment où le PHP la
lèverait, pas au chargement. La garde qui vérifie la préparation s'exécute une fois ([E13/2.2](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.2-les-cartes-preparees-au-chargement.md#second-jeu)).

<a id="choix-etat"></a>
### 2. L'état entre par valeur et ressort dans le résultat

C'est le choix le plus cher à reprendre après coup, et celui qui a le plus rapporté : 1 187,7 copies de l'état par partie,
contre 36,8 ensuite ([E13/2.3](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.3-l-etat-modifie-en-place.md#copies)). [La fiche](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.3-l-etat-modifie-en-place.md#second-jeu) donne huit règles ; les quatre qui décident de la
forme du code :

- Une règle **reçoit** l'état et le **rend**. Jamais « j'emprunte l'état, j'en rends un autre », qui oblige à copier. Jamais non
  plus une modification sur place à travers une règle qui peut échouer : elle laisserait un état à moitié écrit.
- **Une seule copie, à la porte.** Deux entrées publiques : celle qui emprunte copie une fois, celle qui possède ne copie pas.
- **Juger, puis écrire.** Tout ce qui peut faire renoncer se lit avant la première écriture.
- **« Rien ne s'est passé » rend l'état** lui aussi : un type à deux cas, pas une absence qui le perdrait.

**Le premier test à écrire** : refuser à chaque demande d'une partie, et vérifier que l'état n'a pas bougé
(`native/cyberpunk/tests/state_kept.rs`).

<a id="choix-filtre"></a>
### 3. Filtrer avant de construire

Quand un événement survient, le moteur cherche quelles cartes l'entendent. Bâtir chaque auditeur possible puis écarter ceux qui
n'entendent pas en construisait 3 684 par partie, pour une centaine d'utiles ([E13/2.4](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.4-les-auditeurs-filtres-avant-d-etre-batis.md)). Un parcours **reçoit** donc son
filtre, et pose la question la moins chère d'abord. Deux précautions : l'ordre des auditeurs ne change pas, et un filtre
n'avale jamais une erreur ([E13/2.4](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.4-les-auditeurs-filtres-avant-d-etre-batis.md#second-jeu)).

<a id="choix-question"></a>
### 4. Une lecture dérivée de l'état, une fois par question

Les effets qui durent changent la valeur des cartes, et chaque règle les relisait. Une **question** est maintenant un objet qui
emprunte l'état et garde la lecture, faite à la première demande (`native/cyberpunk/src/effect/persistent/question.rs`). Tant
qu'il existe, le compilateur refuse d'écrire dans l'état : la lecture ne peut pas être périmée. Ne jamais passer l'état et la
lecture en deux arguments, que rien n'obligerait à aller ensemble. À poser dès la première règle
([E13/2.6](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.6-les-effets-persistants-lus-une-fois-par-offre.md#second-jeu)).

<a id="choix-numero"></a>
### 5. Une carte désignée par un numéro

Dans l'état écrit, une carte reste nommée par son slug : c'est le contrat. En mémoire, son nom porte aussi un numéro, sa place
dans le tableau des cartes, et la retrouver devient une lecture de tableau. Ce nom est un type à lui, à champs privés, avec une
seule façon de le construire (`native/cyberpunk/src/cards/name.rs`). « Pas de numéro » est une réponse prévue
([E13/2.5](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.5-une-carte-designee-par-son-numero.md#second-jeu)).

<a id="choix-empreinte"></a>
### 6. Une simulation peut refuser la preuve

Une partie entière rend une empreinte de tous ses états, qui sert à comparer deux moteurs. La calculer coûtait bien plus que
jouer. Un champ optionnel de la requête la refuse : absent, la réponse est la même à l'octet ; refusée, l'empreinte vaut `null`,
jamais une valeur fausse. **Une seule boucle de jeu** sert les deux cas ([ADR 0894](../docs/adr/0894-une-simulation-refuse-l-empreinte-d-une-partie-par-un-champ-de-la-requete.md), [E13/1.2](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/1.2-la-partie-jouee-sans-empreinte.md#second-jeu)).

<a id="choix-partage"></a>
### 7. Ne rien partager entre deux parties

Ce choix ne se voit pas sur un fil ; il permet d'en avoir plusieurs. `handle()` ne lit que sa requête et des données qui ne
changent plus. Le compilateur refuse un partage modifiable sans verrou, mais **il accepte un verrou, un compteur ou un cache**,
et c'est par eux que deux parties s'attendraient ou se mélangeraient. Un contrôle simple, sur le `src` du jeu :

```bash
grep -rnE 'Mutex|Atomic|RefCell|Cell<' native/cyberpunk/src
```

Chez Cyberpunk, il rend une seule ligne, voulue : la lecture gardée par [une question](#choix-question), qui n'appartient qu'à elle.
Une table bâtie une fois et jamais modifiée (`LazyLock`) convient aussi. Chez Cyberpunk, seize fils jouent six fois et demie plus de
parties qu'un seul, sur une machine à douze cœurs ([E13/3.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md#plafond)).

<a id="mesurer"></a>
## 4. Mesurer

<a id="methode"></a>
### La méthode

1. **Profiler d'abord.** Aucune optimisation ne se cadre sans un profil publié ([ADR 0891](../docs/adr/0891-la-migration-rust-de-cyberpunk-sert-de-reference-aux-autres-jeux-sa-vitesse-recoit-une-etape.md)). Celui de Cyberpunk a montré
   trois postes qui faisaient les quatre cinquièmes du temps ([E13/0.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/0.1-le-profil-d-une-partie-jouee-en-rust.md#postes)).
2. **Un poste, une fiche, une mesure.** Deux optimisations à la fois, et aucun des deux gains n'est connu.
3. **Banc contre banc, dans la même session**, l'avant et l'après à tour de rôle, plusieurs lancements chacun.
4. **Une machine au repos** : une mesure à la fois, quelques dizaines de secondes de pause avant chacune, la charge notée.
5. **Aucun octet ne change.** Après chaque optimisation : `make cyberpunk-rust-test`,
   `make cyberpunk-game-measure-check`, `make cyberpunk-rust-scenarios-check`, et la parité tant que le moteur PHP existe. Un gain qui change une réponse est un
   défaut.
6. **Publier la machine avec le nombre** : processeur, fils, version de Rust, charge ([l'exemple](../src/Plugin/CyberpunkTCG/document/engine/speed.md#conditions)).

| L'outil | La question à laquelle il répond |
|---|---|
| `make engine-bench GAME={slug} PASSES=10` | **combien** prend une partie, moteur seul ; `THREADS=N` pour N fils, `COUNT=1` pour ses parties comptées, si elles implémentent `ReferenceGame::play_counted()` |
| `make cyberpunk-rust-profile MODE=sample` | **où** va le temps |
| `make cyberpunk-rust-profile MODE=time` | combien prend chaque appel de l'arbitre |
| `make cyberpunk-rust-profile MODE=alloc` | combien de mémoires demandées, combien de copies de l'état |
| `make cyberpunk-game-measure ARGS="--speed=5"` | ce que voit le PHP, réseau et décodage compris |

Le banc ne chronomètre que le jeu : il vérifie la fin de chaque partie hors du chronomètre, et ne rend aucun temps si l'une
est fausse ([E13/1.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/1.1-le-banc-de-vitesse-du-core.md#mesures)).

<a id="limites-mesure"></a>
### Ce qu'une mesure ne dit pas

- **Deux sessions ne se comparent pas au dixième.** Le même moteur a varié d'environ 0,25 ms d'une session à l'autre
  ([E13/2.6](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.6-les-effets-persistants-lus-une-fois-par-offre.md#mesures)). Une table qui traverse plusieurs sessions doit le dire.
- **Une mesure courte ne voit pas la chaleur.** Dix passages à seize fils durent quatre secondes. Sur un million de parties, le
  débit est passé de 3 500 parties par seconde à environ 2 000 ([la chaleur](../src/Plugin/CyberpunkTCG/document/engine/speed.md#chaleur), [E13/4.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/4.1-le-debit-des-simulations-publie.md#longue)). Pour
  annoncer une campagne, mesurer plusieurs minutes.
- **Un profil ne donne pas un temps.** L'échantillonneur se compte lui-même, et `MODE=alloc` tourne sur l'allocateur du
  système : ses temps ne se citent pas ([E13/2.7](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.7-l-allocateur-du-service.md#profil)).
- **Une estimation tirée d'un profil n'est pas un gain.** Les cartes préparées ont rendu plus que prévu
  ([E13/2.2](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.2-les-cartes-preparees-au-chargement.md#ecart)) ; seul le banc d'après tranche.
- **Un débit vaut pour une politique.** Celui de Cyberpunk est celui de `baseline` ; une politique qui réfléchit jouera moins de
  parties ([la campagne](../src/Plugin/CyberpunkTCG/document/engine/speed.md#campagne)).

<a id="pieges"></a>
## 5. Les pièges

### De l'outillage

| Le piège | Ce qui arrive | Ce qu'il faut faire |
|---|---|---|
| monter une autre copie du code par `-v …:/native` avec `docker compose run` | le montage est **ignoré sans message** : on mesure deux fois le même code | monter ailleurs, et y aller par `-w` ([E13/2.2](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.2-les-cartes-preparees-au-chargement.md#second-jeu)) |
| un nouvel exécutable qui ne nomme rien d'`engine_service` | il garde l'allocateur du système, en silence | lire `engine_service::ALLOCATOR`, et l'afficher ([E13/2.7](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.7-l-allocateur-du-service.md#second-jeu)) |
| `panic = "abort"` dans le profil de compilation | la première panique arrête le service au lieu de rendre `500` | ne pas l'écrire ([E13/2.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.1-le-profil-de-compilation-release.md#panique)) |
| `make cyberpunk-game-measure-check` après avoir lancé seize fils | cette cible recrée le service, qui revient à **un fil** si `ENGINE_THREADS` n'est pas donné | relire `docker compose logs engine \| tail -1` avant de mesurer ([rejouer](../src/Plugin/CyberpunkTCG/document/engine/speed.md#rejouer)) |
| `ENGINE_THREADS` écrit dans un fichier d'environnement | `compose.yaml` le relit à chaque démarrage : le service garde plusieurs fils pour tout, contre [la règle](#regles) | le donner à la commande, puis relancer sans ([les fils](core/CONTRACT.md#fils)) |
| le premier passage d'un service qui démarre | il est lent : 526 parties par seconde contre environ 1 500 ensuite | ne pas le lire seul ([le débit](../src/Plugin/CyberpunkTCG/document/engine/speed.md#debit)) |
| `make engine-bench` sans `GAME=` | `GAME` vaut `riftbound` par défaut dans le `Makefile` : le banc refuse, faute de moteur | toujours nommer le jeu |
| comparer deux profils compilés autrement | les parts se déplacent, jusqu'à quatre points chez Cyberpunk, sans que le code ait changé | le même profil de compilation des deux côtés ([E13/2.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.1-le-profil-de-compilation-release.md#profil)) |
| un worktree neuf | les fichiers ignorés par git y manquent : la garde de parité échoue sans les CardAst | d'abord `make cyberpunk-ast-generate` ([E13/0.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/0.1-le-profil-d-une-partie-jouee-en-rust.md#gardes)) ; pour la suite `core`, `make onepiece-ast-generate` et `make onepiece-index-build` ([E13/1.2](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/1.2-la-partie-jouee-sans-empreinte.md#gardes)) |
| une donnée rangée hors de `native/` | ni l'image ni le conteneur `cargo` ne la voient | l'exporter sous `native/` ([1.4](../docs/tasks/cyberpunk/E11-moteur-rust/1.4-le-contrat-des-cartes-les-cardast-et-les-caracteristiques-lus.md)) |
| une dépendance ajoutée sans `Cargo.lock` | les cibles échouent, à cause de `--locked` | commiter `native/Cargo.lock` avec |

### Du code

| Le piège | Ce qui arrive | Ce qu'il faut faire |
|---|---|---|
| parcourir une `HashMap`, le tableau associatif de Rust, pour écrire une sortie | son ordre change d'une table à l'autre : la réponse n'est plus la même à l'octet | une liste, ou un tri ([E13/3.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md#second-jeu)) |
| chercher une carte dans une table de hachage à chaque lecture | le hachage seul a coûté 1,5 ms par partie | chercher une fois, puis garder la référence ou le numéro ([E13/2.2](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.2-les-cartes-preparees-au-chargement.md#hachage)) |
| une lecture qui rend « rien » là où le PHP lève | un pas est servi, à tort | reproduire l'erreur, forme par forme ([3.27](../docs/tasks/cyberpunk/E11-moteur-rust/3.27-les-restrictions.md)) |
| un champ JSON écrit à travers une table triée | les clefs changent d'ordre | une `struct`, dont l'ordre est écrit ([3.1](../docs/tasks/cyberpunk/E11-moteur-rust/3.1-la-mise-en-place-qui-commence.md)) |
| les classes de caractères du PHP | `\p{L}` n'est pas `is_alphabetic` | les tester sur le vrai PHP ([4.2](../docs/tasks/cyberpunk/E11-moteur-rust/4.2-la-partie-entiere-jouee-en-rust.md#livree)) |

### Du réseau

| Le piège | Ce qui arrive | Ce qu'il faut faire |
|---|---|---|
| `tiny_http`, le serveur HTTP, tel que publié | une connexion sur plusieurs peut rester sans réponse, et certaines réponses attendre 40 ms | garder [la copie corrigée](patched/README.md) ; la première correction a un test, la seconde n'a que sa mesure ([E13/3.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md#quarante)) |
| le client HTTP du framework | six connexions au plus vers un même hôte : les autres requêtes attendent sans le dire | un client créé sans ce plafond, pour la simulation seulement ([E13/3.1](../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md#second-jeu)) |

<a id="regles"></a>
## 6. Les règles tranchées

| La règle | Sa décision |
|---|---|
| **Le PHP fait foi jusqu'à son retrait.** Le Rust le reproduit, défauts compris ; un écart se rapporte | [ADR 0709](../docs/adr/0709-le-moteur-natif-s-ecrit-en-rust-et-remplace-le-php-jeu-par-jeu.md), [ADR 0891](../docs/adr/0891-la-migration-rust-de-cyberpunk-sert-de-reference-aux-autres-jeux-sa-vitesse-recoit-une-etape.md) |
| **Le Rust remplace le PHP jeu par jeu** | [ADR 0709](../docs/adr/0709-le-moteur-natif-s-ecrit-en-rust-et-remplace-le-php-jeu-par-jeu.md) |
| **Aucun outil partagé entre deux plugins.** Ce qui est commun vit dans `native/core`, qui ne nomme aucun jeu | [ADR 0064](../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md), [ADR 0891](../docs/adr/0891-la-migration-rust-de-cyberpunk-sert-de-reference-aux-autres-jeux-sa-vitesse-recoit-une-etape.md) |
| **Le compilateur du texte des cartes reste en PHP** ; le Rust lit ses fichiers | [ADR 0813](../docs/adr/0813-le-moteur-rust-lit-les-cardast-du-compilateur-php.md) |
| **Un service à côté du PHP**, compilé par son conteneur, jamais d'exécutable dans git | [ADR 0812](../docs/adr/0812-le-moteur-rust-est-un-service-qui-tourne-a-cote-du-php.md), [ADR 0815](../docs/adr/0815-le-moteur-rust-est-compile-par-son-conteneur-jamais-suivi.md) |
| **Un champ optionnel qui ne change aucune réponse ne monte pas la version.** Le contrat est en `1.2` depuis la route de campagne | [ADR 0894](../docs/adr/0894-une-simulation-refuse-l-empreinte-d-une-partie-par-un-champ-de-la-requete.md#version) |
| **Plusieurs fils pour les simulations seulement** ; un fil par défaut, pour tout le reste | [ADR 0895](../docs/adr/0895-le-service-natif-sert-plusieurs-requetes-a-la-fois.md) |
| **La copie corrigée de `tiny_http` est gardée** | [ADR 0895](../docs/adr/0895-le-service-natif-sert-plusieurs-requetes-a-la-fois.md#copie) |
| **mimalloc, posé dans `native/service`**, jamais dans le core ni dans le crate d'un jeu | [ADR 0893](../docs/adr/0893-le-service-natif-alloue-par-mimalloc.md) |
| **Le moteur annonce ses durées à côté de sa réponse**, jamais dedans | [ADR 0889](../docs/adr/0889-le-moteur-natif-annonce-ses-durees-a-cote-de-sa-reponse.md) |
| **La chaîne de décision est propre à chaque plugin, et s'écrit en Rust** ; le Core n'en porte que les interfaces | [ADR 0890](../docs/adr/0890-la-chaine-de-decision-vit-dans-chaque-plugin-et-migre-en-rust-cyberpunk-d-abord.md) |

<a id="a-demander"></a>
### Ce qui n'a été tranché que pour Cyberpunk

Ces décisions nomment Cyberpunk ou son étape. Elles ne valent pas pour un autre jeu sans une réponse de Raulnet :

- **ce que veut dire « validé »**, donc ce qui autorise à retirer le moteur PHP : quatre critères cumulés chez Cyberpunk
  ([ADR 0814](../docs/adr/0814-le-moteur-rust-est-valide-par-quatre-criteres-cumules.md)) ;
- **les téléchargements** : l'image de Rust, les paquets de crates.io, les images de base ([ADR 0872](../docs/adr/0872-les-telechargements-de-rust-sont-autorises-pour-toute-e11.md),
  [ADR 0877](../docs/adr/0877-les-composants-officiels-de-rust-et-les-images-docker-officielles-de-base-sont-autorises-pour-e11.md)) ;
- **qui tranche les choix techniques** des fiches ([ADR 0873](../docs/adr/0873-les-choix-techniques-d-e11-sont-tranches-par-fable-et-consignes.md)) ;
- **la politique de référence** à porter à l'identique ([ADR 0816](../docs/adr/0816-baseline-est-portee-en-rust-a-l-identique.md)).

<a id="hors"></a>
## 7. Ce que ce guide ne couvre pas

- **Le retrait du moteur PHP** : celui de Cyberpunk est [E12](../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/README.md) — un inventaire de ce qui en dépend,
  la vue et le journal portés, un gel comparé à l'octet, puis [le retrait](../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/5.3-le-retrait-du-moteur-php.md#livree), qui dit ce qui remplace le rapport de référence et le harnais.
- **Les simulations et la recherche de coups** : les étapes E14 et E15 ([ADR 0896](../docs/adr/0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md), [ADR 0897](../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)).
- **Le plateau joué sur le Rust** : celui de Cyberpunk l'est ([E12/5.1](../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/5.1-le-plateau-joue-sur-le-rust.md#livree)).

<a id="trous"></a>
### Les trous de preuve connus

Un second jeu aura les mêmes s'il ne les cherche pas :

- **Une faute peut passer toutes les gardes.** Une erreur posée exprès dans une règle de Cyberpunk, sur des valeurs qu'aucune
  partie n'atteint, est restée verte partout ([5.1](../docs/tasks/cyberpunk/E11-moteur-rust/5.1-les-81-parties-a-l-octet-en-rust.md#casses)). Rejouer les tests du moteur PHP contre le Rust
  en voit une part ([E12/3.2](../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/README.md)).
- **La politique de référence n'exerce pas tout.** Celle de Cyberpunk ne bloque, ne réagit et ne refuse jamais
  ([le constat](../docs/tasks/cyberpunk/E11-moteur-rust/README.md#reste-pour-e12)). D'autres graines avec elle seule n'y changent rien : il faut des parties déclarées.
- **Aucun refus n'est rejoué par le harnais** ; seuls les vecteurs les tiennent.
- **Deux lignes du registre restent `never_met`** : aucune partie ne les atteint, donc le harnais
  ne les prouve pas ([le constat](../docs/tasks/cyberpunk/E11-moteur-rust/README.md#resultat)).

<a id="liste"></a>
## 8. La liste de contrôle

**Avant la première ligne de Rust**

- [ ] Les [questions propres au jeu](#a-demander) sont posées à Raulnet, et leurs réponses consignées en ADR.
- [ ] Le moteur PHP a un état versionné, un hasard rejouable, une politique déterministe et des parties de référence suivies.
- [ ] L'implémentation PHP est relue avant d'être découpée en fiches.

**Le socle**

- [ ] Le crate est enregistré aux [quatre endroits](#enregistrer), `Cargo.lock` est commité, `/health` nomme le jeu.
- [ ] **Première garde** : chaque état exporté par le PHP est relu et réécrit à l'octet.
- [ ] Les tirages du PHP sont reproduits, et le vecteur nomme sa version de PHP.
- [ ] Chaque carte est lue, une valeur inconnue refuse le chargement, et les cartes sont préparées et numérotées.
- [ ] Le contenu des routes est écrit sous le plugin, avec sa version et le refus de l'empreinte.
- [ ] Le harnais compare au vrai service, et le registre suivi part de « non migré ».

**La forme du code, avant la première règle**

- [ ] L'état entre par valeur et ressort ; une seule copie, à la porte.
- [ ] Le test « refuser ne change pas l'état » existe.
- [ ] Une lecture dérivée passe par une question qui emprunte l'état.
- [ ] Aucun verrou, compteur ni cache dans le crate ; aucune sortie ne suit l'ordre d'une `HashMap`.

**Chaque règle**

- [ ] Ce qui n'est pas porté répond `501`, en nommant ce qui manque.
- [ ] Chaque branche servie a une occurrence dans le registre ou un cas de vecteur écrit par le PHP.
- [ ] Une faute posée exprès fait rougir ce cas, puis elle est retirée.
- [ ] Un écart trouvé dans le PHP est rapporté avec la carte et son texte, jamais corrigé en Rust seul.

**La partie entière**

- [ ] Les parties de référence sont celles du PHP, à l'octet.
- [ ] Des parties hors des références sont jouées sur les deux moteurs.
- [ ] Le pont PHP distingue « pas de moteur » de « il ne répond pas ».
- [ ] Les trous de preuve sont écrits.

**La vitesse**

- [ ] Le moteur PHP est mesuré avant son retrait.
- [ ] `reference_games()` est écrit, et `make engine-bench GAME={slug}` rend un temps.
- [ ] Un profil est publié avant toute optimisation ; chacune a son avant et son après, d'une même session.
- [ ] Le débit est mesuré aussi sur plusieurs minutes, et publié avec sa machine.
