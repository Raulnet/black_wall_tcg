# Task 175 — Les règles qu'OGS et OGN appliquent en partie

**Cadrée le 2026-09-30 (plan 28, quatrième task)**, part au merge de la 174. OGS et OGN sont à
zéro carte refusée, mais le bilan du plan 26 (dossier de la 163) nomme cinq cas où le moteur
applique **moins** que la carte. Jamais plus — aucun n'est un effet faux, tous sont un effet
appauvri. Cette task les ferme, pour qu'une partie réelle d'OGS / OGN ne montre aucun comportement
plus pauvre que le carton. Numéros relus dans le texte le jour du cadrage.

## Le fait

| # | Carte | Ce que le moteur fait | Ce que la règle demande | Écart nommé par |
|---|---|---|---|---|
| 1 | The Boss + Unlicensed Armory | un seul remplacement offert, le premier trouvé | le contrôleur de l'objet **ordonne** les remplacements applicables | 160, écart n°4 |
| 2 | Fox-Fire | le groupe ne tient plus la somme à la résolution : toute l'instruction est ignorée | le contrôleur choisit un **sous-ensemble** qui la tient | 161, écart n°3 |
| 3 | Mystic Reversal | seules les **cibles** sont refaites | les lieux de jeu, les **modes**, les destinations et les cibles | 162 |
| 4 | Divine Judgment (et tout recyclage de runes) | les runes reviennent dans l'ordre de la Base | l'ordre est **au choix du propriétaire** | 162 |
| 5 | Blind Fury (et tout lot) | un sort d'un lot n'est pas offert : il est recyclé | le sort choisi est **joué** | 161, écart n°5 |

## 1. Deux remplacements sur le même événement (372, 372.1, 370.2, 373, 371.2.b)

372 : quand plusieurs Replacement Effects s'appliquent au même événement, **le contrôleur de
l'objet affecté** décide de l'ordre. 370.2 : chacun ne s'applique qu'**une fois** à un événement ou
à ce qui le remplace. 371.2.b : décliner un optionnel ne le consomme pas. Aujourd'hui une unité
sous The Boss **et** Armory ne se voit offrir que The Boss ; le décliner ne lui offre pas Armory.

Ce qui s'écrit : l'ensemble des remplacements applicables est matérialisé (`DeathReplacements`),
le contrôleur de l'objet en choisit **un** à appliquer parmi ceux qui restent — ou aucun s'ils sont
tous optionnels —, puis l'événement remplacé est réexaminé (un remplacement qui tue sa source crée
un événement que l'autre peut remplacer, l'exemple des deux Zhonya's de la 370.2). 373 : sur
plusieurs morts **simultanées**, chaque événement est traité à part et l'ordre est au contrôleur.
**⚖️ n°1** — la question d'ordre : **A**, réutiliser la question de la 160 (`ReplacementChoices`)
en lui donnant N réponses au lieu de deux, par le champ `answers` de la 172 ; B, un arrêt neuf.
**A**. Un schéma est possible si l'arrêt doit se souvenir de ce qui a déjà été appliqué (370.2).

## 2. Le sous-ensemble d'un groupe (355.11, 355.11.b)

355.11.b cite Fox-Fire : si le groupe ne remplit plus collectivement la restriction à la
résolution, le contrôleur **peut choisir un sous-ensemble** des cibles d'origine qui la remplit.
C'est une question posée **en résolution**, sur des cibles déjà désignées. La forme servie est
celle d'un « jusqu'à N » (355.13) restreint aux cibles d'origine, avec la borne de total de la 161
(`$totalMightAtMost`) qui retire de l'offre ce qui ferait dépasser. Zéro est une réponse : le
sous-ensemble vide tient toujours la somme.

## 3. Refaire les modes (751, 752.1, 752.2, 753, 753.1, 754, 755)

