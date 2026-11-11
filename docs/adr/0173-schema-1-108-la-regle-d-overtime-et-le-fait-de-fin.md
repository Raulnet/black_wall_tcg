# ADR 0173 — Schéma 1.108 — la règle d'overtime et le fait de fin dans l'horloge

**Date** : 2026-11-11
**Statut** : acceptée
**Décideur** : Raulnet (ADR 0169, ⚖️ E3-4 ; la fiche 3.3 prévoit la montée « *si le fait de fin demande une clef d'état
nouvelle que la 1.107 ne porte pas* ») — rédigé par l'agent de la 3.3
**Task** : `docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md`

## Contexte

La 3.3 fait compter l'horloge par le moteur et terminer la partie au terme des tours supplémentaires : victoire à deux
points d'écart, sinon nulle (408.2.b) ; sous la variante à élimination directe (408.4), le plus de points, sinon la mort
subite jusqu'au point suivant (408.4.c.3). Le schéma 1.107 (ADR 0170) ne porte, pour une horloge déclarée, que le tour,
le siège et le compte restant — « *deux formes, et aucune autre* ». Deux faits manquent, et aucun ne se redérive :

- **la variante** sous laquelle le temps a été déclaré : rien dans l'état ne dit si la partie suit 408.2 ou 408.4, et
  `ModeParameters::of()` rend la règle standard par défaut ;
- **le fait de fin** : une partie finie avec une horloge expirée ne dit pas, en mort subite, si c'est le point suivant
  ou autre chose qui l'a terminée — et le journal comme l'écran doivent pouvoir dire pourquoi elle s'est arrêtée.

## Décision

**Schéma d'état 1.108** : la forme déclarée de `clock` gagne deux clefs, dans cet ordre, après les trois de la 1.107 :

- `overtimeRule` — une valeur d'`OvertimeRule` (`standard_408_2`, `single_elimination_408_4`), fixée par la
  déclaration (`declare_time_reached` ou `declare_time_reached:{règle}` ; l'option `clock` d'un scénario déclare la
  règle standard) ;
- `endedBy` — `null` tant que l'overtime n'a rien terminé, sinon l'un des faits de fin de la règle :
  `OvertimeRule::ending()` (`overtime_408_2_b`, `overtime_408_4_c_1`) ou `suddenDeathEnding()`
  (`sudden_death_408_4_c_3`). Écrit seulement quand le compte est à zéro.

`{"inert": true}` ne change pas. **Le résultat (`win` / `draw`) et la mort subite ne sont pas stockés** : le premier se
lit de `winnerIndex` quand `endedBy` est posé, la seconde de l'horloge (expirée, non terminée, règle qui passe une
égalité en mort subite) ; la projection les sert dérivés.

**Un `clock` déclaré 1.107 (trois clefs) se lit `standard_408_2`, non terminé** : lecture EXACTE, rien ne pouvait
choisir une variante ni terminer une partie. **La relecture LÈVE** sur une règle inconnue, une règle sans `endedBy`, un
fait de fin qui n'est pas l'un de ceux de sa règle, ou un fait de fin avant le dernier tour.

## Conséquences

- Une partie non chronométrée ne change pas : son payload ne diffère que par `schemaVersion` (`game:measure` identique
  graine par graine).
- Les états gelés suivis (`from_state`) et la fixture octet pour octet `seeded-setup-42.json` passent à `1.108` par
  leur seule `schemaVersion`.
- La phase de position (2.5) lit `ModeClock`, dont `isOvertime()`, `isExpired()` et `isSuddenDeath()`.

## Corps

Voir le dossier de la task, sections `## Mesures` (`#mesures-3-3`) et `## Journal des .agent` (`#journal-3-3`).

## Origine

`docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md`.
