<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\EffectWindow;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\ReplacementSteps;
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

    /** The verbs an interdiction names (`effects[].verb`) that have a label in the pool (`verb.{id}`). */
    public const array VERBS = ['attack', 'rest', 'ko', 'block', 'set_active', 'play_character', 'add_life'];

    /** [Below](#duree) — the holes a line may leave without a value, filled by nothing. */
    public const array OPTIONAL = ['until'];

    /**
     * [Below](#duree) — the one label of the pool that is not a duration of the engine: « … your opponent's next End
     * Phase » posed during that opponent's turn, which ends at the end of THIS End Phase (E5/4.21.2).
     */
    public const string THIS_END_PHASE = 'this_end_phase';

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
        $missing = array_diff($template->holes(), array_keys($entry->params), self::OPTIONAL);
        if ([] !== $missing) {
            $holes = implode(', ', $missing);

            throw new \LogicException(sprintf('The line %s has no value for %s.', $entry->key, $holes));
        }

        $params = $this->labelled($entry->params);
        if (in_array('until', $template->holes(), true)) {
            $params['until'] = $this->until($entry->params);
        }

        return $this->translator->trans($template->value, $params, self::DOMAIN);
    }

    /**
     * The `{window}` hole filled by the label of the window (`window.{id}`, E5/4.19), in the language served — the
     * identifier itself for a window `EffectWindow` does not know.
     *
     * <a id="libelles"></a>
     * `{keyword}` and `{verb}` the same way (E5/4.21): `keyword.{id}` for an `EffectKeyword`, `verb.{id}` for a verb
     * of `VERBS` — the verbs an interdiction of the engine names —, the identifier itself otherwise; `{instead}` by
     * `instead.{id}`, the fact a replacement takes the place of (`ReplacementSteps::INSTEAD`, E5/4.27.1).
     *
     * @param array<string, int|string> $params
     *
     * @return array<string, int|string>
     */
    private function labelled(array $params): array
    {
        $window = EffectWindow::tryFrom((string) ($params['window'] ?? ''));
        if (null !== $window) {
            $params['window'] = $this->translator->trans($window->label(), [], self::DOMAIN);
        }
        if (null !== EffectKeyword::tryFrom((string) ($params['keyword'] ?? ''))) {
            $params['keyword'] = $this->translator->trans('keyword.' . $params['keyword'], [], self::DOMAIN);
        }
        if (in_array($params['verb'] ?? null, self::VERBS, true)) {
            $params['verb'] = $this->translator->trans('verb.' . $params['verb'], [], self::DOMAIN);
        }
        if (in_array($params['instead'] ?? null, ReplacementSteps::INSTEAD, true)) {
            $params['instead'] = $this->translator->trans('instead.' . $params['instead'], [], self::DOMAIN);
        }

        return $params;
    }

    /**
     * <a id="duree"></a>
     * The `{until}` hole (E5/4.21.1, ADR 0456 point 1): a space then the label of the duration (`until.{id}` in the
     * same pool, its `{subject}` filled by `until_subject`), the identifier itself for a duration `EffectDuration`
     * does not know — and NOTHING for a line without `until`, a value posed with no duration, whose sentence is then
     * the value alone ([`EffectValueLines`](EffectValueLines.php#duree)). A line with `until_label` writes that label
     * instead, when the effect ends (E5/4.21.2, ADR 0488 point 2: `this_turn`, or `THIS_END_PHASE`).
     *
     * @param array<string, int|string> $params
     */
    private function until(array $params): string
    {
        if (!isset($params['until'])) {
            return '';
        }
        $label = (string) ($params['until_label'] ?? $params['until']);
        $known = self::THIS_END_PHASE === $label || null !== EffectDuration::tryFrom($label);
        $subject = ['subject' => $params['until_subject'] ?? ''];

        return ' ' . ($known ? $this->translator->trans('until.' . $label, $subject, self::DOMAIN) : $label);
    }
}
