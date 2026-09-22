<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\AddAbility;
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
    public function forCard(string $cardId): ?AddAbility
    {
        $artifact = $this->ast->read($cardId);

        foreach ($artifact['abilities'] ?? [] as $ability) {
            $adds = $this->abilityOf($ability);
            if ($adds !== null) {
                return $adds;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $ability
     */
    private function abilityOf(array $ability): ?AddAbility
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
            $purpose = $this->purposeOf(is_array($purposes) ? array_values($purposes) : []);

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
    private function purposeOf(array $purposes): ?ResourcePurpose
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
