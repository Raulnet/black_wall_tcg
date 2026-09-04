# ADR 0001 — Le découpage de `.agent/moteur.md`

**Date** : 2026-09-01
**Statut** : remplacée par ADR 0000
**Décideur** : Raulnet
**Task** : `aucun dossier de task — décision de dépôt, commit `52ae3f8` puis `2525407`

## Contexte

`.agent/moteur.md` est `@`-importé à chaque session et pesait 470 Ko, dont 66 % de mesures datées.

## Décision

Ses remesures datées déménagent mot pour mot dans `.agent/mesures.md`, qui n'est pas `@`-importé.

## Conséquences

- `.agent/mesures.md` s'est consulté par `grep` sur son ancre, puis a été dissous à son tour dans les dossiers de task par la task-62 (tranche 1) et n'est plus qu'un index généré.
- Aucune ancre n'a bougé d'un caractère lors du découpage.

## Corps

**IL A ÉTÉ DÉCOUPÉ LE 2026-09-02 (décision Raulnet du 2026-09-01), et c'est le même déménagement
mot pour mot** : ses remesures datées — les relevés CPU contre CPU (`#duree-cpu-NN`) et les
mouvements de couverture (`#…-remesure`), **73 blocs et 172 ancres** — vivent désormais dans
`.agent/mesures.md`. Le motif est un coût **mesuré** : ce fichier est auto-chargé à chaque session
par `CLAUDE.md` et pesait **470 Ko** (~110 000 tokens), dont **66 % de ses lignes** étaient des
mesures datées qu'une session ne relit presque jamais. `.agent/mesures.md` n'est donc **PAS**
`@`-importé et se consulte à la demande, par `grep` sur son ancre ; **aucune ancre n'a bougé d'un
caractère**, et quatre lignes de renvoi disent d'où chaque bloc est parti. La doctrine — le contrat
d'état, le grain d'un refus, les déclenchements, la structure du tour, le Cleanup, le masquage —
reste ici, entière.

## Origine

`.agent/moteur.md` (lignes 8–17), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
