# Task 30 — Attach, Equipment et Might Bonus (434, 716-719, 137, 150.2, 818)

**Cadrée d'avance le 2026-08-25, sur `main` à `54ffb97`.** Moteur, **trois tranches**, un schéma
(l'attache — voir ci-dessous ce qui existe déjà), un champ de projection (`attachments`), zéro CSS
tant que le thème ne dessine pas un gear attaché (remontée au design). Septième des huit suites,
après la task-29 parce que `[Equip]` (818) est une **capacité activée** du gear. C'est le chantier
que la confrontation Azir a ouvert (`.agent/plan-de-deck.md`, ⚖️ resté ouvert depuis le 2026-08-17).

## Le fait

```
150.2.  An Equipment is a Gear with Effect Text and a Might Bonus.
150.3.  Equipment can have the Equip or Quick-Draw keywords (818, 819).
137.3.  The Might Bonus modulates the Might of the Top-Most Card while attached (137.3.a) ; ignored
        on an object without Might (137.3.b).
718.2.  Attached: its Rules Text is inactive.
718.3.  Its Effect Text abilities are added to the Top-Most Card.
718.4.  Its Might Bonus applies to the Top-Most Card.
719.3.  Top-Most and attached cards are at the same Location (719.3.a : a Move carries them).
719.5.  Leaving the Board detaches.
434.    Attach is a Limited Action (434.2 ; 434.2.a : by a game effect).
818.    Equip.
```
*(À citer mot pour mot au démarrage.)*

Mesuré à la task-20 : **40 Equipment** au corpus, **15 decks sur 36**, et sur le deck Azir la seule
chaîne `event:move_completed` passe par `Eye of the Herald` (« *When I move, play a Recruit
token* »), écouteur en **Effect Text**.

## Références

- Task-20 : `effectTextAbilities` et `mightBonus` dans l'artefact (schéma CardAst 2.151) et
  l'entité ; `document/deck-analyse/limits.md#derivation-contre-guide-azir-task20` (les deux ⚖️
  ouverts : le `nominal` douteux de `ChainLink`, le bout garanti).
- `Game/CardInstance.php` — **`$attachedToInstanceId` EXISTE DÉJÀ** (constructeur, `attachTo()`,
  `attachedToInstanceId()`, sérialisé) : la tranche 1 est plus petite que le plan ne le croyait.
  À vérifier au démarrage : qui l'écrit (probablement personne), et s'il est dans le schéma.
- `Game/Layers/LayersResolver.php` — `buffIncrease()` est le précédent d'une **source lue sur
  l'objet** ; `#snapshotting`.
- `Game/Trigger/UnemittedEvent.php` `Attach` (cas 1, ×3 écoutantes).
- `RiftboundTriggerDetector` — l'écoute par zone ; `#ou`.
- `.agent/plan-de-deck.md` (Azir), `.agent/plateau.md#unite-blessee` (la remontée au design).

## Spécification

### Tranche 1 — l'état et le Might Bonus

1. `Boardgame` sait le Top-Most d'un objet et ses attachés (`attachedToInstanceId` relu) ; la
   719.3.a (un Move emporte les attachés) ; la 719.5 dans `moveTo()` (à côté des dégâts et du Buff :
   quitter le Board détache — et détache **ce qui était attaché à lui**).
2. Le Might Bonus comme **source de l'Arithmetic** lue sur l'objet (⚖️ n°1), 137.3.b (ignoré sans
   Might), point fixe de la 476 tel quel.
3. `projection.battlefields[].units[].attachments` : les gears attachés, **décrits** (la forme de
   la 7a). Servi aux deux sièges (Board, 107.1.d).
4. Scénario task-08 déclaratif : un +3 attaché, la Might monte ; l'unité meurt, le gear reste sur
   le Board détaché (719.5) ; un Move emporte le gear.

### Tranche 2 — le geste

Le handler `attach` (434) et son émetteur `attached` **dans le même commit** ; `[Equip]` (818) lu
comme une capacité activée du gear (coût, moment, cible « *a friendly unit* ») via le Process de la
task-29. Le compilateur cesse de refuser les Equipment dont l'Effect Text est vide ou compilable.
Les trois écoutantes d'`attach` retournent au refus ou entrent — nommées.

### Tranche 3 — l'Effect Text actif

Les `effectTextAbilities` deviennent des écouteurs **sous condition d'attachement** (718.3),
« *I* » désignant le porteur (136.2.d) : le détecteur lit la source **et** son Top-Most.
`Eye of the Herald` demande en plus `create_token` (×14, `unsupported_node`) — nommé, pas promis.
La mesure de lien de l'étape 14.1 (`ChainLink`) relue avec « *I* = porteur » : le `nominal(2/2)`
d'Azir devient `practical`, ce qui rouvre son playbook — et ferme le ⚖️ du 2026-08-17.

## Décisions ⚖️

### ⚖️ n°1 — le Might Bonus : une couche, un effet, ou une source ?

Il n'est ni un mot-clef (477.2) ni un effet à durée (477.3) : il vaut tant que l'attache tient
(137.3.a), comme un Buff tant que le compteur est posé. **Recommandation : une source de
l'Arithmetic lue sur l'objet** (les attachés du Top-Most, leur `mightBonus` du corpus), à côté du
Buff. L'alternative — un `ActiveEffect` posé à l'attache et retiré au détachement — écrirait deux
fois la même vérité (l'attache **et** l'effet), le défaut que la 1.16 refusait.

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°2 — un Equipment posé et jamais attaché

Il entre sur le Board comme Gear (359.2.c) et ne vaut rien tant qu'il n'est pas attaché. L'offrir à
la pose même sans cible d'attache possible ? **Recommandation : l'offrir** — c'est la règle (la
355.8 ne s'applique pas, rien ne cible à la pose), et le moteur offre déjà des unités sans capacité.

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°3 — le rendu d'un gear attaché

Rien dans le thème. La donnée est servie (`attachments`) ; le pixel est une **remontée au design**,
à la suite de `#unite-blessee` (blessée, renforcée, buffée — et maintenant équipée). Confirmer
qu'aucune ligne de CSS n'est écrite dans cette task.

**Tranché (Raulnet, 2026-08-25) : A — zéro CSS.**

## Mesure de fin

40 Equipment changent de motif ou entrent (nommés), `riftbound:deck:interactions` sur Azir,
`riftbound:playbook:derive --deck=azir…` produit un playbook ou refuse sous un motif **différent**
de `practically_inert`, une paire CPU vs CPU choisie **pour** un deck à Equipment, Lux/Garen
remesurée à chaque tranche.

## Hors périmètre — nommé

`create_token` (×14), `[Quick-Draw]` (819), `[Weaponmaster]` (725, 821), le rendu (⚖️ n°3), la
correction de `ChainLink` **avant** la tranche 3 (elle déplacerait la mesure de lien de tout le
corpus dans un commit qui fait autre chose).
