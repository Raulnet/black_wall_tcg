# Task 208 — Bone Skewer, Decree of Focus et Deceiver : le jeu par l'autre siège, et les coûts composés en résolution

**Cadrée le 2026-10-08**, plan 31. Ce qui reste hors regroupement et ne monte **aucun schéma** : trois textes, cinq
impressions sur deux Sets. Chacun est « une tranche de grammaire et une de moteur », nommé ainsi par la task qui l'a
laissé. Règles du plan inchangées.

## Le fait

| Carte | Set / rang | Refus | Laissé par |
|---|---|---|---|
| Bone Skewer (`unl-139-219`) | UNL 139 | `unsupported_field: reveal.from:hand:owner:chosen_opponent` | 193 (écart n°3) |
| Decree of Focus (`ven-040-166`) | VEN 40 | `targeting_effect: choose:unrecorded_restriction` | 195 (écart n°3) |
| Deceiver ×3 (`unl-199`, `unl-235`, `unl-235-star`) | UNL 199 / 235 | `unsupported_node: optional:discard:suspends` | 192 (écart n°4) |

> **Bone Skewer** — *[Hidden] / Choose a battlefield. An opponent reveals their hand. You may choose a unit from it.
> They play that unit to that battlefield, ignoring any and all costs. When they do, [Stun] it.*
>
> **Decree of Focus** — *[Reaction] / Choose a friendly unit that's in combat with an enemy Fury unit or that's being
> chosen by an enemy Fury spell. Give it +4 [M] this turn.*
>
> **Deceiver** — *When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there.
> It becomes a copy of another unit there. Give it [Temporary].*

## Les pièces

1. **Bone Skewer** — grammaire : le **rôle** « *an opponent* » puis « *they* » (le siège désigné, la stance de « their
   trash » de la 199), « *When they do* » en **déclencheur lié** (390.5 — un déclencheur posé par l'effet sur l'événement
   qu'il provoque) ; moteur : **le jeu par l'AUTRE siège** vers une Location désignée, « *ignoring any and all costs* »
   (411.1, 419.3) — `PlayCard` pour un siège qui n'est pas le contrôleur de l'item, origine la main révélée
   (`RevealFromHand` existe : le relire), Location forcée (355.2.b, la stance de Dragon Roost — 206 : si la task-206 est
   passée, réutiliser ; sinon l'écrire ici et la task-206 la reprend), puis `[Stun]` sur l'unité jouée (le binding).
2. **Decree of Focus** — grammaire : une **disjonction de deux relations** sur la cible (« *in combat with an enemy Fury
   unit* » OU « *being chosen by an enemy Fury spell* ») ; moteur : deux prédicats de cible — en combat avec une unité
   adverse dont le domaine est Fury (459, 164.1 — le combat appaire attaquants et défenseurs à un lieu : « *in combat
   with* » = au même combat ouvert, camp opposé), et choisie par un item de Chain adverse dont la carte est Fury (355.9,
   les cibles d'un item — 182). Un `TargetRequirement` à disjonction, pour X relations.
3. **Deceiver** — trois chantiers nommés par la 192 : (a) la grammaire du **coût optionnel composé** en résolution
   (« *you may discard 1 and exhaust me* », 383.3.a.3 — un seul « you may » pour deux composantes) ; (b) la **défausse**
   comme composante de `ResolutionCost` (117, 160 : il porte Energy / Power / Exhaust / Buff ; ajouter Discard, avec sa
   désignation — la carte à défausser est un choix) ; (c) la **source de copie** « *another unit there* » (une unité à
   la Location du conquer/hold, autre que le jeton — une désignation ; si la task-204 est passée, c'est sa mémoire qui porte
   le choix, sinon une cible ordinaire au pas de la copie), puis `CopyOf` (181) et `[Temporary]`. « *there* » = le lieu
   du conquer / hold (383.4.c), que la grammaire écrivait `self` — corriger.

## Ce qui existe (fichiers)

- `RevealFromHand` / `RevealFromDeck` (189), `PlayCard`, `withDesignatedOrigin()` (198), « ignoring its cost » (Undying
  Loyalty — 205) ; `Stun` ; le déclencheur lié (390.5) ;
- `TargetRequirement` (`$atSourceLocation` 201, `$lacksTags` 199, `in a showdown` 200), le Combat (459-466), les cibles
  d'un item (182), les domaines (164.1) ;
- `ResolutionCost` (117, 160), `CostGatedInstruction` (`$mandatory` 198, `$guard` 201), `Discard` (422) ;
- `CreateToken`, `CopyOf` (181), `[Temporary]`, le Conquer / Hold (383.4.c) ;
- `UnleashedRemainderPlayAndDamageTest` (193) — retirer les noms qui entrent.

## Tranches

- **T1 — Bone Skewer** : le rôle et le déclencheur lié, le jeu par l'autre siège, son test (deux unités en main
  adverse ; l'une jouée à la Location choisie, stunnée).
- **T2 — Decree of Focus** : la disjonction, les deux prédicats, son test (un cas par branche, un cas où aucune ne tient).
- **T3 — Deceiver** : le coût composé, la défausse en `ResolutionCost`, la source de copie, son test (conquer, discard +
  exhaust, le jeton copie, `[Temporary]` le tue au tour suivant).
- **T4 — la mesure** : couverture globale ET par Set ; les listes (`grep -l`, MainDeck — Deceiver est une Legend :
  les listes LeBlanc) ; Lux / Garen identique ; 0 gel.
- **T5 — la documentation**, playbooks rejoués, le relevé des restantes.

## Sortie attendue

−5 (UNL −4, VEN −1). Aucun schéma attendu. Aucun ⚖️.
