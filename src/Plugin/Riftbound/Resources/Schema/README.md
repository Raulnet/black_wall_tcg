# Schémas Riftbound

> Ce dossier contient **cinq schémas**, tous réels.
>
> Une version précédente de ce fichier faisait 419 lignes et décrivait **7 schémas dont 6
> n'ont jamais été écrits**, sans mentionner le seul qui tourne. Deux fichiers `{}` de
> 3 octets (`CardKnowledge.schema.json`, `DeckKnowledge.schema.json`) entretenaient
> l'illusion : ils ont été supprimés, parce qu'un contrat vide est pire que pas de contrat —
> il se lit comme une garantie qui n'existe pas.

## Ce qui existe

| Fichier | Rôle |
|---|---|
| `CardAst.schema.json` | Le contrat de sortie versionné du pipeline CardAst. 273 Ko, 11 consommateurs dans le code. |
| `Scenario.schema.json` | Le format fermé d'un scénario scripté (`Resources/Scenarios/{slug}.json`), versionné par `formatVersion`, validé par le lecteur de la task 2.12 ([task 1.10](../../../../../docs/tasks/phase-3/E1-etage-information/1.10-scenario-schema-json.md)). |
| `Play.schema.json` | Le format fermé d'un Play (`Resources/Plays/{id}.json`), versionné par `formatVersion`, tenu d'accord avec les enums qu'il recopie par `PlaySchemaContractTest`, validé par le lecteur de la task E2/2.4 ([task E2/1.8](../../../../../docs/tasks/phase-3/E2-chaine-offline/1.8-play-schema-json.md)). |
| `Playbook.schema.json` | Le format d'un Playbook (`Resources/Decks/{slug}.playbook.json`), un `oneOf` sur `formatVersion` : la v1 des 34 fichiers suivis, documentée sans la changer, et la v2 (guideline §5.2) qui l'englobe — entrées sans `against`, Plays épinglés, sept données du deck en aveux tant que rien ne les fonde. Tenu d'accord avec les 34 fichiers et les enums qu'il recopie par `PlaybookSchemaContractTest` ; lu par la task E2/2.6 ([task E2/1.11](../../../../../docs/tasks/phase-3/E2-chaine-offline/1.11-playbook-schema-json-v2.md)). |
| `DeckIndex.schema.json` | Le format fermé de l'index d'un deck (`Resources/Decks/{slug}.index.json`, guideline §5.3), versionné par `formatVersion` : les versions du Playbook et de la classification qu'il compile, les usages de chaque carte (une carte sans usage a `usages: []`), les usages refusés avec leur motif et les cartes non classées. Tenu d'accord avec Play.schema.json et les enums qu'il recopie par `DeckIndexSchemaContractTest` ; écrit par le compilateur des tasks E2/2.8 et 3.4, lu par la task E2/2.9 ([task E2/1.13](../../../../../docs/tasks/phase-3/E2-chaine-offline/1.13-deckindex-schema-json.md)). |

`schemaVersion` y est un `enum` à une seule valeur, qui **doit rester synchronisé** avec
`AstAssembler::SCHEMA_VERSION` — les deux ont divergé par le passé, toujours les bumper
ensemble.

Ce schéma fait plus que décrire une forme : ses `$comment` portent la **justification par les
règles** de chaque nœud, avec les numéros de règle. C'est là qu'on lit pourquoi
`AlternatePlayCostAbilityNode` existe séparément d'un simple `play` depuis le trash, ou
pourquoi `became_mighty` est un id distinct de la condition `is_mighty`. Ne pas les traiter
comme du bruit : c'est la mémoire des décisions de modélisation.

`$defs.EventId` en particulier fait **autorité** sur le vocabulaire des événements ;
`Knowledge/EventDictionary.json` le décrit en prose et lui est aligné, jamais l'inverse.

## Ce qui n'existe pas, et le vide que ça laisse

**Rien ne valide les `CardAst` générés.** `Core/Validation/JsonSchemaValidatorInterface` n'a
qu'une implémentation, `NoopJsonSchemaValidator`, qui ne fait rien. Le seul filet est le diff
de diagnostics sur tout le corpus avant/après un changement de grammaire, plus une validation
JSON Schema lancée à la main hors PHP (`python3` + `jsonschema`).

**Rien ne valide les dictionnaires de `Knowledge/`.** Aucun `EffectDictionary.schema.json`,
`EventDictionary.schema.json`, etc. — ils étaient décrits dans l'ancienne version de ce
fichier, ils n'ont jamais été écrits.

Ce n'est pas théorique. `EventDictionary.json` a été **entièrement écrasé** par le contenu de
`EffectDictionary.json` lors d'un refactor, laissant 33 des 39 événements du corpus sans
entrée — et rien ne l'a signalé pendant des mois, parce que la seule autorité effective est
l'enum du schéma CardAst, qui continuait de fonctionner. Détail dans
`docs/CLAUDE_CODE_HANDOFF.md` §8 (annexe ; point d'entrée : `docs/CARDAST.md`).

Ce qui a fini par le détecter n'est pas un schéma mais un **croisement manuel** :
dictionnaires ↔ règlement (`document/RULES_INDEX.md`) et dictionnaires ↔ enum du schéma.

## La question ouverte

Écrire les schémas de dictionnaires, ou assumer le croisement manuel ?

L'argument n'est pas tranché d'avance. Un schéma JSON aurait attrapé la clé racine passée de
`events` à `effects`, mais **pas** le fait que les 40 entrées soient sémantiquement les
mauvaises — la structure était valide, seul le contenu était faux. Inversement le croisement
manuel a trouvé les deux, et il a aussi trouvé `Quick-Draw` manquant dans l'index des règles.

Une piste plus rentable qu'un schéma de forme : un **test** qui asserte que
`EventDictionary.json` et `$defs.EventId` portent les mêmes ids dans le même ordre, sur le
modèle des tests de corpus qui figent déjà les cartes de récursion. Ça mécanise le contrôle
qui a fonctionné, plutôt que d'en ajouter un qui aurait échoué.

## Règles de conception (valables si ces schémas sont écrits un jour)

**Un schéma ne contient pas de logique de jeu.** Pas d'`enum` de mots-clés Riftbound dans un
schéma générique : le schéma décrit une *forme*, le vocabulaire fermé vit dans les
dictionnaires. Exception assumée et documentée : `CardAst.schema.json` épingle bien ses
vocabulaires en `enum`, parce que c'est précisément son rôle de contrat de sortie — et chaque
`enum` y porte son ancrage règle en `$comment`.

**Un schéma reste déterministe.** Pas de champ libre, pas de mécanisme de « candidats »
repoussant la résolution du sens à une seconde passe : le brouillon v1.6 du CardAst a été
rejeté pour ça, et le `$comment` de tête du schéma en garde la trace.
