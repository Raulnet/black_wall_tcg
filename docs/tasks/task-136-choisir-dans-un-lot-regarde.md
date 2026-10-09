# Task 136 — CHOISIR dans un lot REGARDÉ (424, 436, 355.3) : « *Reveal the top 2 cards of your Main Deck. You may play one. Then recycle the rest.* » — cinq cartes, la composition de la 99

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 12 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-16, plan 21 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-16, « ok cadre le plan 21, on suit les recommandations en A »).** Zéro JS/CSS, **aucun
schéma** : rien du lot n'est stocké — il se relit du dessus du deck à chaque question, la stance de
la 99 (⚖️ n°3, option A) et de la 436.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `a67d6880`, 2026-09-16)

| Refus | Carte | Le texte | Ce que le lot devient |
|---|---|---|---|
| `unsupported_effect:optional:play:pool_selection` | `Rek'Sai, Swarm Queen` (sfd-170-221, -a) | *When I attack, you may reveal the top 2 cards of your Main Deck. You may play one. Then recycle the rest. If the played card is a unit, you may play it here.* | un `play` (88) d'UNE carte du lot, le reste recyclé ; « *here* » = 359.3.f.1 |
| | `Void Burrower` (sfd-187-221, Legend) | *When you conquer, you may exhaust me to reveal the top 2 cards of your Main Deck. You may play one. Then recycle the rest.* | idem, sous un coût de base `exhaust` (383.3.a — écrit) |
| | `Void Rush` (sfd-188-221, sort) | *Reveal the top 2 cards of your Main Deck. You may play one of them, reducing its cost by [2]. Draw any you did not play this way.* | un `play` à REMISE (`costReduction`, 88), le reste PIOCHÉ (413) |
| `place_in_zone:pool_selection` (129) | `Stacked Deck` (ogn-183-298, sort) | *Look at the top 3 cards of your Main Deck. Put 1 into your hand and recycle the rest.* | UNE carte en main (`PlaceInZone(hand)`, 129), le reste recyclé — un regard PRIVÉ (108.2.a) et non une révélation |

Le refus dit ce qui manque : « *une carte choisie parmi un lot que `reveal` vient de montrer* »
(`src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md#le-play-en-resolution`, la 88 le nomme `play:pool_selection` ; la 129 a mesuré
que le nœud de `Stacked Deck` porte `target: null` **et** aucune liaison vers le lot). La 99 a
écrit la forme voisine — « *Look at the top N, you may reveal one from among them and draw it,
then recycle the rest* » (424.4.a) — comme une **COMPOSITION** de deux arrêts existants : un
`predict` sans question, un `ResolutionCost` nu, puis l'arrêt de la 436.1 au même rang
(`#reveler-une-main-un-regard`). Ce qui manque ici est **le geste après le choix** : jouer (88) ou
mettre en main (129) au lieu de piocher — et le lot peut être RÉVÉLÉ (424.1, public) ou seulement
REGARDÉ (108.2.a, privé), ce qui décide du masquage.

## Ce qui existe, `fichier:ligne`

- `#reveler-une-main-un-regard` (99) — la composition, `EffectExecutor::reveal()` `:1007`,
  `SuspensionStage::Predict` (436.1, `RiftboundPredictChoice`, `predict:{rang}:keep`), le
  `ResolutionCost` nu (83, `rescost:accept/decline`), `LimitedPlay` `#deux-questions-un-rang` (88 —
  deux questions au même rang, l'une après l'autre) ;
