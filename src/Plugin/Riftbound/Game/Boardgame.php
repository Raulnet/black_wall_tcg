<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Exception\SeedSourceMismatch;
use App\Plugin\Riftbound\Game\Chain\Chain;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Clock\OvertimeVerdict;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbility;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Play\Continuations;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Random\DeclaredRandomOperations;
use App\Plugin\Riftbound\Game\Random\RandomOperations;
use App\Plugin\Riftbound\Game\Random\RandomSource;
use App\Plugin\Riftbound\Game\Random\SeededRandomOperations;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoices;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\PendingTriggers;
use App\Plugin\Riftbound\Game\Trigger\TurnLedger;
use Random\Randomizer;

/**
 * The full runtime context of one Riftbound match - the aggregate root every
 * other runtime component (LayersResolver, EffectExecutor, SearchEngine,
 * per PROJECT_GUIDELINES.md §10) reads and mutates. Distinct from CardAst
 * (static, parsed-once rules text) and CardKnowledge (offline metrics) per
 * principle 5's strict offline/runtime split - this class holds ONLY
 * in-progress match state, nothing precomputed or analytical.
 *
 * MVP scope: exactly 2 players, rule 487 (1v1 Duel) - Victory Score 8,
 * Battlefield Count 2 (rule 487.3/487.4). $mode is kept as an explicit field
 * rather than hard-coding those two numbers, so a later Mode of Play (rule
 * 483, e.g. 1v1 Match's Bo3 or a future Team mode) only needs a new
 * GameMode case, not a shape change here - PROJECT_GUIDELINES principle 4
 * (systematic versioning) extends to "the shape must survive its own
 * planned extensions", not just schemaVersion bumps for unplanned ones.
 *
 * JSON-serializable end to end: every nested object (Player, Battlefield,
 * Zone, CardInstance) implements JsonSerializable itself, so
 * json_encode($boardgame) recurses correctly with no manual flattening here.
 * fromArray() is the inverse, needed for PROJECT_GUIDELINES §9's Snapshot/
 * Replay (a snapshot IS a serialized Boardgame plus the RNG state
 * needed to resume deterministically - both already fields here, not
 * bolted on separately; see randomizerFor() for what that state actually is).
 */