752.1 : les choix refaisables sont les **lieux de jeu, les modes, les destinations et les cibles**.
752.2 : pas ce qui est choisi « as you play this », ni les coûts additionnels optionnels. 753 :
n'importe quel sous-ensemble de ces choix, tant que l'état reste légal. La 162 refait les cibles
(`new_choices`, `target:{rang}:keep`). Ce qui manque : le **mode** d'un sort modal, qui change les
instructions à résoudre — donc les cibles à redemander ensuite — et la **destination** d'un Move.
755 : tout coût « to play » que les nouveaux choix feraient naître est ignoré (Deflect compris).
754 : une cible nouvelle déclenche ses Targeting Effects à ce moment.

## 4. L'ordre des runes recyclées (416.5, 416.5.a)

416.5 : deux cartes ou plus recyclées **au Main Deck** en même temps y entrent en ordre
**aléatoire** — vérifier que c'est bien ce que fait le moteur, avec la graine de la partie.
416.5.a : au **Rune Deck**, l'ordre est **au choix du propriétaire**. C'est une question d'ordre,
la forme de `order_triggers` (une permutation, `order:{rangs}`). **⚖️ n°2** — **A**, la poser
seulement quand les runes recyclées sont de **domaines différents** (deux runes identiques ne font
aucune différence observable : une question à réponse unique ne se pose pas) ; B, toujours. **A**.
Politique CPU nommée : l'ordre servi.

## 5. Jouer un sort d'un lot (419.3, 419.3.b, 424.4.a, 356.1.b.1)

La 161 a écrit le sort joué **en résolution** par la frame parquée (ADR 0070) pour Kai'Sa, depuis
la trash. Le lot d'un `reveal` ou d'un `look` filtre encore les sorts. Lever ce filtre : le sort
choisi dans le lot est posé Pending, la résolution d'origine se parque, et le reste du lot attend
(« then recycle the rest » s'exécute à la reprise). La 161 avait écarté ce cas parce qu'il
demandait le parquage du lot « each seat plays » : c'est ce qui s'écrit ici.

**Ce qui bougera** : les parties CPU où un lot contient un sort — la référence est à remesurer et
chaque déplacement s'explique par la carte.

## Ce qui existe (fichiers)

- `Game/Replacement/*` (`DeathReplacements`, `ReplacementChoices`, `ApplicableDeathReplacement`),
  `RiftboundReplacementChoice.php`, ADR 0098 ;
- `TargetRequirement` (`ANY_NUMBER`, `$totalMightAtMost`), `MightBoundShape::readTotal()`,
  `RiftboundTargetChoice.php` ;
- `Game/Effect/NewChoicesInstruction.php`, `Game/Play/NewChoicesReader.php`, `RiftboundModeChoice.php`,
  ADR 0099 ;
- `Game/Action/Recycle` (`runeToRuneDeck`), `RiftboundOrderTriggersActions.php`,
  `EachSeatKeepsInstruction.php` ;
- `PoolSelection.php`, `PoolCandidates.php`, `LimitedSpellReader`, `Game/Play/LimitedPlay.php`,
  `.agent/moteur/19-play-en-resolution.md` ;
- `public/js/session/answers.js` (172) pour ce que ces questions ajoutent à l'écran.

## Tranches

- **T1** — le sous-ensemble de Fox-Fire (n°2), l'ordre des runes (n°4).
- **T2** — les remplacements ordonnés (n°1, ⚖️ n°1).
- **T3** — refaire les modes et les destinations (n°3).
- **T4** — jouer un sort d'un lot (n°5).
- **T5 — la mesure et l'écran** : couverture (inchangée attendue), Lux/Garen et les paires de
  référence du plan 26, 30 parties, 0 gel, chaque déplacement expliqué ; chaque question neuve est
  jouable par un humain dans un navigateur (le panneau de la 172 la rend sans code de plus, à
  vérifier par un parcours) ; `make db-e2e`, `make js-e2e-full`.
- **T6 — la documentation** : le bilan « ce qu'OGN laisse ouvert » du dossier de la 163 est réécrit
  au présent.

## Sortie attendue

Les cinq écarts fermés, ou nommés avec leur raison. Couverture inchangée. Un schéma possible
(n°1), avec son ADR.
