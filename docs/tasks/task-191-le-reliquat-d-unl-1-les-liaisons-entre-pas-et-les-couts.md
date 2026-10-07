# Task 191 — Le reliquat d'UNL (1/3) : les liaisons entre pas, et les coûts

**Cadrée le 2026-10-08**, sur la section
[`#unl-laisse-ouvert`](task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md#unl-laisse-ouvert)
de la 187 (`main` `fff71b2e` : 208 / 909 / 221, **UNL 27 impressions refusées / 22 noms**, 43 / 218 / 27). Première
des trois tasks de reliquat, **regroupées par mécanique** et non par rang (décision Raulnet, 2026-10-06) ; part au
merge de la 187. Règles des plans 27 et 29 inchangées : code générique, numéros **relus dans le texte** au
`grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une carte qui n'entre pas garde un refus nommé avec sa
raison et son coût, ADR 0065 tenu, zéro ligne de JS, `riftbound:playbook:derive` rejoué en T5.

Cette task prend **les deux familles les moins chères** de la 187 — les liaisons entre pas que la grammaire perd
(groupe 3) et les coûts additionnels ou alternatifs (groupe 1), hors `Jhin` (une seconde forme de l'action de jeu,
écran compris : 193). La raison et le coût de chaque carte sont ceux que la task qui l'a laissée a nommés ; ils sont
**relus** ici, pas réécrits.

## Le fait — RELEVÉ (main `fff71b2e` ; à refaire au lancement)

| Carte | Rang | Refus | Laissée par | Coût nommé |
|---|---|---|---|---|
| Square Up | 17 | `additional_cost:repeat:discard` | 179 | **une tranche** : joindre `CardAdditionalCost` à l'offre du `[Repeat]` |
| Forgotten Signpost | 45 | `activated_cost:exhaust:not_self` | 180 | une tranche de grammaire (la liaison du coût), une de moteur |
| Ivern, Nurturer ×2 | 51 | `conditional:event_occurred:reveal` | 180 | une tranche de grammaire (la condition liée à la carte révélée), une de moteur (« do this ») |
| Heedless Resurrection | 142 | `play:filter:…:than_the_designated` | 183 | borner la cible par les unités tuables, puis le Kill par la cible (355.16) |
| Undying Loyalty | 168 | `cost_modifier:condition:unrecorded` | 185 | une condition liée en avant (CardAst), une remise lisant la cible figée (356.4.b) |
| Death from Below | 186 | `conditional:comparison:stat:might:target_binding` | 186 | la Might du tué notée avant le Kill ; rejouer depuis le Trash un sort encore sur la Chain |
| Curtain Call | 182 | `additional_cost:repeat:instances` | 186 | une offre en combinaisons de N `[Repeat]` (820.1.c.2, 820.3) ; un mode par exécution contraint |
| Syndra, Transcendent | 146 | `grant_keyword:repeat` | 184 | capturer « [2][Chaos] » ; un `[Repeat]` accordé par une passive du Board à une carte en MAIN (366.2.a) |

Huit textes, neuf impressions. Aucune liste de référence ne joue l'une d'elles sauf `Forgotten Signpost` (aucune),
`Square Up` (Vi Champion Deck), `Syndra` (aucune) — relever au lancement.

## 1. Les liaisons entre pas (groupe 3 de la 187) — 355.16, 357.2, 387.1, 388.1, 359.3.f.4

Trois cartes butent sur **le même manque** : un pas qui doit lire ce qu'un pas antérieur a désigné ou produit —
l'unité épuisée pour payer (`Forgotten Signpost`), la carte révélée par cette résolution (`Ivern, Nurturer`), la Might
de l'unité tuée (`Death from Below`). Le CardAst écrit ces renvois comme un `choose` neuf, un fait du tour ou un rien ;
le moteur ne peut pas les deviner sans rendre la carte **fausse**. L'écrire une fois : **une liaison de pas dans
l'artefact** (le rang du pas source, ce qu'on lit de lui — la désignation, la carte, une stat notée avant l'action),
et un lecteur dans `EffectStep`. `Heedless Resurrection` et `Undying Loyalty` sont la liaison **en avant** (un pas lit
la cible d'un pas postérieur) : la 355.16 — « *a choice may be bounded by another* » à relire — borne le premier
choix par le second ; c'est ce que `boundRank()` de la 182 fait pour Repulse.

- **Square Up** (820, 356.2.b) : le chemin le plus court — un `[Repeat]` dont le coût est une défausse passe par
  `CardAdditionalCost`, et l'offre `#au-plus-un` apprend à joindre les deux ; la carte défaussée est choisie au
  paiement, « when you discard me » part (178).
- **Forgotten Signpost** (377.1, 414, 355.10.c) : le coût désigne (étape 4) ; l'effet déplace une **autre** unité vers
  le lieu de l'unité désignée — `TargetExclusion` (132) et la liaison.
- **Ivern, Nurturer** (424.1, 387.1, 388.1, 426.1.c) : la condition sur la carte révélée **par cette résolution**, puis
  « do this: » en Reflexive Trigger (162) — la 186 l'a laissé « exécuté au rang » pour Alpha Strike (écart n°3) ;
  l'écrire ici en Pending (388.1), pour les deux.
- **Heedless Resurrection** (356.2.a.1, 357.2.a, 206) : la cible du Trash bornée par les unités amies tuables, puis le
  Kill borné par la cible choisie (355.16, dans les deux sens).
- **Undying Loyalty** (356.4.b, 357) : la remise lit le tag de la cible figée à l'étape 3.
- **Death from Below** (355.9.b, 359.3.f.4, 390.3.a, 366.1) : la Might notée **avant** le Kill ; puis « *you may play
  this from your trash for [A]* » — le sort est encore sur la Chain quand l'offre se fait : relire 390.3.a (où va un
  sort en fin de résolution) et poser l'offre **après** son départ au Trash (la frame parquée, ADR 0070), ou refuser
  nommément si la règle ne le permet pas.

