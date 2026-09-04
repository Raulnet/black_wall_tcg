# Task 72 — trois handlers : `gain_point` (194.1.c), `reveal` (424), `counter` (425)

**Cadrée le 2026-09-05, CINQUIÈME task du plan 7 (après la 71) — affectée à OPUS** (`opus-moteur`,
effort medium). Trois tranches **indépendantes, de la plus petite à la plus grande**, chacune
livrable et mesurée seule. **Le ⚖️ de règle sur `counter` est CONFIRMÉ par Raulnet le 2026-09-05 : `card_played` est émis à la RÉSOLUTION pour les sorts (419.4.a), mesuré seul avant le handler.** Zéro JS/CSS.

## Le fait

Trois effets « sans handler » retiennent chacun une poignée de cartes à leur seul motif
(`unsupported_effect` : `gain_point ×6`, `reveal ×7`, `counter ×7`), et le corpus en porte bien
plus loin dans la phrase (25, 33 et 11 nœuds) : chaque handler écrit fait aussi **changer de
motif** des cartes refusées plus profond, ce que la somme close publie.

```
194.1.c. [Players can gain points via] Spells, Triggered Abilities and Activated Abilities that
         instruct them to gain one or more points.
424.1.   Revealing is the act of presenting a card to all players from a zone that one or more
         players do not have access to the information of.  424.1.a.2 Cards remain in the zone…
424.1.b. Unless otherwise described, Revealed cards do nothing else beyond become temporarily
         known information to all players.
425.1.   Countering is the act of negating the execution, activation, or otherwise playing of a
         card or ability by a player.  425.1.a … cleared from the chain.  425.1.a.1 … placed in the trash.
425.1.b. A card that is Countered is not considered to have been played for abilities that
         trigger on cards being played.
419.4.a. Any such triggered abilities trigger when the act of playing the card has been
         completed by the resolution of the card.
```

## Mesure d'entrée (à rejouer)

Coverage 39 / 215 / 926, inert 7 ; listes 120 / 132 ; `unsupported_effect` 84 ; `game:measure`
Lux/Garen 24-6, 12 645 pas.

## Ce qui existe, `fichier:ligne`

