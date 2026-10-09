# Task 167 — SFD, rangs 88 à 122 : de Renata Glasc, Mastermind à Called Shot

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 30 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-29 (plan 27, quatrième task)**, part au merge de la 166. Règles du plan 27
inchangées (ordre de collection, code générique, numéros relus dans le texte, relevé d'entrée à
refaire au lancement). Attendus **déjà écrits** : le handler `attach` / `detach` (164), l'émetteur
« attach an Equipment to me » (165, Aphelios), la condition « if you paid the additional cost » (164).

## Le fait — RELEVÉ (main `b7257b75`, SFD 98 impressions / 77 textes)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Renata Glasc, Mastermind (×2) | 088 | `unsupported_ability` | `static:permission:duration:while_condition` | Lux Infinite 1, Lux Infinite Combo |
| The Zero Drive | 090 | `unsupported_ability` | `activated_cost:banish` | Rumble Mecha Zero |
| Jaull-Fish | 103 | `unsupported_ability` | `static:cost_modifier:filter:namedConditions` | Fiora Champion |
| Strike Down | 107 | `targeting_effect` | `choose:filter:namedConditions:is_attached` | Fiora Champion |
| Akshan, Mischievous | 109 | `unsupported_effect` | `move:to:base:owner:controller` | Ambessa Fox And Wolf |
| Kato the Arm | 112 | `unsupported_node` | `modifier:operation:become_copy_of` | — |
| Ancient Henge | 117 | `unsupported_node` | `cost_gated:sequence:resource` | — |
| Jax, Unrelenting (×2) | 119 | `unsupported_trigger_restriction` | `participant` | — |
| Sivir, Ambitious (×2) | 120 | `unsupported_node` | `optional:deal_damage` | — |
| Called Shot | 122 | `unsupported_field` | `draw.target` | — |

Dix textes, treize impressions.

## 1. Renata Glasc, Mastermind — « *[1][G]: Draw 1. — [4][G][G][G][G], [E]: Score 1 point. — Use my abilities only while I'm at a battlefield* » (377.2.b, 364.3.a, 468, 471.1)

Deux activées et une **condition d'usage** qui porte sur les deux (377.2.b, l'exemple d'Ultrasoft
Poro). La grammaire l'écrit en permission passive à durée `while_condition` ; c'est une restriction
d'activation lue sur le lieu de la source, que `ActivationRestriction` sait déjà pour une capacité —
ici elle est écrite **une fois** pour toutes les capacités de la carte. « Score 1 point » : c'est un
Score (468), donc les interdictions de Tianna (166) s'y appliquent — à vérifier au texte de 471.1
(points « from sources that are not Conquer »), pas à supposer.

## 2. The Zero Drive — « *[3][G], Banish this: Play all units banished with this, ignoring their costs* » ; Effect Text « *[Deathknell] — Banish me* » (427.3, 427.3.a, 718.3, 808.1.c, 419.3, 356.1.b.1, 108.6)

Un Equipment dont l'Effect Text donne au porteur « quand je meurs, bannis-moi » (718.3 : appendu au
Top-Most, 136.2.d : « me » est le porteur dans ce texte), et dont l'activée se paie en se
**bannissant** lui-même puis joue **toutes** les unités « banished with this » — la mémoire de la
427.3 : les cartes bannies **par ce même objet** (427.3.a : pas par un autre exemplaire du même
nom). **⚖️ n°1** — où vit cette mémoire : **A**, une provenance sur la carte bannie (`banishedBy:
instanceId`), schéma + ADR, relue par tout effet « banished with this » ; B, refus nommé. **A** — la
427.3 est générale et d'autres Sets la citent. Le coût « Banish this » est un composant
d'`ActivationCost` (la forme de `ActivationKill` sur la source).

## 3. Jaull-Fish — « *I cost [2] less for each of your [Mighty] units* » (356.4.a, 708, 710, 366.2.a)

Une remise comptée sur les unités **Mighty** du contrôleur (708 : Might ≥ 5, Might **courante** sur
le Board, 710). `CostModifierShape` compte des objets filtrés ; le filtre `is_mighty`
(`namedConditions`) n'est pas accepté dans ce contexte alors que la condition existe ailleurs
(task-25). `[Accelerate]` écrit.

