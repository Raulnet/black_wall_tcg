# Task 65 — `[Flow]` (829) et le Trash comme TROISIÈME zone d'origine (419.1.a)

**Cadrée le 2026-09-04, QUATRIÈME task du plan 6 (après la 64) — affectée à OPUS** (`opus-moteur`,
effort medium). **Les quatre ⚖️ de ce dossier sont CONFIRMÉS par Raulnet le 2026-09-04.**
Aucun prérequis de task : ce qu'elle ouvre est une ZONE, et c'est la task que
`.agent/moteur.md` nomme depuis la task-04 (« *une seconde zone d'origine dans `PlayCard::begin()`* »)
et que `.agent/plateau.md#refonte-chaine-et-trash` attend comme producteur. **Discipline de
contexte** : jamais un fichier >400 lignes ni une sortie volumineuse en entier ; `grep`/`sed -n` par
tranches ≤ 80 lignes ; coverage par `--format=json --output=fichier` + script filtré ; `make test` par
`tail -6` ; grouper les commandes indépendantes dans UN appel. **Règle transverse** : rejoue la mesure
d'entrée ; contradiction de périmètre → arrêt et rapport. Les mesures s'écrivent dans **ce dossier**
(`## Mesures`), `.agent/mesures.md` est un index généré. **Trois tranches** : l'origine et Flow, le
jeu depuis le Trash par un EFFET, la mesure — chacune se livre et se mesure seule.

## Le fait

```
829.1.    Flow is a passive ability keyword.        829.1.a. Flow is present on Spells.
829.1.b.  "You may play this from your trash for its flow cost. Then banish it."
829.1.b.1 (le bannissement est un delayed replacement effect : si le sort quitterait la Chain après
          être devenu un Finalized Chain Item, et que ce départ n'est pas instruit par sa propre
          exécution, il est banni à la place)
829.1.b.2 Playing a card for its Flow cost doesn't change the timing or permissions of the card,
          only the zone it may be played from.
829.1.c.  formatted "Flow [Cost]".   829.1.c.1 an ALTERNATIVE cost, replacing the base cost, paid
          during finalization.   829.1.c.2 may include non-resource costs.
829.1.c.3 (plusieurs instances de Flow : le contrôleur choisit le coût au moment de jouer)
829.2.    Flow is a characteristic of the Spell (référençable).
419.1.a.  By default, a player can only Play cards from their hand or their Chosen Champion zone.
419.3.a-c (jouer PENDANT une résolution : une Limited Action ; toutes les étapes normales ;
          aucune carte éligible → rien ne se passe, la résolution continue)
383.2.c.1 (la zone où une déclenchée est ACTIVE — exemple : Immortal Phoenix, active au Trash)
108.2.d.  Cards in a player's Trash are Public Information.
354.1.    Move the card from its current zone to the Chain.
```

**Flow n'est PAS un mot-clef nu** : l'artefact l'encode comme une CAPACITÉ, `alternate_play_cost`
avec `keywordId: flow`, `costs`, `fromZone: {zoneId: trash, owner: controller}` et `thenBanish:
true` — tout ce que 829.1.b et 829.1.c disent est déjà dans le nœud. Le refus courant n'est donc pas
`unsupported_keyword` mais **`unsupported_ability: alternate_play_cost`**, et le point à écrire est
une ORIGINE, pas une grammaire.

**Trois familles jouent depuis le Trash, et l'origine les ouvre toutes** : les sorts à Flow (le
joueur DÉCIDE, depuis l'offre), les cartes qu'un EFFET rejoue (« *play me from your trash* », une
instruction `play` à `fromZone: trash`), et une PERMISSION globale (`Endless Riches`, « *You may
play cards from your trash* »). Cette task écrit les deux premières.

## Mesure d'entrée (2026-09-04, `main` `90ed1df` — à REJOUER après le merge de la 64)

Coverage de sortie de la task-60 : **32 / 185 / 963**, `inert` 7, listes 96 / 105 ; les 61-64
déplacent tout.

| Ce qui joue depuis le Trash | Compte | Refus courant |
|---|---|---|
| **Flow imprimé** (`alternate_play_cost`, 15 sorts `ven-`) | **15** | `unsupported_ability: alternate_play_cost` |
| Flow ACCORDÉ (`Kennen, Storm of Shuriken` ×2 : « *give a spell in your trash [Flow]…* ») | 2 | `unsupported_keyword: grant_keyword:flow` — et une zone hors Board |
| Flow RÉFÉRENCÉ (`Stargazer` : « *Spells with [Flow] you play from your trash cost 2 less* ») | 1 | un `cost_modifier` dont le filtre lit l'ORIGINE |
| **`action: play` à `fromZone: trash`** (`Immortal Phoenix`, `Death from Below`, `The Harrowing`, `Soulgorger`, `Spectral Matron`, `Kai'Sa, Evolutionary` ×2, `Fizz, Trickster`, `Glasc Mixologist`, `Rumble, Hotheaded` ×2, `Last Rites`, `Heedless Resurrection`, `Undying Loyalty`, `Undying Legion`, `Endless Riches`) | **16** | plus profond, par carte |

(Les « 18 cartes » de `.agent/plateau.md` comptaient les artefacts qui CITENT le mot ; 31 artefacts
portent un `play` à `fromZone: trash` au total.)

**Six faits du moteur** (`fichier:ligne` sur `main`) :

- `PlayCard::fromOrigin()` (`:1553`) boucle sur **exactement deux** zones, `hand` et `championZone`,
  et refuse sous `RefusalCode::NotInHand` (419.1.a) ; `begin()` (`:201-226`) retire la carte de la
  zone où il l'a trouvée et écrit `ChainItem(origin: $origin->id)` — **un seul point à étendre** ;
- **`originZone()` (`:1281`) est BINAIRE** : tout ce qui n'est pas Champion Zone revient en MAIN. Une
  reprise (444.2.a, 358.5) d'un sort joué depuis le Trash le rendrait en main — une carte de plus,
  sans une erreur. C'est le défaut que l'extension DOIT corriger en même temps ;
- `RiftboundPlayableCards::verdicts()` (`:188-197`, `#deux-origines`) énumère main + Champion Zone ;
  `RiftboundSeatGestures` dérive les gestes des actions offertes, sans notion de zone ; et la
  projection sert **déjà** `seats[i].trash` en entier aux deux sièges (108.2.d) avec `gestures: []`
  posé sur tout nœud à `instanceId` — **rien à câbler côté projection**, l'offre suffit ;
- `ChainItem::$origin` est un `?ZoneId` (schéma 1.14) : `trash` y est une VALEUR DE PLUS dans un
  champ existant → **le schéma monte** (ADR 0023/0027 : une valeur de plus monte comme une clef) ;
- `ZoneId::Banishment` existe, `ZoneTransfer::into()` sait y déposer ; aucun écrivain ne bannit un
  sort à sa sortie de Chain ;
- **le Trash n'écoute pas** (383.2.c.1, `.agent/moteur.md` « *les zones qui écoutent* ») :
  `Immortal Phoenix` (« *When you kill a unit with a spell, you may pay [1][Fury] to play me from your
  trash* ») ne partirait jamais. `SuspendedResolution` dit ce qui manque au rejeu pendant une
  résolution : « *une pile de continuations* » — que cette task ÉVITE en bornant (point 6).

**Et un fait de front, tranché d'avance** : `trash.js` liste et n'envoie rien, et la décision du
2026-09-03 est « *zéro ligne de JS ni de CSS tant que la spécification n'existe pas* »
(`.agent/plateau.md#refonte-chaine-et-trash`). Cette task livre la RÈGLE, le chemin HTTP et le
siège CPU ; le geste humain à l'écran attend la spécification, et la donnée qu'elle attend
(`gestures` sur les cartes du Trash) sera servie ici.

## Références

`PlayCard::begin()`/`fromOrigin()`/`originZone()` (419.1.a, 358.5), `ChainItem::$origin` (1.14),
`Boardgame::SCHEMA_VERSION` (1.31 → 1.32, ADR 0023/0027/0029), `RiftboundPlayableCards::verdicts()`
`#deux-origines`, `RiftboundPlayableCard`, `CostResolver::totalFor()` (356 : une remise s'applique
SUR le coût alternatif), `CardCost`/`isRepresentable()`, `ZoneTransfer::into()` + `ZoneId::Banishment`,
la sortie de Chain d'un sort résolu (359.3, le site qui envoie au Trash), `EffectExecutor` + le handler
`play` (s'il existe : mesurer ; sinon `unsupported_effect: play`), `SuspendedResolution` (1.15, le rang
et le compte dû), `RiftboundTriggerDetector` + `TriggerListener` (les zones qui écoutent),
`GameEvent::looksBack()` (359.3.e.13, « *it had* »), `RiftboundSessionProjection` (`seats[i].trash`,
la passe `pose()`), `EffectCompilationRefusal::UnsupportedAbility`, `InteractionIndexBuilder` (connaît
déjà `alternate_play_cost`). Règles : 829, 419.1.a, 419.3, 383.2.c.1, 108.2.d, 354.1, 356, 358.5,
359.3, 135.2.e.5, 163.2.b.

## Spécification

### T1 — la troisième origine, et Flow

1. **`PlayCard::fromOrigin()` gagne le Trash** — mais SEULEMENT pour une carte que l'offre y a
   nommée : une carte au Trash n'est pas jouable parce qu'elle y est, elle l'est parce qu'un Flow (ou
   un effet, T2) le permet. Le refus garde `NotInHand` pour la main et gagne un code fermé pour le
   Trash (`not_playable_from_trash`, 419.1.a) — `RefusalCode` est un vocabulaire fermé, une valeur de
   plus s'écrit. **`originZone()` cesse d'être binaire** : un `match` sur `ZoneId` qui LÈVE sur une
   origine inconnue (la stance du `default` de `performEngineStep()`), et un test tient la reprise
   d'un sort joué depuis le Trash → il y REVIENT (358.5), avec ses runes.
2. **L'offre énumère les sorts du Trash qui portent un Flow**, au prix du Flow (829.1.c.1, un coût
   ALTERNATIF : `CostResolver::totalFor()` prend le coût du nœud à la place de l'imprimé, puis 356.3
   et 356.4 s'appliquent dessus — `Stargazer` est une remise de la 356.4 dont le filtre lit l'origine :
   **mesurer** si `CostModifierShape` sait l'exprimer, sinon la nommer). `play:{instance}` depuis le
   Trash compose le MÊME identifiant que depuis la main — c'est l'origine qui change, pas le geste.
   829.1.c.2 (coûts non ressource dans un Flow) : mesurer les 15 ; une forme que `CardCost` ne
   représente pas → non offerte, motif nommé.
3. **⚖️ n°1 — se souvenir qu'un sort a été joué POUR SON FLOW. Tranché : un champ de plus sur
   `ChainItem`, `alternateCost: ?string` (valeur fermée `flow`), schéma 1.32 (la 61 a pris la 1.31, `suspended.stage: predict`).** Ce n'est pas
   redérivable de `origin: trash` seul : `Endless Riches` et les 16 rejeux d'effet jouent depuis le
   Trash SANS bannir. Un payload 1.31 signifie « aucun sort n'a été joué pour un coût alternatif ».
   `.agent/database.md` gagne sa ligne, l'ADR son numéro.
4. **Le bannissement** (829.1.b.1) : au site unique où un sort résolu quitte la Chain (359.3), si
   `alternateCost === flow` → `ZoneTransfer::into(Banishment)` au lieu du Trash. La réserve
   « *unless instructed by its own execution* » n'a aucun occupant parmi les 15 (aucun ne se rejoue
   lui-même) : vérifier, nommer. Une reprise (358.5) N'EST PAS une sortie après finalisation : la
   carte revient au Trash, pas au Bannissement.
