# Task 136 — CHOISIR dans un lot REGARDÉ (424, 436, 355.3) : « *Reveal the top 2 cards of your Main Deck. You may play one. Then recycle the rest.* » — cinq cartes, la composition de la 99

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
(`.agent/moteur.md#le-play-en-resolution`, la 88 le nomme `play:pool_selection` ; la 129 a mesuré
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
6. Documentation : ce dossier ; `.agent/moteur.md#reveler-une-main-un-regard` (la composition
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
