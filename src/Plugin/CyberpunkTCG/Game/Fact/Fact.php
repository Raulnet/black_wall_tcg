<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Fact;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\StateReader;

/**
 * What an ACCEPTED answer leaves: the seat that answered, the kind of request it answered, the option it chose (the
 * kind of its action and what it designates) and the identifier of that action.
 *
 * <a id="forme"></a>
 * `{seat, kind, option, designates, actionId}`, every key always written. The identifier is redundant with the option
 * and the designations on purpose (`LegalAction`, ancre `identifiant`): it is the key a replay judges again against
 * the offer of the state the fact was recorded on, and the `action_id` of its `session_decisions` row (fiche 4.2) —
 * the re-read checks that the three agree, and throws when they do not.
 *
 * <a id="ce-qu-il-ne-porte-pas"></a>
 * **Only the answer, never its consequences**: what the answer does to the state (the first player set, a hand
 * shuffled back and redrawn, 7.9.3) is applied again from the fact by the rule that applies it (`FactApplier`), and
 * the chance it draws comes again from the seed of the origin (fiche 2.1). The alternatives the seat had are not
 * stored either: they are the offer of the state the fact applies to (`LegalActions::offer()`).
 */
final readonly class Fact
{
    private const array KEYS = ['seat', 'kind', 'option', 'designates', 'actionId'];

    public function __construct(
        public int $seat,
        public RequestKind $kind,
        public LegalAction $action,
    ) {
        if (0 !== $seat && 1 !== $seat) {
            throw new \InvalidArgumentException(sprintf('A fact is a seat\'s answer, seat 0 or 1, not %d.', $seat));
        }
        if ($action->kind->request() !== $kind) {
            throw new \InvalidArgumentException(sprintf(
                'The option "%s" does not answer a `%s` request.',
                $action->kind->value,
                $kind->value,
            ));
        }
    }

    /** The rule of the request answered — the `rule` of its `session_decisions` row. */
    public function rule(): string
    {
        return $this->kind->rule();
    }

    /** @return array{seat: int, kind: string, option: string, designates: list<string>, actionId: string} */
    public function toArray(): array
    {
        return [
            'seat' => $this->seat,
            'kind' => $this->kind->value,
            'option' => $this->action->kind->value,
            'designates' => $this->action->designates,
            'actionId' => $this->action->id,
        ];
    }

    /** @param array<mixed> $data a payload this class wrote; anything else THROWS */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'fact');
        $action = new LegalAction(
            ActionKind::from(StateReader::string($data, 'option')),
            self::identities(StateReader::array($data, 'designates')),
        );
        $id = StateReader::string($data, 'actionId');
        if ($id !== $action->id) {
            throw new \InvalidArgumentException(sprintf(
                'The fact names the action "%s", but its option and designations make "%s".',
                $id,
                $action->id,
            ));
        }

        return new self(
            StateReader::int($data, 'seat'),
            RequestKind::from(StateReader::string($data, 'kind')),
            $action,
        );
    }

    /**
     * @param array<mixed> $designates
     *
     * @return list<string>
     */
    private static function identities(array $designates): array
    {
        if (!array_is_list($designates)) {
            throw new \InvalidArgumentException('Fact key "designates" must be a list of identities.');
        }

        return array_map(static function (mixed $identity): string {
            if (!is_string($identity)) {
                throw new \InvalidArgumentException('Fact key "designates" must be a list of identities.');
            }

            return $identity;
        }, $designates);
    }
}
