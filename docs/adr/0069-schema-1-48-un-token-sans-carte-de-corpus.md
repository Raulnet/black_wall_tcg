# ADR 0069 — Schéma 1.48 — un token SANS carte de corpus (439.2, 187)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-15
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 et n°2 de la task-123, options A, tranchés le 2026-09-14)
**Task** : `docs/tasks/task-123-un-token-sans-carte-de-corpus.md`

## Contexte

```
187.    (les tokens standard — la règle écrit leurs caractéristiques)
439.2.  Created objects have the characteristics specified by the Game Effect that created them.
439.4.  (le propriétaire d'un token)
142.    (une Unit a une Might)
150.2.  Tags are classifications that carry no rule of their own …
185.2.b (un token est *domainless*)
```

La task-55 a posé qu'un token prend son **identité** dans le corpus et ses **statistiques** dans la
187 : `RiftboundTokenIdentity` apparie le descripteur d'un nœud `create_token` à l'une des
**quatorze** cartes token du corpus, et refuse par son nom quand il n'y en a aucune
(`create_token:no_corpus_card:{nom}`). Le motif était écrit au site : une instance sans `cardId`
réel serait servie **vide** à l'écran, `RiftboundCardLocator` et les décrivants de projection
résolvant un `cardId` pour rendre `{name, image, cost}`.

**Cinq familles du corpus n'ont aucune carte token** — le Mech (7 nœuds), le Sand Soldier (7), le
Shadow Clone (6), la Tentacle (3), la Reflection (5) —, et le backlog des mécaniques en faisait la
famille `unsupported_node:create_token:no_corpus_card:Mech`, **6 cartes à obstacle unique**.

Ce que le refus taisait est que la 439.2 **dit déjà où sont les caractéristiques** : dans l'effet.
Un « *Play a 3 [M] Mech unit token* » décrit un `unit` de 3 Might portant le tag `Mech` — il ne
manque pas une donnée, il manque un **endroit où la poser**.

## Décision

**⚖️ n°1 (option A) — un `cardId` SYNTHÉTIQUE, fermé et déterministe, DÉRIVÉ du nœud.**
`RiftboundTokenIdentity::syntheticIdFor()` rend `token:{slug du nom}:{types}:{might}` —
`token:mech:unit:3`, `token:sand_soldier:unit:2`, `token:shadow_clone:unit:0` — quand le corpus ne
décrit rien. Le corpus répond **en premier** et garde ses quatorze cartes : cette identité-ci ne le
remplace jamais.

**Deux cartes qui décrivent le même token produisent le MÊME identifiant**, et c'est la 439.2 lue à
l'endroit : `Assembly Rig`, `Ferrous Forerunner`, `Hextech Disc`, `Iterative Design` et
`Rumble, Scrapper` écrivent toutes « *a 3 [M] Mech unit token* », donc elles créent **un** objet et
non cinq. C'est ce qui permet à « *Your Mechs have +1 [M]* » (sfd-089-221) de compter celui qu'une
autre carte a posé — un identifiant par carte créatrice aurait fait cinq Mechs différents.

**L'option B — une carte token synthétique ajoutée à `cards.json`** — est refusée pour la raison
qui interdit à un importeur d'écrire `banned` (`.agent/database.md`) : ce serait une donnée
**inventée** dans un fichier que l'importeur rejoue à chaque `make db`, et le corpus est ce que
l'éditeur imprime.

**⚖️ n°2 (option A) — la `CardInstance` porte ses caractéristiques DÉCLARÉES dans le snapshot.**
`CardInstance::$declared` porte `{cardTypeIds, might, tags}` ({@see
`src/Plugin/Riftbound/Game/DeclaredTokenCharacteristics.php`}), et le schéma passe de **1.47 à
1.48**. La raison est le contrat de `.agent/database.md` — « *un snapshot est suffisamment complet
pour reconstituer une partie depuis ce point sans aucune autre donnée* ».

L'option B — reconstruire les caractéristiques à la relecture depuis le nœud de la carte créatrice
— aurait été une **seconde dérivation**, et un snapshot qui ne serait plus complet par contrat : il
faudrait la carte qui a créé le token, laquelle est au Trash, peut-être bannie, peut-être plus là
du tout.

**Un payload 1.47 signifie donc « *aucun token sans carte de corpus n'a jamais été créé* »**, ce qui
est la lecture **EXACTE** et non un défaut : le compilateur refusait ces cinq familles par leur nom,
donc aucun plateau antérieur ne pouvait en porter un.

## Conséquences

