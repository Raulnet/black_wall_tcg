# Task 203 — Death from Below et Dancing Grenade : la lecture littérale (A)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-08**, première du **plan 31** — le plan des regroupements transversaux qui ferment ce que les cinq
Sets publiés laissent (25 impressions, 19 noms — [bilan de la 201](task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#bilan-cinq-sets)).
Elle part en premier parce qu'elle est la moins chère et qu'elle attendait une **décision Raulnet, prise le 2026-10-08 :
lecture A, littérale** ([ADR à écrire par la task](#sortie-attendue)). Règles du plan inchangées : code générique,
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, ADR 0065 tenu, zéro ligne
de JS, `riftbound:playbook:derive` rejoué en T5.

## Le fait

| Carte | Set / rang | Refus | Laissé par |
|---|---|---|---|
| Death from Below (`unl-186-219`) | UNL 186 | `unsupported_node: conditional:comparison:stat:might:target_binding` | 191 (écart n°2) |
| Dancing Grenade (`unl-020-219`) | UNL 20 | `unsupported_effect: play:source:controller_of_binding` | 193 (écart n°5) |

> **Death from Below** — *Kill a unit at a battlefield. Then, if it had 3 [M] or less, you may play this from your trash
> for [A].*
>
> **Dancing Grenade** — *Deal 2 to a unit. Its controller may play this spell again for [A]. If they do, this deals 1
> additional Bonus Damage for each time this spell has dealt damage this turn.*

## La décision, et ce qu'elle vaut pour les deux cartes

La question est posée mot pour mot dans la 193
([`#la-question-de-death-from-below`](task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md#la-question-de-death-from-below)) :
quand l'instruction « *play this from your trash* » s'exécute, le sort est **encore sur la Chain** (359.3.d « *from top
to bottom … and THEN place the card in the Trash* », 351.2, 108.2.b). **Lecture A, retenue** : l'instruction est vérifiée
à son exécution (359.3.f.2) ; la carte n'est pas au Trash, il n'y a rien à jouer « *from your trash* », l'instruction est
ignorée (359.3.e.6, 419.3.c). Pour **Dancing Grenade**, le sort n'est dans aucune zone d'où l'on joue (419.1.a) : « *play
this spell again* » ne fait rien, et le compte « *each time this spell has dealt damage this turn* » ne monte jamais
au-delà de un dans une partie du moteur.

**Ce que la carte devient** : les deux entrent VRAIES selon la lecture A — leur première phrase se joue, la seconde est
une instruction **inerte à la résolution**, consignée comme telle (la stance des « 4 exécutables parce qu'un
déclencheur est inerte » de `effects-coverage` : le verdict doit dire que c'est l'instruction qui est inerte, pas la
carte). Aucun schéma : rien ne se mémorise, rien ne se rejoue.

Ce que la task n'écrit PAS, et nomme dans son dossier : la lecture B (rejeu différé une fois au Trash), ce qu'elle
coûterait (une attente sur l'instance — schéma —, une politique CPU, l'offre au contrôleur de la cible pour Dancing
Grenade), et le jour où elle redeviendrait une question (une errata ou une règle de rejeu depuis la Chain dans une
révision du règlement — `make rules-diff` la trouvera).

## Les pièces

1. **Death from Below** — la condition « *if it had 3 [M] or less* » lit la Might **notée** de la cible tuée
   (`StepBinding::notedMight()`, déjà lue — 191) ; la grammaire doit cesser de refuser `comparison:stat:might` sur un
   binding de pas antérieur quand la Might est notée. Puis l'instruction `play:this:from:trash` sous lecture A : un
   `ExecutableEffect` qui, à l'exécution, constate que la source est sur la Chain et **ne fait rien** (359.3.e.6), en le
   criant au journal (`detail.inert_instruction`) pour que la mesure le voie.
2. **Dancing Grenade** — `play:source:controller_of_binding` sous lecture A : la même inertie, pour un sort qui n'est pas
   dans une zone de jeu ; le compte des dégâts du tour (417.4, 713) n'a pas à être porté puisqu'il ne peut valoir
   qu'un — le nommer, ne pas l'écrire.
3. **Le verdict** : `effects-coverage` doit classer ces deux cartes « exécutables, instruction inerte » et non
   « jouables avec effet » — la ligne « dont N exécutables parce qu'un déclencheur est inerte » gagne sa sœur pour
   l'instruction.

## Ce qui existe (fichiers)

- `StepBinding::notedMight()`, `Kill` (428), la Might notée au Kill (191) ;
- `PlayCard`, `RiftboundPlayableCards::fromTrash()`, `AlternatePlayCost::Flow` / `TrashPermission` (198, 202 : le jeu
  depuis le Trash existe — ici il ne doit justement PAS s'offrir) ;
- `LeaveChain::leave()` passe par `ZoneTransfer` (202) : la carte va au Trash APRÈS son texte, ce que la lecture A exige ;
- `RiftboundEffectsCoverageCommand`, le compte des déclencheurs inertes ;
- `UnleashedRemainderPlayAndDamageTest::test_what_unleashed_leaves_open_keeps_its_named_refusal` (193) : retirer les deux
  noms de la liste tenue.

## Tranches

- **T1 — Death from Below** : la Might notée dans la grammaire, l'instruction inerte au moteur, son test (une partie
  scénarisée : le Kill d'une unité à 3 [M], rien ne se rejoue, le journal le dit).
- **T2 — Dancing Grenade** : la même inertie pour `play:source:controller_of_binding` ; le verdict de coverage.
- **T3 — la mesure** : couverture globale ET par Set ; les listes qui jouent les deux cartes (`grep -l` dans
  `Resources/Decks/*.txt`, MainDeck), 30 parties contre Garen, « avant » graine par graine ; Lux / Garen identique
  attendu ; 0 gel.
- **T4 — la documentation** : Livrée, écarts, Mesures, Journal des .agent, **l'ADR de la lecture A** (une décision
  Raulnet, datée, avec la lecture B nommée), `riftbound:playbook:derive` rejoué.

<a id="sortie-attendue"></a>
## Sortie attendue

−2 UNL (UNL 14 → 12). Aucun schéma. **Un ADR** (la lecture A — le prochain numéro au lancement). Aucun ⚖️ : la seule
question est tranchée.

## Livrée

Worktree `agent-a923f93e37cdecbde` (branche `worktree-agent-a923f93e37cdecbde`), **opus-moteur**, 2026-10-08, sur `main`
`140e5f90` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `140e5f90` avant toute chose).
**Les deux cartes entrent en lecture A : UNL refusées 14 → 12** ; couverture 232 / 983 / 123 → **234 / 983 / 121**
([`#couverture-203`](#couverture-203)). **Aucun schéma** (état 1.89, CardAst 2.176 inchangés) ; **[ADR
0129](../adr/0129-la-lecture-litterale-d-un-sort-rejoue-depuis-la-chain.md)** (la décision Raulnet du 2026-10-08, la
lecture B nommée avec son coût, ce qui la rouvrirait) — le prochain ADR est **0130**. Aucun ⚖️.

- **T1 — Death from Below** (`8e7401f4`). La condition « *if it HAD 3 [M] or less* » sur un rang lié qui fait PARTIR son
  objet (Kill, Banish) devient `SubjectNotedMightIs` (808.1.d.3, `RiftboundEffectCompiler` `#la-might-notee-du-depart`) ;
  l'exécuteur note la Might courante (710) de l'objet AVANT ce rang, sur l'item qui résout, pour les seuls rangs qu'une
  telle condition relit (`EffectExecutor` `#la-might-notee-avant-le-depart`, la clef `ChainItem` `#la-might-notee` du
  schéma 1.69, relue par `StepBinding::notedMight()`) — aucun autre Kill ne note rien. « *you may play this from your
  trash for [A]* » : sur un `spell_effect`, un `play` sur `self` est réécrit en nœud inerte avant l'aplatissement
  (`ReplayOnTheChainShape` `#la-zone-exigee`, le « *you may* » emporté) et compilé en `InertInstruction` (359.3.d,
  419.1.a, 419.3.c, 359.3.e.6), que l'exécuteur ne fait pas (`#la-lecture-litterale`) ; le journal de la résolution
  porte `detail.inert_instruction` (`RiftboundPlayCardAction::resolve()`, `CompiledEffect::inertInstructions()`).
  Partie scénarisée : `ReplayOnTheChainLiteralReadingTest` (une unité à 3 [M] tuée, Might notée 3, le sort au Trash
  après son texte, aucune question, rien offert depuis le Trash ; à 5 [M], la note 5 et la même fin).
- **T2 — Dancing Grenade** (`63a90111`). Le même lecteur nomme le siège (`play:self:by:controller_of_binding`, 411.1)
  et emporte la porte de coût dont le `play` est la première instruction (« *for [A]. If they do, …* ») : le prix est
  celui du jeu, et le compte « *each time this spell has dealt damage this turn* » (417.4, 713) — qui ne vaudrait
  jamais que un — est nommé, pas écrit. Le verdict : `effects:coverage` dit « *dont N exécutables avec une instruction
  inerte* » et les nomme dans une table à part (`renderInertInstructions()`, `inertInstructions` au journal
  `var/effects-coverage-run.json`), la sœur de la ligne des déclencheurs inertes. Partie scénarisée : Deal 2, aucune
  question au contrôleur de la cible, aucun [A] payé, la carte au Trash.
- **T3 — la mesure** ([`#cpu-203`](#cpu-203)) et **T4 — la documentation** (ce dossier, l'ADR 0129, deux sections de
  doctrine, le [relevé des 23 restantes](#releve-203) pour la 204), en un commit.

<a id="ecarts-203"></a>
### Écarts au cadrage, nommés

1. **La Might n'était PAS notée au Kill.** Le cadrage disait « *la Might notée au Kill (191)* » et « *déjà lue* » : la
   191 (écart n°2) avait écrit le LECTEUR (`StepBinding::notedMight()`) mais aucun Kill ne posait la note — seul le
   recyclage payé en résolution la posait (165). T1 l'écrit, sur les seuls rangs qu'une condition relit, plutôt qu'à
   chaque Kill (un état d'item qui bougerait pour 56 Kills par mesure Lux / Garen sans lecteur).
2. **Ce n'est pas la grammaire qui refusait** : `conditional:comparison:stat:might:target_binding` était levé par le
   compilateur (`RiftboundEffectCompiler::conditionalStep()`, task-198). CardAst reste 2.176, aucun artefact ne bouge
   (`git diff 140e5f90 HEAD -- src/Plugin/Riftbound/Ast` vide).
3. **La 359.3.e.12 dit l'inverse de la note** : une unité partie du Board a une Might « *null* » et les calculs qui en
   dépendent sont ignorés. Lue ainsi, la condition de `Death from Below` serait ignorée ; lue par la note (808.1.d.3,
   par analogie — la règle parle d'une capacité déclenchée), elle tient à 3 [M] ou moins. **Sous la lecture A les deux
   mènent au même plateau** (la branche est inerte) ; la note est écrite parce que le cadrage la demande et qu'un
   texte « *had* » regarde en arrière. La 359.3.f.4 que le docblock de `StepBinding` cite pour cette note parle des
   références d'une capacité déclenchée (« *enemy* », « *friendly* ») : relue, elle ne fonde pas la note — signalé, non
   corrigé.
4. **Le verdict compte les deux cartes dans « jouables avec effet »** (232 → 234) : leur première phrase s'exécute, et la
   ligne des déclencheurs inertes, dont celle-ci est la sœur, est elle aussi un « *dont* » de ces colonnes. Ce qui les
   distingue est la ligne « *dont 2 exécutables avec une instruction inerte* » et la table qui les nomme — jamais une
   « jouable » sans qualificatif.
5. **`detail.inert_instruction` est STATIQUE** : il nomme les instructions inertes que l'effet résolu porte, même quand
   la condition de `Death from Below` est fausse (5 [M]) et que la branche n'est pas prise. Le dire « atteinte »
   demanderait de faire remonter l'exécution jusqu'au journal ; ce que la mesure doit voir (la carte a résolu avec une
   instruction que la lecture A rend muette) est vrai dans les deux cas.
6. **Le commit T1 a laissé deux tests rouges**, trouvés par le `make test` complet avant T2 :
   `PlayEffectShapeTest::test_a_self_replay_is_held_by_something_other_than_its_play_node` et
   `VendettaRanksNinetyNineToOneHundredThirteenTest::test_the_comparison_reads_a_designated_object_only` tenaient le refus
   de `Death from Below`. Relus en T2 (`63a90111`) : les deux fournisseurs de `PlayEffectShapeTest` qui ne portaient plus
   que ces deux cartes deviennent `spellsThatPlayThemselves()` (l'instruction inerte de chacune), et le test de la 198
   affirme `SubjectNotedMightIs`.
7. **Aucune liste ne joue les deux cartes** (`grep -il` sur les 37 `Resources/Decks/*.txt` : rien) : T3 n'a que la
   référence Lux / Garen, et trois parties scénarisées en tiennent lieu (deux pour `Death from Below`, une pour `Dancing
   Grenade`).
8. **L'« avant » CPU a été rejoué sans régénérer les artefacts** : `Ast/` est identique entre `140e5f90` et `HEAD`, donc
   `ast:generate` et `index:build` auraient réécrit les mêmes fichiers ; le reste du protocole est tenu (tout commité,
   `git checkout 140e5f90 -- …Game …Service …Ast`, `cache:clear`, 232 / 983 / 123 relu, mesure, `git checkout HEAD -- …`,
   234 / 983 / 121 relu).
9. **La couche d'analyse de deck ne lit pas la lecture A** : `RiftboundRecursionProfiler` lit le CardAst et compte
   toujours `Death from Below` parmi les cartes qui se rejouent depuis le Trash (`RiftboundRecursionProfilerTest`,
   `$selfPlaying`). Hors périmètre (le cadrage ne touche que le moteur) ; c'est une KPI qui promet un rejeu que le moteur
   ne fera jamais, à relire par la task qui touchera la récursion.
10. **Les numéros relus** : 108.2.b, 351.2, 359.3.d, 359.3.e.6, 359.3.e.12, 359.3.f.2, 359.3.f.2.a, 359.3.f.4, 417.4,
    419.1.a, 419.3, 419.3.c, 428.1, 710, 713, 808.1.d.3 — tous présents au texte ; aucun numéro du cadrage n'est faux.

<a id="mesures"></a>
## Mesures

<a id="releve-entree-203"></a>
### Le relevé d'entrée — `main` `140e5f90`, avant toute ligne de code

`make effects-coverage` et `var/set-coverage.php` : **232 / 983 / 123** ; OGS 9 · 15 · 0, OGN 84 · 269 · 0, SFD 45 · 243 · 0,
**UNL 49 · 225 · 14**, **VEN 38 · 188 · 11**, RAD 7 · 43 · 98 (Set partiel, non touché). **25 impressions refusées sur les cinq
Sets publiés, 19 noms** — les deux de la task sous leur nom :

| Carte | Refus d'entrée |
|---|---|
| `unl-186-219` Death from Below | `unsupported_node` · `conditional:comparison:stat:might:target_binding` |
| `unl-020-219` Dancing Grenade | `unsupported_effect` · `play:source:controller_of_binding` |

Les 23 autres sont celles du [relevé de sortie](#releve-203), inchangées.

<a id="couverture-203"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`140e5f90`) | après (`63a90111`) |
|---|---|---|
| global (avec effet / sans effet / refusées) | 232 / 983 / 123 | **234 / 983 / 121** |
| dont déclencheur inerte | non relu (la base de dev de la stack n'était pas montée au relevé ; `set-coverage.php` ne le compte pas) | 4 |
| dont instruction inerte | — | **2** (`unl-020-219` `play:self:by:controller_of_binding`, `unl-186-219` `play:self:from:trash`) |
| UNL (288) | 49 · 225 · 14 | **51 · 225 · 12** |
| VEN (237) | 38 · 188 · 11 | 38 · 188 · 11 |
| OGS · OGN · SFD | 0 · 0 · 0 refusées | 0 · 0 · 0 refusées |
| RAD (148, non touché) | 7 · 43 · 98 | 7 · 43 · 98 |

<a id="cpu-203"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

Aucune liste suivie ne joue `Death from Below` ni `Dancing Grenade` (`grep -il` sur `Resources/Decks/*.txt`, MainDeck
compris) : seule la référence se mesure. « Avant » rejoué dans le worktree sur le code de `140e5f90` (écart n°8), « après »
sur `63a90111`, base de dev de la stack du worktree.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique à la référence, avant comme après |

**0 gel sur 60 parties** (« Terminées 30/30 », « sans gagnant : 0 » aux deux passes). Les cartes que la task fait entrer,
qu'aucune liste ne joue, sont tenues par trois parties scénarisées (`ReplayOnTheChainLiteralReadingTest`).

<a id="gardes-203"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 290 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 285 à l'entrée, +5 (`ReplayOnTheChainLiteralReadingTest` 5 ; `PlayEffectShapeTest` : deux fournisseurs d'une carte chacun deviennent un fournisseur de deux ; `VendettaRanks…` et `UnleashedRemainder…` relus) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 290) |
| `make js-check` / `make js-test` | verts (287) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` / `make check-anchors` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 130 (ADR 0129) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge (aucune liste ne joue les deux cartes) |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis
`riftbound:game:measure --no-debug --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30`
(`-d memory_limit=2G`) sur la base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-203"></a>
## Le relevé des 23 restantes — ce sur quoi la 204 se cadre (`main` + task-203)

**23 impressions refusées sur les cinq Sets publiés (17 noms)** : OGS, OGN, SFD à zéro ; UNL 12 (9 noms) ; VEN 11 (8 noms).
Chacune garde son refus ; le plan 31 (204 → 209) les prend par regroupement
([bilan de la 201](task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#bilan-cinq-sets)).

| Carte | Nom | Refus | Détail |
|---|---|---|---|
| `unl-050-219` | Iascylla | `unsupported_node` | `delayed:applied:suspends:move` |
| `unl-086-219` | Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` |
| `unl-089-219` | Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` |
| `unl-089a-219` | Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` |
| `unl-138-219` | The List | `unsupported_node` | `name_tag` |
| `unl-139-219` | Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` |
| `unl-146-219` | Syndra, Transcendent | `unsupported_keyword` | `grant_keyword:repeat` |
| `unl-168-219` | Undying Loyalty | `unsupported_node` | `cost_modifier:condition:unrecorded` |
| `unl-182-219` | Curtain Call | `unsupported_ability` | `additional_cost:repeat:instances` |
| `unl-199-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` |
| `unl-235-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` |
| `unl-235-star-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` |
| `ven-039-166` | Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` |
| `ven-040-166` | Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` |
| `ven-069-166` | Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` |
| `ven-069a-166` | Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` |
| `ven-089-166` | Wild Claw | `targeting_effect` | `empower:determiner:self` |
| `ven-132-166` | Fallen Feline | `unsupported_node` | `name_tag` |
| `ven-137-166` | Shady Spectacles | `unsupported_ability` | `static:choose` |
| `ven-145-166` | Curator of the Sands | `unsupported_trigger` | `filter:none` |
| `ven-157-166` | Dragon Roost | `unsupported_ability` | `additional_cost:applies_to_other` |
| `ven-192-166` | Curator of the Sands | `unsupported_trigger` | `filter:none` |
| `ven-192-star-166` | Curator of the Sands | `unsupported_trigger` | `filter:none` |

La 204 (nommer ou choisir en résolution, mémorisé sur l'instance) se cadre sur `The List`, `Fallen Feline` et `Shady
Spectacles` (et `Deceiver` / `Mirror Image` à cadrer avec eux) ; les autres attendent leur task du plan 31.

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md` — `#un-sort-qui-se-rejoue` (une instruction `play` sur
  `self` d'un sort qui résout est inerte, ADR 0129).
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#la-might-du-rang-parti` (la Might notée au rang du
  départ). `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés. Le schéma
  d'état ne monte pas : la table des versions de `src/Plugin/Riftbound/.agent/database.md` ne bouge pas.
