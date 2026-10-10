# Task 213 — RAD, rangs 111 à 144 : de Mechanical Bandit à Realm of Death

**Cadrée le 2026-10-10, quatrième du plan 32** ([le plan et sa population en
attente](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)), écrite sur le relevé que la 212 a
rendu ([`#releve-213`](task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md#releve-213)) et **la première
cadrée sur la révision RUP5 du règlement** (task-216, [ADR 0140](../adr/0140-la-revision-rup5-du-reglement-est-installee.md)) :
tous les numéros ci-dessous sont ceux de la révision **2026-10-09**, relus dans le document installé — Draw 414, Exhaust
415, Ready 416, Recycle 417, Deal 418, Play 420, Move 421, Reveal 425, Banish 428, Kill 429, Add 430, Create 440, Pay
445, les retardées 391. Un dossier antérieur cité ici porte l'ancienne numérotation sous sa note datée ; la table de
correspondance est dans la 216 ([`#correspondance`](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance)).
Règles inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée), relevé d'entrée
refait au lancement, une carte qui n'entre pas garde un refus nommé avec sa raison et son coût et rejoint le reliquat,
ADR 0065 tenu, zéro ligne de JS, `riftbound:playbook:derive` rejoué en T5.

Deux populations ne se touchent pas : les 30 noms à mot-clef neuf — **désormais déclarés** (`[Deploy]` 830, `[Disarm]` 831,
`[Show Off]` 832, le jeton Bomb 187.12, task-216) mais **interprétés par la task-217 et ses trois tasks de mot-clef**,
jamais ici — et le reliquat (Orianna ×2, Zero Point Inflection), cadré après la 215. `Seraphine, Not Alone` ×3 et
`Meticulous Restorationist` sont entrées avec les 211 et 212.

## Le fait — RELEVÉ (main après la 216 ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Diagnostic CardAst | Listes |
|---|---|---|---|---|---|---|
| **Elnuk Herd** | 81 | unité | *exécutable* — **un défaut, pas un refus** | — | « *then recycle me if I was played from face down* » **jeté en silence** (relevé par la 212, écart n°12) | — |
| Mechanical Bandit | 111 | gear | `unsupported_field` | `reveal.target:zone:owner:target_binding` | condition « *If you revealed a card with the lowest Energy cost* » non reconnue | — |
| Riven, Deserter | 114 (et 114a) | unité Champion | `unsupported_node` | `unresolved` | le déclencheur « *another friendly unit becomes exhausted* » se lit (211) ; l'activée « *Use this ability only once each turn* » non | — |
| Transpositionist | 115 | unité | `unparsed_context` | `optional:play` | « *with less Might than that unit had* » perdu | — |
| Trifarian Captain | 129 | unité | `unsupported_field` | `optional:reveal` | — | — |
| Battlefield Armorer | 130 | gear | `unsupported_trigger` | `role:none:reference_differs` | — | — |
| Heimerdinger, Academy Instructor | 132 | unité Champion | `unsupported_ability` | `unresolved` | « *If you would play a unit token … instead* » : forme de Replacement non lue | Viktor Champion Deck |
| Boy Who Shattered Time | 139 (et 168) | légende | `unsupported_node` | `delayed:applied:unresolved` | « *give it "Kill me at end of turn."* » : feuille non reconnue | — |
| Chronobreak | 140 | sort | `unsupported_node` | `unresolved` | « *pay any amount of Power* » / « *that many* » : feuille non reconnue | — |
| Iron Revenant | 143 (et 170) | légende | `unsupported_ability` | `activated_cost:banish:not_self` | — | — |
| Realm of Death | 144 | sort | `unsupported_node` | `unresolved` | « *each other* » : deux participants non adressables | — |

Dix textes refusés, quatorze impressions, plus un onzième texte **exécutable mais faux** (Elnuk Herd) ; une liste de
référence joue Heimerdinger (`viktor_champion_deck.txt` — à confirmer au `grep -l`).

## 0. Elnuk Herd — « *[Hidden]. When you play me, give another friendly unit +3 [M] this turn, then recycle me if I was played from face down.* » (417, 811, CardAst `was_played_from_facedown` — 212)

**La carte est jouée aujourd'hui avec une clause en moins**, et c'est le cas que `docs/CARDAST.md` § 2 nomme le pire :
« *consommer sans représenter transforme une perte visible en perte invisible* ». La 212 a écrit la condition
`was_played_from_facedown` sur la source (ADR 0139) ; « *then recycle me if …* » est un Recycle (417.1.a) de la source,
conditionnel, en second pas. Le réparer **en premier**, parce que c'est le seul texte de la task qui ment ; mesurer qu'il
ne reste aucun `SILENT_DISCARD` sur cette carte (`make ast-gaps`).

## 1. Mechanical Bandit — « *At the start of your Beginning Phase, each player reveals the top card of their Main Deck. If you revealed a card with the lowest Energy cost, draw it. Recycle the rest.* » (425.1, 425.1.a.2, 414, 417.1.c, 206)

Un Reveal **par chaque joueur, de son propre deck** (425 ; `RevealFromDeck` ; « *each player* » : `EachSeatDesignation`),
puis une condition **de comparaison dans le lot** — la carte du contrôleur a-t-elle le coût d'Energy **le plus bas** parmi
les révélées (206 : coût imprimé ; en Duel, deux cartes ; l'égalité est « *the lowest* » aussi : lire 425 et nommer la
lecture) —, un Draw **de cette carte** (414 : une carte nommée) et le Recycle du reste **chez chaque propriétaire**
(417.1.c). Le refus dit que la cible du Reveal porte un propriétaire lié (`zone:owner:target_binding`) que le compilateur
ne lit pas.

## 2. Riven, Deserter — « *When another friendly unit becomes exhausted, give me +1 [M] this turn. / Exhaust a friendly unit: Ready a unit. Use this ability only once each turn.* » (415.2, 416, 204, 384.3.e)

Le déclencheur se lit depuis la 211 (`unit_exhausted`, sur une AUTRE unité amie — relever que le filtre « *another
friendly* » tient). L'activée : un coût **désigné** (« *Exhaust a friendly unit* » : épuiser une unité amie autre que la
source — le coût désigné existe, 146/211), un Ready (416) ciblé, et **« *Use this ability only once each turn* »** : la
limite d'usage d'une activée (la forme de la 384.3.e, lue sur une activée — le registre du tour, `TurnLedger`
`#les-capacites-utilisees`, 209, le porte déjà pour les « once each turn » déclenchés ; l'offre doit cesser de proposer
l'activée après usage). Deux impressions.

## 3. Transpositionist — « *[Chaos], [exhaust]: Return a friendly unit to its owner's hand. You may play a unit with less Might than that unit had, ignoring its cost.* » (056.2, 420.1.a, 356.1.b.1, 383.3.a.3, 711)

Un retour en main (056.2 : la zone du propriétaire — `ZoneTransfer`), la **Might notée de l'unité partie** (« *that unit
had* » : la note au départ, `StepBinding::notedMight()`, 203 ; relire la 359.3.e.12 sous RUP5 pour ce qu'une unité
partie garde), puis un jeu **optionnel depuis la main** (420.1.a, 383.3.a.3) d'une unité filtrée par une comparaison de
Might à cette note (711 : la Might imprimée d'une carte en main), en ignorant son coût (356.1.b.1). La grammaire perd
« *with less Might than that unit had* ».

## 4. Trifarian Captain — « *When you play me, look at the top 4 cards of your Main Deck. You may reveal from among them a unit or gear with Energy cost no more than [3] and with Power cost no more than [C] and draw it. Recycle the rest.* » (437, 425, 414, 417.1.a, 206, 163.2)

Un regard sur quatre (le lot de `PoolSelection`), un Reveal **optionnel** d'une carte du lot filtrée par **deux coûts**
— Energy ≤ 3 **et Power ≤ un seul symbole** (163.2 : le Power cost ; la 205 avait nommé « *la base d'une capacité ne
porte que l'Energy* » : ici c'est le coût imprimé d'une **carte**, à lire en Power aussi — un lecteur de Power de base,
206) —, le Draw de l'élue, le Recycle du reste. Le refus `optional:reveal` dit que le Reveal optionnel d'un membre du lot
n'est pas compilé.

## 5. Battlefield Armorer — « *When a friendly gear at a battlefield dies, you may pay [1] to return it to its owner's hand.* » (429, 383.2.c.2, 383.3.a.3, 445, 108.2.b, 056.2)

Un déclencheur sur la **mort d'un gear ami à un Battlefield** (429 : Kill ; le fait porte le lieu, `EventFact::At`), un
coût optionnel en résolution (« *you may pay [1] to* », 445 — la question de la 208), et le retour **depuis le Trash**
(108.2.b : la carte y est ; « *it* » désigne l'objet mort, qui est au Trash un NOUVEL objet — relire 383.2.c.2 / 359.3.e
sous RUP5 : le refus `reference_differs` dit que le référent du déclencheur n'est pas l'objet qu'on déplace). Écrire pour
X : « *return it* » après une mort = la carte au Trash que le fait nomme (le `CopyOf` / l'identité de carte, 181).

## 6. Heimerdinger, Academy Instructor — « *If you would play a unit token to a location while I'm at a battlefield, you may play a 3 [M] Mech unit token to that same location instead.* » (369.1, 370.1.c, 371.2, 187.4, 440)

Un **Replacement optionnel de création de jeton** — le site de la 209 (`ReplacementSite::TokenCreation`,
`TokenCopyReplacement` : Zilean remplace par une COPIE ; ici par un **autre jeton**, le Mech 187.4, au **même lieu**),
conditionné par le lieu de la source (364.3.a « *while* »). La grammaire ne lit pas la forme « *If you would play a unit
token … instead* ». Écrire pour X : un Replacement de création par un jeton nommé, optionnel (371.2, la question au site
et sa politique CPU, un aveu). Une liste de référence (Viktor) : la paire CPU qui bougera.

## 7. Boy Who Shattered Time — « *[Empower] — [1], [exhaust]. / Disempower me, [exhaust]: Reduce the cost of the next unit you play this turn by [2][C] and give it "Kill me at end of turn."* » (442, 443, 391.2, 356.4, 318, 317.1)

Empower / Disempower existent (442, 443, task-195). L'effet est **deux retardées sur « la prochaine unité jouée ce
tour »** (391.2 ; `DelayedAbility`, 86/92/211) : une remise (356.4, Energy ET Power) à la prochaine pose, et un texte
**accordé** à cette unité — « *Kill me at end of turn* » : une capacité déclenchée (317.1 : l'Ending Step) donnée à
l'objet, le geste de `[Temporary]` (816) sans le mot-clef. Le refus dit que le texte accordé n'est pas une feuille lue.
Écrire pour X : « *give it "<texte>"* » = accorder une capacité à l'objet d'un fait (le `grant` d'un texte, 477.1 —
relire la couche des traits sous RUP5, 475-482). Deux impressions.

## 8. Chronobreak — « *As an additional cost to play this, pay any amount of Power. / Banish that many units you control, then for each, its owner plays that unit back to the same location or to their base, ignoring its cost. (You choose the order.)* » (204.2, 445, 428, 420, 356.1.b.1, 411)

Un **coût additionnel à montant libre** (204.2 ; « *any amount of Power* » : X décidé à la finalisation — `AdditionalCost`
sait un coût fixe ; ici X, et « *that many* » le relit), un Banish de X unités **du contrôleur** (428), puis **pour chacune**
(`ForEachInstruction`, dans l'ordre choisi — 355 : un choix d'ordre) un jeu **depuis le Banishment** (l'origine de la
210, `#la-source-bannie` / la liaison bannie de la 211) par **son propriétaire** (411 : qui exécute), vers le même lieu
ou sa Base (un choix de destination), en ignorant son coût (356.1.b.1). Le texte le plus cher de la task ; s'il ne tient
pas, refus nommé avec son coût, au reliquat.

## 9. Iron Revenant — « *[Reaction][>] Banish a unit or gear from your trash, [exhaust]: [Add] [C]. Spend this Power only to play units or gear.* » (428, 108.2, 430, 445, 814 — ADR 0062)

Un coût d'activation **« banish une carte de votre Trash »** — pas la source (`activated_cost:banish:not_self`) : un coût
désigné hors du Board (428 ; `ActivationCosts`, 29 : les coûts non standard sur la source, 146 : le coût désigné sur le
Board — ici une carte du Trash, filtrée unité ou gear), puis un `[Add]` (430) avec **restriction de dépense** (« *Spend
this Power only to play units or gear* » — `SpendRestrictionNormalizer`, ADR 0062, connaît « *only to play spells* » :
écrire le filtre par type pour X). Le rappel dit que l'[Add] ne se réagit pas (430). Deux impressions.

## 10. Realm of Death — « *Give an enemy unit -2 [M] this turn and a friendly unit +2 [M] this turn. They deal damage equal to their Mights to each other.* » (418.6.b.3, 711, 355.5)

Deux modificateurs sur **deux liaisons distinctes** (une ennemie, une amie — 355.5 : deux choix), puis des **dégâts
mutuels** (418 ; 418.6.b.3 : une unité comme source du Deal) **égaux à leurs Mights** courantes (711, après les
modificateurs). Le diagnostic dit que « *each other* » demande deux participants adressables : ils le sont ici (deux
liaisons nommées), c'est la grammaire qui ne relie pas « *They* » aux deux — `Volibear` / `Fox-Fire` savent une
population ; écrire « *each other* » pour X = un Deal croisé entre N liaisons.

## Ce qui existe (fichiers)

- `RevealFromDeck` (189), `PoolSelection` / `PoolCandidates` / `PoolRest`, `EachSeatDesignation` ;
- `StepBinding::notedMight()` (203), `ZoneTransfer` / `PlaceInZone` (le retour en main), `PlayPermissions` ;
- `TurnLedger` `#les-capacites-utilisees` (209), les coûts désignés (146), `ActivationCosts` (29) ;
- `ReplacementSite::TokenCreation`, `TokenCopyReplacement`, `RiftboundReplacementChoice` (209), `CreateToken` (187.4) ;
- `DelayedAbility` (`remaining`, 211), `AdditionalCost` / `AdditionalCostShape`, `CostReduction` ;
- `BanishFromDeckTopInstruction`, `RiftboundPlayableCards` `#le-bannissement-ouvert`, `PlayEffectShape`
  `#la-source-bannie` (210), la liaison bannie rejouée (211) ;
- `ForEachInstruction`, `SpendRestrictionNormalizer` (ADR 0062), `EventFact::At` / `BaseEnergyCost` (205, 212) ;
- `AstDiscardJournal`, `make ast-gaps` (le `SILENT_DISCARD` d'Elnuk Herd).

## Tranches

- **T0** — le relevé d'entrée (couverture, ast-report, `make ast-gaps` : la ligne d'Elnuk Herd), Lux / Garen et
  **Viktor Champion Deck / Garen** « avant » graine par graine depuis un worktree de base détaché.
- **T1** — Elnuk Herd (n°0), puis les lots et les notes : Mechanical Bandit (n°1), Trifarian Captain (n°4),
  Transpositionist (n°3).
- **T2** — les coûts et les limites : Riven, Deserter (n°2), Iron Revenant (n°9), Battlefield Armorer (n°5), Chronobreak (n°8).
- **T3** — les Replacements et les accords : Heimerdinger (n°6), Boy Who Shattered Time (n°7), Realm of Death (n°10).
- **T4** — la mesure : couverture globale ET par Set ; Lux / Garen (**identique attendu**), Viktor Champion Deck / Garen
  (Heimerdinger — chaque déplacement expliqué par la carte) ; 0 gel ; `make db-e2e` ; pas de `js-e2e`.
- **T5** — la documentation : Livrée (écarts nommés), Mesures, Journal des .agent, `riftbound:playbook:derive` ; le relevé
  des **17 noms / 21 impressions** RAD restantes au vocabulaire connu, par rang, pour la 214 (le reliquat et les 30 à
  mot-clef neuf à part).

## Sortie attendue

−10 textes RAD refusés (14 impressions) et un texte réparé : **RAD 22 · 79 · 76 → ~24 · 91 · 62** si tout entre (deux
sorts). Schéma d'état possible (l'usage d'une activée noté au registre ; une capacité accordée à un objet ; le X d'un
coût additionnel sur l'item) — un numéro (**1.97**), un ADR (**0141**) ; CardAst **2.183** si la grammaire gagne une
forme (courant 2.182). Aucun ⚖️ : chaque carte suit une règle lue — dans la révision 2026-10-09.