final class Boardgame implements \JsonSerializable
{
    /**
     * 1.1 replaced the RNG's `rngDrawCount` with `rngOperationCounts` - a
     * shape change, so a bump rather than a silent edit. Nothing had ever
     * serialized a Boardgame before this, so there is no stored 1.0 payload
     * to migrate.
     *
     * 1.2 added `mulliganedSeats` - see the property. Purely additive, and
     * fromArray() defaults it to empty, so a stored 1.1 payload still reads:
     * a snapshot written before this existed is one where nobody had
     * mulliganed, which is exactly what the default says.
     *
     * 1.3 added `channelledSeats`, for rule 487.7's extra Rune. Additive
     * again, and the empty default reads correctly for the same kind of
     * reason: every stored 1.2 payload predates the turn engine, so it sits
     * at the Setup Process, where nobody has had a Channel Phase yet.
     *
     * 1.4 added `recycledRunes` - see the property. Additive, and zero is the
     * truthful reading of a payload that predates it, since nothing recycled
     * a rune before the tally existed and nothing does after it either.
     *
     * 1.5 keyed that tally BY DOMAIN, one count per domain instead of one per
     * seat: rule 103.2.b.2 lets a Champion Legend carry more than one, so a
     * single number answered "how many runes" where the question is "how many
     * of which". A shape change, hence a bump rather than a silent edit - and
     * a stored 1.4 tally is dropped rather than migrated, because no 1.4
     * payload can carry a non-zero one: the field never had a producer.
     *
     * 1.6 added `floatingRunes` - see the property. Additive, and empty is the
     * truthful reading of a 1.5 payload: nothing could recycle a rune before
     * the Main Phase offered the action.
     *
     * 1.7 turned `chain` from a bare `Zone` into a `Chain` (its Zone, its
     * ordered Chain Items, and rule 339.1's pass count), and added
     * `priority`. A shape change on `chain`, hence a bump rather than a
     * silent edit — and a stored 1.6 chain is DROPPED rather than migrated,
     * for the same reason the 1.4 rune tally was: the field never had a
     * producer, so no 1.6 payload can carry a non-empty one. `priority` is
     * additive, and `{priority: null, focus: null}` is the truthful reading
     * of a payload written before either right existed: rule 312.2.a hands
     * Priority to the Turn Player from the position itself, so nothing was
     * lost by nobody recording it.
     *
     * 1.8 added `choices` on every Chain Item (355, `ChainItem` docblock `#choices`) and
     * `mainPhaseOpenedTurn` (316.3 — see the property). Both are additive, and both read
     * truthfully as their default on a stored 1.7 payload: no item was ever on that Chain to
     * have made a choice, and no Main Phase had a Rune Pool worth emptying before anything
     * could put resources into one.
     *
     * 1.9 added `damage` on every `CardInstance` (418.1.b — see the property). Additive, and `0`
     * is the truthful reading of a stored 1.8 payload rather than a default standing in for an
     * unknown: nothing could deal damage before the Effect Executor existed, and rule 124.1 clears
     * marked damage the moment a card crosses into a Non-Board Zone anyway.
     *
     * 1.10 added `sourceAbilityIndex` on every Chain Item (383.3 — see `ChainItem`). Additive, and
     * `null` is the EXACT reading of a stored 1.9 payload rather than a default: it means "this
     * item is a card", and no 1.9 payload could carry anything else — a triggered ability had no
     * way onto the Chain before this slice, the whole family being refused at compile time
     * (`EffectCompilationRefusal::TriggerSubjectUnknown`).
     *
     * **What 1.10 deliberately does NOT add is the event queue.** `$events` below is transient by
     * contract and absent from both `jsonSerialize()` and `fromArray()`; see the property.
     *
     * 1.11 turned `floatingRunes` from a list of instance ids into a MAP of instance id to the
     * state the rune was in when it left the board — see the property. A shape change, hence a
     * bump, and a stored 1.10 list is read as "all of them were readied", which is the exact
     * reading rather than a default: 1.10 only ever recorded runes Recycled while readied.
     *
     * 1.12 gave each **Battlefield** the two things rule 141.1.a.1 always said it had and this
     * engine never carried: the **Units present there** (`units`, a real `Zone` — see
     * `Battlefield` `#units`) and the **identity of whoever applied Contested** (`contestedBy`
     * replacing the `contested` boolean — `Battlefield` `#contested`). Both are read tolerantly,
     * and in both cases the tolerant reading is the EXACT one rather than a default: no 1.11
     * payload could carry a Unit at a Battlefield (no zone held one) nor a Contested status
     * (nothing applied it), so "empty" and "nobody" is what a 1.11 board actually said.
     *
     * 1.13 added the other half of the same slice: `showdown` (rule 341/461 — the one Showdown or
     * Combat in progress, with its Step and its Attacker/Defender designations) and
     * `scoredThisTurn` (rule 472's per-turn ledger). Both are read as absent-means-none from a 1.12
     * payload, and again that is the exact reading: nothing could open a Showdown before this
     * slice, and nothing could Score a Battlefield twice in a turn — the Scoring Step was the only
     * scorer and it ran once.
     *
     * 1.14 added `origin` on every Chain Item (rule 420.1.a — the zone the card was played FROM,
     * see `ChainItem` `#origin`), because `PlayCard::begin()` gained its second one: the Chosen
     * Champion, played straight out of the Champion Zone (108.3.d). Additive, and a stored 1.13
     * payload is read `hand` for a card and `null` for an ability — the EXACT reading rather than
     * a default, since the hand was the only origin this engine ever had and an ability's source
     * leaves no zone at all. `sourceAbilityIndex` is what tells the two apart, and it is read
     * first for that reason.
     *
     * 1.15 added `suspended` (rules 420.3 / 423.1.a — a resolution that stopped to ask its
     * controller which cards to Discard, see `SuspendedResolution`), because `EffectExecutor`
     * gained the one thing rule 340.1 never forbade and this engine never did: stopping mid
     * resolution to put a question to the player who is executing it. Additive, and `null` is the
     * EXACT reading of a stored 1.14 payload rather than a default — no 1.14 board could carry a
     * suspended resolution, since the only instruction that suspends is a Discard and the
     * `discard` handler did not exist. A resolution that had started had, by construction, already
     * finished.
     *
     * 1.16 a ajouté `activeEffects` — **les effets de jeu qui s'appliquent encore** (475-482, la
     * liste que le `LayersResolver` relit à chaque lecture d'une Might). Elle est arrivée avec le
     * premier `modifier` à durée que ce moteur sache exécuter (« *A unit gets +2 [M] this turn* »,
     * task-23 tranche 2).
     *
     * **Elle est stockée parce que rien ne la redérive**, ce qui est la seconde moitié du principe
     * qui découpe la task-23 : une caractéristique se dérive, un effet se stocke. Les autres
     * entrées du calcul sont déjà sur le plateau — la Might imprimée, un mot-clef imprimé, une
     * désignation posée par la 323.2 — mais un « +2 ce tour » joué au tour 4 n'est écrit nulle part
     * ailleurs, et une partie reprise le perdrait sans qu'une ligne ne plante.
     *
     * Un état 1.15 se lit **aucun effet actif**, et c'est la lecture EXACTE plutôt qu'un défaut :
     * les deux seules couches écrites avant elle sont `[Assault]` et `[Shield]` (807, 814), qui se
     * dérivent d'une désignation et ne posent rien ; aucun `modifier` ne compilait, donc aucun
     * plateau 1.15 ne pouvait porter un effet à appliquer.
     *
     * **L'ORDRE de la liste est le timestamp** (482.1.a — « *Timestamps are not rote values* »),
     * donc il est porté par le JSON lui-même et il n'y a aucun entier à relire. Une relecture qui
     * réordonnerait la liste changerait l'ordre d'application de la 482.3 ; `fromArray()` la
     * recopie dans l'ordre, ce qu'un test de sérialisation tient.
     *
     * 1.17 a ajouté `buffed` sur chaque `CardInstance` — le **compteur de Buff** de la 427, que la
     * 703 fait valoir +1 Might (task-23 tranche 3, voir `CardInstance::$buffed`). Additive, et
     * `false` est la lecture **EXACTE** d'un payload 1.16 plutôt qu'un défaut : la 427.2.a fait du
     * Buff une Limited Action réservée aux Game Effects, l'effet `buff` n'avait aucun handler, et
     * rien d'autre au règlement ne pose un compteur — aucun plateau 1.16 ne pouvait donc en porter
     * un.
     *
     * **Elle est stockée pour la raison de la 1.16 et par un autre chemin.** Un compteur ne se
     * redérive de rien (personne ne peut relire un plateau et savoir qu'une unité a été Buffée au
     * tour 3), mais il ne va pas sur la liste des effets actifs : ce que la 427 pose est un **Game
     * Object** attaché à l'unité (704) et non un effet à durée, donc il vit sur l'objet, la 705 le
     * retire quand l'unité quitte le jeu, et la 317.2.c ne le regarde pas. Deux natures, deux
     * emplacements, une seule règle de rangement — voir `CardInstance::$buffed` `#frontiere-7-3`.
     *
     * 1.18 a ajouté `keyword` sur chaque entrée d'`activeEffects` — le **mot-clef accordé** de la
     * couche Ability (479.3, task-23 tranche 4, voir `ActiveEffect` `#deux-couches`). Elle est
     * arrivée avec « *give a unit [Assault 2] this turn* », le premier effet de ce moteur qui
     * modifie une caractéristique **sans** être un nombre.
     *
     * **Une clef de plus sur un élément de liste est une montée de version comme une autre**, même
     * quand la lecture ancienne est exacte : c'est la version qui dit ce qu'un payload peut porter,
     * et un 1.17 ne pouvait pas porter d'effet de couche Ability. La clef absente se lit donc « cet
     * effet est de l'arithmétique » (`keyword: null`), et c'est la lecture **EXACTE** plutôt qu'un
     * défaut — le compilateur refusait la couche entière sous `modifier:layer:ability`, donc aucun
     * plateau 1.17 ne pouvait en avoir posé un.
     *
     * **Aucune seconde liste**, et c'est la décision de forme : `layer` distingue déjà les deux
     * couches, et l'ORDRE d'une liste unique est le timestamp de la 482.3 pour **tous** les effets.
     * Deux listes auraient demandé deux ordres d'arrivée à tenir d'accord l'un avec l'autre.
     * `ActiveEffect` `#coherence` refuse à la relecture une combinaison couche/opération/mot-clef
     * qui se contredirait, donc un payload à moitié juste lève au lieu de se lire à moitié.
     *
     * 1.19 a ajouté `lastObservedMight` sur chaque `CardInstance` — la **Might que le dernier
     * Cleanup a constatée** sur cet objet (709, task-25, voir `CardInstance::$lastObservedMight`).
     * Elle est arrivée avec le premier détecteur de **transition** de ce moteur : la 709 ne parle
     * pas d'un seuil mais d'un changement (« *at the moment its Might **changes** from being less
     * than 5* »), et un moteur qui DÉRIVE la Might n'a rien à comparer s'il ne retient rien.
     *
     * **Elle est stockée parce que rien ne la redérive**, et c'est le principe de la 1.16 appliqué
     * à une question qui n'est même pas une caractéristique : les quatre entrées du calcul sont sur
     * le plateau, la Might courante s'en recalcule à chaque lecture, mais *ce qu'elle valait au
     * Cleanup précédent* n'est écrit nulle part — une partie reprise crierait donc au prochain
     * Cleanup pour une unité qui n'a pas bougé, ou se tairait sur celle qui vient de franchir 5.
     *
     * **Ce n'est pas une statistique résolue par couches**, et c'est ce qui l'autorise sur
     * l'instance : c'est une **mémoire**, du même genre que le `scoredThisTurn` de la 1.13 — un
     * fait du passé qu'aucune lecture du plateau ne retrouve. Le résolveur ne la lit jamais, et un
     * test le tient sur les fichiers (`CardInstance::$lastObservedMight` `#un-seul-lecteur`).
     *
     * Un payload 1.18 se lit `null` partout, et c'est la lecture **EXACTE** plutôt qu'un défaut :
     * aucun Cleanup n'avait jamais rien constaté, puisque rien ne constatait. La relecture est donc
     * une **première observation**, qui par la 709 ne crie pas — une unité déjà à 6 n'a pas changé.
     *
     * 1.20 n'a ajouté **aucune clef** — elle a élargi le VOCABULAIRE de `activeEffects[].keyword`
     * (task-28, tranche 1, 2026-08-25). La couche Ability sait désormais accorder un mot-clef de
     * **permission de Move** (810, `MoveKeyword`) à côté des deux de Might (807, 814), donc ce champ
     * peut porter `"ganking"` là où un payload 1.19 ne pouvait porter que `"assault"`, `"shield"`
     * ou `null`.
     *
     * **Une valeur de plus dans un champ existant est une montée de version comme une autre**, et
     * c'est le même argument qu'à la 1.18, appliqué un cran plus bas : ce n'est pas la lecture
     * ancienne qui décide, c'est **ce qu'un payload peut porter**. Un 1.19 se lit « *tous ses
     * mots-clefs accordés sont de Might* », ce qui est la lecture EXACTE — le compilateur refusait
     * `grant_keyword:ganking` par son nom, donc rien ne pouvait en poser un.
     *
     * ⚠️ **ÉCART AU CADRAGE, nommé** : le dossier de la task-28 annonçait « zéro schéma attendu »,
     * en ne prévoyant qu'une montée possible — une forme de plus de `PlayLocation` dans un
     * `ChainItem`. Celle-ci n'a pas eu lieu ; c'est le vocabulaire d'un champ **déjà présent** qui
     * s'élargit, ce que le cadrage n'avait pas envisagé et que la discipline de ce docblock impose
     * quand même.
     *
     * **La relecture reste stricte dans l'autre sens** : `ActiveEffect::fromArray()` passe par
     * `GrantableKeywords::from()`, qui LÈVE sur un identifiant qu'aucune famille ne connaît. Un
     * snapshot écrit par un moteur plus récent n'est donc pas lu à moitié — c'est la stance que le
     * `MightKeyword::from()` qu'il remplace tenait déjà.
     *
     * 1.21 a ajouté `awaitsController` sur chaque `ChainItem` — *cet item a-t-il encore des étapes
     * de jeu pour son contrôleur ?* (337.1, task-29 tranche 1, voir `ChainItem`
     * `#capacite-attendue`). Elle est arrivée avec le second chemin d'une capacité vers la Chain :
     * la 402.1 pose un item Pending « *representing the Ability that is either being **Activated**
     * or **Triggered*** », et une capacité **activée** doit être payée par celui qui l'a déclarée
     * (405) là où une déclenchée sans coût est finalisée par le moteur (383.3).
     *
     * **Elle est stockée parce que rien ne la redérive, et c'est la 1.14 un cran plus loin.** Deux
     * items de capacité posés sur la Chain sont indiscernables une fois écrits — même `kind`
     * (401), même `sourceAbilityIndex`, même `origin: null`, la source ne bougeant pas
     * (377.3.a.1) —, donc *par quel chemin celui-ci est arrivé* n'est lisible nulle part ailleurs.
     * Une partie reprise sur une activation en attente de paiement aurait vu le moteur la finaliser
     * **gratuitement** : `RiftboundAdvanceSession::engineStepIsOutstanding()` sonde exactement
     * `oldestPending()?->awaitsItsController() === false` pour la 337.3.
     *
     * Un payload 1.20 se lit `false` partout, et c'est la lecture **EXACTE** plutôt qu'un défaut :
     * la 383.3 était le seul chemin d'une capacité vers la Chain — rien n'activait, et le seul
     * coût qu'une déclenchée puisse porter (383.3.b.1) était refusé à la compilation sous
     * `unsupported_node: cost_gated`. Toute capacité d'un plateau 1.20 était donc, par
     * construction, une capacité que le moteur finalisait seul.
     *
     * **Le champ est TOUJOURS écrit, `false` compris**, à la différence de `sourceAbilityIndex` et
     * d'`origin` dont le `null` porte un sens : ici « le moteur la finit seul » et « la question ne
     * se pose pas pour une carte » sont la même réponse, donc une clef absente serait une seconde
     * façon d'écrire `false`. C'est la stance de `chain.items[].suspended` dans la projection, à
     * l'autre bout de la même chaîne.
     *
     * 1.22 a ajouté `sourceAbilitySection` sur chaque `ChainItem` — **de LAQUELLE des deux listes
     * de capacités de sa source ce rang parle** (136, task-30 tranche 3, voir `AbilitySection`
     * `#un-rang-ne-suffit-plus`). Elle est arrivée avec le premier item que ce moteur pose depuis
     * la section 136 : l'Effect Text d'une carte **attachée** écoute pour le compte de son porteur
     * (718.3), et la 136.2.b le rend inactif autrement.
     *
     * **Elle est stockée parce qu'un rang seul avait cessé d'être une adresse.** L'artefact porte
     * deux listes depuis le schéma CardAst 2.151 et les deux se numérotent à partir de zéro, donc
     * `sourceAbilityIndex: 0` désigne deux capacités différentes de la même carte —
     * `Sacred Shears` (sfd-172-221) est le cas réel : son `abilities[0]` est son `[Equip]`, son
     * `effectTextAbilities[0]` est le déclenchement qui pioche. Résoudre l'un pour l'autre
     * attacherait un gear là où il faut piocher, **sans erreur et sans trace**.
     *
     * **C'est la leçon que la couche de DIAGNOSTIC avait déjà payée** : `DiagnosticNode::$section`
     * existe depuis la task-20 pour cette raison exacte, et `src/Plugin/Riftbound/CLAUDE.md`
     * l'écrit — « *an `abilityIndex` alone stopped being an address* ». Le moteur ne l'apprend
     * qu'ici parce qu'il n'atteignait pas la seconde liste avant la task-30.
     *
     * Un payload 1.21 se lit **`rules_text` partout**, et c'est la lecture EXACTE plutôt qu'un
     * défaut : le moteur ne lisait que `abilities` — `RiftboundEffectCompiler` `#ecoute` et
     * `EffectTextIsNotCompiledTest` le tenaient l'un et l'autre —, donc tout rang écrit dans un
     * 1.21 parle de cette liste-là.
     *
     * **Le champ est TOUJOURS écrit**, comme `awaitsController` et pour la même raison : un
     * item-carte et un item de capacité du Rules Text disent la même chose par ce champ, donc une
     * clef absente serait une seconde façon d'écrire `rules_text`. Et la relecture **LÈVE** sur une
     * valeur inconnue (`AbilitySection::from()`), la stance de `GrantableKeywords::from()`.
     *
     * 1.23 a ajouté `stage` sur `suspended` — **à quel moment du parcours d'un Chain Item la
     * question a été posée** (task-39, voir {@see SuspensionStage} `#pourquoi-un-champ`). Elle est
     * arrivée avec le second arrêt que ce moteur sache produire : la 383.3.b fait du coût écrit en
     * tête d'une capacité déclenchée son **coût de base**, et la 383.3.b.1 exige qu'il soit payé
     * *pour la finaliser* — donc un `discard 1` (423.1.a) qui pose sa question alors que l'item est
     * encore **Pending**, avant que quoi que ce soit ait résolu.
     *
     * **Elle est stockée parce que rien ne la redérive, et c'est la 1.21 relue mot pour mot.** Les
     * deux arrêts écrivent le même objet — même item, même siège, même compte de désignations dues,
     * et le `stepIndex` est un entier dans les deux cas —, donc *lequel des deux est ouvert* n'est
     * lisible nulle part ailleurs. Une partie reprise sur un coût de base l'aurait vue **reprendre
     * une résolution qui n'a jamais commencé** : `PlayCard::resumeResolution()` repart au rang
     * `stepIndex + 1` du `then`, c'est-à-dire qu'elle aurait fait piocher `Traveling Merchant`
     * **sans que sa capacité soit finalisée**, en sautant la fenêtre de la 359.3.c.
     *
     * Un payload 1.22 se lit `resolution`, et c'est la lecture **EXACTE** plutôt qu'un défaut :
     * l'unique producteur d'une suspension avant cette tranche était `PlayCard::executeFrom()`
     * (420.3, task-19 tranche 7b), et le coût de base de la 383.3.b n'existait pas — toute capacité
     * déclenchée du corpus qui en portait un était refusée sous `unsupported_node: cost_gated`.
     * Tout arrêt d'un plateau 1.22 est donc, par construction, l'arrêt d'une résolution.
     *
     * **La relecture LÈVE sur une valeur inconnue** (`SuspensionStage::from()`), la stance de
     * `AbilitySection::from()` et de `GrantableKeywords::from()` : un arrêt d'une troisième sorte
     * ne doit pas se lire comme une résolution, sans quoi le moteur reprendrait une exécution que
     * personne n'a commencée.
     *
     * La **1.24** (task-40, tranche 2b, 2026-08-26) a ajouté `pendingTriggers` — **les capacités
     * qui sont parties et qui ne sont pas encore sur la Chain** (383.3.d, voir
     * {@see PendingTriggers}). Elle est arrivée avec le producteur d'`AwaitingKind::OrderTriggers`,
     * l'avant-dernière valeur de ce vocabulaire à n'en avoir aucun.
     *
     * **Elle est stockée parce que rien ne peut la redériver, et c'est le cas le plus net des
     * quatre états internes que ce payload porte.** Les autres se raccrochent à quelque chose que
     * le plateau garde — un Showdown (1.13), un effet à durée (1.16), un item de Chain (1.15). Une
     * capacité qui a déclenché ne se raccroche à **rien** : elle n'est pas sur la Chain (325, c'est
     * précisément ce qu'on est en train d'ordonner), et le **fait** qui l'a fait partir vit dans une
     * file que `detect()` vient de vider et que rien ne sérialise (`$events` `#transitoire`). Une
     * partie reprise sans ce champ perdrait donc les déclenchements en silence — le pire des
     * comportements, et celui que tout ce dossier existe pour empêcher.
     *
     * **Un payload 1.23 se lit VIDE**, et c'est la lecture **EXACTE** plutôt qu'un défaut : jusqu'à
     * cette tranche, la détection posait chaque item sur la Chain **au moment où elle le trouvait**
     * — détecter et placer étaient un seul geste, donc il n'existait aucun instant où une capacité
     * soit partie sans être placée. Le moteur ordonnait alors par la lecture des zones puis par le
     * rang, ce que `RiftboundTriggerDetector` `#ordre` nommait comme un écart depuis la task-04.
     *
     * **Elle n'ajoute AUCUN champ à `ChainItem`**, et c'est la même décision que la 1.23 a prise
     * pour `awaitsController` : un item de Chain est un item **sur** la Chain, avec un statut (329)
     * et une fenêtre (338.1) — lui faire porter un état « posé mais pas encore ordonné » aurait
     * rendu répondable une capacité que personne ne peut encore viser, et la 337.2 en aurait fait
     * résoudre une avant que l'ordre soit choisi.
     *
     * La **1.25** (task-40, tranche 3, 2026-08-27) a élargi le vocabulaire de `suspended.stage` :
     * il peut désormais porter **`target`** — la CIBLE d'une capacité déclenchée, que la 355.5.b
     * fait choisir « *when the ability triggers* » ({@see SuspensionStage::Target}).
     *
     * **Une valeur de plus dans un champ existant est une montée de version comme une autre**, et
     * c'est l'argument de la 1.18 puis de la 1.20 appliqué une troisième fois : ce n'est pas la
     * lecture ancienne qui décide, c'est **ce qu'un payload peut porter**. Aucune clef n'est
     * ajoutée, ni ici ni sur `ChainItem` — `awaitsController` reste `false` pour une capacité
     * déclenchée, parce que personne ne l'a jouée et qu'il n'y a donc rien à reprendre (358.5),
     * ce que le ⚖️ n°3 de la task-40 a tranché en écartant nommément l'option qui l'aurait posé.
     *
     * **Un payload 1.24 se lit `resolution` ou `base_cost`**, et c'est la lecture **EXACTE**
     * plutôt qu'un défaut : le compilateur refusait toute capacité déclenchée qui cible
     * (`RiftboundEffectCompiler` `#cible-capacite`), donc aucun plateau ne pouvait porter un item
     * de capacité en attente d'une désignation. Tout arrêt d'un plateau 1.24 est, par
     * construction, une résolution ou un coût de base.
     *
     * **Et la relecture LÈVE toujours** sur une quatrième valeur (`SuspensionStage::from()`), pour
     * la raison que la 1.23 a écrite : un arrêt d'une sorte inconnue lu comme une résolution ferait
     * reprendre une exécution que personne n'a commencée.
     *
     * La **1.26** (task-41, tranche 1, 2026-08-27) a ajouté `empowered` sur chaque `CardInstance` —
     * le **statut Empowered** de la 442, que la 442.1.a déclare binaire et que la 442.2 borne au
     * Board ({@see CardInstance::$empowered}). Elle est arrivée avec la Game Action 442 et son
     * handler d'effet.
     *
     * **Elle est stockée parce que rien ne la redérive**, et c'est la 1.17 (`buffed`) mot pour
     * mot : ce que la 442.1 pose n'est pas une caractéristique qu'on recalcule mais un **état**
     * qu'un geste écrit, de la même nature que `damage` (418.1.b) et `exhausted` (415). Aucune
     * lecture du plateau ne dit si un objet est Empowered — c'est la 442.2 qui le nomme comme
     * l'état « *that other game effects and abilities can reference* », donc il n'y a rien à
     * dériver, seulement à retenir.
     *
     * **Un booléen et non un compteur**, et ici la règle donne le type en toutes lettres :
     * « *Empowered is a **binary state**. A Game Object is Empowered or it isn't.* » (442.1.a), que
     * la 442.1.b redit du côté du geste. C'est le seul champ de ce payload dont le type soit écrit
     * par le règlement plutôt que déduit d'une borne — `buffed` l'était de la 702.3 (« *only one
     * Buff at a time* »), un raisonnement d'un pas de plus. La 442.1.c.1 nomme l'exception
     * (« *permission to be Empowered multiple times* ») et aucune carte du corpus ne l'accorde ;
     * le jour où l'une le fera, c'est ce champ qui deviendra un compteur — un élargissement, pas
     * une reprise.
     *
     * **Il vit sur l'objet et non dans `activeEffects`**, et c'est le ⚖️ n°1 de la task-41
     * (option A) : un effet de la 475-482 expire à la 317.2.c, alors que rien dans la 442 ne borne
     * l'état à un tour ; et une liste accepte deux entrées identiques là où la 442.1.a n'en connaît
     * qu'une. Il tombe en franchissant la ligne Board / Non-Board, comme `damage` et `buffed`, et
     * c'est la 442.2 qui l'impose — « *a state for Game Objects **on the board*** »
     * ({@see CardInstance::moveTo()} `#441-2-ici`).
     *
     * **Un payload 1.25 se lit « aucun objet n'est Empowered »**, et c'est la lecture **EXACTE**
     * plutôt qu'un défaut : la 442.3.a réserve l'Empower aux Game Effects, l'effet `empower`
     * n'avait aucun handler, et rien d'autre au règlement ne pose ce statut — aucun plateau 1.25
     * ne pouvait donc en porter un.
     *
     * La **1.27** (task-52, tranche 1, 2026-08-31) n'a ajouté **aucune clef** : elle a élargi le
     * **vocabulaire** de `suspended.stage`. La 383.3.a fait décider au contrôleur d'une capacité
     * déclenchée s'il paie le coût écrit derrière son « *you may* », donc ce champ peut porter
     * `"optional_cost"` là où un payload 1.26 ne pouvait porter que `"resolution"` (420.3),
     * `"base_cost"` (383.3.b) ou `"target"` (355.5.b).
     *
     * **Une valeur de plus dans un champ existant est une montée de version comme une autre**, et
     * c'est l'argument de la 1.18, de la 1.20 et de la 1.25 pour la quatrième fois : ce n'est pas la
     * lecture ancienne qui décide, c'est **ce qu'un payload peut porter**. Un 1.26 se lit « *tout
     * arrêt de ce plateau est une résolution, un coût de base ou une cible* », ce qui est la lecture
     * **EXACTE** et non un défaut — le compilateur refusait tout `cost_gated` optionnel sous
     * `unsupported_node: cost_gated:optional`, donc rien ne pouvait ouvrir un arrêt de cette sorte.
     *
     * **Elle est stockée pour la raison de la 1.23, à un cran de plus** : les **quatre** arrêts
     * écrivent le même objet — même item, même siège, même compte dû, un `stepIndex` entier dans
     * les quatre cas —, donc *lequel est ouvert* n'est lisible nulle part ailleurs. Une partie
     * reprise sur un coût optionnel aurait vu `RiftboundPlayCardAction::pendingAbility()` la
     * **finaliser gratuitement** : le contrôleur n'a rien payé et n'a rien décliné, donc le moteur
     * exécuterait un effet dont la carte fait dépendre l'existence d'un « you may ».
     *
     * **Elle n'ajoute AUCUN champ à `ChainItem`**, comme les 1.23, 1.24 et 1.25 et pour le même
     * motif : `awaitsController` dit qu'un joueur a des **étapes de jeu** à accomplir (405) ;
     * personne n'a « joué » un déclenchement, donc il n'y a rien à défaire par la 358.5 — et ce que
     * la 383.3.a.2 fait d'un refus n'est pas une reprise mais un **retrait**
     * ({@see \App\Plugin\Riftbound\Game\Play\PlayCard::withdrawPendingAbility()} `#retiree`).
     *
     * **Et la relecture LÈVE toujours sur une valeur inconnue** ({@see
     * \App\Plugin\Riftbound\Game\Play\SuspensionStage::from()}) : un arrêt d'une cinquième sorte ne
     * doit pas se lire comme une résolution.
     *
     * ---
     *
     * La **1.28** (task-55, 2026-09-01) ajoute **DEUX** choses pour un seul fait — un Game Object
     * que rien n'avait jamais créé (440.1) :
     *
     * - **`CardInstance::$isToken`** — la catégorie intrinsèque de la **185.1**, « *in the same way
     *   "card" is* ». Elle est **stockée parce que rien ne la redérive** *dans `Game/`* : le corpus
     *   la porte bien (`superType: token` sur ses 14 cartes), mais `Game/` ne le lit pas (§7.3), et
     *   c'est là que la **186.1** doit vivre — sur le point de passage d'un changement de zone
     *   ({@see \App\Plugin\Riftbound\Game\Action\ZoneTransfer} `#pourquoi-un-point-de-passage`).
     *   C'est la stance de `buffed` (1.17) et d'`empowered` (1.26) à un mot près : les deux sont un
     *   **état** qu'un geste écrit, celle-ci est une **nature** que la 185.1.a déclare immuable ;
     * - **`$tokensCreated`** — combien de tokens ce plateau a produits, c'est-à-dire le compteur
     *   dont les identifiants d'instance sont tirés. Il est stocké **pour la raison de la 1.19**
     *   (`lastObservedMight`) : c'est un fait du PASSÉ, et aucune lecture du plateau ne le retrouve
     *   — un token créé puis mort (186.1) ne laisse rien derrière lui, donc compter les objets
     *   présents rendrait un identifiant **déjà donné**. La 119 en fait alors deux Game Objects
     *   indiscernables, ce que la task-43 tranche 2 a payé une fois
     *   (`.agent/mesures.md#la-collision-didentifiants`) : le défaut n'y plantait qu'au moment où
     *   une carte devenait exécutable, et il était invisible avant.
     *
     * **Un payload 1.27 se lit « aucun objet n'est un token, et ce plateau n'en a créé aucun »**, et
     * c'est la lecture **EXACTE** plutôt qu'un défaut : la 186 réserve la Création aux effets de jeu,
     * l'effet `create_object` n'avait aucun handler, et rien d'autre au règlement ne produit un
     * token — aucun plateau 1.27 ne pouvait donc en porter un.
     *
     * La **1.29** (task-57, 2026-09-03) porte **une clef de plus et une valeur de plus**, et les
     * deux viennent du même mot-clef — `[Temporary]` (816), la CINQUIÈME famille de
     * `GrantableKeyword` :
     *
     * - **`chain.items[].sourceKeyword`** et son jumeau `pendingTriggers[].keyword` — le mot-clef
     *   qui **ÉCRIT** une capacité que nul artefact ne porte (816.1.b : « *functionally short for
     *   "…kill this"* »). `sourceAbilityIndex` répond à « **laquelle** des capacités de la source »
     *   et suppose donc une **liste** où compter un rang ; les deux tiers des occurrences du
     *   mot-clef n'en ont aucune — un `grant_keyword` pose la capacité sur une **autre** carte, un
     *   descripteur de token sur une carte qui ne l'imprime nulle part (`ChainItem`
     *   `#capacite-synthetisee`) ;
     * - **`activeEffects[].keyword`** peut porter `"temporary"`, là où un payload 1.28 ne pouvait
     *   porter que les quatre familles précédentes. C'est l'argument de la **1.20** (Ganking) mot
     *   pour mot, pour la **cinquième** fois : ce n'est pas la lecture ancienne qui décide, c'est
     *   **ce qu'un payload peut porter**.
     *
     * **Un payload 1.28 se lit « aucune capacité n'est synthétisée, et aucun accord n'est un
     * Temporary »**, ce qui est la lecture **EXACTE** plutôt qu'un défaut : le compilateur refusait
     * le mot-clef par son nom (`unsupported_keyword: temporary`, 9 cartes ;
     * `grant_keyword:temporary`, 2), et la 315.2 n'avait **aucun émetteur** — donc rien ne pouvait
     * ni poser l'accord ni faire partir la capacité. Les deux clefs sont **absentes** d'un payload
     * plus ancien et s'y relisent `null`, ce que ce plateau disait.
     *
     * **La relecture LÈVE sur une valeur inconnue** dans les deux cas (`TriggeredKeyword::from()`,
     * `GrantableKeywords::from()`), la stance d'`AbilitySection::from()` et de
     * `SuspensionStage::from()` : une capacité synthétisée d'une seconde sorte ne doit pas se lire
     * comme un Temporary, sans quoi le moteur **tuerait** une source que la règle voulait seulement
     * faire piocher.
     *
     * La **1.30** (task-58, 2026-09-03) n'ajoute **aucune clef** : elle élargit le **vocabulaire**
     * de `suspended.stage` une troisième fois, après la 1.25 (`target`) et la 1.27
     * (`optional_cost`). La 355.3 fait choisir au contrôleur le **mode** d'un sort ou d'une
     * capacité à puces, donc ce champ peut porter `"mode"` là où un payload 1.29 ne pouvait porter
     * que `"resolution"` (420.3), `"base_cost"` (383.3.b), `"target"` (355.5.b) ou
     * `"optional_cost"` (383.3.a).
     *
     * **Une valeur de plus dans un champ existant est une montée de version comme une autre**, et
     * c'est l'argument de la 1.18, de la 1.20, de la 1.25 et de la 1.27 pour la cinquième fois : ce
     * n'est pas la lecture ancienne qui décide, c'est **ce qu'un payload peut porter**. Un 1.29 se
     * lit « *tout arrêt de ce plateau est une résolution, un coût de base, une cible ou un coût
     * optionnel* », ce qui est la lecture **EXACTE** et non un défaut — le compilateur refusait
     * tout nœud `choice` par son nom (11 cartes), donc rien ne pouvait ouvrir un arrêt de cette
     * sorte.
     *
     * **Elle est stockée pour la raison de la 1.23, à un cran de plus** : les **cinq** arrêts
     * écrivent le même objet — même item, même siège, même compte dû, un `stepIndex` entier dans
     * les cinq cas —, donc *lequel est ouvert* n'est lisible nulle part ailleurs. Une partie
     * reprise sur un mode ouvert verrait `pendingAbility()` finaliser une capacité dont **personne
     * n'a dit ce qu'elle fait**, et la résolution exécuterait le premier mode.
     *
     * **Le rang retenu, lui, vit dans `ChainItem::$choices`** sous la clef `mode:{rang du nœud}`,
     * là où la 355 range déjà la Location d'une unité (355.2) et les cibles (355.5) : la 355.15 en
     * fait un choix figé de l'étape 2, et une compilation reste une fonction pure de (`cardId`,
     * choix figés) — donc l'effet lui-même n'est stocké nulle part
     * ({@see \App\Plugin\Riftbound\Game\Effect\ModeQuestion}).
     *
     * **Et la relecture LÈVE toujours sur une valeur inconnue** (`SuspensionStage::from()`) : un
     * arrêt d'une sixième sorte ne doit pas se lire comme une résolution, sans quoi le moteur
     * reprendrait une exécution que personne n'a commencée.
     *
     * La **1.31** (task-61 T3, 2026-09-04) n'ajoute **aucune clef** non plus : elle élargit le
     * vocabulaire de `suspended.stage` une QUATRIÈME fois, après la 1.25, la 1.27 et la 1.30. La
     * 437.1 fait regarder au contrôleur le dessus de son Main Deck et choisir ce qu'il y recycle,
     * donc ce champ peut porter `"predict"` là où un payload 1.30 ne pouvait porter que
     * `"resolution"`, `"base_cost"`, `"target"`, `"optional_cost"` ou `"mode"`.
     *
     * Un 1.30 se lit donc « *tout arrêt de ce plateau est une résolution, un coût de base, une
     * cible, un coût optionnel ou un mode* », ce qui est la lecture **EXACTE** : le compilateur
     * refusait tout nœud `predict` par son nom (26 nœuds, 11 cartes au premier refus), donc rien ne
     * pouvait ouvrir un arrêt de cette sorte.
     *
     * **Il est stocké pour la raison des cinq autres, et pour une de plus** : les six arrêts
     * écrivent le même objet, donc *lequel est ouvert* n'est lisible nulle part ailleurs — et ici
     * c'est ce qui décide **quel énumérateur** répond, la main (423.1.a) ou le dessus du deck
     * (437.1). Un `Resolution` réutilisé aurait obligé à recompiler l'effet pour le savoir, c'est-
     * à-dire à redériver un fait que le plateau porte déjà.
     *
     * **Les cartes regardées ne sont stockées NULLE PART** : ce sont les `remaining` premières du
     * Main Deck, recomputées depuis l'ordre du deck à chaque question. Recycler l'une d'elles
     * l'envoie au fond (417), donc le dessus se referme tout seul — un `lookedAt[]` serait une
     * seconde vérité à tenir d'accord avec l'ordre du deck.
     *
     * La **1.32** (task-65 T1, 2026-09-04) ajoute une clef à `ChainItem` — `alternateCost`, le
     * coût pour lequel la carte a été jouée quand ce n'est pas le sien (829.1.c.1). Un payload 1.31
     * se lit donc « *aucune carte de ce plateau n'a été jouée pour un coût alternatif* », ce qui est
     * la lecture **EXACTE** : le compilateur refusait `[Flow]` par la sorte de sa capacité
     * (`unsupported_ability: alternate_play_cost`, 15 cartes), donc aucune carte ne pouvait être
     * jouée depuis le Trash pour son Flow.
     *
     * **Ce n'est PAS redérivable d'`origin: trash`, qui monte au même moment sans monter la
     * version** : `ChainItem::$origin` est un `?ZoneId` depuis la 1.14 et `trash` y est une valeur
     * de plus — mais trois familles jouent depuis le Trash et **une seule bannit**, donc lire
     * l'origine pour décider de la sortie enverrait au Bannissement des cartes que rien n'y envoie
     * ({@see \App\Plugin\Riftbound\Game\Play\AlternatePlayCost} `#pourquoi-un-champ`).
     *
     * **La relecture LÈVE sur une valeur inconnue** (`AlternatePlayCost::from()`), la stance de
     * `SuspensionStage::from()` et de `TriggeredKeyword::from()` : un second coût alternatif
     * (356.1, 356.5) ne doit pas se relire comme un Flow.
     *
     * La **1.33** (task-70 T1, 2026-09-05) ajoute une clef à `CardInstance` — `stunned`, l'état
     * binaire que la 424.1.a nomme. Un payload 1.32 se lit donc « *aucune unité de ce plateau n'est
     * Stunned* », ce qui est la lecture **EXACTE** : le compilateur refusait `stun` par son nom
     * (`unsupported_effect: stun`, 11 cartes), donc rien ne pouvait poser le statut.
     *
     * **Il est stocké parce que rien ne le redérive**, la stance d'`empowered` (1.26) mot pour
     * mot : la 424.1.a en fait un « *binary state* » qu'un geste pose (424.1) et qu'une seule
     * sous-étape retire (424.1.a.2), et aucune lecture du plateau ne le retrouve. **Ce n'est PAS
     * une couche de la 479** — la 424.1.c garde la Might « *full* » pour mourir, donc le statut
     * change ce que la 467.2.a/b **somme** et non ce que le résolveur rend
     * ({@see CardInstance} `#pourquoi-ici-aussi`).
     *
     * **La relecture ne LÈVE sur rien**, à la différence de la 1.30 et de la 1.32 : un booléen n'a
     * pas de valeur inconnue à refuser, et un `?? false` y dit la même chose qu'un `false` stocké
     * (`CardInstance::fromArray()`). C'est la stance d'`empowered`, de `buffed` et d'`isToken`.
     *
     * La **1.34** (task-73 T1, 2026-09-05) ajoute une **valeur** à `suspended.stage` — `"location"`,
     * l'arrêt de la 451.1. Un payload 1.33 se lit donc « *tout arrêt de ce plateau est une
     * résolution, un coût de base, une cible, un coût optionnel, un mode ou une prédiction* », ce
     * qui est la lecture **EXACTE** : le compilateur refusait par son nom tout `move` dont la
     * destination n'est pas écrite sur la carte (`unsupported_effect: move:to:none`, 5 cartes),
     * donc aucune résolution ne pouvait s'arrêter pour demander une Location.
     *
     * **Une valeur de plus dans un champ existant fait monter la version comme une clef de plus**
     * (ADR 0023, 0027, 0029, 0033) : c'est ce `stage` qui décide **quel énumérateur** répond, et
     * un moteur 1.33 relisant `"location"` lèverait au lieu de servir des cases
     * ({@see \App\Plugin\Riftbound\Game\Play\SuspensionStage} `#location`).
     *
     * **Rien de la destination n'est stocké**, la stance de la 1.31 : les Locations légales se
     * relisent du Board au moment où la question se pose (448.1), et la réponse **exécute** le Move
     * plutôt que de se ranger — c'est `resumeResolution()` qui repart au rang suivant.
     *
     * **La relecture LÈVE sur une valeur inconnue** (`SuspensionStage::from()`), comme aux 1.30 et
     * 1.31 : un septième arrêt ne doit pas se relire comme un sixième.
     *
     * La **1.35** (task-75 T1, 2026-09-06) ajoute `turnLedger` — **les faits du tour courant**, dans
     * l'ordre où ils ont été criés. Un payload 1.34 se lit donc « *aucun événement ne s'est produit
     * ce tour* », ce qui est la lecture **EXACTE** et non un défaut : rien ne comptait avant cette
     * tranche, et le compilateur refusait par leur nom les seize cartes qui demandent « *the [Nth]
     * time … each turn* » (383.1). Aucun ordinal n'était donc lisible sur un plateau antérieur.
     *
     * **Il se STOCKE parce que rien ne le redérive**, ce qui est la seconde règle de cette liste
     * appliquée à un compte plutôt qu'à un état : un snapshot porte l'état d'une partie et jamais
     * ce qui s'y est produit, la file d'événements est vidée à chaque pas (`$events`
     * `#transitoire`), donc « combien de fois cette unité a-t-elle bougé ce tour ? » ne se relit
     * nulle part. **Ce n'est PAS l'`events[]` que §12.12 interdit** — il ne porte qu'un tour, il
     * n'est servi à aucun navigateur, et ce qu'il est est un compteur de règle
     * ({@see TurnLedger} `#pas-un-flux`).
     *
     * **La relecture LÈVE sur un événement inconnu** (`EmittedEvent::fromArray()` appelle
     * `GameEvent::from()`), la stance de `SuspensionStage::from()` : un fait qu'un moteur plus
     * récent sait crier ne doit pas disparaître en silence d'un compte de la 383.1.
     *
     * La **1.36** (task-76 T2, 2026-09-06) ajoute une clef à `activeEffects` — `permission`, le
     * droit qu'un effet **RETIRE** ({@see \App\Plugin\Riftbound\Game\Layers\RestrictedPermission}).
     * Un payload 1.35 se lit donc « *aucune unité n'est interdite de Move* », ce qui est la lecture
     * **EXACTE** et non un défaut : le compilateur refusait
     * `modifier:operation:restrict_permission` par son nom, donc rien ne pouvait en poser une.
     *
     * **C'est une TROISIÈME sorte d'effet actif**, à côté de l'arithmétique (479.4) et du mot-clef
     * accordé (479.3), et la seule qui n'entre dans **aucune somme** : ni `signedAmount()` ni la
     * 807.2 ne la lisent, son unique lecteur étant la liste du Standard Move
     * (`StandardMove` `#interdite-de-move`). Elle monte la version comme une clef de plus, ce
     * qu'une valeur de plus dans un champ existant fait déjà (ADR 0023, 0027, 0029, 0033).
     *
     * **Elle expire à la 317.2.c et JAMAIS au 3d de la 424.1.a.2**, alors que la carte qui la pose
     * pose aussi un Stun : deux durées qui coïncident aujourd'hui et que deux règles distinctes
     * gouvernent. Les confondre ferait tomber l'une avec l'autre le jour où une carte n'écrirait
     * que l'une des deux — d'où un `ActiveEffect` à durée plutôt qu'un champ de `CardInstance`.
     *
     * **La relecture LÈVE sur une valeur inconnue** (`RestrictedPermission::from()`), la stance des
     * 1.30, 1.31 et 1.34 : un droit qu'un moteur plus récent sait retirer ne doit pas se relire
     * comme aucun droit retiré.
     *
     * La **1.37** (task-81 T2, 2026-09-06) ajoute une **valeur** à `suspended.stage` —
     * `"resolution_cost"` (383.3.a.3), le HUITIÈME arrêt et le quatrième qui suspend une
     * résolution. Un payload 1.36 se lit donc « *tout arrêt est une résolution, un coût de base,
     * une cible, un coût optionnel, un mode, une prédiction ou une destination* », ce qui est la
     * lecture **EXACTE** et non un défaut : le compilateur refusait par son nom tout `cost_gated`
     * niché dans une résolution (`cost_gated`, 15 cartes au premier obstacle), donc aucun plateau
     * antérieur ne pouvait porter cet arrêt.
     *
     * **Une valeur de plus dans un champ existant monte la version comme une clef de plus** (ADR
     * 0023, 0027, 0029, 0033), et c'est la sixième fois que ce champ-là le fait.
     *
     * **Rien du coût n'est stocké**, la stance des 1.31 et 1.34 : il se **recompile** du `cardId` et
     * du rang de l'instruction, une compilation étant une fonction pure des choix figés (355.15).
     * Ce que le plateau porte est le seul morceau qu'aucun calcul ne retrouve — **que le moteur
     * doit s'arrêter**, et **lequel** des huit arrêts est ouvert.
     *
     * **La relecture LÈVE sur une valeur inconnue** (`SuspensionStage::from()`), comme aux 1.30,
     * 1.31 et 1.34 : un huitième arrêt ne doit pas se relire comme un septième — et celui-ci
     * partage sa question avec `OptionalCost` sans partager sa façon de se refermer
     * ({@see \App\Plugin\Riftbound\Game\Play\SuspensionStage} `#pourquoi-pas-optionalcost`),
     * donc le confondre retirerait une capacité au lieu de sauter un pas.
     *
     * La **1.38** (task-86 T1, 2026-09-06) ajoute `delayedAbilities` — **les capacités RETARDÉES en
     * attente** (391), avec leur compteur de pose. Un payload 1.37 se lit donc « *aucune capacité
     * retardée n'est en attente* », ce qui est la lecture **EXACTE** et non un défaut : le
     * compilateur refusait `delayed` par son nom (12 cartes au premier obstacle du corpus), donc
     * rien ne pouvait en inscrire une.
     *
     * **C'est le QUATRIÈME état porté parce que rien ne le redérive**, après `pendingTriggers`
     * (1.24), `activeEffects` (1.16) et `turnLedger` (1.35) — et celui dont le motif est le plus
     * net : une capacité retardée n'a **aucune source sur le Board**, le sort qui l'a créée ayant
     * fini de résoudre. Aucun balayage de plateau ne saurait dire qu'elle attend.
     *
     * **Ce n'est PAS une quatrième sorte d'`ActiveEffect`** (l'option B du ⚖️ n°1, refusée) : un
     * effet actif est une **couche** (479) posée sur un objet et lue dans une somme, celle-ci n'est
     * posée sur rien ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility} `#pas-un-activeeffect`).
     *
     * **Rien de l'effet n'est stocké**, la stance des 1.31, 1.34 et 1.37 : ce que porte l'entrée est
     * la **recette** — l'adresse du nœud et le rang du pas —, et l'effet se recompile, une
     * compilation étant une fonction pure de ces coordonnées et des choix figés (355.15).
     *
     * **La relecture LÈVE sur une valeur inconnue** ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedWindow}`::from()`,
     * {@see \App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier}`::from()`) : une fenêtre qu'un
     * moteur plus récent sait tenir ne doit pas se relire comme celle du tour, et un « *the second
     * time* » ne doit pas se relire comme un « *the next* ».
     *
     * La **1.39** (task-90 T2, 2026-09-07) ajoute la RECETTE d'une capacité retardée à un
     * `ChainItem` et à un `PendingTrigger` — `delayedCardId`, `delayedSection`,
     * `delayedAbilityIndex`, `delayedChoices`, `delayedStepIndex` —, et rend leur `instanceId`
     * **nullable**. Un payload 1.38 se lit donc « *tout item de la Chain a une source sur le
     * plateau* », ce qui est la lecture **EXACTE** : le compilateur refusait `delayed:trigger:*`
     * par son nom, donc aucune capacité retardée ne pouvait partir.
     *
     * **C'est la 393 qui l'impose, en toutes lettres** — « *Delayed Abilities are not associated
     * with Units or Gear … regardless of whether the source of the Delayed Ability is still on the
     * board or not* ». Le sort qui l'a créée a fini de résoudre et sa carte est au Trash : il n'y
     * a aucune instance à nommer, et un identifiant fabriqué aurait été une carte que rien ne
     * désigne.
     *
     * **La recette est RECOPIÉE et jamais citée** (⚖️ n°2 de la task-90, option A) : un renvoi vers
     * l'entrée de `delayedAbilities` aurait pointé un disparu, une entrée `first` quittant le
     * plateau dès qu'elle a servi. Rien de compilé n'est stocké pour autant — l'effet se rejoue
     * depuis l'adresse, la stance des 1.31, 1.34, 1.37 et 1.38.
     *
     * **La relecture LÈVE sur un item incohérent** ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem}
     * `#sans-source`) : une adresse sans rang, un rang sans adresse, ou une absence de source qui
     * ne serait pas une capacité retardée. Un item muet sur la Chain gèlerait la partie à la
     * première résolution, ce qui est pire qu'un plantage.
     *
     * **`DelayedWindow` gagne une valeur au même commit** — `until_next_main_phase` (391.2), la
     * seule fenêtre du corpus qui traverse un tour —, et une valeur de plus dans un champ relu par
     * `from()` fait monter la version comme une clef de plus (ADR 0023, 0027, 0029, 0033).
     *
     * La **1.40** (task-91 T1, 2026-09-07) ajoute **une valeur** à `activeEffects[].keyword` :
     * `deflect` (809), la sixième famille de `GrantableKeywords`
     * ({@see \App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword}). Un payload 1.39 se lit
     * donc « *aucun effet actif n'accorde `[Deflect]`* », ce qui est la lecture **EXACTE** : le
     * compilateur refusait `grant_keyword:deflect` par son nom, donc rien ne pouvait en poser un.
     *
     * **Une valeur de plus dans un champ existant fait monter la version comme une clef de plus**,
     * la doctrine de l'ADR 0033 (le `[Ganking]` accordé) mot pour mot : `ActiveEffect::fromArray()`
     * relit ce champ par `GrantableKeywords::from()`, qui **lève** sur un identifiant qu'aucune
     * famille ne connaît — un snapshot écrit par un moteur plus récent n'est jamais lu à moitié.
     *
     * ⚠️ **AUCUNE CARTE DU CORPUS N'EN POSE AUJOURD'HUI** (task-91, hors périmètre nommé) : les
     * onze porteuses accordent toutes `[Deflect]` par une passive RELUE (363, 824, 828), qui n'est
     * jamais stockée ({@see \App\Plugin\Riftbound\Game\Layers\ContinuousGrant}
     * `#derive-jamais-stocke`). La version monte quand même — « *une version dit ce qu'un payload
     * peut PORTER*, pas ce que le moteur en fait » —, et c'est l'inverse exact de l'ADR 0024 : ici
     * la relecture change de sens, là-bas un champ était posé sans écrivain.
     *
     * La **1.41** (task-94 T2, 2026-09-07) ajoute **une valeur** à `chain.items[].origin` :
     * `banishment` (428). Un payload 1.40 se lit donc « *aucune carte n'a été jouée depuis le
     * Bannissement* », ce qui est la lecture **EXACTE** — le compilateur refusait tout `play` lié à
     * un `banish`, donc aucun item ne pouvait porter cette origine.
     *
     * C'est la stance de la 1.32 mot pour mot, quand `origin` avait gagné `trash` (829.1.b) : une
     * valeur de plus dans un champ relu par `ZoneId::from()`, qui **lève** sur un identifiant
     * inconnu. Ce qui change du Trash est **qui l'ouvre** — la 420.1.a n'ouvre le Bannissement à
     * personne (428.4.a), donc l'origine n'est atteignable que par le pas LIÉ d'un `banish` de la
     * même résolution ({@see \App\Plugin\Riftbound\Game\Play\LimitedPlay} `#la-quatrieme-origine`).
     *
     * ⚠️ **AUCUN SNAPSHOT NE PEUT LA PORTER À UN INSTANT OBSERVABLE**, et c'est nommé plutôt que
     * caché : les quatre cartes jouent un **PERMANENT**, qui résout dès sa finalisation (337.2),
     * donc l'item naît et meurt dans le même pas de résolution. La version monte quand même — « *une
     * version dit ce qu'un payload peut PORTER* » —, et ce qui la rendra visible est le sort joué en
     * résolution que le ⚖️ n°1 de la task-88 laisse dehors.
     *
     * La **1.42** (task-98 T1, 2026-09-07) donne une **CHARGE UTILE** à un fait : `EmittedEvent`
     * gagne `facts`, une table clefée par le vocabulaire fermé d'{@see
     * \App\Plugin\Riftbound\Game\Trigger\EventFact} (six clefs, chacune citant sa règle et son
     * type). Un payload 1.41 se lit donc « ***aucun fait ne porte de charge utile*** », ce qui est
     * la lecture **EXACTE** : le compilateur refusait `event_qualifier` et les deux comparaisons
     * d'événement (`resource_spent`, `excess_damage_assigned`) par leur nom, donc rien n'en lisait
     * une et rien n'en posait une.
     *
     * **Trois champs de plus la portent, et c'est le fait qu'ils ne sont PAS redérivables qui les
     * met là** : `PendingTrigger::$facts` et `ChainItem::$facts` (une condition d'effet se lit à la
     * RÉSOLUTION, 359.3.e, quand le fait ne se relit plus), `ChainItem::$energyPaid` (356.7/445.1 —
     * la 358.2 fait bouger le prix, donc le recalculer répondrait autre chose) et
     * `Showdown::$excessAssigned` (467.2.c.4 — deux pas de moteur séparent l'assignation du cri, et
     * le Combat Cleanup a retiré les dégâts entre les deux). Un seul saut de version pour les
     * quatre : c'est **une** capacité de payload, écrite d'un bout à l'autre du chemin.
     *
     * **La relecture LÈVE sur une clef inconnue** ({@see
     * \App\Plugin\Riftbound\Game\Trigger\EventFacts}), la stance de `SuspensionStage::from()` :
     * une septième clef écrite par un moteur plus récent ferait répondre `false` à une condition
     * que la carte remplit, sans erreur et sans trace.
     *
     * La **1.43** (task-100 T2, 2026-09-07) ajoute **deux valeurs** à `activeEffects[].permission` :
     * `chosen_by_enemy_spells` (757, `Twilight Shroud`) et `be_countered` (426.1, `Decree of
     * Rage`). Un payload 1.42 se lit donc « ***tout droit retiré par un effet est un Move*** », ce
     * qui est la lecture **EXACTE** et non un défaut : le compilateur refusait les six autres
     * `permissionId` par leur nom (`modifier:permission:{id}`), donc aucun plateau antérieur ne
     * pouvait en porter un autre.
     *
     * **Une valeur de plus dans un champ existant monte la version comme une clef de plus** (ADR
     * 0023, 0027, 0029, 0033), et c'est la première fois que ce champ-là le fait — il n'avait
     * qu'une valeur depuis la 1.36.
     *
     * **Ce qui les fait entrer ENSEMBLE est qu'aucune ne demande de machinerie** : leur lecteur
     * existe pour la passive qui dit la même chose ({@see
     * \App\Plugin\Riftbound\Game\Layers\RestrictedPermission} `#une-question-deux-sources`), et
     * `PermissionRestrictions::forbid()` pose **une** question pour les deux sources — le site qui
     * refuse une cible n'a pas à savoir laquelle a parlé.
     *
     * **La relecture LÈVE toujours sur une valeur inconnue** (`RestrictedPermission::from()`), la
     * stance de la 1.36 : un droit qu'un moteur plus récent sait retirer ne doit pas se relire
     * comme aucun droit retiré.
     *
     * La **1.44** (task-102 T1, 2026-09-08) ajoute une **valeur** à `suspended.stage` :
     * `activation_cost` (417.3), le NEUVIÈME arrêt et le second qui attend sur un item **Pending**
     * sans rien reprendre. Un payload 1.43 se lit donc « ***tout arrêt qui attend sur un item
     * Pending demande une carte de la MAIN, un objet du Board, un coût ou un mode*** » — c'est-à-
     * dire qu'aucun coût d'activation ne faisait DÉSIGNER dans un Trash, ce qui est la lecture
     * **EXACTE** : le compilateur refusait tout coût `recycle` par son nom
     * (`activated_cost:recycle`), donc aucun plateau antérieur ne pouvait en ouvrir un.
     *
     * **C'est la SIXIÈME fois que ce champ fait monter la version** (1.23, 1.25, 1.27, 1.30, 1.31,
     * 1.34, 1.37 — sept, avec celle-ci huit), et la raison est toujours la même : `SuspensionStage::
     * from()` **LÈVE** sur une valeur inconnue, donc un arrêt qu'un moteur plus récent sait poser ne
     * se relit jamais comme un autre arrêt. C'est ce qui rend une lecture ancienne EXACTE plutôt que
     * partielle.
     *
     * **Rien du coût n'est stocké**, la stance des 1.31, 1.34 et 1.37 : ce que l'arrêt porte est le
     * siège, le rang (0, la 404.1.a n'en décrivant qu'un) et combien de désignations restent dues.
     * La **population** du Trash se recompile de l'artefact à chaque question ({@see
     * \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice} `#la-contrainte-se-recompile`).
     *
     * **Aucune autre clef ne bouge, et c'est ce qui distingue cette montée des voisines** : les
     * deux autres coûts non standard de la task-102 — le `disempower` (443) et le `[A]` d'un coût
     * d'activation (135.2.e.5) — ne posent aucune question et ne laissent aucune trace dans un
     * payload. Un coût qui DEMANDE est le seul des trois qu'un snapshot doive porter.
     *
     * La **1.45** (task-104 T2, 2026-09-12) ajoute une **clef** à chaque joueur : `pockets[]`, les
     * parts du Rune Pool dont l'usage est BORNÉ (377.2.b, 430.1, 002). Un payload 1.44 se lit donc
     * « ***tout ce que le pool porte est librement dépensable*** » — ce qui est la lecture **EXACTE**
     * et non un défaut : le compilateur refusait les deux grammaires de la borne par leur nom
     * (`activated:use_restriction:purposes`, `add_resource:spend_restriction`), donc aucun plateau
     * antérieur ne pouvait porter une ressource fléchée.
     *
     * **La clef est ABSENTE quand il n'y a aucune poche**, la stance des `facts` de la 1.42 : un
     * snapshot d'une partie sans `[Add]` fléché reste byte pour byte celui d'un moteur 1.44.
     *
     * **La relecture LÈVE sur une borne inconnue** ({@see \App\Plugin\Riftbound\Game\Play\ResourcePurpose::fromArray()},
     * {@see \App\Plugin\Riftbound\Game\Play\PurposeWindow}), la stance de `RestrictedPermission::from()` :
     * une poche qu'un moteur plus récent sait borner ne doit jamais se relire comme une poche
     * libre — ce serait de l'Energy dépensable que la carte interdit, c'est-à-dire PLUS que la carte.
     *
     * **Ce n'est PAS une seconde zone** : la 166.1 ne donne qu'un Rune Pool par joueur, et la 316.3
     * (« *Each player's Rune Pool empties* ») vide les poches avec le reste sans une règle de plus.
     *
     * La **1.46** (task-111 T1, 2026-09-14) ajoute **deux valeurs** à deux vocabulaires fermés que
     * ce payload sérialise, et les deux disent la même mécanique : `[Legion]` (812).
     *
     * - `turnLedger[].event` gagne **`card_finalized`** (329.3) — le fait que la 812.1.c compte,
     *   crié par le seul site du moteur où une carte cesse d'être Pending. Il ne pouvait pas être
     *   `card_played`, qui part à la **RÉSOLUTION** (420.4.a) : un sort **contré** (426) est
     *   finalisé sans résoudre et compte pourtant ({@see \App\Plugin\Riftbound\Game\Trigger\GameEvent::CardFinalized}
     *   `#finalisee-nest-pas-resolue`) ;
     * - `chain.items[].sourceKeyword` et son jumeau `pendingTriggers[].keyword` gagnent **`legion`**
     *   (812.3, « *may be checked or referenced by other Game Effects* »), ce que `hunt` et `vision`
     *   disent déjà de leurs items.
     *
     * Un payload 1.45 se lit donc « ***aucune carte de ce tour n'a été notée Finalized, et aucune
     * déclenchée n'est née d'un `[Legion]`*** », ce qui est la lecture **EXACTE** : le compilateur
     * refusait les huit `[Legion]` déclenchés par la sorte de leur nœud (`unsupported_ability:
     * static:triggered`), donc aucun plateau antérieur ne pouvait en porter un — et le fait
     * n'existait nulle part.
     *
     * **Une valeur de plus dans un champ existant monte la version comme une clef de plus**
     * (ADR 0023), et la raison est celle des huit montées de `suspended.stage` : `GameEvent::from()`
     * et `TriggeredKeyword::from()` **LÈVENT** tous deux sur un identifiant inconnu, donc un
     * registre ou un item qu'un moteur plus récent sait écrire ne se relit jamais à moitié.
     *
     * **Une seule montée pour les deux**, et c'est le contrat d'une version : elle dit ce qu'un
     * payload peut PORTER, et ces deux valeurs arrivent par le même commit pour la même règle — les
     * séparer aurait daté deux états qu'aucun snapshot ne distingue.
     *
     * **Rien de la CONDITION n'est stocké** : la 812.1.c se relit du registre à chaque détection,
     * comme l'XP d'un `[Level N]` et le statut d'un `[Empowered]`
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\LegionAbility} `#ou-la-condition-se-lit`).
     *
     * La **1.47** (task-112 T1, 2026-09-14) ajoute une **colonne** au Rune Pool de chaque joueur :
     * `powerPool.universal`, le Power **UNIVERSEL** de la 163.2.b — « *Universal Power … may be
     * spent as Power of any Domain* ». La poche fléchée de la 1.45 en porte la sienne dans le champ
     * `anyPower`, qui existait **sans producteur** depuis la task-104 et en a un.
     *
     * Un payload 1.46 se lit donc « ***aucun Power universel n'a jamais été ajouté*** », ce qui est
     * la lecture **EXACTE** et non un défaut : le compilateur refusait le nœud par son nom
     * (`add_resource:power_without_domain`) parce qu'aucun paiement ne savait dépenser cette
     * colonne, donc aucun plateau antérieur ne pouvait la porter et `anyPower` valait `0` partout.
     *
     * **Ce n'est PAS un domaine**, et c'est ce qui décide de la relecture : la 163.2.a en donne la
     * liste fermée et « n'importe lequel » n'en est pas un. `powerPool` est une table
     * `clef => nombre` dont {@see Player::fromArray()} ne **lève sur aucune clef** — il n'y a
     * jamais eu de vocabulaire fermé à franchir ici, à la différence de `ResourcePurpose::fromArray()`
     * (1.45) ou de `GameEvent::from()` (1.46). La version monte donc pour ce qu'un payload peut
     * PORTER et non pour ce qu'une relecture refuserait, ce qui est le contrat de l'ADR 0024 lu à
     * l'endroit.
     *
     * **La 316.3 la vide avec le reste** : `clearExpiringResources()` écrase `powerPool` en entier
     * et n'a pas une ligne de plus. Ce qui distingue cette colonne est la **DÉPENSE** — elle paie en
     * dernier, après le domaine demandé et après les poches applicables ({@see Player}
     * `#luniversel-en-dernier`, ⚖️ n°2 de la task-112) —, et rien de cet ordre n'est stocké : il se
     * relit du pool à chaque paiement.
     *
     * La **1.48** (task-123 T1, 2026-09-15) ajoute une **clef** à une `CardInstance` : `declared`,
     * les caractéristiques que la 440.2 fait porter à un objet CRÉÉ — « *Created objects have the
     * characteristics specified by the Game Effect that created them* ». Le corpus illustre
     * **quatorze** cartes token (187) et la 55 les appariait par leur nom ; cinq familles n'en ont
     * aucune — le Mech, le Sand Soldier, le Shadow Clone, la Tentacle, la Reflection —, donc leur
     * `cardId` est **synthétique** (`token:mech:unit:3`) et aucune ligne de base ne saurait dire
     * combien de Might ni quels tags il porte.
     *
     * Un payload 1.47 se lit donc « ***aucun token sans carte de corpus n'a jamais été créé*** », ce
     * qui est la lecture **EXACTE** et non un défaut : le compilateur refusait ces cinq familles par
     * leur nom (`create_token:no_corpus_card:{nom}`), donc aucun plateau antérieur ne pouvait en
     * porter un.
     *
     * **La clef est ABSENTE** pour les quatorze tokens que le corpus décrit et pour toute carte, la
     * stance des `facts` (1.42) et des `pockets` (1.45) : un snapshot d'une partie sans token
     * synthétique reste byte pour byte celui d'un moteur 1.47.
     *
     * **La relecture LÈVE quand la clef manque sous un `cardId` synthétique**
     * ({@see CardInstance} `#un-token-muet-leve`) — la stance de `ResourcePurpose::fromArray()` : un
     * objet qu'un moteur plus récent sait décrire ne doit jamais se relire comme un objet sans
     * Might, c'est-à-dire une unité que la 323.4 ne tuerait jamais et qu'une passive ne compterait
     * pas. Le constructeur refuse l'inverse — un `declared` sur une carte de corpus serait deux
     * sources pour une même caractéristique.
     *
     * **Trois champs et pas quatre** : le DOMAINE reste dehors, la 185.2.b faisant d'un token un
     * objet *domainless* et les 100 descripteurs du corpus écrivant `[]`
     * ({@see DeclaredTokenCharacteristics} `#trois-et-pas-quatre`).
     *
     * La **1.49** (task-124 T1, 2026-09-15, [ADR 0070](../../../../docs/adr/0070-schema-1-49-la-pile-de-continuations.md))
     * remplace la clef `suspended` — un enregistrement PLAT, un seul rang — par `continuations`,
     * une **PILE** de frames ({@see \App\Plugin\Riftbound\Game\Play\Continuations}). Ce n'est
     * pas un champ de plus mais un champ qui change de FORME, et c'est la seule fois de cette
     * table.
     *
     * Un payload 1.48 se lit donc « ***une pile d'UNE frame*** », ce qui est la lecture **EXACTE**
     * et non un défaut : `suspendResolution()` refusait alors la seconde plutôt que de l'empiler
     * (340.1, 321), et le seul chemin qui en demanderait deux — un SORT joué en résolution (420.3),
     * qui « *lingers* » (359.3) — était refusé à la compilation sous `play:spell`. Aucun plateau
     * antérieur ne peut donc porter plus d'une frame.
     *
     * **Une frame porte sa SORTE** (`kind`, vocabulaire fermé dont la relecture LÈVE) et, pour une
     * résolution PARQUÉE, la clef `awaitsChainItem` — l'item dont elle attend la sortie de Chain.
     * Cette dernière est **ABSENTE** partout ailleurs, la stance des `facts` (1.42) et des
     * `pockets` (1.45).
     *
     * **La clef `continuations` est TOUJOURS présente**, `[]` compris, là où `suspended` était
     * `null` : une liste vide dit « rien ne s'est interrompu », qui est une réponse.
     *
     * La **1.50** (task-134 T1, 2026-09-16, [ADR 0071](../../../../docs/adr/0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md))
     * ajoute une **clef** à une `CardInstance` : `hiddenAtTurn`, le numéro de tour où la 422.1 l'a
     * posée face cachée à un Battlefield. La 811.1.b ouvre le jeu « *beginning on the next turn* »,
     * c'est-à-dire une comparaison entre le tour courant et celui de l'arrivée — et ce second
     * nombre n'est écrit nulle part : le registre du tour (1.35) ne porte qu'UN tour et se vide à
     * chaque changement, donc une carte cachée depuis trois tours n'y laisse aucune trace.
     *
     * Un payload 1.49 se lit donc « ***aucune carte n'est face cachée, et rien ne pouvait l'y
     * mettre*** », ce qui est la lecture **EXACTE** et non un défaut : `Battlefield::$facedownZone`
     * existait et se sérialisait depuis la task-06, mais le seul appelant de son `add()` était sa
     * **propre relecture** — la Game Action Hide (422) n'était pas écrite.
     *
     * **La clef est ABSENTE** partout ailleurs, la stance de `declared` (1.48), des `facts` (1.42)
     * et des `pockets` (1.45) : un snapshot d'une partie où personne n'a caché reste byte pour byte
     * celui d'un moteur 1.49.
     *
     * **La relecture LÈVE quand la clef manque sous une carte d'une Facedown Zone**
     * ({@see CardInstance} `#une-carte-cachee-muette-leve`) — la stance de
     * `ResourcePurpose::fromArray()` : une carte face cachée sans tour d'arrivée est une carte dont
     * la 811.1.b ne saurait jamais dire si elle est jouable, en silence.
     *
     * **Ce qui NE monte PAS avec elle est le `[Reaction]` de la 811.6** : « *the turn after it is
     * hidden* » se dérive de ce tour même, lu par `RiftboundEffectCompiler::wouldHaveReaction()`
     * (task-225). Un champ de plus en ferait une seconde vérité sur un fait que ce tour porte déjà.
     *
     * La **1.51** (task-135 T1, 2026-09-16, [ADR 0072](../../../../docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md))
     * ajoute une **valeur** à un champ existant : `chain.items[].origin` gagne `facedown_zone`
     * (811.1.b, « *you may play this, ignoring its base cost* »), CINQUIÈME origine après la main,
     * la Champion Zone (420.1.a), le Trash (1.32) et le Bannissement (1.41).
     *
     * Un payload 1.50 se lit donc « ***aucune carte n'a été jouée depuis la face cachée*** », ce
     * qui est la lecture **EXACTE** et non un défaut : la 134 a écrit le Hide et **rien** ne jouait
     * depuis la zone — `PlayCard::fromOrigin()` ne l'ouvrait à personne et
     * `RiftboundPlayableCards` ne la balayait pas.
     *
     * **Une valeur de plus dans un champ existant monte la version comme une clef de plus**
     * (ADR 0023, 0027, 0029, 0033, 0060), et `ZoneId::from()` **LÈVE** sur un identifiant inconnu :
     * un item écrit par un moteur plus récent ne se relit jamais à moitié.
     *
     * **Rien d'autre ne se stocke** : le `[Reaction]` de la 811.6 se dérive de la zone (811.6.a le
     * rend privé), les cibles bornées au Battlefield (811.1.d.2) se relisent de l'item — son
     * origine plus sa Location (355.15) —, et l'origine que le **fait** `card_played` transporte
     * jusqu'au détecteur n'est **pas sérialisée** ({@see \App\Plugin\Riftbound\Game\Trigger\EmittedEvent}
     * `#lorigine-ne-se-stocke-pas`).
     *
     * La **1.52** (task-138 T1, 2026-09-16, [ADR 0073](../../../../docs/adr/0073-schema-1-52-lidentite-du-fait.md))
     * ajoute l'**IDENTITÉ** du fait qui a fait partir une capacité : `PendingTrigger` et
     * `ChainItem` gagnent `eventSeat` (412.1 — le siège qui a accompli l'action) et
     * `eventInstanceId` (383.4.a — l'objet auquel elle est arrivée), `DelayedAbility` gagne
     * `targetInstanceId` (359.3.e.14 — l'objet que son effet VISE, distinct de ce que son
     * déclencheur SURVEILLE).
     *
     * Un payload 1.51 se lit donc « ***aucun item ne porte l'identité de son fait*** », ce qui est
     * la lecture **EXACTE** et non un défaut : aucune capacité ne la lisait — les quatre
     * Battlefields de la 137 étaient refusés sous `role:any_player`, les trois « *… to ready it* »
     * sous `ready:determiner:self`, et `Hostile Takeover` sous
     * `delayed:applied:lose_control:binding:outer`.
     *
     * **Les trois clefs sont ABSENTES quand rien ne les pose**, jamais `null` servi — la stance de
     * `facts` (1.42) —, et la relecture **LÈVE** sur un `eventInstanceId` qui ne désigne rien.
     * Ce qu'elle contrôle est la **FORME** et non l'appartenance au plateau : un objet nommé par un
     * fait peut légitimement l'avoir quitté entre le fait et la résolution (359.3.e.14.a), donc un
     * contrôle d'appartenance ferait lever sur un état légal
     * ({@see \App\Plugin\Riftbound\Game\Trigger\EventIdentity} `#ce-que-la-leve-controle`).
     *
     * **Ce qui NE monte PAS avec elle** : `EventFacts` ne gagne aucune clef — son vocabulaire
     * fermé porte des NOMBRES mesurés, et « qui » et « quoi » sont les deux coordonnées du fait
     * lui-même, pas des mesures. Rien de la CIBLE ni du COÛT n'est stocké non plus : les deux se
     * recompilent, la stance des 1.31, 1.34 et 1.37.
     *
     * La **1.53** (task-143, 2026-09-22, [ADR 0075](../../../../docs/adr/0075-schema-1-53-le-cout-additionnel-declare.md))
     * ajoute **`additional_cost_paid`** au vocabulaire fermé de la charge utile (356.4.f.1) : la
     * DÉCISION de payer un coût additionnel optionnel, portée par le fait `card_played` jusqu'à la
     * capacité qui la lit.
     *
     * Un payload 1.52 se lit donc « ***aucun fait ne dit si un coût additionnel a été payé*** », ce
     * qui est la lecture **EXACTE** et non un défaut : le compilateur refusait les 36 nœuds de la
     * 356.2 sans mot-clef (`additional_cost:{obligation}:{coût}`), donc aucune carte ne pouvait en
     * déclarer un — et les onze `conditional:named:paid_additional_cost` du corpus étaient refusés
     * par leur nom.
     *
     * **C'est un BOOLÉEN et jamais un montant**, et la règle l'écrit : « *It doesn't matter how
     * much the player actually paid* » (356.4.f.1). La clef est **ABSENTE** quand la carte n'écrit
     * aucun coût additionnel optionnel, et `false` quand le contrôleur l'a décliné — deux réponses
     * distinctes, la stance de `facts` depuis la 1.42.
     *
     * **La relecture LÈVE** sur une clef inconnue comme sur une valeur du mauvais type
     * ({@see \App\Plugin\Riftbound\Game\Trigger\EventFact::accepts()}) : un `bool` n'est pas
     * accepté là où un entier est attendu, et réciproquement.
     *
     * **Ce qui NE monte PAS avec elle** : la DÉCLARATION elle-même vit dans `ChainItem::$choices`,
     * opaque par contrat depuis la task-82, et le COÛT ne se stocke nulle part — il se recompile
     * ({@see \App\Plugin\Riftbound\Game\Play\CardAdditionalCost}).
     *
     * La **1.54** (task-145, 2026-09-23, [ADR 0077](../../../../docs/adr/0077-schema-1-54-un-droit-retire-a-un-joueur.md))
     * donne au JOUEUR la liste des droits qu'un effet lui retire pour le tour — `Player::$restrictions`,
     * vocabulaire fermé {@see PlayerRestriction} (`play_cards`, `play_spells`, 054.1), vidée à la
     * 317.2.c avec les autres effets « *this turn* ».
     *
     * Un payload 1.53 se lit donc « ***aucun joueur n'est interdit de rien*** », ce qui est la
     * lecture **EXACTE** et non un défaut : le compilateur refusait `modifier:permission:play_cards`
     * et `modifier:permission:play_spells` par leur nom, parce qu'un `ActiveEffect` vit sur un OBJET
     * (1.36) et que rien ne portait un droit retiré à un joueur.
     *
     * **La clef est ABSENTE quand la liste est vide**, et la relecture **LÈVE** sur un droit ou une
     * durée inconnus. **Ce qui NE monte PAS avec elle** : `activate_this_ability` (un droit retiré sur
     * UNE capacité, un troisième porteur) garde son refus par son nom.
     *
     * La **1.55** (task-145, 2026-09-23, [ADR 0078](../../../../docs/adr/0078-schema-1-55-la-repartition-dun-split.md))
     * donne à `suspended.stage` une DIXIÈME valeur, **`split`** (355.14.e) : la répartition des
     * dégâts d'un split entre les cibles que la finalisation a figées (355.14.b), une question de
     * RÉSOLUTION. `remaining` y compte le MONTANT restant à répartir, et les parts déjà données
     * vivent dans `ChainItem::$choices` (`split:{rang}:{instance}`), opaque par contrat.
     *
     * Un payload 1.54 se lit donc « ***aucune répartition n'est en cours*** », ce qui est la lecture
     * **EXACTE** et non un défaut : le compilateur refusait `deal_damage:determiner:any` (le « *any
     * number* » d'un split), donc aucune carte ne pouvait en ouvrir une. La relecture **LÈVE** sur
     * une valeur inconnue (`SuspensionStage::from()`), comme aux 1.30, 1.31, 1.34, 1.37 et 1.44.
     *
     * La **1.56** (task-147, 2026-09-23, [ADR 0079](../../../../docs/adr/0079-schema-1-56-la-cible-dune-capacite-retardee.md))
     * rend `continuations[].instanceId` **nullable pour un seul arrêt** : la CIBLE (355.5.b) d'une
     * capacité RETARDÉE, qui n'a aucune source sur le Board (393) et se retrouve par sa recette
     * (schéma 1.39). Un payload 1.55 se lit donc « ***toute frame nomme son item*** », ce qui est la
     * lecture **EXACTE** : `openTriggeredTarget()` levait sur un item sans source, donc aucun
     * moteur 1.55 n'a écrit de frame sans instance. La relecture **LÈVE** sur un `null` posé sur un
     * autre arrêt, ou devant un item Pending qui a une source.
     *
     * La **1.57** (task-148, 2026-09-23, [ADR 0080](../../../../docs/adr/0080-schema-1-57-letat-lu-au-moment-du-fait.md))
     * ajoute **`stunned`** au vocabulaire fermé de la charge utile (424.1.a, 359.3.e.13) : l'état
     * Stunned d'un objet TUÉ, noté par le Kill AVANT que `moveTo()` ne le fasse tomber (124.1), et
     * relu par le look-back d'un « *When you kill a stunned enemy unit* » (`Solari Shrine`).
     *
     * Un payload 1.56 se lit donc « ***aucune mort n'a été notée Stunned*** », ce qui est la
     * lecture **EXACTE** : le compilateur refusait `filter.namedConditions:is_stunned:looks_back`,
     * donc aucune capacité ne lisait cet état après coup. La clef est **ABSENTE** quand l'objet
     * n'était pas Stunned, et la relecture **LÈVE** sur une valeur qui n'est pas un booléen
     * ({@see \App\Plugin\Riftbound\Game\Trigger\EventFact::accepts()}).
     *
     * La **1.58** (task-148, 2026-09-23, [ADR 0081](../../../../docs/adr/0081-schema-1-58-plusieurs-buffs.md))
     * fait de la clef `buffed` (un booléen) la clef **`buffs`** (un entier) — la seconde ligne de
     * cette table, après la 1.49, où une clef change de FORME plutôt que d'exister : la 427.1.b.2
     * permet de porter plusieurs compteurs (`Lee Sin, Ascetic`, « *I can have any number of
     * buffs* »), et un booléen ne saurait pas en distinguer un de N.
     *
     * Un payload 1.57 se lit donc **exactement** : `buffed: true` vaut UN compteur, `false` ou une
     * clef absente zéro — la 702.3 bornait le compte à un et rien n'accordait la permission. La
     * relecture **LÈVE** sur un `buffs` qui n'est pas un entier positif
     * ({@see CardInstance} `#un-compteur`).
     *
     * La **1.59** (task-149, 2026-09-23, [ADR 0082](../../../../docs/adr/0082-schema-1-59-la-couche-trait.md))
     * ajoute la couche **Trait** (479.2) aux effets actifs : `activeEffects[].layer` gagne `trait`
     * et `.operation` gagne `set_trait` — une Might POSÉE à un nombre (479.2.a), appliquée avant
     * les couches 2 et 3, la dernière posée gagnant (`LayersResolver` `#la-couche-trait`). C'est la
     * QUATRIÈME sorte d'`ActiveEffect` après l'arithmétique, le mot-clef accordé (1.18) et la
     * permission retirée (1.36).
     *
     * Un payload 1.58 se lit donc « ***aucune Might n'est posée*** », ce qui est la lecture
     * **EXACTE** : le compilateur refusait `modifier:layer:trait`, donc rien ne pouvait en poser.
     * La relecture **LÈVE** sur une couche ou une opération inconnue (`EffectLayer::from()`,
     * `ModifierOperation::from()`).
     *
     * La **1.60** (task-149, 2026-09-23, [ADR 0083](../../../../docs/adr/0083-schema-1-60-les-capacites-empruntees.md))
     * ajoute **`borrowedCardId`** aux items de la Chain (479.3) : la carte dont le TEXTE est joué
     * quand la source l'EMPRUNTE — « *I have all [Exhaust] abilities of all friendly legends,
     * units, and gear* » (`Heimerdinger, Inventor`). L'item a Heimerdinger pour source (il
     * s'épuise, « *me* » le désigne) et l'autre carte pour texte ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem}
     * `#la-capacite-empruntee`).
     *
     * Un payload 1.59 se lit donc « ***aucune capacité n'est empruntée*** », ce qui est la lecture
     * **EXACTE** : le compilateur refusait `static:operation:grant_ability_pool`. La clef est
     * **ABSENTE** quand le texte est celui de la source, et la relecture **LÈVE** sur une valeur
     * qui n'est pas un identifiant de carte.
     *
     * La **1.61** (task-150, 2026-09-24, [ADR 0084](../../../../docs/adr/0084-schema-1-61-la-file-des-tours.md))
     * ajoute **`turnQueue`** (735-738) : la file des tours à venir quand un tour supplémentaire l'a
     * déformée — « *Take a turn after this one* » (`Time Warp`). Vide, elle est la boucle de la 736 et
     * `advanceToNextTurn()` alterne ; non vide, elle porte les sièges des tours insérés puis du tour
     * régulier qu'ils repoussent (`#la-file-des-tours`).
     *
     * Un payload 1.60 se lit donc « ***aucun tour n'a été inséré*** », ce qui est la lecture
     * **EXACTE** : le compilateur refusait `take_additional_turn`. La relecture **LÈVE** sur une
     * entrée qui n'est pas un siège de la partie.
     *
     * La **1.62** (task-151, 2026-09-24, [ADR 0093](../../../../docs/adr/0093-schema-1-62-le-prevent-value.md))
     * ajoute la valeur **`prevent`** à `activeEffects[].operation` (438.2-437.3) : un Prevent Value
     * suivi sur une unité, décrémenté par les dégâts qu'il absorbe et retiré à zéro — « *Prevent the
     * next 7 damage that would be dealt to it this turn* » (`Ki Barrier`). Un payload 1.61 se lit
     * donc « ***aucun dégât n'est prévenu*** », ce qui est la lecture **EXACTE** : le compilateur
     * refusait `prevent_damage`. La relecture **LÈVE** sur une opération inconnue
     * (`ModifierOperation::from()`).
     *
     * La **1.63** (task-154, 2026-09-24, [ADR 0094](../../../../docs/adr/0094-schema-1-63-dou-part-un-move-et-les-modes-deja-choisis.md))
     * ajoute la clef **`moved_from`** aux `facts` d'un `move_completed` du registre du tour (421.1 :
     * la Location QUITTÉE, `EventFact` `#dou-part-le-move`), **`turnLedger.chosenModes`** (355.3 :
     * les modes qu'une capacité a déjà pris ce tour, `TurnLedger` `#les-modes-deja-choisis`) et la
     * valeur **`each_seat_choice`** à `suspendedResolution.stage` (412.1 / 355.10.e : chaque siège
     * désigne un objet qu'il contrôle, `SuspensionStage` `#chaque-siege-choisit`). Un payload 1.62
     * se lit donc « ***aucun Move ne dit d'où il part, aucun mode n'a été retenu, aucun siège ne
     * désigne pour tous*** », ce qui est la lecture **EXACTE** : le compilateur refusait
     * `direction:from`, `choice:restriction:unrecorded` et `kill.source`. La relecture **LÈVE** sur
     * une Location mal formée (`EventFact::accepts()`), un mode retenu qui n'est pas un rang
     * (`TurnLedger::fromArray()`) et un arrêt inconnu (`SuspensionStage::from()`).
     *
     * La **1.64** (task-156, 2026-09-24, [ADR 0095](../../../../docs/adr/0095-schema-1-64-les-objets-tues-pour-payer.md))
     * ajoute les clefs **`additional_kill:{rang}`** aux `choices` d'un item de la Chain (356.4.f) :
     * les objets qu'un coût additionnel « *kill any number of friendly units* » a tués, que le Total
     * Cost compte pour « *Reduce my cost by [Order] for each killed this way* » (`Commander Ledros`,
     * `ChainItem` `#tues-pour-payer`). Un payload 1.63 se lit donc « ***aucun objet n'a été tué pour
     * payer*** », ce qui est la lecture **EXACTE** : le compilateur refusait
     * `additional_cost:optional:kill:cost_modifier`. La relecture **LÈVE** sur une valeur qui ne nomme
     * pas une instance (`ChainItem::fromArray()`). Elle ajoute AUSSI la valeur **`trash_choice`** à
     * `suspendedResolution.stage` (417.6 : « *recycle 3 from your trash* », le contrôleur désigne en
     * résolution, `SuspensionStage` `#dans-son-trash`) : un payload 1.63 se lit « ***aucun Trash
     * n'est demandé*** », lecture exacte — le compilateur refusait `recycle.fromZone`.
     *
     * La **1.65** (task-157, 2026-09-24, [ADR 0096](../../../../docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md))
     * ajoute la clef **`buffed`** aux `facts` d'un `permanent_killed` du registre du tour (705 /
     * 359.3.f.3 : l'unité tuée portait un Buff, noté AVANT que sa sortie ne le fasse tomber,
     * `EventFact` `#buffed`). Un payload 1.64 se lit donc « ***aucune unité tuée n'était Buffed*** »,
     * ce qui est la lecture **EXACTE** : le compilateur refusait
     * `filter.namedConditions:is_buffed:looks_back`, donc rien ne lisait ni n'écrivait la clef. La
     * relecture **LÈVE** sur une valeur qui n'est pas un booléen (`EventFact::accepts()`). Elle
     * ajoute AUSSI la valeur **`deal_damage`** à `turnLedger[].event` (418 : une unité subit des
     * dégâts, `GameEvent` `#des-degats-infliges`) : un payload 1.64 se lit « ***aucune unité n'a
     * subi de dégâts ce tour*** » — lecture exacte au sens du registre, qu'aucun lecteur ne
     * consultait pour ce fait (`delayed:trigger:deal_damage` était refusé), et la relecture LÈVE sur
     * un événement inconnu (`GameEvent::from()`).
     *
     * La **1.66** (task-159, 2026-09-25, [ADR 0097](../../../../docs/adr/0097-schema-1-66-ce-combat-le-chosen-champion-et-le-lieu-dun-choix.md))
     * ajoute trois valeurs qu'un payload peut PORTER : la durée **`this_combat`** d'un `ActiveEffect`
     * (468.7.c, `Fortified Position` — `EffectDuration` `#this-combat`, retirée à la fin du Combat),
     * la clef **`chosenChampion`** d'une carte (103.3.a.3, `Hallowed Tomb` — `CardInstance`
     * `#chosen-champion`, posée au montage) et la clef **`chosen_at`** des `facts` d'un `chosen` du
     * registre du tour (355.8 / 383.1, `The Dreaming Tree` — `EventFact` `#le-lieu-du-choix`). Un
     * payload 1.65 se lit « ***aucun effet ne dure le temps d'un Combat, aucune carte n'est le
     * Chosen Champion, aucun choix ne note son lieu*** » : les deux premières lectures sont EXACTES
     * (le compilateur refusait `modifier:duration:this_combat` et `is_chosen_champion`), la troisième
     * l'est au sens du registre (`ordinal:filtered_subject:location` était refusé). La relecture
     * **LÈVE** sur une durée inconnue (`EffectDuration::from()`), sur un `chosenChampion` qui n'est pas
     * `true` et sur un `chosen_at` qui n'est pas une Location (`EventFact::accepts()`).
     *
     * La **1.67** (task-160, 2026-09-25, [ADR 0098](../../../../docs/adr/0098-schema-1-67-le-remplacement-optionnel-et-les-buffs-depenses-pour-payer.md))
     * ajoute les clefs **`additional_spend_buff:{rang}`** aux `choices` d'un item de la Chain (356.4.f /
     * 702.2.b : les unités dont un buff a été dépensé pour payer « *spend any number of buffs as an
     * additional cost* », que le Total Cost compte pour « *Reduce my cost by [Body] for each buff you
     * spend* » — `Kraken Hunter`, `ChainItem` `#buffs-depenses-pour-payer`). Un payload 1.66 se lit
     * « ***aucun buff n'a été dépensé pour payer*** », ce qui est la lecture **EXACTE** : le
     * compilateur refusait `additional_cost:optional:spend_buff:cost_modifier`. La relecture **LÈVE**
     * sur une valeur qui ne nomme pas une instance (`ChainItem::fromArray()`). Elle ajoute AUSSI la clef
     * **`replacementChoices`** (371.2.a : la question qu'un Replacement OPTIONNEL pose à son
     * contrôleur au moment de l'événement, les décisions du pas rejoué et le geste à rejouer —
     * `The Boss`, `Unlicensed Armory`, `ReplacementChoices` `#rejouer-le-pas`). Un payload 1.66 se lit
     * « ***aucune question, aucune décision*** », lecture EXACTE : le compilateur refusait
     * `would_instead:die:optional`. La relecture **LÈVE** sur une forme inconnue
     * (`ReplacementChoices::fromArray()`).
     *
     * **1.68** (task-162, ADR 0099) — un item de la Chain gagne `reflexiveBranch` (388 / 389.1 : la
     * BRANCHE d'un Reflexive Trigger qu'il exécute, `Twisted Fate, Gambler` — `ChainItem`
     * `#la-branche-reflexe`), ABSENTE sur tout autre item. Un payload 1.67 se lit « ***aucun item
     * n'est une branche réflexe*** », lecture **EXACTE** : le compilateur refusait
     * `reveal.target:zone:rune_deck`. La relecture **LÈVE** sur une valeur qui n'est pas un rang. Elle
     * ajoute AUSSI `playedBy` (191.3 / 420.4.a : le siège qui a JOUÉ un sort dont le contrôle a changé,
     * `Mystic Reversal` — `ChainItem` `#le-controleur-change`) et la `stage` `new_choices` (751) ; un
     * payload 1.67 se lit « ***aucun sort n'a changé de contrôleur, aucune résolution n'attend de
     * nouveaux choix*** », lecture EXACTE : le compilateur refusait `gain_control:on_chain`.
     *
     * **1.69** (task-165, ADR 0100) — la NOTE de la 808.1.d.3 (`DepartureNote` `#une-note-deux-departs`) :
     * la charge utile d'un `permanent_killed` gagne `might` (710, la Might courante de l'unité) et
     * `alone` (740.2.a), et un item de la Chain les clefs `noted_might:{rang}` (la Might de l'unité
     * qu'un coût payé en résolution a fait partir — `ChainItem` `#la-might-notee`). Un payload 1.68 se
     * lit « ***rien n'a été noté*** », lecture **EXACTE** : le compilateur refusait `conditional:look_back`
     * et `play:cost_reduction:stat_ref`. La relecture **LÈVE** sur une valeur du mauvais type. Elle
     * ajoute AUSSI `usedAbilities` au registre du tour (377.2.b : les capacités « *Use only once per
     * turn* » déjà utilisées, `Azir, Ascendant` — `TurnLedger` `#les-capacites-utilisees`), ABSENTE
     * quand aucune n'a servi ; un payload 1.68 se lit « ***rien d'utilisé*** », lecture EXACTE : le
     * compilateur refusait `activated:use_restriction:once_per_turn`.
     *
     * **1.70** (task-175, [ADR 0102](../../../../docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md)) —
     * ce que les règles partielles d'OGS et d'OGN font porter à un payload : deux `stage` de résolution,
     * `subset` (355.11.b, le sous-ensemble d'un groupe qui ne tient plus) et `rune_order` (417.5.a) ; les
     * clefs d'item `subset:{rang}` (les cibles d'origine), `rune_order:{rang}:{siège}` (les runes qui
     * attendent leur ordre) et `pool_rest:{rang}` (le reste d'un lot qui attend le sort joué) ; une
     * décision de `replacementChoices` qui est une CLEF de Replacement et non plus un booléen (372) ; le
     * fait `hidden_at` d'un `card_played` (811.1.d.2). Un payload 1.69 se lit « ***aucune de ces
     * questions n'est ouverte*** », lecture EXACTE : un groupe qui ne tenait plus était ignoré, les runes
     * rentraient dans l'ordre de la Base, un seul Replacement était offert, un sort d'un lot n'était pas
     * offert et la déclenchée d'un permanent caché n'était pas bornée. La relecture **LÈVE** sur une
     * valeur qui ne liste pas des instances, une décision qui n'est ni un booléen ni une chaîne, un
     * `hidden_at` qui n'est pas un Battlefield.
     *
     * **1.71** (task-177, [ADR 0104](../../../../docs/adr/0104-schema-1-71-ce-que-le-pas-a-montre.md)) —
     * ce qu'un PAS a montré et que l'état d'après ne garde pas : `shownThisStep`, la liste des cartes
     * révélées (425.1) et bannies (428, 108.6) pendant le pas qui a écrit ce payload
     * (`#ce-que-le-pas-a-montre`), ABSENTE quand il n'a rien montré ; et `additionalTurn`, le « * »
     * de la 738 sur le tour COURANT (`#le-tour-insere`), ABSENT sur un tour régulier. Un payload
     * 1.70 se lit « ***ce pas n'a rien montré, ce tour est régulier*** » : EXACT pour la première
     * clef (rien ne la lisait), INEXACT pour la seconde pendant un tour inséré — la seule lecture
     * inexacte de la table, et elle ne touche que l'écran (aucune règle ne lit le « * »). La relecture
     * **LÈVE** sur une sorte inconnue, un siège hors de la partie, une carte sans identifiant.
     *
     * **1.72** (task-168, [ADR 0106](../../../../docs/adr/0106-schema-1-72-le-power-depense-ce-tour.md)) —
     * `powerSpentThisTurn` sur un joueur (445.1, `Player` `#le-power-depense`) : le Power qu'il a retiré
     * de son Rune Pool depuis le début du tour, que « *If you've spent at least [A][A] this turn* »
     * (`Sivir, Mercenary`) lit ; ABSENT à zéro. Un payload 1.71 se lit « ***rien de dépensé ce tour*** »,
     * lecture EXACTE : le compilateur refusait `resource_spent:power`. La relecture **LÈVE** sur une
     * valeur qui n'est pas un entier positif.
     *
     * **1.73** (task-169, [ADR 0107](../../../../docs/adr/0107-schema-1-73-le-controle-borne-par-la-source-et-la-capacite-accordee.md)) —
     * deux formes d'effet actif : `gain_control` / `while_source_on_board` (479.2.a, 391.5.b, `Akshan,
     * Mischievous`), `amount` portant le siège qui contrôlait avant, rendu quand la source quitte le
     * Board ; `grant_ability` (479.3.a, `Relentless Pursuit`), adressée par `grantedCardId` et
     * `grantedIndex`, ABSENTES ailleurs. La section `granted` sur un item et un déclenchement en attente,
     * avec `borrowedCardId` sur ce dernier. Un payload 1.72 se lit « ***aucun contrôle borné, aucune
     * capacité accordée*** », lecture EXACTE : le compilateur refusait `move:to:base:owner:controller` et
     * `modifier:operation:grant_ability`. La relecture **LÈVE** sur une opération, une durée ou une section
     * inconnues.
     *
     * **1.74** (task-170, [ADR 0108](../../../../docs/adr/0108-schema-1-74-banni-avec-et-la-capacite-d-une-unite.md)) —
     * `banishedBy` sur une carte du Bannissement (428.3 / 396 / 398, `CardInstance` `#banni-par` : l'objet
     * dont l'instruction l'a bannie, « *banished with this* », `The Zero Drive`), ABSENT sinon ; le fait
     * `cause_unit` d'un `chosen` (355.6, `EventFact` `#la-capacite-dune-unite` : la capacité qui a choisi
     * est celle d'une unité, `Prodigal Explorer`), ABSENT sinon ; les clefs d'item `created:{rang}:{n}`
     * (440, les N objets qu'un rang a créés, `Arise!`), `banished_played:{rang}:{instance}` et
     * `banished_playing:{rang}` (420.3, la carte bannie qu'un rang joue). Un payload 1.73 se lit
     * « ***rien n'a été banni avec un objet, aucun choix par la capacité d'une unité, un objet créé par
     * rang*** », lecture EXACTE : le compilateur refusait `activated_cost:banish`,
     * `activated:use_restriction:event_occurred` et `repeat:times:for_each`. La relecture **LÈVE** sur
     * un `banishedBy` qui n'est pas un identifiant, un `cause_unit` qui n'est pas un booléen.
     *
     * **1.75** (task-171, [ADR 0109](../../../../docs/adr/0109-schema-1-75-la-capacite-activee-utilisee-et-le-oui-de-chaque-siege.md)) —
     * `turnLedger[].event` gagne `ability_activated` (377.2.a, crié à la résolution d'une capacité
     * activée posée sur la Chain, `Prize of Progress`) avec le fait `of_gear` (sa source est un gear),
     * ABSENT sinon ; les clefs d'item `eachseat:{rang}:{siège}` (383.3.a.3 / 412.1, le oui ou le non
     * d'un siège, `Card Sharp`). Un payload 1.74 se lit « ***aucune capacité activée n'a résolu, aucun
     * siège n'a répondu*** », lecture EXACTE : le compilateur refusait `unemitted_event:ability_activated`
     * et `each_player_optional`. La relecture **LÈVE** sur un événement inconnu et sur un `of_gear` qui
     * n'est pas un booléen.
     *
     * **1.76** (task-179, [ADR 0110](../../../../docs/adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md)) —
     * `replacedBy` sur une carte du Bannissement (439.5.a, `CardInstance` `#remplace-par` : le jeton qui
     * l'a remplacée, dont l'instance est celle du Game Object qu'elle était — 439.1.a, `Green Father`,
     * `Brush`), ABSENT sinon ; `chain.items[].alternateCost` gagne `legion` (366.1 / 812.1.c, une carte
     * jouée depuis le Trash pour le coût qu'une Legion Ability écrit, `Undying Legion`). Un payload 1.75
     * se lit « ***rien n'a été remplacé, aucune carte jouée pour un coût de Legion*** », lecture EXACTE :
     * le compilateur refusait `replace`, `optional:replace` et `static:optional:alternate_cost:legion`.
     * La relecture **LÈVE** sur un `replacedBy` qui n'est pas un identifiant et sur un coût alternatif
     * inconnu.
     *
     * **1.77** (task-180, [ADR 0111](../../../../docs/adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md)) —
     * `turnLedger[].phase` : la phase dans laquelle chaque fait du tour a été crié (315, `TurnLedger`
     * `#la-phase-dun-fait`, « *during your Beginning Phase* », `Shadow Watcher`), ABSENTE d'un fait relu
     * d'un état antérieur. Un payload 1.76 se lit « ***aucun fait n'a de phase notée*** », lecture EXACTE :
     * le compilateur refusait `event_occurred:phase`, donc aucun lecteur ne la demandait. La relecture
     * **LÈVE** sur une phase inconnue.
     *
     * **1.78** (task-189, [ADR 0112](../../../../docs/adr/0112-schema-1-78-le-regard-avant-de-reveler.md)) —
     * les clefs d'item `look:{rang}:{source}` (370.1.b / 370.2, `LookBeforeReveal` `#les-marques` : le regard
     * qu'un Replacement fait précéder une révélation depuis un deck, `looking` puis `kept` ou
     * `recycled:{instance}`, `Void Hatchling`) et `look:{rang}` (`revealed`). Un payload 1.77 se lit
     * « ***aucun regard n'a précédé une révélation*** », lecture EXACTE : le compilateur refusait
     * `replacement:reveal`. La relecture **LÈVE** sur une valeur qui n'est pas une chaîne.
     *
     * **1.79** (task-181, [ADR 0114](../../../../docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md)) —
     * le fait `at` (383.4.a, la Location de l'objet du fait au moment du fait, posé par le Stun : `Vex, Mocking`), les
     * clefs d'item `discarded:{rang}:{instance}` (423.1.a / 388.1.b, la carte défaussée qui choisit la branche d'un
     * Reflexive Trigger : `Hwei, Brooding Painter`) et la marque `copyOf` d'une instance (479.1, l'objet devenu la
     * copie d'un autre : `Keeper of Masks`). Un payload 1.78 se lit « ***aucun Stun n'a noté son lieu, aucune carte
     * défaussée n'a choisi de branche, aucun objet n'est une copie*** », lecture EXACTE : le compilateur refusait les
     * trois formes. La relecture **LÈVE** sur une valeur malformée.
     *
     * **1.80** (task-182, [ADR 0115](../../../../docs/adr/0115-schema-1-80-l-xp-gagnee-ce-tour.md)) — `players[].xpGainedThisTurn`
     * (730.1, l'XP GAGNÉE depuis le début du tour, `Player` `#lxp-gagnee` : `Wily Newtfish`). Un payload 1.79 se lit
     * « ***aucune XP gagnée ce tour*** », lecture EXACTE : le compilateur refusait `has_gained_xp_this_turn`. La relecture
     * **LÈVE** sur une valeur qui n'est pas un entier positif.
     *
     * **1.81** (task-184, [ADR 0116](../../../../docs/adr/0116-schema-1-81-un-battlefield-ajoute-en-partie.md)) —
     * `battlefields[]` peut porter PLUS de lieux que le Mode n'en place (487.4) : un Battlefield-jeton AJOUTÉ en
     * partie (187.9, `Baron Nashor`, `#un-lieu-ajoute`), en queue de liste et pour le reste de la partie. Un
     * payload 1.80 se lit « ***aucun lieu n'a été ajouté*** », lecture EXACTE : le compilateur refusait
     * `create_token:battlefield`. La relecture **LÈVE** sur un lieu au-delà du compte du Mode qui n'est pas un
     * jeton (170.2.b : les Battlefields d'origine sont établis au début de la partie).
     *
     * **1.82** (task-185, [ADR 0117](../../../../docs/adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md)) —
     * la clef d'item `additional_kill_location` (355.2.b / 822.3.a, la Location que l'objet tué pour payer
     * occupait à sa mort, `ChainItem` `#le-lieu-du-tue` : `Stalking Wolf`). Un payload 1.81 se lit « ***aucun
     * objet tué n'a laissé de Location*** », lecture EXACTE : le compilateur refusait
     * `additional_cost:mandatory:kill:action`. La relecture **LÈVE** sur une valeur qui n'est pas une chaîne.
     * Et `gainedTags` d'une instance (479.2.a, les tags que l'objet a gagnés, `CardInstance` `#les-tags-gagnes` :
     * `Ivern, Friend to All`). Un payload 1.81 se lit « ***aucun objet n'a gagné de tag*** », lecture EXACTE : le
     * compilateur refusait `choose_option:chosen_option:grant_tag`. La relecture **LÈVE** sur une valeur qui n'est
     * pas une liste d'identifiants. Et la fenêtre `while_target_banished` d'une entrée retardée (391.5.c.1, une
     * capacité LIÉE qui dure tant que son objet reste banni, `DelayedWindow` `#tant-quelle-reste-bannie` :
     * `Ashe, Focused`) — absente d'un payload 1.81, lecture EXACTE : le compilateur refusait `choose:filter:no_type`.
     *
     * **1.83** (task-187, [ADR 0119](../../../../docs/adr/0119-schema-1-83-le-lieu-d-un-jeu-et-le-lieu-d-un-retour.md)) —
     * le fait `at` d'un `card_played` de PERMANENT (359.3.f.1, la Location où il est joué, `PlayCard`
     * `#la-ou-le-permanent-est-joue` : `Valley of Idols`, `Star Spring`) et le fait `moved_from` d'un `returned`
     * (la Location que la carte renvoyée en main a quittée, `ReturnToHand` `#dou-part-le-retour` : `Ripper's Bay`).
     * Un payload 1.82 se lit « ***aucun jeu n'a noté son lieu, aucun retour n'a noté son départ*** », lecture
     * EXACTE : `Valley of Idols` comparait le carton du lieu à l'objet du fait et ne partait jamais, le compilateur
     * refusait `Star Spring` et `Ripper's Bay`. La relecture **LÈVE** sur une Location malformée (`EventFact`).
     *
     * **1.84** (task-191, [ADR 0120](../../../../docs/adr/0120-schema-1-84-la-liaison-de-pas.md)) — les clefs
     * d'item `paid_designation` (357.2 / 355.10.c, l'objet qu'un coût a désigné en se payant, `ChainItem`
     * `#lobjet-du-cout` : `Forgotten Signpost`, `Heedless Resurrection`) et `revealed:{rang}` (425.1, la carte
     * qu'un rang a révélée par cette résolution, `ChainItem` `#la-carte-revelee` : `Ivern, Nurturer`), lues par
     * la liaison de pas (`StepBinding`). Un payload 1.83 se lit « ***aucun coût n'a rien désigné, aucune carte
     * révélée notée*** », lecture EXACTE : le compilateur refusait les trois cartes. La relecture **LÈVE** sur une
     * valeur qui n'est pas un identifiant.
     *
     * **1.85** (task-193, [ADR 0121](../../../../docs/adr/0121-schema-1-85-la-provenance-des-degats-et-les-replacements.md)) —
     * la clef d'instance `damagedBy` (142.4.c, les sièges dont des dégâts sont marqués sur l'unité, `CardInstance`
     * `#marque-par` : `Elder Dragon`) et l'opération d'effet actif `double_damage` (369.1 / 370.1.b, un Replacement
     * de dégâts pour le tour, `ModifierOperation` `#double-damage` : `Lotus Trap`). Un payload 1.84 se lit
     * « ***personne n'a marqué ces dégâts, aucun dégât n'est doublé*** », lecture EXACTE : le compilateur refusait
     * les deux cartes, et aucune passive lue alors ne demandait la provenance. La relecture **LÈVE** sur une
     * provenance qui n'est pas une liste de sièges, et sur une opération inconnue (`ModifierOperation::from()`).
     *
     * **1.86** (task-195, [ADR 0123](../../../../docs/adr/0123-schema-1-86-la-remise-jusqua-son-usage.md)) — la
     * fenêtre de capacité retardée `until_consumed` (391.4, une remise sans borne de temps, consommée par la carte
     * qu'elle remise, `DelayedWindow` `#jusqua-son-usage` : `Astral Heron`). Un payload 1.85 se lit « ***aucune
     * remise n'attend son usage*** », lecture EXACTE : le compilateur refusait la carte (`delayed:scope:none`). La
     * relecture **LÈVE** sur une fenêtre inconnue (`DelayedWindow::from()`).
     *
     * **1.87** (task-198, [ADR 0124](../../../../docs/adr/0124-schema-1-87-un-flow-accorde-au-trash.md)) — le mot-clef
     * d'effet actif `flow` (829 / 479.3, un `[Flow]` accordé à une carte du Trash pour le tour,
     * `AlternateCostKeyword` `#la-septieme-famille` : `Kennen, Storm of Shuriken`) et la clef d'item `burned:{rang}`
     * (441.1 / 388.1, les cartes brûlées par cette résolution, `ChainItem` `#les-cartes-brulees` : `Forgotten
     * Relic`). Un payload 1.86 se lit « ***aucun [Flow] accordé, aucune carte brûlée notée*** », lecture EXACTE : le
     * compilateur refusait les deux cartes. La relecture **LÈVE** sur un mot-clef inconnu (`GrantableKeywords::from()`)
     * et sur une note qui n'est pas une liste d'instances.
     *
     * **1.88** (task-200, [ADR 0126](../../../../docs/adr/0126-schema-1-88-plusieurs-empowerments.md)) — la clef
     * d'instance `empowerments` (442.1.c.1, le compte d'Empower au-delà de un sous une permission, `Kayle, Justified` :
     * `CardInstance` `#un-compte-sous-permission`). Un payload 1.87 se lit « ***Empowered au plus une fois*** », lecture
     * EXACTE : rien n'accordait la permission. La relecture **LÈVE** sur un compte qui n'est pas un entier supérieur à
     * un porté par un objet Empowered.
     *
     * **1.89** (task-202, [ADR 0127](../../../../docs/adr/0127-schema-1-89-jouer-depuis-le-trash-au-cout-imprime.md)) —
     * la valeur d'item `alternateCost: trash_permission` (420.1.a / 366.1, une carte jouée depuis le Trash pour son
     * coût IMPRIMÉ sous la permission d'un objet du Board, `AlternatePlayCost` `#le-trash-ouvert` : `Endless
     * Riches`). Un payload 1.88 se lit « ***aucune carte jouée depuis le Trash sous une permission*** », lecture
     * EXACTE : le compilateur refusait la carte. La relecture **LÈVE** sur une valeur inconnue
     * (`AlternatePlayCost::from()`).
     *
     * **1.90** (task-204, [ADR 0130](../../../../docs/adr/0130-schema-1-90-nommer-en-resolution-memorise-sur-l-instance.md)) —
     * l'arrêt `suspended.stage: naming` (762 / 763, une résolution arrêtée pendant que son contrôleur nomme une
     * valeur dans un vocabulaire fermé, `SuspensionStage` `#nommer`), la clef d'instance `named` (ce que l'objet
     * a nommé, par capacité, `CardInstance` `#ce-qui-a-ete-nomme` : `Fallen Feline`, `The List`, `Shady
     * Spectacles`) et la clef de copie `copyOf.whileAttachedBy` (479.1 / 718.1, la copie que tient un attaché,
     * `CopyOf` `#tant-que-attache`). Un payload 1.89 se lit « ***rien n'a été nommé, toute copie est
     * permanente*** », lecture EXACTE : le compilateur refusait `name_tag` et `static:choose`. La relecture
     * **LÈVE** sur un arrêt, un vocabulaire ou une clef de capacité inconnus.
     *
     * **1.91** (task-205, [ADR 0131](../../../../docs/adr/0131-schema-1-91-le-cout-de-base-d-une-capacite-activee.md)) —
     * la clef de fait `base_energy_cost` (206.1, l'Energy du coût de BASE d'une capacité activée, `EventFact`
     * `#le-cout-de-base`), portée par l'item d'une activation et par le fait `ability_activated` qu'il crie à sa
     * résolution (377.2.a) : `Curator of the Sands`. Un payload 1.90 se lit « ***aucune capacité activée n'a dit
     * son coût de base*** », lecture EXACTE : le compilateur refusait la carte (`filter:none`). La relecture
     * **LÈVE** sur une clef de fait inconnue (`EventFact::from()`).
     *
     * **1.92** (task-206, [ADR 0132](../../../../docs/adr/0132-schema-1-92-la-provenance-d-une-forme-du-geste-de-jeu.md)) —
     * la clef d'item `provenances` (356.2.b.1 / 356.1.a, d'OÙ vient la forme sous laquelle la carte a été jouée :
     * un objet du Board ou le registre du tour, `ChainItem` `#la-provenance-de-la-forme`), la valeur
     * `opened_this_turn` d'`alternateCost` (356.1.a / 366.2.a, un coût imprimé qu'un fait du tour ouvre depuis la
     * main : `Jhin, Meticulous Killer`) et la clef de choix `offered` (356.2.b.1 « *or another card* », le coût
     * qu'un lieu offre : `Dragon Roost`), et la clef de choix `repeat_instances` (820.1.c.2 / 820.3, les instances
     * de `[Repeat]` payées : `Curtain Call`, `Syndra, Transcendent`). Un payload 1.91 se lit « ***toute forme venait
     * de la carte jouée, et un `[Repeat]` payé l'était une fois*** », lecture EXACTE : le compilateur refusait les
     * cartes dont l'offre vient d'ailleurs et `additional_cost:repeat:instances`. La relecture **LÈVE** sur une
     * provenance, un coût alternatif ou une liste d'instances illisibles.
     *
     * **1.93** (task-207, [ADR 0134](../../../../docs/adr/0134-schema-1-93-la-branche-reflexe-d-un-sort.md)) — un item
     * `reflexiveBranch` SANS `sourceAbilityIndex` (388.1 / 389.1, la branche d'un Reflexive Trigger posé par un SORT,
     * adressée par la carte du sort : `Wild Claw`, `ChainItem` `#la-branche-dun-sort`), son « *it* » porté par
     * `eventInstanceId`. Un payload 1.92 se lit « ***seule une capacité à un rang posait une branche réflexe*** »,
     * lecture EXACTE : la relecture levait sur cette forme et le compilateur refusait `reflexive:not_triggered`. La
     * relecture **LÈVE** toujours sur une branche portée par un item qui n'est pas une capacité, ou par un mot-clef
     * synthétisé.
     *
     * **1.94** (task-209, [ADR 0136](../../../../docs/adr/0136-schema-1-94-la-creation-remplacee-et-l-identite-d-un-retarde.md)) —
     * la clef de question `site` (371.2.a, la SECONDE sorte de question de Replacement : la création d'un jeton,
     * clefée par l'identifiant qu'il recevra, `ReplacementSite` `#deux-sites`) et sa `sourceInstanceId` (374) :
     * `Zilean, Time Mage`, dont l'application s'inscrit au registre du tour comme un usage de capacité (371.1) ;
     * la clef d'item et de déclenchement en attente `delayedId` (393, l'IDENTITÉ d'une capacité retardée, l'entrée
     * qui l'a fait partir, `ChainItem` `#lidentite-dun-retarde`) et la clef d'entrée retardée `notedLocation`
     * (359.3.f.3.b, le lieu que la capacité génératrice a noté, `DelayedAbility` `#le-lieu-note`) : `Iascylla`. Un
     * payload 1.93 se lit « ***toute question de Replacement portait sur une mort, et aucune capacité retardée ne
     * s'arrêtait en résolution*** », lecture EXACTE : le compilateur refusait `replacement:card_played` et
     * `delayed:applied:suspends:move`. La relecture **LÈVE** sur un site inconnu, et sur une identité portée par un
     * item qui n'est pas retardé.
     *
     * **1.95** (task-210, [ADR 0137](../../../../docs/adr/0137-schema-1-95-jouer-depuis-le-bannissement-et-la-question-a-l-entree.md)) —
     * la clef de carte `playableFromBanishmentBy` (420.1.a / 317, le siège qu'un effet autorise à jouer cette carte
     * depuis le Bannissement jusqu'à sa prochaine Ending Phase, `CardInstance` `#jouable-depuis-le-bannissement`) :
     * `Runeblade Anvil`, `Akali, Brash`. Un payload 1.94 se lit « ***aucune carte n'était jouable depuis le
     * Bannissement par l'offre*** », lecture EXACTE : le compilateur refusait `banish:no_target`. La relecture
     * **LÈVE** sur une valeur qui n'est pas un siège.
     *
     * **1.96** (task-211, [ADR 0138](../../../../docs/adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md)) —
     * la valeur `unit_exhausted` d'un fait (415.1 / 415.2, le cri d'un objet du Board qui s'épuise, `Exhaust`
     * `#le-jumeau-de-ready`), que le registre du tour et un déclenchement en attente peuvent désormais porter :
     * `Riven, Broken Blade`, `Resplendent Rostrum`, `Seraphine, Not Alone` ; et la clef d'entrée retardée
     * `remaining` (391.2, les départs qui restent à un « *the next N times* », `DelayedAbility` `#n-fois`) :
     * `Fanfare`. Un payload 1.95 se lit « ***rien ne criait un épuisement, et toute entrée `first` partait une
     * fois*** », lecture EXACTE : le compilateur refusait `trigger clause: unknown_verb` et `unresolved`. La relecture
     * **LÈVE** sur un fait inconnu, comme pour toute valeur de `GameEvent`.
     *
     * **1.97** (task-214, [ADR 0141](../../../../docs/adr/0141-schema-1-97-et-cardast-2-183-un-x-lu-sur-un-autre-mot-clef-et-le-controle-d-avant.md)) —
     * la clef d'effet actif `valueOf` (479.3.b / 814.2, un X d'accord lu sur un AUTRE mot-clef de la cible à chaque
     * lecture, `ActiveEffect` `#la-valeur-dun-autre-mot-clef`) : `Pride of Nazumah` ; et la clef de fait
     * `was_uncontrolled` (170.11.b, le contrôle d'avant un Conquer, `EventFact`) : `Yone, Blademaster` (rad-181-167).
     * Un payload 1.96 se lit « ***aucun X n'était lu sur un autre mot-clef, et aucun Conquer ne notait son contrôle
     * d'avant*** », lecture EXACTE : la grammaire n'écrivait ni l'un ni l'autre. La relecture **LÈVE** sur une valeur
     * inconnue.
     *
     * **1.98** (task-218, [ADR 0143](../../../../docs/adr/0143-schema-1-98-et-cardast-2-185-ce-qu-un-pas-note-pour-plus-tard.md)) —
     * la clef de fait `act_size` (414.1, la taille de l'ACTE de pioche, posée sur son dernier cri, `EventFact`
     * `#la-taille-de-lacte`) : `Zero Point Inflection`. Un payload 1.97 se lit « ***aucun cri de pioche ne disait son
     * acte*** », lecture EXACTE : le compilateur refusait `trigger_subject_unknown`. La relecture **LÈVE** sur une
     * valeur qui n'est pas un entier positif.
     *
     * **1.99** (task-220, [ADR 0144](../../../../docs/adr/0144-schema-1-99-et-cardast-2-186-un-type-pose-par-un-effet.md)) —
     * la clef d'objet `becameType` (479.2.a / 148, les types et la Base Might qu'un effet a POSÉS, avec la source qui
     * les a posés, `CardInstance` `#le-type-pose`) : `Lady of Clockwork`. Un payload 1.98 se lit « ***aucun objet
     * n'avait de type posé*** », lecture EXACTE : le compilateur refusait `modifier:duration:until_source_chooses_again`.
     * La relecture **LÈVE** sur une valeur malformée.
     *
     * **1.100** (task-222, [ADR 0145](../../../../docs/adr/0145-schema-1-100-deploy-et-le-jeton-bomb.md)) —
     * `chain.items[].sourceKeyword` et son jumeau `pendingTriggers[].keyword` gagnent **`deploy`** (830.1.b, « *When an
     * opponent holds here, kill this* ») ; et la clef de plateau `ceasedTokens` (186.1 / 808.1.d.3, les tokens que la
     * mort a fait cesser d'exister, gardés le temps que leur mort se traite, `#les-tokens-qui-ont-cesse`) : le jeton
     * `Bomb` (187.12). Un payload 1.99 se lit « ***aucun gear n'avait `[Deploy]`, et aucun token mort n'avait de
     * capacité à traiter*** », lecture EXACTE : le compilateur refusait `deploy` et `create_token:destination:
     * battlefield:non_unit`. La relecture **LÈVE** sur une valeur inconnue ou malformée.
     *
     * **1.101** (task-223, [ADR 0146](../../../../docs/adr/0146-schema-1-101-et-cardast-2-187-disarm-et-la-might-reduite.md)) —
     * `chain.items[].sourceKeyword` et `pendingTriggers[].keyword` gagnent **`disarm`** (831.1.d, « *When I attack, give
     * an enemy unit here -X [M] this turn* ») ; le fait **`might_reduced`** (479.4, un effet a réduit la Might d'une
     * unité, `GameEvent` `#une-might-reduite`) et sa clef **`reduced_by`** (le montant, `EventFact`
     * `#le-montant-de-la-reduction`) : `Ahri, Confident`. Un payload 1.100 se lit « ***aucune unité n'avait
     * `[Disarm]`, et aucune réduction de Might n'était criée*** », lecture EXACTE : le compilateur refusait `disarm` et
     * `unresolved`. La relecture **LÈVE** sur une valeur inconnue ou malformée.
     *
     * **1.102** (task-224, [ADR 0147](../../../../docs/adr/0147-schema-1-102-et-cardast-2-188-show-off-la-note-de-lobjet-montre.md)) —
     * l'arrêt **`show_off`** (`suspendedResolution.stage`, 832.1.c.2, `SuspensionStage` `#show-off`) ; la clef de choix
     * **`shown_off:{rang}`** (`chain.items[].choices`, la NOTE de l'objet montré — `{instanceId, might, energyCost,
     * powerCost, cardTypes}` — ou `false`, 832.1.d.1, `ChainItem` `#lobjet-montre`) ; et le fait **`shown_off`** sur
     * le cri `card_played` (`EventFact` `#lobjet-montre`) : `Primordial Roar`, `The Empyrean`, `Rousing Display`. Un
     * payload 1.101 se lit « ***aucune carte n'avait `[Show Off]`*** », lecture EXACTE : le compilateur refusait
     * `unresolved`. La relecture **LÈVE** sur une valeur inconnue ou malformée.
     *
     * **1.103** (task-227, [ADR 0150](../../../../docs/adr/0150-schema-1-103-et-cardast-2-189-un-mode-garde-et-le-lot-du-fait.md)) —
     * la clef d'identité **`eventLot`** (`chain.items[]` et `pendingTriggers[]`, 383.4.e.2.a : les objets d'un même
     * ACTE qu'un écouteur de groupe a fait partir, au moins deux, `EventIdentity` `#le-lot`) : `Demacian Standard`
     * (« *give one of them +2 [M]* »). Un payload 1.102 se lit « ***aucun fait n'avait de lot*** », lecture EXACTE : le
     * compilateur refusait `modifier:filter:no_type`. La relecture **LÈVE** sur un lot malformé ou d'un seul objet.
     *
     * **1.104** (task-228, [ADR 0151](../../../../docs/adr/0151-schema-1-104-et-cardast-2-190-des-sources-et-des-comptes.md)) —
     * la valeur **`card_type`** de `NamingVocabulary` (`named[].vocabulary` d'une `CardInstance`, 760 / 103.3 : le type
     * qu'un joueur a DEVINÉ — unité, gear ou sort —, `NamedChoice`) : `Scrutinizing Scope` (« *They guess a card type* »).
     * Un payload 1.103 se lit « ***aucun nommage ne portait un type*** », lecture EXACTE : le compilateur refusait
     * `unresolved`. La relecture **LÈVE** sur un vocabulaire inconnu (`NamingVocabulary::from()`). Le compte que la
     * retardée de `Hexplosive Minefield` joue n'est PAS une clef : il voyage dans les `choices` de l'adresse de l'entrée
     * (`DelayedAbility` `#le-compte-note`), la table opaque déjà sérialisée.
     *
     * **1.105** (task-229, [ADR 0152](../../../../docs/adr/0152-schema-1-105-et-cardast-2-191-deux-couts-hors-chain.md)) —
     * deux clefs et une valeur : la décision **`{applies, kills}`** de `ReplacementChoices` (`decisions[instance]`, 204.3
     * dans 371.2 : l'unité qu'un coût de Kill tue, `Mordekaiser, Twice Slain`, `#lunite-tuee`) ; le fait
     * **`applied_cost_paid`** d'`EventFacts` (204.4.b : la Location dont un Move a payé la taxe, `Gravity Field`,
     * `EventFact` `#la-taxe-payee`) ; la valeur **`applied_cost`** de `ReplacementSite` (la question de la taxe d'un Move
     * par effet, `#le-site-dune-taxe`). Un payload 1.104 se lit « ***aucune décision ne nommait une unité, aucun Move
     * n'avait payé de taxe, aucune taxe n'attendait*** », lecture EXACTE : le compilateur refusait `unresolved` sur les
     * deux cartes. La relecture **LÈVE** sur une décision malformée, un fait ou un site inconnu.
     *
     * **1.106** (task-230, [ADR 0153](../../../../docs/adr/0153-schema-1-106-et-cardast-2-192-un-fait-note-avant-lentree.md)) —
     * le fait **`paid_designation`** d'`EventFacts` (355.10.c : l'objet que le coût additionnel du play a désigné en se
     * payant, porté par le cri `card_played` jusqu'à la déclenchée de pose, `Spirit of the Forge`, `EventFact`
     * `#lobjet-du-cout-paye`). Un payload 1.105 se lit « ***aucun cri ne portait l'objet d'un coût*** », lecture EXACTE :
     * la déclenchée qui le relit était refusée (`unparsed_context`), et la clef `paid_designation` de l'item du play,
     * écrite depuis la 1.84, n'a pas changé de forme — un renvoi en main la pose désormais comme un Kill ou un Exhaust.
     * La relecture **LÈVE** sur un fait inconnu (`EventFact::from()`).
     *
     * **1.107** (E3/1.6, [ADR 0170](../../../../docs/adr/0170-schema-1-107-l-horloge-du-mode-dans-l-etat.md)) — la clef
     * de plateau **`clock`**, la {@see ModeClock} de la partie (⚖️ E3-4 : le temps atteint est DÉCLARÉ, jamais mesuré),
     * écrite toujours : `{"inert": true}` ou le fait déclaré et les tours supplémentaires restants. Un payload 1.106 se
     * lit « ***aucune horloge*** », `inert()`, lecture EXACTE : rien ne pouvait déclarer un temps. La relecture **LÈVE**
     * sur une forme inconnue (`ModeClock::fromArray()`).
     *
     * **1.108** (E3/3.3, [ADR 0173](../../../../docs/adr/0173-schema-1-108-la-regle-d-overtime-et-le-fait-de-fin.md))
     * — la forme déclarée de `clock` porte en plus `overtimeRule` (la variante sous laquelle le temps a été déclaré) et
     * `endedBy` (le fait de fin, `null` tant que l'overtime n'a rien terminé). Un `clock` déclaré 1.107 se lit sous la
     * règle standard, non terminé, lecture EXACTE : rien ne pouvait choisir une variante ni terminer une partie. La
     * relecture **LÈVE** sur une règle ou un fait de fin inconnus (`ModeClock::fromArray()`).
     */
    public const SCHEMA_VERSION = '1.108';

