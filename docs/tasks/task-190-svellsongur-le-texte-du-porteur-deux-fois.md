# Task 190 — Svellsongur : le texte du porteur, deux fois

**Cadrée le 2026-10-06**, hors plan 29 : la seconde des deux tasks qui mettent **SFD à zéro
refusée** (décision Raulnet, 2026-10-06 ; la première est la 189). Règles des plans 27 et 29
inchangées : code générique, numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée
refait au lancement, ADR 0065 tenu, zéro ligne de JS. Le refus et son coût ont été nommés par la 171
([`#sfd-laisse-ouvert`](task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#sfd-laisse-ouvert)) ;
le ⚖️ n°2 de la 165 l'avait laissé en B, cette task le rouvre par décision.

## Le fait

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Svellsongur (`sfd-059-221`) | 59 | gear (Equipment), 3 Energy + 1 Power, Might Bonus 0 | `unsupported_ability` | `copy_text:effect_text` | Orn Power Nexus 9 Seals |

« *[Equip] [1][Calm]. — As this is attached to a unit, copy that unit's text to this Equipment's
effect text for as long as this is attached to it.* »

## La règle (136.2.b, 136.2.c, 136.2.d, 718.2, 718.3, 477.1.b, 477.2.c, 476, 720)

Tant que Svellsongur est attaché, son **Effect Text** est une copie du texte de l'unité ; et
l'Effect Text d'un Equipment attaché est **appendu au Rules Text du Top-Most** (136.2.c, 718.3). Le
porteur a donc son texte **deux fois** : chaque capacité qu'il porte existe en deux exemplaires.

- **La copie se dérive, rien ne se stocke** : le texte copié est celui du porteur, relu à chaque
  lecture — détaché, l'Effect Text redevient vide (« *for as long as* »). Aucun schéma attendu.
- **Les couches** : une copie s'applique en couche 1 (477.1.b), l'ajout de l'Effect Text en couche
  2 (477.2.c), et les couches se réappliquent jusqu'à stabilité (476). **Ce que la copie prend est à
  établir par ces règles** : le texte *imprimé* du porteur, ou son texte *courant* (avec ce qu'un
  autre Equipment ou une passive lui a déjà donné) ? Et la copie se copie-t-elle elle-même au
  passage suivant ? La 476 dit que non (« *applied once* ») — le relire et l'écrire dans le dossier
  avant la première ligne de code.
- **« this » dans un Effect Text** désigne l'Equipment et non le Top-Most (136.2.d), alors que le
  texte du porteur dit « me » / « I » : relever si un texte copiable du corpus écrit « this », et ce
  que la règle en fait.
- **Le Rules Text imprimé de Svellsongur est inactif une fois attaché** (718.2) : son `[Equip]` ne
  se double pas.

## Ce qui manque : le nombre de lecteurs

Le doublement n'est pas une mécanique, c'est une **multiplicité** que chaque lecteur du texte d'un
objet doit voir. La 171 les a comptés — à **relever de nouveau au lancement**, la liste est une
mesure :

| Lecteur | Ce que « deux fois » y veut dire |
|---|---|
| `RiftboundTriggerDetector` | une déclenchée part **deux fois** (deux items sur la Chain) |
| `LayersResolver` — passives de Might, amies et de niveau | un « +1 Might » vaut +2 ; une passive qui en donne aux autres aussi |
| `KeywordsResolver` | un mot-clef à valeur se **somme** (807.2 pour Assault ; relire la règle de chaque mot-clef à valeur — Shield, Hunt 823.2, Deflect) ; un mot-clef binaire reste binaire |
| `RiftboundActivations` | une activée existe en deux exemplaires, chacun avec son coût et sa limite d'usage |
| `CostResolver` | une remise ou un surcoût s'applique deux fois |
| permissions accordées et retirées | une permission doublée reste une permission ; une restriction aussi |
| Bonus Damage | deux sources (relire 713-715 pour la somme) |
| Prevent | deux remplacements — donc la 372 |
| Replacements d'entrée | sans objet : l'unité est déjà sur le Board quand on l'équipe — le nommer |

`EffectTextPassive` (170) lit déjà l'Effect Text imprimé d'un Equipment pour trois familles
(Rabadon, Shurelya). Le chemin générique est **une seule source** — « les capacités de cet objet,
avec leur multiplicité » — que tous les lecteurs consultent, plutôt qu'un doublement écrit neuf
fois : un lecteur qui lirait encore le texte imprimé directement est exactement le défaut que cette
task doit rendre impossible.

**Un doublement partiel ferait une carte jouable fausse** : si un lecteur ne peut pas être doublé
proprement, la carte garde un refus qui nomme ce lecteur.

## ⚖️ n°1 — le texte copié : imprimé ou courant

- **A** : ce que les règles disent à la relecture (477.1.b, 477.2.c, 476), écrit tel quel ; si elles
  ne tranchent pas, le texte **imprimé** du porteur, écart nommé — c'est la lecture qui ne dépend
  d'aucun ordre d'application.
- **B** : refus nommé tant qu'une clarification officielle ne tranche pas.

**A — tranché par Raulnet le 2026-10-06.**

## Ce qui existe (fichiers)

- `Service/GameSetup/EffectTextPassive.php`, `RiftboundPrintedCharacteristics.php`,
  `Game/Damage/BonusDamage.php` (les lecteurs de l'Effect Text, 170) ;
- le handler `attach` / `detach` (164), `[Unique]` et l'Equip (169, 170) ;
- `LayersResolver` (couches 477, la couche Trait de la 149), `KeywordsResolver` ;
- `RiftboundTriggerDetector`, `RiftboundActivations`, `CostResolver` ;
- `RiftboundEffectCompiler` : le refus `copy_text:effect_text`.

## Tranches

- **T1 — la source unique** : « les capacités d'un objet, avec leur multiplicité », consultée par
  chaque lecteur relevé ; multiplicité 1 partout — aucun comportement ne change (mêmes parties,
  Lux/Garen identique graine par graine).
- **T2 — Svellsongur** : la copie dérivée (⚖️ n°1), `copy_text:effect_text` compilé ; un test **par
  lecteur**, sur une unité réelle du corpus pour chacun (une déclenchée, une passive de Might, un
  mot-clef à valeur, une activée, une remise).
- **T3 — la mesure** : couverture (SFD → 0 si la 189 est mergée) ; paires CPU 30 parties, « avant »
  rejoué : Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Orn Power Nexus 9
  Seals` / Garen (la liste qui la joue — combien de fois elle est attachée, à quelle unité, et ce
  que le doublement a produit, lu au journal) ; 0 gel ; `make db-e2e`, `make js-e2e-full`.
- **T4 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le **bilan de
  SFD à zéro** ; l'affichage d'un texte doublé consigné dans `plateau.md`.

## Sortie attendue

−1 SFD : **le troisième Set à zéro refusée**. Aucun schéma attendu.
