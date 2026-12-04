<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Rule\Entity\GameRule;
use App\Core\Rule\Query\RuleLocaleResolver;
use App\Repository\GameRepository;
use App\Repository\GameRuleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * One rule, by its printed number — `GET /api/rules/riftbound/103.2.b`.
 *
 * This is the endpoint behind the `.rb-ruleref` chip of §12.6: a legality checklist, a
 * keyword tooltip or an import validation message cites a number, and needs the sentence
 * behind it without navigating away from what the reader is doing.
 *
 * Keyed by **game slug and rule number**, the two things a citation actually carries. The
 * database id appears nowhere: a caller citing a rule knows `103.2.b`, never row 1 487, and
 * a URL built from ids would break on the next re-import.
 *
 * Served in the game's reference locale unless `?locale=` names another, and `meta.locale` always names the
 * locale actually served (`RuleLocaleResolver`, ADR 0180).
 *
 * The rule is returned **with its context** — parents, children and cross-references, as
 * numbers — because a rule alone is one sentence at a median of 105 characters, and a caller
 * that only gets that sentence has to come back for the chain that makes it mean something.
 */
#[Route('/api/rules')]
final class RuleController extends AbstractController
{
    /**
     * The rulebook itself — `GET /api/rules/riftbound` (task-46).
     *
     * **Which revision does this database serve?** Every other route here answers a question
     * *inside* a document and takes for granted that everyone knows which document. That held as
     * long as a rulebook was replaced once; a new Set arrives with a new PDF, the import
     * overwrites `game_rules` in place, and nothing anywhere said what had been loaded.
     *
     * The answer is the date the document declares about itself, as written — see
     * `Game::$rulesVersion` for why it is a string. `null` is a real answer and not a hole: this
     * document does not declare one.
     *
     * **A game with no rule is a `404` and not a payload of zeroes.** "This game has no rulebook
     * loaded" and "this rulebook is empty" would be told apart by nothing in a `{rules: 0}`
     * body, and the second has never happened — the same stance `/api/decks/{id}/chains` takes
     * with `UNSUPPORTED_GAME`.
     */
    #[Route(
        '/{gameSlug}',
        name: 'api_rulebook_show',
        requirements: ['gameSlug' => '[a-z0-9_-]+'],
        methods: ['GET'],
    )]
    public function rulebook(
        string $gameSlug,
        GameRepository $gameRepository,
        GameRuleRepository $ruleRepository,
        RuleLocaleResolver $localeResolver,
    ): JsonResponse {
        $game = $gameRepository->findOneBy(['slug' => $gameSlug]);
        if ($game === null) {
            return $this->error('UNKNOWN_GAME', sprintf('No game with slug "%s".', $gameSlug));
        }

        $rules = $ruleRepository->countRules($game);
        if ($rules === 0) {
            return $this->error('NO_RULEBOOK', sprintf('No rulebook loaded for %s.', $gameSlug));
        }

        return $this->json([
            'success' => true,
            'data' => [
                'game' => $gameSlug,
                'name' => $game->getName(),
                'rulesVersion' => $game->getRulesVersion(),
                'rules' => $rules,
            ],
            'meta' => ['locale' => $localeResolver->resolve($game)],
        ]);
    }

    #[Route(
        '/{gameSlug}/{index}',
        name: 'api_rule_show',
        requirements: ['gameSlug' => '[a-z0-9_-]+', 'index' => '\d+(?:\.[0-9a-z]+)*'],
        methods: ['GET'],
    )]
    public function show(
        string $gameSlug,
        string $index,
        Request $request,
        GameRepository $gameRepository,
        GameRuleRepository $ruleRepository,
        RuleLocaleResolver $localeResolver,
    ): JsonResponse {
        $game = $gameRepository->findOneBy(['slug' => $gameSlug]);
        if ($game === null) {
            return $this->error('UNKNOWN_GAME', sprintf('No game with slug "%s".', $gameSlug));
        }

        // `?locale=` is an explicit override; without it, the game's reference locale (ADR 0180).
        $locale = $localeResolver->resolve($game, $request->query->getString('locale'));
        $rule = $ruleRepository->findOneByIndex($game, $index, $locale);

        if ($rule === null) {
            return $this->error('UNKNOWN_RULE', sprintf('No rule numbered %s in %s.', $index, $gameSlug));
        }

        return $this->json([
            'success' => true,
            'data' => $this->serialize($rule, $locale),
            'meta' => ['game' => $gameSlug, 'locale' => $locale],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(GameRule $rule, string $locale): array
    {
        $text = $rule->getText($locale);

        return [
            'index' => $rule->getRuleIndex(),
            'kind' => $rule->getKind()->value,
            'depth' => $rule->getDepth(),
            // Null, not an empty string: the rule exists and is simply not translated into
            // the requested locale, which is a different answer from "the rule says nothing".
            'text' => $text?->getText(),
            'title' => $text?->getTitle(),
            'parent' => $rule->getParentIndex(),
            'section' => $rule->getSectionIndex(),
            'part' => $rule->getPartIndex(),
            'cites' => $rule->getOutgoingRefs(),
            'citedBy' => $rule->getIncomingRefs(),
            // The unnumbered titles it cites (ADR 0535), each the section and the title, as the document prints it.
            'citesHeadings' => array_map(static fn (array $target): array => [
                'section' => $target['section'],
                'heading' => $target['heading'],
            ], $rule->getHeadingRefs()),
            'url' => $this->generateUrl('app_rule_show', [
                'index' => $rule->getRuleIndex(),
                'game' => $rule->getGame()?->getId(),
            ]),
        ];
    }

    private function error(string $code, string $message): JsonResponse
    {
        return $this->json(
            ['success' => false, 'error' => ['code' => $code, 'message' => $message]],
            Response::HTTP_NOT_FOUND,
        );
    }
}
