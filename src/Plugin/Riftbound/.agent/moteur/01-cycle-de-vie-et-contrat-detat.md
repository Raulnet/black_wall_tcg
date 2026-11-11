# Moteur Riftbound — Cycle de vie de partie et contrat d'état pour le front

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 1 à 78 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
# État du moteur de partie

**Ce fichier décrit l'INSTANT T du moteur de partie** — ce qu'il fait aujourd'hui, ce qu'il refuse
et ce que chaque refus attend. Sa doctrine est celle de `.agent/roadmap.md` § « Mis de côté » :
écarter est permis, écarter en silence ne l'est pas, et chaque ligne porte **ce qui la
débloquerait**.

Le RÉCIT — comment chaque pièce est arrivée, ce qu'elle a mesuré, ce qu'elle a corrigé — vit dans le
dossier de la task qui l'a livrée (`docs/tasks/task-NN-*.md`, section `## Journal des .agent` ou
`## Mesures`) ; les DÉCISIONS vivent en ADR (`docs/adr/README.md`). Voir
`.agent/conventions.md` § « Où va l'historique ».

> Découpage de ce fichier : [ADR 0001 — Le découpage de `.agent/moteur.md`](../../../../../docs/adr/0001-le-decoupage-de-moteur-md.md).

### Cycle de vie de partie (`SessionStatus` + workflow, `docs/getdesign.md` §12.12)

| Écarté | Pourquoi | Ce qui le débloque |
|---|---|---|
| Place `draft` | Rien ne crée de session avant son montage : `RiftboundStartGameSession` écrit la session **et** le snapshot 0 dans le même geste, et `POST /api/sessions` la crée complète. | Un écran de création en plusieurs étapes qui persiste avant que les sièges soient arrêtés. |
| Place `abandoned` | Aucune route, aucun bouton n'abandonne une partie. Une place que rien n'atteint est un état inatteignable de plus dans le `match` de chaque appelant. | Un `POST /api/sessions/{id}/abandon`, ou une purge des parties humaines jamais reprises. |

**`winnerIndex` et `conclude` ont leur producteur** : une partie se conclut réellement, et par les
points (471.1/471.2) dans 100 % des parties CPU vs CPU mesurées.
[ADR 0002](../../../../../docs/adr/0002-winnerindex-et-conclude-ne-sont-plus-ecartes.md).

> Le renommage `in_progress` → `playing` que la maquette propose est **refusé**, pas écarté : il
> casserait les lignes existantes et l'index `(game_id, status)` pour un synonyme.

**La machine a QUATRE transitions.** `begin_play` (118) et `conclude` (474) gardent le monopole du
sens de la marche ; `rewind_to_setup` et `rewind_to_play` ramènent une partie sur le statut qu'un
**état repris** implique (`POST /api/sessions/{id}/rollback`) et ne vont que vers l'arrière, gardées
par les **mêmes** questions lues à l'envers. Le retour arrière n'ajoute donc **aucune** méthode à
`GameSessionLifecycleInterface`, et un second jeu l'aura sans écrire une ligne.

