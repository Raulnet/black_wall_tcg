# ADR 0087 — Un `behaviour` désigne un PROFIL COMPLET, pas la politique d'une seule décision

**Date** : 2026-08-15
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ task-07)
**Task** : `docs/tasks/task-07-decisions-et-orchestration.md`

## Contexte

La chaîne `behaviour` d'un siège CPU ne nommait que sa `MulliganPolicy`.

## Décision

Elle désigne côté plugin un profil dont le résolveur tire une politique par genre d'attente ; le contrat en base ne bouge pas.

## Conséquences

- Une colonne par genre ou une chaîne composite ferait porter au Core la liste des genres d'un jeu.
- Les `behaviour` de mesure (`keep`, `unplayable_first_turn`) gardent leur sens : seul le mulligan y est nommé.

## Corps

**Un `behaviour` désigne un PROFIL COMPLET, et pas la politique d'une seule décision** (⚖️ task-07,
Raulnet 2026-08-15). Le contrat en base ne bouge pas d'un caractère : c'est toujours une chaîne, et
le Core ne la lit toujours pas. Ce qui est tranché est ce qu'elle *désigne* côté plugin — un profil
dont le résolveur tire **une politique par genre d'attente** (`ResolvedSeatProfile::policyFor()`),
au lieu de la seule `MulliganPolicy` qu'elle nommait jusque-là. L'alternative — une colonne par
genre, ou une chaîne composite — ferait porter au Core la liste des genres d'un jeu, et rendrait deux
parties incomparables dès qu'un genre gagnerait un producteur. Un siège mesuré se nomme d'un mot.

Conséquence à ne pas lire de travers : les `behaviour` de mesure (`keep`, `unplayable_first_turn`)
n'ont pas changé de sens. Ce sont des profils dont seul le **mulligan** est nommé, les quatre autres
genres prenant le défaut — ce qui est exactement ce qu'une mesure demande, faire varier une chose à
la fois.

## Origine

`.agent/database.md` (lignes 110–121), au commit `d008d422` — recopié mot pour mot par la task-152 (2026-09-24), seul le
préfixe d'indentation commun a été retiré.
