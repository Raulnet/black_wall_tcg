# Task 99 — RÉVÉLER (424) : la main d'un autre puis une carte, et « *look at the top N, you may reveal one and draw it* »

**Cadrée le 2026-09-07, plan 14 (la première) — affectée à OPUS** (`opus-moteur`, effort medium, en
worktree, un seul agent, une commande à la fois). **Trois ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A).** Zéro JS/CSS,
**aucun schéma** : une révélation n'est que de l'information temporairement connue (424.1.b), un
regard sur le dessus du deck se relit (436, la stance de `RiftboundPredictChoice`).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `1918e8a6`, 2026-09-07)

Deux lignes, **14 cartes**, deux formes qui n'ont chacune qu'un manque :

| forme | ligne | cartes | ce que la carte écrit | ce qui manque |
|---|---|---|---|---|
| **(a) la main d'un AUTRE révélée, puis une carte choisie par MOI** | `reveal.from:hand` — 6 | Decree of Strength `ven-085-166`, Mindsplitter `ogn-192-298`, Sabotage `ogn-156-298`, Insightful Investigator `unl-135-219`, Bone Skewer `unl-139-219`, Scuttle Crab `unl-053-219` | « *They reveal their hand. Choose a card from it, and they discard that card* » | `revealCount()` ne compile que le dessus du Main Deck ; le `choose` qui suit a `zone: hand` du joueur lié — **la 97 a tout posé** (le joueur, `EffectStep::$actorStep`, la grammaire du « from it ») |
| **(b) regarder le dessus de MON deck, en révéler une (optionnel), la piocher, recycler le reste** | `optional:reveal` — 8 | Double Trouble `unl-032-219`, Fate Weaver `unl-064-219`, Ivern `unl-051-219`/`051a`, Ornn `sfd-058-221`/`058a`, Rift Herald `unl-179-219`/`179a` | « *Look at the top 4 cards of your Main Deck. You may reveal a gear from among them and draw it. Then recycle the rest.* » | `predict` (le regard, 436.1) → `optional{reveal fromAmong}` → `draw` de CETTE carte → `recycle` du reste : les huit sont **structurellement identiques**, et le refus est `reveal.target:from_among` enveloppé |

Ivern et Ornn sont les deux cartes que la 95 a fait descendre ici. La 383.3.a.3 cite Ornn mot pour
mot pour son « *you may* » **en résolution**.

```
424.1.    Revealing is the act of presenting a card to all players from a zone that one or more
          players do not have access to the information of.
424.1.a.2 Cards remain in the zone they are being Revealed from.
424.1.b.  Unless otherwise described, Revealed cards do nothing else beyond become temporarily
          known information to all players.
424.3.a.  … "Choose an opponent and reveal your hand. That player picks a card in your hand…" When
          instructed to reveal their hand, that player reveals the cards currently in their hand.
424.4.a.  … "Reveal 2 cards from the top of your Main Deck. Put one into your hand and Recycle the
          other" …
436.1.a.  When more than one card is Predicted, the Predicting player looks at that many cards and
          Recycles any number of them before putting the rest back …
383.3.a.3 … Ornn, Blacksmith reads "… look at the top 4 cards of your Main Deck. You may reveal a
          gear from among them and draw it. Then recycle the rest." This "you may" does not appear
          as the first part of its effect, so the choice is made on resolution.
413.1.    Drawing a card takes a single card from a zone and adds it to the player's Hand.
416.5.    If 2 or more cards are Recycled to the Main Deck simultaneously, they are placed on the
          bottom of that deck in a random order.
```

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement ; `make mechanics-backlog` ; Lux/Garen (référence depuis la 96 :
12-18, 17 121 pas) doit rester identique — aucune porteuse ; **Baron Do Mf Things (Mindsplitter ×3,
Sabotage ×2, Bone Skewer ×2) / Renekton Nexus (Decree ×2)** et **Best Of Ivern Rqutrecht (Ivern) /
Vex Spiderlings (Double Trouble ×2)** 30 parties avant/après ; Ornn Poro Attack Force porte Ornn en
Champion. Fate Weaver, Rift Herald, Insightful Investigator, Scuttle Crab ne sont dans aucune liste.

## Ce qui existe, `fichier:ligne`

- `RiftboundEffectCompiler::revealCount()` `:6639-6700` — une seule forme (`exactly N`, `main_deck/top`,
  contrôleur) ; `fromZone` → `reveal.from:{zone}` (`:6643-6647`) ; `target.fromAmong` →
  `reveal.target:from_among` (`:6656-6663`) ; `optionalInto()` `:4495-4553` renomme en `optional:reveal` ;