    /** @var list<Player> exactly 2 for the MVP (self::MIN_PLAYERS/MAX_PLAYERS) - kept as a list, not two named properties, so this class does not need a shape change when a later Mode of Play allows more (rule 485.1: modes range 2-4 players per GameStructure.json). */
    private array $players;

    /** @var list<Battlefield> shared Battlefield Zone (rule 172) - count dictated by $mode, 2 for rule 487's 1v1 Duel. */
    private array $battlefields;

    /**
     * Rules 327-331 — the one Chain, empty for as long as no card is being
     * played.
     *
     * **Private where it used to be a public `Zone`**, and the change is the
     * point of this slice: rule 330's Chain is not a pile of cards but an
     * ordered list of Chain Items, each carrying a controller and a
     * Pending/Finalized status that the FEPR process reads (337-340). Keeping
     * the reference to itself is also what makes 330.1 unbreakable — see
     * `Chain`'s own docblock `#unique`.
     */
    private Chain $chain;

    /**
     * §50 / 383.2.c — what has just happened, waiting to be read by the trigger detector.
     *
     * <a id="transitoire"></a>
     * **It is never serialized, and that is the whole design.** It appears in neither
     * `jsonSerialize()` nor `fromArray()`, and `BoardgameSerializationTest` asserts the absence
     * rather than trusting it: `docs/getdesign.md` §12.12 forbids writing an `events[]` beside the
     * sequence of snapshots, which already IS a game's stream. An event here is how one step of
     * the engine talks to itself, not a fact of the match.
     *
     * The consequence that makes it safe: `drainEvents()` reads AND empties, so nothing can be
     * detected twice, and an event that outlived its step would be a bug the queue cannot express
     * — a fresh `fromArray()` always starts empty.
     *
     * @var list<EmittedEvent>
     */
    private array $events = [];

