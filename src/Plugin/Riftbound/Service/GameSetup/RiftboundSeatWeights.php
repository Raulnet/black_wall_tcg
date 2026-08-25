<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\AI\Repository\AiProfileRepository;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeightsCatalog;
use App\Repository\GameRepository;

/**
 * **Les poids d'un profil, lus en base une fois et gardés pour la session** — ce que `.agent/ai.md`
 * demande mot pour mot : « *ils sont lus au démarrage de chaque partie et cachés en mémoire pour la
 * durée de la session* ».
 *
 * <a id="pourquoi-un-cache"></a>
 * ## Le cache n'est pas une optimisation, c'est une garantie de DÉTERMINISME
 *
 * `RiftboundSeatPolicyResolver` résout un profil **à chaque pas** d'une partie CPU — la mesure de
 * référence en déroule 13 630. Sans mémoire, ce serait autant de requêtes ; mais surtout, deux
 * lectures d'une même partie pourraient tomber de part et d'autre d'un
 * `riftbound:ai:profiles:import`, et la partie changerait de stratégie en son milieu **sans qu'une
 * ligne ne plante**. Un profil est donc lu une fois par processus, et la mesure de la tranche 3
 * compare bien deux profils et non quatre moitiés.
 *
 * C'est le même raisonnement que `.agent/database.md` tient sur les decks : « *une partie qui se
 * relirait depuis son deck jouerait une autre manche après une remise à zéro* ».
 *
 * <a id="absent-n-est-pas-vide"></a>
 * ## Un profil inconnu rend `null`, jamais un vecteur vide
 *
 * Les deux se comportent pareil dans la somme — le Core ne pondère que ce qu'on lui donne — et ils
 * disent le contraire l'un de l'autre : un vecteur vide serait un profil qui ne pense rien, et
 * toutes ses options noteraient zéro, donc l'ordre de l'offre trancherait tout. Ce serait
 * `first_*` **sous un autre nom**, écrit dans `decided_by`, et une mesure ne pourrait plus le
 * distinguer.
 *
 * Le `null` remonte donc jusqu'à `GameSessionController::assertBehavioursExist()`, qui refuse en
 * `422` **à la création** de la partie — « *pendant que le client est encore devant son formulaire* ».
 */
final class RiftboundSeatWeights implements SeatWeightsCatalog
{
    private const GAME_SLUG = 'riftbound';

    /** @var array<string, SeatWeights>|null la lecture unique (`#pourquoi-un-cache`) */
    private ?array $cache = null;

    /**
     * Ce que l'écran de création dit de chaque profil, lu dans la MÊME requête que les poids.
     *
     * L'aveu d'un profil de conception vit dans `ai_profiles.description`, écrit par l'import — donc
     * l'écran le rend sans avoir à savoir ce qu'est une provenance, et il ne peut pas diverger de la
     * ligne qu'il décrit.
     *
     * @var array<string, array{label: string, description: string}>
     */
    private array $described = [];

    public function __construct(
        private readonly GameRepository $games,
        private readonly AiProfileRepository $profiles,
    ) {
    }

    /** Les poids de ce profil, ou `null` si le jeu n'en déclare aucun sous ce nom. */
    public function named(string $profile): ?SeatWeights
    {
        return $this->all()[$profile] ?? null;
    }

    /**
     * Ce que l'écran de création affiche pour un profil, ou `null` s'il n'existe pas.
     *
     * @return array{label: string, description: string}|null
     */
    public function describe(string $profile): ?array
    {
        $this->all();

        return $this->described[$profile] ?? null;
    }

    /**
     * Tous les profils du jeu, clefés par nom.
     *
     * @return array<string, SeatWeights>
     */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $game = $this->games->findOneBy(['slug' => self::GAME_SLUG]);
        if (!$game instanceof Game) {
            // Une base sans jeu n'a aucun profil, et c'est un fait plutôt qu'une erreur : les tests
            // unitaires du moteur tournent sans corpus. Le cache retient le vide pour ne pas
            // reposer la question à chaque pas.
            return $this->cache = [];
        }

        $loaded = [];
        foreach ($this->profiles->forGame($game) as $profile) {
            $name = $profile->getName();
            if ($name === null) {
                continue;
            }

            $weights = [];
            foreach ($profile->getWeights() as $weight) {
                $feature = $weight->getFeature();
                if ($feature !== null) {
                    $weights[$feature] = $weight->getWeight();
                }
            }

            // Un profil SANS aucun poids n'entre pas : il noterait tout à zéro et se comporterait
            // comme `first_*` en s'appelant autrement (`#absent-n-est-pas-vide`).
            if ($weights !== []) {
                $loaded[$name] = SeatWeights::named($name, $weights);
                $this->described[$name] = [
                    'label' => $profile->getLabel() ?? $name,
                    'description' => $profile->getDescription() ?? '',
                ];
            }
        }

        return $this->cache = $loaded;
    }
}
