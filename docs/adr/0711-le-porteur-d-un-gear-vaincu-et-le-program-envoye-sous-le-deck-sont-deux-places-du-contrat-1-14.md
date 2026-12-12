# ADR 0711 — Le porteur d'un Gear vaincu et le Program envoyé sous le deck sont deux places du contrat 1.14

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : cadrage de la fiche cyberpunk E8/2.23.5 (« *si le contrat monte : une version, un ADR, la table de `.agent/database.md`, la relecture de la version d'avant testée, et seulement si rien ne redérive ce qui est stocké* ») — rédigé par l'agent d'implémentation
**Task** : `docs/tasks/cyberpunk/E8-moteur/2.23.5-la-destination-d-un-program-et-la-memoire-d-un-gear.md`

## Contexte

Deux lignes du corpus demandent à l'état de garder une chose qu'il ne gardait pas.

The Relic (« *{Defeated} Play another Unit with cost 9 or less from your trash for free. Then, bottom-deck this Unit.* ») parle de l'Unit qui la portait. Quand cette Unit est vaincue, le Gear va au trash avec elle et n'est plus équipé (11.6.3, 4.12.1). Une fois l'effet en attente, plus rien dans l'état ne dit quelle Unit le portait. Le moteur ne peut pas le redériver.

Lizzy Wizzy et Alt Cunningham impriment « *Bottom-deck it after you play it* » (11.15.3). Le Program joué n'est dans aucune zone tant que ses effets se résolvent (4.14.2). Il ne va pas au trash (FAQ A160) : il part sous le deck de son propriétaire quand son dernier effet finit. L'instruction se résout avant les effets du Program, donc l'état doit retenir quel Program part sous le deck.

## Décision

- Le porteur d'un Gear au moment où son {Defeated} se déclenche est lié à l'effet en attente, à la place du mot-clef déclencheur (`triggers.N`). `this Unit` d'une ligne héritée (4.11.3) lit ce porteur quand le Gear n'est plus équipé.
- « *Bottom-deck it after you play it* » écrit un effet à durée `this_turn` qui nomme le Program tenu, à la place de l'instruction. Quand le dernier effet du Program finit, cet effet est retiré et le Program part face cachée sous le deck de son propriétaire, au lieu du trash. Un Program dont aucune ligne ne s'est résolue est déjà au trash : il part sous le deck aussitôt, sans effet écrit.
- Un effet à durée ne retire pas une carte tenue par un effet en attente ou en résolution (`HeldCards`), comme il retire une carte sortie du champ.
- Le contrat d'état monte à 1.14 sans ajouter de clef. Un payload 1.13 se relit tel quel. Il lève s'il porte une liaison à `triggers.N` ou un effet à durée qui nomme une carte qu'aucune zone ne tient.

## Conséquences

- The Relic rejoue une autre Unit du trash, jamais le porteur, puis met le porteur sous le deck. Le Gear reste au trash (FAQ A265).
- Le Program joué par Lizzy Wizzy ou Alt Cunningham finit sous le deck, que ses effets se résolvent ou non.
- Les trois parties de fixture Cyberpunk sont réenregistrées. Seule leur version de contrat change.

## Corps

Le livrable de la fiche :

> « **le lien `after` d'un Program mis sous le deck** (`11.15.3`) : le Program joué par Lizzy Wizzy ou par Alt Cunningham part sous le deck quand ses effets sont finis, jamais au trash (FAQ A160) » ; « **la mémoire d'un Gear** : The Relic sait quelle Unit le portait quand son {Defeated} se déclenche (FAQ A265) ».

## Origine

La fiche E8/2.23.5, cadrée par Fable.