- **le patron d'un effet**, mesuré sur `gain_xp` (task-61) : `Service/GameSetup/
  RiftboundEffectCompiler`, `Game/Effect/ExecutableEffect` (`GainXp :357`, `Predict :381`),
  `Game/Effect/EffectExecutor` (`:405-440`, le `match` exhaustif), et côté grammaire
  `EffectWrapperParser`, `EffectVerbMap`, `ActionEffectParser` — **déjà écrits** pour les trois :
  les nœuds existent ;
- `src/Plugin/Riftbound/Game/Player.php:127-131` `addPoints()` (docblock : « *Rule 468: Gain a
  Point through a Score* » — à élargir à la 194.1.c), ses trois appelants (`ScoreHolds.php:70`,
  `BurnOut.php:77`, `CombatProcess.php:692`) ; la 194.2 (gagner au Cleanup) est écrite (472) ;
- `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php:221` `Reveal` (« *aucun handler* »),
  `:175` `Chosen` ; `GameEvent.php:122` `CardPlayed` ;
- `src/Plugin/Riftbound/Game/Play/PlayCard.php:253-259` — **`card_played` est émis à la POSE**, et
  le commentaire le revendique (« *un sort contré aura bel et bien été joué* ») — **c'est faux au
  règlement** : la 419.4.a fait déclencher à la **résolution**, et la 425.1.b dit qu'un sort contré
  n'a **pas** été joué pour ces capacités. Le défaut est latent tant que rien ne contre ;
  `:1476-1500` `leavesChain()` — le site **unique** de sortie de Chain (Trash, ou Bannissement
  pour un Flow, 829.1.b.1) ;
- `src/Plugin/Riftbound/Game/Play/TargetRequirement.php:96-100` — `cardTypeIds`, `controller`,
  `atBattlefield`, `atSourceLocation`, `tag` : **aucun axe « sur la Chain »** ; `RiftboundTargetChoice::
  legalFor()` n'énumère que le Board ; la 355.9.c : un sort ne peut pas se cibler lui-même ;
- `.agent/moteur.md` : `reaction` (309.1.a) s'ouvre sur un sort finalisé qui *lingers* (359.3.c),
  et la politique CPU est `pass_always` dans **tous** les profils (`RiftboundSeatPolicyResolver::
  profile()`) — **aucun siège CPU ne contrera jamais** ;
- `EffectDictionary.json` : les trois entrées (`gain_point` : « *Increase a player's Point Total* »,
  aliases `score(s|d)` ; `reveal` : `amount`, `zone` ; `counter` : cible `card|ability`).

## Spécification — trois tranches, un commit chacune

### T1 — `gain_point` (194.1.c)

1. `ExecutableEffect::GainPoint` + bras + compilateur : `amount` constant (tous les nœuds du corpus
   sont à 1 — écrire pour N) ; **qui gagne** se lit sur `source` : `{role: controller}` et `null`
   → le contrôleur (« *you score* ») ; `{role: event_param, eventParam: player}` → le joueur que
   l'événement nomme ; `{role: target_binding}` → un **joueur désigné** (« *choose an opponent.
   They score* », Draven) — en Duel l'opposant est unique, donc la 355.10.d.2 tranche sans
   demander ; l'écrire pour ce cas, refuser nommément un binding qui n'est pas un joueur.
2. `Player::addPoints()` garde son plancher, son docblock cite la 194.1.c à côté de la 468. La
   victoire reste constatée au Cleanup (194.2, 472) — **rien de neuf**, un test le prouve : un
   point gagné en Main Phase qui atteint le Victory Score fait gagner au Cleanup suivant, pas avant.
3. Coverage : `gain_point` 6 → N, cartes entrantes, motifs suivants ; `game:measure` sur une
   paire dont une liste porte un « *score 1 point* » (balayer les 36).

### T2 — `reveal` (424)

4. `ExecutableEffect::Reveal` + bras + compilateur : « *Reveal N cards from the top of your Main
   Deck* » — les cartes **restent où elles sont** (424.1.a.2), l'effet **lie** les cartes révélées
   au `bindingId` du nœud (`reveal_target_1`) pour les instructions suivantes (« *…draw it* »,
   « *for each card with [Hidden]* »), et **rien d'autre** (424.1.b). Le patron du lien est celui du
   `predict` (436.1) : le dessus du deck relu en ordre de regard, jamais stocké.
5. **`reveal` passe d'`UnemittedEvent` à `GameEvent`** (`card_revealed`, avec les instances et le
   siège) — mesurer combien d'écoutantes existent ; si zéro, le `case` bouge quand même : un fait
   qui a lieu s'émet, c'est la doctrine d'`EventProducer`.
6. **Ce qu'un humain en voit** : rien dans `projection` — un état temporaire pendant une
   résolution, comme les cartes prédites (`.agent/plateau.md#predire-au-navigateur`). **Le journal
   le porte** : `session_decisions.detail` de la résolution liste les instances révélées, sans quoi
   le fait serait muet. Remontée au design nommée dans `.agent/plateau.md`, pas de JS.
7. Coverage : `reveal` 7 → N ; publier pour chaque carte le motif suivant — la plupart enchaînent
   un `draw` conditionnel sur le révélé (« *You may reveal a gear from among them and draw it* »),
   ce qui est un `choice` sur des cartes liées : **si `draw` sait lire un binding, elles entrent,
   sinon le dire**.

### T3 — `counter` (425), et la 419.4.a

8. **⚖️ n°1 — `card_played` est émis à la POSE, et la règle dit la RÉSOLUTION.
   Recommandation : déplacer l'émission à la résolution, pour les SORTS seulement**, avant le
   handler — et **mesurer ce déplacement seul** (Lux/Garen graine par graine, Lux Infinite/Zed) :
   un permanent résout dès sa finalisation (337.2), donc rien ne bouge pour les unités ; un sort
   voit ses écoutantes « *when you play a card* » se déclencher **après** sa résolution au lieu
   d'avant. C'est ce que la 419.4.a écrit, et le commentaire de `PlayCard.php:253` est à
   réécrire au présent. Écarté : garder l'émission et marquer l'item contré pour que les
   écoutantes l'ignorent — une seconde vérité sur « joué », et un chemin que la 419.4.b
   (« *Finalized* ») ne décrit pas.
