# Task 165 — SFD, rangs 36 à 59 : de Lonely Poro à Svellsongur

**Cadrée le 2026-09-29 (plan 27, deuxième task)**, part au merge de la 164. Règles du plan 27
inchangées (ordre de collection, code générique, numéros relus dans le texte, relevé d'entrée à
refaire au lancement). Le handler `attach` / `detach` est livré par la 164 (Angle Shot) : cette task
le **réutilise**.

## Le fait — RELEVÉ (main `b7257b75`, SFD 98 impressions / 77 textes)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Lonely Poro | 036 | `unsupported_node` | `conditional:look_back` | Ornn Poro Attack Force |
| Royal Entourage | 039 | `unsupported_node` | `choice:mode:0:targeting_effect:ready:no_target` | — |
| Emperor's Divide | 043 | `targeting_effect` | `move:determiner:any` | Best Of Ivern, Vex Spiderlings |
| Legion Quartermaster | 044 | `unsupported_ability` | `static:action` | Ornn Poro Attack Force |
| Not So Fast | 045 | `targeting_effect` | `counter:filter:includesAbilities` | Orn Power Nexus, Ornn Fire Below, Vex Spiderlings |
| Aphelios, Exalted (×3) | 049 | `unsupported_trigger_restriction` | `participant` | — |
| Azir, Ascendant (×2) | 050 | `unsupported_ability` | `activated:use_restriction:once_per_turn` | — |
| Jax, Unmatched (×2) | 054 | `unsupported_ability` | `static:target:zone` | — |
| Needlessly Large Yordle | 055 | `unsupported_ability` | `static:cost_modifier:countedBy:event_count` | — |
| Svellsongur | 059 | `unsupported_ability` | `static:condition:named:is_attached` | Orn Power Nexus |

Dix textes, quatorze impressions.

## 1. Lonely Poro — « *[Deathknell] — If I died alone, draw 1* » (808.1.c, 808.1.d.2, 808.1.d.3, 740.2.a)

Une condition sur l'état de la source **au moment de sa mort** (`look_back`). 808.1.d.3 : avant
d'envoyer la carte à la trash, on **note** son lieu, ses attributs et tout ce dont l'effet a besoin.
« alone » (740.2.a) : aucune autre unité amie au même lieu — la condition `alone` existe (task-27),
il faut la lire sur la **note** prise à la mort et non sur le plateau d'après. Unsung Hero (169, « If
I was [Mighty] ») est la même forme sur un autre fait : l'écrire ici pour les deux, la note portant
le lieu, la Might courante (710) et la solitude. **⚖️ n°1** — où vit la note : **A**, sur l'événement
émis (`EmittedEvent`, qui porte déjà `participantInstanceIds` et `chosen_at`), sans schéma si
l'événement ne survit pas à la résolution ; B, sur l'item de Chain (schéma). **A** si la déclenchée
se résout avant tout snapshot intermédiaire ; sinon B avec ADR — à mesurer, pas à supposer.

## 2. Royal Entourage — « *When you play me, ready or exhaust a legend* » (355.9.a.4, 355.10.a, 174.5, 414.1.b, 415.1)

Un mode à deux branches sur **une** cible : un Legend dans la Legend Zone (355.9.a.4), zone publique
donc ciblée (355.10.a, 174.5). N'importe quel Legend, le sien ou celui de l'adversaire. Le refus dit
que `ready` ne sait pas viser un Legend (`no_target`) : `TargetZone` doit gagner la Legend Zone, et
`ready` / `exhaust` s'y appliquer (414.1 : un Game Object non-sort sur le Board). 414.1.c / 415.1.c :
déjà dans l'état demandé, rien ne se passe — la branche reste choisissable.

## 3. Emperor's Divide — « *Move any number of friendly units at a battlefield to their base* » (355.13, 355.10.b, 420.1, 446.1, 449.1)

« any number », zéro compris (355.13), à **un** battlefield (`colocated`, la 157). C'est un Move
(446.1), pas un Recall : les « When I move » partent. Le `determiner: any` est celui de Fox-Fire
(161) sans borne de total — si la 161 a écrit la sélection multiple bornée, celle-ci est son cas
sans borne. Bard (166) et Azir, Sovereign (169) partagent le refus. `[Hidden]`, `[Action]` écrits.

## 4. Legion Quartermaster — « *As an additional cost to play me, return a friendly gear to its owner's hand* » (356.2.a.1, 356.7, 357.2, 203.3, 355.10.c)

Un coût additionnel **obligatoire** non standard (356.2.a.1 : « as an additional cost » sans
« may »). 203.3 : sans gear ami à renvoyer, la carte est **injouable**. 355.10.c : le gear n'est pas
une cible. Le renvoi va à la main du **propriétaire**. `CardAdditionalCost` porte les coûts
optionnels de la 143 ; l'obligatoire est la même liste sans la question, et l'offre doit vérifier
qu'il est payable.

## 5. Not So Fast — « *Counter an enemy spell or ability that chooses a friendly unit or gear* » (425, 425.1.a, 355.9.a.2, 355.6, 383.4.b.3)

Un `counter` dont la cible est un **sort ou une capacité** sur la Chain (355.9.a.2), filtré par ce
que cet item **cible** : « chooses » veut dire cible (383.4.b.3, par la 355.6). Le filtre lit donc
les cibles de l'item visé et demande si l'une est une unité ou un gear ami du lanceur. Le `counter`
de la 72 ne vise que des sorts (`includesAbilities`, le refus) : l'étendre aux capacités, qui n'ont
pas de carte (425.1.a : rien ne va à la trash).