5. **`unplayable` sur une carte du Trash : ABSENT.** Les verdicts n'existent que pour la main, le
   Chosen Champion et une activation restreinte (`.agent/routing.md`) ; une carte du Trash sans Flow
   n'a pas de question, et une carte à Flow impayable a ses `gestures` vides — « un geste sans verdict
   est absent, jamais grisé sous un motif fabriqué ». Ce que ça coûte à l'écran est nommé dans la
   remontée, pas contourné ici.

### T2 — jouer depuis le Trash par un EFFET, borné à la DERNIÈRE instruction

6. **⚖️ n°2 — le rejeu pendant une résolution (419.3). Tranché : écrit SEULEMENT quand `play` est
   la DERNIÈRE instruction de l'effet** — la résolution se termine, puis `PlayCard::begin()` ouvre
   depuis le Trash avec le coût que le nœud porte (`Death from Below` : « *for [rainbow]* »). Aucune
   pile de continuations : ce qui suivrait le `play` n'existe pas. **Mesurer** combien des 16 sont
   dans ce cas (attendu : la majorité — `Immortal Phoenix`, `Death from Below` le sont) ; les autres
   restent refusés sous `play:not_last_instruction`, un motif nommé. Le handler `play` de
   `EffectExecutor` (effectId `play`, `reference: self`, `fromZone: trash`) — s'il n'existe pas, il
   naît ici, borné à cette forme ; `fromZone` autre que `trash` → refus nommé.