9. **La cible est un item de la Chain** : `TargetRequirement` gagne un axe **`onChain`** (un
   sort Finalized sur la Chain, jamais la source elle-même — 355.9.c, ni une capacité pour les
   cartes qui disent « *spell* ») ; `RiftboundTargetChoice::legalFor()` énumère `chain.items[]` ;
   `awaiting.detail` `target` sert les candidates avec `location: chain` — le vocabulaire existe
   (`.agent/routing.md`, `chain` sans index). **Aucun schéma** : un item de la Chain est déjà décrit.
10. `ExecutableEffect::Counter` + bras + compilateur : l'item ciblé quitte la Chain par
    **`leavesChain()`** — le site unique : Trash (425.1.a.1), ou **Bannissement s'il avait été joué
    pour son Flow** (829.1.b.1 : « *not instructed by its own execution* » — un contre est exactement
    ça) ; ses coûts ne sont pas rendus (425.1.c) ; ses cibles et choix sont oubliés avec lui ;
    la 425.1.b est vraie **par le point 8** (rien n'a été émis). Un item Pending ne se contre pas
    (il n'est pas encore un Chain Item finalisé : 425.1 vise ce qui est sur la Chain) ; une
    **capacité** ciblée par « *counter an ability* » (deux nœuds `ability`) : écrire si le filtre le
    dit, sinon nommer.
11. **Qui contre** : personne côté CPU (`pass_always`), donc l'occupant est le **chemin HTTP** — un
    test fonctionnel : un sort finalisé de l'adversaire, un siège humain avec `[Reaction]`
    « *Counter a spell* » en main, `play:` → `target:` → résolution → l'item est parti, le sort
    contré est au Trash, **aucune** de ses écoutantes `card_played` n'a déclenché ; et un
    scénario `app:e2e:stage` (`contre-offert`) qui produit cet état, pour la vue qui viendra.
12. Coverage : `counter` 7 → N ; **les sept sont des `[Reaction]`** (vérifier) — elles entrent dans
    la liste « une unité sur le Board » ou dans une **troisième** liste (« un sort sur la Chain ») :
    la task le mesure et le dit.

### Mesures de fin

Par tranche : coverage avant/après (somme close par effet : `6 = …`, `7 = …`, `7 = …`), listes de
corpus, `GameEvent` (+1 `card_revealed`, et `card_played` **déplacé** : le dire dans le tableau),
**zéro schéma** (à vérifier pour T3 : l'axe `onChain` est un fait de compilation, pas de payload),
`game:measure` Lux/Garen graine par graine à **chaque** tranche, le point 8 mesuré **avant** le
point 10. `make test`/`test-suites-check`/`stan`/`cs`/`rules-check`/`db-e2e`. Documentation : ce
dossier ; `.agent/moteur.md` (le tableau des `kind` : `target` gagne une source « un sort sur la
Chain » ; « Ce que la Chain attend » : 425 écrite ; les déclenchements : 419.4.a) ; `.agent/
routing.md` (`target` : candidates `location: chain`) ; `.agent/plateau.md` (le révélé, remontée) ;
`.agent/database.md` (`session_decisions.detail` : les instances révélées) ; `EffectDictionary`
si une entrée bouge ; `make measures-index`.

## Hors périmètre — nommé

Une politique CPU qui **réagit** (contrer, ou jouer un `[Reaction]` quelconque) — le mur suivant
après la 69, à cadrer sur une mesure ; le rendu d'un révélé et d'un contre (JS) ; « *counter an
ability* » si le filtre ne le dit pas ; les `reveal` depuis la **main** d'un adversaire (`ogn-156`,
`ogn-192` : une zone privée d'en face, un `choice` masqué — la forme de la 422.1.a côté adverse,
à cadrer seule) ; `Chosen` (`unemitted_event: chosen ×10`) qui est un événement voisin et pas un
handler ; tout JS/CSS.
