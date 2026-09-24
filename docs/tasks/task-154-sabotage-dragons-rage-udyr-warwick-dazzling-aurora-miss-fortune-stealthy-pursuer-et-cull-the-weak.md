# Task 154 — Sabotage, Dragon's Rage, Udyr, Warwick, Dazzling Aurora, Miss Fortune, Stealthy Pursuer / Back-Alley Bar, Acceptable Losses / Cull the Weak

**Cadrée le 2026-09-24 (plan 25, première task)**, la suite d'OGN par rang de pile après la 151
([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)) : les rangs `ogn-156` à
`ogn-179`, avec les sœurs de mécanique tirées à elles (`ogn-258`, `ogn-277`, `ogn-209`). Part **au merge
de la 153**. Règles du plan 24 inchangées : une paire CPU qui joue une entrante, une offre qui dépend
d'un choix se chiffre au pire cas, ADR 0065 tenu, tout schéma monte AVEC son ADR, `make db-e2e` +
`make js-e2e` dans la batterie, couverture PAR SET dans `## Mesures`, les remontées au design se
consignent. **Les numéros de règle ci-dessous se relisent au `grep` au lancement** : le cadrage les a
trouvés par mot-clef, l'agent les confirme dans le texte.

## Le fait — RELEVÉ par `var/set-coverage.php` (main `91f97800`, 2026-09-24 : 132/622/426, OGN 91)

| Carte | Rang | Refus | Détail |
|---|---|---|---|
| Sabotage | 156 | `targeting_effect` | `choose:unrecorded_restriction` |
| Dragon's Rage | 258 | `targeting_effect` | `choose:unrecorded_restriction` |
| Udyr, Wildman | 157 | `unsupported_node` | `choice:restriction:unrecorded` |
| Warwick, Hunter | 159 | `targeting_effect` | `kill:filter:namedConditions:has_been_dealt_damage_this_turn` |
| Dazzling Aurora | 160 | `unsupported_node` | `repeat:times:until` |
| Miss Fortune, Captain (×2 impressions) | 162 | `targeting_effect` | `optional:ready:filter:no_type` |
| Stealthy Pursuer / Back-Alley Bar | 177 / 277 | `unsupported_trigger` | `direction:from` |
| Acceptable Losses / Cull the Weak | 179 / 209 | `unsupported_field` | `kill.source` |

## 1. Sabotage et Dragon's Rage — une restriction RELATIVE à un choix précédent (355, 424, 416, 420)

*Sabotage* : « *Choose an opponent. They reveal their hand. Choose a non-unit card from it, and recycle
that card.* » — la révélation d'une main est écrite (task-97, un regard) ; ce qui manque est le second
`choose` dont la population est **la main révélée** (« *from it* ») filtrée par type. *Dragon's Rage* :
« *Move an enemy unit. Then choose another enemy unit at its destination. They deal damage equal to
their Mights to each other.* » — le second choix est borné par **la destination du premier** (« *at its
destination* »), et « *another* » exclut le premier. Dans les deux cas la grammaire n'a pas enregistré la
restriction (`unrecorded`), donc le compilateur ne peut pas la vérifier : c'est d'abord une ligne de
grammaire (la restriction devient un champ du `choose`, `#le-nieme-objet-filtre` de la 150 en est la
forme la plus proche), puis une `TargetRequirement` dont le périmètre se calcule **au rang** à partir
d'un objet déjà choisi (la 132 sait poser N questions à un rang). « *They deal damage … to each other* »
est deux `deal` simultanés de montant dérivé (`DerivedAmount`, la 150), pas un combat.

## 2. Udyr — « *one you've not chosen this turn* » : des modes à MÉMOIRE de tour (387.1.b, 383.3.e.1)

Quatre modes, et la restriction est sur l'**historique** : un mode déjà choisi ce tour par cette carte
n'est plus offert. `TurnLedger` (1.35) porte déjà des faits du tour ; ce qu'il faut est un fait
« mode K de la capacité X choisi ce tour », consommé par `OptionChoiceShape` pour retirer le mode de
l'offre (pas le refuser : 355.16, un choix qui rendrait le geste illégal n'est pas proposé). Le coût
`Spend my buff` est écrit (151, `spend_buff` en coût). **⚖️ n°1** — où vit la mémoire : **A**, une entrée
de `TurnLedger` clefée (carte, index de mode), expirée au Cleanup de fin de tour, **sans schéma** si le
ledger est déjà porté par le snapshot ; B, un compteur sur `CardInstance` (schéma). A recommandée.

## 3. Warwick — « *damaged* » est un état lu, jamais stocké (142.3, 428)

« *kill all damaged enemy units here* » : « damaged » = a des dégâts marqués (142.3). Le filtre
`has_been_dealt_damage_this_turn` que la grammaire a posé est **faux** : il lit un fait du tour là où la
carte lit un état de l'objet. Le nommer et le corriger à la grammaire (`namedConditions: is_damaged`),
puis un prédicat de `MatchesFilterShape` sur `CardInstance::$damage > 0`. « *I enter ready* » est écrit
(état d'entrée, moteur 07).

## 4. Dazzling Aurora — révéler JUSQU'À (431.1.c, 424, 419, 356.1.b.1, 416)

« *reveal cards from the top of your Main Deck until you reveal a unit. Play it, ignoring its cost, and
recycle the rest.* » Un `repeat` borné par un **prédicat** et non par un nombre : révéler une à une
jusqu'au premier `unit`, borne dure = le deck (431.1.c : au-delà du deck, on s'arrête). Le lot révélé
est un `PoolSelection` (150), le `play … ignoring its cost` est écrit (`LimitedPlay`, 356.1.b.1), le
reste se recycle. Déclenché « *at the end of your turn* » (phase, écrit). Aucun choix du joueur : un pas
de moteur.

