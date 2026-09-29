# Task 164 — SFD, rangs 1 à 29 : d'Against the Odds à Rek'Sai, Breacher

**Cadrée le 2026-09-29 (plan 27, première task)**, part au merge de la 163. Le plan 27 dépile
**Spiritforged** dans l'ordre de collection, sans sauter une carte
(`feedback_avancer_par_set_et_par_noyau`) : dix textes par task, huit tasks (164 → 171). Le code
reste générique — chaque forme est écrite pour ce qu'elle lit, pas pour la carte. Numéros relus dans
le texte du règlement le jour du cadrage, à confirmer au `grep -nE "^NNN\."`. **Le relevé d'entrée est
à REFAIRE au lancement** : les 161 → 163 passent entre ce cadrage et cette task, et une carte déjà
entrée se constate et se retire du périmètre, en le nommant.

## Le fait — RELEVÉ (main `b7257b75`, SFD 98 impressions / 77 textes)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Against the Odds | 001 | `unsupported_node` | `modifier:amount:binary` | Rumble Mecha Zero |
| Angle Shot | 011 | `targeting_effect` | `choose:filter:controllerRef` | Rumble Mecha Zero |
| Battering Ram | 012 | `unsupported_ability` | `static:cost_modifier:countedBy:event_count` | Rumble Mecha Zero, Zed Lex 1 |
| Blast Corps Cadet | 013 | `targeting_effect` | `conditional:then:deal_damage` | — |
| Void Hatchling | 018 | `unsupported_ability` | `replacement:reveal` | — |
| Piercing Light | 023 | `targeting_effect` | `excludes:self:on_spell` | — |
| Rell, Magnetic | 024 | `unsupported_effect` | `optional:play:from:unrecorded` | — |
| Rumble, Hotheaded (×2) | 026 | `unsupported_node` | `cost_gated:optional:recycle` | Rumble Champion, Rumble Mecha Zero |
| Lucian, Gunslinger (×2) | 028 | `unsupported_node` | `keyword_value` | — |
| Rek'Sai, Breacher (×2) | 029 | `unsupported_keyword` | `grant_keyword:accelerate` | Endless Riches Jinx |

Dix textes, treize impressions.

## 1. Against the Odds — « *Give a friendly unit at a battlefield +2 [M] this turn for each enemy unit there* » (355.10.b, 477.3.b, 740.1.b)

Un `modifier` dont le montant est un **produit** : 2 × le nombre d'unités ennemies au lieu de la
cible. `DerivedAmountShape` lit des comptes ; le refus `amount:binary` dit que l'opération à deux
opérandes (facteur × compte) n'est pas lue. « there » est le lieu de la **cible** (la 157,
`atLocationOfStep`), pas celui de la source — un sort n'a pas de lieu. 477.3.b : l'effet vient d'un
sort, donc le montant est **mémorisé** à l'application (snapshotting, écrit depuis la 92) : les
ennemis qui arrivent après ne comptent pas. `[Reaction]` écrit.

## 2. Angle Shot — « *Choose a unit and an Equipment with the same controller. Attach that Equipment to that unit or detach that Equipment from that unit. Draw 1* » (434, 434.1.f, 434.3, 435, 435.1.a.1, 718.5.e)

