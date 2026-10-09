# ADR 0013 — `chain.items[].source` — nommer la carte qui porte une capacité

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-25
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-32-plateau-activer-equiper.md`

## Contexte

La surimpression de la Chain écrivait la SORTE (« Capacité ») là où le design écrit un nom : un item de sorte `ability` porte `card: null`.

## Décision

Servir `source` — `null` quand l'item EST une carte, `{instanceId, cardId, name, location}` pour une capacité.

## Conséquences

- La forme est celle de la tranche 7a, pas une troisième, et ne porte aucun `id` : on ne compose aucun geste depuis une source.
- `RiftboundCardLocator` ne visite que des zones publiques (`ZoneId::isPubliclyVisible()`), Trash compris et main exclue.
- Une source introuvable est un AVEU à trois `null`, jamais une clef manquante.

## Corps

**Et une SECONDE le 2026-08-25** (décision Raulnet) : `items[].source` — la carte qui **porte**
une capacité (400), `null` quand l'item EST une carte. C'est la même question que `card` posée à
l'envers : l'`instanceId` d'un item-capacité désigne sa source, qui **ne bouge pas** (`ChainItem`
`#zone`), donc elle n'est pas dans la Zone de la Chain et aucune énumération de ce dossier ne la
rencontrait — `RiftboundCardLocator` la **retrouve**, dans la forme de la 7a
(`{instanceId, cardId, name, location}`) et pas une troisième. Rien ne fuit **par
construction** : la recherche ne visite que des zones dont `ZoneId::isPubliclyVisible()` répond
`true`, Trash compris (108.2.d — un Deathknell part d'une carte déjà morte, 808.1.d.3) et main
exclue (108.7). Détail du contrat : `.agent/routing.md`.

**Et la surimpression MENTAIT sur la hauteur de la pile jusque-là**, ce que seul son rendu
complet pouvait montrer : le module filtrait par **sorte**, donc une capacité (400) posée

## Origine

`.agent/moteur.md` (lignes 1866–1877), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