- `LimitedPlay` (88 — un PERMANENT joué en résolution, `ignoresCost` / `costReduction` par le site
  unique 356 ; un SORT reste `play:spell`, 124 T2 : ce qui manque n'est plus la pile) ;
  `PlayDestinations::forToken()` / la 355.2.a (la case, « *here* » 359.3.f.1) ;
- `PlaceInZone` (129, `PlacementDestination::Hand`), `Recycle` (416), `Draw` (413) ;
- `TargetRequirement::$zone` (88 — la zone balayée ; le lot n'est pas une zone, c'est un
  PRÉFIXE du Main Deck : N cartes du dessus, en ordre de regard) ; `RiftboundTargetView` ;
- `.agent/routing.md` (`choice` 436.1 — `{stepIndex, remaining, source, candidates[]}`, MASQUÉ ;
  une main révélée ne se masque pas, 424.3.a) ; ADR 0065.

## Spécification — deux tranches, un commit chacune

### T1 — le choix dans le lot, puis le geste

1. **⚖️ n°1 — le lot est un PRÉFIXE du Main Deck relu à chaque question, jamais stocké, et le
   choix est un `choice` dont les candidates sont ce préfixe** : **option A** — un pas
   `reveal`/`look` de N cartes suivi d'un pas « *play / put one of them* » compile en la
   composition de la 99 : le regard (un `predict` sans question — ou un `reveal` public, 424.1),
   puis au rang du geste un arrêt `SuspensionStage::Predict` réemployé avec un SECOND énumérateur
   (la stance de la 88 pour `Location`) dont les candidates sont les N cartes du dessus **en ordre
   de regard** (`RiftboundPredictChoice` les sert déjà ainsi), `remaining: 1`, et la réponse
   `predict:{rang}:keep` pour « *you may* … aucune » (436.1.a lue pour la 99 : zéro est une
   réponse) ; la carte choisie va où le pas dit — un `play` (88 : un permanent, vers la Base ou
   « *here* » ; un sort → `play:spell`, refus nommé par CARTE et non par famille) ou la main
   (`PlaceInZone(hand)`, 129) —, puis « *the rest* » est recyclé (416) ou pioché (413, Void Rush)
   depuis le préfixe **moins** la carte partie (ce que la table de la 355.15 sait déjà dire, 99).
   **Le masquage suit la FORME du regard** : `reveal` (424.1, « *to all players* ») sert les
   candidates aux DEUX sièges — la stance de la main révélée (424.3.a, 99) — ; `look` (108.2.a)
   les sert au seul siège attendu (436). **Aucun schéma** : rien n'est stocké, le dessus se
   referme tout seul. **Option B** — une zone transitoire « lot révélé » : un état de plus pour
   des cartes qui n'ont pas quitté leur zone (424.1.a.2).
2. **⚖️ n°2 — « *reducing its cost by [2]* » et « *you may play it here* » sont les termes de la
   419.3.b que la 88 porte déjà** : **option A** — `costReduction` (356.4.a bornée 356.6) et une
   destination `here` (359.3.f.1, la Location de la source ; « *if the played card is a unit* » =
   une condition sur le TYPE de la carte choisie, `BoundObjectMatches` 127) entrent par les champs
   de `LimitedPlay` sans une ligne de plus ; un « *you may play it here* » qui ne vise pas
   d'unité (Rek'Sai sur un gear/sort) retombe sur la 355.2.a. **Option B** — refuser les termes :
   Void Rush et Rek'Sai resteraient dehors pour deux champs qui existent.
3. **La politique CPU** : `keeps_top_card` répond `keep` (« aucune ») à chaque question — l'aveu de
   la 61, publié : un siège CPU ne joue jamais une carte du lot. ADR 0065 ;
   `MechanicsAndDecisionAreDecoupledTest` vert.
