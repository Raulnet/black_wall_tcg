<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\PurposeClause;
use App\Plugin\Riftbound\Game\Play\ResourcePurpose;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;

/**
 * Ce qu'une carte du plateau donne quand on l'épuise — lu dans le **CardAst**, pas dans son texte.
 *
 * <a id="thesis"></a>
 * **C'est le premier endroit où la connaissance compilée hors ligne fait jouer une partie**, et
 * c'est la thèse du projet prise au mot (`README.md`, `docs/PROJECT_GUIDELINES.md`) : le texte
 * d'une carte n'est jamais interprété à l'exécution, il est compilé une fois en artefact
 * structuré, et le moteur lit l'artefact. Une expression régulière sur `rules.text` aurait donné
 * le même résultat sur `Seal of Discord` et se serait trompée sur les trois cartes dont le coût
 * n'est pas seulement un épuisement.
 *
 * **Ce que la sélection retient**, et rien d'autre :
 *
 * ```
 * kind    = activated          une capacité qu'on active, pas un déclenchement ni un statique
 * effect  = add_resource       429.1, mettre des ressources dans un Rune Pool
 * costs   = [exhaust]          EXACTEMENT un coût, et c'est l'épuisement
 * amount  = constant           un nombre, pas une formule à évaluer
 * ```
 *
 * **Trois cartes du corpus sont écartées par la troisième ligne, et c'est délibéré** :
 * `ogn-113-298`, `sfd-t03` et `unl-t05` demandent `kill` **en plus** de l'épuisement. Tuer est un
 * effet que rien n'exécute ici, et une carte dont on ne paierait que la moitié du coût donnerait
 * des ressources gratuites. Les écarter est un refus nommé, pas un trou : le jour où `kill`
 * existe, c'est cette liste de coûts qui s'allonge.
 *
 * **Une rune n'est pas concernée.** 164.2 donne ses deux capacités à toute rune de base *sans les
 * imprimer* : son artefact CardAst est vide, et c'est la règle qui la sert
 * (`AddAbility::ruleGrantedRuneEnergy()`). Chercher ici pour une rune ne rendrait jamais rien, ce
 * qui est correct et ne doit pas être « corrigé ».
 *
 * **Un artefact absent ne rend rien.** Ils sont gitignorés et une copie fraîche du dépôt n'en a
 * aucun tant que `riftbound:ast:generate` n'a pas tourné — la carte n'offre alors aucune action,
 * ce qui est plus sûr que de deviner.
 */
