<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use RuntimeException;

/**
 * **Un Play qui ne tient pas** — refusé à la construction de {@see \App\Plugin\Riftbound\Game\Decision\Playbook\Play\
 * Play} ou de l'une de ses parties (task E2/1.9), en nommant le champ fautif et le refus.
 *
 * `$path` est le chemin du champ dans le format de fichier (`Play.schema.json`, task 1.8), ses clefs telles que le
 * schéma les écrit : `steps[1].id`, `steps[0].preconditions[2].value`, `links[0].to`, `discovery.discardReason`. Une
 * partie construite sans chemin ne connaît pas son rang dans une liste : elle écrit `steps[*]`, `preconditions[*]`,
 * et seul `Play` — qui tient les listes — écrit un index ; le lecteur (task 2.4) passera le chemin exact.
 *
 * <a id="refus"></a>
 * ## La liste fermée des refus
 *
 * `$refusal` est l'une des constantes de cette classe, que les tests et le lecteur lisent plutôt que le message.
 * Quatorze refus de la fiche — `null_horizon` (horizon < 1), `no_step`, `duplicate_step`, `self_link`,
 * `dedicated_without_deck`, `common_with_deck`, `discarded_without_reason`, `reason_outside_discarded`,
 * `operator_type` (l'opérateur n'admet pas le type de la variable), `value_type` (la valeur n'est pas du type de la
 * variable), `empty_card_filter`, `key_turns_beyond_horizon` (`Play#horizon`), `revision_order` (les numéros ne
 * partent pas de 1 ou ne croissent pas de un en un), `no_revision` — et six refus de FORME, les contraintes du
 * schéma que l'objet tient aussi : `empty` (texte ou liste vide), `pattern` (un `Slug`), `out_of_range` (sous un
 * minimum), `not_a_list`, `duplicate_value` (`uniqueItems`), `invalid_date`.
 *
 * **Le lien vers un Play inconnu n'est pas un refus ici** : sans magasin, « inconnu » ne se sait pas
 * (`PlayLink#cible-inconnue`, task 3.2). Ce que seul le lecteur voit (JSON illisible, `formatVersion`, clef inconnue,
 * nom hors d'un enum) sera ajouté par la 2.4.
 */
final class InvalidPlay extends RuntimeException
{
    public const NULL_HORIZON = 'null_horizon';
    public const NO_STEP = 'no_step';
    public const DUPLICATE_STEP = 'duplicate_step';
    public const SELF_LINK = 'self_link';
    public const DEDICATED_WITHOUT_DECK = 'dedicated_without_deck';
    public const COMMON_WITH_DECK = 'common_with_deck';
    public const DISCARDED_WITHOUT_REASON = 'discarded_without_reason';
    public const REASON_OUTSIDE_DISCARDED = 'reason_outside_discarded';
    public const OPERATOR_TYPE = 'operator_type';
    public const VALUE_TYPE = 'value_type';
    public const EMPTY_CARD_FILTER = 'empty_card_filter';
    public const KEY_TURNS_BEYOND_HORIZON = 'key_turns_beyond_horizon';
    public const REVISION_ORDER = 'revision_order';
    public const NO_REVISION = 'no_revision';
    public const EMPTY = 'empty';
    public const PATTERN = 'pattern';
    public const OUT_OF_RANGE = 'out_of_range';
    public const NOT_A_LIST = 'not_a_list';
    public const DUPLICATE_VALUE = 'duplicate_value';
    public const INVALID_DATE = 'invalid_date';

    private function __construct(string $message, public readonly string $path, public readonly string $refusal)
    {
        parent::__construct(sprintf('Invalid play at "%s": %s', $path, $message));
    }

    public static function nullHorizon(int $horizon): self
    {
        return new self(sprintf('a Play spans one turn at least, %d given.', $horizon), 'horizon', self::NULL_HORIZON);
    }

    public static function noStep(): self
    {
        return new self('a Play has one step at least, none given.', 'steps', self::NO_STEP);
    }