    /** `#un-acte` (task-227) — le compteur des actes ; TRANSITOIRE comme `$events`, jamais sérialisé. */
    private int $acts = 0;

    /**
     * **383.1.b — ce qui s'est produit CE TOUR**, et c'est le contraire exact de la file au-dessus.
     *
     * <a id="registre-du-tour"></a>
     * La file est transitoire parce qu'un événement y est un message d'un pas à lui-même ; ce
     * registre est **stocké** parce qu'un « *the [Nth] time … each turn* » demande un compte que
     * rien sur un plateau ne redérive. Les deux se remplissent au même endroit — `emit()` — et se
     * vident à deux moments différents : la file à chaque `drainEvents()`, le registre au tour
     * suivant, exactement où `$scoredThisTurn` se vide (`advanceToNextTurn()`).
     *
     * Le raisonnement complet, et pourquoi ce n'est pas l'`events[]` que §12.12 interdit, est dans
     * {@see TurnLedger} `#pas-un-flux`.
     */
    private TurnLedger $turnLedger;

    /**
     * Rules 312-313 — who may act, and who holds the Showdown's permission.
     *
     * **Extracted rather than two fields here**, because the four laws of rule
     * 311 belong in mutators and this class is already far past the ten-method
     * guideline of `.agent/conventions.md`. What is left below is delegation:
     * the rules live in `PriorityAndFocus`, the board only says which state it
     * is in when the answer depends on the board (312.2.a and 313.5 both do).
     */
    private PriorityAndFocus $priority;

