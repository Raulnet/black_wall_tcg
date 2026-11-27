<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\EffectWindow;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The sentence of a journal line, in the language served (one-piece E5/4.7, ADR 0371): the template of its key in the
 * `onepiece_journal` pool, its holes filled by its values. The language is the translator's — the request's, English
 * by default —; no selector.
 *
 * A key with a template whose hole has no value THROWS: a sentence is never served with a hole left open. A key
 * without a template (a kind of fact no task has given its line yet) gives `text: null`.
 */
final readonly class JournalText
{
    public const string DOMAIN = 'onepiece_journal';

    public function __construct(private TranslatorInterface $translator)
    {
    }

    /**
     * @return array{sequence: int, turn: int, seat: int|null, key: string, params: array<string, int|string>,
     *     text: string|null}
     */
    public function line(JournalEntry $entry): array
    {
        return [
            'sequence' => $entry->sequence,
            'turn' => $entry->turn,
            'seat' => $entry->seat,
            'key' => $entry->key,
            'params' => $entry->params,
            'text' => $this->text($entry),
        ];
    }

    /** The language served — the translator's, which `JournalCardNames` names a card in. */
    public function locale(): string
    {
        return $this->translator->getLocale();
    }

    public function text(JournalEntry $entry): ?string
    {
        $template = $entry->template();
        if (null === $template) {
            return null;
        }
        $missing = array_diff($template->holes(), array_keys($entry->params));
        if ([] !== $missing) {
            $holes = implode(', ', $missing);

            throw new \LogicException(sprintf('The line %s has no value for %s.', $entry->key, $holes));
        }

        return $this->translator->trans($template->value, $this->labelled($entry->params), self::DOMAIN);
    }

    /**
     * The `{window}` hole filled by the label of the window (`window.{id}`, E5/4.19), in the language served — the
     * identifier itself for a window `EffectWindow` does not know.
     *
     * @param array<string, int|string> $params
     *
     * @return array<string, int|string>
     */
    private function labelled(array $params): array
    {
        $window = EffectWindow::tryFrom((string) ($params['window'] ?? ''));
        if (null === $window) {
            return $params;
        }

        return [...$params, 'window' => $this->translator->trans($window->label(), [], self::DOMAIN)];
    }
}
