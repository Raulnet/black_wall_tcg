# Task 209 — Zilean et Iascylla : la question au site de création d'un jeton, et l'identité d'un retardé

**Cadrée le 2026-10-08**, dernière du plan 31. Les deux textes UNL qui restent, chacun « une task avec son schéma »
(192, 193) : un Replacement OPTIONNEL à un site que la question de Replacement ne connaît pas (la création d'un jeton),
et une capacité **retardée** qui doit pouvoir suspendre — donc avoir une identité d'item. Deux pièces indépendantes, un
seul numéro de schéma pour la task. Règles du plan inchangées. **Elle ferme les cinq Sets** : sa T5 porte le bilan final.

## Le fait

| Carte | Set / rang | Refus | Laissé par |
|---|---|---|---|
| Zilean, Time Mage (`unl-086-219`) | UNL 86 | `unsupported_ability: replacement:card_played` | 193 (écart n°4) |
| Iascylla (`unl-050-219`) | UNL 50 | `unsupported_node: delayed:applied:suspends:move` | 192 (écart n°5) |

> **Zilean, Time Mage** — *Once each turn, if you would play a token unit while I'm at a battlefield, you may play that
> token and an additional copy of it instead.*
>
> **Iascylla** — *When I hold, at the start of your next Main Phase, you may move an enemy unit to this battlefield.*

## Les pièces

1. **Zilean** — un Replacement **optionnel** (371.1 « *you may* », 371.2.b) au site de **création d'un jeton par un
   jeu** (`CreateToken` sous `play`) : la question de Replacement (`SuspensionStage::Replacement`) ne connaît aujourd'hui
   que la mort (le `ChosenReplacement` de la 197). Généraliser le genre : une **seconde sorte de question de
   Replacement**, au site de création — son offre (« jouer le jeton, ou le jeton et une copie ? »), sa politique CPU
   (`Game/Decision/`, une vue : toujours oui sauf si le Board est plein — à nommer), et le **compte d'applications par
   tour** sur la source (« *Once each turn* » — le registre du tour porte des usages par source : 199
   `UseRestrictionNode` ; ici c'est un Replacement, pas une activée : un compte sur `CardInstance` ou au registre — **le
   schéma**). « *While I'm at a battlefield* » : `is_at_battlefield` (199). La copie supplémentaire est un second jeton
   identique (`CreateToken` ×2, même Location — 355.2.b).
2. **Iascylla** — « *When I hold, at the start of your next Main Phase, you may move …* » est une capacité **retardée**
   (390.2, 392 : un déclencheur créé par un effet, qui attend un moment) ; ce moteur les pose (`delayed`, 192) mais un
   retardé n'a pas **l'identité d'item** qu'un arrêt de résolution demande (un « you may » + un Move à cible = deux
   suspensions, qui doivent nommer l'item qui attend). Donner au retardé une identité au moment où il se pose (**le
   schéma** : le retardé stocké porte un identifiant et sa source), et noter « *this battlefield* » à la génération
   (359.3.f.3.b — le lieu du hold, pas celui où Iascylla sera au tour suivant). Le Move existe (420 ; `Move`, la 200 l'a
   relu pour Dominus), « *an enemy unit* » est une cible ordinaire.

## Ce qui existe (fichiers)

- `ChosenReplacement` (197), `SuspensionStage::Replacement`, la question de Replacement à la mort, sa politique CPU ;
- `CreateToken`, `TextCopies` (190), `CopyOf` (181), le jeu d'un jeton (`play` sur un token) ;
- `UseRestrictionNode` (199), le registre du tour ;
- les retardées (`delayed`, 192, 390.2, 392), `RiftboundTriggerDetector`, le Reflexive qui survit à sa source (207) ;
- `Move` (420), le Hold (383.4.c), la Location notée (`#noter-le-lieu`, 201 Protective Sands) ;
- la table des versions d'état ; dernier schéma au lancement.

## Tranches

- **T1 — Zilean** : la question de Replacement au site de création, la politique CPU nommée, le compte par tour, **le
  schéma et son ADR**, son test (un jeton joué sous Zilean → deux ; le second du tour → un ; Zilean à la base → un).
- **T2 — Iascylla** : l'identité du retardé (sous le même schéma), le lieu noté, son test (hold, tour suivant, la
  question, un Move vers le lieu du hold).
- **T3 — la mesure** : couverture globale ET par Set ; les listes (`grep -l`, MainDeck) ; Lux / Garen identique ; 0 gel.
- **T4 — la documentation** : Livrée, écarts, Mesures, Journal des .agent, playbooks rejoués, et **le bilan FINAL des
  cinq Sets** (ce qui reste, s'il reste quelque chose, nommé avec sa raison — et la couverture par Set du plan 31
  entier : 232 / 983 / 123 à l'entrée).

## Sortie attendue

−2 UNL. **Un schéma d'état** (le compte de Replacement par tour, l'identité d'un retardé) et son ADR. Aucun ⚖️. **Cinq
Sets à zéro refusée hors Radiance**, ou la liste nommée de ce qui reste.