    private int $turnNumber = 1;

    private int $turnPlayerIndex;

    private readonly int $firstPlayerIndex;

    private Phase $currentPhase = Phase::Awaken;

    private ?Step $currentStep = null;

    private bool $gameOver = false;

    private ?int $winnerIndex = null;

    /**
     * Which seats have carried out rule 117, as seat indices.
     *
     * **It has to be stored, because nothing can derive it.** 117.2 draws
     * back as many cards as 117.1 set aside, so a hand is four cards before
     * a Mulligan and four cards after one; a seat that kept and a seat that
     * was never asked are indistinguishable from the state alone. The
     * project's rule against persisting a derivation (rules 308.1/309.1's
     * axes, `docs/getdesign.md` §12.12) cuts the other way here - this is a
     * fact about what happened, not a function of the data.
     *
     * It exists because a session STOPS at rule 116 the moment a seat is
     * human: the Mulligan then becomes a step performed on a Boardgame
     * reread from a snapshot, one seat at a time, and "whose turn is it to
     * decide" has to survive the round trip. The one-shot setup path fills
     * it too - both go through PerformMulligan - so a Boardgame the
     * simulator produced answers the same question the same way.
     *
     * @var list<int>
     */
    private array $mulliganedSeats = [];

    /**
     * Which seats have already had a Channel Phase, as seat indices.
     *
     * **It is stored for the same reason `mulliganedSeats` is, and against
     * the same instinct.** Rule 487.7 gives the player going second an extra
     * Rune "during their first Channel Phase of the game", so the engine has
     * to know whether a seat has had one. That looks derivable — in a Duel
     * with strictly alternating turns, a seat's first Channel Phase is turn 1
     * or turn 2 — and the derivation is exactly what must not be written: it
     * assumes nothing ever grants an extra turn, replays a phase, or changes
     * turn order, and it would keep being right until the day it silently
     * was not. A first-turn adjustment is a fact about what happened.
     *
     * The whole point of 487.7 is that it fires ONCE. A condition on
     * `turnNumber` fires whenever the number happens to match.
     *
     * @var list<int>
     */
    private array $channelledSeats = [];

    /**
     * How many runes each seat has Recycled (rule 417), by seat index **and
     * by domain**.
     *
     * **Two counts and not one, because a deck has up to two domains.** Rule
     * 103.2.b.2 makes the deck's Domain Identity the domains of its Champion
     * Legend, and 103.4.a.1 binds every card of the Rune Deck to it — so
     * "three runes recycled" is an answer to a question nobody asks. Which
     * domain went back is what changes what the seat can pay for next.
     *
     * The domain is a plain string, the corpus identifier (`order`, `body`).
     * `CardInstance` carries no domain, so it comes from whoever performs the
     * Recycle and knows the card — the same shape as everything else this
     * class stores for a plugin that owns the vocabulary.
     *
     * **It is a tally with no producer today, and that is why it is stored
     * rather than derived.** Recycling is conservative — a rune goes back
     * under the Rune Deck it came from — so no count of the zones can tell a
     * board where a rune was recycled from one where it was never channeled.
     * Only the event knows, and an event nobody records is an event nobody
     * can count later.
     *
     * Nothing increments it yet, and the reason is written in `Recycle`:
     * 417.5.a puts runes back "in the order of their owner's choosing", which
     * is a player decision, so `Recycle::toRuneDeck()` is deliberately absent
     * rather than guessed. The corpus does recycle runes — 164.2.b's
     * `Recycle this: Add 1 Power` is on every rune in the game — but that is
     * a card effect, and `EffectExecutor` is not written. **The counter
     * therefore reads 0 for an entire game**, and says so honestly; what it
     * gives is the place the count goes, so that the day 417.5.a has a
     * decision layer, nothing has to be back-filled from a history that was
     * never kept.
     *
     * @var array<int, array<string, int>>
     */
    private array $recycledRunes = [];

    /**
     * The runes each seat Recycled **this Main Phase**, by instance id, mapped
     * to whether that rune was already exhausted when it left the board.
     *
     * <a id="floating"></a>
     * **"Floating" is a term of this project, not of the rulebook.** The word
     * appears nowhere in the Core Rules, and it is said here so that nobody
     * later mistakes it for one. It exists because the screen offers an UNDO
     * and not a game action: a rune recycled by 164.2.b went to the bottom of
     * its Rune Deck (417.1.b), and taking it back undoes a click - something
     * the rules neither grant nor forbid, because they never had a click.
     *
     * Two consequences, and both are why this is stored rather than derived:
     *
     * - **the rune still counts.** It is off the board, so no zone knows it is
     *   owed back and the Base can no longer answer "how many runes do I
     *   have". This map is what makes that count whole again.
     * - **the state it left in is not derivable either.** `recycle()` clears
     *   the flag on the instance on purpose — a rune sitting in a deck has no
     *   exhausted state — so the only record of how it left is this value.
     *
     * <a id="exhausted"></a>
     * **An exhausted rune is in here too, and it was the defect of the first
     * version** (found by Raulnet in play, 2026-08-14). That version kept only
     * runes Recycled while readied, on the grounds that one exhausted first
     * "produced its Energy, and taking it back would be taking back what it
     * gave". That reasoning conflates two gestures the undo keeps apart: the
     * Energy belongs to 164.2.a's exhaust, which has its OWN undo and its own
     * guard, and the rune comes back **exhausted** — so nothing is handed back
     * twice. What the recycle produced is the Power, and that is the only
     * thing `takeBack()` reclaims. Excluding those runes made the commonest
     * sequence of all — exhaust for 1 Energy, then Recycle the same rune for 1
     * Power — the one sequence a player could never undo.
     *
     * It empties at the END of the Main Phase, the boundary the rules
     * themselves provide: 317.2.d empties the Rune Pool at the Expiration
     * Step, so the Power the recycle produced is gone by then and there would
     * be nothing left to hand back.
     *
     * @var array<int, array<string, bool>>
     */
    private array $floatingRunes = [];

    /**
     * The turn whose Main Phase has already had its opening Task carried out (316.3), or
     * `null` while no Main Phase has been opened yet.
     *
     * **It is stored for the reason `channelledSeats` is, and against the same instinct.**
     * 316.2 makes emptying every Rune Pool an *Outstanding Task* of entering the Main Phase,
     * and an Outstanding Task has to be answerable by "has it been done?" — which cannot be
     * derived here. The tempting derivation is "the pools are empty, so it has been done",
     * and it is exactly wrong: 164.2 lets the Turn Player fill a pool a second later, and the
     * task would become Outstanding again in the middle of the phase it had already opened.
     *
     * A turn number rather than a boolean, because nothing resets it: 306 hands the turn over
     * and the number moves on, so the next Main Phase is a different number and opens again
     * without anybody having to remember to clear a flag.
     */
    private ?int $mainPhaseOpenedTurn = null;

    /** 341 / 461 — the one Showdown or Combat in progress. See `showdown()`. */
    private ?Showdown $showdown = null;

    /**
     * 420.3 / 423.1.a — the one resolution that stopped to ask, or `null` almost always.
     *
     * **It is stored because nothing can derive it.** Rule 340.1 resolves an item's effects "in
     * their entirety", so a Chain Item that is still on the Chain says nothing about how far its
     * resolution got — and "how far" is exactly what a resumed snapshot needs, or the steps before
     * the question would run a second time. See `SuspendedResolution` for why one exists at all.
     *
     * <a id="une-pile"></a>
     * **Une PILE depuis le schéma 1.49**, et plus un enregistrement plat ({@see Continuations},
     * ADR 0070). La tête est ce que `suspendedResolution()` rendait ; les frames dessous attendent.
     * Ce qui a rendu la pile nécessaire est la 420.3 appliquée à un **sort** : il « *lingers on the
     * Chain* » (359.3), la fenêtre de la 359.3.c s'ouvre à l'autre siège, et la résolution
     * extérieure reste ouverte pendant qu'une autre s'ouvre par-dessus.
     *
     * **Vide la quasi-totalité du temps**, exactement comme l'enregistrement qu'elle remplace.
     */
    private Continuations $continuations;

    /**
     * <a id="triggers-en-attente-d-ordre"></a>
     * 383.3.d — the abilities that have triggered and are **not on the Chain yet**, or an empty
     * queue almost always.
     *
     * **It is stored because nothing can derive it, and the reason is sharper than the
     * suspension's**: the facts that made these abilities trigger live in a queue that is *never*
     * serialized and that `detect()` has already drained (`#transitoire`). A resumed snapshot could
     * therefore not re-derive them from anything at all — not from the Chain, which has not
     * received them, and not from the events, which no longer exist.
     *
     * **It is a QUEUE and not a single batch**, because 383.3.d.1 orders the players and 383.3.d
     * asks each of them separately: a board that only kept the batch being asked would lose the
     * other seat's abilities the moment the first one answered. See {@see PendingTriggers}
     * `#tout-le-reste`.
     *
     * @var PendingTriggers
     */
    private PendingTriggers $pendingTriggers;

    /**
     * <a id="les-tokens-qui-ont-cesse"></a>
     * **186.1 / 808.1.d.3 — les tokens que leur mort a fait cesser d'exister, le temps que cette mort se traite**
     * (task-222, schéma 1.100), clefés par instance, VIDE la quasi-totalité du temps.
     *
     * ```
     * 186.1.     If a token is put into any Non-Board Zone besides the chain, it ceases to exist immediately after
     *            moving to its new zone.
     * 808.1.d.3. Before the card is moved to the Trash, note its location, its attributes, and any other details
     *            related to the effect of its triggered ability to process the trigger after it has been Finalized.
     * ```
     *
     * Un token tué est bel et bien « *killed and sent to the Trash* » (808.1.d), donc son `[Deathknell]` part (le
     * Bomb de la 187.12) ; mais la 186.1 le retire du Trash aussitôt, et la capacité n'aurait plus de source à
     * relire — la résolution LÈVE sur une source introuvable. La note de la 808.1.d.3 est donc l'objet lui-même,
     * hors de toute zone : `findCard()` le rend, `locationOf()` ne le trouve nulle part (il n'est à aucune
     * Location). Il est oublié par le Cleanup dès que plus rien ne le nomme — ni un fait pas encore lu, ni une
     * capacité en attente d'ordre, ni un item de la Chain (`forgetCeasedTokens()`).
     *
     * @var array<string, CardInstance>
     */
    private array $ceasedTokens = [];

    /**
     * <a id="capacites-retardees"></a>
     * **391 — les capacités RETARDÉES en attente**, dans l'ordre où elles ont été posées.
     *
     * ```
     * 391.   Delayed Abilities are a type of Ability that specifies a window of applicability
     *        during which they are active.
     * ```
     *
     * **Le quatrième état porté parce que rien ne le redérive**, après `pendingTriggers` (1.24),
     * `activeEffects` (1.16) et `turnLedger` (1.35). Une capacité retardée n'a **aucune source sur
     * le Board** — le sort qui l'a créée a fini de résoudre et sa carte est au Trash —, donc aucun
     * balayage de plateau ne saurait dire qu'elle attend. Voir {@see DelayedAbility}
     * `#pourquoi-stocke`.
     *
     * **Ce qui est stocké est une RECETTE**, jamais un effet compilé : l'adresse du nœud plus le
     * rang du pas, la stance des 1.31, 1.34 et 1.37 (`DelayedAbility` `#la-recette`).
     *
     * @var list<DelayedAbility>
     */
    private array $delayedAbilities = [];

    /**
     * **Combien d'entrées retardées ce plateau a INSCRITES**, jamais combien il en porte — le
     * compteur de `$tokensCreated` (119) transposé : deux entrées ne doivent jamais porter le même
     * identifiant, y compris après qu'une `first` a été retirée.
     */
    private int $delayedAbilitiesPosted = 0;

    /**
     * **475-482 — les effets de jeu qui s'appliquent encore**, du plus ancien au plus récent.
     *
     * <a id="effets-actifs"></a>
     * **L'ordre EST le timestamp**, et c'est le ⚖️ n°1 de la task-23 (Raulnet, 2026-08-25) :
     *
     * ```
     * 482.1.a. Timestamps are not rote values.
     * 482.1.b. Timestamps are relative comparisons between effects and when they began applying.
     * 482.3.   Effects are applied such that the earliest Timestamp within each Layer and Sublayer
     *          applies first…
     * ```
     *
     * Une comparaison relative est exactement ce qu'une liste ordonnée porte, donc un entier de
     * plus serait une seconde vérité à tenir d'accord avec la première. `addActiveEffect()` ajoute
     * à la fin, `LayersResolver` lit dans l'ordre, et personne n'a de compteur à faire avancer.
     *
     * **Rien n'y range de Might** : la valeur se recalcule à chaque lecture (`LayersResolver`
     * `#pure`), et `CardInstance` refuse de porter une statistique résolue par couches (§7.3).
     *
     * @var list<ActiveEffect>
     */
    private array $activeEffects = [];

    /**
     * **119 / 440.1** — combien de tokens ce plateau a CRÉÉS depuis son montage.
     *
     * Voir `nextTokenOrdinal()` `#compteur-de-tokens` : ce qu'il garantit est qu'un identifiant
     * d'instance ne soit jamais donné deux fois, y compris après qu'un token a cessé d'exister
     * (186.1) et ne laisse plus rien sur le plateau qui dise qu'il a été là.
     */
    private int $tokensCreated = 0;

    /**
     * **472** — « *A player may only Score, from either method, once per Battlefield per turn.* »
     *
     * <a id="470"></a>
     * A set of `battlefieldIndex` that have already Scored **this turn**, whoever scored them, and
     * `.agent/roadmap.md` had named exactly this as the shape to build: "il faut un ensemble des
     * battlefields déjà scorés ce tour **sur `Boardgame`**, et rien d'autre ne tombera en panne
     * pour le signaler."
     *
     * **Keyed by Battlefield and not by player**, because that is how the rule is written — "once
     * per Battlefield per turn" — and the difference is observable: a Conquer that takes a
     * Battlefield the *opponent* Held earlier in this turn is still barred by it. 471.1 says the
     * same from its own end ("a Battlefield they did not yet Score this turn"), and 471.2 for the
     * Hold.
     *
     * **It was structural until Conquer existed**: the Scoring Step ran once a turn and was the
     * only scorer, so nothing could score twice. A Combat can now score a Battlefield in the middle
     * of a Main Phase that a Hold already scored in its Beginning Phase, and this is what says no.
     *
     * @var list<int>
     */
    private array $scoredThisTurn = [];

    /**
     * <a id="la-file-des-tours"></a>
     * **735-738 — la FILE des tours à venir, quand un tour supplémentaire l'a déformée** (task-150,
     * schéma 1.61, [ADR 0084](../../../../docs/adr/0084-schema-1-61-la-file-des-tours.md)).
     *
     * ```
     * 736. Turn order is established when the game begins as a repeating set of players. This
     *      populates a looping queue of turns …
     * 737. When an Additional Turn is inserted into this queue, it does not change the Turn Order of
     *      the game. The owner of the Additional Turn just has the next queued turn. After that turn
     *      is completed, it will be removed and the queue will proceed with its previously queued
     *      turns.
     * ```
     *
     * **VIDE la quasi-totalité du temps**, et vide veut dire « la file est la boucle de la 736 » :
     * `advanceToNextTurn()` alterne. Non vide, elle porte les SIÈGES des tours à venir, dans
     * l'ordre, jusqu'au premier tour RÉGULIER que l'insertion a repoussé — c'est lui qui rend
     * l'alternance juste après coup : un `Time Warp` du siège 1 joué pendant le tour du siège 0
     * (par `Promising Future`) donne [1*, 1], et l'alternance repart du siège 1, pas du 0.
     *
     * **Un tour inséré va EN TÊTE** (735, « *after the current turn* ») : la 738 le montre sur son
     * second exemple — la seconde insertion (B*) passe devant la première (D*).
     *
     * @var list<int>
     */
    private array $turnQueue = [];

    /**
     * <a id="le-tour-insere"></a>
     * **738 — le tour COURANT est-il un tour supplémentaire ?** (schéma 1.71, task-177)
     *
     * La file ne le dit pas : pendant le tour où `Time Warp` est joué elle vaut `[A*, B]`, et pendant
     * le premier de deux tours insérés elle vaut… `[A*, B]` aussi. C'est donc un fait STOCKÉ, posé
     * par `advanceToNextTurn()` au moment où le tour est tiré de la file : un élément tiré d'une file
     * d'au moins deux est inséré, le dernier élément étant toujours le tour régulier repoussé
     * (`insertAdditionalTurn()`). Aucune règle ne le lit — seul l'écran l'imprime.
     */
    private bool $additionalTurn = false;

    /**
     * <a id="ce-que-le-pas-a-montre"></a>
     * **425.1 / 108.6.c — ce que le pas en cours a MONTRÉ** (schéma 1.71, task-177,
     * [ADR 0104](../../../../docs/adr/0104-schema-1-71-ce-que-le-pas-a-montre.md)).
     *
     * Une révélation (425.1.a.3 la borne à la résolution) et un aller-retour par le Bannissement se
     * produisent ENTRE deux snapshots : l'état d'après ne les garde pas. Le pas les note donc, par
     * `emit()` — le seul site d'émission du moteur —, et le payload qu'il écrit les porte. **Deux
     * champs et non un** : `$shownRecorded` est ce que CE pas note et sérialise, `$shownLoaded` ce que
     * le payload relu avait noté. Relire un état ne reporte jamais le fait au pas suivant, et aucun
     * site n'a à « vider » quoi que ce soit.
     *
     * @var list<array{kind: string, seat: int, cards: list<array{instanceId: string, cardId: string}>}>
     */
    private array $shownRecorded = [];

    /** @var list<array{kind: string, seat: int, cards: list<array{instanceId: string, cardId: string}>}> */
    private array $shownLoaded = [];

    /**
     * <a id="les-remplacements-optionnels"></a>
     * **371.2.a — la question d'un Replacement OPTIONNEL, les décisions du pas en cours et le geste
     * à rejouer** (task-160, schéma 1.67). VIDE la quasi-totalité du temps
     * ({@see ReplacementChoices} `#rejouer-le-pas`).
     */
    private ReplacementChoices $replacementChoices;

    /**
     * <a id="le-hasard-par-le-contrat"></a>
     * **Toute opération aléatoire de la partie passe par ici** (task 3.5, guideline §9.1) : seedée
     * par défaut depuis `$rngSeed` et les compteurs déjà consommés, ou déclarée par un scénario —
     * qui n'est jamais persisté (⚖️ B1, task 1.8).
     *
     * **Une partie déclarée n'a pas de graine** (task 3.6, {@see RandomSource}) : `rngSeed` vaut `null` pour
     * elle et pour elle seule. `jsonSerialize()` ne la refuse pas — un coureur de scénario peut vouloir la lire —,
     * mais ce qu'il écrit (`rngSeed: null`) ne se reprend pas : `fromArray()` lève, faute de source déclarée. Le
     * refus de la PERSISTER est en amont, sur le chemin de session, dont la graine est un entier.
     */
    private RandomOperations $random;

    /**
     * <a id="lhorloge-du-mode"></a>
     * L'horloge du mode (schémas 1.107-1.108, {@see ModeClock}) : INERTE à la création, et elle le reste tant que rien
     * ne déclare un temps (`declareTime()`) ; déclarée, elle compte à chaque fin de tour (`endTurnOnTheClock()`).
     */
    private ModeClock $clock;

    /**
     * @param list<Player> $players
     * @param list<Battlefield> $battlefields
     * @param array<string, int> $rngOperationCounts ce qu'un hasard SEEDÉ a déjà consommé (un snapshot
     *                                               repris) — exclusif de `$random`
     * @param RandomOperations|null $random          la source construite par la mise en place ;
     *                                               `null` = seedée depuis `$rngSeed` et les compteurs
     * @param int|null $rngSeed                      `null` pour une partie déclarée, et pour elle seule
     */
    public function __construct(
        public readonly string $matchId,
        public readonly GameMode $mode,
        public readonly int $victoryScore,
        array $players,
        array $battlefields,
        int $firstPlayerIndex,
        public readonly ?int $rngSeed,
        array $rngOperationCounts = [],
        ?RandomOperations $random = null,
    ) {
        // task 3.6 — une graine entière ⇔ un hasard seedé (`RandomSource` `#une-graine-si-et-seulement-si-seedee`).
        $this->random = RandomSource::resolve($rngSeed, $random, $rngOperationCounts);
        if (count($players) !== 2) {
            // MVP constraint, not a rule constraint (rule 483's other modes permit up
            // to 4 in other modes) - enforced here because nothing past
            // this constructor (Player::index-based opponent/ally
            // resolution, GameMode::Duel1v1's own battlefieldCount/
            // victoryScore) has been built to handle anything else yet.
            throw new \InvalidArgumentException(sprintf('Boardgame MVP requires exactly 2 players, got %d.', count($players)));
        }
        if ($firstPlayerIndex !== 0 && $firstPlayerIndex !== 1) {
            throw new \InvalidArgumentException('firstPlayerIndex must be 0 or 1 for a 2-player game.');
        }
        $this->players = $players;
        $this->battlefields = $battlefields;
        $this->firstPlayerIndex = $firstPlayerIndex;
        $this->turnPlayerIndex = $firstPlayerIndex;
        $this->chain = new Chain();
        $this->priority = new PriorityAndFocus();
        $this->pendingTriggers = new PendingTriggers([]);
        $this->turnLedger = new TurnLedger();
        // `#une-pile` — vide, comme l'enregistrement plat qu'elle remplace était `null`. Elle est
        // posée ici et non en valeur par défaut de propriété : PHP n'admet pas un `new` là.
        $this->continuations = new Continuations();
        $this->replacementChoices = new ReplacementChoices();
        $this->clock = ModeClock::inert();
    }

    /**
     * Convenience factory for the MVP's only supported shape: rule 487 (1v1
     * Duel). Builds two empty Players and $mode->battlefieldCount() empty
     * Battlefield slots (callers still need to assign real CardInstances to
     * them during setup - this only establishes the SHAPE rule 487.4
     * requires, not deck-building/Battlefield-selection itself, which
     * belongs to a setup routine outside this class).
     *
     * $firstPlayerIndex is a parameter and not a default: rule 115 makes turn
     * order a random draw, and this factory used to hard-code 0 - which no
     * caller could correct afterwards, the field being readonly. The draw
     * itself belongs to the setup routine, which owns the seed.
     *
     * @param array<string, int> $rngOperationCounts anything the caller already consumed to make the draw above, so the count is not lost - see deriveSeed()
     * @param RandomOperations|null $random the source that made that draw - the setup routine builds it first
     */
    public static function newDuel(
        string $matchId,
        string $player1Name,
        string $player2Name,
        ?int $rngSeed,
        int $firstPlayerIndex = 0,
        array $rngOperationCounts = [],
        ?RandomOperations $random = null,
    ): self {
        $mode = GameMode::Duel1v1;

        return new self(
            matchId: $matchId,
            mode: $mode,
            victoryScore: $mode->victoryScore(),
            players: [new Player(0, $player1Name), new Player(1, $player2Name)],
            battlefields: [],
            firstPlayerIndex: $firstPlayerIndex,
            rngSeed: $rngSeed,
            rngOperationCounts: $rngOperationCounts,
            random: $random,
        );
    }

