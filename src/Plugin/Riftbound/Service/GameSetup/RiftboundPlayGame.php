<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Contract\PlayGameInterface;
use App\Core\Evaluation\Term;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationInputs;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StateEvaluator;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Game\OvertimeRule;

/**
 * **Le contexte de jeu d'un siège Riftbound** — l'implémentation de {@see PlayGameInterface} (fiche 3.2). Elle vit
 * à côté de {@see PlayGameContextFactory}, avec les fabriques de vue, et non dans `Game/Decision/` : elle lit des
 * entités Doctrine.
 *
 * <a id="composition"></a>
 * ## Elle compose, elle ne lit rien elle-même
 *
 * Les identifiants de cases deviennent un {@see InformationBoxes} par le chemin de partie (`forPlay: true`), donc
 * `full_state` et un identifiant inconnu sont refusés avant tout ; l'historique public du siège jusqu'au rang du
 * snapshot, puis le contexte construit dessus, viennent de la fabrique, qui porte ses propres refus (snapshot
 * étranger, siège hors du Duel, siège sans deck) — l'historique n'est projeté qu'une fois.
 *
 * <a id="les-termes"></a>
 * ## Les termes de l'évaluateur, sur un état
 *
 * La réponse est {@see StateEvaluator::evaluate()} (task E3/2.10) : le contexte, l'historique, les paramètres du mode
 * et l'horloge, ces deux derniers lus dans l'**état** du snapshot (`#le-mode-et-lhorloge`) — une donnée passée,
 * l'évaluateur ne lit jamais un `Boardgame`. Les entrées de l'arbitre sont {@see EvaluationInputs::none()} :
 * `PlayGame` évalue un **état**, pas une décision, donc `flexibility` et `alignment` restent
 * `unavailable (requires:decision_space)` et `pressure` `unavailable (requires:response_audit)`. Chaque cas
 * d'`EvaluationTerm` a une clef, et un terme non mesuré dit sa raison.
 *
 * <a id="le-mode-et-lhorloge"></a>
 * ## Le mode et l'horloge, lus dans l'état
 *
 * `mode` est la valeur de {@see GameMode} que l'état porte ; `clock` est relue par {@see ModeClock::fromArray()}, le
 * lecteur du moteur (absente d'un état 1.106 : inerte, la lecture de `Boardgame::fromArray()`) ; les paramètres sont
 * `ModeParameters::of(mode, règle)` sous la règle d'overtime que l'horloge a fixée, la standard sinon — ce que rend
 * `Boardgame::modeParameters()`, sans restaurer le plateau. Les imports de `Game\` se limitent à `Decision\`,
 * `Clock\ModeClock`, `GameMode`, `ModeParameters` et `OvertimeRule` (`RiftboundPlayGameTest`).
 */
final readonly class RiftboundPlayGame implements PlayGameInterface
{
    private const SLUG = 'riftbound';

    public function __construct(
        private PlayGameContextFactory $contexts,
        private StateEvaluator $evaluator,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === self::SLUG;
    }

    public function playGame(GameSession $session, GameSnapshot $snapshot, int $seat, array $boxes): array
    {
        $boxes = InformationBoxes::fromIds($boxes, forPlay: true);
        $history = $this->contexts->historyFor($session, $snapshot, $seat);

        return $this->terms($this->contexts->contextOn($session, $history, $boxes), $history, $snapshot);
    }

    /**
     * <a id="sans-session"></a>
     * **Les termes d'un contexte déjà construit** — la moitié de {@see self::playGame()} qui ne lit aucune entité en
     * base (task 3.10). Le coureur de scénario l'appelle sur une partie jouée EN MÉMOIRE, qu'aucune `GameSession` en
     * base ne porte (⚖️ B1) : il construit l'historique et le contexte lui-même, et passe le snapshot dont l'état
     * donne le mode et l'horloge (`#le-mode-et-lhorloge`).
     *
     * @return array<string, Term> le nom du terme => le terme
     */
    public function terms(PlayGameContext $context, PublicHistory $history, GameSnapshot $snapshot): array
    {
        $state = $snapshot->getState();
        $clock = self::clockOf($state);

        return $this->evaluator->evaluate(
            $context,
            $history,
            ModeParameters::of(self::modeOf($state), $clock->overtimeRule() ?? OvertimeRule::Standard408_2),
            $clock,
            EvaluationInputs::none(),
        );
    }

    /** @param array<string, mixed> $state */
    private static function clockOf(array $state): ModeClock
    {
        if (!array_key_exists('clock', $state)) {
            return ModeClock::inert();
        }
        $players = $state['players'] ?? null;

        return ModeClock::fromArray($state['clock'], is_array($players) ? count($players) : 0);
    }

    /** @param array<string, mixed> $state */
    private static function modeOf(array $state): GameMode
    {
        $mode = $state['mode'] ?? null;
        if (!is_string($mode)) {
            throw new \InvalidArgumentException('A Riftbound state names its mode.');
        }

        return GameMode::from($mode);
    }
}
