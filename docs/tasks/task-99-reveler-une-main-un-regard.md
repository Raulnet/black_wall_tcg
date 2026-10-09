# Task 99 — RÉVÉLER (424) : la main d'un autre puis une carte, et « *look at the top N, you may reveal one and draw it* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 14 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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
   composition, pas un arrêt) ; `src/Plugin/Riftbound/.agent/plateau.md#ce-quune-revelation-montre` (une main révélée est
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

<a id="mesures"></a>
## Mesures — livrée le 2026-09-07

### La couverture

```
riftbound:effects:coverage
```

| | avant | T1 | après |
|---|---|---|---|
| jouables avec effet | 68 | 68 | **69** |
| exécutables sans effet | 380 | 381 | **385** |
| refusées | 732 | 731 | **726** |
| déclencheurs neutralisés | 4 | 4 | **4** |

| refus | avant | après |
|---|---|---|
| `unsupported_field: reveal.from:hand` | 6 | **0** |
| `unsupported_field: optional:reveal` | 8 | **0** |
| `unsupported_effect: recycle` | 3 | **0** |
| `unsupported_field: recycle.target` | 0 | **3** |
| `unsupported_field: reveal.from:hand:owner:chosen_opponent` | 0 | **1** |
| `targeting_effect: choose:unrecorded_restriction` | 6 | **7** |
| `targeting_effect: reveal:filter:statComparisons` | 0 | **1** |
| `targeting_effect: choose:zone:owner:target_binding` | 0 | **1** |
| `unsupported_node: conditional:event_occurred:reveal` | 0 | **2** |

**La somme close des « you may » refusés passe de 51 à 43** : les huit `optional:reveal` quittent
cette table **entièrement** — cinq compilent, et les trois autres butent SOUS l'enveloppe. C'est la
première fois que ce compteur descend parce qu'une famille est **écrite** plutôt que renommée.

<a id="somme-close-99"></a>
### La somme close des QUATORZE

| carte | issue |
|---|---|
| `Mindsplitter` ogn-192-298 | **entrée** — « *They reveal their hand. Choose a card from it, and they discard that card* » |
| `Ornn, Blacksmith` sfd-058-221 / `058a` | **entrées** — les deux que la 383.3.a.3 cite mot pour mot |
| `Rift Herald` unl-179-219 / `179a` | **entrées** |
| `Double Trouble` unl-032-219 | **entrée** |
| `Decree of Strength` ven-085-166 | refusée, motif DÉPLACÉ → `targeting_effect: choose:filter:domainIds` (« *a Mind card* » — un filtre de domaine, qu'aucune cible ne lit) |
| `Sabotage` ogn-156-298 | refusée, motif DÉPLACÉ → `targeting_effect: choose:unrecorded_restriction` — l'aveu de la task-97, intact : « *non-unit* » demande un `lacksCardTypeIds`, donc une version de schéma |
| `Insightful Investigator` unl-135-219 | refusée, motif DÉPLACÉ → `targeting_effect: choose:zone:owner:target_binding`. Son `choose` vit dans le `then` d'une porte de coût (383.3.a, un coût d'XP), qui compile ses pas dans une **liste à elle** : le rang de la désignation du joueur n'y désigne rien. Refusé par son nom plutôt que lu de travers |
| `Bone Skewer` unl-139-219 | refusée, motif DÉPLACÉ → `unsupported_field: reveal.from:hand:owner:chosen_opponent`. **Hors périmètre nommé** : la grammaire y écrit un RÔLE et non une liaison, et son `play` partirait d'une main qui n'est pas celle du contrôleur (la 88 borne l'origine) |
| `Scuttle Crab` unl-053-219 | refusée, motif DÉPLACÉ → `unsupported_node: modifier:operation:grant_permission`. **Le cadrage annonçait `look_at_facedown_cards` et c'est un écart de relevé** : sa révélation de main compile désormais, et ce qui la bloque est la passive qui suit |
| `Ivern, Cultivator` unl-051-219 / `051a` | refusées, DESCENDUES → `unsupported_node: conditional:event_occurred:reveal` — « *if you revealed a Bird…* », une condition sur ce qui vient d'être révélé que rien ne lit |
| `Fate Weaver` unl-064-219 | refusée, DESCENDUE → `targeting_effect: reveal:filter:statComparisons`. **Un écart au cadrage, nommé** : un plafond de coût ne se lit que sur une cible en **zone hors Board** (`TargetCostBound` `#imprime`), et la population d'un « *from among them* » n'en est pas une |

**14 = 6 entrées + 5 déplacées + 3 descendues.**

<a id="cpu-99"></a>
### Les remesures CPU contre CPU (30 parties, graines 1..30)

| paire | avant | après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18, 17 121 pas | **12-18, 17 121 pas** — identique |
| `Baron Do Mf Things` / `Renekton Nexus` | 0-30, 17 778 pas | **15-15, 18 310 pas** |
| `Best Of Ivern Rqutrecht` / `Vex Spiderlings` | 30-0, 6 443 pas | **30-0, 6 659 pas** |

**Aucune paire ne GÈLE** : les trois concluent leurs 30 parties (« sans gagnant : 0 »).

La première ne porte aucune carte entrante, et l'égalité **au pas près** est ce qui le vérifie.

**La deuxième est le plus gros écart d'issue de ce dossier depuis longtemps, et il est réel** :
`Baron Do Mf Things` porte `Mindsplitter` ×3, dont la capacité était **inerte** — elle compile
désormais, résout 42 fois, et fait défausser 42 cartes à l'adversaire. Le tableau des effets le dit
sans qu'on ait à le supposer : `choose` **84** (deux désignations par résolution — le joueur, puis
sa carte), `discard` **42**, `reveal` **42**, tous absents avant. L'issue passe de **0-30 à 15-15**.
Une mesure CPU vs CPU est d'abord une mesure de ce que le corpus laisse jouer, et une capacité qui
cesse d'être inerte change ce que la liste joue.

<a id="zero-pioche"></a>
### Le compte de pioches par « you may » : **ZÉRO**, comme annoncé

C'est la mesure que le cadrage demandait, et le tableau des effets de la troisième paire la donne
seul :

| effet résolu | avant | après |
|---|---|---|
| `reveal` | — | **27** |
| `recycle` | — | **27** |
| `draw` | 26 | **26** |

Vingt-sept résolutions de « *look at the top N…* », vingt-sept recyclages, et **pas une pioche de
plus**. `declines_optional_costs` décline les vingt-sept fois : le siège CPU recycle tout et ne
prend jamais rien. **C'est l'aveu, pas un défaut** — et il est désormais MESURABLE, ce qu'il
n'était pas tant que les huit cartes étaient refusées : les 216 pas de plus sont ceux du regard et
du recyclage, un geste que la partie fait vraiment.

**Une politique CPU qui ACCEPTE un « you may » reste hors périmètre**, nommée par le cadrage. Ce
qui la débloquerait n'est pas une ligne de code mais un critère : accepter demande de juger ce
qu'on prend, c'est-à-dire une lecture que `FeatureScorerInterface` ne fait pas.

<a id="ecarts-99"></a>
## Écarts au cadrage — nommés

1. **`Fate Weaver` n'entre pas**, là où le cadrage l'annonçait « si `costBound` sert ». Il ne sert
   pas : `targetCostBound()` n'est lu que pour une cible en **zone hors Board** (355.9.a), et la
   population d'un « *from among them* » est celle d'un regard, pas d'une zone. Elle est refusée par
   son nom (`reveal:filter:statComparisons`) ;
2. **`Insightful Investigator` n'entre pas**, là où le cadrage la comptait parmi les entrantes
   attendues : son `choose` est niché dans le `then` d'une porte de coût, qui compile ses pas dans
   une liste à elle. Refusé par son nom plutôt que lu de travers ;
3. **`Scuttle Crab` ne bute pas où le cadrage l'annonçait** (`look_at_facedown_cards`) : sa
   révélation de main compile, et ce qui reste est la passive qui suit
   (`modifier:operation:grant_permission`). Un écart de RELEVÉ, pas de périmètre ;
4. **`ExecutableEffect::Recycle` est un mot de plus au vocabulaire fermé**, ce que le cadrage ne
   nommait pas. Il était nécessaire : « *Then recycle the rest* » est une phrase que la **carte**
   écrit, et le geste (416) n'avait aucun mot d'effet. Il n'entre que pour cette forme, et les
   3 cartes qui butaient sur `unsupported_effect: recycle` butent maintenant plus profond, sous
   `recycle.target` et `recycle.source:player` — **déplacées, jamais entrées** ;
5. **le `zoneOwner` porte un RÔLE et non un rang**, là où `EffectStep::$actorStep` (task-97) porte
   un rang. Les deux se lisent à des moments différents — l'étape 2 du Process of Play pour l'un,
   l'exécution pour l'autre —, et seule la seconde a la table de cibles sous la main. Le
   compilateur **vérifie** que la liaison porte `playerRole: opponent` plutôt que de le supposer ;
   un Mode à plus de deux sièges rendrait les deux lectures distinctes.

<a id="journal-99"></a>
## Journal des .agent

- `.agent/routing.md` — une main RÉVÉLÉE ne se masque pas (424.1, « *to all players* »), la seule
  main de ce payload dont les candidates soient publiques ;
- `.agent/moteur.md` — la section `#reveler-une-main-un-regard` : les deux formes de la 424, et le
  genre `choice` qui gagne une SOURCE sans gagner un arrêt ;
- `.agent/plateau.md` — un troisième cas de `#ce-quune-revelation-montre`, le premier dont une
  PARTIE de la donnée soit servie : l'écran verrait les candidates et pas le reste de la main.