    /** @return list<Player> */
    public function players(): array
    {
        return $this->players;
    }

    public function player(int $index): Player
    {
        return $this->players[$index] ?? throw new \OutOfRangeException("No player at index {$index}.");
    }

    /** The single opponent, valid only in a 2-player game (the MVP's only supported shape) - a 3+ player mode needs ReferenceNode's all_opponents/chosen_opponent split instead, not this method. */
    public function opponentOf(int $playerIndex): Player
    {
        return $this->player(1 - $playerIndex);
    }

    /** @return list<Battlefield> */
    public function battlefields(): array
    {
        return $this->battlefields;
    }

    public function setBattlefields(array $battlefields): void
    {
        $this->battlefields = $battlefields;
    }

    /**
     * <a id="un-lieu-ajoute"></a>
     * **187.9 / 186 — un Battlefield-jeton AJOUTÉ au Board en cours de partie** (task-184, schéma
     * 1.81), à la position suivante, et pour le reste de la partie : aucune règle ne le retire, et
     * la 170.4 ne le fait pas bouger. Rend sa position, celle qu'une `PlayLocation` nomme.
     *
     * Un jeton seulement — la 170.2.b établit les Battlefields d'origine au début de la partie, et
     * la relecture LÈVE sur un lieu en trop qui n'en serait pas un (`fromArray()`).
     */
    public function addBattlefield(Battlefield $battlefield): int
    {
        if (!$battlefield->card->isToken) {
            throw new \InvalidArgumentException(sprintf(
                'Rule 170.2.b: battlefield "%s" is not a token and cannot be added during play.',
                $battlefield->card->cardId,
            ));
        }

        $this->battlefields[] = $battlefield;

        return count($this->battlefields) - 1;
    }

    /** 187.9 — la position du Battlefield que porte cette carte, ou `null` s'il n'est pas sur le Board. */
    public function battlefieldIndexOfCard(string $cardId): ?int
    {
        foreach ($this->battlefields as $index => $battlefield) {
            if ($battlefield->card->cardId === $cardId) {
                return $index;
            }
        }

        return null;
    }

    /**
     * The Battlefield at that position in the shared Battlefield Zone (172) — the counterpart of
     * `player()` for the other half of rule 141.1.a.1's two Locations.
     *
     * It **throws** on an unknown position for the reason `player()` does: a `PlayLocation`
     * naming a Battlefield that does not exist is a caller that built an identifier out of thin
     * air, and answering `null` would let it be silently ignored one frame later. The rule-level
     * refusal happens earlier and by name — `StandardMove` only ever offers positions it has
     * enumerated, and refuses anything else with `RefusalCode::IllegalLocation`.
     */
    public function battlefieldAt(int $index): Battlefield
    {
        return $this->battlefields[$index]
            ?? throw new \OutOfRangeException("No Battlefield at position {$index}.");
    }

    /**
     * **141.1.a.1 — la LOCATION de cet objet sur le Board**, ou `null` s'il n'en occupe aucune.
     *
     * ```
     * 141.1.a.1. Units are at one of several Locations while on the Board: a Battlefield or their
     *            Base.
     * ```
     *
     * <a id="location"></a>
     * ## Une chaîne `{zone}:{index}`, et c'est déjà le vocabulaire du dossier
     *
     * `base:0`, `battlefield:2` — exactement ce que `RiftboundCardLocator::at()` compose pour la
     * projection, et ce que `PlayLocation` écrit dans un identifiant d'action. Une Location n'a
     * pas d'objet à elle dans ce moteur parce qu'elle n'a **rien à porter** : ce qui la nomme est
     * la paire (zone, rang), et la seule question qu'on lui pose est l'égalité.
     *
     * **Elle est ICI et non chez ses appelants**, et c'est `#jamais-deux-listes` : « *la même
     * Location* » est demandée par le ciblage (`RiftboundTargetView` `#ici`, la 359.3.f.1) et par
     * les passives amies (`LayersResolver` `#chaque-ami`, la 363), et deux balayages qui
     * finiraient par ne plus coïncider se liraient comme « aucune cible » d'un côté et « aucun
     * bonus » de l'autre. Le Board est ce qui sait où sont ses objets ; les deux le lui demandent.
     *
     * **Le siège lu est celui de la Base qui CONTIENT la carte** et non son `controllerIndex()` :
     * la 718.5.e laisse un objet contrôlé par un siège vivre dans la zone de l'autre, donc déduire
     * la Location du contrôleur ferait répondre « *base:1* » d'une carte posée à la Base du siège 0.
     *
     * **`null` est un aveu et non un repli** : une carte à la main, sur la Chain, au Trash ou en
     * Legend Zone (107.4 — sur le Board, mais pas une Location de la 141.1.a.1) n'est **nulle
     * part** au sens de cette règle, et la 359.3.f.2.a en tire la conséquence pour un « *here* »
     * qui ne trouve rien : l'instruction est ignorée.
     */
    public function locationOf(string $instanceId): ?string
    {
        foreach ($this->players as $seatIndex => $player) {
            if ($player->base->contains($instanceId)) {
                return ZoneId::Base->value.':'.$seatIndex;
            }
        }

        foreach ($this->battlefields as $index => $battlefield) {
            if ($battlefield->units->contains($instanceId)) {
                return ZoneId::Battlefield->value.':'.$index;
            }
        }

        return null;
    }

    /**
     * <a id="le-lieu-dun-designe"></a>
     * **198.2 / 199.1 — la Location d'un objet DÉSIGNÉ, Battlefield compris** (task-157).
     *
     * ```
     * 199.1. A Battlefield is both a location and also a Game Object at that location.
     * ```
     *
     * {@see locationOf()} répond pour ce qui est À une Location ; un Battlefield désigné (« *Choose a
     * battlefield* », 355.9.a) EST la sienne, et c'est la seule différence. Elle est à part plutôt
     * que fondue dans `locationOf()` parce que les lecteurs de celle-ci demandent où une SOURCE se
     * trouve (« *here* », 359.3.f.1), et qu'une capacité de Battlefield n'y a jamais été lue ainsi.
     */
    public function locationOfDesignated(string $instanceId): ?string
    {
        foreach ($this->battlefields as $index => $battlefield) {
            if ($battlefield->card->instanceId === $instanceId) {
                return ZoneId::Battlefield->value.':'.$index;
            }
        }

        return $this->locationOf($instanceId);
    }

    /**
     * Every zone in the game, across both players and the shared ones
     * (Battlefield facedown zones + the Chain) - the single place a card
     * lookup by instanceId alone (no known owner) should search, e.g. for
     * TargetPhraseParser's runtime counterpart resolving "target_binding"
     * against live state.
     *
     * @return list<Zone>
     */
    public function allZones(): array
    {
        // Rule 328 makes the Chain a Non-Board Zone, so a card being played is findable there
        // while it waits - the Chain Items beside it are not cards and have no business here.
        $zones = [$this->chain->zone];
        foreach ($this->players as $player) {
            array_push($zones, ...$player->zones());
        }
        foreach ($this->battlefields as $battlefield) {
            $zones[] = $battlefield->facedownZone;
            // 141.1.a.1 / 107.2 — une Unit à un Battlefield est sur le Board, donc dans la même
            // recherche que celles de la Base : c'est ce qui la rend inventoriable par le Cleanup
            // (323.3) et tuable par la 323.4 sans qu'aucun des deux ait à connaître les Battlefields.
            $zones[] = $battlefield->units;
        }

        return $zones;
    }

    /**
     * **479.1 — remplacer un objet par lui-même devenu copie** (task-181), à la même place de la même
     * zone : l'instance est la même (identifiant, états), seul son `cardId` a changé
     * ({@see CardInstance::becomingACopyOf()}). Un objet qu'aucune zone ne porte n'est pas remplacé —
     * la 359.3.e.6 fait ignorer l'instruction qui le visait.
     */
    public function replaceCard(CardInstance $card): bool
    {
        foreach ([...$this->allZones(), ...array_map(static fn (Battlefield $b): Zone => $b->units, $this->battlefields)] as $zone) {
            $position = array_search($card->instanceId, array_map(
                static fn (CardInstance $held): string => $held->instanceId,
                $zone->cards(),
            ), true);

            if ($position !== false) {
                $zone->remove($card->instanceId);
                $zone->insertAt($position, $card);

                return true;
            }
        }

        return false;
    }

    public function findCard(string $instanceId): ?CardInstance
    {
        foreach ($this->allZones() as $zone) {
            $card = $zone->find($instanceId);
            if ($card !== null) {
                return $card;
            }
        }
        foreach ($this->battlefields as $battlefield) {
            if ($battlefield->card->instanceId === $instanceId) {
                return $battlefield->card;
            }
        }

        // 186.1 / 808.1.d.3 (task-222) — `#les-tokens-qui-ont-cesse`.
        return $this->ceasedTokens[$instanceId] ?? null;
    }

    /** 186.1 / 808.1.d.3 (task-222) — noter un token qui vient de cesser d'exister (`#les-tokens-qui-ont-cesse`). */
    public function noteCeasedToken(CardInstance $token): void
    {
        $this->ceasedTokens[$token->instanceId] = $token;
    }

    /**
     * 186.1 (task-222) — oublier les tokens que plus rien ne nomme : ni un fait pas encore lu, ni une capacité en
     * attente d'ordre, ni un item de la Chain (`#les-tokens-qui-ont-cesse`).
     */
    public function forgetCeasedTokens(): void
    {
        if ($this->ceasedTokens === []) {
            return;
        }

        $named = [];
        foreach ($this->events as $event) {
            $named[(string) $event->sourceInstanceId] = true;
        }
        foreach ($this->chain->items() as $item) {
            $named[(string) $item->instanceId] = true;
        }
        foreach ($this->pendingTriggers->jsonSerialize() as $trigger) {
            $named[(string) ($trigger['instanceId'] ?? '')] = true;
        }

        $this->ceasedTokens = array_filter(
            $this->ceasedTokens,
            static fn (CardInstance $token): bool => isset($named[$token->instanceId]),
        );
    }

    /**
     * **719 — les cartes ATTACHÉES à cet objet**, dans l'ordre où les zones les rendent.
     *
     * ```
     * 719.   A Top-Most Card is a card that has one or more cards linked to it through the process
     *        of Attaching.
     * 719.2. This card ceases being a Top-Most Card when there are no longer any cards Attached.
     * ```
     *
     * <a id="attaches"></a>
     * ## « Top-Most » est DÉRIVÉ et jamais stocké, comme Open/Closed
     *
     * La 719.2 fait de « être Top-Most » une conséquence exacte de « quelque chose lui est
     * attaché », donc un second champ le disant serait une vérité à tenir d'accord avec la
     * première — le défaut que `TurnState` (310) évite déjà en dérivant l'état de la Chain. Un
     * objet est Top-Most **si et seulement si** cette liste n'est pas vide, et il n'y a pas de
     * méthode pour le demander : aucun appelant n'a la question, et un prédicat qui n'aurait qu'à
     * comparer cette liste à `[]` serait une seconde façon de poser la même.
     *
     * **Le lien est porté par l'ATTACHÉ et pas par le porteur** (`CardInstance::attachTo()`), et la
     * 718.5.d est ce qui l'autorise : « *A card may be Attached only to a single Top-Most card at a
     * time.* » Un `?string` sur l'attaché exprime donc exactement la règle, là où une liste sur le
     * porteur laisserait écrire une carte attachée deux fois. C'est aussi ce qui rend la 435.1.f
     * (« *Attaching a card to a new Top-Most Card will cause it to Detach from the current* »)
     * gratuite : réécrire le champ EST le détachement.
     *
     * **Elle balaie les mêmes zones que `findCard()`**, donc y compris hors du Board. C'est
     * délibéré et ce n'est pas une fuite : `allZones()` est la recherche que tout ce dossier
     * utilise, et un attaché qui aurait franchi la ligne sans être détaché est un défaut qu'on veut
     * VOIR plutôt que masquer par une garde de zone — le ménage de la 719.5 s'en charge, et un
     * appelant qui lirait `[]` là où un lien pend ne saurait pas qu'il y en avait un.
     *
     * @return list<CardInstance>
     */
    public function attachedTo(string $instanceId): array
    {
        $attached = [];

        foreach ($this->allZones() as $zone) {
            foreach ($zone->cards() as $card) {
                if ($card->attachedToInstanceId() === $instanceId) {
                    $attached[] = $card;
                }
            }
        }

        return $attached;
    }

    /**
     * **719.5 — tout ce qui était attaché à cet objet se DÉTACHE**, et reste où il est.
     *
     * ```
     * 719.5. When a Top-Most Card changes zones from a board zone to a non-board zone, all Attached
     *        cards Detach from it, remaining in their current zones.
     * ```
     *
     * <a id="719-5-ici"></a>
     * ## Pourquoi ici, et pas dans `CardInstance::moveTo()`
     *
     * C'est **le même partage** que la 124.1, et pour la même raison structurelle : la moitié qui
     * porte sur l'objet lui-même vit dans `moveTo()` (un attaché qui quitte le Board cesse d'être
     * attaché, `CardInstance` `#detache`), la moitié qui porte sur les **autres** objets vit ici,
     * parce qu'une `CardInstance` ne connaît pas le plateau (§7.3). `dropActiveEffectsOn()` a écrit
     * ce partage en premier ; celle-ci le recopie sans l'inventer.
     *
     * L'appelant est le **Cleanup** (`Cleanup::detachFromAbsentTopMost()`), et la 319 est ce qui le
     * rend suffisant : elle rend un Cleanup Outstanding après chaque Move, résolution et
     * transition, donc aucun objet ne franchit la ligne sans qu'un ménage suive.
     *
     * **« *remaining in their current zones* » est tenu en ne faisant RIEN d'autre** : la méthode
     * n'appelle ni `moveTo()` ni `Zone::remove()`. Un gear dont l'unité meurt reste exactement là
     * où il était — sur le Board, détaché —, ce qui est la moitié de la règle qu'un détachement
     * « propre » aurait perdue en le renvoyant quelque part.
     *
     * **La 719.5.a est ÉCARTÉE et nommée** : « *The player that controls the Top-Most Card …
     * decides the order these cards Detach in* ». Elle ne devient observable qu'avec deux attachés
     * **et** un déclenchement sur le détachement ; aucun `effectId` de détachement n'a de handler
     * et aucune carte du corpus n'écoute ce fait, donc l'ordre ne décide de rien. Le jour où l'un
     * des deux arrive, c'est une Decision Request et non une boucle à réordonner.
     */
    public function detachAllFrom(string $instanceId): void
    {
        foreach ($this->attachedTo($instanceId) as $card) {
            $card->attachTo(null);
        }
    }

    public function turnNumber(): int
    {
        return $this->turnNumber;
    }

    /** Rule 304: the player taking the current turn. */
    public function turnPlayerIndex(): int
    {
        return $this->turnPlayerIndex;
    }

    /**
     * Rule 115's draw — who goes first, for the whole match.
     *
     * Public information at a table, which is why exposing it leaks nothing: 487.7 gives the
     * seat going second an extra Rune, so both players know the answer before anyone acts. A
     * caller must not reach for `turnPlayerIndex()` instead — the two agree only until something
     * advances a turn, and leaning on that coincidence breaks the day something does.
     */
    public function firstPlayerIndex(): int
    {
        return $this->firstPlayerIndex;
    }

    /**
     * <a id="les-tours-dun-joueur"></a>
     * **115.1.c — combien de tours ce siège a COMMENCÉS**, le tour courant compris (task-171).
     *
     * ```
     * 115.1.c. The Turn Order generates a looping queue of turns, starting with the First Player
     *          and repeating until the game ends.
     * ```
     *
     * **DÉRIVÉ, jamais stocké** (⚖️ n°1 de la task-171, option A — « on ne stocke que ce que rien ne
     * redérive ») : la file de la 115.1.c est fixée par le premier joueur, et `turnNumber` compte
     * les tours de la partie depuis le premier. Le siège en position `p` dans la file (0 pour le
     * premier joueur) a commencé les tours `p + 1`, `p + 1 + n`, …
     *
     * <a id="lecart-du-tour-additionnel"></a>
     * **L'écart est NOMMÉ : un Additional Turn (737, `Time Warp`) n'est pas vu.** La file de la 737
     * ne garde aucun historique (`$turnQueue` se vide en se jouant), donc le tour inséré compte pour
     * l'alternance : le siège qui l'a pris est crédité d'un tour de MOINS, son adversaire d'un de
     * PLUS. Le seul lecteur (`Forgotten Monument`, « *until their third turn* ») interdit donc un tour
     * de trop au premier et un de moins au second dans une partie où `Time Warp` a résolu. Le
     * fermer demanderait de stocker le compte de chaque siège — l'option B que le ⚖️ a écartée.
     */
    public function turnsStartedBy(int $seatIndex): int
    {
        $seats = count($this->players);
        $position = ($seatIndex - $this->firstPlayerIndex + $seats) % $seats;

        return $this->turnNumber - 1 < $position ? 0 : intdiv($this->turnNumber - 1 - $position, $seats) + 1;
    }

    public function turnPlayer(): Player
    {
        return $this->player($this->turnPlayerIndex);
    }

    public function currentPhase(): Phase
    {
        return $this->currentPhase;
    }

    public function currentStep(): ?Step
    {
        return $this->currentStep;
    }

    public function setPhase(Phase $phase, ?Step $step = null): void
    {
        $this->currentPhase = $phase;
        $this->currentStep = $step;
    }

    /**
     * Rule 310 — which of the four states the turn is in, **derived and never
     * stored**.
     *
     * Two axes, each read from the one fact that defines it, and neither ever
     * written down: 309.1 makes Open/Closed the length of the Chain, 308.1
     * makes Neutral/Showdown the *existence of a Showdown or Combat*. A stored
     * copy of either could contradict its source; this cannot.
     *
     * **The Showdown axis gained its producer with the task-06 slice**, and it
     * entered the derivation rather than sitting beside it — which is what
     * `TurnState`'s own docblock demanded, for the reason it gave: two axes
     * computed in two places would eventually disagree about one turn.
     */
    public function turnState(): TurnState
    {
        $closed = !$this->chain->isEmpty();

        if ($this->showdown !== null) {
            return $closed ? TurnState::ShowdownClosed : TurnState::ShowdownOpen;
        }

        return $closed ? TurnState::NeutralClosed : TurnState::NeutralOpen;
    }

    /**
     * 341 / 461 — the Showdown or Combat in progress, or `null` when none is.
     *
     * **One at a time by construction**, and two rules ask for exactly that: 462 only opens a
     * Combat when there is "no Showdown or Combat ongoing at any other Battlefield", and
     * 323.11/323.12 have the Turn Player pick *one* Battlefield. Same shape as the Chain, and the
     * same reasoning (330.1).
     */
    public function showdown(): ?Showdown
    {
        return $this->showdown;
    }

    /**
     * 344 / 466.1 — a Showdown (or a Combat opening with one) begins at a Battlefield.
     *
     * It **refuses to replace one in progress** rather than overwriting it, for the reason above:
     * a second Showdown is a rule violation (462), not a later state. A `LogicException` and not a
     * `RefusalCode`, same stance as `grantFocus()` — no player action can reach it, only engine
     * code that skipped a Cleanup.
     */
    public function beginShowdown(Showdown $showdown): void
    {
        if ($this->showdown !== null) {
            throw new \LogicException(sprintf(
                'Rule 462: a Showdown is already in progress at Battlefield %d.',
                $this->showdown->battlefieldIndex,
            ));
        }

        $this->battlefieldAt($showdown->battlefieldIndex);
        $this->showdown = $showdown;
    }

    /**
     * 348 — the Showdown closed, so nobody holds Focus any more (313.5 once the state turns
     * Neutral again, and 347.2.a the instant the last pass lands).
     *
     * Separate from `endShowdown()` because the two moments are separate: a **Combat** Showdown
     * closes while the Combat carries on into its Damage Step, so the Focus has to go without the
     * Showdown object going with it.
     */
    public function clearFocus(): void
    {
        $this->priority->loseFocus();
    }

    /**
     * 472 — has this Battlefield already Scored this turn? See the property `#470`.
     */
    public function hasScoredThisTurn(int $battlefieldIndex): bool
    {
        return in_array($battlefieldIndex, $this->scoredThisTurn, true);
    }

    /** 473 — a Score happened here; 472 bars any second one until the turn changes. */
    public function markScoredThisTurn(int $battlefieldIndex): void
    {
        if (!$this->hasScoredThisTurn($battlefieldIndex)) {
            $this->scoredThisTurn[] = $battlefieldIndex;
        }
    }

    /** 348 / 468.7 — the Showdown closes, or the Combat ends. The turn returns to a Neutral State. */
    public function endShowdown(): void
    {
        $this->showdown = null;
        // 313.5 — no player has Focus in a Neutral State, and the state has just become one.
        // Cleared here rather than left to `focusIndex()`'s guard alone, so that a serialized board
        // never carries a Focus the rules say nobody holds. The guard stays: two places telling the
        // same truth is what keeps 313.5 true for a board built by `fromArray()` too.
        $this->priority->loseFocus();
    }

    /**
     * **482.1 — un effet commence à s'appliquer**, et il prend le dernier rang de la liste.
     *
     * C'est là, et uniquement là, que le timestamp de la 482 se fabrique : « *When an effect begins
     * applying, it establishes a time…* », et la 482.1.a en fait une comparaison relative. Ajouter
     * à la fin d'une liste ordonnée **est** cette comparaison — voir la propriété
     * `#effets-actifs`.
     */
    public function addActiveEffect(ActiveEffect $effect): void
    {
        $this->activeEffects[] = $effect;
    }

    /**
     * **438.3 — remplacer un effet actif par sa valeur réduite, ou le retirer** (`null`, 438.3.a),
     * à sa place dans la liste : l'ordre de pose est l'ordre de la 482, et un Prevent décrémenté ne
     * change pas de rang (`ModifierOperation` `#prevent`). Comparé par IDENTITÉ — deux effets de
     * même contenu posés par deux sorts sont deux effets.
     */
    public function replaceActiveEffect(ActiveEffect $old, ?ActiveEffect $new): void
    {
        foreach ($this->activeEffects as $index => $effect) {
            if ($effect !== $old) {
                continue;
            }

            if ($new === null) {
                array_splice($this->activeEffects, $index, 1);
            } else {
                $this->activeEffects[$index] = $new;
            }

            return;
        }

        throw new \LogicException('Rule 438.3: the active effect to replace is not on the board.');
    }

    /**
     * <a id="compteur-de-tokens"></a>
     * **119 — le rang du PROCHAIN token créé sur ce plateau**, consommé par le geste qui le crée.
     *
     * ```
     * 119. Each physical copy of a card is a separate Game Object.
     * ```
     *
     * **Il compte les tokens CRÉÉS et non les tokens PRÉSENTS**, et c'est toute la raison d'être du
     * champ : la 186.1 fait cesser d'exister un token qui atteint une Non-Board Zone, donc un
     * plateau qui vient d'en perdre un ne porte plus rien qui dise qu'il a existé. Un compteur
     * dérivé des objets présents rendrait alors un rang **déjà donné**, et la 119 ferait de deux
     * objets distincts un seul identifiant — le défaut que la task-43 tranche 2 a payé une fois
     * (`.agent/mesures.md#la-collision-didentifiants`), invisible jusqu'au jour où une carte le
     * rendait atteignable.
     *
     * **Il est sur le PLATEAU et non par siège**, à l'inverse du compteur de mise en place
     * (`RiftboundGameSetup`, clefé par `(siège, carte)`) : ce qu'il garantit est l'unicité d'un
     * identifiant dans une partie, et deux sièges qui compteraient chacun de leur côté se
     * croiseraient au premier token que les deux créeraient (`Recruit` est dans onze listes du
     * corpus). Un compteur unique n'a pas cette question à se poser.
     */
    /** 440.2 — combien de tokens la partie a créés, sans en consommer un ordinal. */
    /** `#lhorloge-du-mode` — inerte tant qu'aucun temps n'est déclaré. */
    public function clock(): ModeClock
    {
        return $this->clock;
    }

    /**
     * `#lhorloge-du-mode` — **le temps atteint, DÉCLARÉ** (⚖️ E3-4) : par l'action de session `declare_time_reached`
     * (le tour en cours et son Turn Player) ou par l'option `clock` d'un scénario (un tour à venir). Une seule fois : une
     * horloge déjà déclarée, une horloge inerte passée ici, ou un tour déjà fini lèvent.
     */
    public function declareTime(ModeClock $declared): void
    {
        $turn = $declared->timeReachedTurn();
        if (!$this->clock->isInert() || $turn === null || $turn < $this->turnNumber) {
            throw new \LogicException(sprintf(
                'A mode clock is declared once, at a turn not yet over: turn %s on turn %d.',
                $turn ?? 'none',
                $this->turnNumber,
            ));
        }

        $this->clock = $declared;
    }

    /** Les paramètres du mode de cette partie, sous la règle d'overtime que l'horloge a fixée (la standard sinon). */
    public function modeParameters(): ModeParameters
    {
        return ModeParameters::of($this->mode, $this->clock->overtimeRule() ?? OvertimeRule::Standard408_2);
    }

    /**
     * `#lhorloge-du-mode` — **la fin d'un tour, comptée** (task 3.3), appelée par l'Expiration Step quand le Cleanup
     * n'a pas conclu la partie. Une horloge inerte, ou armée pour un tour à venir, ne bouge pas. Le tour du déclarant
     * fini ouvre le compte des tours supplémentaires ; le dernier fini, {@see OvertimeVerdict} tranche : une victoire
     * ou une nulle terminent la partie ici, une égalité sous la variante à élimination directe passe en mort subite
     * (`checkVictoryCondition()`).
     */
    public function endTurnOnTheClock(): void
    {
        $turn = $this->clock->timeReachedTurn();
        if ($this->gameOver || $turn === null || $turn > $this->turnNumber || $this->clock->isExpired()) {
            return;
        }

        $mode = $this->modeParameters();
        $this->clock = $this->clock->afterTurnEnded($mode);
        if (!$this->clock->isExpired()) {
            return;
        }

        $verdict = OvertimeVerdict::of($mode, $this->pointsBySeat());
        if ($verdict->suddenDeath) {
            return;
        }

        $this->gameOver = true;
        $this->winnerIndex = $verdict->winner;
        $this->clock = $this->clock->endedAs($mode->overtime->ending());
    }

    /** @return list<int> */
    private function pointsBySeat(): array
    {
        return array_map(static fn (Player $player): int => $player->points(), $this->players);
    }

    public function tokensCreated(): int
    {
        return $this->tokensCreated;
    }

    public function nextTokenOrdinal(): int
    {
        return $this->tokensCreated++;
    }

    /**
     * Tous les effets qui s'appliquent encore, du plus ancien au plus récent (482.3).
     *
     * @return list<ActiveEffect>
     */
    public function activeEffects(): array
    {
        return $this->activeEffects;
    }

    /**
     * Ceux qui visent cet objet, dans le même ordre — la question que le `LayersResolver` pose.
     *
     * **Un filtre et pas un index** : le nombre d'effets actifs d'une partie de ce moteur se compte
     * sur les doigts (aucune carte du corpus n'en pose plus d'un par résolution), et un index par
     * cible serait une seconde structure à tenir d'accord avec la liste — celle-là même dont
     * l'ordre porte la règle.
     *
     * @return list<ActiveEffect>
     */
    public function activeEffectsOn(string $instanceId): array
    {
        return array_values(array_filter(
            $this->activeEffects,
            static fn (ActiveEffect $effect): bool => $effect->targetInstanceId === $instanceId,
        ));
    }

    /**
     * **317.2.c — « *All "this turn" effects expire simultaneously.* »**
     *
     * « Simultanément » est tenu par la forme : un seul `array_filter` retire toute la durée d'un
     * coup, donc aucun effet ne peut être lu dans un plateau où un autre de la même durée aurait
     * déjà disparu. Un retrait un par un rendrait le même plateau final et serait une seconde façon
     * de lire la règle — celle qui deviendrait fausse au premier effet qui en observe un autre.
     *
     * @return list<ActiveEffect> ceux qui sont partis, pour la narration du pas
     */
    public function expireActiveEffects(EffectDuration $duration): array
    {
        $expired = [];
        $kept = [];

        foreach ($this->activeEffects as $effect) {
            if ($effect->duration === $duration) {
                $expired[] = $effect;

                continue;
            }

            $kept[] = $effect;
        }

        $this->activeEffects = $kept;

        return $expired;
    }

    /**
     * **391 — les capacités retardées qui attendent encore**, dans l'ordre de pose.
     *
     * @return list<DelayedAbility>
     */
    public function delayedAbilities(): array
    {
        return $this->delayedAbilities;
    }

    /**
     * **391.4 — inscrire une capacité retardée**, ce que le pas `delayed` d'une résolution fait et
     * rien d'autre : « *The time that the Delayed Passive Ability applies will be recognized in the
     * effect that initiates it.* »
     *
     * L'identifiant est dérivé d'un compteur **monotone** et jamais de la taille de la liste : une
     * entrée `first` retirée libérerait sinon son rang, et un lecteur qui aurait mémorisé
     * l'identifiant lirait une autre capacité.
     */
    public function addDelayedAbility(
        int $controllerIndex,
        EffectAddress $address,
        int $stepIndex,
        DelayedWindow $window,
        DelayedQuantifier $quantifier,
        ?string $boundToInstanceId = null,
        // schéma 1.52 — ce que l'effet retardé VISE, distinct de ce que le déclencheur SURVEILLE
        // ({@see DelayedAbility} `#surveille-et-vise`).
        ?string $targetInstanceId = null,
        // schéma 1.94 — le lieu que la capacité génératrice a noté ({@see DelayedAbility} `#le-lieu-note`).
        ?string $notedLocation = null,
        // schéma 1.96 — les départs d'un « *the next N times* » ({@see DelayedAbility} `#n-fois`).
        ?int $remaining = null,
    ): DelayedAbility {
        $entry = new DelayedAbility(
            sprintf('d:%d', $this->delayedAbilitiesPosted++),
            $controllerIndex,
            $address,
            $stepIndex,
            $window,
            $quantifier,
            $boundToInstanceId,
            $targetInstanceId,
            $notedLocation,
            $remaining,
        );

        $this->delayedAbilities[] = $entry;

        return $entry;
    }

    /**
     * **391 — l'entrée a servi, et son quantificateur dit « une fois »** : elle quitte le plateau.
     *
     * Retirer un identifiant absent est **silencieux et voulu** : deux lecteurs peuvent consommer
     * la même entrée dans le même pas (une carte qui entre prête *et* dont le coût était remisé),
     * et faire lever le second ferait d'un ordre d'appel une règle de jeu.
     */
    /**
     * **391.2 — l'entrée « *the next N times* » est partie `$fired` fois** ({@see DelayedAbility} `#n-fois`) : son
     * compte décroît, et elle quitte le plateau à zéro. À sa place dans la liste, pour garder l'ordre de pose.
     */
    public function spendDelayedAbility(string $id, int $fired): void
    {
        $kept = [];

        foreach ($this->delayedAbilities as $entry) {
            $entry = $entry->id === $id ? $entry->spent($fired) : $entry;

            if ($entry !== null) {
                $kept[] = $entry;
            }
        }

        $this->delayedAbilities = $kept;
    }