## 4. Strike Down — « *Choose an equipped friendly unit. It deals damage equal to its Might to an enemy unit. Then detach an Equipment from it* » (818.3, 417.6.b.3, 435, 435.3)

Deux cibles (l'unité équipée amie, l'unité ennemie). Filtre `is_attached` côté Top-Most : l'état
**Equipped** (818.3.b : au moins un attaché qui est un Equipment). La source des dégâts est
l'**unité** (417.6.b.3), pas le sort — `DamageSource` le porte (Challenge). Puis un `detach` d'un
Equipment **au choix** parmi ceux de l'unité (435.3 : choisi à la résolution ; si elle n'en a plus,
435.1.a.1, rien).

## 5. Akshan, Mischievous — « *When you play me, if you paid the additional cost, move an enemy gear to your base. You control it until I leave the board. If it's an Equipment, attach it to me* » (191.3, 718.5.e, 718.5.f, 446.1, 477.1.a, 390.5.b, 434)

Trois instructions après la condition de la 164. Un **Move** d'un gear ennemi vers la Base du
lanceur (`move:to:base:owner:controller`, le refus : « your base », pas celle du propriétaire).
Un **changement de contrôle** borné par la présence de la source sur le Board (390.5.b, une Delayed
Linked Ability ; 477.1.a : le Contrôleur est un trait de la couche 1, écrite depuis la 149). Puis
l'attache conditionnelle. **⚖️ n°2** — la durée « until I leave the board » : **A**, une
`EffectDuration` de plus liée à une instance source, schéma si `ActiveEffect` ne porte pas déjà la
source ; B, refus. **A**. `[Weaponmaster]` écrit ; coût additionnel `[B][B]` de la 143.

## 6. Kato the Arm — « *When I move to a battlefield, give a friendly unit my keywords and +[M] equal to my Might this turn* » (477.2.a, 477.3.b, 801.3.a, 710)