- **la relecture LÈVE quand la clef manque sous un `cardId` synthétique** (`CardInstance`
  `#un-token-muet-leve`), la stance de `ResourcePurpose::fromArray()` (1.45) et de
  `GrantableKeywords::from()` (1.18) : un objet qu'un moteur plus récent sait décrire ne doit jamais
  se relire comme un objet dont personne ne connaît la Might — ce serait une unité que la 323.5 ne
  tuerait jamais et qu'une passive ne compterait pas, **en silence**. L'inverse est refusé par le
  constructeur : un `declared` sur une carte de corpus serait deux sources pour une même
  caractéristique, sans arbitre ;
- **la clef est ABSENTE partout ailleurs**, la stance des `facts` (1.42) et des `pockets` (1.45) :
  un snapshot d'une partie sans token synthétique reste byte pour byte celui d'un moteur 1.47 ;
- **TROIS champs et pas quatre — le DOMAINE reste dehors**, mesuré : le descripteur porte `domains`
  et il vaut `[]` sur les **100** nœuds `create_token` du corpus, parce que la 185.2.b fait d'un
  token un objet *domainless*. Ce n'est donc pas une caractéristique que l'effet **écrit** mais une
  réponse que la **règle** donne, et la recopier serait un champ que personne ne lit. Les trois
  retenus ont chacun un lecteur écrit : la Might (la couche 0 puis la 323.5), les tags (la passive
  de `Rumble, Scrapper`, les filtres de cible), les classifications (la population d'un compte) ;
- **UN SEUL LECTEUR interroge l'instance**, et c'est la seule pièce de machinerie de la tranche :
  `PrintedCharacteristics` a **deux** implémentations, donc écrire la garde dans chacune aurait fait
  six sites à tenir d'accord — deux façons de répondre à « d'où viennent les caractéristiques de cet
  objet ». Le trait `ReadsDeclaredCharacteristics` `#un-seul-lecteur` pose la question et délègue à
  `printed*Of()` ; les quatorze autres questions de la couche 0 **ne passent pas par lui** — un
  `cardId` synthétique n'a ni Might Bonus (137), ni mot-clef imprimé (807), ni passive (363), ni
  coût (185.3.a), donc chaque implémentation rend `null` / `[]` / `false` pour lui, ce qui est la
  réponse **juste** et non un aveu ;
- **les tags voyagent en `originId` du plateau et jamais en étiquette imprimée**, traduits par
  `TagVocabulary` et par lui seul (task-113) : un artefact écrit `Mech`, le plateau ne connaît que
  `mech`, et comparer l'un à l'autre rendrait « aucune correspondance » sur toutes les cartes —
  c'est-à-dire une passive qui ne compte **aucun** Mech, sans erreur et sans trace ;
- **le NOM en tête de `tags` n'est un tag que s'il en est un** : la 187.1 écrit « *with the Recruit
  tag* » et la 187.2 donne au Sprite le tag `Fae`, donc le nom coïncide parfois et parfois pas
  (`Gold` 187.5, `Tentacle`). Un tag qui **suit** le nom, lui, doit être reconnu, sinon la carte est
  refusée par son nom (`create_token:unknown_tag:{label}`) — **zéro occupant au corpus**, le seul
  étant `Bilgewater` ;
- **ce qui reste refusé n'est plus l'absence de CARTE mais l'absence de DESCRIPTION** :
  `create_token:undescribed_types:{nom}` (150, zéro occupant) et
  `create_token:undescribed_might:{nom}` — la **Reflection**, dont la 187.6 écrit `0` et dont les
  cinq nœuds écrivent `null`. C'est un trou de **grammaire** nommé honnêtement, et inventer le
  nombre poserait une unité que rien ne saurait tuer ;
- **la projection sert un token synthétique SANS NOM**, et c'est un écart nommé plutôt que corrigé :
  `RiftboundCardLocator` et `RiftboundBattlefieldView` résolvent un `cardId` contre la base, qui ne
  connaît pas celui-ci — ils rendent donc trois `null` et un objet décrit par ses seuls
  `{damage, might}`. Le corriger demanderait de servir le nom que l'effet écrit, c'est-à-dire un
  champ de plus dont le seul lecteur serait un écran qui n'existe pas
  (`src/Plugin/Riftbound/.agent/plateau.md#unite-blessee` pour la forme de cette remontée) ;
- **`riftbound:playbook:derive` et l'index d'interactions ne bougent pas** : ils lisent des
  artefacts et des listes de decks, jamais un plateau.

## Origine

Rédigé pour la task-123 (tranche 1), d'après ses ⚖️ n°1 et n°2.