7. **⚖️ n°3 — `alternateCost {power: 1, domain: null}` sur un coût de JEU se lit comme [A]
   (135.2.e.5 : Power de n'importe quel domaine ; 135.2.e.6.b). Tranché : oui.** La note de
   `.agent/moteur.md` (« *`null` ne distingue pas Universal d'un domaine non dit* ») portait sur une
   lecture sans règle ; la 135.2.e.5 en est une. Un `domain: null` sur `power` est payable par tout
   Power — `PaymentSolver` doit le savoir (aujourd'hui il ÉCARTE l'Universal de ses sources, 163.2.b :
   c'est la source qui était écartée, pas le coût ; vérifier que payer un [A] avec une rune de domaine
   passe). Cette lecture vaut aussi pour la task-63 (⚖️ n°2 de son dossier, la même règle).
8. **⚖️ n°4 — le Trash ÉCOUTE, dérivé de l'effet. Tranché : une déclenchée dont l'effet joue `self`
   depuis le Trash est ACTIVE au Trash** (383.2.c.1 — l'exemple de la règle EST `Immortal Phoenix`).
   `.agent/moteur.md` refusait d'ouvrir le Trash parce que « *l'artefact ne dit pas laquelle* » ; ce
   nœud-là le DIT. La porte est étroite : `TriggerListener` n'écoute depuis le Trash que les
   capacités de cette forme — un sort n'y écoute pas son `card_played`, la 383.4.a tient. Le
   *look-back* d'une carte qui vient de MOURIR (« *even if the unit killed was itself* ») est déjà
   `GameEvent::looksBack()`. `Death from Below` (« *if it **had** 3 [M] or less* ») lit la Might d'une
   unité déjà au Trash : mesurer si `looksBack()` porte la Might observée ; sinon, refus nommé.
9. **Le coût optionnel du rejeu** (« *you may pay [1][Fury] to play me* ») est la 383.3.a de la
   task-52 (`basecost:pay:`/`basecost:decline:`) : rien de neuf, la déclenchée est une déclenchée.

### T3 — la mesure

10. Coverage avant/après avec la somme close **15 + 16** (Flow / rejeu), `inert`, les deux listes de
    corpus — **la liste « plateau vide » GRANDIT pour la première fois d'une zone** : un sort à Flow au
    Trash est jouable sans rien sur le Board. `GameEvent` inchangé, `Boardgame` **1.32**. `game:measure`
    Lux/Garen graine par graine + une paire `ven-` choisie pour ses Flow (balayer les 36 listes) :
    publier les sorts joués depuis le Trash par partie, les bannissements, et la longueur — un siège
    `first_play_then_first_move` qui voit son Trash a plus de coups, donc les parties changent. `make
    test`/`test-suites-check`/`stan`/`cs`/`rules-check`/**`db-e2e`** (la projection sert un champ
    de plus : `gestures` non vides sur `seats[i].trash`).
11. Documentation : ce dossier, `.agent/database.md` (schéma 1.32, l'ADR), `.agent/moteur.md` (« les
    zones qui écoutent » : le Trash y entre pour UNE forme ; `Death from Below` et `Immortal Phoenix`
    sortent de la colonne « ce qui le débloque »), `.agent/routing.md` (`gestures` sur le Trash ;
    `chain.items[].origin` peut valoir `trash`), `.agent/plateau.md#refonte-chaine-et-trash` (la
    troisième ligne du tableau a son producteur — la spécification peut partir de ce qui est servi),
    `make measures-index`.

## Hors périmètre — nommé

`Kennen` (accorder Flow à une carte AU TRASH — une caractéristique lue hors Board, la stance `Jax`
de la 61) ; `Endless Riches` (une permission globale `static:permission`, 17e forme — nommée, à
cadrer seule) ; `Stargazer` si `CostModifierShape` ne sait pas lire une origine (mesuré en T1) ;
829.1.c.3 (plusieurs Flow sur une carte, aucun occupant) ; les rejeux dont `play` n'est PAS la
dernière instruction (la pile de continuations, `SuspendedResolution`) ; `Vi, Destructive` et
`Last Rites` (recycler DEPUIS le Trash comme coût — les deux premières lignes du tableau de
`#refonte-chaine-et-trash`, une attente `choice` sur le Trash : une task à part, après la
spécification) ; `unemitted_event: recycle` ; tout JS/CSS (décision du 2026-09-03).