    public static function duplicateStep(int $index, string $id): self
    {
        return new self(
            sprintf('step id "%s" is already used by an earlier step.', $id),
            sprintf('steps[%d].id', $index),
            self::DUPLICATE_STEP,
        );
    }

    public static function selfLink(int $index, string $id): self
    {
        return new self(
            sprintf('"%s" is this Play: a Play links to another one.', $id),
            sprintf('links[%d].to', $index),
            self::SELF_LINK,
        );
    }

    public static function dedicatedWithoutDeck(): self
    {
        return new self('a dedicated Play names the deck it is written for.', 'deck', self::DEDICATED_WITHOUT_DECK);
    }

    public static function commonWithDeck(string $deck): self
    {
        return new self(sprintf('a common Play names no deck, "%s" given.', $deck), 'deck', self::COMMON_WITH_DECK);
    }

    public static function discardedWithoutReason(): self
    {
        return new self(
            'a discarded Play says why in discovery.discardReason.',
            'discovery.discardReason',
            self::DISCARDED_WITHOUT_REASON,
        );
    }

    public static function reasonOutsideDiscarded(PlayStatus $status): self
    {
        return new self(
            sprintf('only a discarded Play has a discard reason, this one is "%s".', $status->value),
            'discovery.discardReason',
            self::REASON_OUTSIDE_DISCARDED,
        );
    }

    public static function operatorType(
        string $path,
        PreconditionOperator $operator,
        PreconditionVariable $variable,
    ): self {
        return new self(
            sprintf(
                '"%s" does not compare "%s", a %s variable.',
                $operator->value,
                $variable->value,
                $variable->type()->value,
            ),
            $path,
            self::OPERATOR_TYPE,
        );
    }

    public static function valueType(string $path, PreconditionVariable $variable, string $given): self
    {
        return new self(
            sprintf('"%s" is a %s variable, %s given.', $variable->value, $variable->type()->value, $given),
            $path,
            self::VALUE_TYPE,
        );
    }

    public static function emptyCardFilter(string $path): self
    {
        return new self(
            'a card filter names one field at least: an empty one admits every card.',
            $path,
            self::EMPTY_CARD_FILTER,
        );
    }

    /** @param list<int> $keyTurns */
    public static function keyTurnsBeyondHorizon(array $keyTurns, int $horizon): self
    {
        return new self(
            sprintf('key turns %s span more than the %d-turn horizon.', implode(', ', $keyTurns), $horizon),
            'normalLine.keyTurns',
            self::KEY_TURNS_BEYOND_HORIZON,
        );
    }

    public static function revisionOrder(int $index, int $number): self
    {
        return new self(
            sprintf('revision %d expected (1 for the creation, then one by one), %d given.', $index + 1, $number),
            sprintf('revisions[%d].number', $index),
            self::REVISION_ORDER,
        );
    }

    public static function noRevision(): self
    {
        return new self('the revision history starts with the creation, none given.', 'revisions', self::NO_REVISION);
    }

    public static function empty(string $path): self
    {
        return new self('a value is required, an empty text or list is refused.', $path, self::EMPTY);
    }

    public static function pattern(string $path, string $value, string $pattern): self
    {
        return new self(sprintf('"%s" does not match %s.', $value, $pattern), $path, self::PATTERN);
    }

    public static function outOfRange(string $path, int $value, int $minimum): self
    {
        return new self(sprintf('%d is below the minimum %d.', $value, $minimum), $path, self::OUT_OF_RANGE);
    }

    public static function notAList(string $path): self
    {
        return new self('a list is expected, keys in order from zero.', $path, self::NOT_A_LIST);
    }

    public static function duplicateValue(string $path): self
    {
        return new self('this value is already in the list.', $path, self::DUPLICATE_VALUE);
    }

    public static function invalidDate(string $path, string $value): self
    {
        return new self(sprintf('"%s" is not an ISO date YYYY-MM-DD.', $value), $path, self::INVALID_DATE);
    }
}