Deux cibles liées par une **relation** : l'Equipment doit avoir le contrôleur de l'unité
(`controllerRef`, le refus). Pas « friendly » : n'importe quelle unité, avec un Equipment de **son**
contrôleur (718.5.e admet l'inverse sur le plateau, le texte le restreint au choix). Puis un mode à
deux branches, attacher (434 — 434.1.f : attacher détache d'abord du Top-Most courant) ou détacher
(435 — 435.1.a.1 : détacher un Equipment non attaché ne fait rien). 435.4.a : un Gear détaché à un
battlefield est rappelé au Cleanup suivant (149.3, écrite par la 38). La 160 a déjà fait descendre
cette carte d'une couche ; le handler `attach` / `detach` en effet de sort est le même que celui des
165 (Azir), 169 (Relentless Pursuit), 170 (Grandmaster) et 171 (Forge of the Fluft, Veiled Temple) :
**l'écrire ici une fois**, générique.

## 3. Battering Ram — « *I cost [1] less for each card you've played this turn, to a minimum of [1]* » (356.4.a, 356.4.e, 366.2, 366.2.a, 419.4.b)

Une remise passive active dans la zone d'où la carte se joue (366.2.a), comptée sur le **registre
du tour** (`TurnLedger`, la 75). 419.4.b : une capacité NON déclenchée qui vérifie qu'une carte a
été jouée regarde si elle a été **finalisée** — un sort contré compte. 356.4.e : le minimum ne vaut
que pour cette remise. `CostModifierShape` lit des comptes d'objets ; il lui faut un compte
d'**événements** (`countedBy: event_count`). Le même refus porte Needlessly Large Yordle (165), qui
compte des points et non des cartes : la forme s'écrit pour les deux, l'événement compté est un
paramètre.

## 4. Blast Corps Cadet — « *You may pay [1][C] as an additional cost to play me. When you play me, if you paid the additional cost, deal 2 to a unit at a battlefield* » (356.2.b.1, 356.4.f.1, 383.2.a.1, 383.4.a)

Le coût additionnel optionnel écrit sur la carte est livré (143). Ce qui bloque est la **suite** : un
Play Effect dont la condition « if you paid the additional cost » fait partie du déclencheur
(383.2.a.1), et dont l'effet **cible**. 356.4.f.1 : « payé » veut dire que le joueur a **décidé** de
payer, quel que soit le montant versé. Quatre cartes de SFD ont cette forme exacte — celle-ci,
Frostcoat Cub (166), Akshan (167), Zaun Punk (169) — et Bard (166) la porte avec un coût non
standard : le refus `conditional:then:{effet}` tombe pour **tous les effets déjà écrits** d'un coup,
pas un par un.

## 5. Void Hatchling — « *If you would reveal cards from a deck, look at the top card first. You may recycle it. Then reveal those cards* » (369.1, 370.1.b, 370.2, 374, 424.1, 436.1)

Un remplacement **passif** d'un `reveal` : l'événement est remplacé par « regarder le dessus, le
recycler si on veut, puis révéler ». C'est un Predict 1 (436.1) inséré devant. Le « you may » est à
l'intérieur de l'instruction de remplacement, pas sur l'application — le remplacement lui-même est
obligatoire (371.2 ne s'applique pas). **⚖️ n°1** — la question du recyclage : **A**, le précédent
de la 160 (`ReplacementChoices`, question posée sur le plateau, pas rejoué, ADR 0098) étendu à un
remplacement qui n'est pas une mort ; B, refuser par son nom jusqu'à un chantier des remplacements
hors mort. **A**, si `RiftboundPredictChoice` peut servir la question telle quelle ; sinon refus nommé
et écart écrit.

## 6. Piercing Light — « *Deal 2 to a unit at a battlefield, then deal 2 to up to one other unit* » (355.13, 355.9.b, 820.1.d, 820.2.a)

Deux cibles dont la seconde **exclut** la première (`TargetExclusion` existe pour « another » relatif
à la source ; ici l'exclusion est relative à une **cible précédente du même sort**). « up to one »
(355.13) : zéro est légal. `[Repeat] [2][C]` : 820.2.a, les choix de la seconde exécution sont
libres — l'exclusion vaut à l'intérieur d'**une** exécution, pas entre les deux.

## 7. Rell, Magnetic — « *When I attack, you may play an Equipment with Energy cost no more than [2], ignoring its cost, and attach it to me* » (383.4.e, 383.3.a, 419.3, 356.1.b.1, 206, 434)

Un Attack Trigger optionnel dont l'effet est un Limited Play (419.3) depuis la main — la zone n'est
pas écrite par la grammaire (`from:unrecorded`) : 419.1.a, le défaut est la main. Population filtrée
par le tag Equipment et le coût **imprimé** (206), coût ignoré en entier (356.1.b.1), puis `attach`
à la source (le handler du n°2). 419.3.c : rien d'éligible, rien. La main est privée (355.10.a) :
pas de cible.

## 8. Rumble, Hotheaded — « *When I conquer, you may recycle another friendly unit to play a Mech from your trash. Reduce its Energy cost by the Might of the unit you recycled* » (383.4.c, 383.3.b, 740.4.a.2, 416.3, 419.3, 356.4.b, 808.1.d.3)

« [do X] to [do Y] » en tête d'une déclenchée : le recyclage est le **coût de base** de la capacité
(383.3.b, 740.4.a.2), payé à la finalisation, 416.3 exigeant qu'il soit possible. L'effet est un
Limited Play depuis la trash filtré par le tag Mech, avec une **remise** égale à la Might de
l'unité recyclée — à noter **avant** qu'elle quitte le Board (la note de la 808.1.d.3, par
analogie ; 711 ne s'applique pas, l'unité était sur le Board au paiement). `CostGatedInstruction`
porte des coûts de résolution ; le refus `optional:recycle` dit que le recyclage d'une **unité du
Board** en coût n'est pas lu (`ActivationRecycle` recycle depuis la trash, 102). « Your Mechs each
have [Assault] » : un `ContinuousGrant` filtré par tag — vérifier qu'il compile seul.

## 9. Lucian, Gunslinger — « *When I attack, deal damage equal to my [Assault] to an enemy unit here* » (807.1.b.2, 807.2, 807.3, 383.4.e, 417.6.b)

Un montant dérivé de la **valeur d'un mot-clef** : l'Assault Value (807.1.b.2), sommée sur toutes
les sources (807.2), lue au moment de la résolution. `KeywordsResolver` connaît les mots-clefs
accordés ; `DerivedStat` doit gagner la lecture « valeur de mot-clef » — écrite pour X
(`feedback_texte_de_rappel_et_valeur_du_mot_clef`), donc pour Assault, Shield, Deflect sans cas
particulier. Ancient Warmonger (168) est la réciproque : un Assault dont la valeur est un compte.

## 10. Rek'Sai, Breacher — « *Friendly units played from anywhere other than a player's hand have [Accelerate]* » (805.1.a, 805.2.a, 805.6, 366.2.a, 801.3.a)

Un octroi de mot-clef à des cartes qui ne sont **pas sur le Board** : Accelerate ne sert qu'au
moment de jouer (805.2.a). L'octroi se lit donc au calcul du Total Cost d'un Limited Play ou d'un
jeu depuis la Champion Zone, la trash, la Facedown Zone ou le deck — toute origine sauf une main.
`GrantableKeywords` refuse `accelerate` parce qu'il est un `AdditionalCostKeyword` ; le site est
celui qui propose déjà l'Accelerate imprimé, qui doit demander à `PermissionGrants` si un octroi
s'applique à l'origine du jeu. **⚖️ n°2** — un jeu « ignoring its cost » depuis la trash propose-t-il
l'Accelerate accordé ? **A**, oui : 356.1.b.3 le dit en toutes lettres (le coût additionnel optionnel
s'ajoute au-dessus d'un coût de base ignoré).

## Ce qui existe (fichiers)

- `DerivedAmountShape.php`, `Game/Effect/DerivedAmount.php`, `DerivedStat.php`, `ModifierInstruction.php` ;
- `TargetRequirement` (`colocated`, `atLocationOfStep`), `TargetExclusion.php`, `TargetController.php` ;
- `CostModifierShape.php`, `Game/Play/CostModifier.php`, `TurnLedger`, `#le-total-cost` ;
- `AdditionalCostShape.php`, `CardAdditionalCost.php`, `TriggerConditionShape.php`, `ConditionalInstruction.php` ;
- `ReplacementBodyShape.php`, `Game/Replacement/ReplacementChoices.php` (160), `RiftboundPredictChoice.php` ;
- `OptionalPlayShape.php`, `Game/Play/LimitedPlay.php`, `WeaponmasterEquip.php` (l'attache existante) ;
- `CostGatedInstruction.php`, `ActivationRecycle.php`, `ContinuousGrantShape.php` ;
- `Game/Layers/KeywordsResolver.php`, `GrantableKeywords.php`, `AdditionalCostKeyword.php`, `PermissionGrants.php`.

## Tranches

- **T1** — les montants : Against the Odds (n°1), Lucian (n°9), Battering Ram (n°3).
- **T2** — le coût payé et les cibles : Blast Corps Cadet (n°4), Piercing Light (n°6), Angle Shot
  (n°2, le handler `attach` / `detach`).
- **T3** — les jeux : Rell (n°7), Rumble (n°8), Rek'Sai (n°10, ⚖️ n°2), Void Hatchling (n°5, ⚖️ n°1).
- **T4 — la mesure** : couverture globale ET par Set ; Lux/Garen **identique** attendu (référence
  lue sur `main`) ; `Rumble Mecha Zero Battering Ram` / `Garen Proving Grounds` (quatre entrantes,
  référence 11-19 / 15 115 à la 159) et `Endless Riches Jinx` contre une paire au choix (Rek'Sai),
  30 parties, 0 gel ; `make db-e2e`, `make js-e2e`, indices.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent, ADR s'il y a un
  schéma.

## Sortie attendue

−10 textes SFD (13 impressions) : SFD 98 → 85, moins ce que les 161 → 163 auront fait entrer. Un
schéma possible (la question de Void Hatchling, si elle se stocke autrement que celle de la 160).
