# Task 177 — L'état des unités, et ce que la partie sert sans le montrer

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-30 (plan 28, sixième et dernière task)**, part au merge de la 176. Les trois
premières tasks du plan rendent toute question **jouable** ; celle-ci rend la partie **lisible**.
Le serveur sert des faits que l'écran pose sur un attribut, ou qu'il ne pose pas du tout, et
qu'aucun pixel ne rend : un joueur qui teste en direct ne voit pas qu'une unité est blessée.

**Cette task demande des décisions de DESIGN.** Chaque section nomme ce qu'une spécification doit
trancher (`plateau.md`) : les ⚖️ ci-dessous sont **à poser à Raulnet au lancement**, avec une
proposition, et la task ne dessine rien avant sa réponse. Le thème est Neon Rift
(`.local/design/`, `docs/getdesign.md`) : on surcharge ce qui n'existe nulle part, jamais ce que le
thème dirait autrement (`.agent/frontend.md`).

## 1. Les sept états d'une unité (`#unite-blessee`)

| État | Champ servi | Posé sur le nœud | Règle |
|---|---|---|---|
| blessée | `damage` + `might` | `data-damage` / `data-might` | 143.1, 142.4.b |
| renforcée | `might` seule | `data-might` | 477.3, 807.1.d.1 |
| porteuse d'un compteur | `buffed` | `data-buffed` | 426, 704 |
| équipée | `attachments[]` avec `mightBonus` | `data-attachments` | 718, 719, 434.1.b |
| Empowered | `empowered` | `data-empowered` | 441.1.a |
| Stunned | `stunned` | **rien** | 423.1.a |
| interdite de Move | **rien** — l'absence du geste | **rien** | — |

Cinq producteurs font bouger la **même** `might` (un `+X this turn`, un compteur, un Might Bonus
d'attaché, une Empowered Ability, un niveau d'XP) : un écran qui les dessinerait séparément
afficherait deux fois le même fait. **Stunned** ne déplace aucun nombre servi : il annule une
contribution de Combat (423.1.b), donc l'écran doit dire « ne frappera pas » **sans toucher au
chiffre**.

**⚖️ n°1** — la Might : **A**, un seul nombre, la Might courante, coloré selon qu'il est au-dessus
ou au-dessous de l'imprimé, et le détail des causes dans le panneau de détail (`I`) ; B, un badge
par cause. **A**.
**⚖️ n°2** — les dégâts : **A**, le couple « dégâts / Might » en toutes lettres sur la carte
(« 2 / 5 ») ; B, une jauge. **A** — la règle parle en nombres.
**⚖️ n°3** — l'équipement : **A**, l'empilement de la 434.1.b, l'Effect Text et le Might Bonus de
chaque attaché visibles sous le porteur ; B, un compteur d'attachés et le détail au survol. À
trancher sur maquette.

## 2. Ce qui vit sur le joueur

- **l'XP** (`#lxp-nest-pas-dessinee`) : `seats[i].xp`, public (729.2). Ce n'est pas un point de
  victoire ; où se pose une **ressource** de joueur ?
- **le tour supplémentaire** (`#un-tour-supplementaire`) : `state.turnQueue` n'est pas dans la
  projection. Servir le prochain siège et le marqueur de tour inséré (738), puis le rendre ;
- **un Score interdit** (`#deux-fenetres-du-tour-au-navigateur`, Tianna) : le Battlefield change de
  contrôleur et le compteur ne bouge pas, sans un mot.

## 3. Ce qui vit sur une carte ou sur le tour

- **une valeur de Prevent** (`#une-valeur-de-prevent`) : « prévient encore N », servi brut dans
  `state.activeEffects`, absent de la projection ;
- **les fenêtres du tour** : l'Énergie ignorée de Guerilla Warfare et de Jayce, le `[Repeat]`
  accordé, ne se lisent qu'à travers un prix ;
- **pourquoi une carte est grise** (`#pourquoi-pas-jouable`) : `unplayable` est servi par carte de
  la main, et seul le menu contextuel le dit.

## 4. Ce qui n'a aucune case

- **le Bannissement** (`#le-bannissement-na-aucune-case`, 108.6) : zone publique, aucun champ de
  projection, aucun tiroir ;