La grammaire lit `become_copy_of` : c'est faux, ce n'est **pas** une copie (477.1.b). Ce sont deux
effets : un octroi des **mots-clefs** de la source (couche 2, 477.2.a), et un `modifier` de Might
égal à la Might courante de la source (couche 3, mémorisé à l'application, 477.3.b). Les mots-clefs
sont ceux que la source **a** à la résolution (imprimés et accordés) ; ceux à valeur gardent leur
valeur. Corriger la grammaire d'abord, puis servir par `grant_keyword` multiple et `DerivedStat`.
`[Deflect]` écrit.

## 7. Ancient Henge — « *[E]: [Reaction] — Pay any amount of Energy to [Add] that much [A]* » (204.3.b, 429.2, 429.3, 429.3.a, 355.13)

L'exemple même de la 204.3.b : un coût **dans l'instruction**, payé à la résolution, de montant
libre, dont l'effet ajoute autant de Power universelle. Une activée d'Add avec `[Reaction]` : elle
s'active pendant un paiement (429.3) et se résout aussitôt (429.3.a). Le refus
`cost_gated:sequence:resource` dit que le coût de résolution en **ressource à montant choisi**
n'est pas lu ; la forme est celle de Bullet Time (158, « Pay any amount of [A] »), à réutiliser. La
question posée au joueur est un entier entre 0 et l'Énergie disponible.

## 8. Jax, Unrelenting — « *When you attach an Equipment to me, you may pay [1] to draw 1* » (383.3.a, 383.3.b, 740.4.a.2, 434)

L'émetteur d'Aphelios (165). « you may pay [1] to draw 1 » en tête de l'effet : coût de base de la
déclenchée, payé à la finalisation (383.3.b). `[Weaponmaster]` écrit — et c'est lui qui déclenche
le plus souvent la capacité : vérifier que l'attache faite par Weaponmaster émet bien.

## 9. Sivir, Ambitious — « *When I conquer after an attack, if you assigned 5 or more excess damage to enemy units, you may deal that much to an enemy unit* » (383.4.c, 383.2.a.1, 465.2.c.3, 465.2.c.4, 383.3.a.3)

Un Conquer Effect à deux conditions : le Conquer suit une **attaque** (le conquérant avait la
désignation Attacker dans ce Combat), et le joueur a assigné **5 ou plus de dégâts en excès**. Le
règlement ne définit pas « excess damage » en toutes lettres : il est ce qui dépasse le létal
(465.2.c.4 — on ne peut dépasser le létal que s'il ne reste aucune unité à qui assigner). **⚖️
n°3** — **A**, l'excès est la somme, sur les unités ennemies, de (dégâts assignés − létal), notée à
l'assignation sur le registre du Combat ; B, refus nommé faute de définition. **A**, en écrivant
l'écart. « that much » : le montant noté. `[Deflect 2]` écrit.

## 10. Called Shot — « *Look at the top 2 cards of your Main Deck. Draw one and recycle the other* » (413, 416, 424.2.b, 820.1.d)

Un lot de deux cartes (`PoolSelection`, la 150) dont une est **piochée** et le reste recyclé.
« Look » n'est pas « Reveal » (424.2.b par analogie : l'information reste privée). Le refus
`draw.target` dit que `draw` ne sait pas prendre une carte **désignée** dans un lot : la forme de
Ornn, Blacksmith (« reveal a gear from among them and draw it »), sans le reveal. `[Action]`,
`[Repeat] [C]` écrits : deux exécutions, deux lots successifs.

## Ce qui existe (fichiers)

- `Game/Play/ActivationRestriction.php`, `RiftboundActivations.php`, `PassivePermission.php` ;
- `ActivationCost.php`, `ActivationKill.php`, `Game/Action/Banish`, `LimitedPlay.php` ;
- `CostModifierShape.php`, `MatchesFilterShape.php`, `SourceConditionShape.php` ;
- `DamageSource.php`, `TargetState.php`, le handler `detach` (164) ;
- `MoveZoneShape.php`, `Game/Layers/EffectDuration.php`, `ActiveEffect.php`, la couche Trait (149, ADR 0082) ;
- `Ast/Grammar/*` (« give … my keywords »), `GrantableKeywords.php`, `DerivedStat.php` ;
- `CostGatedInstruction.php`, `RiftboundResolutionCost.php`, `RiftboundActivatedAdds.php` ;
- `Game/Combat/*` (assignation), `TriggerEventConditionShape.php` ;
- `PoolSelection.php`, `PoolRest.php`, `PoolCandidates.php`.

## Tranches

- **T1** — Renata (n°1), Jaull-Fish (n°3), Called Shot (n°10), Ancient Henge (n°7).
- **T2** — l'équipement : Strike Down (n°4), Jax (n°8), Kato (n°6).
- **T3** — The Zero Drive (n°2, ⚖️ n°1), Akshan (n°5, ⚖️ n°2), Sivir (n°9, ⚖️ n°3).
- **T4 — la mesure** : couverture globale ET par Set ; **Lux Infinite 1 et Lux Infinite Combo
  portent Renata** : remesurer une paire avec l'une d'elles ; `Fiora Champion Deck` / `Garen
  Proving Grounds` (Jaull-Fish, Strike Down) ; Lux/Garen (Proving Grounds) identique attendu ; 30
  parties, 0 gel ; `make db-e2e`, `make js-e2e`, indices.
- **T5 — la documentation**.

## Sortie attendue

−10 textes SFD (13 impressions). Un schéma probable (la provenance d'un bannissement, ⚖️ n°1 ; la
durée liée à une source, ⚖️ n°2), un seul ADR pour la task si les deux montent ensemble.

## Livrée

Worktree `agent-task-167`, commits `Task-167 T1` → `T5`, **opus-moteur**, 2026-10-01. **Six textes sur dix entrent
(sept impressions sur treize) — dont un déjà entré au lancement** ; les quatre textes de la tranche 3 et le reliquat de
la 166 gardent un refus NOMMÉ : SFD refusées 58 → **52**, couverture 173 / 735 / 272 → **175 / 739 / 266**
([`#couverture-167`](#couverture-167)).

- **Au lancement** (`main` `7ad5d7eb`), `Jax, Unrelenting` ×2 était entré par la task-165 : constaté, et l'attache de
  son `[Weaponmaster]` crie bien vers sa déclenchée (`SpiritforgedRanksEightyEightToOneTwentyTwoTest`).
- **T1 — Renata, Jaull-Fish, Called Shot.** `Renata Glasc, Mastermind` ×2 : « *Use my abilities only while I'm at a
  battlefield* » n'est pas une passive mais la condition d'usage de ses deux activées (`UseMyAbilitiesShape`,
  `ActivationRestriction::AtABattlefield`, 377.2.b). `Jaull-Fish` : la remise compte « *your [Mighty] units* » par
  `DerivedAmountShape` (`CostModifierShape` `#compter-les-mighty`, 708, 710). `Called Shot` : la prise du lot regardé est
  une pioche de la carte désignée (`#piocher-dans-un-lot`, 413.1).
- **T2 — l'équipement.** `Strike Down` : la grammaire lit « *an equipped unit* » `is_equipped`
  (`TargetRequirement::$equipped`, 818.3), l'unité frappe de sa Might (417.6.b.3, déjà lu par `DerivedAmountShape`),
  puis un de SES Equipment est détaché (`#detacher-une-de-ses-armes`, 435). `Kato the Arm` : CardAst **2.167**,
  `grant_keywords_of` remplace `become_copy_of`/`keywords_only` (477.1.b contre 477.2.a), les deux moitiés visent la
  même unité, et chaque mot-clef que la source a à l'application devient un `grant_keyword`
  (`KeywordsResolver::grantableKeywordsOf()`) ; « *+[M] equal to my Might* » se lit par `DerivedAmountShape`.
- **T3 — rien n'entre** : `The Zero Drive`, `Akshan, Mischievous`, `Sivir, Ambitious` ×2 et `Bard, Mercurial` ×3
  gardent leur refus, tenu par un test (écarts n° 3 à 6).
- **T4 — la mesure** ([`#couverture-167`](#couverture-167), [`#cpu-167`](#cpu-167), [`#gardes-167`](#gardes-167)).
- **T5 — la documentation.** Aucun schéma d'état, aucun ADR : ce qui est posé est un `ActiveEffect` `grant_keyword`
  ordinaire, une condition d'usage recompilée et un drapeau de ciblage. Le CardAst monte à 2.167 (une opération).

### Écarts au cadrage, nommés

1. **Numéros** : tous relus au `grep -nE "^NNN\."`. La 471.1 lue au texte : « *Score 1 point* » de Renata est un Gain
   de la 194.1.c par une activée — la 469 ne connaît que deux Scores (Conquer, Hold) —, donc `Tianna Crownguard`
   (`PassivePermission::ScorePoints`, 166) ne l'interdit pas et la 471.1.a.1 l'exempte des restrictions du Final Point.
2. **`Ancient Henge` garde un refus, renommé** `cost_gated:sequence:resource` → `cost_gated:any_amount:add`
   (`#un-add-a-montant-choisi`) : la porte de `Bullet Time` est une question posée par un item de la Chain, or un
   `[Add]` activé résout dès sa finalisation, hors Chain et sans Priority (429.2, 429.2.a), et s'active pendant un
   paiement par le geste `add:` (429.3), qui ne pose aucune question. Le servir par la Chain contredirait la 429.2.a.
3. **`The Zero Drive` garde `activated_cost:banish`** — ⚖️ n°1 tranché en A, **non posé** : la provenance d'un
   bannissement (427.3, un champ d'état et son ADR), le coût « *Banish this* », le jeu de CHAQUE unité bannie par cet
   objet en ignorant ses coûts (une question de Location par unité) et le `[Deathknell]` de l'Effect Text qui bannit le
   porteur au nom du gear sont quatre chantiers ; aucun n'est écrit à moitié.
4. **`Akshan, Mischievous` garde `move:to:base:owner:controller`** — ⚖️ n°2 tranché en A, **non posé** : le Move d'un
   gear ENNEMI vers la Base du lanceur (`MoveZoneShape` ne dépose qu'à la Base du contrôleur de l'objet), le contrôle
   borné par la présence de la source (390.5.b, un champ d'état), et la grammaire range la condition « *if you paid
   the additional cost* » autour du seul Move alors qu'elle porte sur les trois instructions.
5. **`Sivir, Ambitious` ×2 garde `optional:deal_damage`** — ⚖️ n°3 tranché en A, **non posé** : l'excès (465.2.c.4)
   n'est noté nulle part à l'assignation, et la grammaire écrit « *that much* » `chosen_amount` au lieu du montant noté.
6. **`Bard, Mercurial` ×3 garde `move:to:battlefield:filter:is_open`** (reliquat de la 166) : une population
   « *any number of your units* » dans la branche d'un `conditional`, vers une case bornée par la 170.11.c.
7. **Deux défauts antérieurs, trouvés et corrigés** : `BoundObjectIsEquipped` (165) comparait le tag `'Equipment'`
   à l'`originId` `equipment` que `PrintedCharacteristics::tagsOf()` rend — « *If it's equipped* » d'`Azir` ne répondait
   jamais oui ; `LayersResolver::keywordValueOf()` ne sommait que les `[Deflect]` accordés, quel que soit le mot-clef
   demandé (un `[Assault]` accordé n'entrait pas dans « *equal to my [Assault]* », 164).
8. **Strike Down — l'Equipment détaché se désigne à l'étape 2**, pas à la résolution (435.3) : l'écart d'`Azir` et
   de `Rumble`.
9. **Kato — un mot-clef imprimé hors de `GrantableKeywords` ne serait pas transmis** : Kato n'imprime que `[Deflect]`,
   accordable (809.2). Zéro occupant.
10. **Descend d'une couche** : `Deathgrip` (SFD, `modifier:amount:stat_ref` → `targeting_effect excludes:self:on_spell`),
    parce qu'un montant `stat_ref` d'un `modifier` est désormais lu.
11. **Les listes du cadrage** : `Lux Infinite 1` porte Renata au SIDEBOARD — la paire mesurée est `Lux Infinite Combo`.
    Le CPU `deck_plan` ne lance jamais `Strike Down` (0 sur 30) ; aucune liste ne porte `Kato`, `Called Shot` ni
    `Ancient Henge` : leur chemin est tenu par le test de moteur.
12. **Écrans** : la pioche du lot de `Called Shot` est servie sous la forme existante du choix dans un lot
    (`plateau.md#piocher-dans-un-lot-au-navigateur`, zéro ligne de JS).

## Mesures

<a id="releve-167"></a>
### Le relevé d'entrée — `main` `7ad5d7eb`, avant toute ligne de code

Couverture 173 / 735 / 272 ; refusées OGN 0 / OGS 0 / SFD 58 / UNL 117 / VEN 97. `Jax, Unrelenting` ×2 exécutable ;
les neuf autres textes et `Bard, Mercurial` ×3 sous le refus que le lancement nommait. 3 995 tests PHP.

<a id="couverture-167"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`main` `7ad5d7eb`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 173 / 735 / 272 | **175 / 739 / 266** |
| OGN (avec effet · sans effet · refusées) | 84 · 269 · 0 | 84 · 269 · 0 |
| OGS | 9 · 15 · 0 | 9 · 15 · 0 |
| SFD | 34 · 195 · 58 | **36 · 199 · 52** |
| UNL | 25 · 146 · 117 | 25 · 146 · 117 |
| VEN | 21 · 110 · 97 | 21 · 110 · 97 |

Comparaison carte à carte des deux `var/set-coverage.json` — **8 cartes changent**, toutes nommées :

| Verdict | Cartes |
|---|---|
| entrent (6 impressions) | `Renata Glasc, Mastermind` ×2, `Jaull-Fish`, `Called Shot`, `Strike Down`, `Kato the Arm` |
| change de nom de refus | `Ancient Henge` (`cost_gated:sequence:resource` → `cost_gated:any_amount:add`) |
| descend d'une couche | `Deathgrip` (`modifier:amount:stat_ref` → `excludes:self:on_spell`) |
| gardent leur refus | `The Zero Drive`, `Akshan, Mischievous`, `Sivir, Ambitious` ×2, `Bard, Mercurial` ×3 |

**CardAst** : 2 artefacts sur 1 180 changent (`sfd-107-221`, `sfd-112-221`), aucune renumérotation ; `make ast-report`
identique.

<a id="cpu-167"></a>
### Les paires CPU — `riftbound:game:measure --no-debug`, `deck_plan`, 30 parties, graines 1..30

Le « avant » est **rejoué** sur le code de `main` `7ad5d7eb` dans ce worktree. Les jeux et les activations se comptent
dans `session_decisions` (`play:` / `activate:` acceptés).

| Paire | avant (score / pas / gels) | après (score / pas / gels) | cartes de la task après (fois / parties) |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 / 0 | **12-18 / 21 614 / 0** — identique | aucune |
| `Lux Infinite Combo` / `Garen Proving Grounds` | 0-30 / 21 406 / 0 | **0-30 / 21 480 / 0** | `Renata` jouée 29 / 29, activée 1 / 1 |
| `Fiora Champion Deck` / `Garen Proving Grounds` | 10-20 / 17 536 / 0 | **8-22 / 17 607 / 0** | `Jaull-Fish` 6 / 6, `Strike Down` 0 |

**Chaque déplacement a sa carte.** Lux/Garen ne joue aucune carte que la task ouvre : identique à l'unité près. Dans
`Lux Infinite Combo`, `Renata` — refusée avant, **jouée 29 fois** après — n'est activée qu'une fois, à un Battlefield
(377.2.b). Avant, aucune décision `play:` ne la nomme, et trois activations sont pourtant relevées dans une partie :
le chemin qui l'a posée sur le Board n'est pas identifié ici — nommé, non creusé (hors périmètre). Dans `Fiora Champion Deck`,
`Jaull-Fish` entre six fois ; `Strike Down` n'est jamais lancé par `deck_plan`. **0 gel sur 180 parties** (30/30
terminées partout).

**La référence Lux/Garen du plan reste 12-18 / 21 614.** `Lux Infinite Combo`/Garen devient 0-30 / 21 480,
`Fiora Champion Deck`/Garen 8-22 / 17 607.

<a id="gardes-167"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 004 tests, OK** (3 notices PHPUnit préexistantes) — 3 995 à l'entrée, +9 : `SpiritforgedRanksEightyEightToOneTwentyTwoTest` |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make js-check` / `make js-test` | verts (287 tests) ; aucun JS touché |
| `make ast-report` | identique : 2 artefacts changent |
| `make test-suites-check` | vert (4 004 = somme des suites) |
| `make db-e2e` + `make js-e2e` | **98 passed** (13,5 min) — aucune spec ne touche aux cartes de la task |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make adr-index` | verts ; 0 ancre cassée ; index des ADR sans diff |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |

Rejouer la mesure : `riftbound:game:measure --no-debug --deck1=… --deck2=… --runs=30` sur la base de dev (`make db`,
puis `cache:clear --no-debug`), `docker compose exec -T php php var/set-coverage.php` (la couverture par Set).

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md` — `#toutes-mes-capacites` (neuve) ;
- `…/moteur/15-rune-pool-et-total-cost.md` — `#compter-les-mighty` (neuve) ;
- `…/moteur/03-fenetres-continuations-et-regards.md` — `#piocher-dans-un-lot` (neuve) ;
- `…/moteur/10-ciblage.md` — `#equipee` (neuve) ;
- `…/moteur/05-destinations-modes-et-retrait.md` — `#detacher-une-de-ses-armes` (neuve) ;
- `…/moteur/13-permissions.md` — `#mes-mots-clefs` (neuve) ;
- `…/moteur/04-cout-en-resolution.md` — `#un-add-a-montant-choisi` (neuve) ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#piocher-dans-un-lot-au-navigateur` (neuve, consignée, zéro JS) ;
- `src/Plugin/Riftbound/.agent/database.md` : **rien** — aucun schéma d'état ne monte (1.71) ; CardAst 2.167 ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md` et `docs/rules-citations.md` régénérés ;
- `.agent/*.md` racine (`@`-importés) : **rien**.