    public function removeDelayedAbility(string $id): void
    {
        $this->delayedAbilities = array_values(array_filter(
            $this->delayedAbilities,
            static fn (DelayedAbility $entry): bool => $entry->id !== $id,
        ));
    }

    /**
     * **317.2.c — la fenêtre se referme**, au même 3d que les effets « *this turn* ».
     *
     * **Le filtre est arrivé AVEC la seconde valeur** (task-90) : `until_next_main_phase`
     * ({@see DelayedWindow} `#deux-valeurs`) est la seule fenêtre du corpus qui **traverse** un
     * tour, donc la seule que ce pas ne doit pas refermer. Tant que l'énumération n'en portait
     * qu'une, écrire la comparaison aurait été une tautologie — ce que le docblock de la task-86
     * disait, et ce qui a cessé d'être vrai exactement quand il l'annonçait.
     *
     * « Simultanément » est tenu par la forme, comme pour `expireActiveEffects()` : la liste est
     * remplacée d'un coup, donc aucune entrée ne peut être lue dans un plateau où une autre aurait
     * déjà disparu.
     *
     * @return list<DelayedAbility> celles qui sont parties
     */
    public function expireDelayedAbilities(): array
    {
        $expired = [];
        $kept = [];

        foreach ($this->delayedAbilities as $entry) {
            if ($entry->window === DelayedWindow::ThisTurn) {
                $expired[] = $entry;

                continue;
            }

            $kept[] = $entry;
        }

        $this->delayedAbilities = $kept;

        return $expired;
    }

    /**
     * **124.1** — cet objet a franchi la ligne Board / Non-Board, donc plus rien ne le modifie.
     *
     * ```
     * 124.1. Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
     *        Modifications of all kinds cease to be tracked on it in all capacities.
     * ```
     *
     * C'est la même règle que `CardInstance::moveTo()` applique aux dégâts, et son docblock
     * annonçait celle-ci mot pour mot (« *le reste rejoint les dégâts quand il aura un
     * producteur* ») : un effet actif est ce producteur. Elle est appelée **du Cleanup** et non de
     * `moveTo()`, parce qu'une `CardInstance` ne connaît pas le plateau (§7.3) — voir
     * `Cleanup` `#effets-tombes` pour pourquoi le ménage est le bon endroit et non un pis-aller.
     */
    public function dropActiveEffectsOn(string $instanceId): void
    {
        $this->activeEffects = array_values(array_filter(
            $this->activeEffects,
            static fn (ActiveEffect $effect): bool => $effect->targetInstanceId !== $instanceId,
        ));
    }

    /**
     * 420.3 / 423.1.a — the resolution that stopped to ask, or `null` when none has.
     *
     * Read **first** by everything that asks "who is awaited": a suspended resolution is deeper
     * than a Pending item and than Priority, because 340.1 says nothing else happens inside a
     * resolution. See `SuspendedResolution` `#pourquoi`.
     */
    public function suspendedResolution(): ?SuspendedResolution
    {
        return $this->continuations->suspendedResolution();
    }

    /**
     * <a id="une-question-ouverte"></a>
     * **340.1 — une question est-elle OUVERTE en tête de pile ?** Une frame PARQUÉE (420.3 + 359.3,
     * `SuspendedResolution` `#parquee`) n'en est pas une : elle laisse la Chain avoir le sol le temps
     * que le sort qu'elle a joué soit posé, résolu et sorti (task-161, `Kai'Sa`). Les gardes « une
     * autre question est ouverte » et « la Chain peut résoudre » lisent CE prédicat.
     */
    public function hasOpenQuestion(): bool
    {
        $head = $this->continuations->suspendedResolution();

        return $head !== null && !$head->isParked();
    }

    /**
     * <a id="une-resolution-en-cours"></a>
     * **321 (task-175) — une RÉSOLUTION est-elle arrêtée en tête de pile ?** Une question posée pendant
     * qu'un effet résout (et non sur un item Pending, `SuspensionStage::onAPendingItem()`), répondue ou
     * non : « *while Chain Items are Resolving, a Cleanup cannot occur* », donc une capacité qui part pendant ce temps
     * attend dans `pendingTriggers` au lieu d'être posée sur la Chain (`RiftboundTriggerDetector`
     * `#pas-pendant-une-resolution`). Une frame PARQUÉE n'en est pas une : c'est la Chain qui a le sol.
     */
    /**
     * <a id="une-carte-en-cours-de-jeu"></a>
     * **357 / 358 / 383.3 — une CARTE est-elle en train d'être jouée ?** (task-185) — l'item le plus ancien
     * de la Chain encore Pending est une carte et non une capacité : son contrôleur paie ses coûts
     * (357), et ce qui part pendant ce paiement — la Deathknell de l'unité tuée pour payer un coût
     * additionnel (`Sacrifice`, `Glasc Mixologist`) — attend dans `pendingTriggers` que la carte soit
     * finalisée. Poser une capacité par-dessus un jeu inachevé le laissait sans personne pour le finir.
     */
    public function aCardIsBeingPlayed(): bool
    {
        $item = $this->chain()->oldestPending();

        return $item !== null && $item->kind !== \App\Plugin\Riftbound\Game\Chain\ChainItemKind::Ability;
    }

    public function resolutionInProgress(): bool
    {
        $head = $this->continuations->suspendedResolution();

        return $head !== null && !$head->isParked() && !$head->stage->onAPendingItem();
    }

    /**
     * `#une-question-ouverte` — la frame PARQUÉE en tête a-t-elle vu SORTIR de la Chain le sort
     * qu'elle attendait ? C'est alors au moteur de reprendre la résolution extérieure.
     */
    public function parkedResolutionIsReleased(): bool
    {
        $head = $this->continuations->suspendedResolution();

        if ($head === null || !$head->isParked()) {
            return false;
        }

        foreach ($this->chain()->items() as $item) {
            if ($item->instanceId === $head->awaitsChainItem) {
                return false;
            }
        }

        return true;
    }

    /**
     * **La PILE elle-même** (`#une-pile`), pour ce qui a besoin de plus que sa tête.
     *
     * Trois lecteurs et pas un de plus : la sérialisation, `PlayCard` (qui empile et dépile), et la
     * MESURE — la profondeur maximale d'une partie est un chiffre que la task-124 publie, jamais
     * une borne que ce moteur se donnerait.
     */
    public function continuations(): Continuations
    {
        return $this->continuations;
    }

    /**
     * A resolution stops here, and the board remembers where.
     *
     * **A second one is refused rather than nested** (`#suspended`): 340.1 and 321 together make
     * two concurrent resolutions impossible, so an engine that got here twice has lost the thread —
     * a `LogicException` and not a rule refusal, the distinction this repo keeps everywhere.
     */
    public function suspendResolution(SuspendedResolution $suspended): void
    {
        $head = $this->continuations->suspendedResolution();

        // <a id="le-refus-a-retreci"></a>
        // **Le refus n'a pas disparu, il s'est resserré sur ce qu'il a toujours voulu dire.**
        // 340.1 et 321 rendent impossibles deux résolutions ouvertes *au même moment* ; ce qui
        // n'est pas impossible depuis la 420.3 est qu'une résolution soit **parquée** pendant
        // qu'un sort qu'elle a joué résout ({@see SuspendedResolution} `#parquee`). Une tête
        // parquée admet donc une frame de plus — c'est la pile —, et une tête qui pose ENCORE une
        // question n'en admet aucune : l'engin aurait perdu le fil, et c'est une `LogicException`
        // et non un refus de règle.
        if ($head !== null && !$head->isParked()) {
            throw new \LogicException(sprintf(
                'Rule 340.1: chain item "%s" cannot suspend while "%s" already has.',
                $suspended->instanceId,
                $head->instanceId,
            ));
        }

        $this->continuations = $this->continuations->pushed($suspended);
    }

    /**
     * **420.3 / 359.3 — la résolution PARQUE et laisse le sort qu'elle vient de jouer *linger*.**
     *
     * La seule façon dont une frame s'empile sans qu'aucune question ne soit ouverte : ce que la
     * frame attend est la SORTIE de Chain d'un item, pas la réponse d'un siège (`#le-refus-a-retreci`).
     */
    public function parkResolution(SuspendedResolution $parked): void
    {
        $this->continuations = $this->continuations->pushed($parked);
    }

    /** 423.1.a — one designation answered; the resolution resumes when none is left. */
    public function answerSuspendedResolution(): void
    {
        $head = $this->continuations->suspendedResolution();

        if ($head === null) {
            return;
        }

        $this->continuations = $this->continuations->withHead($head->answered());
    }

    /**
     * **437.1.a — « *any number of them* » : le contrôleur garde le reste et la question se referme.**
     *
     * La seule façon de fermer un arrêt SANS l'avoir épuisé, et elle n'a qu'un occupant : la
     * prédiction est la seule question de ce moteur dont le règlement écrive que renoncer est une
     * réponse (la 423.4 impose l'inverse pour une défausse). L'arrêt reste **posé** avec son rang —
     * c'est `resumeResolution()` qui l'efface, au pas suivant — sans quoi le moteur ne saurait plus
     * où reprendre.
     */
    public function keepTheRestOfTheSuspendedResolution(): void
    {
        $head = $this->continuations->suspendedResolution();

        if ($head === null) {
            return;
        }

        $this->continuations = $this->continuations->withHead($head->allAnswered());
    }

    /**
     * The resolution has run to its end (or been undone) and nothing is suspended any more.
     *
     * Idempotent on purpose: `PlayCard::resolveTopItem()` clears on every completed resolution
     * rather than only on the ones it resumed, so a board cannot keep a suspension whose item has
     * left the Chain — the state that would make `awaitedSeat()` wait on nobody, forever.
     */
    public function clearSuspendedResolution(): void
    {
        if ($this->continuations->suspendedResolution() === null) {
            return;
        }

        $this->continuations = $this->continuations->popped();
    }

    /**
     * <a id="la-frame-de-litem-qui-finit"></a>
     * **La frame que l'item qui vient de finir avait posée, et JAMAIS celle d'un autre.**
     *
     * `clearSuspendedResolution()` est idempotent et appelé sur **toute** résolution qui va à son
     * terme, pour que « une suspension ne survit jamais à l'item qui l'a posée » soit vraie par
     * construction. Sur une pile, cette phrase se lit autrement : ce qu'il faut dépiler est la
     * frame de CET item, et une frame PARQUÉE en dessous appartient à un autre — c'est même
     * exactement ce qu'une frame parquée est ({@see SuspendedResolution} `#parquee`).
     *
     * Dépiler une tête parquée ferait perdre la résolution extérieure d'un `play:spell` : le sort
     * finirait, et ce qui l'avait joué ne reprendrait jamais.
     */
    public function clearFinishedResolution(): void
    {
        $head = $this->continuations->suspendedResolution();

        if ($head === null || $head->isParked()) {
            return;
        }

        $this->continuations = $this->continuations->popped();
    }

    /**
     * **383.3.d — les capacités qui sont parties et attendent leur ORDRE**, ou une file vide.
     *
     * Read **before** the Chain and after a suspended resolution by everything that asks "who is
     * awaited": these abilities are not on the Chain yet (325), so nothing about the Chain can
     * describe them, and the seat that must answer is the one 383.3.d.1 reaches first. See
     * {@see PendingTriggers} `#pourquoi-le-plateau`.
     */
    public function pendingTriggers(): PendingTriggers
    {
        return $this->pendingTriggers;
    }

    /**
     * What is left to place, after an order was chosen or an ability was pushed onto the Chain.
     *
     * <a id="pas-de-garde-de-second-depot"></a>
     * **No "refuse a second staging" guard, unlike `suspendResolution()`** — and the difference is
     * a rule rather than an oversight. A resolution is singular by construction (340.1 forbids
     * anything else happening inside one), so a second one arriving means the engine has lost the
     * thread and a `LogicException` is the honest answer. A queue of triggers is not: the placer
     * **owns** it and rewrites it on every pass — that is how it shrinks. Refusing an overwrite
     * here would refuse the normal case.
     *
     * The invariant that *is* worth guarding lives one layer up, in
     * `RiftboundTriggerDetector::detect()`: draining the event queue while a batch is still
     * unanswered would lose that batch, because the facts behind it are gone (`#transitoire`).
     */
    public function setPendingTriggers(PendingTriggers $pending): void
    {
        $this->pendingTriggers = $pending;
    }

    /** Rule 330 — the Chain exists only while an item is on it, so "empty" and "no Chain" are one question. */
    public function chainIsEmpty(): bool
    {
        return $this->chain->isEmpty();
    }

    /** Rule 330.2 — onto the existing Chain, which is the only one there is (`Chain` docblock `#unique`). */
    public function pushChainItem(ChainItem $item): void
    {
        $this->chain->push($item);
    }

    /** Rules 340.1/340.4 — the newest item: the one that resolves next, and whose controller gains Priority. */
    public function topChainItem(): ?ChainItem
    {
        return $this->chain->top();
    }

    /**
     * <a id="litem-qui-resout"></a>
     * **340.1 / 389.1 / 402.2 — l'item qui RÉSOUT**, quand une branche réflexe Pending a été posée au-dessus de lui
     * pendant sa résolution (task-207) : le plus récent item FINALISÉ, le plus récent tout court sinon. Un Reflexive
     * Trigger posé derrière une question (« *Then you may do this* » : la réponse exécute le rang, la reprise finit
     * la résolution) se retrouve en tête AVANT la reprise — `topChainItem()` y aurait lu la branche, qui partage
     * l'instance de son origine, et l'aurait retirée à la place du sort.
     */
    public function resolvingChainItem(): ?ChainItem
    {
        foreach (array_reverse($this->chain->items()) as $item) {
            if ($item->status() === ChainItemStatus::Finalized) {
                return $item;
            }
        }

        return $this->chain->top();
    }

    /**
     * Rule 340.1 — the newest Finalized item leaves the Chain to resolve.
     *
     * **Emptying the Chain drops Priority with it** (340.2: "play proceeds in
     * an Open State"). Nobody carries a Closed State's Priority out into an
     * Open one — 312.2.a hands it back to the Turn Player from the position
     * itself, so a stored holder surviving here could only be a stale one
     * contradicting the state.
     */
    public function popChainItem(): ?ChainItem
    {
        $item = $this->chain->pop();

        if ($this->chain->isEmpty()) {
            $this->priority->grantPriorityTo(null);
        }

        return $item;
    }

    /**
     * Rule 337.2 — **that item** resolves immediately, and it is not necessarily the top one.
     *
     * 340.1's LIFO (`popChainItem()`) is the normal path and stays the normal path. This is the
     * exception the rule names in so many words: "If, after finalizing the Chain Item, **that
     * item** is a Unit, Gear, or an ability that Adds resources, **it** resolves immediately". A
     * Triggered Ability detected while a card was still waiting to be paid for (445) sits ON TOP
     * of that card, so resolving the top would resolve the wrong item — see `PlayCard` `#337-2`.
     *
     * Priority is dropped with the last item for the same reason `popChainItem()` drops it (340.2).
     */
    public function removeChainItem(ChainItem $item): ?ChainItem
    {
        $removed = $this->chain->remove($item);

        if ($this->chain->isEmpty()) {
            $this->priority->grantPriorityTo(null);
        }

        return $removed;
    }

    /**
     * §50 — something just happened that a Triggered Ability could be listening for.
     *
     * The queue is transient: see `$events` `#transitoire` for why it is never serialized.
     */
    /**
     * **383.4.g.1 — une activation, crié au détecteur et JAMAIS au registre du tour** (task-159) :
     * « *as if they had fulfilled the named part of the condition* » ne fait pas qu'un Conquer ait eu
     * lieu, donc aucun compte de la 383.1 ne doit le voir (`EmittedEvent` `#une-activation`).
     */
    public function emitActivation(EmittedEvent $event): void
    {
        if ($event->activatedFor === []) {
            throw new \LogicException('Rule 383.4.g.1: an activation names the sources it activates.');
        }

        $this->events[] = $event;
    }

    public function emit(EmittedEvent $event): void
    {
        $this->events[] = $event;
        // 425.1 / 428 — `#ce-que-le-pas-a-montre`.
        $this->noteShown($event);
        // 383.1 — le registre du tour compte des FAITS, donc il se remplit ici et jamais au
        // placement du déclenchement (`TurnLedger` `#a-lemission`). C'est le seul site d'émission
        // du moteur, ce qui est ce qui rend le compte complet sans qu'aucun appelant y pense.
        // 315 (task-180, 1.77) — la phase est notée au même geste (`TurnLedger` `#la-phase-dun-fait`).
        $this->turnLedger->append($event, $this->currentPhase);
    }

    /** `#ce-que-le-pas-a-montre` — une révélation ou un bannissement, noté pour le payload du pas. */
    private function noteShown(EmittedEvent $event): void
    {
        $kind = match ($event->event) {
            GameEvent::Reveal => 'reveal',
            GameEvent::Banish => 'banish',
            default => null,
        };
        if ($kind === null) {
            return;
        }

        $ids = $kind === 'reveal' ? $event->participantInstanceIds : [$event->sourceInstanceId];
        $cards = [];
        foreach ($ids as $instanceId) {
            $card = $instanceId === null ? null : $this->findCard($instanceId);
            if ($card !== null) {
                $cards[] = ['instanceId' => $card->instanceId, 'cardId' => $card->cardId];
            }
        }

        if ($cards !== []) {
            $this->shownRecorded[] = ['kind' => $kind, 'seat' => $event->seatIndex, 'cards' => $cards];
        }
    }

    /**
     * **Ce qui s'est produit ce tour** (383.1.b) — voir la propriété `#registre-du-tour`.
     *
     * Lire n'est pas consommer, comme `pendingEvents()` et à la différence de `drainEvents()` : un
     * compte ne fait partir aucune capacité.
     */
    public function turnLedger(): TurnLedger
    {
        return $this->turnLedger;
    }

    /**
     * Everything emitted since the last drain, **and the queue is emptied by the reading**.
     *
     * Reading and emptying are one operation on purpose: two detectors, or one detector called
     * twice, would otherwise fire the same ability twice, and nothing about the board would say so.
     *
     * @return list<EmittedEvent> in emission order — 383.3.d.1 orders the ABILITIES that answer,
     *                            never the facts that provoked them
     */
    public function drainEvents(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }

    /**
     * <a id="un-acte"></a>
     * **383.4.e.2.a — un identifiant d'ACTE neuf** (task-227, `EmittedEvent` `#un-acte`) : les faits qu'un même geste
     * produit ensemble le partagent, et un écouteur de groupe part une fois pour eux. Seul le détecteur le compare, dans
     * le même drain : il n'a pas à survivre à un snapshot, et ne le fait pas.
     */
    public function newAct(): int
    {
        return ++$this->acts;
    }

    /** Is anything waiting to be read? Asked by tests and by the serialization guard, not by the engine. */
    public function hasPendingEvents(): bool
    {
        return $this->events !== [];
    }

    /**
     * Ce qui attend, **sans le consommer** — le pendant lisant de `hasPendingEvents()`.
     *
     * <a id="lire-n-est-pas-consommer"></a>
     * **Lire n'est pas consommer, et c'est toute la différence avec `drainEvents()`** : celui-là est
     * le geste du détecteur et de lui seul, une fois par pas, parce que deux drains feraient partir
     * deux fois la même capacité. Compter ce qui attend n'en fait partir aucune.
     *
     * Ses lecteurs sont ceux de `hasPendingEvents()` — un test, et le runner de scénarios rejouables
     * qui n'a **aucun** détecteur à faire tourner (il court sans base de données,
     * `GameScenarioRunner` `#cout-declare`), donc pour qui la file est la seule trace qu'un
     * événement a été crié.
     *
     * @return list<EmittedEvent> dans l'ordre d'émission, comme `drainEvents()`
     */
    public function pendingEvents(): array
    {
        return $this->events;
    }

    /**
     * The Chain itself — for the FEPR process (337-340), which is the only
     * thing that walks its items.
     *
     * It is exposed rather than mirrored method by method because `ChainProcess`
     * asks questions no other caller has ("the oldest Pending item", "how many
     * players have passed in sequence") and each would otherwise become a
     * delegation on a class that has too many already.
     */
    public function chain(): Chain
    {
        return $this->chain;
    }

    /**
     * Rule 312 — the seat holding Priority, or `null` when nobody does (312.1.b).
     *
     * **Stored when the Chain moves it, derived when the position grants it.**
     * 312.2.c/d shuffle Priority around a Chain in a way nothing can
     * recompute, so it has to be recorded; 312.2.a, on the other hand, grants
     * it to the Turn Player *because of where the turn is* — "when the turn is
     * in a Neutral Open State during their Main Phase" — which is a fact about
     * the board and would be a duplicate if written down. The two cannot
     * disagree, because the stored one is cleared the moment the Chain empties
     * (`popChainItem()`).
     */
    public function priorityIndex(): ?int
    {
        $held = $this->priority->priorityIndex();
        if ($held !== null) {
            return $held;
        }

        return $this->turnState() === TurnState::NeutralOpen && $this->currentPhase === Phase::Main
            ? $this->turnPlayerIndex
            : null;
    }

    /** Rule 312.3 — Priority is created if nobody has it, otherwise taken; `null` takes it from everyone. */
    public function grantPriorityTo(?int $seatIndex): void
    {
        if ($seatIndex !== null) {
            $this->player($seatIndex);
        }

        $this->priority->grantPriorityTo($seatIndex);
    }

    /**
     * Rule 313 — the seat holding Focus, and **313.5 enforced on the way out**.
     *
     * In a Neutral State no player has Focus, so this answers `null` there
     * whatever was recorded — a guard rather than a formality since task-06,
     * because a Showdown State is now reachable and the two answers differ.
     *
     * It is kept **beside** `endShowdown()`'s clearing rather than instead of
     * it: one keeps a serialized board from ever carrying a Focus the rules
     * forbid, the other makes a board rebuilt by `fromArray()` answer right
     * whatever it was handed.
     */
    public function focusIndex(): ?int
    {
        return $this->turnState()->isNeutral() ? null : $this->priority->focusIndex();
    }

    /**
     * Rule 313.2 — a seat gains Focus, and Priority with it.
     *
     * **Refused in a Neutral State**: 313.5 does not say Focus is cleared
     * there, it says no player has it, so granting one would be writing a
     * state the rules forbid. The refusal is a `LogicException` and not a
     * `RefusalCode` on purpose — no player action can reach it, only engine
     * code that granted Focus before opening the Showdown that allows it.
     *
     * That ordering is a real trap and `CombatProcess::open()` documents it
     * from its own end: `beginShowdown()` first, `grantFocus()` second.
     */
    public function grantFocus(int $seatIndex): void
    {
        $this->player($seatIndex);

        if ($this->turnState()->isNeutral()) {
            throw new \LogicException(sprintf(
                'Rule 313.5: no player has Focus in a %s state.',
                $this->turnState()->value,
            ));
        }

        $this->priority->gainFocus($seatIndex);
    }

    /**
     * Rule 313.4 / 312.1.a — may this seat take a Discretionary Action, as far
     * as Priority and Focus are concerned?
     *
     * Focus alone never suffices (313.4), which is why this reads Priority and
     * only Priority. Timing (309.1.a) and cost (445) are other refusals, in
     * other places.
     */
    public function mayTakeDiscretionaryActions(int $seatIndex): bool
    {
        return $this->priorityIndex() === $seatIndex;
    }

    /**
     * Rule 306: the Turn Player changes when they reach the End of all
     * Phases of their turn, and rule 317.3 names the moment: the next player
     * with their Turn queued becomes the Turn Player.
     *
     * **317.2.d used to be folded in here and no longer is.** This method
     * cleared the outgoing Turn Player's Energy and Power on its way out,
     * which reads plausibly and says something the rule does not: 317.2.d
     * empties EVERY player's Rune Pool, and it does so as an instruction of
     * the Expiration Step, not as part of the handover. `ExpireTurn` now
     * carries it, one step earlier and for both seats. Nothing could have
     * caught the difference — no Rune Pool is ever non-empty yet — which is
     * exactly why it is written down rather than quietly fixed.
     */
    public function advanceToNextTurn(): void
    {
        // 737 — un tour inséré passe devant l'alternance ; la file épuisée, la boucle de la 736
        // reprend depuis le dernier tour pris (`#la-file-des-tours`).
        // 738 — `#le-tour-insere` : tiré d'une file d'au moins deux, le tour est inséré.
        $this->additionalTurn = count($this->turnQueue) >= 2;
        $this->turnPlayerIndex = $this->turnQueue === []
            ? 1 - $this->turnPlayerIndex
            : array_shift($this->turnQueue);
        $this->turnNumber++;
        $this->setPhase(Phase::Awaken);
        // 472 — « once per Battlefield **per turn** », donc l'ardoise se remet à zéro ici et
        // nulle part ailleurs. C'est le seul endroit du moteur qui sache qu'un tour vient de
        // finir, et l'oublier ferait qu'un battlefield scoré une fois ne le serait plus jamais.
        $this->scoredThisTurn = [];
        // 383.1.b — « *the [Nth] time … **each turn*** » : le registre du tour se vide au MÊME
        // endroit et pour la MÊME raison. Les deux ardoises ont le même cycle de vie, donc les
        // séparer ferait deux endroits à tenir d'accord (`TurnLedger` `#pourquoi-stocke`).
        $this->turnLedger->clear();

        // <a id="le-power-depense"></a>
        // 445.1 (schéma 1.72) — le Power dépensé « *this turn* » a le cycle de vie du registre
        // (`Player` `#le-power-depense`), et se vide au même endroit pour la même raison.
        foreach ($this->players as $player) {
            $player->forgetPowerSpent();
        }
    }

    /**
     * **735 — insérer un tour supplémentaire pour ce siège, juste après le tour courant.**
     *
     * Une file vide reçoit le tour inséré PUIS le tour régulier qu'il repousse (`#la-file-des-tours`) :
     * sans ce second, l'alternance repartirait du propriétaire du tour inséré. Une file non vide
     * reçoit le tour EN TÊTE (738). La 487.7 ne se rejoue pas : la rune du second joueur est lue
     * par `hasChannelled()`, pas par le numéro de tour.
     */
    public function insertAdditionalTurn(int $seatIndex): void
    {
        if (!isset($this->players[$seatIndex])) {
            throw new \LogicException(sprintf('Rule 735: seat %d takes no turn in this game.', $seatIndex));
        }

        if ($this->turnQueue === []) {
            $this->turnQueue = [$seatIndex, 1 - $this->turnPlayerIndex];

            return;
        }

        array_unshift($this->turnQueue, $seatIndex);
    }

    /** 371.2.a — `#les-remplacements-optionnels`. */
    public function replacementChoices(): ReplacementChoices
    {
        return $this->replacementChoices;
    }

    /**
     * **736 — les sièges des tours à venir quand la file est déformée**, `[]` quand elle est la boucle.
     *
     * @return list<int>
     */
    public function turnQueue(): array
    {
        return $this->turnQueue;
    }

    /** 738 — `#le-tour-insere`. */
    public function isAdditionalTurn(): bool
    {
        return $this->additionalTurn;
    }

    /**
     * `#ce-que-le-pas-a-montre` — ce que le pas qui a ÉCRIT ce payload a montré.
     *
     * @return list<array{kind: string, seat: int, cards: list<array{instanceId: string, cardId: string}>}>
     */
    public function shownByTheStep(): array
    {
        return $this->shownLoaded;
    }

    /**
     * Rule 117 - the seats that still owe a Mulligan, **in turn order**,
     * because 117 says "In turn order, players perform their Mulligan" and
     * that is the order they must be asked in.
     *
     * Empty means the Setup Process is done and rule 118 may begin. That is
     * the whole question the lifecycle's `begin_play` guard asks, and the
     * reason this returns the queue rather than a boolean: an interface has
     * to name the seat it is waiting on, not merely know that it waits.
     *
     * @return list<int>
     */
    public function seatsAwaitingMulligan(): array
    {
        $awaiting = [];
        foreach ([$this->firstPlayerIndex, 1 - $this->firstPlayerIndex] as $seat) {
            if (!$this->hasMulliganed($seat)) {
                $awaiting[] = $seat;
            }
        }

        return $awaiting;
    }

    public function hasMulliganed(int $seatIndex): bool
    {
        return in_array($seatIndex, $this->mulliganedSeats, true);
    }

    /**
     * Records that a seat has performed rule 117 - called by
     * `PerformMulligan`, which is the single place the rule is carried out,
     * so both the one-shot setup and the seat-by-seat HTTP path record it
     * without either having to remember to.
     *
     * A second Mulligan for one seat is refused rather than ignored: 117
     * gives each player one, and a caller asking twice has lost track of the
     * state rather than requested a legal thing. Silently no-op'ing would
     * let a double-submitted HTTP request redraw a hand.
     */
    public function markMulliganed(int $seatIndex): void
    {
        // Validates the index by the same route every other seat lookup does.
        $this->player($seatIndex);

        if ($this->hasMulliganed($seatIndex)) {
            throw new \LogicException(sprintf('Seat %d has already performed its Mulligan (rule 117).', $seatIndex));
        }

        $this->mulliganedSeats[] = $seatIndex;
    }

    /**
     * Rule 487.7 — how many Runes this seat channels in the Channel Phase it
     * is about to have: the Mode's 2, plus the extra one if this is its first
     * and it is not the First Player.
     *
     * Asked BEFORE `markChannelled()`, and the pairing is deliberate: a
     * method that both answered and recorded would be impossible to call
     * from a simulator that wants to know without acting.
     */
    public function runesToChannel(int $seatIndex, int $perTurn): int
    {
        if ($seatIndex === $this->firstPlayerIndex || $this->hasChannelled($seatIndex)) {
            return $perTurn;
        }

        return $perTurn + $this->mode->extraRuneOnTheDraw();
    }

    public function hasChannelled(int $seatIndex): bool
    {
        return in_array($seatIndex, $this->channelledSeats, true);
    }

    /**
     * Records that a seat has had a Channel Phase.
     *
     * Idempotent, unlike `markMulliganed()`, and the difference is the rule:
     * 117 gives each player exactly one Mulligan, so asking twice is a
     * caller that lost track. A Channel Phase happens every turn — only the
     * FIRST one matters here — so marking it again is the normal case and
     * refusing would make the engine throw on turn 3.
     */
    public function markChannelled(int $seatIndex): void
    {
        $this->player($seatIndex);

        if (!$this->hasChannelled($seatIndex)) {
            $this->channelledSeats[] = $seatIndex;
        }
    }

    /**
     * Rule 417 — how many runes this seat has Recycled **this turn**, by domain.
     *
     * **"This turn", not "all game" — redefined on 2026-08-13 (Raulnet), and the whole-game
     * tally it replaces was measurably wrong twice over.** A recycled rune is a card back in
     * its deck: once the turn ends, its floating Power is lost (317.2.d) and nothing about it
     * can be taken back, so a counter that keeps showing it promises a recovery the rules
     * refuse — which is exactly how the defect was found, clicking a stale icon. And once the
     * deck cycles, a re-channelled rune stayed in the tally while no longer being at the
     * bottom of anything. The tally expires with the rest of the turn's bookkeeping
     * (`ExpireTurn`).
     *
     * A domain nobody has recycled has no entry rather than a zero: what belongs in the tally
     * is what happened. Which domains are worth *showing* is a different question, and the one
     * the Domain Identity answers (103.2.b.2) — so it is answered where the Legend is readable,
     * not here.
     *
     * @return array<string, int>
     */
    public function recycledRunes(int $seatIndex): array
    {
        return $this->recycledRunes[$seatIndex] ?? [];
    }