**La mécanique ne décide rien, et la décision ne touche pas au plateau** — deux choses découplées
et balisées ([ADR 0066](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :
`Game/` applique des valeurs de décision, `Game/Decision/` lit des vues, `Service/GameSetup/` est
l'arbitre entre les deux. Le tableau ci-dessous nomme, par genre d'attente, la politique CPU qui
RÉPOND — un aveu, jamais une stratégie : ce qu'un siège décide viendra du plan de jeu et des
simulations.

### Contrat d'état pour le front (`awaiting.kind`, §12.12)

Le vocabulaire est **fermé** — neuf valeurs, et les neuf ont un producteur **et** un répondeur
depuis le 2026-08-26, ce que `SeatDecisionContractTest` `#plus-aucune-orpheline` affirme au lieu de
le laisser deviner. La forme servie de chaque `detail` est le contrat de `.agent/routing.md` ;
ce tableau dit qui produit, qui répond et sous quelle règle.

| `kind` | Règle | Ce qui l'ouvre | Politique CPU (un aveu, jamais une stratégie) |
|---|---|---|---|
| `mulligan` | 117 | le Setup, siège par siège | `keeps_for:{critère}`, ou `unplayable_first_turn` en repli |
| `discretionary` | 411.1 | la Main Phase | `first_play_activate_move` — deux voisins nommés, `first_play_move_activate` et `first_play_then_first_move`. **Aucun des trois ne CACHE** (422, `#cacher-une-carte`) |
| `pay` | 445 | un item Pending que le pool ne couvre pas ; le coût de base d'une déclenchée (383.3.b) ; son coût **optionnel** (383.3.a) | `most_runes_ready` ; `declines_optional_costs` |
| `reaction` | 309.1.a | un **sort** finalisé qui *lingers* (359.3.c) | `pass_always` (le défaut) — deux voisins nommés, `first_reaction` et `best_score:{profil}` |
| `showdown` | 308.1.a | un Showdown ouvert, au détenteur du Focus | `pass_focus_always` (le défaut) — un voisin nommé, `first_showdown_play` |
| `target` | 355.8 | un sort qui cible (355.5) ; une capacité **déclenchée** qui cible (355.5.b) ; un **sort sur la Chain** qu'un contre vise (355.9.a.2, 426) ; une **carte dans une zone hors Board** qu'un effet fait jouer (355.9.a, 420.3 — `#le-play-en-resolution`) ; un **JOUEUR** (355.9.a — `#choisir-un-joueur`) ; **jusqu'à N objets** (355.13 — `#jusqu-a-n-objets`) | `first_legal_target` — il désigne les premières candidates jusqu'à N, **jamais `done` tant qu'une candidate reste** |
| `choice` | 423.1.a / 383.3.b / 355.3 / 437.1 / 451.1 / **383.3.a.3** | une carte de la main à désigner ; un coût de base ; un **mode** à puces ; le dessus du Main Deck à **prédire** ; une **case** du Board où envoyer une unité ; un **coût qu'un « you may » demande en RÉSOLUTION** | `first_card_in_hand` ; `first_mode` ; `keeps_top_card` ; `first_location` ; `declines_optional_costs` |
| `order_triggers` | 382 (383.3.d) | un lot de **plusieurs** déclenchements d'un même siège | `offer_order` |
| `none` | — | le moteur n'attend personne | — |

**Une question à réponse unique ne se pose pas** — le moteur la tranche sans insérer de pas : le
pool qui couvre (445), une cible légale unique (355.10.d.2), un lot d'un seul déclenchement
(383.3.d). **Un coût OPTIONNEL est la seule exception** (383.3.a) : payer sans demander déciderait
*oui* à la place du contrôleur.

<a id="plus-de-legalactions"></a>
**`legalActions` N'EST PAS SERVI**, et chaque fois qu'un texte du dépôt écrit « X est dans
`legalActions` », il faut lire « X est dans l'**offre du moteur** ». La clef est **absente** de
`GET /state` — ni `null`, ni `[]` — et le front **compose** l'identifiant du geste qu'il envoie ;
`POST /action` en vérifie l'appartenance à cette même offre, donc rien ne devient « accepté parce
que bien formé ». L'offre a **trois lecteurs** : `unplayable` par carte, cette validation, et les
`alternatives` du journal. [ADR 0003](../../../../../docs/adr/0003-le-retrait-de-legalactions.md).

**Deux identifiants ne désignent RIEN et referment pourtant une question** — `predict:{rang}:keep`
(437.1.a) et, depuis la task-132, **`target:{rang}:done`** (355.13, `#jusqu-a-n-objets`). Ce sont
des réponses de la MÊME offre, posées en **QUEUE** pour qu'une politique qui prend la première ne
renonce pas par accident.

<a id="gagner-par-une-instruction"></a>
**UNE INSTRUCTION FAIT GAGNER PAR LE CHEMIN DE LA 474** (195, task-159 — `The Grand Plaza` : « *When you
hold here, if you have 7+ units here, you win the game* »). `ExecutableEffect::WinGame` écrit la fin de
partie sur le plateau par `Boardgame::winGame()`, le jumeau de `checkVictoryCondition()`, et c'est
`conclude` qui la constate ensuite (`ExecutableEffect` `#par-conclude`) : aucune écriture de statut à
part, donc une seule façon de gagner et des mesures comparables. « *7+ units here* » se compte à la
Location de la source (199.1, `RiftboundEffectCompiler` `#un-compte-ici`). Mesure : [task-159](../../../../../docs/tasks/task-159-les-neuf-battlefields-dogn.md#mesures).

<a id="la-fin-en-overtime"></a>
**LE TEMPS ATTEINT SE DÉCLARE, ET LE MOTEUR TERMINE LA PARTIE EN OVERTIME** (règlement de tournoi 408.2 / 408.4) : `declare_time_reached` sur `POST /action`, ou l'option `clock` d'un scénario, pose la `ModeClock` ; l'Expiration Step compte chaque tour (`Boardgame::endTurnOnTheClock()`), et la fin du dernier tour supplémentaire écrit la victoire à deux points d'écart ou la nulle (`winnerIndex` nul, `endedBy` dans `clock`), que `conclude` constate.
Sous la variante 408.4, le plus de points gagne et une égalité passe en mort subite, close par le point suivant dans `checkVictoryCondition()`.
Une partie que personne ne chronomètre garde une horloge inerte et ne voit jamais ce compte ([ADR 0170](../../../../../docs/adr/0170-schema-1-107-l-horloge-du-mode-dans-l-etat.md), [ADR 0173](../../../../../docs/adr/0173-schema-1-108-la-regle-d-overtime-et-le-fait-de-fin.md)).

<a id="le-token-qui-a-cesse"></a>
**UN TOKEN TUÉ RESTE TROUVABLE LE TEMPS QUE SA MORT SE TRAITE** (186.1, 808.1.d.3, schéma 1.100, task-222) : `ZoneTransfer`
le note en arrivant au Trash, `Boardgame::findCard()` le rend hors de toute zone (`#les-tokens-qui-ont-cesse`), et le
Cleanup l'oublie dès que ni un fait, ni une capacité en attente d'ordre, ni un item de la Chain ne le nomme
([ADR 0145](../../../../../docs/adr/0145-schema-1-100-deploy-et-le-jeton-bomb.md)).

<a id="les-jetons-du-reglement"></a>
**UN JETON QUE LE RÈGLEMENT ÉCRIT SE COMPILE UNE FOIS** (187.12, task-222) : `Resources/Knowledge/RuleTokens.json` porte la
citation, `riftbound:ast:generate` l'écrit sous `CardAst/rule-tokens/{identité synthétique}.json`
(`GenerateCardAstCommand` `#les-jetons-du-reglement`), hors de tout balayage du corpus ; `RiftboundCardAstReader` l'y lit.
