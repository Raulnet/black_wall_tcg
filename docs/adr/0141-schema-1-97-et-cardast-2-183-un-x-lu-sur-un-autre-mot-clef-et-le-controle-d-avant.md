# ADR 0141 — Schéma 1.97 et CardAst 2.183 — un X lu sur un autre mot-clef, et le contrôle d'avant un Conquer

**Date** : 2026-10-10
**Statut** : acceptée
**Décideur** : la task-214 (plan 32, la cinquième), sans ⚖️ ouvert — le cadrage annonçait « *un numéro (1.97), un ADR
(0141) ; CardAst 2.183 si la grammaire gagne une forme* », chaque carte suivant une règle lue (numérotation RUP5).
**Task** : `docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md`

## Contexte

```
479.3.b.  Effects for this layer can be identified by the phrase "become(s)," "give," "lose(s)," "have," "has,"
          "is," or "are" in the text.
814.1.b.2. The X is referred to as the Shield Value.
814.2.    If a Unit has Shield, or has been granted Shield, and is granted Shield by an additional source, the
          Shield Value of all granted Shield keywords is summed.
170.11.b. Battlefields can be "uncontrolled." This means no player controls them.
355.3.    For Spells and Abilities with a bulleted list of modes to choose from, make the appropriate choices now.
```

`Pride of Nazumah` (rad-147-167, rad-172-167) accorde « *"I have [Assault] equal to my [Shield]"* » pour le tour : le X
de l'`[Assault]` accordé n'est pas un nombre imprimé mais la Shield Value de l'unité qui le reçoit, et elle bouge
pendant le tour. Un `ActiveEffect` ne portait qu'un X arrêté. `Yone, Blademaster` (rad-181-167) part « *When I conquer
a battlefield that was uncontrolled* » : l'état d'AVANT le Conquer, que la 348.2.a change — le fait `conquered` ne
portait que l'« open » (170.11.c), qui exige en plus l'inoccupé. `Encore` (rad-152-167) imprime « *Choose two —* » :
le nœud `choice` ne savait dire qu'un mode.

## Décision

**Schéma d'état 1.97**, ce qu'un payload peut désormais PORTER :

- la clef d'effet actif `valueOf` (`ActiveEffect` `#la-valeur-dun-autre-mot-clef`) : un accord `grant_keyword` dont le
  X est la valeur SOMMÉE d'un autre mot-clef de la cible, relue à chaque lecture (`LayersResolver`
  `#un-x-lu-sur-un-autre`) — l'inverse du Double, arrêté à l'application (433.1.a). `amount` vaut alors `0` ; un X lu
  sur un X lu ne compte pas, ce qui ferme le point fixe de la 478 ;
- la clef de fait `was_uncontrolled` (`EventFact`) sur le cri `conquered`, posée au site du Conquer à partir du
  contrôleur d'avant, et lue par le qualifier du même nom.

**CardAst 2.183**, ce qu'un artefact peut désormais PORTER : `ChoiceEffectNode.count` (« *Choose two* ») et la valeur
`was_uncontrolled` de `event_qualifier`. Sans nouveau champ : « *I have [Kw] equal to my [Kw2]* » est un
`grant_keyword` dont le montant est le `keyword_value` de sa propre cible ; « *[C] or exhaust a friendly unit* » un
`cost_choice` ; « *draw 1 and recycle the other* » la sélection du lot de `Called Shot`.

Deux lectures du moteur sans payload neuf : **« *Choose two* » est UNE question de la 355.3** dont les réponses sont
les paires de modes, chacune la suite de ses deux modes dans l'ordre imprimé (`RiftboundEffectCompiler`
`#plusieurs-modes`) ; **une instruction qui s'arrête sous une condition qui ne lit que le Turn Player** est un pas
GARDÉ par elle (`#une-instruction-qui-sarrete-sous-le-tour`) — le Turn Player ne change pas pendant une résolution (306).

## Conséquences

- `Ntofo Strikes`, `Pride of Nazumah` ×2, `Encore`, `Agony's Embrace` ×2 et `Yone, Blademaster` (rad-181-167) entrent.
- Un payload 1.96 se lit « *aucun X n'était lu sur un autre mot-clef, et aucun Conquer ne notait son contrôle d'avant* »,
  lecture EXACTE ; la relecture LÈVE sur une valeur inconnue.
- `Blade of the Exile` gagne un nœud lisible et garde un refus nommé (`activated_cost:cost_choice:not_resources`) : une
  forme qui désigne une unité à épuiser demande une offre à deux formes, que ce schéma ne porte pas.
