# ADR 0170 — Schéma 1.107 — l'horloge du mode dans l'état, déclarée et jamais mesurée

**Date** : 2026-11-10
**Statut** : acceptée
**Décideur** : Raulnet (ADR 0169, ⚖️ E3-4) — rédigé par l'agent de la 1.6
**Task** : `docs/tasks/phase-3/E3-evaluateur/1.6-modeclock-l-horloge-dans-l-etat-contrat-1-107.md`

## Contexte

```
408.2.    If the time limit for a competition round is reached before a winner is determined, the player whose turn it
          is finishes their turn.
408.2.a.  After that player's turn is complete, three additional turns are played, and then the match ends.
408.2.b.  If the game is incomplete at the end of the additional turns, a player is declared the winner of the game if
          they have a point lead of two or more. If no player has a point lead of two or more, the game is a draw.
```

`04-2-2` §8, point 4 : « *l'état porte le temps restant ou le drapeau overtime* ». La guideline §6.3 : « *L'horloge est
globale à la partie, une seule variable d'état* », et l'overtime est une phase qui l'emporte sur les trois autres. Le ⚖️
E3-4 (ADR 0169) a tranché que le **temps atteint est un fait déclaré** à la partie — par une action de session ou
l'option d'un scénario —, jamais une heure que le serveur lit. Jusqu'ici, rien dans le snapshot ne pouvait porter ce
fait : `Boardgame` 1.106 n'avait aucune horloge, et `ModeParameters` (1.5) donnait les nombres de l'overtime sans rien
qui les compte.

## Décision

**Schéma d'état 1.107**, une clef de plateau : **`clock`**, la `ModeClock` de la partie
(`src/Plugin/Riftbound/Game/Clock/ModeClock.php`), écrite **toujours**. Deux formes, et aucune autre :

- `{"inert": true}` — aucun temps n'a été déclaré : la partie n'est pas chronométrée, et elle le **dit** ;
- `{"timeReachedTurn": t, "timeReachedSeat": s, "additionalTurnsRemaining": n|null}` — le fait déclaré (à quel tour et
  pendant le tour de quel siège le temps a été atteint, 408.2) et ce qu'il reste des tours supplémentaires de 408.2.a ;
  `null` tant que le tour du déclarant n'est pas fini (le compte n'a pas commencé), puis le compte de
  `ModeParameters::additionalTurns()`, que `afterTurnEnded()` décrémente jusqu'à zéro.

`ModeClock` ne porte aucun nombre du règlement : le compte vient de `ModeParameters` au moment où le tour du déclarant se
termine. `isOvertime()` est vrai quand le temps est déclaré **et** que le tour du déclarant est terminé ; `isExpired()`
quand plus aucun tour supplémentaire ne reste.

**Un payload 1.106 se lit « *aucune horloge* »** : `inert()`, lecture EXACTE — une partie d'avant n'avait pas d'horloge,
et rien ne pouvait déclarer un temps. **La relecture LÈVE** sur une forme inconnue (une clef de trop, une clef
manquante, un type faux, un siège hors de la partie).

**Déclaré, jamais mesuré** : aucune heure système n'entre ni dans `ModeClock` ni dans `Boardgame` — une partie à graine
entière reste rejouable pas à pas, et une position d'overtime est un fichier.

## Conséquences

- Le serveur ne lit jamais l'heure : une horloge murale est écartée (ADR 0169), et un test lit la source de
  `Game/Clock/` et de `Boardgame` pour le tenir.
- Une partie non chronométrée a une horloge **inerte et dite** dans chaque snapshot (`{"inert": true}`), et non une clef
  absente : le payload grossit d'une clef, la partie ne bouge pas (`game:measure` identique graine par graine).
- Rien ne déclare ni ne compte encore : la 3.3 écrit l'action qui déclare le temps, le moteur qui appelle
  `afterTurnEnded()` à la fin de chaque tour, et la fin de partie de 408.2.b (victoire à deux points d'écart, sinon
  nulle).

## Corps

Voir le dossier de la task, sections `## Mesures` (`#mesures-1-6`) et `## Journal des .agent` (`#journal-1-6`).

## Origine

`docs/tasks/phase-3/E3-evaluateur/1.6-modeclock-l-horloge-dans-l-etat-contrat-1-107.md`.
