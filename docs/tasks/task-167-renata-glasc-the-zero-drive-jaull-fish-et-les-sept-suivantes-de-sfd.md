# Task 167 — SFD, rangs 88 à 122 : de Renata Glasc, Mastermind à Called Shot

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
