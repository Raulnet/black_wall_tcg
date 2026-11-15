<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Game\Context\CurrentGame;
use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Query\RuleLocaleResolver;
use App\Core\Rule\Query\RulePointFactory;
use App\Repository\GameRepository;
use App\Repository\GameRuleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The rulebook browser (`docs/getdesign.md` §12.5) and the rule point (§12.6).
 *
 * **The text is served in the game's reference locale** (`RuleLocaleResolver`, ADR 0180): the page has no
 * locale of its own to offer, a rulebook is read in the language it was imported in.
 *
 * **The unit of page is the section, not the document.** 2 332 rules on one page is a
 * document, not a screen — the number is why the table of contents is permanent and why the
 * URL carries a section.
 */
#[Route('/rules')]
final class RuleController extends AbstractController
{
    /**
     * A number typed into the search field, as opposed to words.
     *
     * §12.5 asks for one field serving both accesses the plugin's `CLAUDE.md` already
     * describes — known number, or subject. Two fields would force the reader to classify
     * their own question before asking it; the shape of what they typed answers it instead.
     */
    private const RULE_NUMBER = '/^\d+(?:\.[0-9a-z]+)*$/';

    /**
     * The browser: table of contents, one section of rules, and the section's own mini-plan.
     */
    #[Route('', name: 'app_rule_index', methods: ['GET'])]
    public function index(
        Request $request,
        GameRepository $gameRepository,
        GameRuleRepository $ruleRepository,
        CurrentGame $currentGame,
        RuleLocaleResolver $localeResolver,
    ): Response {
        $rulebooks = $gameRepository->findAllWithRules();
        $game = $this->resolveGame($request, $currentGame, $rulebooks);
        if ($game === null) {
            return $this->render('rule/empty.html.twig');
        }

        $locale = $localeResolver->resolve($game);
        $query = trim((string) $request->query->get('q', ''));

        if (preg_match(self::RULE_NUMBER, $query) === 1) {
            return $this->redirectToRoute('app_rule_show', ['index' => $query, 'game' => $game->getId()]);
        }

        $contents = $ruleRepository->findTableOfContents($game, $locale);
        $section = $this->resolveSection($request, $contents);

        return $this->render('rule/index.html.twig', [
            'game' => $game,
            'currentGame' => $game,
            'rulebooks' => $rulebooks,
            'locale' => $locale,
            'contents' => $contents,
            'section' => $section,
            'query' => $query,
            'results' => $query === '' ? null : $ruleRepository->search($game, $query, $locale),
            'rules' => $query !== '' || $section === null
                ? []
                : $ruleRepository->findSectionContent($game, (string) $section->getRuleIndex(), $locale),
            'total' => $ruleRepository->countRules($game),
        ]);
    }

    /**
     * One entry: the rule, what it hangs under, what it clarifies, and what cites it.
     *
     * A section number lands here too and is sent back to the browser at that section —
     * `§ 101` is a number a reader can legitimately type or follow, and §12.6 is explicit
     * that a rule reference always leads somewhere.
     */
    #[Route('/{index}', name: 'app_rule_show', methods: ['GET'], requirements: ['index' => '\d+(?:\.[0-9a-z]+)*'])]
    public function show(
        string $index,
        Request $request,
        GameRepository $gameRepository,
        GameRuleRepository $ruleRepository,
        RulePointFactory $rulePointFactory,
        CurrentGame $currentGame,
        RuleLocaleResolver $localeResolver,
    ): Response {
        $rulebooks = $gameRepository->findAllWithRules();
        $game = $this->resolveGame($request, $currentGame, $rulebooks);
        if ($game === null) {
            throw $this->createNotFoundException(sprintf('No rule numbered %s.', $index));
        }

        $locale = $localeResolver->resolve($game);
        $rule = $ruleRepository->findOneByIndex($game, $index, $locale);
        if ($rule === null) {
            throw $this->createNotFoundException(sprintf('No rule numbered %s.', $index));
        }

        if ($rule->getKind()->isHeading()) {
            return $this->redirectToRoute('app_rule_index', [
                'game' => $game->getId(),
                'section' => $rule->getRuleIndex(),
            ]);
        }

        $point = $rulePointFactory->create($game, $rule, $locale);

        return $this->render('rule/show.html.twig', [
            'game' => $game,
            'currentGame' => $game,
            'rulebooks' => $rulebooks,
            'locale' => $locale,
            'point' => $point,
            'trail' => $point->path($rulePointFactory->headings($game, $rule, $locale)),
            'contents' => $ruleRepository->findTableOfContents($game, $locale),
        ]);
    }

    /**
     * The game whose rulebook is being read.
     *
     * The rulebook is not a filtered list: the game is the identity of the document, not a
     * criterion over it. It still travels in the query string so that `/rules/103.2.b` stays
     * the short, quotable URL §12.6 writes.
     *
     * Three answers, in order: the url, then the current game (§8.2), then a default.
     *
     * **The rulebook is the one screen where "all games" is not an answer.** A cards list can
     * legitimately span games; a rulebook cannot — `103.2.b` exists in all three documents and
     * says something different in each. So a cleared context does not empty this page, it
     * falls through to the default; and a current game with no rulebook loaded does the same
     * rather than showing an empty table of contents.
     *
     * That default is the **first game with a card corpus**, not the first alphabetically:
     * sorting by name alone opened `/rules` on Cyberpunk — correct, stable, and wrong in
     * practice, since the game being worked on is the one that has cards and decks. The
     * ordering says so without naming a game (`GameRepository::findAllWithRules()`).
     *
     * @param Game[] $rulebooks games whose rulebook is loaded
     */
    private function resolveGame(Request $request, CurrentGame $currentGame, array $rulebooks): ?Game
    {
        $chosen = $currentGame->apply($request);

        foreach ($rulebooks as $rulebook) {
            if ($chosen !== null && $rulebook->getId() === $chosen->getId()) {
                return $rulebook;
            }
        }

        return $rulebooks[0] ?? null;
    }

    /**
     * The section the browser is showing: the one named in the URL, or the first of the
     * document.
     *
     * A URL naming a section that does not exist falls back rather than 404s — the table of
     * contents beside it is the fix, and it is already on screen.
     *
     * @param GameRule[] $contents
     */
    private function resolveSection(Request $request, array $contents): ?GameRule
    {
        $wanted = trim((string) $request->query->get('section', ''));
        $first = null;

        foreach ($contents as $entry) {
            if ($entry->getKind() !== RuleKind::Section) {
                continue;
            }

            $first ??= $entry;

            if ($entry->getRuleIndex() === $wanted) {
                return $entry;
            }
        }

        return $first;
    }
}
