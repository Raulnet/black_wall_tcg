<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Layers\TextCopies;
use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\RunePoolPayment;
use App\Plugin\Riftbound\Game\Replacement\ApplicableDeathReplacement;
use App\Plugin\Riftbound\Game\Replacement\DeathReplacements;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoices;
use App\Plugin\Riftbound\Game\Replacement\ReplacementInstruction;
use App\Plugin\Riftbound\Game\Replacement\ReplacementObject;
use App\Plugin\Riftbound\Game\Replacement\ReplacementVerb;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **429 — Kill**, la Game Action qui emmène un permanent du plateau au Trash.
 *
 * ```
 * 429.1.   Killing is the action of a Permanent going to the trash from the board.
 * 429.1.a. This can be Active or Passive.
 * 429.2.   When a permanent is killed it is placed directly in the trash from its place of origin.
 * 429.2.a. It is only considered Killed if its origin was any zone on the board.
 * 429.2.b. This is not a subset of Move.
 * ```
 *
 * <a id="deux-appelants"></a>
 * ## Une classe, deux appelants, et c'est le point
 *
 * La 429.1.a donne au Kill **deux causes** et un seul geste :
 *
 * | | Règle | Qui l'invoque |
 * |---|---|---|
 * | **Passif** | 429.1.a.2 — les Lethal Damage constatés | la routine de fin de geste (808.1.d.2, 323.4) |
 * | **Actif** | 429.1.a.1 — une Kill Instruction d'un texte de carte | `EffectExecutor`, à la résolution |
 *
 * Les deux font exactement la même chose au plateau, et les deux doivent annoncer la mort **avant**
 * de déplacer la carte. Écrire le second en recopiant le premier aurait produit deux
 * implémentations d'une règle qui n'en a qu'une — et la seconde aurait oublié un jour l'annonce,
 * qui est justement la moitié qu'on ne voit pas quand on la perd.
 *
 * <a id="annoncer-avant"></a>
 * ## Annoncer d'abord, déplacer ensuite — et le règlement le dit deux fois
 *
 * ```
 * 429.1.a.1.b. When a unit with a Deathknell or other ability that triggers on its own death is to
 *              be put in the Trash due to a Kill Instruction, it first has any such ability added
 *              to the chain as a Pending Item. Note the unit's location, attributes, and other
 *              relevant information […] before completing this Kill Instruction.
 * 808.1.d.2.   The trigger will be added to the chain as a Pending Item before the card with an
 *              ability that triggers on its own death is moved to the trash.
 * ```
 *
 * D'où **deux méthodes et pas une** : le Kill passif annonce TOUTES les morts d'un même constat
 * avant d'en déplacer aucune (808.1.d.2 puis 323.4, deux boucles), là où une Kill Instruction n'en
 * traite qu'une et enchaîne les deux gestes. `byInstruction()` est ce raccourci, et il ne fait rien
 * de plus que les appeler dans l'ordre.
 *
 * <a id="par-evenement"></a>
 * **L'annonce est un ÉVÉNEMENT, jamais un item posé sur la Chain**, et c'est la même répartition
 * que la routine de fin de geste : *quelle* carte porte un Deathknell est une donnée du **corpus**,
 * que `Game/` ne lit jamais. `RiftboundTriggerDetector` draine la file à la fin du pas et pose
 * l'item ; ici on note la mort, et c'est tout ce que la 808.1.d.3 demande.
 */
