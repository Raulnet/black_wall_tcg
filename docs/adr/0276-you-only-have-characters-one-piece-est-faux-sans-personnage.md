# ADR 0276 — « If you only have Characters … » One Piece est faux sans Personnage, comme l'ADR 0262

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *B, comme l'ADR 0262* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (famille `only_have`)

## Contexte

`OP11-046` imprime « If you only have Characters with a type including "GERMA", this Character cannot be K.O.'d or rested
by your opponent's effects. » ; `OP11-043`, `EB03-038`, `OP13-095`, `OP17-118` et `OP18-087` portent la même forme.
L'[ADR 0262](0262-les-seuls-personnages-one-piece-sur-un-terrain-sans-personnage-la-condition-est-fausse.md) a tranché la
forme voisine « the only Characters on your field are … » : sans aucun Personnage, la condition est fausse. Il restait à
dire si « you only have … » se lit de même (lecture B) ou comme un « tous » vrai sur un ensemble vide (lecture A).

## Décision

Lecture **B** : « you only have Characters … » se lit comme l'ADR 0262. Sans aucun Personnage, la condition est **fausse**.

## Conséquences

- La condition est vraie quand le joueur a au moins un Personnage et que tous ont la caractéristique nommée.
- `EB03-038`, joué sur un terrain sans Personnage, n'ajoute aucune DON!!.
- `OP17-118`, en main sur un terrain sans Personnage, n'a pas le Counter de +2000.
- Lecture de Fable, corrigée à la fiche E4/5.1.27 : l'artefact porte une seule feuille, « tous les Personnages du terrain
  ont la caractéristique », la même pour « you only have » et « the only … are » ; c'est le moteur qui la lit « au moins
  un Personnage, et tous » (`IsConditions::onlyHolds`). Deux feuilles ne sont pas écrites.