    /**
     * The turn is over: this turn's Recycles are plain deck cards now.
     *
     * Every seat, like `clearFloatingRunes()` and for the same reason — the tally is per-turn
     * bookkeeping, not a property of whose turn it was.
     */
    public function clearRecycledRunes(): void
    {
        $this->recycledRunes = [];
    }

    /**
     * Records a Recycle of runes of one domain, without saying anything about where they went.
     *
     * It takes a count rather than the cards because 417.5.a's *order* is the part this engine
     * cannot decide yet: the tally is true whatever the order turns out to be, so it can be
     * written now and the decision later.
     */
    public function recordRecycledRunes(int $seatIndex, string $domain, int $count = 1): void
    {
        $this->player($seatIndex);

        if ($count < 0) {
            throw new \InvalidArgumentException('A Recycle moves cards one way; it cannot be negative.');
        }
        if ($domain === '') {
            // 163.1.a's "no domain" is itself a domain identifier (`colorless`), so an empty
            // string is a caller that lost the card, not a rune without a domain.
            throw new \InvalidArgumentException('A recycled rune is recycled with its domain.');
        }

        $tally = $this->recycledRunes($seatIndex);
        $tally[$domain] = ($tally[$domain] ?? 0) + $count;
        $this->recycledRunes[$seatIndex] = $tally;
    }

    /**
     * The counterpart of `recordRecycledRunes()`, for a Recycle that was taken back.
     *
     * It exists rather than a negative count because the two are not the same statement: one
     * says a rune went back to its deck, the other says the click that sent it there was undone.
     * A tally that could be handed negatives would also accept a caller that lost track.
     */
    public function forgetRecycledRune(int $seatIndex, string $domain): void
    {
        $tally = $this->recycledRunes($seatIndex);
        if (($tally[$domain] ?? 0) <= 0) {
            return;
        }

        $tally[$domain] -= 1;
        if ($tally[$domain] === 0) {
            unset($tally[$domain]);
        }

        $this->recycledRunes[$seatIndex] = $tally;
    }

    /**
     * The runes this seat can still take back — see the property.
     *
     * @return list<string>
     */
    public function floatingRunes(int $seatIndex): array
    {
        return array_keys($this->floatingRunes[$seatIndex] ?? []);
    }

    public function isFloatingRune(int $seatIndex, string $instanceId): bool
    {
        return array_key_exists($instanceId, $this->floatingRunes[$seatIndex] ?? []);
    }

    /**
     * Was this floating rune already exhausted when it was Recycled?
     *
     * `false` for a rune nobody recorded, and the caller is expected to have asked
     * `isFloatingRune()` first — see the property `#exhausted` for why the answer cannot be read
     * off the instance instead.
     */
    public function floatingRuneWasExhausted(int $seatIndex, string $instanceId): bool
    {
        return $this->floatingRunes[$seatIndex][$instanceId] ?? false;
    }

    /** A rune left the board owing its seat a way back, in the state it left in. */
    public function markRuneFloating(int $seatIndex, string $instanceId, bool $wasExhausted = false): void
    {
        $this->player($seatIndex);

        $this->floatingRunes[$seatIndex][$instanceId] = $wasExhausted;
    }

    /** It came back, or the Main Phase ended and it will not. */
    public function forgetFloatingRune(int $seatIndex, string $instanceId): void
    {
        unset($this->floatingRunes[$seatIndex][$instanceId]);
    }

    /**
     * The end of the Main Phase: nothing can be taken back any more.
     *
     * Every seat and not only the Turn Player — 316.5.b makes the Main Phase the Turn Player's,
     * so nobody else has any, but a list cleared "for the seat whose phase it was" would quietly
     * keep an opponent's entry alive the day a Mode of Play gives two seats one phase.
     */
    public function clearFloatingRunes(): void
    {
        $this->floatingRunes = [];
    }

    /**
     * Rule 316.3 — has this turn's Main Phase already emptied every Rune Pool?
     *
     * The question belongs to the board and not to the turn engine because it is a fact about
     * what happened, not about where the turn is: both answers describe the very same position
     * (Main Phase, no Step), and only one of them still owes a Task.
     */
    public function mainPhaseIsOpen(): bool
    {
        return $this->mainPhaseOpenedTurn === $this->turnNumber;
    }

    /**
     * Rule 316.3 — every player's Rune Pool empties, and the phase is open for business.
     *
     * **Every player and not only the Turn Player**, which is what the rule says and what
     * 317.2.d says one step earlier: a Rune Pool is emptied twice per turn, and neither
     * emptying is a property of whose phase it is. Idempotent, like `markChannelled()` and
     * unlike `markMulliganed()` — this happens once per turn rather than once per game, so a
     * caller asking twice is the normal case of a stale request, not a lost thread.
     */
    public function openMainPhase(): void
    {
        foreach ($this->players as $player) {
            $player->clearExpiringResources();
        }

        $this->mainPhaseOpenedTurn = $this->turnNumber;
    }

    public function isGameOver(): bool
    {
        return $this->gameOver;
    }

    public function winnerIndex(): ?int
    {
        return $this->winnerIndex;
    }

    /**
     * Rule 474: a cleanup check - Points >= victoryScore AND more Points
     * than any opponent. Callers invoke this after any Point change
     * (rule 473.1.b already triggers a check earlier, at 1-point-from
     * threshold, for early-out effects; that check belongs to
     * EffectExecutor, not here - this method only performs the actual
     * cleanup-time win determination, rule 474 itself).
     */
    public function checkVictoryCondition(?int $victoryScore = null): void
    {
        if ($this->gameOver) {
            return;
        }
        // 194.3.a (task-159) — le Victory Score COURANT, que `VictoryScore` dérive des passives du
        // Board ; `null` : celui du Mode, pour un appelant qui n'a pas le corpus.
        // 408.4.c.3 (task 3.3) — en mort subite, le point suivant gagne : le premier siège qui mène.
        $suddenDeath = $this->clock->overtimeRule()?->suddenDeathEnding();
        $leader = OvertimeVerdict::leaderOf($this->pointsBySeat());
        if ($this->clock->isSuddenDeath() && $suddenDeath !== null && $leader !== null) {
            $this->gameOver = true;
            $this->winnerIndex = $leader;
            $this->clock = $this->clock->endedAs($suddenDeath);

            return;
        }
        $victoryScore ??= $this->victoryScore;
        foreach ($this->players as $player) {
            $hasMorePointsThanEveryOpponent = true;
            foreach ($this->players as $other) {
                if ($other->index !== $player->index && $other->points() >= $player->points()) {
                    $hasMorePointsThanEveryOpponent = false;
                    break;
                }
            }
            if ($player->points() >= $victoryScore && $hasMorePointsThanEveryOpponent) {
                $this->gameOver = true;
                $this->winnerIndex = $player->index;

                return;
            }
        }
    }

    /** Rule 649 (Conceding): removes a player and awards the win to whoever remains, per GameStructure.json's lossConditions. */
    /**
     * **195 — « *A player also wins the game if an effect instructs them to do so* »** (task-159,
     * `The Grand Plaza`) : la fin de partie écrite par le même geste que la 474 et que la 195 d'un
     * abandon, et constatée ensuite par `conclude` (`ExecutableEffect` `#par-conclude`). Une partie
     * déjà finie ne change pas de gagnant.
     */
    public function winGame(int $playerIndex): void
    {
        if ($this->gameOver) {
            return;
        }

        $this->gameOver = true;
        $this->winnerIndex = $playerIndex;
    }

    public function concede(int $playerIndex): void
    {
        $this->gameOver = true;
        $this->winnerIndex = 1 - $playerIndex;
    }

    /**
     * A Randomizer dedicated to ONE named random operation, seeded from
     * $rngSeed, the operation's name and how many times that name has been
     * used before. PROJECT_GUIDELINES principle 1 (determinism) + §9 (a
     * Snapshot must be resumable): every shuffle and every random choice in
     * this engine MUST come from here, never an unseeded global, or two
     * replays of the same snapshot would diverge.
     *
     * This replaced a single shared Randomizer that was fast-forwarded by a
     * count of draws, and the reason is worth keeping: fast-forwarding
     * replayed the count as getInt() calls, which only restores the engine
     * if EVERY consumer draws with getInt(). Zone::shuffle() does not - it
     * calls shuffleArray(), which consumes an unobservable number of
     * internal values. Setup alone shuffles four decks, so the very first
     * snapshot would have carried an RNG state that could not be restored:
     * a snapshot that cannot be resumed, which is the one thing a snapshot
     * is for.
     *
     * Deriving per operation removes the need to observe consumption at
     * all. The occurrence counter is what keeps a repeated operation from
     * repeating its result - "shuffle the main deck" happens again whenever
     * a card effect says so, and must not deal the same order twice.
     *
     * **The engine itself goes through {@see random()}** (task 3.5): this raw
     * stream stays for a caller that needs a Randomizer, and it is the SEEDED
     * source's - a declared game has none, so asking one is a refusal.
     */
    public function randomizerFor(string $operation): Randomizer
    {
        if (!$this->random instanceof SeededRandomOperations) {
            throw new \LogicException(sprintf(
                'randomizerFor("%s"): a declared game draws nothing, it has no Randomizer to give.',
                $operation,
            ));
        }

        return $this->random->randomizer($operation);
    }

    /**
     * <a id="la-graine-d-une-session"></a>
     * **La graine depuis laquelle cette partie se rejoue** (task 3.6) — ce qu'une session recopie dans
     * `game_sessions.rng_seed`. Une partie déclarée n'en a pas, et la demander est un refus plutôt qu'un `0` :
     * une session ne peut donc pas se construire depuis un plateau déclaré (`RandomSource`
     * `#une-graine-si-et-seulement-si-seedee`).
     *
     * @throws SeedSourceMismatch
     */
    public function replaySeed(): int
    {
        return $this->rngSeed ?? throw SeedSourceMismatch::declaredGameHasNoReplaySeed();
    }

    /**
     * Every random operation of this game - the two forms of {@see RandomOperations}, named by
     * {@see Random\RandomOperation::qualified()} (`#le-hasard-par-le-contrat`).
     */
    public function random(): RandomOperations
    {
        return $this->random;
    }

    /**
     * crc32 over the three inputs, because it is a core function with no
     * extension to install and - the property that matters here - the same
     * bytes give the same number on every platform and PHP version. A
     * derivation that drifted between hosts would break replay exactly as
     * badly as an unseeded global.
     *
     * Public and static for exactly one caller: rule 115's turn-order draw
     * decides $firstPlayerIndex, which is a CONSTRUCTOR argument, so that
     * one draw necessarily happens before any Boardgame exists to own it.
     * A setup routine doing this must pass the operation back in
     * $rngOperationCounts so the count it consumed is not lost.
     */
    public static function deriveSeed(int $rngSeed, string $operation, int $occurrence = 0): int
    {
        return crc32(sprintf('%d:%s:%d', $rngSeed, $operation, $occurrence));
    }

    /**
     * How many times each named operation has consumed randomness - the
     * whole of the resumable RNG state, alongside $rngSeed. A declared game
     * counts nothing: nothing of it enters a snapshot (task 1.8, B1).
     *
     * @return array<string, int>
     */
    public function rngOperationCounts(): array
    {
        return $this->random instanceof SeededRandomOperations ? $this->random->operationCounts() : [];
    }

    public function jsonSerialize(): array
    {
        return [
            'schemaVersion' => self::SCHEMA_VERSION,
            'matchId' => $this->matchId,
            'mode' => $this->mode->value,
            'victoryScore' => $this->victoryScore,
            'players' => $this->players,
            'battlefields' => $this->battlefields,
            'chain' => $this->chain,
            // 312/313 — the two rights, together in one object because 313.2 binds them and a
            // reader that got one without the other could not tell a legal state from a broken one.
            'priority' => $this->priority,
            'turnNumber' => $this->turnNumber,
            'turnPlayerIndex' => $this->turnPlayerIndex,
            'firstPlayerIndex' => $this->firstPlayerIndex,
            'currentPhase' => $this->currentPhase->value,
            'currentStep' => $this->currentStep?->value,
            'gameOver' => $this->gameOver,
            'winnerIndex' => $this->winnerIndex,
            'mulliganedSeats' => $this->mulliganedSeats,
            'channelledSeats' => $this->channelledSeats,
            // 316.3 — le tour dont la Main Phase a été ouverte, pas un booléen : voir la propriété.
            'mainPhaseOpenedTurn' => $this->mainPhaseOpenedTurn,
            // Un objet et non une liste : la clef est un index de siège, et un siège qui n'a
            // rien recyclé n'a pas de ligne plutôt qu'un zéro écrit.
            'recycledRunes' => $this->recycledRunes,
            // Une carte `identifiant d'instance → était épuisée` et non une liste : voir la
            // propriété `#exhausted`. Les clefs sont des identifiants d'instance (`p0:x:1`),
            // jamais numériques, donc PHP ne les recoerce pas en entiers et `fromArray()` peut
            // distinguer cette forme de la LISTE qu'un état 1.10 portait.
            'floatingRunes' => $this->floatingRunes,
            // 341/461 — `null` la plupart du temps : un Showdown ne dure que le temps qu'il dure.
            'showdown' => $this->showdown,
            // 420.3 / 423.1.a — VIDE la quasi-totalité du temps : une résolution ne s'arrête que le
            // temps d'une question. C'est une PILE depuis le schéma 1.49 (`#une-pile`), et la clef
            // `suspended` d'un payload 1.48 s'y relit comme une frame unique.
            'continuations' => $this->continuations,
            // 383.3.d — les capacités parties et pas encore placées, VIDE la quasi-totalité du
            // temps : elles n'attendent que le temps d'un choix d'ordre. Voir la propriété
            // `#triggers-en-attente-d-ordre`.
            'pendingTriggers' => $this->pendingTriggers,
            // 472 — les Battlefields déjà scorés CE tour. Voir la propriété `#470`.
            'scoredThisTurn' => $this->scoredThisTurn,
            // 735-738 — la file des tours à venir, VIDE la quasi-totalité du temps. Voir la
            // propriété `#la-file-des-tours`.
            'turnQueue' => $this->turnQueue,
            // 738 (schéma 1.71) — ABSENT sur un tour régulier (`#le-tour-insere`).
            ...($this->additionalTurn ? ['additionalTurn' => true] : []),
            // 425.1 / 428 (schéma 1.71) — ABSENTE quand le pas n'a rien montré (`#ce-que-le-pas-a-montre`).
            ...($this->shownRecorded === [] ? [] : ['shownThisStep' => $this->shownRecorded]),
            // 371.2.a (schéma 1.67) — ABSENTE quand vide, c'est-à-dire presque toujours
            // (`#les-remplacements-optionnels`).
            ...($this->replacementChoices->isEmpty() ? [] : ['replacementChoices' => $this->replacementChoices]),
            // 383.1.b — les faits de CE tour, dans l'ordre. Voir la propriété
            // `#registre-du-tour` : la file d'événements, elle, n'est jamais sérialisée.
            'turnLedger' => $this->turnLedger,
            // 475-482 — les effets qui s'appliquent encore, DANS L'ORDRE : c'est lui le timestamp
            // de la 482.1.a. Voir la propriété `#effets-actifs`.
            'activeEffects' => $this->activeEffects,
            // 119 / 440.1 — combien de tokens ce plateau a créés, et jamais combien il en porte :
            // voir la propriété `#compteur-de-tokens`.
            'tokensCreated' => $this->tokensCreated,
            // 391 — les capacités RETARDÉES en attente, VIDE la quasi-totalité du temps. Voir la
            // propriété `#capacites-retardees` : ce qui est stocké est une recette, jamais un
            // effet compilé.
            'delayedAbilities' => $this->delayedAbilities,
            'delayedAbilitiesPosted' => $this->delayedAbilitiesPosted,
            // 186.1 / 808.1.d.3 (schéma 1.100) — ABSENTE quand vide, c'est-à-dire presque toujours
            // (`#les-tokens-qui-ont-cesse`).
            ...($this->ceasedTokens === [] ? [] : ['ceasedTokens' => array_values($this->ceasedTokens)]),
            // Schéma 1.107 — TOUJOURS écrite, inerte comprise : une partie non chronométrée le dit (`#lhorloge-du-mode`).
            'clock' => $this->clock->toArray(),
            'rngSeed' => $this->rngSeed,
            'rngOperationCounts' => $this->rngOperationCounts(),
        ];
    }

    /**
     * <a id="reprendre-une-partie-declaree"></a>
     * **Une partie déclarée se reprend avec SA source** (task 3.10) : `rngSeed: null` ne dit pas d'où viennent
     * les tirages, donc l'appelant qui la tient — le coureur de scénario, seul à en construire une par
     * `DeclaredInputs` — la rend ici, la MÊME instance pour toute la partie, ses déclarations déjà consommées
     * comprises. `null` (tout autre appelant) garde le hasard seedé depuis `rngSeed` et ses compteurs ; une source
     * déclarée sous une graine entière est refusée par {@see RandomSource}.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data, ?DeclaredRandomOperations $declared = null): self
    {
        $players = array_map(static fn (array $p): Player => Player::fromArray($p), $data['players']);
        $battlefields = array_map(static fn (array $b): Battlefield => Battlefield::fromArray($b), $data['battlefields']);

        // 1.81 / 170.2.b — un lieu au-delà du compte du Mode est un jeton AJOUTÉ (`#un-lieu-ajoute`).
        foreach (array_slice($battlefields, GameMode::from($data['mode'])->battlefieldCount()) as $added) {
            if (!$added->card->isToken) {
                throw new \InvalidArgumentException(sprintf(
                    'Rule 170.2.b: battlefield "%s" exceeds the Mode count and is not a token.',
                    $added->card->cardId,
                ));
            }
        }

        $game = new self(
            matchId: $data['matchId'],
            mode: GameMode::from($data['mode']),
            victoryScore: $data['victoryScore'],
            players: $players,
            battlefields: $battlefields,
            firstPlayerIndex: $data['firstPlayerIndex'],
            rngSeed: $data['rngSeed'],
            rngOperationCounts: $data['rngOperationCounts'] ?? [],
            random: $declared,
        );
        $game->turnNumber = $data['turnNumber'];
        $game->turnPlayerIndex = $data['turnPlayerIndex'];
        $game->setPhase(
            Phase::from($data['currentPhase']),
            isset($data['currentStep']) ? Step::from($data['currentStep']) : null,
        );
        $game->gameOver = $data['gameOver'];
        $game->winnerIndex = $data['winnerIndex'];
        // Absent from a 1.1 payload, and empty is the truthful reading of that:
        // nothing had performed a Mulligan when nothing recorded one.
        $game->mulliganedSeats = array_values(array_map(intval(...), $data['mulliganedSeats'] ?? []));
        // Absent from a 1.2 payload, and empty is the truthful reading: every stored 1.2 state
        // predates the turn engine, so it sits at the Setup Process where no Channel Phase has
        // happened.
        $game->channelledSeats = array_values(array_map(intval(...), $data['channelledSeats'] ?? []));
        // Absent d'un état 1.7, et `null` en est la lecture exacte : la 316.3 n'était pas une tâche
        // du moteur avant cette tranche, donc aucune Main Phase n'avait été « ouverte ».
        $game->mainPhaseOpenedTurn = isset($data['mainPhaseOpenedTurn'])
            ? (int) $data['mainPhaseOpenedTurn']
            : null;
        // Absents d'un état 1.12, et l'un comme l'autre s'y lisent EXACTEMENT plutôt que par
        // défaut : aucun Showdown ne pouvait être en cours (rien ne pouvait en ouvrir un) et aucun
        // Battlefield ne pouvait avoir été scoré deux fois dans un tour, le Scoring Step étant
        // alors le seul marqueur de points et ne passant qu'une fois.
        $game->showdown = isset($data['showdown']) && is_array($data['showdown'])
            ? Showdown::fromArray($data['showdown'])
            : null;
        $game->scoredThisTurn = array_values(array_map(intval(...), $data['scoredThisTurn'] ?? []));
        // Absente d'un état 1.60, et « aucun tour n'a été inséré » en est la lecture EXACTE : le
        // compilateur refusait `take_additional_turn`, donc rien ne pouvait déformer la file. La
        // relecture LÈVE sur un siège qui n'en est pas un (`#la-file-des-tours`).
        $game->turnQueue = self::turnQueueFrom($data['turnQueue'] ?? [], count($game->players));
        // Absents d'un état 1.70 : « tour régulier, rien de montré » (`SCHEMA_VERSION`, 1.71). La
        // relecture LÈVE sur une forme inconnue (`shownFrom()`).
        $game->additionalTurn = ($data['additionalTurn'] ?? false) === true;
        $game->shownLoaded = self::shownFrom($data['shownThisStep'] ?? [], count($game->players));
        // Absente d'un état 1.66, et « aucune question, aucune décision » en est la lecture EXACTE :
        // le compilateur refusait `would_instead:die:optional`. La relecture LÈVE sur une forme
        // inconnue (`ReplacementChoices::fromArray()`).
        $game->replacementChoices = ReplacementChoices::fromArray(
            $data['replacementChoices'] ?? null,
            count($game->players),
        );

        // 186.1 / 808.1.d.3 (schéma 1.100) — `#les-tokens-qui-ont-cesse` : ABSENTE avant la 1.100, lue `[]`. LÈVE sur
        // une valeur qui n'est pas une liste d'objets.
        $ceased = $data['ceasedTokens'] ?? [];
        if (!is_array($ceased) || !array_is_list($ceased)) {
            throw new \InvalidArgumentException('Rule 186.1: "ceasedTokens" must be a list of objects.');
        }
        foreach ($ceased as $row) {
            if (!is_array($row)) {
                throw new \InvalidArgumentException('Rule 186.1: a ceased token must be an object.');
            }
            $token = CardInstance::fromArray($row);
            $game->ceasedTokens[$token->instanceId] = $token;
        }
        // Absent d'un état 1.34, et « aucun événement ce tour » en est la lecture EXACTE plutôt
        // qu'un défaut : rien ne comptait avant cette tranche, donc aucun plateau antérieur ne
        // pouvait porter un ordinal. La relecture LÈVE sur un événement inconnu
        // (`EmittedEvent::fromArray()`), la stance de `SuspensionStage::from()`.
        $game->turnLedger = TurnLedger::fromArray(
            is_array($data['turnLedger'] ?? null) ? $data['turnLedger'] : [],
        );
        // Absent d'un état 1.15, et « aucun effet actif » en est la lecture EXACTE plutôt qu'un
        // défaut : aucun `modifier` ne compilait avant la tranche 2 de la task-23, et les deux
        // couches écrites avant elle (`[Assault]` 807, `[Shield]` 814) se DÉRIVENT d'une
        // désignation sans rien poser. L'ordre est recopié tel quel — c'est le timestamp (482.1.a).
        foreach ($data['activeEffects'] ?? [] as $effect) {
            if (is_array($effect)) {
                $game->activeEffects[] = ActiveEffect::fromArray($effect);
            }
        }
        // Absent d'un état 1.14, et `null` en est la lecture EXACTE plutôt qu'un défaut : la seule
        // instruction qui suspende une résolution est une défausse (423.1.a), et le handler
        // `discard` n'existait pas — une résolution commencée était donc, par construction, déjà
        // finie.
        // Schéma 1.49 — la PILE. Un payload 1.48 portait `suspended`, un enregistrement unique :
        // il se relit comme une pile d'UNE frame, et c'est la lecture EXACTE plutôt qu'un défaut —
        // `suspendResolution()` en refusait alors une seconde, donc il n'y en avait jamais qu'une.
        // Absent d'un état 1.14, et VIDE en est la lecture EXACTE : la seule instruction qui
        // suspende une résolution est une défausse (423.1.a), et le handler `discard` n'existait
        // pas — une résolution commencée était donc, par construction, déjà finie.
        if (isset($data['continuations']) && is_array($data['continuations'])) {
            /** @var list<array<string, mixed>> $frames */
            $frames = array_values(array_filter($data['continuations'], is_array(...)));
            $game->continuations = Continuations::fromArray($frames);
        } elseif (isset($data['suspended']) && is_array($data['suspended'])) {
            $game->continuations = new Continuations([SuspendedResolution::fromArray($data['suspended'])]);
        } else {
            $game->continuations = new Continuations();
        }
        // Absent d'un état 1.23, et VIDE en est la lecture EXACTE plutôt qu'un défaut : la
        // détection posait alors chaque item au moment où elle le trouvait (383.3), donc il
        // n'existait aucun instant où une capacité soit partie sans être placée.
        /** @var list<array<string, mixed>> $pending */
        $pending = isset($data['pendingTriggers']) && is_array($data['pendingTriggers'])
            ? array_values(array_filter($data['pendingTriggers'], is_array(...)))
            : [];
        $game->pendingTriggers = PendingTriggers::fromArray($pending);
        // Absent d'un état 1.3, et vide en est la lecture exacte : rien ne recyclait de rune
        // avant que ce compteur existe, et rien ne le fait encore après (voir la propriété).
        // Un état 1.4 portait un entier par siège au lieu d'un compte par domaine ; il est
        // ignoré plutôt que réparti, parce qu'aucun 1.4 ne peut en porter un autre que zéro.
        // Absent d'un état 1.5, et vide en est la lecture exacte : rien ne pouvait recycler une
        // rune avant que la Main Phase n'offre l'action.
        // Un état 1.10 portait une LISTE d'identifiants là où 1.11 porte une carte
        // `identifiant → était épuisée` : la liste se relit comme « toutes étaient prêtes », ce
        // qui est exact et non un défaut — 1.10 n'enregistrait que celles-là (voir la propriété).
        foreach ($data['floatingRunes'] ?? [] as $seatIndex => $runes) {
            if (!is_array($runes)) {
                continue;
            }
            foreach ($runes as $key => $value) {
                $instanceId = is_int($key) ? (string) $value : (string) $key;
                $game->floatingRunes[(int) $seatIndex][$instanceId] = is_int($key) ? false : (bool) $value;
            }
        }
        foreach ($data['recycledRunes'] ?? [] as $seatIndex => $byDomain) {
            if (!is_array($byDomain)) {
                continue;
            }
            foreach ($byDomain as $domain => $count) {
                $game->recycledRunes[(int) $seatIndex][(string) $domain] = (int) $count;
            }
        }
        // A 1.6 `chain` was a bare Zone and carried nothing - see SCHEMA_VERSION, and
        // `Chain::fromArray()`, which reads that shape as the empty Chain it necessarily was.
        $game->chain = Chain::fromArray($data['chain'] ?? []);
        // Absent from a 1.6 payload, and "nobody holds either right" is the truthful reading:
        // 312.2.a grants Priority from the position, so a state written before this field is a
        // state where nothing had to be recorded.
        $game->priority = PriorityAndFocus::fromArray($data['priority'] ?? []);
        // Schéma 1.56 — une frame SANS instance est la cible d'une capacité RETARDÉE, et d'elle
        // seule ({@see SuspendedResolution} `#sans-source`). La relecture LÈVE quand l'item
        // Pending qu'elle interroge a une source : une frame muette sur un item ordinaire est un
        // payload que ce moteur n'a pas pu écrire.
        $head = $game->continuations->suspendedResolution();
        if ($head !== null && $head->instanceId === null
            && $game->chain->oldestPending()?->delayedAddress === null
        ) {
            throw new \LogicException('Rule 393: a suspension with no source must ask about a delayed ability.');
        }

        // Absent d'un état 1.27, et **zéro** en est la lecture EXACTE : la 186 réserve la Création
        // aux effets de jeu, l'effet `create_object` n'avait aucun handler, donc aucun plateau plus
        // ancien ne pouvait avoir produit un token — et le compteur reprend là où il en était plutôt
        // que là où le plateau en est (`#compteur-de-tokens`).
        $game->tokensCreated = max(0, (int) ($data['tokensCreated'] ?? 0));
        // Absent d'un état 1.37, et VIDE en est la lecture EXACTE plutôt qu'un défaut : le
        // compilateur refusait `delayed` par son nom (12 cartes au premier obstacle), donc aucun
        // plateau antérieur ne pouvait en porter une. La relecture LÈVE sur une fenêtre ou un
        // quantificateur inconnus (`DelayedAbility::fromArray()`).
        foreach ($data['delayedAbilities'] ?? [] as $entry) {
            if (is_array($entry)) {
                $game->delayedAbilities[] = DelayedAbility::fromArray($entry);
            }
        }
        // Absente d'un état 1.106, et « aucune horloge » en est la lecture EXACTE : rien ne pouvait déclarer un temps.
        // La relecture LÈVE sur une forme inconnue (`ModeClock::fromArray()`).
        $game->clock = array_key_exists('clock', $data)
            ? ModeClock::fromArray($data['clock'], count($game->players))
            : ModeClock::inert();
        // Le compteur suit la liste quand il est absent : un état écrit avant lui n'a rien posé.
        $game->delayedAbilitiesPosted = max(
            count($game->delayedAbilities),
            (int) ($data['delayedAbilitiesPosted'] ?? 0),
        );

        return $game;
    }

    /**
     * `#ce-que-le-pas-a-montre` — relu, ou un refus.
     *
     * @return list<array{kind: string, seat: int, cards: list<array{instanceId: string, cardId: string}>}>
     */
    private static function shownFrom(mixed $raw, int $seats): array
    {
        if (!is_array($raw)) {
            throw new \InvalidArgumentException('Rule 425.1: what a step showed is a list.');
        }

        $shown = [];
        foreach ($raw as $entry) {
            $kind = is_array($entry) ? ($entry['kind'] ?? null) : null;
            $seat = is_array($entry) ? ($entry['seat'] ?? null) : null;
            if (!in_array($kind, ['reveal', 'banish'], true) || !is_int($seat) || $seat < 0 || $seat >= $seats) {
                throw new \InvalidArgumentException(sprintf('Rule 425.1: "%s" is not something a step shows.', json_encode($entry)));
            }

            $cards = [];
            foreach (is_array($entry['cards'] ?? null) ? $entry['cards'] : [] as $card) {
                if (!is_array($card) || !is_string($card['instanceId'] ?? null) || !is_string($card['cardId'] ?? null)) {
                    throw new \InvalidArgumentException(sprintf('Rule 425.1: "%s" does not name a card.', json_encode($card)));
                }
                $cards[] = ['instanceId' => $card['instanceId'], 'cardId' => $card['cardId']];
            }

            $shown[] = ['kind' => $kind, 'seat' => $seat, 'cards' => $cards];
        }

        return $shown;
    }

    /**
     * `#la-file-des-tours` — relue, ou un refus : un siège qui n'est pas un entier de la partie.
     *
     * @return list<int>
     */
    private static function turnQueueFrom(mixed $raw, int $seats): array
    {
        if (!is_array($raw)) {
            throw new \InvalidArgumentException('Rule 736: a turn queue is a list of seats.');
        }

        $queue = [];

        foreach ($raw as $seat) {
            if (!is_int($seat) || $seat < 0 || $seat >= $seats) {
                throw new \InvalidArgumentException(sprintf('Rule 736: "%s" is not a seat of this game.', json_encode($seat)));
            }

            $queue[] = $seat;
        }

        return $queue;
    }
}