final readonly class Kill
{
    public function __construct(
        // 186.1 (task-55) — le point de passage d'un changement de zone : il porte le `moveTo()`
        // que `toTrash()` écrivait, plus la cessation d'un token que la 186.1 impose.
        private ZoneTransfer $zones,
        /**
         * 370.1.c (task-120) — le registre RELU des Replacements de mort, consulté AVANT d'annoncer
         * quoi que ce soit (`#linterception`). Aucun cycle : ce registre ne lit que l'artefact.
         *
         * **`null` est une DÉCLARATION et non un défaut**, la stance de
         * {@see \App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics} : « ce plateau ne
         * porte aucun Replacement que je sache lire », donc la mort a lieu — le défaut de la 429.
         * C'est la réponse juste d'un plateau monté à la main, et la production câble le vrai
         * lecteur par autowiring.
         */
        private ?DeathReplacements $replacements = null,
        /**
         * 456-460 — le Recall, verbe le plus fréquent de ce que la 370 met à la place d'une mort.
         * `null` le construit sur le même point de passage de zone, parce qu'il n'a rien d'autre.
         */
        private ?Recall $recall = null,
        /**
         * 808.1.d.3 (task-165) — la note prise sur l'unité AVANT qu'elle ne parte
         * ({@see DepartureNote}). `null` est une déclaration, la stance de `$replacements` : un
         * plateau monté à la main qui ne sait lire aucune Might ne note rien, et « *If I died
         * alone* » y répond non (`EventFactIs` `#absente-repond-non`).
         */
        private ?DepartureNote $note = null,
    ) {
    }

    /**
     * <a id="linterception"></a>
     * **370.1.c — quelque chose remplace-t-il cette mort ? Si oui, l'appliquer et le DIRE.**
     *
     * ```
     * 370.1.a.1. Modifying or replacing an event is the same as modifying or replacing that Game
     *            Action.
     * 370.1.c.   Replacement Effects are applied before any qualifying event has actually occurred.
     * ```
     *
     * ## Un seul site, les DEUX causes — ⚖️ n°1 de la task-120 (option A, Raulnet 2026-09-14)
     *
     * La 429.1.a donne au Kill deux causes (`#deux-appelants`) et la 370 doit s'appliquer aux deux :
     * une unité tuée par une Kill Instruction et une unité que ses Lethal Damage emportent au
     * ménage (323.4) meurent du même événement. Ce point-ci est consulté par `byInstruction()` pour
     * la première et par `Cleanup` pour la seconde, **avant** son inventaire de 808.1.d.2 — donc avant
     * toute annonce.
     *
     * ## Ce qui ne part PAS quand un Replacement s'applique
     *
     * La 370.1.a.1 est la phrase qui décide : remplacer l'événement, c'est remplacer la Game Action.
     * La mort **n'a pas lieu**, donc rien de ce qu'elle crie ne part — aucun `permanent_killed`
     * pour l'objet visé (donc aucun Deathknell, 808.1.d), et aucun « *when a friendly unit dies* »
     * ne voit quoi que ce soit. Ce qui crie, le cas échéant, est ce que le Replacement **fait** :
     * `Zhonya's Hourglass` tue sa propre source, et c'est cette mort-là qui s'annonce.
     *
     * @return bool `true` quand la mort a été remplacée — l'appelant ne tue plus
     */
    public function isReplaced(Boardgame $game, CardInstance $dying): bool
    {
        $choice = $this->replacements?->choiceFor($game, $dying) ?? ['ordered' => [], 'single' => null];
        // 372 (task-175) — plusieurs s'appliquent : le contrôleur de l'objet choisit CELUI qui
        // s'applique (`#lordre-des-remplacements`) ; l'événement remplacé, les autres n'y ont plus prise.
        [$applicable, $kills] = $choice['ordered'] === []
            ? [$choice['single'], null]
            : $this->chosen($game, $choice['ordered'], $dying);

        if ($applicable === null) {
            return false;
        }

        // 371.2 / 371.2.a (task-160) — un Replacement OPTIONNEL : le contrôleur décide AU MOMENT DE
        // L'ÉVÉNEMENT, et le moteur ne répond jamais oui à sa place (`#le-replacement-optionnel`).
        // Retenu par l'ordre de la 372, il a été choisi : il ne reste qu'à le payer.
        if ($applicable->replacement->optionalCost !== null
            && !($choice['ordered'] === []
                ? $this->applies($game, $applicable, $dying)
                : $this->pays($game, $applicable, $dying, $kills))
        ) {
            return false;
        }

        // 359.3.d — les pas dans l'ordre du texte. Rien ne les interrompt : la question d'un
        // Replacement optionnel a été posée AVANT ce point, et le coût vient d'être payé.
        foreach ($applicable->replacement->steps as $step) {
            $this->apply($game, $step, $applicable->source, $dying);
        }

        // 371.1 (task-229) — « *Once each turn* » : l'usage s'inscrit quand le Replacement S'APPLIQUE, jamais quand il
        // est décliné (371.2.b) — `DeathReplacement` `#une-fois-par-tour`, la stance de `CreateToken` pour Zilean.
        if ($applicable->replacement->usesPerTurn !== null && $applicable->source !== null) {
            $game->turnLedger()->recordAbilityUse($applicable->source->instanceId, $applicable->replacement->abilityIndex);
        }

        // 391 — une entrée RETARDÉE a servi, et son quantificateur dit « une fois » : elle quitte
        // le plateau. Ici et nulle part ailleurs, la stance de la remise de la task-86 — ce qui
        // consomme une fenêtre est le chemin qui l'APPLIQUE. Le retrait est silencieux si
        // l'identifiant a déjà disparu.
        if ($applicable->delayedId !== null) {
            $game->removeDelayedAbility($applicable->delayedId);
        }

        return true;
    }

    /**
     * <a id="lordre-des-remplacements"></a>
     * **372 (task-175) — le Replacement que le contrôleur de l'objet a retenu parmi plusieurs**, ou
     * `null` quand il les a tous déclinés (371.2.b : un optionnel décliné n'est pas consommé).
     *
     * Sans décision, le pas S'ARRÊTE ({@see ReplacementChoiceRequired}, ses `options` en ordre servi) :
     * la question est posée au contrôleur de l'objet (372), jamais tranchée à sa place. Une décision
     * qui ne nomme plus rien d'applicable retombe sur le premier obligatoire — la règle en impose un.
     *
     * @param list<ApplicableDeathReplacement> $ordered
     *
     * @return array{0: ApplicableDeathReplacement|null, 1: string|null} le Replacement retenu, et l'unité que son
     *                                                                     coût de Kill tue (`ReplacementChoices` `#lunite-tuee`)
     */
    private function chosen(Boardgame $game, array $ordered, CardInstance $dying): array
    {
        $decision = $game->replacementChoices()->consume($dying->instanceId);

        if ($decision === null) {
            throw new ReplacementChoiceRequired(
                $dying->instanceId,
                $dying->controllerIndex(),
                null,
                null,
                array_map(static fn (ApplicableDeathReplacement $applicable): string => $applicable->key(), $ordered),
            );
        }

        $key = is_array($decision) ? $decision['applies'] : $decision;
        $kills = is_array($decision) ? $decision['kills'] : null;
        $mandatory = null;

        foreach ($ordered as $applicable) {
            if ($key !== false && $applicable->key() === $key) {
                return [$applicable, $kills];
            }

            $mandatory ??= $applicable->replacement->optionalCost === null ? $applicable : null;
        }

        return [$mandatory, null];
    }

    /**
     * 445.1 / 415 — payer le coût d'un Replacement optionnel retenu : le pool, puis l'épuisement de la
     * source. `false` quand le pool ne le couvre plus, et l'objet meurt (`#le-replacement-optionnel`).
     */
    private function pays(Boardgame $game, ApplicableDeathReplacement $applicable, CardInstance $dying, ?string $kills): bool
    {
        $cost = $applicable->replacement->optionalCost;
        $seat = $applicable->controllerIndex;

        if ($cost === null || $seat === null) {
            return $cost === null;
        }

        $player = $game->player($seat);
        $for = Payable::other($game->showdown() !== null);
        // 204.3 (task-229) — l'unité que la décision nomme doit être encore une unité que le coût peut tuer.
        $victim = $cost->killsAFriendlyUnit ? $this->victim($game, $applicable, $dying, $kills) : null;

        if (!$applicable->sourceReady() || ($cost->killsAFriendlyUnit && $victim === null)
            || !$cost->resources->coveredBy($player->spendableEnergy($for), $player->spendablePower($for))
        ) {
            return false;
        }

        // 204.3 / 429 (task-229) — « *kill a friendly unit TO …* » : le coût d'abord, par une Kill Instruction — ses
        // Deathknells et ses propres Replacements suivent, la 370.2 ne porte que sur l'événement remplacé.
        if ($victim !== null) {
            $this->byInstruction($game, $victim);
        }

        (new RunePoolPayment())->spend($player, $cost->resources, $for);

        if ($cost->exhaustsSource) {
            // 415.3.a (task-211) — un coût d'Exhaust ({@see Exhaust}).
            if ($applicable->source !== null) {
                Exhaust::apply($game, $applicable->source);
            }
        }

        return true;
    }

    /**
     * <a id="la-mort-en-suspens"></a>
     * **370.1.c / 371.2.a — cette mort attend-elle la décision de son Replacement ?** (task-160)
     *
     * Vrai quand la question sur CET objet est ouverte : l'événement n'a pas lieu tant que son
     * contrôleur n'a pas tranché. Seul un tap de la 445.2.c peut courir pendant l'attente
     * (`RiftboundReplacementChoice` `#deux-verbes`), et le ménage qu'il fait courir ne doit ni tuer ni
     * redemander : `Cleanup` écarte la mort de son inventaire, et elle sera tranchée au pas rejoué.
     */
    public function isHeld(Boardgame $game, CardInstance $dying): bool
    {
        return $game->replacementChoices()->question()?->instanceId === $dying->instanceId;
    }

    /**
     * <a id="le-replacement-optionnel"></a>
     * **371.2.a — ce Replacement OPTIONNEL s'applique-t-il à cette mort ?** (task-160, `The Boss`,
     * `Unlicensed Armory`) — et, s'il s'applique, son coût est payé ici.
     *
     * ```
     * 371.2.a. When an event the Replacement Effect could apply to occurs, the player who controls the
     *          Replacement Effect may choose to apply it to the event.
     * 374.     A Replacement Effect's controller is the player that controls the source …
     * ```
     *
     * Trois réponses, et la troisième ARRÊTE le pas :
     *
     * | La décision retenue ({@see ReplacementChoices}) | Ici |
     * |---|---|
     * | aucune, et la source ne peut pas s'épuiser (415) | la mort a lieu — rien ne pourrait payer |
     * | aucune | {@see ReplacementChoiceRequired} : le pas est abandonné et la question posée (`#rejouer-le-pas`) |
     * | `false` (décliné) | la mort a lieu |
     * | `true` (accepté) | le coût est payé — pool (445.1) puis épuisement de la source — et le corps s'applique |
     *
     * Une décision acceptée dont le coût n'est plus payable au moment du rejeu fait mourir l'objet :
     * l'état rejoué est celui où la réponse a été donnée, donc ce cas n'a aucun chemin qui le produise.
     */
    private function applies(Boardgame $game, ApplicableDeathReplacement $applicable, CardInstance $dying): bool
    {
        $cost = $applicable->replacement->optionalCost;
        $seat = $applicable->controllerIndex;

        if ($cost === null || $seat === null) {
            return $cost === null;
        }

        $sourceReady = !$cost->exhaustsSource
            || ($applicable->source !== null && !$applicable->source->isExhausted());
        $decision = $game->replacementChoices()->consume($dying->instanceId);

        if ($decision === null) {
            if (!$sourceReady) {
                return false;
            }

            throw new ReplacementChoiceRequired($dying->instanceId, $seat, $cost, $applicable->source?->instanceId);
        }

        $kills = is_array($decision) ? $decision['kills'] : null;

        return ($decision === true || (is_array($decision) && $decision['applies'] === true))
            && $this->pays($game, $applicable, $dying, $kills);
    }

    /**
     * `ReplacementCost` `#tuer-une-unite-amie` — l'unité que la décision nomme, si elle est encore l'une de celles que
     * le coût peut tuer (`DeathReplacements` `#les-unites-a-tuer`) ; `null` sinon, et l'objet meurt.
     */
    private function victim(Boardgame $game, ApplicableDeathReplacement $applicable, CardInstance $dying, ?string $kills): ?CardInstance
    {
        foreach ($this->replacements?->killCostVictims($game, $applicable, $dying) ?? [] as $candidate) {
            if ($candidate->instanceId === $kills) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * **370.1.b — un pas de ce qui arrive à la place**, sur l'un des deux objets que la phrase
     * nomme ({@see ReplacementObject}).
     *
     * **Les cinq verbes sont exécutés ici et non par `EffectExecutor`**, et le motif est double :
     * un Replacement n'a aucun Chain Item à faire résoudre (330.1), et deux de ces verbes —
     * `recall` (456) et `spend_buff` (702.2.b) — n'ont **aucun** `ExecutableEffect`, donc le
     * résolveur ne saurait pas les jouer ({@see ReplacementVerb} `#pourquoi-pas-executableeffect`).
     * Y passer aurait par ailleurs refermé le cycle `Kill` → `EffectExecutor` → `Kill`.
     */
    private function apply(
        Boardgame $game,
        ReplacementInstruction $step,
        ?CardInstance $source,
        CardInstance $dying,
    ): void {
        // 393 — un Replacement RETARDÉ n'a aucune source sur le Board, et aucun de ses pas ne peut
        // en viser une : le lecteur le refuse par son nom
        // ({@see \App\Plugin\Riftbound\Service\GameSetup\DelayedAbilityShape}
        // `#le-replacement-retarde`). La garde est celle du `default` de `performEngineStep()` —
        // du code moteur qui s'est trompé, jamais un joueur.
        $object = $step->on === ReplacementObject::Source
            ? ($source ?? throw new \LogicException(
                'Rule 393: a delayed replacement has no source on the board to act on.',
            ))
            : $dying;

        match ($step->verb) {
            // 429 — « *kill this instead* ». Il repasse par `byInstruction()`, donc par ce même
            // point d'interception : la 370.2 ne porte que sur UN événement, et la mort de la
            // source en est un autre. Rien ne boucle — la source quitte le Board en mourant, donc
            // la 363 la retire de la lecture suivante.
            ReplacementVerb::Kill => $this->byInstruction($game, $object),
            ReplacementVerb::Recall => $this->recallTo($game, $object, $step->exhausted),
            // 419 / 143.3 — « *heal it* » sans montant efface les dégâts marqués.
            ReplacementVerb::Heal => $object->healDamage(),
            ReplacementVerb::Exhaust => Exhaust::apply($game, $object),
            // 702.2.b — « *spend its buff* » : le compteur part, et le rendu est jeté (une unité
            // sans compteur ne peut pas en dépenser, ce que la 359.3.e.6 fait ignorer).
            ReplacementVerb::SpendBuff => $object->spendBuff(),
            // 428 — « *banish it instead* » (`Smite`, task-144) : le Bannissement a son point de
            // passage à lui ({@see Banish} `#pas-un-kill`), construit sur le même transfert de zone.
            ReplacementVerb::Banish => (new Banish($this->zones))->byInstruction($game, $object),
        };
    }

    /**
     * **456 / 415 — le Recall, et l'exhaustion qui l'accompagne dans cinq cartes sur sept.**
     *
     * L'ordre compte : la 456 déplace, la 415 marque — exhauster d'abord puis recaller donnerait le
     * même plateau ici, et l'inverse le jour où un Recall remettrait une carte prête.
     */
    private function recallTo(Boardgame $game, CardInstance $card, bool $exhausted): void
    {
        if (!($this->recall ?? new Recall($this->zones))->toBase($game, $card)) {
            return;
        }

        if ($exhausted) {
            Exhaust::apply($game, $card);
        }
    }

    /**
     * **429.1.a.1.b / 808.1.d.2** — noter la mort **avant** que la carte ne bouge.
     *
     * L'événement porte l'objet mort (`sourceInstanceId`), ce que la 808.1.d.3 appelle prendre note
     * de sa localisation et de ses attributs : c'est ce que le détecteur relit ensuite par son
     * *look-back*, la carte étant déjà au Trash quand il regarde.
     */
    public function announce(Boardgame $game, CardInstance $card, ?ChainItemKind $cause = null): void
    {
        $facts = $cause === null
            ? EventFacts::none()
            : EventFacts::none()->with(EventFact::CauseKind, $cause->value);

        // 424.1.a / 359.3.e.13 — l'état au moment du fait, noté AVANT que `moveTo()` ne le fasse
        // tomber (124.1) : c'est ce que le look-back d'un « *kill a stunned enemy unit* » relit
        // (`EventFact` `#stunned`, schéma 1.57).
        if ($card->isStunned()) {
            $facts = $facts->with(EventFact::Stunned, true);
        }

        // 705 / 359.3.f.3 (task-157) — le Buff tombe avec la sortie du jeu, donc il se note ici,
        // comme l'état Stunned (`EventFact` `#buffed`, schéma 1.65).
        if ($card->isBuffed()) {
            $facts = $facts->with(EventFact::Buffed, true);
        }

        // 808.1.d.3 / 710 / 740.2.a (task-165) — la Might courante et la solitude, notées AVANT le
        // déplacement : c'est ce que relit un « *If I was [Mighty]* » ou un « *If I died alone* »
        // (`DepartureNote` `#une-note-deux-departs`, schéma 1.69).
        if ($this->note !== null) {
            $facts = $this->note->onto($game, $card, $facts);
        }

        // 808.1.d.3 / 359.3.f.1 (task-196) — la LOCATION au moment du fait, notée avant le déplacement :
        // c'est ce que relit « *when an enemy unit HERE dies* » (`TriggerListener` `#un-jeu-ici`), l'objet
        // étant déjà au Trash quand le détecteur regarde. La clef existe (`EventFact::At`) : aucun schéma.
        $where = $game->locationOf($card->instanceId);

        if ($where !== null) {
            $facts = $facts->with(EventFact::At, $where);
        }

        $game->emit(new EmittedEvent(
            GameEvent::PermanentKilled,
            $card->controllerIndex(),
            $card->instanceId,
            facts: $facts,
            // 808.1.d.3 (task-190) — `EmittedEvent` `#les-attaches-notees`.
            attachedAtDeparture: TextCopies::attachedIdsOf($game, $card),
        ));
    }

    /**
     * **429.2 / 429.2.a** — la carte va **directement** au Trash de son **propriétaire**.
     *
     * « Directement », donc aucun Move (429.2.b) : la 319.8 ne s'applique pas, et ce qui rend le
     * ménage suivant nécessaire est la 319.6 — des Game Objects ont quitté le Board.
     *
     * Le propriétaire et non le contrôleur, 127.1 en faisant le Trash de celui-là. La distinction
     * est vide tant que rien ne change de contrôleur (189), et l'écrire juste coûte un appel.
     *
     * `CardInstance::moveTo()` efface les dégâts au passage (124.1), ce qui est la règle et non un
     * ménage : la carte au Trash est un **nouvel** objet.
     *
     * @return bool `false` quand la carte n'était sur aucune zone du plateau — 429.2.a en fait
     *              alors autre chose qu'un Kill. Le cas est réel : une cible peut avoir quitté le
     *              plateau entre le choix (355.5) et la résolution (359.3.e.2)
     */
    public function toTrash(Boardgame $game, CardInstance $card): bool
    {
        $zone = $this->zoneHolding($game, $card);

        if ($zone === null) {
            return false;
        }

        $zone->remove($card->instanceId);
        // 124.1 (les dégâts tombent ici) et 186.1 (un token cesse d'exister au Trash), les deux
        // portées par le point de passage unique ({@see ZoneTransfer}).
        $this->zones->into($game, $card, ZoneId::Trash, $game->player($card->ownerIndex())->trash);

        return true;
    }

    /**
     * **429.1.a.1 — l'Active Kill**, c'est-à-dire les deux gestes dans l'ordre que la 429.1.a.1.b
     * impose (`#annoncer-avant`).
     *
     * **L'annonce a lieu même si le déplacement échoue**, et c'est délibéré : les deux réponses
     * viennent de règles différentes. `toTrash()` rend `false` quand la carte n'est plus sur le
     * Board, ce que la 359.3.e.2 traite comme une instruction qu'on ne peut pas suivre ; mais une
     * carte qui vient d'être annoncée morte et qu'on ne trouve plus est un état que rien de ce
     * moteur ne produit — l'atomicité de la 340.1 interdit qu'autre chose se glisse entre les deux
     * lignes. Inverser l'ordre pour « ne pas annoncer pour rien » ferait perdre l'annonce dans le
     * seul cas où elle compte.
     */
    public function byInstruction(Boardgame $game, CardInstance $card): bool
    {
        // <a id="avec-un-sort"></a>
        // **355.9.a.2 — « *When you kill a unit WITH A SPELL* »**, et ce que la charge utile
        // nomme est la SORTE de l'item qui résout (task-98, ⚖️ n°4).
        //
        // ```
        // 340.1.  Resolve the most recently placed Chain Item.
        // 355.9.a.2 "Spell" and "ability" refer to objects on the Chain unless specified otherwise.
        // ```
        //
        // **La cause se LIT sur la Chain plutôt que de descendre en argument**, et la 340.1 la
        // désigne sans ambiguïté : une instruction ne s'exécute que pendant la résolution d'un
        // item, et cet item est celui du dessus. C'est la stance d'`atABattlefield()` — le lieu
        // se lit après coup sur le plateau plutôt que dans un champ de plus — et elle évite de
        // traverser `EffectExecutor::perform()` avec un paramètre dont un seul handler a l'usage.
        //
        // **Ce n'est PAS `announce()` qui le fait**, et c'est ce qui rend la lettre vraie : un Kill
        // par dégâts LÉTAUX (323.4) passe par `announce()` sans item du tout, donc la clef est
        // ABSENTE et « *with a spell* » ne part pas — le sort a infligé des dégâts, il n'a pas tué
        // ({@see \App\Plugin\Riftbound\Game\Trigger\EventFacts} `#absente`).
        // 370.1.c — AVANT l'annonce : un Replacement s'applique « *before any qualifying event has
        // actually occurred* », et l'annonce EST ce que la 808.1.d.2 fait de l'événement.
        if ($this->isReplaced($game, $card)) {
            return false;
        }

        $this->announce($game, $card, $game->topChainItem()?->kind);

        return $this->toTrash($game, $card);
    }

    /**
     * La zone qui tient cette carte, ou `null` si aucune.
     *
     * `allZones()` balaie le plateau entier, ce qui est ce que la 429.2.a demande — « *any zone on
     * the board* » — plutôt qu'une liste de zones que chaque appelant devrait tenir à jour.
     */
    private function zoneHolding(Boardgame $game, CardInstance $card): ?Zone
    {
        foreach ($game->allZones() as $zone) {
            if ($zone->contains($card->instanceId)) {
                return $zone;
            }
        }

        return null;
    }
}