## 5. Miss Fortune — « *ready something else that's exhausted* » : une cible SANS type (415, 355.9.a)

La population est « tout objet exhausted autre que moi » : unités, gear, runes, legend — 355.9.a énumère
ce qui peut être cible. `TargetRequirement` exige aujourd'hui un type ; il lui faut un « tout objet du
plateau » avec le prédicat `exhausted` et l'exclusion de la source. Le déclencheur « *the first time I
move each turn* » est une occurrence ordinale sur un fait du tour (383.3.e.1) — `ordinal_occurrence`
existe pour les déclenchées (`PhaseTriggerParser`, `AstAssembler`), à brancher sur `moved`.
`[Accelerate]` (805) et `[Ganking]` (810) sont écrits.

## 6. Stealthy Pursuer et Back-Alley Bar — un déclencheur sur l'ORIGINE d'un mouvement (420, 445, 144.4)

« *When a friendly unit moves from my location* » / « *When a unit moves from here* » : l'événement
`moved` porte une destination ; il lui faut l'**origine**, et le détecteur doit savoir comparer l'origine
à la localisation de la source. Si `GameEvent::UnitMoved` ne porte pas déjà `from`, l'ajouter est un
champ d'événement (émis, jamais stocké : pas de schéma). *Stealthy Pursuer* ajoute « *I may be moved with
it* » : un `move` optionnel de la source vers la destination de l'événement (`EffectStep::$onEventObject`
donne l'objet, il faut sa destination). *Back-Alley Bar* : `+1 Might this turn` sur l'objet de
l'événement, écrit.

## 7. Acceptable Losses et Cull the Weak — « *Each player kills one of their* » (411.1, 355.10.e, 428)

Ce n'est **pas** un ciblage : 355.10.e, un ensemble choisi par d'autres joueurs n'est pas une cible.
Chaque joueur est **responsable** (411.1) d'un `kill` sur un de ses propres objets — donc N questions,
une par siège, chacune bornée à « mes unités » / « mon gear », dans l'ordre du tour à partir du joueur
courant (la forme de *Promising Future*, 150 : `holdsForLater` / `startsWithNextPlayer`). Le refus
`kill.source` dit que le compilateur ne sait pas qu'un `kill` peut avoir pour source **le joueur qui
choisit** ; c'est ce champ qu'il faut porter jusqu'à `EffectExecutor`. Un siège sans objet éligible ne
fait rien (359.3.e.11).

## Ce qui existe (fichiers ; les lignes se relisent sur `main` au lancement)

- `Service/GameSetup/RiftboundEffectCompiler.php` (`requirement()`, `kill.source` :1 occurrence,
  `ordinal_occurrence`), `OptionChoiceShape.php`, `MatchesFilterShape.php`, `RiftboundTargetChoice` ;
- `Game/Trigger/TurnLedger.php` (1.35), `Game/Effect/PoolSelection` et `LimitedPlay` (150),
  `Game/Play/PlayCard.php` `#chaque-siege-regarde` / `#chaque-siege-joue` ;
- `Ast/Grammar/PhaseTriggerParser.php`, `AstAssembler.php` (`ordinal_occurrence`),
  `RiftboundTriggerDetector` `#le-nieme-objet-filtre` ;
- `GameEvent::UnitMoved` / `EmittedEvent` (1.52), `EffectStep::$onEventObject`.

## Tranches

- **T1** — Warwick (n°3, grammaire + prédicat), Miss Fortune (n°5), Stealthy Pursuer / Back-Alley Bar
  (n°6) : trois lectures sans schéma.
- **T2** — Acceptable Losses / Cull the Weak (n°7), Dazzling Aurora (n°4).
- **T3** — Sabotage / Dragon's Rage (n°1, grammaire), Udyr (n°2, ⚖️ n°1 en A).
- **T4 — la mesure** : couverture globale ET par Set, Lux/Garen (**10-20 / 18 622**),
  `Baron Do Mf Things` / `Renekton Nexus` (Sabotage, Dazzling Aurora, Miss Fortune, Warwick),
  `Lee Sin Champion Deck` / `Viktor Champion Deck` (Udyr, Cull the Weak), 30 parties chacune, 0 gel ;
  Dragon's Rage, Stealthy Pursuer, Back-Alley Bar, Acceptable Losses ne sont dans **aucune liste du
  corpus** : un test de moteur chacune, et un plateau pré-monté si le geste est joueur ;
  `make db-e2e`, `make js-e2e` ; les sections du plugin, `make moteur-index GAME=riftbound`,
  `make adr-index`, `make measures-index`, `make rules-index GAME=riftbound`.

## Sortie attendue

−8 textes OGN (10 impressions), aucun schéma attendu (⚖️ n°1 en A) ; le filtre `is_damaged` nommé à
la grammaire ; `moved.from` porté par l'événement.
