# ADR 0246 — Le lexique du compilateur One Piece 1.26 : « monocolored », une coquille, et trois familles

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.20-op-17.md`

## Contexte

La E4/5.1.20 mène `OP-17` à zéro reste `unnamed`. Deux formes du Set sont lisibles dans le schéma 1.8 sans que le
lexique ait de quoi les reconnaître. « Your **monocolored** Leader's base power becomes 8000 » (`OP17-005`) : le schéma
porte le filtre `multicolored` (2.3.6) et la négation d'un filtre (`negated`), et une carte d'une seule couleur n'est
pas multicolore puisque toute carte a des couleurs (2.3.2) — mais une forme du lexique ne sait dire sa négation que par
un marqueur imprimé devant elle (« without a », repli `negation`). « Up to 1 of your Leader or **Charactes** gains
+3000 power » (`OP17-076`) : la face anglaise omet le « r » de « Characters » ; la face française imprime « Leaders ou
Personnages ». Le Set imprime aussi trois formes qu'aucune famille du registre ne nomme : un coût d'activation écrit
sans deux points (« you may trash 1 card from your hand **to activate this effect**. », 1.3.9.2), un ordre choisi par
le propriétaire des cartes (« in any order **of the owner's choosing** »), et un ordre imprimé comme une action à part
avant une destination « au-dessus ou au-dessous » (« **reorganize them in any order** and place them at the top or
bottom of your deck »). La règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR. Le schéma
`CardAst` reste 1.8.

## Décision

**Une forme de `selector` peut dire la NÉGATION de son entrée** (`negated`, au schéma du lexique) : elle se lit comme le
filtre de l'entrée nié, tel qu'après le marqueur du repli `negation`, et se lit devant la catégorie comme une épithète.
**`selector:multicolored` gagne « monocolored »**, `negated` (2.3.2, 2.3.6).

**`selector:character` gagne « Charactes »**, la coquille de la face anglaise, comme la 1.19 a admis « with a cost
{n} » (ADR 0239) : une forme imprimée, citée avec la seule carte qui l'imprime.

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.26, `card-ledger.json` et `CardLedger.schema.json` en
1.18** : trois familles entrent, chacune avec sa carte et ce qui la débloquerait — `activation_clause` (`OP17-040`),
lisible en 1.8 par une task du segmenteur ; `order_chooser` (`OP17-041`, `OP18-051`), proposée à la montée 1.9 ;
`reorganized_order` (`OP17-050`, `OP18-053`), une question de sens posée à Raulnet. `multicolored` dit au présent
qu'elle est lue.

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- Les artefacts régénérés : deux changent (`OP17-005`, `OP17-076`, partielles → traitées), aucun autre ; aucune carte
  ne recule, aucune carte des listes de deck ne change d'artefact. Les mesures sont dans la fiche E4/5.1.20.
- Choix de représentation pris : « monocolored » est écrit `multicolored` nié, pas un filtre nouveau.
- `lexicon.md`, `selector.md` et `op-17.md` portent les lectures et les restes nommés.

## Corps

*(rédigé directement pour la E4/5.1.20, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.20-op-17.md`, section « Livrée ».
