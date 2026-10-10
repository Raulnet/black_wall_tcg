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

## Livrée

Worktree `agent-task-213` (branche `worktree-agent-task-213`), **opus-moteur**, 2026-10-10, sur `main` `62f97394`.
**Six textes sur dix entrent — huit impressions sur quatorze —, et `Elnuk Herd` est réparé** : RAD **22 · 79 · 76 →
22 · 86 · 69**, couverture globale 255 / 1036 / 76 → **255 / 1043 / 69** ([`#couverture-213`](#couverture-213)) ; les cinq
Sets publiés restent à zéro refusée. `Mechanical Bandit`, `Transpositionist`, `Boy Who Shattered Time` ×2 et
`Chronobreak` gardent un refus NOMMÉ et rejoignent le reliquat ([écarts n°1 à n°4](#ecarts-213)). **Aucun schéma ne
monte** — ni l'état (1.96), ni le CardAst (2.182) — et **aucun ADR** : rien de ce qu'un payload porte n'est neuf, et la
grammaire n'a gagné que des lectures de formes que le schéma savait dire. Le prochain ADR reste **0141**, le prochain
schéma d'état **1.97**, le prochain CardAst **2.183**. Aucun ⚖️. Tous les numéros cités sont ceux de la révision RUP5.

- **T1 — Elnuk Herd et les lots** (417.1.a, 811, 811.1.d.2, 355.10.d, 425.1, 206, 163.2). `Elnuk Herd` : « *give …,
  then recycle me if I was played from face down* » se coupe en deux phrases (`SequenceEffectParser`
  `#un-grant-puis-une-instruction`) ; « *I was played from face down* » est la forme passive de `was_played_from_facedown`,
  lue dans la déclenchée de pose par le `hidden_at` du fait (`ItemWasPlayedFromFacedown` `#la-declenchee-de-pose`) ;
  « *recycle me* » recycle la source (`EffectExecutor` `#recycler-la-source`). Plus aucun `SILENT_DISCARD` sur la carte.
  `Trifarian Captain` : « *reveal from among them X* » se relit comme « *reveal X from among them* », et « *and with Power
  cost no more than [C]* » est un second plafond (`ActionEffectParser`).
- **T2 — les coûts et les limites** (377.2.b, 357.2, 428, 141.1.a.1, 808.1.d.3, 056.2). `Riven, Deserter` ×2 : « *Use
  this ability only once each turn* » est le `once_per_turn` d'`Azir`. `Iron Revenant` ×2 : un coût qui désigne au Trash
  et bannit (`ActivationBanish` `#bannir-pour-payer`), et « *Spend this Power (only) to play units or gear* » une borne
  d'usage à deux types. `Battlefield Armorer` : le lieu posé sur l'objet du déclencheur devient `location: battlefield`
  (`RiftboundEffectCompiler` `#un-objet-a-un-battlefield`), relu sur `EventFact::At` quand l'objet est parti, et « *it* »
  n'est plus lié à sa propre liaison (`SequenceEffectParser::fillDanglingTargetBindings()`) : il désigne l'objet du fait.
- **T3 — les Replacements et les accords** (369.1, 370.1.b, 370.2, 371.1, 371.2, 374, 418.6.b.3, 711).
  `Heimerdinger, Academy Instructor` : le site de création de `Zilean` sert une seconde forme, un AUTRE jeton à la place
  (`TokenCopyReplacement` `#un-autre-jeton`, `ReplacementAbilityParser` `#un-jeton-nomme-a-la-place`), sans limite écrite
  donc à chaque création ; l'aveu CPU reste `applies_token_copies`. `Realm of Death` : « *each other* » lie les deux
  objets que les deux instructions de la phrase précédente désignent (liaisons littérales `mutual_participant_1/2`).

Code en un commit (`5092af7c`), documentation ensuite. Les parties scénarisées : `RadianceRanks111To144Test` (4).

<a id="ecarts-213"></a>
### Écarts au cadrage, nommés

1. **`Chronobreak` n'entre pas** — refus inchangé `unsupported_node` · `unresolved` (« *that many units you control then
   for each its owner plays that unit back …* » reste en `_unparsedContext`). Son coût : un coût additionnel à montant
   LIBRE (204.2, X décidé à la finalisation et porté par l'item — un payload neuf, donc un schéma), un Banish de X unités
   désignées, puis un `ForEachInstruction` ordonné (355) dont chaque tour joue depuis le Bannissement par le PROPRIÉTAIRE
   (411) avec un choix de destination. Quatre morceaux, dont deux écrivent l'état. Au reliquat.
2. **`Boy Who Shattered Time` ×2 n'entre pas** — refus inchangé `unsupported_node` · `delayed:applied:unresolved`. La
   grammaire coupe « *Kill me at end of turn* » comme un délai et perd la remise. Le coût : lire « *Reduce the cost of
   the next unit you play this turn by …* » comme la remise retardée de `Raging Firebrand`, puis ACCORDER une déclenchée
   à l'objet d'une retardée posée par une CAPACITÉ — le compilateur refuse aujourd'hui tout `grant_ability` hors de
   l'effet d'une carte (`grant_ability:in_ability`, l'adresse d'une capacité accordée est le rang d'un pas de sort). Au
   reliquat.
3. **`Transpositionist` n'entre pas** — refus inchangé `unparsed_context` · `optional:play`. Le coût : une quatrième forme
   de `MightBound` (la Might NOTÉE au départ d'un rang, `StepBinding::notedMight()`, comparée à la Might imprimée d'une
   carte en main, 711) et la grammaire de « *with less Might than that unit had* » sur un `play` depuis la main. Au
   reliquat.
4. **`Mechanical Bandit` n'entre pas** — refus inchangé `unsupported_field` · `reveal.target:zone:owner:target_binding`.
   Le coût : un Reveal par CHAQUE joueur de son deck (le lot de `Drakehound` ouvert au contrôleur), une condition de
   comparaison DANS le lot (« *the lowest Energy cost* », 206 — l'égalité comprise), un Draw de la carte du contrôleur
   et le Recycle du reste chez chaque propriétaire (417.1.c). Au reliquat.
5. **`Ntofo Strikes` (rad-148-167, task-214) passe de « avec effet » à refusée**, et c'est une perte RÉVÉLÉE et non
   créée : « *Give a friendly unit [Shield 2] this turn, then deal damage equal to its [Shield] to an enemy unit* » jouait
   sa première moitié seule, la seconde jetée sans trace (aucun site de journal ne la comptait). La coupure du n°0 la
   rend à l'artefact ; le moteur la refuse par son nom (`keyword_value:shield:not_self` — la valeur d'un mot-clef ne se
   lit que sur la source). Elle entre au relevé de la 214.
6. **La paire Viktor ne bouge pas, et ne le pouvait pas** : `viktor_champion_deck.txt` joue `Heimerdinger, Inventor`, pas
   `Heimerdinger, Academy Instructor` (le `grep -i heimer` du cadrage). Aucune liste de référence ne joue une impression
   qui entre ; les deux paires sont identiques graine par graine ([`#cpu-213`](#cpu-213)).
7. **Le coût désigné de Riven exclut la source** : « *Exhaust a friendly unit* » réemploie `ActivationExhaust`, qui retire
   la source de la population (la stance de la task-191). Riven elle-même ne peut pas payer — moins que la carte.
8. **`Iron Revenant` rad-170-167 imprime « *Spend this Power to play units or gear* » sans « only »** : lu comme la même
   borne que rad-143-167 (la stance de l'ADR 0062, deux phrasés, un nœud).
9. **Le schéma ne monte pas** (le cadrage le disait possible) : la composante bannie d'un coût se DÉRIVE du `remaining`
   de l'arrêt (`ActivationCosts::componentDueAt()`), la capacité de Heimerdinger se relit à chaque création, l'usage
   d'une activée bornée au tour est déjà au registre (1.69). Le CardAst ne monte pas non plus : aucune valeur ni champ
   neuf, seulement des lectures (`zoneId: board` + `location_of_event_param` existaient).
10. **Trois numéros du cadrage sont relus autrement.** « *384.3.e* » pour la limite d'une activée : la 384 n'en parle pas
    — c'est la 377.2.b (« *a condition on "using"* »), lue par `Azir` depuis la 165. « *383.2.c.2 / 359.3.e* » pour le
    référent d'`Armorer` : le lieu au moment de la mort est la 808.1.d.3 (« *note its location* »). « *364.3.a* » pour
    « *while I'm at a battlefield* » de Heimerdinger : la condition est lue à l'événement (370.1.c) comme pour `Zilean`.
    Relus : 056.2, 141.1.a.1, 163.2, 187, 184.1, 206, 355.5, 355.10.d, 357.2, 359.2.b, 369.1, 370.1.b, 370.1.c, 370.2,
    371.1, 371.2, 374, 377.2.b, 403.3, 417.1.a, 418.6.b.3, 425.1, 428, 428.1, 428.2, 429, 437, 440.2, 711, 808.1.d.3,
    811, 811.1.d.2.
11. **Les témoins changent** : `RiftboundPlayableCardsTest` (+2 jouables, −1 ligne `optional:reveal`, somme 4 → 3),
    `RiftboundActivationWindowsTest` (+2 Iron Revenant), `RiftboundRecursionProfilerTest` (13 → 15 sources réservées),
    `RefusalCodeTest` (+1 site, `banishForCost()`).
12. **Zéro ligne de JS** ; le coût banni s'offre par l'arrêt de coût existant, la question de Heimerdinger par celle de
    `Zilean`.

<a id="mesures"></a>
## Mesures

<a id="releve-entree-213"></a>
### Le relevé d'entrée — `main` `62f97394`, avant toute ligne de code

`var/set-coverage.php` : **255 / 1036 / 76** ; OGS 9 · 15 · 0, OGN 84 · 269 · 0, SFD 45 · 243 · 0, UNL 54 · 234 · 0,
VEN 41 · 196 · 0, **RAD 22 · 79 · 76**. Les quatorze impressions refusaient comme le relevé du cadrage l'écrit ; `Elnuk
Herd` exécutable, son « *then recycle me …* » au journal (`ModifierGrantParser::trailingClause`, 4 cartes).
`make ast-report` : 51 unresolved, 10 unparsed ; `report-gaps` 67 cas. `make test` : 4 403.

<a id="couverture-213"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`62f97394`) | après |
|---|---|---|
| global (avec effet / sans effet / refusées) | 255 / 1036 / 76 | **255 / 1043 / 69** |
| RAD (177) | 22 · 79 · 76 | **22 · 86 · 69** |
| OGS · OGN · SFD · UNL · VEN | 0 refusée | 0 refusée |

Diff carte par carte : **neuf impressions bougent** — huit entrent, une sort (+1 avec effet −1, +7 sans effet, −7 refusées).

| Carte | avant | après |
|---|---|---|
| rad-114-167, rad-114a-167 Riven, Deserter | `unsupported_node` · `unresolved` | sans effet |
| rad-129-167 Trifarian Captain | `unsupported_field` · `optional:reveal` | sans effet |
| rad-130-167 Battlefield Armorer | `unsupported_trigger` · `role:none:reference_differs` | sans effet |
| rad-132-167 Heimerdinger, Academy Instructor | `unsupported_ability` · `unresolved` | sans effet |
| rad-143-167, rad-170-167 Iron Revenant | `unsupported_ability` · `activated_cost:banish:not_self` | sans effet |
| rad-144-167 Realm of Death | `unsupported_node` · `unresolved` | avec effet |
| rad-148-167 Ntofo Strikes (task-214) | avec effet (moitié jetée) | `unsupported_node` · `keyword_value:shield:not_self` |

`Elnuk Herd` (rad-081-167) reste « sans effet » : son verdict ne bouge pas, son artefact dit enfin toute la carte.

<a id="cardast-213"></a>
### La grammaire — diff de corpus et `make ast-report`

Ligne de base copiée avant toute régénération, binding ids canonicalisés : **10 artefacts sur 1 367** diffèrent — les huit
impressions qui entrent, `Elnuk Herd` et `Ntofo Strikes` — soit exactement : rad-081, 114, 114a,
129, 130, 132, 143, 144, 148, 170. Aucun autre artefact ne bouge.

| Rapport | avant | après |
|---|---|---|
| `report-unresolved` | 51 diagnostics | **47** |
| `report-unparsed` | 10 cartes, 10 nœuds | **7**, 7 |
| `report-gaps` | 67 cas : SILENT_DISCARD 3 · NO_ABILITY_FROM_TEXT 1 · DIAGNOSTIC 51 · UNPARSED_CONTEXT 10 · DANGLING_REFERENCE 2 | **60** : 3 · 1 · 47 · 7 · 2 |
| `ModifierGrantParser::trailingClause` | 4 cartes (dont `Elnuk Herd`) | **3** (`ven-084-166` ×2, `ven-122-166`) |

Les quatre `unresolved` qui partent : Riven ×2, Heimerdinger, Realm of Death. Les trois `_unparsedContext` : Trifarian
Captain, Iron Revenant ×2.

<a id="cpu-213"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » sur `62f97394` (worktree de base détaché `var/basewt`, son `vendor/` et ses artefacts régénérés, retiré en fin
de task), « après » sur l'arbre de la task (code de `5092af7c`) ; base de dev (`make db`), `cache:clear --no-debug` avant
la passe.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |
| Viktor Champion Deck / Garen Proving Grounds | 0-30, 20 089, 1 108 | **0-30, 20 089, 1 108** | aucune — `19,22,25,19,18,18,27,18,18,22,20,19,20,22,20,17,16,20,19,21,19,22,21,23,23,17,26,26,19,24` |

**L'écart est nul aux deux paires** : la liste Viktor joue `Heimerdinger, Inventor` et non l'Academy Instructor (écart
n°6) ; taps, choix de cible, choix 423.1.a et résolutions identiques (Lux 5 441 / 506 / 0 / 1 037, Viktor 4 039 / 417 /
125 / 1 284). **0 gel sur 120 parties** (« Terminées 30/30 », « sans gagnant : 0 » aux quatre passes).

<a id="gardes-213"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 407 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 403 à l'entrée, +4 (`RadianceRanks111To144Test`) |
| `make stan` / `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make test-suites-check` | verts |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` | rejoué ; `make js-e2e*` **non joués** (Fable au merge), aucune ligne de JS |

`riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge.

<a id="releve-214"></a>
## Le relevé pour la 214 — les 23 impressions RAD restantes au vocabulaire connu, par rang

Après la 213 (`var/set-coverage.php`) : **18 noms, 23 impressions** au vocabulaire connu (le cadrage annonçait 17 / 21 ;
le décompte refait sur le texte en donne 17 / 22, plus `Ntofo Strikes`, écart n°5). Le **reliquat** compte désormais
**6 noms, 8 impressions** : `Orianna, Mechanical Marvel` ×2, `Zero Point Inflection`, et les quatre de la 213 —
`Mechanical Bandit`, `Transpositionist`, `Boy Who Shattered Time` ×2, `Chronobreak` ([écarts n°1 à n°4](#ecarts-213)).
Les **30 noms à mot-clef neuf** (task-216 / task-217) restent à part.

| Rang | Carte | Nom | Refus | Détail |
|---|---|---|---|---|
| 145 | `rad-145-167` | Lady of Clockwork | `unsupported_node` | unresolved |
| 147 | `rad-147-167` | Pride of Nazumah | `unsupported_node` | unresolved |
| 148 | `rad-148-167` | Ntofo Strikes | `unsupported_node` | keyword_value:shield:not_self |
| 150 | `rad-150-167` | Blade of the Exile | `unsupported_ability` | activated_cost:unresolved |
| 151 | `rad-151-167` | Starry-Eyed Songstress | `unsupported_ability` | unresolved |
| 152 | `rad-152-167` | Encore | `targeting_effect` | choose:filter:no_type |
| 153 | `rad-153-167` | Agony's Embrace | `unsupported_node` | conditional:then:discard |
| 154 | `rad-154-167` | Last Caress | `unsupported_node` | unresolved |
| 158 | `rad-158-167` | Black Market | `unsupported_node` | optional:unresolved |
| 159 | `rad-159-167` | Black Rose Sanctum | `unsupported_ability` | static:for_each |
| 160 | `rad-160-167` | Cosmic Vista | `unsupported_node` | conditional:unresolved |
| 162 | `rad-162-167` | Firelights' Hideout | `unsupported_node` | unresolved |
| 163 | `rad-163-167` | Hunters' Circle | `unsupported_ability` | static:for_each |
| 164 | `rad-164-167` | Packed Amphitheater | `unsupported_ability` | unresolved |
| 165 | `rad-165-167` | Rakelstake | `unsupported_ability` | static:for_each |
| 166 | `rad-166-167` | Ruined Monastery | `unsupported_node` | optional:discard:suspends |
| 167 | `rad-167-167` | Neeko, Blending In | `unsupported_ability` | static:condition:unresolved |
| 171 | `rad-171-167` | Lady of Clockwork | `unsupported_node` | unresolved |
| 172 | `rad-172-167` | Pride of Nazumah | `unsupported_node` | unresolved |
| 174 | `rad-174-167` | Starry-Eyed Songstress | `unsupported_ability` | unresolved |
| 175 | `rad-175-167` | Agony's Embrace | `unsupported_node` | conditional:then:discard |
| 181 | `rad-181-167` | Yone, Blademaster | `trigger_subject_unknown` | self/unrecorded |
| 184 | `rad-184-167` | Packed Amphitheater | `unsupported_ability` | unresolved |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md` — `#bannir-pour-payer`.
- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#un-jeton-nomme-a-la-place`.
- `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md` — `#la-declenchee-de-pose`.
- `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` — `#recycler-la-source`.
- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md` — `#un-objet-a-un-battlefield`.
- Aucune ligne de `.agent/database.md` : aucun schéma ne monte.
- `MOTEUR_INDEX.md`, `.agent/mesures.md` et `docs/rules-citations.md` régénérés.
