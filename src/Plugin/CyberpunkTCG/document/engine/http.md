# Le contrat HTTP du moteur Rust de Cyberpunk TCG — contenu `1.0`

<a id="contrat"></a>

Ce document dit le **contenu** des dix routes de jeu de `cyberpunk_tcg` : les quatre d'E11, et
[les six qu'E12 ajoute](#routes-e12), toutes servies. Il dit ce que chaque route lit sous l'enveloppe, et ce
qu'elle rend sous `result` ou `refusal`. La **forme** commune — l'enveloppe,
les deux versions, les statuts, les erreurs — est [`native/core/CONTRACT.md`](../../../../../native/core/CONTRACT.md) ;
la version du contenu est `routes::CONTENT` (`native/cyberpunk/src/routes.rs`), publiée par `GET /health`.

Chaque forme est celle que le moteur PHP produit, **le moteur PHP fait foi** : une route rend ce que `Game/Engine/Referee`
et `Game/Measure/GameMeasure` rendent, les mêmes objets écrits par leurs `toArray()`, rien ajouté, rien retiré. Né avec
la fiche [cyberpunk E11/1.5](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/1.5-le-contrat-http-du-service.md).

<a id="aujourd-hui"></a>
## Ce que les routes font aujourd'hui

Chacune des routes servies **lit son corps entièrement** — clefs exactes, types, l'état par le contrat d'état
([`state.md`](state.md), relu par `state::read_value`), la déclaration face à la graine puis ses jets, les comportements
dans leur liste fermée —, **puis répond `200` ou `422` pour tout état qu'une partie produit**. Tout autre état reçoit `400` : la garde rencontrée
le nomme par l'une des [deux erreurs](#erreurs-nommees), aucune route ne répond `501`. Ce qui est servi, fiche par
fiche :

| Route | Servie en `200` (ou `422`) | Fiche |
|---|---|---|
| `advance` | `roll_for_chooser` : tour 0, personne de choisi, aucune demande | [E11/3.1](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.1-la-mise-en-place-qui-commence.md#livree) |
| `advance` | `shuffle_and_draw`, `mulligan_redraw`, `spend_legends`, `begin_first_turn` : tour 0, le premier joueur fixé, aucune demande — la mise en place jusqu'au tour 1, sa Start Phase exclue | [E11/3.2](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.2-la-mise-en-place-le-mulligan.md#livree) |
| `advance` | `check_seven_gigs`, `ready`, `draw`, `open_main_phase` : la Start Phase, aucune demande, aucun effet en attente ni en cours — `start_of_turn_effects` est servi depuis E11/3.29 (ligne plus bas) et un `ready` qu'un effet à durée de Memory Relapse ou de Pacifica Netrunner interdit est servi depuis E11/3.27 ; `begin_overtime`, `begin_turn` : la fin du tour après `reset_turn_actions` ; chacun avec la fin de partie qu'il prononce | [E11/3.3](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.3-le-debut-du-tour.md#livree) |
| `advance` | `lose_lag`, `reset_turn_actions` : la fin du tour après `end_of_turn_effects` (`end_of_turn_triggers` et `end_of_turn_effects` sont servis depuis E11/3.29, ligne plus bas) | [E11/3.5](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.5-passer-le-tour.md#livree) |
| `legal-actions` | la demande `first_or_second` ; la demande `mulligan` | E11/3.1 ; E11/3.2 |
| `answer` | une réponse à `first_or_second` (`go_first`, `go_second`) ou à `mulligan` (`keep_hand`, `use_mulligan`), ou son refus | E11/3.1 ; E11/3.2 |
| `legal-actions` | la demande `roll_in` | [E11/3.4](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.4-le-roll-in.md#livree) |
| `answer` | `pass_turn` à la demande `main_phase`, l'obligation d'attaquer jugée par `AttackRules` depuis E11/3.12 (le refus de 2.1) ; les refus qui ne dépendent pas de l'offre entière (un autre siège, un identifiant d'une autre demande ou illisible, `pass_turn` qui désigne) — l'offre de `main_phase` est servie depuis E11/4.1, ligne plus bas | [E11/3.5](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.5-passer-le-tour.md#livree) |
| `answer` | `sell_for_turn` à la demande `main_phase`, acceptée (`paid: []`, `skipped: []`, la demande restant ouverte) ou refusée avec chacun des refus de `SellRules` (l'arité, 8.11.1 une vente déjà faite, 11.12.2 hors de la main, 3.12.1 sans Sell Tag) : `SellRules` en décide seule, l'offre entière n'y change rien | [E11/3.6](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.6-vendre-une-carte.md#livree) |
| `answer` | `play_unit` à la demande `main_phase` : le coût imprimé payé (`paid`, dans l'ordre du PHP), l'Unit au terrain, prête, avec Lag ; ses refus (arité, hors de la main, autre type, coût `null`, coût non payable en entier, 11.1.2) — un coût qu'une ligne changerait est lu depuis E11/3.25, ligne plus bas ; un `play_program` accepté est servi depuis E11/3.21, ligne plus bas. Ce qu'une carte entend du jeu (`{Play}`, évènement `play`, Legend dépensée) est servi depuis E11/3.29, ligne plus bas | [E11/3.7](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.7-jouer-une-unit.md#livree) |
| `answer` | `play_gear` à la demande `main_phase` : le même geste, le Gear dernier de la zone de son porteur, face visible, sans orientation, `equippedTo` son porteur ; ses refus, le porteur compris (4.10.1, 4.10.2) — un coût qu'une ligne changerait et une ligne héritée non exécutée sont lus depuis E11/3.25, ligne plus bas. Ce qu'une carte entend du jeu (évènement `play`, Legend dépensée) est servi depuis E11/3.29, ligne plus bas | [E11/3.8](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.8-jouer-un-gear.md#livree) |
| `answer` | `call_legend` à la demande `main_phase` : 1 €$ payé (`paid`, dans l'ordre du PHP, la Legend appelée pouvant payer son propre appel), la Legend retournée face visible, `calledThisTurn` ; ses refus (arité, 11.14.2 déjà appelé ce tour, 11.14.1.1 pas une Legend face cachée du siège, 11.1.2 coût non payable en entier) — un appel qu'une ligne rend gratuit est lu depuis E11/3.25, ligne plus bas. Ce qu'une carte entend de l'appel (`{Call}`, Legend dépensée) est servi depuis E11/3.29, ligne plus bas ; `react_call_legend` à la demande `react` suit le même geste depuis E11/3.13 | [E11/3.10](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.10-appeler-une-legend.md#livree) |
| `answer` | `play_legend` et `go_solo` à la demande `main_phase` : une Legend face visible du Legends area jouée au field avec ses Gears équipés, le coût payé (`paid`, dans l'ordre du PHP — sans elle-même pour `play_legend`, elle-même comprise pour `go_solo`, FAQ A10), avec Lag, dans l'orientation du paiement pour `play_legend` (4.5.1), prête pour `go_solo` (FAQ A9) qui écrit l'effet à durée « It can attack this turn » (`keywords.N`, lu par l'attaque de E11/3.12) ; leurs refus (arité, pas une Legend du Legends area ou un Gear équipé, face cachée 5.7.4.1, coût `null` 4.5.3, pas de {Go Solo} 11.29, coût non payable en entier 11.1.2) — un coût `go_solo` que le rival ou un effet à durée changerait est lu depuis E11/3.25, ligne plus bas. Ce qu'une carte entend du jeu (`{Play}`, évènement `play` — une Legend du field est aussi une Unit, 4.2.1 —, Legend dépensée) est servi depuis E11/3.29, ligne plus bas | [E11/3.11](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.11-une-legend-au-field.md#livree) |
| `answer` | `play_program` à la demande `main_phase` : ses refus (arité, hors de la main, autre type, coût `null`, coût non payable en entier, 11.1.2) ; un Program accepté est servi depuis E11/3.21, ligne plus bas — le PHP met son texte en attente et ferme la demande (E11/3.18) —, et un coût qu'une ligne ou « your next Program » changerait est lu depuis E11/3.25, ligne plus bas | [E11/3.9](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.9-jouer-un-program.md#livree) |
| `answer` | `attack` à la demande `main_phase` : l'attaquant dépensé, l'attaque déclarée (`declare`, la cible `null` pour le Gig area), la demande fermée (`paid: []`, `skipped: []`) ; ses refus (arité, 9.3.1 pas une Unit prête du terrain, 2.6 une interdiction d'attaque en vigueur qui couvre l'attaquant — nommée ou par sa classe, lue depuis E11/3.27, 9.3.1.1 Lag, 9.3.2.2 Gig area vide, 9.3.2 pas une cible, 9.3.2.1 une cible prête) — une ligne persistante qui interdit, restreint ou permet l'attaque, une permission `can` et une restriction `only` sont lues depuis E11/3.27 (rebase sur main). Ce qu'une carte entend de l'attaque (`{ATTACK}`, évènement `attack`, attaquant dépensé) est servi depuis E11/3.29, ligne plus bas | [E11/3.12](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.12-attaquer.md#livree) |
| `advance` | `open_react_step` : une attaque au pas `declare`, personne de demandé, aucun effet en attente — l'attaque au pas `react`, le siège qui défend demandé (`react`) ; `resume_react_step` est servi depuis E11/3.18 (ligne plus bas), `fight` est servi depuis E11/3.14 et `open_steal_step` / `steal` depuis E11/3.15 (lignes suivantes) | [E11/3.12](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.12-attaquer.md#livree) |
| `advance` | `fight` : une attaque au pas `fight` contre une Unit, personne de demandé, aucun effet en attente — les powers courantes comparées (`revealed.powers`), les perdants (`revealed.losers`, la power décide, des powers égales font perdre les deux), chaque perdant vaincu par l'Unit adverse de power strictement positive (`revealed.defeated` : la pièce, la zone où elle est allée, ses Gears qui l'ont suivie ; une Legend vaincue rejoint `removed`), la borne `next_time_this_turn` dépensée, l'attaque finie et la demande `main_phase` rouverte (`skipped: []`) — les remplacements en attente ou rencontrant une défaite et le combat retenu sur une marque servis depuis E11/3.26 (ligne plus bas), les lecteurs persistants (combat gagné, power) lus depuis E11/3.25, ligne plus bas ; l'interdiction de défaite est lue depuis E11/3.27, ligne persistante comprise (rebase sur main). Ce qu'un combattant ou une défaite fait entendre (`{DEFEATED}`, évènement) est servi depuis E11/3.29, ligne plus bas | [E11/3.14](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.14-le-combat.md#livree) |
| `advance` | `open_steal_step` : une attaque au pas `steal` contre le Gig area, aucun dé choisi et au moins un dé à choisir, personne de demandé, aucun effet en attente — la power courante, le nombre brut `steals` (zéro à power 0, sinon ⌊P / 10⌋ + 1) et `toChoose` (plafonné par les Gigs de la Gig area adverse) dans `revealed`, la demande `steal` ouverte au joueur actif ; les lecteurs persistants de power et `StealsFewer` sont lus depuis E11/3.25, ligne plus bas ; une restriction de vol est lue depuis E11/3.27, ligne persistante comprise (rebase sur main) | [E11/3.15](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.15-le-vol-d-un-gig.md#livree) |
| `advance` | `steal` : une attaque au pas `steal` contre le Gig area, les choix clos, personne de demandé, aucun effet en attente — les remplacements appliqués — déjà décidés, nouveau ou en attente ouvrant leur pas depuis E11/3.26 (ligne plus bas) — et leurs marques effacées, les dés choisis déplacés ensemble dans l'ordre choisi à la fin de la Gig area de l'attaquant, propriétaire et valeur conservés (`revealed.stolen`, et `revealed.prevented` seulement si un dé est empêché), la victoire d'overtime prononce aussitôt la fin de partie, sinon l'attaque est finie et `main_phase` rouverte ; lecteur persistant et `StealsFewer` lus depuis E11/3.25, ligne plus bas ; une restriction de vol est lue depuis E11/3.27, ligne persistante comprise (rebase sur main). Ce que le vol fait entendre (déclencheur, marque rétrospective, déclencheur créé) est servi depuis E11/3.29, ligne plus bas | [E11/3.15](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.15-le-vol-d-un-gig.md#livree) |
| `legal-actions` | la demande `steal` : l'offre entière, triée par identifiant — chaque dé de la Gig area adverse non déjà choisi, quel que soit son propriétaire ou sa valeur ; comme en PHP, ni la power ni les restrictions ne limitent les candidats, seulement le compte à choisir ; une offre vide est `400 invalid_state`, le PHP la refusant en levant | [E11/3.15](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.15-le-vol-d-un-gig.md#livree) |
| `answer` | `steal_gig` à la demande `steal` : ses refus (arité, 11.5.1.4 pas un dé de la Gig area adverse, 11.5.1.4.2 dé déjà choisi) ; accepté, le dé rejoint `attack.chosen` sans bouger (`paid: []`, `skipped: []`), la demande restant ouverte tant qu'il reste un choix — sur le chemin accepté, lecteur persistant et `StealsFewer` lus depuis E11/3.25, ligne plus bas ; une restriction de vol est lue depuis E11/3.27, ligne persistante comprise (rebase sur main) | [E11/3.15](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.15-le-vol-d-un-gig.md#livree) |
| `advance` | les pas du socle des effets, pris AVANT tout pas de la phase (10.11.1) : `ask_effect_order` (deux effets en attente du siège servi ou plus, la demande `order_effects` ouverte, `revealed.effects` dans l'ordre d'arrivée), `open_effect` (un seul effet en attente, sorti de `pending` dans `resolving` à sa première instruction, son siège écrit `resolver`, `revealed` avec `condition` le verdict de la condition de tête lue (E11/3.19), `null` quand il n'y en a pas — les formes qui demandent les cibles et les comptes sont servies depuis E11/3.20 (ligne plus bas)), `ask_choice` ouvrant `optional_effect` (un « may » sans réponse), `choose_targets`, `choose_option` ou `choose_number` (E11/3.20, ligne plus bas), `resolve_instruction` passée over (`declined`, `if_you_do`, `otherwise`, `no_choice`, et depuis E11/3.19 `instead` et `condition`, les conditions évaluées — les formes qui demandent les cibles et les comptes servies depuis E11/3.20, ligne plus bas), `finish_effect` (plus d'instruction : l'effet cesse de se résoudre, `resolver` effacé si plus rien n'est en attente, un Program tenu rendu au trash de son propriétaire, `revealed.program` — un Program que le texte renvoie sous le deck est servi depuis E11/3.21, ligne plus bas —, une ligne de remplacement servie depuis E11/3.26, ligne plus bas), `resume_main_phase` (rien en attente ni en cours, pas d'attaque : la demande `main_phase` rouverte) et `resume_react_step` (une attaque au pas `react` : la demande `react` du siège qui défend rouverte, 9.11) | [E11/3.18](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.18-le-socle-des-effets.md#livree) |
| `legal-actions` | la demande `order_effects` : l'offre entière dans l'ordre d'arrivée — `resolve_effect:e{id}` pour chaque effet en attente du siège servi (10.12) ; la demande `optional_effect` : `apply_effect` puis `decline_effect`, dans cet ordre, l'`effect` de la demande portant la place `{next}.modality`, le texte imprimé et la règle du choix (2.1.1, 2.7 un `pay`, 10.26 un remplacement) — servie quand l'instruction peut avoir lieu ; `choose_targets`, `choose_option` et `choose_number` servis depuis E11/3.20 (ligne plus bas), `order_replacements` servi depuis E11/3.26 (ligne plus bas) | [E11/3.18](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.18-le-socle-des-effets.md#livree) |
| `answer` | `resolve_effect:e{id}` à la demande `order_effects` : l'effet nommé s'ouvre (`open_effect`, sa condition de tête lue depuis E11/3.19, les formes qui demandent les cibles et les comptes servies depuis E11/3.20) ; `apply_effect` et `decline_effect` à la demande `optional_effect` : la liaison à `{next}.modality`, ou `next` passé à l'instruction suivante (un « may … instead » décliné lie le refus, option 0, et `next` revenu à l'instruction d'avant) ; leurs refus (un autre siège, une action hors de la liste fermée, refusée avec la règle du choix et la liste qu'il pouvait nommer) | [E11/3.18](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.18-le-socle-des-effets.md#livree) |
| `advance` | les conditions (E11/3.19), lues à la résolution jamais stockées : la tête d'`open_effect` (fausse, l'effet se résout sans rien faire, `next` passé à la dernière instruction), la condition du « may … instead » demandé avant (fausse, l'instruction se poursuit ; tenante, son offre servie depuis E11/3.20) et les causes d'une instruction passée (`instead`, `condition`) — les dix gestionnaires de `Game/Effect/Handler/*Condition.php`, les formes qui demandent les cibles et les comptes (`Counting`, `Designated`, `GigValues`) servies depuis E11/3.20 (ligne plus bas) ; la power de `this` sous un lecteur persistant lue depuis E11/3.25 (ligne plus bas) et sous un combat retenu sur une marque servi depuis E11/3.26 (ligne plus bas), `Standing::holds` lu depuis E11/3.25, la condition de la précédente pour un « otherwise » et les formes qui demandent les cibles servies depuis E11/3.20 (ligne plus bas), la lecture `EventMatch` et l'écriture des marques servies depuis E11/3.29 (ligne plus bas) | [E11/3.19](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.19-les-conditions.md#livree) |
| `advance` | les cibles et les comptes (E11/3.20), lus de l'état et du CardAst jamais stockés : `ask_choice` ouvrant `choose_targets` (les pièces du premier rôle que le gestionnaire du verbe choisit, liées à `{at}.{role}`, `.by.{seat}` pour un « each player »), `choose_option` (les options d'un choix ou « choose a card type ») et `choose_number` (le nombre d'un montant, borné par les faces du dé) ; le choix d'effets : « both » sans demande (`revealed.choice` « both »), l'option liée reprise (`revealed.choice` son rang), sinon le `choose_option` de son choisisseur offert ou passé `no_choice` ; l'Unit qu'un « the next time » attend choisie d'abord à `{at}.trigger.event.actor`, offre nulle ⇒ passée `no_choice` ; la condition de la précédente d'un « otherwise » lue et l'offre du « may … instead » tenant servie — la création du déclencheur est servie depuis E11/3.27 (rebase sur main : la forme bornée et la création simple d'un `DelayedTrigger`) ; la ligne de remplacement et la power sous un combat retenu sur une marque sont servies depuis E11/3.26 (ligne plus bas), les lecteurs persistants lus depuis E11/3.25 (ligne plus bas) | [E11/3.20](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.20-les-cibles-et-les-comptes.md#livree) |
| `legal-actions` | les demandes `choose_targets` (les candidats du premier rôle à choisir, les sélections servies dans l'ordre, 10.31.2), `choose_option` (les options d'un choix ou les types de carte) et `choose_number` (les nombres d'un montant, bornés par les faces du dé choisi) ; quand le span autorise zéro pièce, `choose_no_target` (« Ne choisir aucune cible », 2.8) s'ajoute aux sélections (zéro occurrence au harnais, aveu nommé couvert par le vecteur déclaré) | [E11/3.20](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.20-les-cibles-et-les-comptes.md#livree) |
| `answer` | `choose_targets` : la liaison au rôle (les cartes, les dés et les zones de Gig choisis), ses refus (10.31.2 une pièce hors des candidats, le compte hors du span borné) ; `choose_no_target` : une liaison VIDE au rôle, le choix fait de rien pour ne pas être redemandé (10.31.1), refusé quand le span impose au moins une pièce (10.31.2) ; `choose_option` : l'option liée à la place de la demande, un type de carte par son rang, refusée hors des options offertes (10.31) ; `choose_number` : le montant à `{next}.amount`, jamais négatif — `n-1` est le nombre 1 et la direction « decrease », `option: 1` | [E11/3.20](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.20-les-cibles-et-les-comptes.md#livree) |
| `advance` et `answer` | les événements entendus : les pas `start_of_turn_effects`, `end_of_turn_triggers` et `end_of_turn_effects` (rien dû, un moment « At the start/end of your turn », un déclencheur créé dû — `revealed.fired` —, le déclencheur du Rival non dû, `expired` et `lapsed`), et ce que chaque geste fait entendre — `{Play}`, `{Call}`, `{ATTACK}`, `{DEFEATED}`, les évènements `play`, `attack`, `spend`, `use` {Blocker}, `roll_in` puis `roll`, `steal`, `win_fight`/`lose_fight`, `defeat` — : chaque ligne rencontrée devient en attente (`effects.pending`, la demande fermée) ou reste sautée et nommée (`skipped`), les marques `first_time_each_turn` et rétrospectives s'écrivent (`effects.oncePerTurn`) ; les restrictions qu'un évènement entend sont lues depuis E11/3.27, ligne persistante comprise (rebase sur main) ; un remplacement est servi depuis E11/3.26 (ligne plus bas) et la power d'une source pendante qu'un lecteur persistant modifierait est lue depuis E11/3.25, ligne plus bas | [E11/3.29](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.29-les-evenements-entendus.md#livree) |
| `legal-actions` | la demande `react` : l'offre entière, triée par identifiant — `react_call_legend` (une Legend face cachée du Legends area, 1 €$ payable), `block` (une Unit prête du terrain qui a {Blocker}), `react_play_program` (un Program {Quick} de la main, payable), `end_react_step` toujours — servie entière, ou arrêtée par `400 unserved_form` sur une forme persistante hors du recensement suivi ; un coût qu'une ligne changerait est lu depuis E11/3.25, ligne plus bas. Les candidats `react_activate` (une ligne {Quick} activée) sont servis depuis E11/3.28, ligne plus bas | [E11/3.13](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.13-la-react-step.md#livree) |
| `answer` | `react_call_legend` à la demande `react` : l'appel de E11/3.10, la demande `react` restant ouverte (9.8) ; `end_react_step` : l'attaque au pas `fight` (une Unit défend) ou `steal` (le Gig area), la demande fermée (`paid: []`, `skipped: []`) ; `block` : l'Unit dépensée, devenue la cible de l'attaque, la demande `react` restant ouverte (9.7) ; `react_play_program` : jugé comme `play_program` (E11/3.9), un Program accepté servi depuis E11/3.21, ligne plus bas (son texte) ; leurs refus (arité, 11.14.2, 11.14.1.1, 11.1.2 ; 9.12 l'arité ; 9.9 pas une Unit prête, 11.28.1 sans {Blocker}, 10.22 attaquant « can't be blocked », 11.28.3.1 déjà cible ; 9.10.1 hors de la main, 11.30.1 sans ligne {Quick}) — un attaquant « can't be blocked » et {Blocker} donné par une ligne persistante sont lus depuis E11/3.25, ligne plus bas. Ce qu'un blocage fait entendre (`spend`, `use` {Blocker}) est servi depuis E11/3.29, ligne plus bas ; `react_activate` est servi depuis E11/3.28, ligne plus bas | [E11/3.13](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.13-la-react-step.md#livree) |
| `advance` | les verbes du terrain (E11/3.22), résolus dans `resolve_instruction` : `ready` et `spend` (chaque carte désignée tournée là où elle a une orientation et n'est pas déjà ainsi, `spend` entendu ensuite — `revealed.{verb}` les cartes tournées, `pending` le compte entend), `defeat` (chaque pièce désignée encore en jeu vaincue, sa power lue AVANT qu'elle ne parte, `revealed.defeated` pièce, zone, Gears qui l'ont suivie, siège, `pending`), `gain_power` et `lose_power` (le montant lu à la résolution — valeur du Gig mesuré choisie gelée, power courante de la source ou power mémorisée partie, coût imprimé de la carte nommée — donné pour sa durée, signé négativement pour `lose_power`, `revealed.given` cartes, montant, durée), `give` (power ou mot-clef donné, `forEach` compté à la résolution) et `have` (idem, son `while` le moment où elle s'applique), `equip` (lie le Gear maintenant équipé, n'équipe pas une seconde fois), `play` (chaque carte désignée jouée par le geste du tour depuis la main, le trash ou le deck, payée ou gratuite — `revealed.played` cartes et porteur —, « your next Program » n'en jouant aucune et écrivant l'effet à durée `revealed.nextProgram`), `call` (une Legend face cachée du Legends area retournée, `calledThisTurn` écrit, une fois par tour, `revealed.called` carte et pending) ; le « Give a friendly Unit these effects » lie l'Unit choisie puis reprend aux options dans l'ordre ou au choix `instead` qui suit, sa condition lue (`revealed.passed: instead`) ; l'interdiction « can't ready » que le verbe `ready` lit (`turnable`, carte nommée ou classe) est servie depuis E11/3.27, ligne persistante comprise — un remplacement rencontré ou une marque qui nomme l'action et une power lue sous un combat retenu servis depuis E11/3.26 (ligne plus bas), les lecteurs persistants, les coûts changés, les marques « your first … each turn » et la dépense des effets « your next Program » lus depuis E11/3.25, ligne plus bas — une instruction que la modalité confie à `RestrictionHandler` est servie depuis E11/3.24, ligne plus bas | [E11/3.22](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.22-les-verbes-du-terrain.md#livree) |
| `advance` | les verbes de zone (E11/3.21), résolus dans `resolve_instruction` : `draw` (le contrôleur pioche une carte à la fois, autant que le montant le dit — valeur imprimée, nombre choisi pour « up to », `forEach` compté à la résolution —, qui pioche étant l'acteur, un siège qui a refusé son « may » ne piochant rien, un deck vide faisant perdre aussitôt par `empty_deck`, les cartes déjà piochées restant piochées), `discard` et `trash` (les cartes désignées — ou le dessus du deck du contrôleur pour un montant, autant que possible sans perdre la partie — vers le trash de leur propriétaire, face visible au sommet, `revealed.moved` carte, zone d'arrivée, siège), `bottom_deck` (sous le deck de leur propriétaire, face cachée, dans un ordre tiré au hasard du jeu quand deux cartes ou plus d'un même propriétaire y vont ensemble, « the rest » lu par `Designated`, et « Bottom-deck it after you play it » : le Program joué tenu nommé par un effet à durée que `finish_effect` lira — `revealed.afterPlayed` —, déjà au trash déplacé maintenant, rien joué ne faisant rien), `return` (la source tant qu'elle gît au terrain, lue chez son contrôleur, vers la main de son propriétaire avec ses Gears), `move` (le Gear de la source équipé à l'Unit choisie, dernier de sa zone, `revealed.equipped`), `search`, `look_at` et `reveal` (rien ne bouge : les cartes liées, `revealed.shown` les cartes et les sièges qui les voient — le contrôleur seul, les deux sièges pour une révélation) ; une Legend déplacée est retirée du jeu (`removed`) à la place, les Gears suivent leur porteur en perdant leur équipement ; le texte d'un Program joué (`play_program` et `react_play_program` acceptés, le `play` par effet d'un Program) pend ses lignes en effets en attente de source sans zone, la carte tenue jusqu'à ce que son dernier effet finisse ; un remplacement rencontré ou une ligne de remplacement servis depuis E11/3.26 (ligne plus bas) — aucun verbe de zone du PHP ne lit `Restrictions` (review 3.21 ; seuls `OrientHandler` et `RestrictionHandler` la référencent dans `Game/Effect/Handler/`) — une instruction que la modalité confie à `RestrictionHandler` est servie depuis E11/3.24, ligne plus bas | [E11/3.21](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.21-les-verbes-de-zone.md#livree) |
| `advance` | les verbes des Gigs et des Eddies (E11/3.23), résolus dans `resolve_instruction` : `steal` (les dés rivaux choisis déplacés ensemble à la fin de la zone de Gig du contrôleur, valeur et propriétaire conservés, le vol entendu une fois les dés déplacés — `revealed.gigs` dé, propriétaire, zones, avant/après, `pending` —, la forme « steals N fewer Gig » écrivant l'effet à durée `revealed.given` avec `fewer`, et les remplacements servis — déjà décidés, nouveau ou en attente ouvrant leur pas depuis E11/3.26 (ligne plus bas) : une marque appliquée remplace l'action, `revealed.replaced`, une refusée la laisse avoir lieu, les marques effacées), `set` (le dé choisi montre la valeur de l'autre, à sa place, une valeur déjà montrée ou hors de ses faces ne changeant rien), `swap` (les deux dés choisis bougent en même temps, chacun à la fin de l'autre zone, un swap n'étant pas un vol — sans dé d'un côté, rien, FAQ A113), `reroll` (le dé choisi roulé une fois, sa nouvelle valeur tirée du hasard de la partie comme la Roll In, le jet entendu `roll` — un tirage qu'une déclaration refuse ou ne donne pas rend `400 bad_request`, comme le PHP qui lève), `adjust`, `increase` et `decrease` (le dé choisi ou celui qu'un `ref` nomme change du montant choisi ou imprimé, signé par le verbe et la direction de la liaison, un changement nul ou hors des faces ne faisant rien, 6.4.3 — `AdjustHandler` sert les trois verbes), `add` et `sell` (chaque carte désignée rejoint la main ou l'Eddies area de son propriétaire, ses Gears avec elle, une Legend y étant retirée du jeu à la place — `revealed.moved` carte, zones, siège), `pay` (le contrôleur paie le montant en entier ou pas du tout, 11.1.2, ses Eddies prêts d'abord puis ses Legends prêtes, chaque carte dépensée entendue `spend` — `revealed.paid`, `spent`, `pending`) ; `StealsFewer::of` et les lecteurs persistants sont lus depuis E11/3.25, ligne plus bas, un remplacement rencontrant une action d'un `steal`, nouveau ou en attente, et la power courante sous un combat retenu servis depuis E11/3.26, ligne plus bas | [E11/3.23](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.23-les-verbes-des-gigs-et-des-eddies.md#livree) |
| `advance` | les verbes de choix et de permission (E11/3.24), résolus dans `resolve_instruction` : `choose` (« choose a card type », 10.31, FAQ A176 — le type choisi lu dans la liaison à `{at}.target`, son rang dans `CardType::cases()` du PHP, répété à `{at}` et montré `revealed.chosen`, nul quand la liaison ne nomme aucun des quatre types ; ses demandes et réponses sont servies depuis E11/3.18 et E11/3.20), `use` (« A friendly Legend may use {Go Solo} for -2 €$ this turn » — la Legend choisie nommée par un effet à durée `this_turn`, `amount` nul, liée et montrée `revealed.used`, le coût de {Go Solo} qu'elle change restant E11/3.25), `ignore` (« you may ignore the result » — les effets que le jet entendu a rendus en attente retirés de `pending`, ceux dont le déclencheur attend un `roll` et a lié un dé de même propriétaire et de même forme, les dés liés et `revealed.ignored` le compte retiré), et le gestionnaire `RestrictionHandler` que la modalité choisit (`can`, `cannot`, `must` avec une durée — `Handlers::handler()`) : il ÉCRIT l'interdiction, la permission ou l'obligation (l'effet à durée `effects.lasting`, `amount` nul, le nœud à `at` disant ce qu'il interdit), nommant les pièces que son rôle désigne — choisies, reprises (`ref`), ou aucune pour une classe —, liées à `{at}` et montrées `revealed.restricted` (cartes, verbe, modalité, durée ; `next_time_this_turn` pour une permission bornée au prochain attack, ADR 0543, ou une défaite épargnée, ADR 0702) ; aucune pièce désignée hors d'une classe, rien n'est écrit ni lié (FAQ A184). La restriction LUE par un autre geste est servie depuis E11/3.27, ligne persistante comprise (rebase sur main) ; les formes portées par une ligne persistante ne se résolvent jamais — le verdict de lecture de chacune vient de l'export de couverture écrit par le PHP, la lecture des formes exécutées est servie depuis E11/3.25 (ligne plus bas) et toute forme hors du recensement suivi est `400 unserved_form` | [E11/3.24](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.24-les-verbes-de-choix-et-de-permission.md#livree) |
| `advance` et `answer` | les effets persistants (E11/3.25), relus à chaque lecture de l'état, jamais stockés : la power courante sous `PersistentPower::modifiers()` (conditions lues debout par `Standing::holds`, « for each » des Gears équipés), `Gestures::winsFight()` dans `Fight::lost()` (attaquant et défenseur), `StealsFewer::of()` au vol, les coûts sous `ProgramCost::of()` (lignes propres, « for each » compté, coût fixé) et `Gestures::playCost()` (« your first … each turn », « your next Program »), `Gestures::played()` (marques écrites, effets dépensés), `Gestures::callCost()`, `Persistents::useCost()` (péage des rivaux, minimum d'un effet à durée), `Persistents::hasKeyword()` (imprimé, hérité, donné, eu — Lag levé par {Adrenaline} ou {Go Solo}, {Blocker}, « can't be blocked ») et `soloed()`, `Persistents::inheritsUnexecuted()` — les restrictions portées par une ligne persistante sont lues depuis E11/3.27 (rebase sur main), le combat retenu sur une marque et les remplacements étant servis depuis E11/3.26, ligne plus bas | [E11/3.25](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.25-les-effets-persistants.md#livree) |
| `advance`, `legal-actions` et `answer` | les remplacements (E11/3.26) : une action qui en rencontre — `Replacements::met()` puis `pass()` marquent (`effects.replaced`, aucune décidée) ; un seul non décidé s'ouvre (le pas `open_replacement`, le remplacement résolu comme l'effet à sa première instruction, l'effet en cours suspendu, `revealed.replacement` avec `effect`, `controller`, `card`, `printed`, `line`, `optional`, `action`, `suspended`) ; deux ou plus non décidés de même action demandent l'ordre au joueur affecté (le pas `ask_replacement_order`, la demande `order_replacements`, `revealed.replacements` dans l'ordre rencontré, 10.28.1, E8/2.23.4) ; l'offre `legal-actions` de cette demande liste `apply_replacement:r{place}` pour chaque marque non décidée, et la réponse `answer` garde celle nommée et retire les autres non décidées de même action (`ReplacementOrder::chosen()`) ; un remplacement déjà décidé s'applique à la place de l'action (appliqué : `revealed.replaced`, refusé : l'action a lieu, les marques effacées) ; la ligne se résout par l'exécuteur — son « would » tient, « the Gig isn't stolen » empêche l'action de l'événement (`revealed.prevented`, E8/2.21, ADR 0528), sa fin décide sa marque (`finish_effect`, `revealed.replacement` appliquée ou refusée selon la liaison de l'instruction qui remplace) ; le combat retenu sur une marque de défaite se lit (`Attack::fought()`, 1.15, ADR 0880) ; ce qui lirait une restriction est lu depuis E11/3.27, ligne persistante comprise (rebase sur main), un effet persistant en vigueur étant lu depuis E11/3.25, ligne plus haut | [E11/3.26](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.26-les-remplacements.md#livree) |
| `legal-actions` et `answer` | l'activation d'un effet : à la demande `react`, l'offre entière sert les candidats `react_activate` — chaque ligne {Quick} d'une carte du terrain ou du Legends area du siège qui répond, jugée par le refus `react_activate` ; à la demande `main_phase`, l'offre entière est servie depuis E11/4.1 (ligne plus bas), `activate` y compris. `activate` à la demande `main_phase` et `react_activate` à la demande `react` sont jugés pareils : arité et carte amie (8.14), ligne (10.18), verdict de couverture (8.14, avec sa cause), coût (10.19.2, 8.14.1, 11.1.2), invalide (10.20.1 — le contrôle de validité lisant les candidats depuis E11/3.20 : une instruction seule sans pièce à choisir refuse, une qui en trouve valide) ; une désignation de ligne non canonique (`l00`, lue comme 0) est refusée avec le refus générique de la demande, `Offer::judge()` n'acceptant que l'identifiant exact d'une action de l'offre (review E11/3.28) ; pour `react_activate` s'ajoutent la zone lue (11.30.1.2), le jugement interne puis le {Quick} (11.30.1). Acceptée, la ligne est activée comme le PHP : la carte lue par son contrôleur (`controllerOf`, zone contrôlée, jamais le propriétaire), le siège qui paie est le détenteur du Gear, le coût lu dans le texte (`spendFirst`) et payé, la ligne marquée dépensée, ce que l'activation fait entendre (`spend`, `activated`, la power lue sous garde) et l'effet ouvert aussitôt (la demande fermée, `effects.resolving` à sa première instruction, la séquence = l'identifiant de la ligne). Les restrictions que la lecture des candidats rencontre sont lues depuis E11/3.27, ligne persistante comprise (rebase sur main) —, les remplacements et une power sous combat retenu servis depuis E11/3.26 (ligne plus bas), les persistants et les coûts changés lus depuis E11/3.25, ligne plus bas ; une forme de coût qu'`ActivationCost::unread()` ne lit pas lève la `LogicException` du PHP, rendue mot pour mot | [E11/3.28](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.28-activer-un-effet.md#livree) |
| `answer` | une réponse à `roll_in` (`roll_gig`) ou son refus — un jet qu'une carte en jeu entend (Kerry Eurodyne face visible) est servi depuis E11/3.29, ligne plus bas ; un jet qu'une déclaration ne donne pas rend `400 bad_request`, comme à `advance` | [E11/3.4](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.4-le-roll-in.md#livree) |
| `legal-actions`, `advance` et `answer` | le moteur servi par les routes de jeu (E11/4.1) : à la demande `main_phase`, `legal-actions` rend l'offre entière de `TurnOffer::offer()` — les candidats des sept règles dans l'ordre du PHP (`sell_for_turn`, `call_legend`, `play_unit`, `play_gear`, `play_legend`, `play_program`, `go_solo`, `activate`, `attack`, `pass_turn`), chacun jugé par le refus de sa règle, l'offre triée par identifiant (`ksort(SORT_STRING)`) ; un état au repos (une demande ouverte, ou la partie finie) rend à `advance` la forme `{"step":null,"skipped":[],"state":…}` — `Referee::advance()` rend `null`, la forme est écrite par le harnais et le Rust depuis `http.md`, `state` étant l'état reçu réécrit sous sa version courante — et à `legal-actions` `{"offer":null}` (`LegalActions::offer()` rend `null`) ; `answer` sans demande est le refus servi de `ActionVerdict::nothing_asked` (règle `7.4` au tour 0, `8.1` ensuite, `Referee.php:137-143`) ; une garde où le PHP lève sur le même état (famille « paths », `AbilityNode.php:69`, `Paths.php:97`) rend `400 bad_request` avec le message du PHP, la classe portée par `Guard::Raised` — comme le tirage qu'une déclaration refuse, le contrat fermé ne donnant au moteur aucun `500` qui porterait le message (décision de la fiche, soumise à Raulnet) ; les autres gardes rendent une [erreur nommée](#erreurs-nommees) | [E11/4.1](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/4.1-le-moteur-cyberpunk-servi-par-les-routes-de-jeu.md#livree) |
| `play` | une partie entière, des deux listes au résultat : les listes lues et tenues à 7.3 comme `GameDeckReader` (`422 deck_refused` sinon), l'origine, chaque pas et chaque réponse des comportements, l'empreinte et la trace | [E11/4.2](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/4.2-la-partie-entiere-jouee-en-rust.md#livree) |
| `origin` | l'état d'origine de deux listes et d'une graine, ou d'une déclaration, sans prendre un pas ; ses refus sont [les siens](#origin) | [E12/2.1](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/2.1-l-origine-d-une-partie-en-rust.md#livree) |
| `decide` | ce qu'un siège CPU répond à la demande ouverte, sans l'appliquer : par son comportement, ou par la déclaration ; ses refus sont [les siens](#decide) | [E12/2.2](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/2.2-la-decision-d-un-siege-cpu-servie-par-le-rust.md#livree) |
| `view` | tout état que les trois routes pas à pas servent, pour chaque siège et sans siège : le masque, la demande lue, l'offre et ses prix, les gestes, l'appel d'une Legend, le plateau, les effets, les coûts de la main, la fin et l'action relue. Un état dont l'offre lève en PHP n'a pas de vue : `400 bad_request`, le message du PHP | [E12/2.4](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/2.4-la-vue-d-un-siege-le-masque-et-ses-lectures.md#livree), [E12/2.5](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/2.5-le-board-de-la-vue.md#livree), [E12/2.6](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/2.6-les-effets-et-les-offres-de-la-vue.md#livree) |
| `journal` | les lignes d'une partie, et celles de ses pas imposés, pour chaque siège et sans siège ; un état manquant ou en double est `400 bad_request` ([la route](#journal)) | [E12/2.8](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/2.8-le-journal-d-une-partie-servi-par-le-rust.md#livree) |
| `concede` | la concession de l'un ou l'autre siège sur tout état d'une partie qui n'est pas finie ; ses refus sont [les siens](#concede) | [E12/3.4](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/3.4-la-route-de-la-concession.md#livree) |

L'offre de `main_phase` est servie entière, le repos rend ses formes (`{"step":null,…}`, `{"offer":null}`), `answer`
sans demande le refus `nothing_asked`, et `play` joue une partie entière.

La fin de partie ([E11/3.16](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/3.16-la-fin-de-partie.md#livree)) ne
sert rien de nouveau sur ces routes : ses conditions étaient déjà servies — sept Gigs à la Start Phase et deck vide à
la pioche (E11/3.3), `begin_overtime` et sa victoire instantanée (E11/3.3), victoire d'overtime au vol (E11/3.15) — et
la concession, qui n'est pas une réponse à une demande (1.16), a sa route, [`concede`](#concede) ; [`step`](#step) la rejoue pour
rendre le pas d'une concession. Le pont PHP
([E11/4.3](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/4.3-le-pont-php.md#livree)) ne l'appelle pas : elle porte sur une
session, qui l'appelle sous son réglage `rust`, le défaut (E12/4.2).

**Qui appelle ces routes** : le harnais de parité, et `CyberpunkNativeGameEngine`, le fournisseur du contrat du Core
([ADR 0888](../../../../../docs/adr/0888-le-moteur-natif-d-un-jeu-est-un-contrat-optionnel-du-core.md)) par lequel
`cyberpunk:game:measure --engine=rust` joue ses parties, et `--speed=N --engine=rust` les chronomètre, sans leur
empreinte sous `--no-fingerprint`, plusieurs à la fois sous `--parallel=K`. Les sessions les appellent aussi, sauf sous
[`CYBERPUNK_SESSION_ENGINE=php`](README.md#le-reglage-des-sessions).

<a id="ecriture"></a>
## L'écriture à l'octet

`result` est écrit comme `json_encode($value, JSON_THROW_ON_ERROR)` du PHP l'écrit (`state::to_php_json`, la
[E11/1.2](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/1.2-le-contrat-d-etat-le-json-relu-et-reecrit-a-l-octet.md#livree)) :
chaque objet dans l'ordre de clefs de son `toArray()`, `/` écrit `\/`, tout caractère hors ASCII en `\uXXXX`, et
**un tableau PHP vide s'écrit `[]`**, même là où il tient lieu d'objet (`revealed` d'un pas qui ne montre rien).

**Comparer à l'octet** : le corps d'une réponse `200` est exactement
`{"contract":"1.0","content":"1.0","result":` + *result* + `}`. Le harnais de parité retire ce préfixe et le `}` final,
et compare ce qui reste à `json_encode()` de ce que le moteur PHP a rendu au même pas. Les deux versions étant fixées
par la requête, le préfixe est connu d'avance.

<a id="l-etat"></a>
## L'état

Dans une requête comme dans une réponse, un état s'écrit **sa version à côté de son payload**, comme
`game_snapshots.schema_version` à côté de `game_snapshots.state` :

```json
{"version":"1.15","payload":{"seed":15,"randomDraws":15,"turn":8,"…":"…"}}
```

- Une requête porte toute version que le PHP relit (`1.0` à `1.15`) ; le payload est relu comme
  `GameStateVersion::read()` le relit. Un état refusé est l'erreur `400 unreadable_state`, le message de
  `UnreadableState`.
- Une réponse porte toujours la version courante, `1.15`, et le payload que `GameState::toArray()` écrit.

<a id="declared"></a>
**`declared`** — la déclaration d'une partie **sans graine** (une partie de fixture) : `null` pour une partie à graine,
sinon l'objet que `Declared\Declaration::toArray()` écrit (`rolls`, `decks`, `legends`, `mulligans`, `answers`, `gigs`).
Une graine et une déclaration ensemble, ou aucune des deux, sont refusées avec le message de `ChanceSource::for()`
(`400 bad_request`). Puis elle est lue comme `Declaration::fromArray()` la lit (ses clefs, une liste par siège, ses jets), et, sur un état
du tour 0, ses ordres (`decks`, `legends`, `mulligans`) sont résolus contre l'origine relue de l'état comme
`DeclaredTops` les résout ; un refus porte le message de `DeclarationRefused` (`400 bad_request`). Ses rangs sont ceux
de `DeclaredSetupDraws` : deux par jet, puis quatre mélanges et deux mulligans, chacun reconnaissant sa pile par ses
cartes (`PileOrder`). Sur un état du tour, aucun rang n'est déclaré : la Roll In se lit à l'état (E11/3.4). Un tirage que la déclaration ne donne pas à l'état reçu (le PHP lève `UndeclaredDraw` ou
`RefusedDraw`) est aussi `400 bad_request`, avec le message du PHP : l'état et la déclaration ne sont pas ceux d'une
même partie.

<a id="advance"></a>
## `POST /cyberpunk_tcg/advance` — avancer d'un pas imposé

**Requête** : `state`, `declared`.

**`200 result`** — `Referee::advance()` sur l'état :

| Clef | Valeur | PHP |
|---|---|---|
| `step` | le pas pris, ou `null` si l'état est au repos (une demande ouverte, ou la partie finie) | `StepTaken::toArray()` : `step`, `rules`, `seat`, `revealed`, `draws` |
| `skipped` | les effets que le pas a atteints sans les résoudre, `[]` sinon | `StepTaken::$skipped`, chacun `SkippedEffect::toArray()` |
| `state` | l'état laissé par le pas ; l'état reçu, réécrit, quand `step` est `null` | `StepTaken::$state` |

**La demande ouverte** est `state.payload.request` (`{seat, kind}`), que l'état porte : elle n'est pas répétée. Ses
actions légales sont la route `legal-actions`.

<a id="answer"></a>
## `POST /cyberpunk_tcg/answer` — répondre à la demande ouverte

**Requête** : `state`, `declared`, `seat` (un entier — un siège qui n'est pas demandé est un refus de règle, pas une
requête fausse), `action` (l'identifiant d'une action, `play_unit:s0-m06`).

**`200 result`** — `Referee::answer()` a accepté :

| Clef | Valeur | PHP |
|---|---|---|
| `fact` | le fait que la réponse laisse | `Fact::toArray()` : `seat`, `kind`, `option`, `designates`, `actionId` |
| `paid` | les identités dépensées pour payer, dans leur ordre, `[]` sinon | `Answer::$paid` |
| `skipped` | les effets sautés par la réponse | `Answer::$skipped`, chacun `SkippedEffect::toArray()` |
| `state` | l'état après la conséquence, **avant** les pas imposés suivants | `Answer::$state` |

**`422 refusal`** — `Referee::answer()` a refusé ; l'état est inchangé et n'est pas renvoyé :

| Clef | Valeur |
|---|---|
| `code` | `action_refused` |
| `rule` | `ActionVerdict::$rule` — la règle de la demande, ou celle de la première condition qui refuse ; `7.4` ou `8.1` quand rien n'est demandé |
| `message` | `ActionVerdict::$reason`, mot pour mot |

<a id="legal-actions"></a>
## `POST /cyberpunk_tcg/legal-actions` — lister les actions légales

**Requête** : `state` seul — une offre ne tire jamais au hasard.

**`200 result`** : `{"offer": …}`, `Referee::offer()` écrit par `Offer::toArray()` (`request` : `seat`, `kind`,
`label`, `rule`, et `effect` pour une demande d'effet ; `legalActions` : chacune `LegalAction::toArray()`, dans l'ordre
servi), ou `{"offer": null}` quand aucune demande n'est ouverte.

<a id="play"></a>
## `POST /cyberpunk_tcg/play` — jouer une partie entière

**Requête** :

| Clef | Valeur |
|---|---|
| `decks` | deux listes, siège 0 puis siège 1, chacune `{"name", "list"}` : son nom (celui du fichier `Resources/Decks/*.txt` sans `.txt`) et son texte, lu par `GameDeckReader` |
| `seed` | la graine, un entier : l'origine est `GameOrigin::of(premier, second, seed)` |
| `behaviours` | le comportement de chaque siège, dans la liste fermée de `CpuBehaviour` (`baseline`, `random`) ; un autre est refusé avec le message de `UnknownCpuBehaviour` (`400 bad_request`) |
| `trace` | `true` pour recevoir chaque entrée de la trace, `false` pour l'empreinte seule |
| `fingerprint` | **optionnelle** : `false` pour une partie sans empreinte ni trace ; absente ou `true`, la réponse d'avant à l'octet ([sans empreinte](#play-sans-empreinte)) |

**`200 result`** — la partie jouée comme `GameMeasure::play()` la joue, de l'origine à la fin :

| Clef | Valeur |
|---|---|
| `origin` | l'état d'origine, `{version, payload}` |
| `facts` | chaque fait, dans l'ordre, `Fact::toArray()` — ce que `FactLog` rejoue |
| `end` | l'état final, `{version, payload}` ; `end.payload.result` dit le vainqueur et la cause |
| `fingerprint` | le SHA-256 hexadécimal de `json_encode(origin)` suivi, entrée par entrée, de `json_encode(entrée)` — l'empreinte de `GameMeasure`, dont `document/engine/measure.md` publie les douze premiers caractères par paire |
| `trace` | `null` si `trace` vaut `false` ; sinon chaque entrée dans l'ordre : `{"step": StepTaken::toArray(), "state": payload}` pour un pas imposé, `{"fact": Fact::toArray(), "state": payload}` pour une réponse — les entrées que l'empreinte hache, l'état sans sa version |

<a id="play-sans-empreinte"></a>
**Sans empreinte** (E13/1.2, [ADR 0894](../../../../../docs/adr/0894-une-simulation-refuse-l-empreinte-d-une-partie-par-un-champ-de-la-requete.md)) —
avec `"fingerprint":false`, le moteur n'écrit ni ne hache aucun état en route. Le `result` a les mêmes clefs dans le même
ordre, `origin`, `facts` et `end` à l'octet près ceux de la même partie avec empreinte, et finit par
`"fingerprint":null,"trace":null`. `"trace":true` avec `"fingerprint":false` est refusé, comme une valeur qui n'est pas un
booléen (`400 bad_request`).

**`422 refusal`** — une liste refusée par `GameDeckReader` : `code` `deck_refused`, `rule` la première règle de
`DeckRefused::rules()` ou `null` quand la faute n'en a pas (une ligne illisible, un nom inconnu), `message` celui de
`DeckRefused`. Une partie qui ne finit pas dans sa borne (`GameMeasure::MAX_TURNS`), ou sur laquelle le moteur PHP lèverait, est
un défaut du moteur : ici `500 engine_failure`, le message au journal du service.

<a id="la-duree"></a>
**La durée `engine`** — `play` est la seule route où ce moteur se mesure
([les durées](../../../../../native/core/CONTRACT.md#durees)) : de l'origine bâtie au résultat, les pas, les offres, les
réponses des comportements et la liste des faits, **le temps de l'empreinte et de la trace retiré**
(`native/cyberpunk/src/whole_game.rs`, « la durée »). C'est ce que `Game/Measure/EngineSpeed` compte du PHP pour une
partie entière. Le `result` ne la porte pas.

<a id="routes-e12"></a>
## Les six routes qu'E12 ajoute

Leur forme a été écrite ici avant qu'aucune ne soit servie
([E12/1.1](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/1.1-les-routes-nouvelles-ecrites-au-contrat.md#livree)).
**Toutes sont servies.**

| Route | Ce qu'elle rend | Fiche | PHP qui fait foi |
|---|---|---|---|
| [`origin`](#origin) | l'état d'origine d'une partie | E12/2.1, **servie** | `Game/Setup/GameOrigin` |
| [`decide`](#decide) | l'action qu'un siège CPU choisit | E12/2.2, **servie** | `Game/Policy/CpuBehaviour`, `Game/Declared/DeclaredAnswers` |
| [`view`](#view) | ce qu'un siège voit d'un état | E12/2.4 à 2.6, **servie** | `Service/GameSetup/CyberpunkProjection` |
| [`step`](#step) | ce qui a mené d'un état au suivant | E12/2.7, **servie** | `Service/GameSetup/CyberpunkStepReplay` |
| [`journal`](#journal) | les lignes d'une partie pour un siège | E12/2.8, **servie** | `Service/GameSetup/CyberpunkJournal`, `CyberpunkJournalSteps` |
| [`concede`](#concede) | l'état terminé par une concession | E12/3.4, **servie** | `Game/Engine/Concession` |

<a id="regles-communes"></a>
**Ce qui vaut pour les six** :

- `state` s'écrit comme [plus haut](#l-etat), `declared` aussi ([la déclaration](#declared)). Toutes les clefs d'une requête
  sont obligatoires ; une clef sans objet vaut `null`. Une clef manquante, en trop ou d'un mauvais type est `400 bad_request`,
  un état refusé `400 unreadable_state`.
- **`seat`** est le siège qui lit, `0` ou `1`, ou `null` là où la route l'accepte : l'appelant lit alors tout, sans masque,
  comme `$forSeat` `null` en PHP. Autre chose est `400 bad_request`, `A seat is 0 or 1, not 2.`.
- **Rien de la session n'entre ni ne sort** : ni son identifiant, ni le nom d'un joueur, ni qui est humain. Un rang (`sequence`)
  n'est lu que par `journal`, qui en nomme plusieurs.

<a id="textes"></a>
**Où passe la ligne entre le moteur et les textes** ([ADR 0898](../../../../../docs/adr/0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md)) :
un texte écrit par une classe que les fiches 2.4 à 2.8 portent (`label`, `question`, `reason`, `text` d'un geste) est rendu par la
route, à l'octet. Ceux des classes d'affichage restent en PHP, qui les ajoute à la réponse :

| Clef que la route ne rend pas | Classe PHP qui l'ajoute |
|---|---|
| `names`, `name`, `chosenNames`, `about.name` | `CyberpunkDesignationNames` |
| `awaiting.options` | `CyberpunkOptionTexts` |
| `cards` (le nom, le texte et les mots-clefs de chaque carte vue) | `CyberpunkCardInfo`, `CyberpunkKeywordRules`, des `card` de l'état rendu |
| `text` et `refusedReason` lisible d'une ligne du journal | `CyberpunkJournalText`, `CyberpunkRefusalText` |

**Ces classes ne lisent aucune classe du moteur** (E12/4.3) : la vue et la ligne servies, l'état stocké, et ce que les cartes impriment
([`CyberpunkPrintedCards`](../../Service/GameSetup/CyberpunkPrintedCards.php#sans-moteur)). Un refus lisible compare l'état stocké à
`view.state` du siège refusé, où une carte qu'il ne voit pas a perdu son identité.

<a id="origin"></a>
### `POST /cyberpunk_tcg/origin` — l'état d'origine, sans jouer

**Requête** :

| Clef | Valeur |
|---|---|
| `decks` | deux listes, siège 0 puis siège 1, chacune `{"name","list"}`, comme pour [`play`](#play) |
| `seed` | la graine, un entier, ou `null` pour une partie déclarée |
| `declared` | la déclaration, ou `null` pour une partie à graine |

**`200 result`** : `{"state": …}`, l'état que `GameOrigin::of(premier, second, seed)` rend, au rang 0 : aucun pas n'est pris. Avec une
déclaration, `payload.seed` est `null`, et la déclaration est jugée contre l'origine comme `DeclaredGame::of()` la juge ; elle n'est
pas renvoyée.

**Erreurs** : une liste refusée est `422 deck_refused`, la même que pour `play` ; une graine et une déclaration ensemble, ou aucune
des deux, `400 bad_request` avec le message de `ChanceSource::for()` ; une déclaration refusée, `400 bad_request` avec celui de
`DeclarationRefused`.

<a id="origin-ordre"></a>
**Un seul refus est rendu, le premier dans cet ordre** : les clefs et leurs types ; la graine OU la déclaration ; la forme de la
déclaration (`Declaration::fromArray()`) ; la liste du siège 0, puis celle du siège 1 ; les ordres de la déclaration contre l'origine
(`DeclaredTops`). Depuis la forme, c'est l'ordre de `CyberpunkDeclaredGames::start()`. `declared` ne vaut que `null` ou un objet : une
déclaration vide s'écrit `{}`, et non le `[]` de `json_encode()`.

```json
{"contract":"1.0","content":"1.0","decks":[{"name":"gig_control_ggy","list":"…"},{"name":"hanako_control_bbg","list":"…"}],"seed":1,"declared":null}
```

```json
{"state":{"version":"1.15","payload":{"seed":1,"randomDraws":0,"turn":0,"…":"…"}}}
```

<a id="decide"></a>
### `POST /cyberpunk_tcg/decide` — ce qu'un siège CPU répond

**Requête** :

| Clef | Valeur |
|---|---|
| `state` | l'état, sa demande ouverte |
| `declared` | la déclaration, ou `null` |
| `seat` | le siège qui répond, `0` ou `1` ; jamais `null` |
| `behaviour` | un nom de la liste fermée de `CpuBehaviour` ; `null` pour une partie déclarée, dont aucun comportement ne répond, et obligatoirement |
| `answered` | pour une partie déclarée, combien de réponses ce siège a déjà données depuis l'état où la déclaration commence : le rang de la suivante (`DeclaredAnswers::rank()`), un entier d'au moins 0. `null` pour une partie à graine, et obligatoirement |

**`200 result`** : `{"decision": …}`.

| Clef | Valeur | PHP |
|---|---|---|
| `decision.actionId` | l'action, à remettre telle quelle à [`answer`](#answer) | `PolicyAnswer::$actionId`, `DeclaredAnswers::at()` |
| `decision.decidedBy` | ce qui a répondu : la politique du genre de demande, `random_legal_action`, `only_legal_action`, ou `declared` | `PolicyAnswer::$decidedBy`, `DeclaredAnswers::DECIDED_BY` |

`decision` vaut `null` quand la déclaration n'a plus de réponse pour ce siège : le point est atteint. La route **choisit et n'applique
rien** ; une réponse déclarée hors de l'offre est rendue, et c'est `answer` qui la refuse.

**Erreurs** : un comportement inconnu est `400 bad_request`, avec le message de `UnknownCpuBehaviour` que `play` rend déjà ; un
comportement sans politique pour la demande, `400 bad_request` avec celui de `NoPolicyForRequest`. Un siège qui n'est pas demandé est
`422 action_refused`, la règle et le message de `answer`. Quand aucune demande n'est ouverte, `422 action_refused` aussi, la règle de
`answer` (`7.4` au tour 0, `8.1` ensuite) et un message propre à la route, celui de `answer` citant l'action qu'on lui donne :

```json
{"code":"action_refused","rule":"8.1","message":"No seat is asked anything: seat 0 has nothing to decide."}
```

<a id="decide-random"></a>
**`random` tire une action légale** (E12/2.3), chacune de même chance, par la graine de `state.payload` et l'état reçu : la même
requête rend toujours la même réponse. Le tirage est `Randomizer::getInt(0, n − 1)`, la place de l'action dans l'offre de `n`
actions, sur un `Xoshiro256StarStar` amorcé par les 32 octets bruts de
`sha256("random:{seed}:{empreinte}")` ; l'empreinte est le SHA-256 hexadécimal du JSON de l'état, sans sa version. Il ne touche ni à
`randomDraws` ni aux tirages de la partie, et ne demande aucune clef de plus. Les politiques de `baseline` ne lisent que l'offre.

<a id="decide-ordre"></a>
**Un seul refus est rendu, le premier dans cet ordre** : les clefs ; l'état ; la graine OU la déclaration, puis ce qu'elle porte ; le
siège, `0` ou `1` ; `behaviour` et `answered` ; l'offre de l'état, comme pour [`legal-actions`](#legal-actions), même quand la
déclaration répondrait ; la demande et son siège.

```json
{"contract":"1.0","content":"1.0","state":{"version":"1.15","payload":{"…":"…"}},"declared":null,"seat":0,"behaviour":"baseline","answered":null}
```

```json
{"decision":{"actionId":"go_first","decidedBy":"go_first"}}
```

<a id="view"></a>
### `POST /cyberpunk_tcg/view` — ce qu'un siège voit

**Requête** :

| Clef | Valeur |
|---|---|
| `state` | l'état entier |
| `seat` | `0`, `1`, ou `null` pour l'état sans masque |
| `action` | un identifiant que ce siège a composé depuis sa vue, une carte cachée y étant nommée par sa place (`call_legend:s0-legends-02`), à relire en identités ; `null` sinon |

**`200 result`**, dans cet ordre. Le sens de chaque clef est dans [`state.md`](state.md#projection) :

| Clef | Valeur | PHP (`Service/GameSetup/`) |
|---|---|---|
| `masked` | `true` pour un siège, `false` sans siège | `CyberpunkProjection` |
| `viewer` | le siège qui lit | `CyberpunkProjection` |
| `turn`, `phase`, `firstPlayer`, `activeSeat` | ceux de l'état | `CyberpunkProjection` |
| `awaiting` | la demande ouverte, ou `null` : `{seat,kind,label,rule}` ; `effect`, `attack` et `question` selon la demande | [`CyberpunkAwaiting`](../../Service/GameSetup/CyberpunkAwaiting.php#le-libelle), [`CyberpunkGigArrivals`](../../Service/GameSetup/CyberpunkGigArrivals.php#l-arrivee) |
| `legalActions` | l'offre, au seul siège demandé, `[]` sinon : `{id,kind,label,rule,designates,cost,gain}` | [`CyberpunkSeatMask::actions()`](../../Service/GameSetup/CyberpunkSeatMask.php#offre), [`CyberpunkOfferPrices`](../../Service/GameSetup/CyberpunkOfferPrices.php#le-prix) |
| `acts` | `{play,sell,call,attack,effects}` au siège que `main_phase` demande, `null` sinon | [`CyberpunkActs`](../../Service/GameSetup/CyberpunkActs.php#les-gestes) |
| `legendCall` | `{label,cost,reason}`, ou `null` | [`CyberpunkLegendCall`](../../Service/GameSetup/CyberpunkLegendCall.php#l-appel) |
| `board` | `{seats,attack}` | [`CyberpunkBoard`](../../Service/GameSetup/CyberpunkBoard.php#forme), [`CyberpunkSeatMask::board()`](../../Service/GameSetup/CyberpunkSeatMask.php#plateau) |
| `effects` | `{queue,resolving,suspended,replaced,sights}` | [`CyberpunkEffectsView`](../../Service/GameSetup/CyberpunkEffectsView.php#forme) |
| `costs` | `[{id,cost}]`, sa main ; les deux mains sans siège | [`CyberpunkSeatReadings`](../../Service/GameSetup/CyberpunkSeatReadings.php#lectures) |
| `result` | `{winner,cause,rule}`, ou `null` | [`CyberpunkSeatReadings`](../../Service/GameSetup/CyberpunkSeatReadings.php#lectures) |
| `state` | l'état masqué, sans sa version : `seed` et `randomDraws` absents, une carte cachée `{id,hidden,state}` | [`CyberpunkSeatMask::state()`](../../Service/GameSetup/CyberpunkSeatMask.php#etat), [`CyberpunkHiddenCards`](../../Service/GameSetup/CyberpunkHiddenCards.php#qui-voit), [`CyberpunkEffectsMask`](../../Service/GameSetup/CyberpunkEffectsMask.php#effets) |
| `action` | l'identifiant reçu, ses places relues en identités ; `null` si la requête n'en porte pas | `CyberpunkSeatMask::unmask()` |

**Toute clef de ce tableau est toujours là** : `null` ou `[]` y est une réponse (`acts` d'un siège qu'on ne demande pas, `legalActions`
de l'autre), et la clef `unserved` que la [forme commune](../../../../../native/core/CONTRACT.md) prévoit pour un moteur qui n'en rend pas
encore une est absente. `make cyberpunk-rust-view-check` compare chacune à la projection PHP.

Ce que `project()` rend et que la route ne rend pas : `game` et `sequence`, à la session ; `step` et `journalSteps`, qui ont leur route ;
et [les textes](#textes). **`action` est la seule clef qui dise une identité cachée** : elle est pour l'appelant, qui la remet à
`answer`, jamais pour le siège.

<a id="view-offres"></a>
**Les offres et les effets**, leurs clefs dans leur ordre :

| Objet | Clefs |
|---|---|
| `legalActions[]` | `id`, `kind`, `label`, `rule`, `designates`, `cost` (`null` quand l'action ne paie aucun €$), `gain` (`1` pour `sell_for_turn`, `null` sinon). Une carte cachée est nommée par sa place, puis la liste triée de nouveau par `id` ; une demande d'effet garde l'ordre de son offre |
| `awaiting.effect.arrivals` | pour un nombre qui ajuste un Gig : par désignation (`n1`, `n-1`, `n0`), `value` et `streetCred`. La clef est absente pour tout autre nombre |
| `acts.play`, `acts.sell` | `count`, `text`, ou `null` |
| `acts.call` | `cost`, `text`, ou `null` |
| `acts.attack` | `count`, `cards`, `text`, ou `null` |
| `acts.effects[]` | `id` (celui de l'offre), `card`, `line`, `label`, `text` |
| `legendCall` | `label`, `cost`, `reason` (`null` quand l'appel est offert, sinon `cause`, `rule`, `text`) |
| `effects.queue[]` | `effect`, `seat`, `source`, `card`, `line`, `text` ; dans l'ordre où la file est servie |
| `effects.resolving`, `effects.suspended` | les mêmes, puis `next` ; ou `null` |
| `effects.replaced[]` | `card`, `printed`, `line`, `text`, `verb`, `cards`, `dice`, `applied` |
| `effects.sights[]` | `card`, `printed`, `owner`, `zone`, `seats` ; sans siège, toutes |

Une source que le siège ne voit pas est nommée par sa place, sa carte et son texte à `null`.

<a id="view-board"></a>
**`board`** est le même pour les deux sièges et sans siège, à la source d'un modificateur de power près. Ses clefs, et ce que chacune
veut dire, sont dans [`CyberpunkBoard`](../../Service/GameSetup/CyberpunkBoard.php#forme) ; leur ordre :

| Objet | Clefs |
|---|---|
| `seats[]` | `seat`, `counts` (`hand`, `deck`, `field`, `legends`, `eddies`, `trash`, `removed`), `payable`, `readyLegends`, `gigs`, `streetCred` (`null` sans un Gig), `bodies`, `legendsAway`, `eddies` (`ready`, `total`), `dice` (`fixer`, `gig`) |
| `bodies[]` | `id`, `zone` (`field`, `legends`), `power`, `modifiers`, `state`, `lag`, `gears`, `cannotAttack` (`2.6`, `9.3.1.1` ou `null`), `cannotAttackReason` (`cause`, `card`, `text`, ou `null`), `goSolo` (`text`, `rule`, ou `null`) |
| `modifiers[]` | `source`, `card`, `amount`, `duration` (celle de l'effet, ou `persistent`). Une source que le siège ne voit plus est nommée par sa place et sa `card` est `null` |
| `legendsAway[]` | `card`, `zone` (`field`, `removed`), `text` |
| `dice.fixer[]`, `dice.gig[]` | `id`, `owner`, `shape`, `value`, `min`, `max` |
| `attack` | `null`, ou `attacker`, `target` (`null` contre le Gig area), `chosen`, `toSteal` (`null` contre une Unit) |

**Erreurs** : aucune propre. Un identifiant illisible est rendu tel quel, comme en PHP : c'est `answer` qui le refuse. Un état dont
l'attaque nomme une carte qu'aucune zone ne tient, ou un Program, n'a pas de vue : `400 bad_request`, le message du PHP.

L'état `setup-first-or-second` lu par le siège 0, `board` et les sièges abrégés :

```json
{"contract":"1.0","content":"1.0","state":{"version":"1.15","payload":{"…":"…"}},"seat":0,"action":"go_first"}
```

```json
{"masked":true,"viewer":0,"turn":0,"phase":null,"firstPlayer":null,"activeSeat":null,"awaiting":{"seat":0,"kind":"first_or_second","label":"Premier ou second","rule":"7.5.2"},"legalActions":[{"id":"go_first","kind":"go_first","label":"Jouer premier","rule":"7.5.2","designates":[],"cost":null,"gain":null},{"id":"go_second","kind":"go_second","label":"Jouer second","rule":"7.5.2","designates":[],"cost":null,"gain":null}],"acts":null,"legendCall":{"label":"Call a Legend","cost":1,"reason":{"cause":"turn","rule":"11.14.2.1","text":"ce n'est pas votre tour"}},"board":{"seats":["…","…"],"attack":null},"effects":{"queue":[],"resolving":null,"suspended":null,"replaced":[],"sights":[]},"costs":[],"result":null,"state":{"turn":0,"…":"…"},"action":"go_first"}
```

<a id="step"></a>
### `POST /cyberpunk_tcg/step` — ce qu'un rang a fait

**Requête** :

| Clef | Valeur |
|---|---|
| `before` | l'état du rang d'avant, `{version,payload}` |
| `after` | l'état du rang lu, `{version,payload}` |
| `declared` | la déclaration, ou `null` |
| `seat` | `0`, `1`, ou `null` |
| `by` | ce qui a écrit le rang, l'une des trois formes ci-dessous |

| `by` | Ce qui est rejoué | Forme de `step` |
|---|---|---|
| `{"kind":"imposed"}` | `Referee::advance(before)` | `CyberpunkStepView::imposed()` |
| `{"kind":"answer","seat","action","decidedBy"}` | `Referee::answer(before, seat, action)`, l'action par ses identités ; `decidedBy` est recopié, `null` pour un humain | `CyberpunkStepView::answer()`, `powers` ajouté par `CyberpunkStepPowers` |
| `{"kind":"concession","seat"}` | `Concession::of(before, seat)` | `CyberpunkStepView::conceded()` |

**`200 result`** : `{"step": …}`, les clefs de chaque pas dans [`CyberpunkStepView`](../../Service/GameSetup/CyberpunkStepView.php#forme) et
[`CyberpunkStepPowers`](../../Service/GameSetup/CyberpunkStepPowers.php#les-powers), masquées pour un siège par
[`CyberpunkSeatMask::step()`](../../Service/GameSetup/CyberpunkSeatMask.php#pas). **`{"step":null}` quand le rejouer ne laisse pas exactement
`after`** : une réponse, jamais une erreur. C'est aussi la réponse à une action que la règle refuse, à un pas imposé quand un
siège est demandé, et à une concession refusée (la partie est finie, le siège n'est ni 0 ni 1).

<a id="step-sans-tirages"></a>
**Une partie sans graine tire de sa déclaration.** `declared` `null`, ou une déclaration refusée contre l'origine de la partie :
aucun tirage n'est donné, rien n'est rejoué, `{"step":null}` — comme le PHP, qui rattrape le refus. Une concession ne tire pas :
son pas est rendu quand même.

**`powers` n'est que sur une réponse** : une carte jouée, une attaque. [`CyberpunkStepPowers`](../../Service/GameSetup/CyberpunkStepPowers.php#les-powers)
documente aussi `powers.given` pour un pas imposé, mais ni le rejeu ni l'avance d'une session ne l'appelle là : la route ne le rend pas.

**Deux textes restent au PHP** : `chosenNames` et `about.name` sont absents de la réponse ([les textes](#textes)).

Le rang 0 (`{"kind":"origin"}`) et un rang recopié par un retour arrière (`{"kind":"rollback","from":n}`) ne se demandent pas :
l'appelant les connaît sans ouvrir un état.

**Erreurs** : une autre forme de `by` est `400 bad_request`, comme une graine et une déclaration ensemble, une déclaration mal
formée, un tirage que la déclaration ne donne pas, et un état sur lequel le PHP lève.

La mise en place de la partie de graine 1, lue par le siège 0 : sa main par identités, l'autre par places.

```json
{"contract":"1.0","content":"1.0","before":{"version":"1.15","payload":{"…":"…"}},"after":{"version":"1.15","payload":{"…":"…"}},"declared":null,"seat":0,"by":{"kind":"imposed"}}
```

```json
{"step":{"kind":"imposed","step":"shuffle_and_draw","rules":["7.6.1","7.7.1","7.9.1"],"seat":null,"revealed":[],"shuffled":[{"seat":0,"zone":"deck"},{"seat":1,"zone":"deck"},{"seat":0,"zone":"legends"},{"seat":1,"zone":"legends"}],"drawn":[{"seat":0,"cards":["s0-m20","s0-m21","s0-m06","s0-m07","s0-m09","s0-m23"]},{"seat":1,"cards":["s1-hand-00","s1-hand-01","s1-hand-02","s1-hand-03","s1-hand-04","s1-hand-05"]}],"label":"Pioche 6"}}
```

<a id="journal"></a>
### `POST /cyberpunk_tcg/journal` — les lignes d'une partie, pour un siège

**Requête** :

| Clef | Valeur |
|---|---|
| `states` | les états dont les lignes demandées ont besoin, une fois chacun : `[{"sequence","state"}]` |
| `rows` | les lignes de décision à lire, dans leur ordre : `{sequence,seat,kind,rule,actionId,alternatives,detail,outcome}`, les valeurs que `GameSessionJournalController::describe()` écrit |
| `steps` | les rangs écrits par un pas imposé, à recomposer en lignes : `[1,3,11]` |
| `declared` | la déclaration, ou `null` |
| `seat` | `0`, `1`, ou `null` |

<a id="journal-fenetre"></a>
**Ce que la route reçoit pour ne pas rejouer toute la partie** : une ligne ne dépend que des deux états qui l'entourent, le rang `n` et
le rang `n-1`. L'appelant envoie donc les lignes qu'il veut et ces états-là, et rien n'oblige à redemander une ligne déjà lue par le
même siège. Une ligne refusée se lit sur le seul état du rang où elle a été tentée. C'est aussi l'appelant qui remonte les retours
arrière et choisit les rangs vivants. L'ordre des clefs d'une ligne reçue ne porte rien : la réponse les rend dans celui du PHP, et une
clef de `detail` que le moteur ne connaît pas est rendue telle quelle, après les autres.

**`200 result`** : `{"rows":[…],"steps":[…]}`. Une ligne refusée à l'autre siège est absente de `rows`. Chaque ligne de `rows` :

| Clef | Valeur | PHP |
|---|---|---|
| `sequence` | le rang de la ligne reçue | — |
| `actionId`, `alternatives`, `detail` | ceux de la ligne, masqués ; `alternatives` `null` pour le siège qui n'était pas demandé | [`CyberpunkJournalLine`](../../Service/GameSetup/CyberpunkJournalLine.php#masque) |
| `publicBy` | la règle qui rend l'action publique, `null` pour un refus | `CyberpunkJournalLine::publicBy()` |
| `masked` | quelque chose de ces trois clefs est caché ou nommé par sa place | `CyberpunkJournalLine::masked()` |
| `turn` | le tour de l'état où la ligne a été donnée | [`CyberpunkJournalLine`](../../Service/GameSetup/CyberpunkJournalLine.php#le-tour) |
| `pieces` | ce que la phrase nomme, dans l'ordre de `detail.fact.designates` puis `detail.effect.source` : `{id,hidden,card,seat,zone,die}`, chaque clef sans objet `null` ; [ce qu'elles portent](#journal-pieces) | [`CyberpunkJournalSight`](../../Service/GameSetup/CyberpunkJournalSight.php#une-ligne) |
| `hand` | les cartes en main du siège de la ligne, dans l'état d'avant : ce que la phrase d'un mulligan compte | `CyberpunkJournalText` |

<a id="journal-pieces"></a>
**Une pièce** se lit dans les états comme le PHP la nomme :

| Pièce | Lue dans | Ce qu'elle porte |
|---|---|---|
| une carte | l'état d'après | `hidden` quand le siège ne la voyait ni avant ni après ; `card` alors `null`, et `seat`, `zone` disent où elle est |
| un dé `s0-d6` | l'état d'après | `seat`, son propriétaire, et `die` `{shape,value}` ; `value` est `null` quand aucune zone ne tient le dé |
| un effet `e3`, un remplacement `r0` | l'état d'**avant** | la `card` de sa source ; `hidden` quand le siège ne voyait pas la source avant, `card` alors `null` |
| une ligne `l0` | l'état d'**avant** | la `card` et le `hidden` de la carte qui la précède |
| une option, un nombre, une Gig area | — | son `id` seul |

`pieces` et `hand` n'existent pas dans la ligne du PHP : ils portent ce que la phrase lit aujourd'hui dans les deux états. L'appelant
recopie les autres clefs de sa ligne (`seat`, `controller`, `kind`, `rule`, `decidedBy`, `outcome`, `refusedCode`, `at`), écrit `text`,
`name` et `refusedReason`, et compte aussi comme masquée une ligne dont le refus rendu lisible cache une carte. Le texte de l'option
choisie d'un effet se lit de SA ligne stockée, `detail.effect` (`card`, `line`, `at`) : celui de la réponse a perdu sa carte quand la
source est cachée, et la phrase du PHP dit l'option quand même.

Chaque ligne de `steps` est `{sequence,seat,turn,step,text}`, celle de
[`CyberpunkJournalSteps`](../../Service/GameSetup/CyberpunkJournalSteps.php#les-lignes) sans `name` ; un rang en donne zéro, une ou plusieurs,
les mêmes pour tout lecteur. Un rang que le rejouer ne retrouve pas n'en donne aucune, ni aucun rang d'une partie sans graine dont
`declared` est `null` ou refusée contre son origine.

**Erreurs** : un état qui manque à `states`, ou un rang qui y est deux fois, est `400 bad_request`, le message nommant le rang ; une
ligne d'une autre forme aussi.

La vente du rang 14 de la même partie, et sa mise en place, lues par le siège 1 (`states` porte les rangs 2, 3, 13 et 14) :

```json
{"contract":"1.0","content":"1.0","states":[{"sequence":2,"state":{"…":"…"}},"…"],"rows":[{"sequence":14,"seat":0,"kind":"main_phase","rule":"8.10","actionId":"sell_for_turn:s0-m20","alternatives":["…"],"detail":{"fact":{"seat":0,"kind":"main_phase","option":"sell_for_turn","designates":["s0-m20"],"actionId":"sell_for_turn:s0-m20"}},"outcome":"accepted"}],"steps":[3],"declared":null,"seat":1}
```

```json
{"rows":[{"sequence":14,"actionId":"sell_for_turn:s0-m20","alternatives":null,"detail":{"fact":{"seat":0,"kind":"main_phase","option":"sell_for_turn","designates":["s0-m20"],"actionId":"sell_for_turn:s0-m20"}},"publicBy":"8.11.1","masked":true,"turn":1,"pieces":[{"id":"s0-m20","hidden":false,"card":"riot-shield","seat":0,"zone":"eddies","die":null}],"hand":7}],"steps":[{"sequence":3,"seat":null,"turn":0,"step":"shuffle_and_draw","text":"Decks et Legends m\u00e9lang\u00e9s"},{"sequence":3,"seat":0,"turn":0,"step":"shuffle_and_draw","text":"Pioche 6"},{"sequence":3,"seat":1,"turn":0,"step":"shuffle_and_draw","text":"Pioche 6"}]}
```

<a id="concede"></a>
### `POST /cyberpunk_tcg/concede` — un siège concède

**Requête** : `state` ; `seat`, `0` ou `1`, que ce siège soit demandé ou non, jamais `null`. Une concession ne tire rien au hasard : pas de `declared`.

**`200 result`** — `Concession::of()` :

| Clef | Valeur |
|---|---|
| `result` | la fin, comme `view` la rend : `{winner,cause,rule}`, le Rival gagnant, `concession`, 1.16 |
| `state` | l'état, tel quel sauf sa fin écrite et sa demande fermée |

**Aucun `fact`** : une concession n'est pas une réponse, et le moteur PHP n'en écrit pas. Sa ligne de journal est celle de la session
(`CyberpunkDecisionRow::concession()`).

**`422 refusal`** — la partie est déjà finie : `code` `game_over`, `rule` celle de sa fin, `message` celui de `Concession::of()`. Concéder
pendant la mise en place est **accepté** : refuser une partie pas commencée (`game_not_started`, 8.2.1) est une règle de la session.

La règle est donc `1.10`, `1.11` ou `1.14` pour une partie gagnée ou perdue en jeu, et `1.16` seulement pour une partie déjà concédée.
**Un seul refus est rendu, le premier dans cet ordre** : les clefs ; l'état ; un `seat` entier ; le siège, `0` ou `1` ; la partie finie.
La route n'a aucune garde : tout état qui se lit reçoit sa concession ou son refus.

```json
{"contract":"1.0","content":"1.0","state":{"version":"1.15","payload":{"…":"…"}},"seat":1}
```

```json
{"result":{"winner":0,"cause":"concession","rule":"1.16"},"state":{"version":"1.15","payload":{"…":"…"}}}
```

```json
{"code":"game_over","rule":"1.16","message":"The game has already ended (concession): seat 0 has nothing to concede (1.16)."}
```

<a id="erreurs-nommees"></a>
## Les deux erreurs nommées

Une garde du moteur ([`Guard`](../../../../../native/cyberpunk/src/referee/guard.rs)) s'arrête là où il ne peut pas continuer, et
rend l'une des deux erreurs du [core](../../../../../native/core/CONTRACT.md#erreurs-nommees)
([E12/3.3](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/3.3-les-deux-erreurs-nommees.md#livree)). **Ce qui les
départage est l'endroit de la cause** :

| `code` | La cause est | `message` commence par |
|---|---|---|
| `invalid_state` | dans l'état, la réponse ou l'ordre des appels : aucune carte, même nouvelle, ne ferait parler la garde dans une partie | le nom de la garde : `empty_offer`, `card_in_no_area`, `unknown_card`, `no_attack`… |
| `unserved_form` | dans ce qu'une carte imprime, ou dans l'export des cartes : une carte nouvelle suffirait | la forme : `verb:draw/amount`, `persistent:…`, `condition:…`, `node/unparsed`… |

Deux états écrits à la main, tenus par `native/cyberpunk/tests/http_routes.rs`. `legal-actions` quand l'ordre des effets est demandé
et qu'aucun n'attend :

```json
{"contract":"1.0","error":{"code":"invalid_state","message":"empty_offer : The `order_effects` request is open with no legal option: 10.7 asks nothing."}}
```

`advance` quand se résout la ligne activée de Wired Reaver, que le compilateur ne lit pas et qu'aucune offre ne propose :

```json
{"contract":"1.0","error":{"code":"unserved_form","message":"node/unparsed : « [BREACH] If you do, a Rival discards 1 » is no choice nor created trigger."}}
```

Un état sur lequel le moteur PHP lève l'une des exceptions que le Rust reproduit garde son `400 bad_request`, avec le message du
PHP, et un état illisible son `400 unreadable_state`. `play` bâtit lui-même ses états : une garde rencontrée en route y rend la même
erreur, et dénonce un défaut du moteur ou une carte nouvelle, jamais l'appelant.

<a id="exemples"></a>
## Les exemples

<a id="exemples-aujourd-hui"></a>
### Ce que le service rend aujourd'hui

Rejoués par `docker compose exec php curl -X POST --data-binary @… http://engine:8080/cyberpunk_tcg/{route}` et tenus
par `native/cyberpunk/tests/http_routes.rs`. `ÉTAT(nom)` est `{"version":"1.15","payload":…}`, le payload étant le
fichier `native/cyberpunk/tests/states/{nom}.json` tel quel ; `DÉCLARATION` est la déclaration de la fixture e2e
`cyberpunk-setup`, `{"rolls":[[14,9]],"decks":[[…6 cartes…],[]],"legends":[[],[]],"mulligans":[[],[]],"answers":[["go_first","keep_hand"],["keep_hand"]],"gigs":[[],[]]}`.

| Route | Corps envoyé (après `"contract":"1.0","content":"1.0"`) | Statut |
|---|---|---|
| `advance` | `"state":ÉTAT(delayed-trigger),"declared":null` | `200` (fiche 3.18 : `finish_effect`, le Program tenu rendu au trash) |
| `answer` | `"state":ÉTAT(setup-first-or-second),"declared":DÉCLARATION,"seat":0,"action":"go_first"` | `200` (fiche 3.1) |
| `answer` | le même, `"seat":1` | `422` |
| `answer` | `"state":ÉTAT(steal-chosen),"declared":null,"seat":0,"action":"go_first"` | `422` (fiche 4.1 : aucune demande ouverte, le refus `nothing_asked` règle `8.1` ; au tour 0, règle `7.4`) |
| `legal-actions` | `"state":ÉTAT(steal-chosen)` | `200 {"offer":null}` (fiche 4.1 : aucune demande ouverte) |
| `play` | `"decks":[{"name":"gig_control_ggy","list":…},{"name":"hanako_control_bbg","list":…}],"seed":7,"behaviours":["baseline","baseline"],"trace":false` | `200` (fiche 4.2) |
| `play` | le même, et `"fingerprint":false` | `200` (fiche E13/1.2), finissant par `"fingerprint":null,"trace":null}}` |
| `play` | le même, la seconde liste réduite à une Legend | `422` (`deck_refused`, règle `7.3`) |
| `view` | `"state":ÉTAT(setup-first-turn),"seat":1,"action":"call_legend:s0-hand-00"` | `200` (fiche E12/2.4 : la première carte de la main du siège 0 `{"id":"s0-hand-00","hidden":true,"state":null}`, `action` disant laquelle à l'appelant) |
| `journal` | `"states":[],"rows":[],"steps":[3],"declared":null,"seat":1` | `400` (`bad_request`, « l'état du rang 2 manque à « states » ») |
| `concede` | `"state":ÉTAT(setup-mulligan),"seat":1` | `200` (fiche E12/3.4 : acceptée pendant la mise en place, le siège 0 gagnant) |
| `concede` | `"state":ÉTAT(overtime-won),"seat":0` | `422` (`game_over`, règle `1.11`) |

Le `200` est `{"contract":"1.0","content":"1.0","result":{"fact":{"seat":0,"kind":"first_or_second","option":"go_first","designates":[],"actionId":"go_first"},"paid":[],"skipped":[],"state":{…}}}`,
le `422` porte le refus de [l'exemple du PHP](#exemples-du-php) (code `action_refused`, règle `7.5.2`) ;
les routes de la mise en place sont tenues en détail par `native/cyberpunk/tests/setup_contract.rs`. Les erreurs que ce contenu ajoute :

| Corps envoyé | Statut et corps rendu |
|---|---|
| `legal-actions`, l'état en version `0.9` | `400 {"contract":"1.0","error":{"code":"unreadable_state","message":"State contract version \"0.9\" is unknown: this engine reads 1.0, 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 1.8, 1.9, 1.10, 1.11, 1.12, 1.13, 1.14, 1.15."}}` |
| `advance`, `ÉTAT(delayed-trigger)` (graine 15) et `DÉCLARATION` | `400 {"contract":"1.0","error":{"code":"bad_request","message":"A game with the seed 15 draws from it; it takes no declaration (ADR 0665)."}}` |
| `play`, un comportement `aggro` | `400 {"contract":"1.0","error":{"code":"bad_request","message":"Unknown CPU behaviour \"aggro\": expected baseline, random."}}` |

<a id="exemples-du-php"></a>
### Ce que les routes rendront : le PHP sur une partie

La partie `gig_control_ggy` contre `hanako_control_bbg`, graine 1 (la paire `(0, 1)` de `measure.md`, empreinte
`b20277b8b6bc`, gagnée au tour 11 par le siège 0, `seven_gigs`), jouée par `Referee` et `baseline` ; chaque `result`
ci-dessous est la sortie de `json_encode()` du PHP, l'état abrégé en `"state":{…}`.

`advance` sur l'origine — le premier pas, deux tirages :

```json
{"step":{"step":"roll_for_chooser","rules":["7.5.1"],"seat":0,"revealed":{"rolls":[8,6],"chooser":0},"draws":[0,1]},"skipped":[],"state":{…}}
```

`legal-actions` au repos qui suit :

```json
{"offer":{"request":{"seat":0,"kind":"first_or_second","label":"Premier ou second","rule":"7.5.2"},"legalActions":[{"id":"go_first","kind":"go_first","label":"Jouer premier","rule":"7.5.2","designates":[]},{"id":"go_second","kind":"go_second","label":"Jouer second","rule":"7.5.2","designates":[]}]}}
```

`answer` du siège 0, `go_first` → `200` :

```json
{"fact":{"seat":0,"kind":"first_or_second","option":"go_first","designates":[],"actionId":"go_first"},"paid":[],"skipped":[],"state":{…}}
```

`answer` du siège 1, `go_first` → `422` :

```json
{"code":"action_refused","rule":"7.5.2","message":"Seat 1 is not asked: the `first_or_second` request waits for seat 0."}
```

Plus loin, une réponse qui paie et un pas qui montre une liste :

```json
{"fact":{"seat":0,"kind":"main_phase","option":"play_unit","designates":["s0-m06"],"actionId":"play_unit:s0-m06"},"paid":["s0-m21","s0-l3","s0-l2"],"skipped":[],"state":{…}}
{"step":{"step":"steal","rules":["11.5.1.6","9.20.2","9.24","1.11","1.13"],"seat":0,"revealed":{"stolen":[{"die":"s0-d4","owner":0,"value":3}]},"draws":[]},"skipped":[],"state":{…}}
```

`play` de cette partie, `trace: false` — `facts` en compte 135, l'empreinte entière étant celle que `GameMeasure` calcule :

```json
{"origin":{"version":"1.15","payload":{…}},"facts":[…135 faits…],"end":{"version":"1.15","payload":{…,"result":{"winner":0,"cause":"seven_gigs"},…}},"fingerprint":"b20277b8b6bc…","trace":null}
```
