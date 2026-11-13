# ADR 0177 — La 5.3 de E3 se joue après la tranche de moteur : aucune position « porte 1 ouverte » honnête n'existe avant

**Date** : 2026-11-13
**Statut** : acceptée
**Décideur** : Raulnet (« *Reporter après le moteur* », sur quatre options présentées) — rédigé par Fable
**Tasks** : `docs/tasks/phase-3/E3-evaluateur/5.3-une-position-porte-1-ouverte-et-sa-variante-degradee.md` (reste
`cadrée`, non livrée) ; la tranche de moteur d'après E3 (ADR 0175, ⚖️ E4-0 de l'ADR 0176).

## Contexte

La 5.3 demande deux scénarios joués de bout en bout par la chaîne : une position où le balayage terminal trouve une
séquence de deux actions qui prend le dernier point (`decidedBy: forced_win`, audit `none`), et la même avec une rune de
moins (`not_found`). L'agent s'est arrêté sans rien commiter, sur le cas d'arrêt que son brief nommait. Deux faits se
croisent :

- **la chaîne ne décide que pour un deck à Playbook v2 et index** ; sur Lux/Garen, la paire de la fixture de la 3.5,
  elle se replie (`no_playbook_v2`). La position doit donc tenir sous l'un des 34 decks qui ont un Playbook ;
- **le but du balayage (3.5.2, `TerminalSweep#le-but`) n'admet que deux voies** : un champ où un Conquer marquerait
  (`conquerWouldScore()`), ou un champ adverse quand une carte en jeu du siège écoute `combat_won`. À V−1 points, la
  première est fermée par le défaut du moteur relevé à la 3.5 (le Final Point par Conquer, 473.1.b.1, est inatteignable
  en Duel : `CombatProcess::conquer()` lit les champs scorés avant de marquer celui-ci). La seconde demande une carte
  qu'aucun des 34 decks à Playbook ne porte en liste principale (*Draven, Audacious* n'est dans aucun deck).

Une position réelle existe pourtant, et l'agent l'a jouée pas à pas sur des copies : sous `lux_infinite_combo`,
*Aspirant's Climb* porte le Victory Score à 9, le siège a 7 points ; un Move conquiert le second champ (8), puis la
capacité « *Score 1 point* » de *Renata Glasc, Mastermind* donne le neuvième et la partie. La chaîne ne la trouve pas
(`forced_win: not_found`, `budget_exhausted`) : après le Conquer aucun champ du but ne reste, donc l'activation n'est
jamais essayée. Le docblock `#le-but` nomme cette exclusion.

Quatre options ont été présentées : reporter la 5.3 après la tranche de moteur ; élargir le but du balayage à un point
d'effet (rouvre la 3.5.2, qui avait ramené les décisions au budget de 298 à 19) ; corriger le Conquer tout de suite
(nouvelle ligne de base en plein E3) ; poser une carte hors liste sur le plateau (position non atteignable par le deck).

## Décision

1. **La 5.3 est reportée après la tranche de moteur d'après E3**, celle qui corrige le Final Point par Conquer sur une
   nouvelle ligne de base (ADR 0175). Elle garde son numéro et son statut `cadrée` ; elle ne se renumérote pas
   (ADR 0167).
2. **E3 continue sans elle** : la 5.4 se joue maintenant, sans les deux positions de la 5.3 parmi ses positions de
   référence ; la 5.5 mesure la clôture en nommant la 5.3 comme non livrée.
3. **Rien ne bouge dans `src/` pour elle avant cette tranche** : ni le but du balayage, ni le Conquer, ni une carte
   hors liste.

## Conséquences

- La fiche 5.4 dit « *les scénarios de 5.1 et 5.3 (qui comptent)* » : seuls ceux de la 5.1 et les gels de la 4.2
  existent ; la couverture « une porte ouverte » des positions de référence repose sur les parties de Raulnet.
- **Un point d'effet qui gagne n'est pas vu par la porte 1** (Renata, *Shen*, *The Arena's Greatest*) : la borne est
  nommée dans `TerminalSweep#le-but`, et la position de l'agent en est le premier exemple joué. À cadrer avec la
  tranche de moteur ou en E4, pas avant.
- **Un `from_state` se monte sans liste** : `ScenarioRunner` ne pose pas les decks de `source.decks`, donc
  `ScenarioFilesTest` ne peut pas jouer un tel scénario sous la chaîne (relevé « à cadrer » de la 4.2, toujours ouvert).
  La 5.3 en aura besoin, ou d'un test à part qui pose les decks.
- Le travail de l'agent est conservé hors suivi dans `.local/e3-5-3-wip/` : le générateur de scénario, la position
  *Aspirant's Climb* / Renata, le test prévu et la trace `not_found`.

## Corps

Rapport de l'agent de la 5.3 (2026-11-13), non commité : la séquence gagnante sur copies est
`move:p0:ogn-216-298:0:battlefield:1` puis `activate:p0:sfd-088-221:0:1` ; la trace de la chaîne sur la même position
dit `forced_win` `not_found`, `budget_exhausted`, `budget_spent: runes`, puis `decided_by: draw`.

## Origine

Conversation du 2026-11-13, à l'arrêt de la 5.3 : question « *Que fait-on de la 5.3 ?* », réponse de Raulnet
« *Reporter après le moteur (Recommandé)* ».
