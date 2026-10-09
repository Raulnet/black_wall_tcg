# Task 164 — SFD, rangs 1 à 29 : d'Against the Odds à Rek'Sai, Breacher

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 17 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

## Livrée

Worktree `agent-task-164`, commits `Task-164 T1` → `T5`, **opus-moteur**, 2026-09-29. **Huit textes sur dix
entrent (10 impressions sur 13), et dix impressions de plus en avance** : SFD refusées 95 → **79**, VEN 102 →
**98**, couverture 168 / 696 / 316 → **172 / 712 / 296** ([`#couverture-164`](#couverture-164)).

- **T1 — les montants.** `Against the Odds` : un `modifier` dont le X est un PRODUIT se lit par le lecteur des
  montants comptés (`RiftboundEffectCompiler` `#un-modificateur-compte`) ; « *there* » borne la population à la
  Location de la CIBLE (`DerivedAmountShape` `#la-ou-est-la-cible`, un `atLocationOfStep` sur un compte, relu à
  l'exécution) ; le nombre est retenu à l'application (477.3.b). La liaison que la grammaire pose sur « *a
  battlefield* » de la cible est lue comme un lieu absent (355.10.b, `isABareBattlefieldBinding()`). `Lucian,
  Gunslinger` : `DerivedAmount` `#la-valeur-dun-mot-clef` et `UnitMight::keywordValueOf()` — la somme de la 807.2
  écrite pour X (`[Assault]`, `[Shield]`, `[Deflect]`), `deflectValueOf()` en délègue (`LayersResolver`
  `#la-valeur-dun-mot-clef`). `Battering Ram` : `CostModifier` `#un-compte-devenements` — le multiplicateur est un
  nombre de FAITS du tour lu au registre (`TurnLedger::countFor()`, `#compter-un-fait`), l'événement compté est un
  paramètre (`CostModifierShape` `#compter-des-faits` : `card_played` → `card_finalized` par la 419.4.b, `held`).
- **T2 — le coût payé et les cibles.** `Blast Corps Cadet` : « *if you paid the additional cost* » est RELEVÉ dans
  la Condition (383.2.a.1, `TriggerEventConditionShape` `#le-cout-paye`), lu sur le fait `card_played` à la
  détection ; la branche qui ciblait devient l'effet, ciblé à la mise sur la Chain. `Piercing Light` : « *other* »
  sur un SORT désigne la cible SŒUR (`OtherThanTheDesignatedShape` `#sur-un-sort`), et un `[Repeat]` décale
  l'exclusion dans sa moitié (820.2.a, `TargetRequirement` `#les-rangs-dune-seconde-execution`). `Angle Shot` :
  « *with the same controller* » (`TargetRequirement` `#le-meme-controleur`, la 355.16 posée par `boundRank()`) ;
  un `choice` niché dans la séquence de racine est le mode de l'effet entier (`NestedChoiceShape` `#distribuer`) ;
  `ExecutableEffect::Detach` et l'attache entre deux désignés (`EffectStep` `#entre-deux-designes`,
  `EffectExecutor` `#lier-deux-designes`), écrite une fois pour les tasks 165 → 171.
- **T3 — les jeux.** `Rell, Magnetic` : une carte désignée sans zone se cherche en main (419.1.a,
  `PlayEffectShape` `#la-main-par-defaut`), puis s'attache à la source par le handler de la T2. `Rek'Sai,
  Breacher` : `[Accelerate]` accordé hors de la main est une PERMISSION (`AccelerateGrantShape`
  `#un-mot-clef-qui-ne-sert-quau-jeu`, `GrantedPermission` `#accelerer-hors-de-la-main`), lue par
  `PlayPermissions::grantsAccelerate()` sur l'ORIGINE du jeu au site qui offre l'imprimé — Champion Zone, Trash,
  face cachée, item Pending d'un jeu en résolution (⚖️ n°2, option A : 356.1.b.3). `Rumble, Hotheaded` descend
  d'une couche (écart n°6), `Void Hatchling` garde son refus (écart n°7).
- **T4 — la mesure** ([`#couverture-164`](#couverture-164), [`#cpu-164`](#cpu-164), [`#gardes-164`](#gardes-164)).
- **T5 — la documentation.**

### Écarts au cadrage, nommés

1. **Numéro corrigé** : un TAG qui borne une cible se lit par la **133.8.a** (« *Tags … may be referenced by game
   rules and card effects* »), pas par la 150.2 (« *Equipment have effect text and a Might bonus* ») que le
   message du commit T2 cite — les docblocks disent 133.8.a. Tous les autres numéros du cadrage relus au
   `grep -nE "^NNN\."` : justes.
2. **« *Friendly units at a battlefield* » et le « *there* » de `Against the Odds`** : le cadrage lisait la
   Location de la cible par `atLocationOfStep` sur une CIBLE ; c'est un COMPTE qui la porte, sur le rang du pas
   lui-même (sa cible est à ce Battlefield). `Friendship` (UNL), l'autre `modifier:amount:binary`, descend sur
   `tag_coverage_count`, sans occupant.
3. **Le relèvement de la 383.2.a.1 reste BORNÉ aux conditions qui parlent du FAIT** (le Battlefield du fait,
   depuis la task-142 ; le coût payé, depuis celle-ci). `Sona, Harmonious` — l'exemple même de la 383.2.a.1 —
   garde `conditional:then:ready` : la généralisation à toute condition de tête changerait le moment où d'autres
   capacités sont lues, un chantier à part. `Nami, Headstrong` descend sur sa retardée
   (`delayed:applied:ready:determiner:self`).
4. **« *that Equipment* » sans identifiant** : la grammaire écrit `role: target_binding` NU pour l'Equipment
   d'`Angle Shot` (et pour son `controllerRef`) ; le compilateur lit la DERNIÈRE liaison posée (359.3.e.14,
   l'antécédent le plus proche). Un trou de grammaire lu, pas corrigé.
5. **Le « *other* » d'un sort est lu, ce que la task-132 refusait** (« *la deviner serait une supposition* ») : le
   cadrage le demande, et la forme est bornée — deux actions sœurs du même verbe, la première désignant sans
   liaison, sur un SORT seulement. `TwoShapesOfTargetingTest` est inversé plutôt que supprimé.
6. **`Rumble, Hotheaded` n'entre pas** : le recyclage d'une unité du Board comme coût de base se lit (416.1.c, la
   quatrième famille qui désigne, `EffectExecutor` `#recycler-du-board`), mais la remise égale à la Might de
   l'unité recyclée doit être NOTÉE avant son départ (808.1.d.3 par analogie) — ce qui demanderait de STOCKER un
   nombre sur la frame parquée du jeu en résolution, qui se recompile (`RiftboundPlayableCards`
   `#les-termes-dune-frame`), donc un schéma. Refus nommé `play:cost_reduction:stat_ref` (au lieu de
   `cost_gated:optional:recycle`). Lire la Might imprimée au Main Deck (711) donnerait un autre nombre dès
   qu'elle a été modifiée : écarté.
7. **⚖️ n°1 — `Void Hatchling` garde `replacement:reveal`** (la condition de l'option A n'est pas remplie) :
   `RiftboundPredictChoice` sert un pas `predict` de l'effet QUI RÉSOUT, pas un `reveal` d'un AUTRE effet, et le
   Replacement devrait s'insérer devant chacun des sites de révélation du Main Deck (un `reveal` de N, le dessus
   révélé d'une condition, un lot regardé puis révélé) sans que le pas rejoué repose la question — un drapeau
   stocké, donc un schéma, pour un Replacement hors mort qui n'a aucun producteur. Chantier nommé : les
   Replacements d'un événement autre que la mort (370, 371).
8. **Dix impressions entrent en avance**, chacune par une forme générique écrite ici : `Needlessly Large
   Yordle` (165, l'événement `held`), `Frostcoat Cub` (166) et `Zaun Punk` (169) par le coût payé relevé,
   `Bubble Bot` (un TAG borne une cible sans type : « *another friendly Mech* ») et `Danger Zone` (« *your Mechs* »),
   `Veiled Temple` (171, `detach`), et trois textes de VEN — `Masa, Crashing Thunder` et `Zed, From the Shadows`
   ×3 — par le coût payé relevé. `Akshan` (167) et `Bard` (166) butent avant (`move:to:base:owner:controller`,
   `additional_cost:optional:exhaust`). `Gust Monk` (VEN) descend sur `cost_gated:banish`.
9. **Le témoin du cascade change encore de titulaire** : `Bubble Bot` ENTRE, `Fate Weaver` (UNL,
   `reveal:filter:statComparisons:energy_cost`) tient le rôle dans `RiftboundPlayableCardsTest` et
   `GameSessionUnplayableHandTest` ; l'exemple « sans handler » passe de `detach` à `disempower`.
10. **Les listes du cadrage ne sont plus celles des decks** : `Rumble Mecha Zero Battering Ram` ne porte ni `Battering
    Ram` ni `Against the Odds` (sa liste suivie : `Angle Shot` ×3, `Danger Zone` ×3, `Rumble, Hotheaded` ×3). La
    paire mesure donc `Danger Zone` (entrée en avance), et `Angle Shot` n'y est jamais offerte — le deck n'a aucun
    Equipment.
11. **Le CPU ne déclare jamais `[Accelerate]`** (0 déclaration sur 90 parties, imprimé ou accordé) : l'offre est
    écrite et testée (`SpiritforgedRanksOneToTwentyNineTest`), la politique qui la prendrait est une décision
    (ADR 0065), hors périmètre. `Rek'Sai` est jouée 60 fois dans les 30 parties d'`Endless Riches Jinx`.
12. **Aucun schéma, aucun ADR** : tout ce qui est écrit se recompile (état 1.68 inchangé, dernier ADR 0099).

## Mesures

<a id="releve-164"></a>
### Le relevé d'entrée — `main` `423f66d7`, avant toute ligne de code

Couverture 168 / 696 / 316 ; refusées OGN 0 / OGS 0 / SFD 95 / UNL 119 / VEN 102. Les dix textes du cadrage sont
TOUS encore refusés, chacun sous le refus de la table du cadrage (aucun n'est entré par les tasks 161 → 163). La
sortie attendue « SFD 98 → 85 » part donc de **95** (les 161 → 163 en ont fait entrer trois).

<a id="couverture-164"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`main` `423f66d7`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 168 / 696 / 316 | **172 / 712 / 296** |
| OGN (avec effet · sans effet · refusées) | 84 · 269 · 0 | 84 · 269 · 0 |
| OGS | 9 · 15 · 0 | 9 · 15 · 0 |
| SFD | 29 · 163 · 95 | **33 · 175 · 79** |
| UNL | 25 · 144 · 119 | 25 · 144 · 119 |
| VEN | 21 · 105 · 102 | **21 · 109 · 98** |

Comparaison carte à carte des deux `var/set-coverage.json` — **25 cartes changent**, et toutes sont nommées :

| Verdict | Cartes |
|---|---|
| entrent — la task (10 impressions) | `Against the Odds`, `Angle Shot`, `Battering Ram`, `Blast Corps Cadet`, `Piercing Light`, `Rell, Magnetic`, `Lucian, Gunslinger` ×2, `Rek'Sai, Breacher` ×2 |
| entrent — en avance (10 impressions) | SFD : `Needlessly Large Yordle`, `Frostcoat Cub`, `Zaun Punk`, `Bubble Bot`, `Danger Zone`, `Veiled Temple` ; VEN : `Masa, Crashing Thunder`, `Zed, From the Shadows` ×3 |
| descendent d'une couche (5) | `Rumble, Hotheaded` ×2 (`cost_gated:optional:recycle` → `play:cost_reduction:stat_ref`), `Friendship` (→ `modifier:amount:binary:right:tag_coverage_count`), `Gust Monk` (→ `cost_gated:banish`), `Nami, Headstrong` (→ `delayed:applied:ready:determiner:self`) |
| restent | `Void Hatchling` (`replacement:reveal`, ⚖️ n°1) |

<a id="cpu-164"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

Le « avant » est **rejoué** sur le code de `main` dans ce worktree, avant la première ligne de code (`var/t164-measure.sh
before`, puis `after`). Les jeux se comptent dans `session_decisions` (`play:` acceptés).

| Paire | avant (score / pas / gels) | après (score / pas / gels) | cartes de la task jouées après (fois / parties) | graines qui changent de longueur |
|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 / 0 | **12-18 / 21 614 / 0** — identique, graine par graine | aucune | 0 |
| `Rumble Mecha Zero Battering Ram` / `Garen Proving Grounds` | 9-21 / 15 675 / 0 | **8-22 / 15 922 / 0** | `Danger Zone` (SFD, en avance) 44 / 27 | 6 (9, 14, 16, 19, 22, 25) |
| `Endless Riches Jinx` / `Garen Proving Grounds` | 0-30 / 18 766 / 0 | **3-27 / 18 773 / 0** | `Rek'Sai, Breacher` 60 / 30 | 10 (4, 5, 6, 9, 10, 15, 20, 21, 25, 28) |

**Chaque déplacement a sa carte.** Lux/Garen ne porte aucune carte touchée : identique à l'unité près, comme le
cadrage l'attendait. Dans `Rumble Mecha Zero Battering Ram`, la seule carte de la liste qui entre est `Danger Zone`
(« *Give your Mechs +1 [M] this turn* », un TAG qui borne l'ensemble) : les six graines qui bougent sont toutes des
parties où elle a été jouée — `Angle Shot` n'est jamais offerte (aucun Equipment dans la liste), `Rumble,
Hotheaded` reste refusée, `Battering Ram` et `Against the Odds` ne sont pas dans la liste suivie (écart n°10).
Dans `Endless Riches Jinx`, `Rek'Sai, Breacher` — jamais offerte avant — est jouée dans les 30 parties, et le deck
gagne ses trois premières parties contre Garen ; son `[Accelerate]` accordé n'est jamais déclaré (écart n°11), c'est
donc l'unité (3 Energy, `[Assault]`) qui joue. **0 gel sur 180 parties** (90 avant, 90 après ; 30/30 terminées
partout, aucune sans gagnant).

**La référence Lux/Garen du plan reste 12-18 / 21 614.**

<a id="gardes-164"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 881 tests, OK** (3 notices PHPUnit préexistantes) — 3 871 à l'entrée, +10 : `SpiritforgedRanksOneToTwentyNineTest` (11), `TwoShapesOfTargetingTest` inversé (±0), `PlayEffectShapeTest` (−1, `Rell` sort du fournisseur des refusées). Assertions 61 238 → 61 111 : les boucles sur les cartes REFUSÉES du corpus en parcourent vingt de moins |
| `make test-suites-check` | vert (3 881 = somme des suites) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make db-e2e` + `make js-e2e` | **68 passed** (10,4 min) — aucune spec ne touche aux dix cartes |
| `make docs-check` / `make rules-check` / `make moteur-check GAME=riftbound` / `make check-anchors` | verts ; 1 792 ancres, 0 cassée |

Rejouer la mesure : `sh var/t164-measure.sh after` depuis ce worktree (les trois paires, base jetable
`black_wall_tcg_measure`, script non suivi) ; `docker compose exec -T php php var/set-coverage.php` (la couverture
par Set, carte à carte).

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md` — `#un-modificateur-compte`, `#la-valeur-dun-mot-clef`
  (neuves) ;
- `…/moteur/15-rune-pool-et-total-cost.md` — `#une-remise-par-fait-du-tour` (neuve) ;
- `…/moteur/17-sujet-des-declenchements.md` — `#le-cout-paye-est-dans-la-condition` (neuve) ;
- `…/moteur/10-ciblage.md` — `#another-sur-un-sort`, `#le-meme-controleur`, `#un-tag-sans-type` (neuves) ; le
  paragraphe « *Ce qui reste refusé* » de l'exclusion réécrit au présent ;
- `…/moteur/05-destinations-modes-et-retrait.md` — `#un-choix-niche`, `#attacher-entre-deux-designes` (neuves) ;
- `…/moteur/19-play-en-resolution.md` — `#la-main-par-defaut` (neuve) ; `play:from:unrecorded` sans occupant ;
- `…/moteur/13-permissions.md` — `#accelerer-hors-de-la-main` (neuve) ;
- `…/moteur/14-couts-additionnels.md` — `#recycler-une-unite-en-cout` (neuve, le refus de `Rumble` y est nommé) ;
- `…/moteur/07-etat-dentree-replacement-retardees.md` — `#le-replacement-dun-reveal` (neuve, l'écart du ⚖️ n°1) ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md` et `docs/rules-citations.md` régénérés ;
- `src/Plugin/Riftbound/.agent/plateau.md` — **rien** : aucune forme nouvelle à l'écran (le mode d'`Angle Shot` est la
  question de mode existante, l'`[Accelerate]` accordé la forme déclarée existante) ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