- **une révélation** (`#ce-quune-revelation-montre`, 424.1) : publique et temporaire, elle passe
  **entre deux snapshots** et l'écran ne la voit jamais.

**⚖️ n°4** — une information temporaire : **A**, la consigner au **journal** de la partie comme un
fait de résolution lisible après coup (sans en faire une décision de siège) ; B, une surimpression
éphémère. À trancher : A touche à la doctrine « une décision n'est pas un événement »
(`.agent/database.md`), donc à un ADR.

## 5. La surimpression de la Chain et le Trash (`#refonte-chaine-et-trash`)

Décision Raulnet du 2026-09-03 : à refaire **après les mécaniques**, sur spécification. La pile est
juste et devenue trop dense. Cette task **produit la spécification** à partir de ce que
`projection.chain` sert (`items[].card/source/status/suspended/choices`), la soumet, puis l'écrit.

## Ce qui existe (fichiers)

- `public/js/session/board.js` (`#la-garnison`), `cards.js` (`#la-troisieme-marque`), `chain.js`,
  `trash.js`, `chrome.js`, `turn.js`, `preview.js`, `journal.js` ;
- `public/css/rb-bd-*.css`, `templates/` de la vue de partie, `.local/design/board-kit.html`,
  `.local/design/boardgame_ux.md`, `docs/getdesign.md` ;
- `RiftboundSessionProjection.php`, `RiftboundBaseView.php`, `RiftboundBattlefieldView.php` ;
- `.agent/plateau.md`, `.agent/frontend.md`, `src/Plugin/Riftbound/.agent/routing.md`.

## Tranches

- **T0 — les ⚖️** posés à Raulnet, avec une maquette statique par question (HTML dans
  `.local/design/`, jamais dans le dépôt suivi). Rien ne se dessine avant.
- **T1** — les sept états d'une unité.
- **T2** — ce qui vit sur le joueur, sur une carte, sur le tour (projection + rendu).
- **T3** — le Bannissement et l'information temporaire.
- **T4** — la spécification puis la refonte de la Chain et du Trash.
- **T5 — les parcours** : chaque état a un plateau pré-monté et un parcours qui le **voit** ;
  `make js-check`, `make js-test`, `make db-e2e`, `make js-e2e-full`.
- **T6 — la documentation** : « Les remontées au design encore ouvertes » de `plateau.md` réécrites
  au présent, et le bilan du plan 28.

## Sortie attendue

Une partie d'OGS ou d'OGN se lit à l'écran sans ouvrir le journal ni le panneau de détail pour
savoir dans quel état est une unité. Couverture des effets inchangée. Un schéma est possible si
`turnQueue` ou une information temporaire doivent être stockés autrement qu'aujourd'hui ; un ADR
si le journal gagne des faits de résolution.

## Livrée

Worktree `agent-task-177`, **opus-moteur**, 2026-09-30. T0 `4a2f8475` (le relevé, les maquettes, les ⚖️), puis sur
les douze recommandations tranchées telles quelles : les projections `435c6644`, le rendu `13bc40ff`, la Chain et le
Trash `861d385b`, les parcours `17e5ce09`, la documentation (T6). **Une partie d'OGS ou d'OGN se lit à l'écran
sans ouvrir le journal ni le panneau de détail** : l'état d'une unité est sur sa carte, ce qui pèse sur un joueur
est sur son BoardPlayer, le tour inséré est dans le bandeau, le Bannissement a son tiroir, ce qu'un pas a montré
passe en surimpression, et la pile dit ce que chaque item a choisi. Couverture et mesure CPU **inchangées**
(`#mesures-177`). **Un schéma, 1.71**, [ADR 0104](../adr/0104-schema-1-71-ce-que-le-pas-a-montre.md).