## 2. Les `[Repeat]` (groupe 1 de la 187) — 820.1.c.2, 820.1.c.3, 820.2.a, 820.3, 820.4, 366.2.a

- **Curtain Call** : trois instances payables séparément (820.1.c.2) → une **offre en combinaisons** (2³ − 1 formes
  payantes, chacune un identifiant d'action — relever ce que l'offre sait déjà de `[Repeat]` ×1, 42 / 171), une
  exécution de plus par instance payée (820.3), et des modes **contraints par exécution** (« *you haven't already
  chosen* » : `modeRestriction: unrecorded`, 355.3 — le compte des modes choisis par item, `RiftboundTargetChoice`
  de la 190 sait compter contre `TextCopies` ; ici contre les exécutions).
- **Syndra** : capturer le coût dans l'artefact (grammaire), puis un **mot-clef accordé à une carte en main** par une
  passive du Board sous condition (« *while I'm in a showdown* », 308.1) — l'offre et le paiement lisent une seconde
  source de `[Repeat]` (366.2.a : s'applique d'où la carte se joue ; 820.4 : avoir Repeat est une caractéristique).
  `Kennen` (VEN 198, `[Flow]` accordé à un sort au Trash) suit le même chemin : l'écrire pour X mot-clef à coût.

## Ce qui existe (fichiers)

- `EffectStep`, `TargetRequirement` (`boundRank()` 182, `TargetExclusion` 132, `$awayFromSource` 183) ;
- `CardAdditionalCost`, `AdditionalCost::Repeat` (42, 171), `RiftboundPlayableCard` `#au-plus-un` ;
- `ReflexiveTriggerInstruction` (162), `PoolSelection` (136), `RevealFromDeck` (189) ;
- `foldPaidCostCondition` (169), `PaidCostChoiceShape` (183), `CostModifier` (168) ;
- `RiftboundTargetChoice` (190), `modeRestriction` (CardAst 2.153), `AlternatePlayCost` (179), la frame parquée (ADR 0070) ;
- `KeywordsResolver`, `TextCopies` (190).

## Tranches

- **T1 — la liaison de pas** : Forgotten Signpost, Ivern (avec le « do this » en Pending), Death from Below (la
  Might notée) ; Square Up.
- **T2 — les liaisons en avant** : Heedless Resurrection, Undying Loyalty ; Death from Below (le rejeu).
- **T3 — les `[Repeat]`** : Curtain Call, Syndra.
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » graine par graine
  (référence Lux Proving Grounds / Garen Proving Grounds : 12-18 / 21 614 / 1 284, série
  `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23`, identique attendu),
  `Vi Champion Deck` / Garen (Square Up) ; les textes qu'aucune liste ne joue ont une partie scénarisée ; 0 gel.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent, playbooks ; le relevé d'UNL
  restant pour la 192.

## Sortie attendue

−8 textes UNL (9 impressions) : UNL 27 → ~18. Schéma possible (une stat notée avant une action, sur l'item) — un
numéro, un ADR (prochain : **0120**). Aucun ⚖️ : chaque carte suit une règle lue et un coût déjà nommé.