- `predictCount()` `:6541-6600` — « *look at the top N* » EST un `Predict` (trois écritures mesurées,
  la troisième = 17 nœuds dont les 8 d'ici) ; `RiftboundPredictChoice` (436.1, `predict:{stepIndex}:keep`),
  `SuspensionStage::Predict` `:198` ;
- `SuspensionStage::ResolutionCost` (383.3.a.3, la 81/83 — `rescost:accept:` / `rescost:decline:`, le
  « you may » NU sans `cost`) ;
- `TargetRequirement::$zone` (88, avec propriétaire), `$playerRole` (97) ; `EffectStep::$actorStep` (97) ;
  `RiftboundSessionProjection::targetDetail()` `:799` (une main = privée, un Trash = public, les
  joueurs = public) ;
- `ExecutableEffect::Reveal` (424, crie `Reveal` avec les cartes en participants) ; `Draw`, `Recycle`
  (87 : par acte, 416.5 ordre aléatoire par `randomizerFor`).

## Spécification — trois tranches, un commit chacune

### T1 — la main d'un autre (424.3.a)

1. **⚖️ n°1 — la main RÉVÉLÉE** : **option A (recommandée)** — `revealCount()` accepte
   `fromZone: hand` d'un joueur lié (`owner: target_binding` ou `chosen_opponent`), le handler crie
   `Reveal` avec les cartes en participants et **ne stocke rien** (424.1.b, `#ce-quune-revelation-montre`) ;
   le `choose` qui suit a `zone: hand` du joueur lié et ses candidates sont servies **au choisissant
   sans masquage** — la main est publique par la révélation (424.1, « *to all players* ») pour la
   durée de la résolution (424.1.a.3), et la clef `detail` est servie aux deux sièges pour la même
   raison ; « *non-unit* » (Sabotage) reste un aveu nommé (`lacksCardTypeIds`, la 97) ; **option B** —
   choisir sans révéler : la 424 ne le permet pas, et le siège adverse ne saurait pas ce qu'on a vu.
2. Le pas suivant agit sur la carte liée avec le siège du propriétaire (`actorStep`, 411.1) :
   `discard` (Mindsplitter, Insightful Investigator — qui pioche ensuite), `recycle` (Decree, Sabotage),
   `play … to that battlefield` + `stun` (Bone Skewer — un `play` d'une carte de la main d'un AUTRE :
   la 88 borne l'origine au contrôleur, donc Bone Skewer descend d'un cran, nommé) ; Scuttle Crab
   bute sur `look_at_facedown_cards` (nommé).

### T2 — un regard, un « you may », une carte (436.1, 383.3.a.3, 424.4.a)

3. **⚖️ n°2 — COMMENT « *you may reveal one from among them* » se pose** : **option A
   (recommandée)** — une COMPOSITION de deux arrêts existants, aucun nouveau : le regard est un
   `Predict` (436.1, sans question — on regarde), le « *you may* » est un `ResolutionCost` **nu**
   (383.3.a.3 — `rescost:accept:` / `rescost:decline:`, `cost` absente), et l'acceptation ouvre un
   `choice` dont les candidates sont les cartes regardées **qui satisfont le filtre** (unit / gear /
   spell à coût ≥ 4 — le `costBound` de la 88), servies au seul siège attendu (108.2.a, masquées
   comme la prédiction), une seule candidate ne posant pas la question (355.10.d.2) ; décliner = tout
   recycler ; **option B** — un neuvième `SuspensionStage` : une source de plus n'est pas un genre
   de plus, et les deux moments (accepter, désigner) sont déjà écrits.
4. **⚖️ n°3 — ce qui est STOCKÉ entre le regard et le choix** : **option A (recommandée)** — rien :
   les N cartes du dessus se **relisent** à chaque question (436, la stance de `RiftboundPredictChoice` —
   rien ne bouge avant le `draw`), donc aucun schéma ; **option B** — stocker les instances regardées :
   un état pour une information que le deck porte déjà.
5. Après le choix : `Reveal` crié (424.1.a.1, les écoutantes de « *when you reveal* » l'entendent),
   `draw` de CETTE carte (413.1 — « *takes a single card from a zone* », pas le dessus), puis `recycle`
   du reste (416.5, ordre aléatoire) ; **la politique CPU `declines_optional_costs` DÉCLINE** — donc un
   siège CPU recycle tout et ne pioche jamais par ces huit cartes : c'est l'aveu, et la mesure le
   dira (0 pioche par Ornn/Ivern sur 30 parties). Ivern porte ensuite un `conditional` sur ce qui a
   été révélé (« *if you revealed a Bird…* ») — à nommer s'il bute ; Fate Weaver compare un coût.

### T3 — la mesure

6. Coverage avant/après, somme close des 14 (entrantes attendues : Decree, Mindsplitter, Sabotage,
   Insightful Investigator, Double Trouble, Ornn ×2, Rift Herald ×2, Ivern ×2 si son `conditional`
   compile, Fate Weaver si `costBound` sert ; Bone Skewer et Scuttle Crab descendent, nommées) ;
   **Baron / Renekton Nexus** et **Best Of Ivern / Vex Spiderlings** avant/après ; Lux/Garen identique ;
   tests : Mindsplitter fait défausser la carte que J'AI choisie dans la main révélée, Ornn regarde
   quatre cartes, accepte, ne se voit proposer que les gears, pioche celle choisie et recycle trois ;
   Ornn décline et recycle quatre.
7. Documentation : ce dossier ; `.agent/routing.md` (le `target` sur une main RÉVÉLÉE ne se masque
   pas, une phrase et pourquoi) ; `.agent/moteur.md` (le genre `choice` gagne une source par
   composition, pas un arrêt) ; `.agent/plateau.md#ce-quune-revelation-montre` (une main révélée est
   un troisième cas) ; `make rules-index` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 14, aucun schéma, deux paires CPU publiées telles quelles, et le
compte de pioches par « you may » en partie CPU (attendu 0).

## Hors périmètre — nommé

- **Bone Skewer** (un `play` depuis la main d'un AUTRE, la 88 borne l'origine) ; **Scuttle Crab**
  (facedown) ; **Ashe** (un déclencheur qui cite le binding d'une autre capacité) ;
- **`lacksCardTypeIds`** (le « non-unit » de Sabotage) ;
- **une politique CPU qui ACCEPTE un « you may »** — la mesure publie l'aveu ;
- tout JS/CSS (une main révélée n'a aucune case ; la remontée existe).