| ⚖️ | Rendu | Composant | Parcours |
|---|---|---|---|
| n°1 Might | un nombre au coin libre, ▲/▼ ; les causes au panneau `I` | `.rb-bd__stat`, `.rb-bd-causes` | `session-reading` (Empowered), `session-equip` (▲ après l'attache) |
| n°2 dégâts | « 2 / 5 » à la même place | `.rb-bd__stat-dmg` | `session-reading` (`remplacement-optionnel`) |
| n°3 équipement | un onglet par attaché À CÔTÉ du porteur, borné à deux + « +N » | `.rb-bd__attached` | `session-equip` (`equipement-offert`, SFD) |
| n°4 marques | « stun · ne frappe pas », « empowered », « buff ×N » ; Move grisé au menu | `.rb-bd__mark--*` ; `move_forbidden` | `session-reading` (Empowered) ; Buff, Stunned : `js-test` seul |
| n°5 XP | quatrième compteur de la colonne des runes | `.rb-runes__stat[data-xp]` | `session-reading` (`main-adverse-revelee`) |
| n°6 tour inséré | « T7\* » et « puis {siège} » | `.rb-turnbar__extra`, `.rb-turnbar__next` | `js-test` seul — aucun plateau réel |
| n°7 Score interdit | ligne d'état du siège | `.rb-bp__cond` | PHP (`RiftboundSessionProjectionReadingTest`) — aucun plateau réel |
| n°8 Prevent, fenêtres | « prévient N » sur l'unité ; lignes d'état du siège | `.rb-bd__mark--prev`, `.rb-bp__cond--info` | PHP + `js-test` — aucun plateau réel |
| n°9 carte grise | `--unplayable` + la couche en un mot | `.rb-bd-hand__why--{layer}` | `session-reading` (`main-phase-runes`) |
| n°10 Bannissement | tiroir à part, compte dans le bouton | `#banishment`, `banishment.js` | `session-reading` (`cacher-offert`) |
| n°11 information temporaire | surimpression alimentée par le pas | `.rb-shown`, `shown.js` | `session-reading` (`revelation-montree`, point de reprise neuf) |
| n°12 Chain et Trash | pile A, Trash A (`#spec-chaine-et-trash`) | `.rb-chain__choices`, `.rb-trash__grid`, `.rb-trash__ask` | `session-reading` (`designer-un-battlefield`, `recycler-du-trash`) |

**Écarts au cadrage et à la T0, nommés** :

- **le « \* » de la 738 est STOCKÉ, pas dérivé** : le relevé T0 affirmait l'inverse ; pendant le tour où `Time
  Warp` est joué et pendant le premier de deux tours insérés, la file vaut la même chose. Il monte dans le même
  schéma 1.71 que `shownThisStep`, et sa lecture d'un payload 1.70 pendant un tour inséré est INEXACTE — la seule de
  la table, nommée dans l'ADR, et elle ne touche que l'écran ;
- **les attachés dépassent À CÔTÉ du porteur**, pas dessous comme sur la maquette : une bande de garnison n'a
  qu'une hauteur de carte ;
- **le mot d'état reste sur chaque item de la pile**, Finalized compris : la spécification T0 le réservait au
  Pending, ce que contredit la décision du 2026-08-20 (`chain.js` `#le-sort-finalise`), tenue par
  `session-reaction.spec.js` ;
- **`mightCauses` ne décompose pas le reste des couches** : une entrée `effects` porte la différence ;
- **les projections sont livrées en deux commits (projection, rendu) couvrant T1 à T3** plutôt qu'un par tranche :
  `RiftboundSessionProjection`, `reading.js` et `rb-bd-unit.css` servent les trois.

<a id="spec-chaine-et-trash"></a>
### T4 — la spécification finale de la Chain et du Trash

Écrite depuis ce que `projection.chain` sert (`RiftboundChainView`) et ce que `seats[i].trash` et `awaiting` servent,
sans un champ de plus :

- **la tête** : « Chain », `passes` quand il est non nul (« · 1 passe », 339.1), « résout du haut » ;
- **un item** : l'ordinal de l'ordre SERVI, une vignette (45 % de la carte ; la face entière au panneau `I`), le nom
  et « siège · sorte », **une puce par entrée de `choices`** (`lieu` → le nom du Battlefield dessiné ou « Base » ;
  `cible` → le `data-card-name` du nœud de l'instance, un joueur par son siège ; `+ [Repeat]` pour un booléen vrai ;
  une clef inconnue telle quelle), puis le mot d'état et sa puce de règle, et la ligne de suspension quand elle y est ;
- **le survol d'un item** marque sa source (`.fx-chain-source`) et ses cibles (`.fx-chain-target`) sur le plateau —
  deux classes à elle : le survol n'efface jamais une désignation (`.fx-target`) ;
- **le Trash** : une grille de faces du dessus vers le fond, le nom sous chaque face, un filtre par type
  (`.rb-filter-chip`, appliqué en place pour garder les marques de désignation), et un bandeau « Désignez une carte —
  reste N · un clic répond une fois » **seulement** quand la question servie au spectateur a une candidate dans CE
  Trash ; les non-éligibles n'ont aucun style.

**Reste nommé** : un `[Flow]` impayable est absent du Trash et non grisé — une carte du Trash n'a aucun `unplayable`,
et le servir demanderait un verdict de jeu depuis le Trash que le moteur ne calcule pas (ce n'est pas une projection
dérivée) ; la multi-sélection d'un geste (Trash B) n'existe pas, le moteur répondant une question à la fois.

### T0 — le relevé (2026-09-30)

Lu dans le code (`RiftboundSessionProjection.php`, `RiftboundBattlefieldView.php`, `RiftboundBaseView.php`,
`RiftboundChainView.php`, `RiftboundSeatGestures.php`, `board.js`, `cards.js`, `chrome.js`, `turn.js`, `chain.js`,
`context-menu.js`, `hand.js`), pas dans `plateau.md` seul.

| Fait | Servi par la projection | Posé par le DOM | Rendu |
|---|---|---|---|
| blessée | `battlefields[].units[].damage` + `might` (garnison) — **pas `damage` à la Base** | `data-damage`, `data-might` (garnison, `board.js strip()`) — rien à la Base (`flow()`) | rien |
| renforcée | `might` courante, garnison **et** Base ; la Might **imprimée** n'est servie nulle part sur le Board (la clef `might` de `RiftboundHandView` est écrasée par la courante) | `data-might` à la garnison seulement | rien |
| compteur | `buffed` booléen à la garnison — **pas à la Base**, **pas le compte** (426.1.b.2) | `data-buffed` (garnison) | rien |
| équipée | `attachments[]` (`mightBonus`) aux deux Locations | `data-attachments="{n}"` (`cards.js applyState()`, les deux) | rien |
| Empowered | `empowered`, garnison et Base | `data-empowered` à la garnison seulement | rien |
| Stunned | `stunned`, garnison et Base | rien | rien |
| interdite de Move | rien — l'absence de `move:` dans `gestures` | rien | l'absence du geste |
| XP | `seats[i].xp`, deux sièges | rien | rien |
| tour supplémentaire | rien (`state.turnQueue` brut) | rien | rien |
| Score interdit | rien (passive lue sur le Board, `PermissionRestrictions::forbidsSeat()`, 471.1) | rien | rien |
| Prevent | rien (`state.activeEffects`, op `prevent`, brut) | rien | rien |
| fenêtres du tour | rien (`state.delayedAbilities` : `waivesEnergyCost`, `grantsRepeatAtItsCost`, `hidesIgnoringCosts`, `preventsSpellAndAbilityDamage`) | rien | le prix de l'offre seulement |
| `unplayable` | `hand[].unplayable` (spectateur) et `gestures[].unavailable` | **aucun module JS ne lit `hand[].unplayable`** ; le menu lit `gestures[].unavailable` | le menu seul ; **aucune carte n'est grise** |
| Bannissement | rien (`Player::$banishment` est une zone du snapshot) | rien | rien |
| révélation | rien | rien | rien |
| Chain | `closed`, `passes`, `items[].{instanceId, controller, kind, status, rule, choices, suspended, card, source}` | `chain.js` rend ordinal, face, nom, « siège · sorte », mot d'état, suspension | **`passes`, `choices`, `source.location` : rien** |

**Ce que le relevé corrige dans ce dossier** :

- « *Stunned — posé : rien* » est exact, et il faut l'étendre : **à la Base, rien n'est posé** hormis
  `data-attachments` — ni `data-might`, ni `data-empowered` — et le serveur n'y sert ni `damage` ni `buffed`
  (`RiftboundBaseView#le-buff-manque-ici`, dont le « inatteignable » est périmé : `Cithria of Cloudfield` se
  buffe à sa Base) ;
- ⚖️ n°1 A (« coloré selon qu'il est au-dessus ou au-dessous de l'imprimé ») suppose une Might imprimée
  **que la projection du Board ne sert pas** : un champ à ajouter, `printedMight` ;
- « *pourquoi une carte est grise* » : **aucune carte n'est grise**. `.rb-bd-hand__card--unplayable` existe dans
  `rb-bd-hand.css` et aucun JS ne la pose ; `hand[].unplayable` n'est lu par aucun module — le menu contextuel lit
  le même verdict par `gestures[].unavailable` ;
- les « fenêtres du tour » vivent dans `state.delayedAbilities`, pas dans `state.activeEffects` (seul le Prevent y est) ;
- un tour inséré se dérive **sans schéma** : `turnQueue` ne stocke que des sièges, mais son invariant les nomme —
  file non vide ⇔ le tour courant est inséré, et seul son dernier élément est le tour régulier repoussé
  (`Boardgame::insertAdditionalTurn()`) ;
- le design a déjà tranché une moitié du Bannissement : §12.9 le loge dans un **tiroir** (`offcanvas`), « hors
  plateau, rarement consultée » ; et §12.12 refuse `events[]` (« la structure unique est la suite des pas »), ce
  qui pèse sur le ⚖️ n°4 du dossier (n°11 ci-dessous).

## T0 — les ⚖️ posés

**Tranchés par Raulnet le 2026-09-30 : les douze recommandations, telles quelles.**

Maquettes **hors dépôt**, une page par question, dans le worktree de la task : `var/design-177/` (index
`00-index.html`). Composants réels du thème et des feuilles `rb-bd-*.css` liés tels quels ; ce qui manque au thème
est dessiné sous un nom `.mq-p-*` (`_mq.css`, section 2) et nommé dans la planche avec la classe qu'il deviendrait.
La numérotation ci-dessous remplace celle du cadrage (n°1 à n°3 inchangés, le n°4 du cadrage devient le n°11).

1. **La Might** — un nombre ou un badge par cause ? **A** : la Might courante seule, l'écart à l'imprimée en forme
   (▲/▼, §17) et en couleur, les causes au panneau `I` ; **B** : un badge par cause. **Recommandé : A** — les causes
   sont déjà dessinées ailleurs (compteur, attachés), B dirait deux fois le même fait. Champs à servir :
   `printedMight`, `mightCauses[] = {cause, amount, rule, source?}`. `var/design-177/01-might.html`.
2. **Les dégâts** — « 2 / 5 » ou une jauge ? **A** : le couple au même emplacement que le nombre du n°1 (une marque,
   pas deux) ; **B** : `.rb-meter--danger`. **Recommandé : A** — la règle parle en nombres, une jauge confond 2/5 et
   4/10. Champ à servir : `damage` à la Base. `var/design-177/02-degats.html`.
3. **L'équipement** — l'empilement de la 434.1.b ou un compteur ? **A** : les attachés sous le porteur, leur nom et
   leur Might Bonus dépassant ; **B** : `.rb-bd__count--corner` et le détail au survol. **Recommandé : A, borné à deux
   attachés visibles + « +N »** — seule forme où un attaché garde un nœud désignable (719) ; coût : ~22 % de hauteur
   de carte par attaché dans une bande de deux hauteurs. Rien à servir (l'Effect Text reste au panneau `I`).
   `var/design-177/03-equipement.html`.
4. **Les marques sans nombre** (Stunned, compteur, Empowered, Move interdit) — des mots ou un traitement visuel ?
   **A** : des mots courts sur la carte (« stun · ne frappe pas », « empowered », « buff ×N »), le chiffre de Might
   intact sous Stunned ; **B** : désaturation, liseré, glyphe. **Recommandé : A** — B confond Stunned et
   `--unplayable`, et un liseré est une couleur seule. Champs à servir : `buffs` (le compte), `buffed` à la Base ;
   pour Move interdit, rien sur la carte, un geste `move` servi avec `unavailable` (layer `restricted`, 144) pour que
   le menu dise pourquoi. `var/design-177/04-marques-sans-nombre.html`.
5. **Où se pose l'XP** — **A** : une quatrième `.rb-runes__stat` dans la colonne des compteurs (la seule lecture des
   ressources de l'écran) ; **B** : au coin de la case Legend. **Recommandé : A** — sans composant neuf, jamais sur le
   rail (qui dirait « plus proche de gagner ») ; le seuil `[Level N]` se lit sur l'unité par la cause `level` du n°1.
   Rien à servir. `var/design-177/05-xp.html`.
6. **Comment se lit un tour inséré** — **A** : « T7\* » (l'astérisque de la 738) et « puis {siège} » dans
   `.rb-turnbar` ; **B** : la file entière `[> A* > A* > B >]`. **Recommandé : A**, servi par un champ qui permettrait
   B : `turn.additional`, `turn.queue: list<{seat, additional}>`, **dérivés sans schéma**. `var/design-177/06-tour-insere.html`.
7. **Comment se dit un Score interdit** — **A** : une ligne d'état de siège tant que la passive s'applique
   (« ne marque pas — Tianna Crownguard · 471.1 ») ; **B** : un toast au Conquer. **Recommandé : A** — c'est un ÉTAT
   qui change la décision d'attaquer avant qu'on la prenne ; B tomberait dans le n°11. Champ à servir :
   `seats[i].conditions[] = {id, rule, source}`, sans schéma. `var/design-177/07-score-interdit.html`.
8. **Un Prevent et les fenêtres du tour** — **A** : « prévient 3 » en mot sur l'unité (composant du n°4), les
   fenêtres (Jayce, Temporal Portal, Guerilla Warfare, Unyielding Spirit) en lignes d'état du siège (composant du
   n°7) ; **B** : au panneau `I` et au prix seulement. **Recommandé : A**. Champs à servir, sans schéma :
   `units[].prevent`, `seats[i].conditions[]` avec l'identifiant de chaque fenêtre. `var/design-177/08-prevent-et-fenetres.html`.
9. **Pourquoi une carte de la main n'est pas jouable** — **A** : `.rb-bd-hand__card--unplayable` (existante) + la
   COUCHE en un mot sur la carte (à payer / pas maintenant / aucune cible / interdit / jamais), le motif fin au menu ;
   **B** : l'atténuation seule. **Recommandé : A** — cinq couches, cinq conduites. Rien à servir.
   `var/design-177/09-pourquoi-grise.html`.
10. **Où se pose le Bannissement** — **A** : un tiroir à part (`#banishment`), ouvert par un bouton du bandeau qui
    porte le compte ; **B** : une cinquième case sur la rangée lv1. **Recommandé : A** — ce que §12.9 a tranché, et
    un tiroir partagé avec le Trash effacerait « peut revenir » / « hors de la partie ». Champs à servir, sans
    schéma : `seats[i].banishment`, `banishmentCount`. `var/design-177/10-bannissement.html`.
11. **Une information temporaire** (révélation 424.1, Bannissement traversé 108.6.c) — **A** : des lignes
    « résolution » au journal ; **B** : une surimpression, parente de `.rb-chain`, qui reste jusqu'au prochain geste
    du spectateur. **Recommandé : B, alimentée par le snapshot du pas** — A écrit des événements dans
    `session_decisions`, la seconde structure que §12.12 et `GameSessionJournalController` refusent (ADR obligatoire,
    et le replay ne la rejouerait pas) ; B ne touche pas à la doctrine si ce qu'elle montre vient **du pas** :
    `state.shownThisStep = {revealed[], transited[]}`, vidé au pas suivant, projeté en `shown` — **un schéma**, le
    cas que la sortie attendue prévoit. Le Game Log que UX §69 recommande (« *Card X resolved* ») se nourrirait du
    MÊME champ du pas, sans une ligne dans `session_decisions` : c'est la forme licite de A, plus tard, et elle ne
    demande pas l'ADR que demande A tel que le cadrage l'écrit. `var/design-177/11-information-temporaire.html`.
12. **La Chain et le Trash** — la spécification, en une page, depuis ce que `projection.chain` sert : `passes` dans la
    tête, une puce par entrée de `choices` nommée par le nœud que l'écran dessine déjà, `.fx-source` / `.fx-target`
    au survol d'un item, une vignette au lieu de la face, le mot d'état sur le seul Pending. Deux ⚖️ :
    **pile A** (chaque item sur une ligne dense, ses choix en puces) contre **pile B** (le sommet déplié, les autres
    repliés) — **recommandé : A** ; **Trash A** (grille de faces, filtre par type `.rb-filter-chip`, un clic = une
    réponse, non éligibles sans style) contre **Trash B** (cocher plusieurs puis valider, une forme d'action neuve) —
    **recommandé : A**, sans rien à servir. Nommé et non résolu : un `[Flow]` impayable est absent du Trash (aucun
    `unavailable` sur une carte du Trash). `var/design-177/12-chain-et-trash.html`.

<a id="mesures"></a>
## Mesures

<a id="mesures-177"></a>
### T0 → T6 — couverture et mesure CPU, rejouées

| Mesure | Avant (main `7e5522a1`) | Après (T5 `17e5ce09`) | Écart |
|---|---|---|---|
| `make effects-coverage` — jouables / sans effet / refusées | 173 / 735 / 272 | 173 / 735 / 272 | nul |
| `riftbound:game:measure --no-debug`, `Lux Proving Grounds` / `Garen Proving Grounds`, 30 parties | 12-18 / 21 614 | 12-18 / 21 614 | nul |
| `make test` | 3 964 tests | 3 971 tests (+7, `RiftboundSessionProjectionReadingTest`) | +7 |
| `make js-test` | 269 | 281 (+12, `session-reading.test.js`) | +12 |

La mesure CPU est rejouée contre la base e2e (la base de dev du worktree est vide) : un champ de projection ne change
aucune décision CPU, et le schéma 1.71 n'est lu par aucune politique. Aucun plateau pré-monté n'a bougé ; un point de
reprise est AJOUTÉ (`revelation-montree`, un `checkpoint` au milieu de `recycler-du-trash`, sans geste de plus).

**Balayage des snapshots de la base e2e** (T5, 23 plateaux, toutes les séquences) : une unité blessée dans 87
snapshots, Empowered dans 471, de l'XP dans 122, un Bannissement peuplé dans 95, ce qu'un pas a montré dans 3 ; **aucun**
compteur de Buff, **aucun** Stunned, **aucun** tour supplémentaire — ces trois-là sont tenus sans navigateur.

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/plateau.md` : `#unite-blessee`, `#lxp-nest-pas-dessinee`, `#un-tour-supplementaire`,
  `#une-valeur-de-prevent`, `#ce-quune-revelation-montre`, `#deux-fenetres-du-tour-au-navigateur`,
  `#le-bannissement-na-aucune-case`, `#pourquoi-pas-jouable` et `#refonte-chaine-et-trash` réécrits au présent, avec
  les composants nommés et ce qui reste ouvert ;
- `src/Plugin/Riftbound/.agent/routing.md` `#ce-que-lecran-lit` : les neuf champs, leur règle et leur siège ;
- `src/Plugin/Riftbound/.agent/database.md` : la ligne **1.71** de la table des versions.

<a id="bilan-plan-28"></a>
## Bilan du plan 28 — OGS et OGN jouables en partie réelle (172 → 177)

**Ce qu'un humain peut faire maintenant**, sur une partie d'OGS ou d'OGN :

- **répondre à toute question** sans objet que le moteur pose (garder, s'arrêter, payer, accepter, décliner, un
  montant) — task-172, ADR 0101 ;
- **désigner toute candidate** où qu'elle soit dessinée, et en face au panneau des réponses quand aucune case ne la
  dessine — task-173 ;
- **cacher et jouer une carte `[Hidden]`** de bout en bout, et jouer une capacité empruntée — task-174 ;
- **jouer les règles qu'OGS et OGN n'appliquaient qu'en partie** (l'ordre des Replacements, le sous-ensemble d'un
  groupe, l'ordre des runes recyclées…) — task-175, schéma 1.70 ;
- **affronter un CPU qui joue tout ce qu'on lui offre**, un pas plus loin sur une copie — task-176, ADR 0103 ;
- **lire la partie sans ouvrir le journal** : l'état de chaque unité, ce qui pèse sur chaque joueur, le tour inséré,
  le Bannissement, ce qu'un pas a montré, les choix de la pile — task-177, schéma 1.71.

**Ce qui reste nommé** : la main d'un autre joueur révélée n'a pas de contenant durable ; `[data-playable]` n'a pas
de producteur sur le Board (les unités n'ont pas d'`unplayable`) ; un `[Flow]` impayable est absent du Trash ; les
causes de la Might ne décomposent pas le reste des couches ; aucun plateau réel ne pose un Buff, un Stunned ni un
tour supplémentaire ; le « l'IA calcule » attend un `SearchEngine` ; les composants neufs de la task-177 sont à
remonter au design Neon Rift sous leurs noms (`src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`).