4. Tests : Void Burrower — accepter le coût, deux cartes révélées aux DEUX sièges, une unité
   choisie entre à la Base au prix zéro plus surcoûts ? (non : Void Burrower ne dit pas
   « ignoring » — au prix NORMAL, 356 — mesurer ce que le nœud écrit), l'autre recyclée ; `keep` →
   les deux recyclées ; Void Rush — la remise de 2, la carte non jouée PIOCHÉE ; Rek'Sai — une
   unité choisie « *here* » (au Battlefield de Rek'Sai), un sort choisi refusé par son nom ;
   Stacked Deck — trois regardées au seul siège attendu, une en main, deux recyclées, un `keep`
   impossible (« *Put 1* » n'est pas un « you may » — 422.4 par analogie : mesurer si la grammaire
   le dit) ; un CPU garde tout.

### T2 — la mesure

5. `make effects-coverage` avant/après (relire l'état réel de `main`), la somme close des cinq, le
   backlog (`play:pool_selection` et `place_in_zone:pool_selection` à zéro ou nommés par carte) ;
   **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen (**14-16,
   17 226 pas**) et une paire qui porte Rek'Sai, Void Burrower ou Void Rush ; 0 gel ; le compte de
   questions posées et de `keep`. **`make db-e2e` dans la batterie.**
6. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#reveler-une-main-un-regard` (la composition
   gagne deux sorties : jouer, mettre en main) et `#le-play-en-resolution` (`play:pool_selection`
   tombe ou se réduit) ; `.agent/routing.md` si la forme servie change ; `.agent/plateau.md` —
   `#predire-au-navigateur` gagne une ligne (le lot révélé aux deux sièges, zéro JS) ;
   `make measures-index`, `make rules-index GAME=riftbound`.

## Hors périmètre — nommé

- **un SORT choisi dans le lot** (`play:spell`, 124 T2) — refusé par carte ;
- **« *Draw any you did not play this way* » si la carte choisie est jouée par un `play` qui
  SUSPEND** (une case à nommer) : deux arrêts au même rang, la stance de la 88 — mesurer, nommer
  si ça bute ;
- **une politique CPU qui choisit** — ADR 0065 ; **la porte navigateur** — remontée consignée.

<a id="mesures"></a>
## Mesures

Rejouées dans le worktree `agent-task-136` (base `748fca20`), le 2026-09-16.

### Couverture — `make effects-coverage`

| | jouables avec effet | exécutables sans effet | refusées | déclencheurs inertes |
|---|---|---|---|---|
| **avant** (`748fca20`) | 106 | 547 | **527** | 4 |
| **après** (T1) | **108** | **550** | **522** | 4 |

**−5 refus, et ce sont exactement les cinq cartes du cadrage** — la somme est CLOSE :

| Carte | Refus d'avant | Où elle passe |
|---|---|---|
| `Rek'Sai, Swarm Queen` (sfd-170-221) | `unsupported_effect:optional:play:pool_selection` | jouable avec effet |
| `Rek'Sai, Swarm Queen` (sfd-170a-221) | idem | jouable avec effet |
| `Void Burrower` (sfd-187-221) | idem | exécutable sans effet (une Legend ne se joue pas, 107.4.d) |
| `Void Rush` (sfd-188-221) | idem | exécutable sans effet (sort ciblé — la 355.8 la garde hors de la liste du plateau de balayage) |
| `Stacked Deck` (ogn-183-298) | `place_in_zone:pool_selection` | **jouable avec effet** |

**LES DEUX REFUS RESTENT ÉCRITS ET N'ONT PLUS AUCUN OCCUPANT**, mesuré :
`var/mechanics-backlog-riftbound.md` ne porte plus une seule ligne `pool_selection`. Ils gardent
leur site — un `fromAmong` **hors** de cet idiome, ou un `place_in_zone` sans cible qui ne suive
pas un regard, restent dehors et le disent.

### Ce que le CPU en fait — `riftbound:game:measure`, 30 parties, graines 1..30

**Paire de référence — `Lux Proving Grounds` / `Garen Proving Grounds` : RIEN NE BOUGE.**

| | victoires | pas | par graine |
|---|---|---|---|
| avant (référence) | 11-19 | 18 369 | — |
| après | **11-19** | **18 369** | identique graine par graine |

C'est le résultat attendu et il vaut d'être publié : **aucune des deux listes ne porte l'une des
cinq cartes**, donc une tranche qui aurait déplacé ce nombre aurait déplacé autre chose que ce
qu'elle annonce.

**Seconde paire — `Kennen Draft` / `Zed Lex 1`**, choisie parce que les deux listes portent
`Stacked Deck` :

| | victoires | pas | `place_in_zone:hand` | `predict` |
|---|---|---|---|---|
| avant (`748fca20`, src rebasculé) | 25-5 | 13 227 | **0** | 26 |
| après | 25-5 | **13 254** | **85** | 19 |

**0 gel, 30/30 terminées des deux côtés.** L'issue ne bouge pas, la trajectoire si : 85 résolutions
de `Stacked Deck` qui n'avaient pas lieu, +27 pas, et 7 `[Predict N]` de moins — un effet de
trajectoire et non une mécanique qui change, les deux `predict` n'ayant rien à voir avec le lot.

**Questions posées et réponses, sur la seconde paire** (`session_decisions`, dernier run) :

| Question | posées | `keep` | une carte prise |
|---|---|---|---|
| un LOT regardé (424/436, `Stacked Deck`) | **85** | **0** | **85** |
| une prédiction (`[Predict N]`, 436.1) | 19 | 19 | 0 |

**Le zéro de la première ligne est une RÈGLE et non un aveu** : « *Put 1 into your hand* » n'est pas
un « *you may* », donc `predict:{rang}:keep` n'est **pas offert** — et c'est un défaut que la mesure
a levé (voir plus bas).

**⚠️ TROIS DES CINQ CARTES NE SONT DANS AUCUNE DES 37 LISTES**, mesuré : `Rek'Sai, Swarm Queen`
(les deux impressions), `Void Burrower` et `Void Rush`. Aucune partie CPU ne peut donc exercer le
`play` depuis un lot, la destination « *here* » ni la remise de `[2]` — ce sont les tests unitaires
et les tests de forme qui les tiennent, et l'écart est nommé plutôt que promis.

<a id="le-defaut-que-la-seconde-paire-a-leve"></a>
### Le défaut que la seconde paire a levé — une politique qui répondait hors de l'offre

`keeps_top_card` rendait `predict:{rang}:keep` **sans regarder l'offre** (task-61), ce qui était
exact tant que la 436.1.a était la seule source de l'arrêt : « *any number of them* » y met
toujours la sortie dans l'offre. Un lot NON optionnel n'en a aucune — « *Put 1 into your hand* »
(124) ne se décline pas —, donc le siège CPU répondait un identifiant que l'offre ne portait pas,
et `Stacked Deck` résolvait en **ne prenant rien** : moins que la carte n'ordonne, sans erreur et
sans trace. Mesuré sur le premier passage de la seconde paire — **77 résolutions, zéro carte prise**.

Deux corrections, et elles disent deux choses différentes :

- **la POLITIQUE garde quand elle peut et prend la première sinon**
  ({@see \App\Plugin\Riftbound\Game\Decision\Predict\KeepsTopCardPolicy} `#une-offre-doit-etre-vraie`) :
  son aveu porte sur ce qu'elle **choisit** parmi les candidates, jamais sur le droit de ne rien
  faire. Elle lit l'offre qu'elle a déjà — aucune vue ne change (ADR 0065) ;
- **la RÈGLE refuse « aucune » sur un lot non optionnel** (`PlayCard::takeFromPool()`), avec son code
  fermé (`ActionNotOffered`) : une liste peut être contournée, une règle non.

### Batterie

| Commande | Verdict |
|---|---|
| `make test` | **3 479** tests, OK |
| `make stan` | OK, baseline inchangée |
| `make cs-check` | 0 fichier à corriger |
| `make test-suites-check` | 3 479 = 2 565 + 273 + 507 + 134 |
| `make js-e2e` | **68 passed** — aucun geste de plus, graine inchangée |
| `make rules-check` | OK |

## Journal des .agent

- `.agent/moteur.md` `#choisir-dans-un-lot-regarde` — la composition de la 99 gagne DEUX sorties
  (jouer, mettre en main), le pas unique, le masquage par la forme du regard, et les deux ⚖️ ;
  `#le-play-en-resolution` et la section `#une-carte-change-de-zone` notent que leurs deux refus
  `pool_selection` n'ont plus d'occupant ;
- `.agent/routing.md` — le genre `choice` gagne une **NEUVIÈME** source, et c'est la seule dont le
  masquage dépende de ce que la carte a fait avant de demander ;
- `.agent/plateau.md` `#predire-au-navigateur` — la porte navigateur manque pour un lot regardé,
  avec les deux différences que l'écran devra porter (des candidates parfois publiques, un
  renoncement parfois absent).

## Hors périmètre — tenu

- **un SORT choisi dans le lot** reste refusé (`play:spell`), et le moteur offre moins que la carte ;
- **« *Draw any you did not play this way* » quand le `play` SUSPEND** : mesuré plutôt que nommé — le
  `play` d'un lot pose sa seconde question (la case, 355.2.a) **après** que « *the rest* » est parti,
  donc les deux arrêts du rang restent séquentiels et rien ne bute ;
- **zéro ligne de JS ou de CSS**, la remontée est consignée.