## 6. Aphelios, Exalted — « *When you attach an Equipment to me, choose one that hasn't been chosen this turn — Ready 2 runes. Channel 1 rune exhausted. Buff a friendly unit* » (818.2, 818.2.a, 434.3, 430, 426.1.b.1)

Deux choses. L'**événement** : « attach an Equipment to me » — émis quand une action Attach se
termine avec la source pour Top-Most (434 ; 818.2.a nomme l'événement quand il vient d'Equip, mais
le texte dit « attach », donc toute attache : Weaponmaster, Quick-Draw, un sort). Le refus
`participant` est sur la restriction « to me ». Puis un **mode à mémoire de tour** : trois branches,
chacune choisissable une fois par tour — `TurnLedger` par source. Jax, Unrelenting (167) écoute le
même événement : l'émetteur s'écrit ici.

## 7. Azir, Ascendant — « *[C]: [Action] — Choose a unit you control. Move me to its location and it to my original location. If it's equipped, you may attach one of its Equipment to me. Use only once per turn* » (377.2.b, 420.1, 446.3, 434.1.f, 818.3)

Un échange de lieux (deux Moves simultanés, 446.3 — la forme de Tideturner, à vérifier écrite),
puis une attache optionnelle conditionnée à l'état Equipped (818.3). « Use only once per turn » :
une restriction d'usage (377.2.b) comptée par source sur le registre du tour. Le refus
`once_per_turn` est scindé depuis la 41 et n'a jamais eu de producteur : l'écrire génériquement.

## 8. Jax, Unmatched — « *Each Equipment in your hand has [Quick-Draw]* » (819.1.b, 819.1.c, 819.1.d, 366.2.a, 801.3.a)

Un octroi à des cartes **en main** (`static:target:zone`). Quick-Draw donne `[Reaction]` (819.1.b)
et « When you play this, attach it to a unit you control » (819.1.d). Comme l'Accelerate accordé de
Rek'Sai (164), l'octroi se lit au moment de **l'offre** et du jeu, pas sur le Board : même site
(`PermissionGrants` interrogé par l'origine), second mot-clef.

## 9. Needlessly Large Yordle — « *I cost [2][C] less for each point you scored from holding this turn* » (356.4.a, 356.6, 469.2, 366.2.a)

La forme de Battering Ram (164) avec un autre événement compté : les points marqués par **Hold**
(469.2) ce tour. La remise porte sur l'Énergie **et** la Power (356.6 : ni l'une ni l'autre sous
zéro). `[Shield 5]`, `[Tank]` écrits.

## 10. Svellsongur — « *As this is attached to a unit, copy that unit's text to this Equipment's effect text for as long as this is attached to it* » (369.1, 370.1.b.1, 136.2.c, 718.3, 477.1.b, 477.2.c)

Le cas lourd de la tranche. Un remplacement en « as » (370.1.b.1) qui **copie le texte** du
Top-Most dans l'Effect Text de l'Equipment — lequel est ensuite appendu au Top-Most (718.3,
477.2.c) : l'unité a donc ses capacités **deux fois**. **⚖️ n°2** — **A**, l'écrire par
`BorrowedAbilitiesShape` (les capacités empruntées existent) en doublant les capacités de l'unité
tant que l'attache dure, sans schéma si tout est dérivé de l'attache ; B, refus nommé
(`copy_text:effect_text`) et dossier à part. **A** si le doublement se dérive ; **B** dès qu'il
demande de stocker un texte. Dans les deux cas l'écart est écrit.

## Ce qui existe (fichiers)

- `Game/Trigger/*` (`EmittedEvent`, `EventFact`), `TriggerConditionShape.php`, `TurnHistoryConditionShape.php` ;
- `Game/Play/TargetZone.php`, `TargetRequirement.php`, `OptionChoiceShape.php`, `RiftboundModeChoice.php` ;
- `MoveZoneShape.php`, `ToOrFromBaseShape.php`, `RiftboundMoveAction.php` ;
- `AdditionalCostShape.php`, `CardAdditionalCost.php`, `RiftboundPlayableCards.php` ;
- le handler `counter` (72), `Game/Chain/*` ;
- `Game/Play/ActivationRestriction.php`, `EventOccurredConditionShape.php`, `TurnLedger` ;
- `PermissionGrants.php`, `GrantableKeywords.php`, `WeaponmasterEquip.php` ;
- `CostModifierShape.php` ; `BorrowedAbilitiesShape.php`, `LayersResolver.php`.

## Tranches

- **T1** — Lonely Poro (n°1, ⚖️ n°1), Legion Quartermaster (n°4), Needlessly Large Yordle (n°9).
- **T2** — Royal Entourage (n°2), Emperor's Divide (n°3), Not So Fast (n°5).
- **T3** — l'équipement : Aphelios (n°6, l'émetteur), Azir (n°7), Jax (n°8), Svellsongur (n°10, ⚖️ n°2).
- **T4 — la mesure** : couverture globale ET par Set ; Lux/Garen identique attendu ; `Ornn Poro
  Attack Force` et `Vex Spiderlings` contre `Garen Proving Grounds` (premières références si elles
  n'en ont pas), 30 parties, 0 gel ; `make db-e2e`, `make js-e2e`, indices.
- **T5 — la documentation**.

## Sortie attendue

−10 textes SFD (14 impressions). Un schéma possible (la note de mort, ⚖️ n°1 en B).