final readonly class RiftboundActivatedAdds
{
    private const EFFECT = 'add_resource';
    private const KIND = 'activated';
    private const COST = 'exhaust';

    public function __construct(
        private RiftboundCardAstReader $ast,
    ) {
    }

    /**
     * La capacité `[E] : Add` de cette carte, ou `null` si elle n'en a pas une exploitable.
     *
     * La **première** si une carte en portait deux : aucune du corpus n'en a deux aujourd'hui, et
     * choisir laquelle activer serait une décision de joueur (750) que rien ne sait poser.
     */
    public function forCard(
        string $cardId,
        ?Boardgame $board = null,
        ?int $seatIndex = null,
        ?CardInstance $source = null,
    ): ?AddAbility {
        $artifact = $this->ast->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        // <a id="un-add-de-niveau"></a>
        // 824.1.b.1 / 824.1.c / 377.2.b (task-180) — « *[Level 6][>] [>>][Reaction][>] [E]: [Add]
        // [1][A]* » (`Honeyfruit`) : une SECONDE capacité d'`[Add]`, Active tant que le contrôleur
        // tient le seuil, relu au plateau de la question. Sous le seuil elle n'existe pas (824.1.d) ;
        // au-dessus, c'est elle qui est servie, et c'est un écart NOMMÉ (task-180) : ce pipeline sert
        // UN `[Add]` par carte (`#thesis`), donc la capacité de base — même coût, une ressource de
        // moins — n'est pas offerte à côté. Le moteur offre moins que la règle, jamais plus.
        if ($board !== null && $seatIndex !== null) {
            foreach ($abilities as $ability) {
                $nested = is_array($ability) ? LevelAbility::activatedIn($ability) : null;
                $adds = $nested === null ? null : self::addOf($nested);

                if ($adds !== null && self::thresholdHolds($ability, $board, $seatIndex)) {
                    return $adds;
                }
            }
        }

        foreach ($abilities as $ability) {
            $adds = is_array($ability) ? self::abilityOf($ability) : null;
            if ($adds !== null) {
                return $adds;
            }
        }

        // `#un-add-au-lieu-de` — sans la source, le statut n'a personne sur qui se lire : l'`[Add]`
        // n'est pas servi (moins que la carte, jamais un nombre deviné).
        if ($source !== null) {
            foreach ($abilities as $ability) {
                $adds = is_array($ability) ? self::insteadOf($ability, $source->isEmpowered()) : null;
                if ($adds !== null) {
                    return $adds;
                }
            }
        }

        return null;
    }

    /**
     * <a id="un-add-au-lieu-de"></a>
     * **429.2 / 359.3.f.4 / 828.1.c (task-196) — « *[E]: [Add] [1]. If this is [Empowered], [Add] [2]
     * instead.* »** (`Platewyrm Egg`) : UN `[Add]` dont le montant se lit sur le statut de la SOURCE au
     * moment du geste. La grammaire écrit l'`[Add]` puis un `conditional` à `replacesPrevious` qui le
     * redit — même ressource, même domaine, un autre nombre — sous la condition `is_empowered` de la
     * source ; toute autre forme rend `null` (rien n'est offert). C'est le pendant de l'`EffectStep`
     * conditionnel que le compilateur écrit pour la même capacité (`RiftboundEffectCompiler`
     * `#fusionner`) : l'offre et la résolution lisent le même statut, donc le même nombre.
     *
     * @param array<string, mixed> $ability
     */
    public static function insteadOf(array $ability, bool $empowered): ?AddAbility
    {
        $effect = is_array($ability['effect'] ?? null) ? $ability['effect'] : [];
        $steps = ($effect['kind'] ?? null) === 'sequence' && is_array($effect['steps'] ?? null)
            ? array_values($effect['steps'])
            : [];

        if (count($steps) !== 2 || !is_array($steps[0]) || !is_array($steps[1])) {
            return null;
        }

        $branch = $steps[1];
        $condition = is_array($branch['condition'] ?? null) ? $branch['condition'] : [];

        if (($branch['kind'] ?? null) !== 'conditional' || ($branch['replacesPrevious'] ?? null) !== true
            || ($branch['else'] ?? null) !== null || !is_array($branch['then'] ?? null)
            || ($condition['kind'] ?? null) !== 'named'
            || ($condition['conditionId'] ?? null) !== EmpoweredAbility::CONDITION
            || (($condition['of'] ?? [])['determiner'] ?? null) !== 'self'
        ) {
            return null;
        }

        $base = self::abilityOf([...$ability, 'effect' => $steps[0]]);
        $instead = self::abilityOf([...$ability, 'effect' => $branch['then']]);

        if ($base === null || $instead === null || $base->resource !== $instead->resource
            || $base->domain !== $instead->domain
        ) {
            return null;
        }

        return $empowered ? $instead : $base;
    }

    /**
     * **429.2 / 429.5 — ce qu'une capacité ACTIVÉE ajoute**, ou `null` quand elle n'est pas un
     * `[Add]` que ce pipeline sert : la forme de `#thesis`, ou « *[Add] [N][X]* » écrit en DEUX pas
     * (une Energy et un Power, 429.5 — « *"Add [1][G]." means "Add 1 Energy and 1 Power of the Calm
     * domain."* »), servi par un seul geste (`AddAbility` `#deux-ressources`).
     *
     * @param array<string, mixed> $ability
     */
    public static function addOf(array $ability): ?AddAbility
    {
        $single = self::abilityOf($ability);

        if ($single !== null) {
            return $single;
        }

        $effect = is_array($ability['effect'] ?? null) ? $ability['effect'] : [];
        $steps = ($effect['kind'] ?? null) === 'sequence' && is_array($effect['steps'] ?? null)
            ? array_values($effect['steps'])
            : [];

        if (count($steps) !== 2 || ($ability['useRestriction'] ?? null) !== null) {
            return null;
        }

        $energy = self::abilityOf([...$ability, 'effect' => $steps[0]]);
        $power = self::abilityOf([...$ability, 'effect' => $steps[1]]);

        if ($energy === null || $power === null || !$energy->isEnergy() || $power->isEnergy()) {
            return null;
        }

        return new AddAbility(AddAbility::POWER, $power->domain, $power->amount, null, $energy->amount);
    }

    /**
     * 824.1.c — le seuil de la Level Ability tient-il pour ce siège ? Une condition illisible ne tient
     * pas : la carte a déjà été refusée par son nom au compilateur.
     *
     * @param array<string, mixed> $ability
     */
    private static function thresholdHolds(array $ability, Boardgame $board, int $seatIndex): bool
    {
        try {
            return LevelAbility::conditionOf($ability)->isSatisfiedBy($board, $seatIndex, null);
        } catch (EffectNotCompilable) {
            return false;
        }
    }

    /**
     * <a id="un-montant-choisi"></a>
     * **204.3.b / 429.2 — « *[E]: Pay any amount of Energy to [Add] that much [A]* »** (`Ancient
     * Henge`, task-171) : ce que la capacité ajoute PAR Energy payée, ou `null`.
     *
     * Le montant est CHOISI au geste (`add:amount:{X}:{instance}`, `RiftboundTurnActions`
     * `#un-add-a-montant`) : la 429.2 fait résoudre un `[Add]` dès qu'il est finalisé, hors Chain
     * et sans Priority (429.2.a), donc le montant ne se demande pas en résolution comme celui de
     * `Bullet Time` (204.3.b) — il fait partie du geste qui l'active. L'objet rendu porte le montant
     * `1`, l'unité que le geste multiplie.
     */
    public function anyAmountForCard(string $cardId): ?AddAbility
    {
        $artifact = $this->ast->read($cardId);

        foreach ($artifact['abilities'] ?? [] as $ability) {
            if (!is_array($ability) || !self::paysAnyAmountToAdd($ability)) {
                continue;
            }

            $then = $ability['effect']['then'];
            $resource = $then['resource'] ?? null;

            if ($resource !== AddAbility::POWER && $resource !== AddAbility::ENERGY) {
                return null;
            }

            return new AddAbility($resource, $resource === AddAbility::POWER ? ($then['domain'] ?? null) : null);
        }

        return null;
    }

    /**
     * `#un-montant-choisi` — la forme exacte : une activée dont le seul coût est `[E]` sur elle-même,
     * et dont l'effet est un `cost_gated` qui paie un montant CHOISI d'Energy pour ajouter « *that
     * much* ». Le compilateur la reconnaît par la même fonction (`RiftboundEffectCompiler`
     * `#un-add-a-montant-choisi`).
     *
     * @param array<string, mixed> $ability
     */
    public static function paysAnyAmountToAdd(array $ability): bool
    {
        $costs = is_array($ability['costs'] ?? null) ? $ability['costs'] : [];
        $effect = is_array($ability['effect'] ?? null) ? $ability['effect'] : [];
        $cost = is_array($effect['cost'] ?? null) ? $effect['cost'] : [];
        $then = is_array($effect['then'] ?? null) ? $effect['then'] : [];

        return ($ability['kind'] ?? null) === self::KIND
            && count($costs) === 1 && (($costs[0] ?? [])['kind'] ?? null) === self::COST
            && (($costs[0] ?? [])['target']['determiner'] ?? null) === 'self'
            && ($ability['useRestriction'] ?? null) === null
            && ($effect['kind'] ?? null) === 'cost_gated' && ($effect['optional'] ?? null) === false
            && ($cost['kind'] ?? null) === 'resource' && ($cost['resource'] ?? null) === AddAbility::ENERGY
            && ($cost['amount']['kind'] ?? null) === 'chosen_amount'
            && ($then['effectId'] ?? null) === self::EFFECT && ($then['amount']['kind'] ?? null) === 'chosen_amount';
    }

    /**
     * @param array<string, mixed> $ability
     */
    private static function abilityOf(array $ability): ?AddAbility
    {
        if (($ability['kind'] ?? null) !== self::KIND) {
            return null;
        }

        $costs = array_map(
            static fn (array $cost): mixed => $cost['kind'] ?? null,
            is_array($ability['costs'] ?? null) ? $ability['costs'] : [],
        );
        if ($costs !== [self::COST]) {
            return null;
        }

        $effect = is_array($ability['effect'] ?? null) ? $ability['effect'] : [];
        if (($effect['effectId'] ?? null) !== self::EFFECT) {
            return null;
        }

        $amount = is_array($effect['amount'] ?? null) ? $effect['amount'] : [];
        if (($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null)) {
            return null;
        }

        $resource = $effect['resource'] ?? null;
        if ($resource !== AddAbility::ENERGY && $resource !== AddAbility::POWER) {
            return null;
        }

        // 377.2.b — la BORNE d'usage que la carte écrit sur ce qu'elle ajoute (task-104). Une
        // forme que le vocabulaire fermé ne sait pas dire rend `null` ici, et la capacité n'est
        // **pas offerte** : offrir une Energy librement dépensable là où la carte la réserve
        // donnerait PLUS que la carte, ce que `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` interdit.
        $purposes = $ability['useRestriction']['purposes'] ?? null;
        $purpose = null;

        if ($purposes !== null) {
            $purpose = self::purposeOf(is_array($purposes) ? array_values($purposes) : []);

            if ($purpose === null) {
                return null;
            }
        }

        return new AddAbility(
            $resource,
            // 163.1.a : une Energy n'a pas de domaine, et l'artefact d'un Power Universal n'en
            // porte pas non plus (163.2.b). `AddAbility` refuserait le premier cas.
            $resource === AddAbility::POWER ? ($effect['domain'] ?? null) : null,
            $amount['amount'],
            $purpose,
        );
    }

    /**
     * La borne d'usage de cette capacité, ou `null` quand une de ses clauses sort du vocabulaire.
     *
     * **Un seul lecteur pour les deux chemins d'un `[Add]`** : celui-ci sert le geste `add:exhaust:`
     * de la 444.2.c, et {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler} sert
     * la résolution d'une capacité activée — les deux lisent la **même** clef d'artefact et
     * construisent le **même** objet, donc une carte ne peut pas être bornée d'un côté et libre de
     * l'autre.
     *
     * @param list<mixed> $purposes
     */
    private static function purposeOf(array $purposes): ?ResourcePurpose
    {
        $clauses = [];

        foreach ($purposes as $purpose) {
            $clause = is_array($purpose) ? PurposeClause::fromArtifact($purpose) : null;

            if ($clause === null) {
                return null;
            }

            $clauses[] = $clause;
        }

        return $clauses === [] ? null : new ResourcePurpose($clauses);
    }
}
