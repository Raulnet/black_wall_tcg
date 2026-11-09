<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\RefusalReason;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use RuntimeException;

/**
 * **Un index de deck qui ne tient pas** — refusé à la construction de {@see \App\Plugin\Riftbound\Game\Decision\
 * Playbook\Index\DeckIndex} ou de l'une de ses parties (task E2/1.14), en nommant le refus.
 *
 * <a id="refus"></a>
 * ## La liste fermée des refus
 *
 * `$refusal` est l'une des constantes de cette classe, que les tests et le lecteur (task 2.9) lisent plutôt que le
 * message. Ce sont les invariants que `DeckIndex.schema.json` (task 1.13) ne sait pas dire, plus les motifs du schéma
 * que l'objet tient aussi :
 *
 * - `pattern` — un slug de deck, un identifiant de carte, de Play ou d'étape hors de son motif ;
 * - `invalid_version` — une empreinte de Playbook qui n'est pas `sha256:` suivi de 64 chiffres hexadécimaux ;
 * - `duplicate_unclassified` — une carte listée deux fois dans `unclassified` (le `uniqueItems` du schéma) ;
 * - `duplicate_usage` — une carte qui sert deux fois la même étape du même Play ;
 * - `refused_and_served` — un usage refusé pour un (Play, étape) que la même carte sert par ailleurs : un usage est
 *   compilé ou refusé, jamais les deux ;
 * - `unclassified_with_usage` — une carte de `unclassified` qui porte un usage : une carte que l'index général ne
 *   classe pas ne passe aucun `CardFilter` (task 2.8) ;
 * - `unclassified_refusal_unlisted` — un refus `card_unclassified` dont la carte n'est pas dans `unclassified` ;
 * - `refusal_shape` — la variable et la case d'un refus ne sont pas celles que son motif demande
 *   ({@see RefusalReason::carriesVariable()}, {@see RefusalReason::carriesBox()}) ;
 * - `full_state_box` — une précondition résolue contre `full_state`, la case qu'aucun siège ne coche en partie.
 */
final class InvalidDeckIndex extends RuntimeException
{
    public const PATTERN = 'pattern';
    public const INVALID_VERSION = 'invalid_version';
    public const DUPLICATE_UNCLASSIFIED = 'duplicate_unclassified';
    public const DUPLICATE_USAGE = 'duplicate_usage';
    public const REFUSED_AND_SERVED = 'refused_and_served';
    public const UNCLASSIFIED_WITH_USAGE = 'unclassified_with_usage';
    public const UNCLASSIFIED_REFUSAL_UNLISTED = 'unclassified_refusal_unlisted';
    public const REFUSAL_SHAPE = 'refusal_shape';
    public const FULL_STATE_BOX = 'full_state_box';

    private function __construct(string $message, public readonly string $refusal)
    {
        parent::__construct('Invalid deck index: ' . $message);
    }

    public static function pattern(string $what, string $value): self
    {
        return new self(sprintf('%s "%s" does not follow its pattern.', $what, $value), self::PATTERN);
    }

    public static function invalidVersion(string $playbookVersion): self
    {
        return new self(sprintf(
            'playbook version "%s" is not "sha256:" followed by 64 lowercase hex digits.',
            $playbookVersion,
        ), self::INVALID_VERSION);
    }

    public static function duplicateUnclassified(string $cardId): self
    {
        return new self(sprintf('card "%s" is listed twice as unclassified.', $cardId), self::DUPLICATE_UNCLASSIFIED);
    }

    public static function duplicateUsage(string $cardId, string $play, string $step): self
    {
        return new self(
            sprintf('card "%s" serves step "%s" of Play "%s" twice.', $cardId, $step, $play),
            self::DUPLICATE_USAGE,
        );
    }

    public static function refusedAndServed(string $cardId, string $play, string $step): self
    {
        return new self(sprintf(
            'card "%s" is both refused and served for step "%s" of Play "%s".',
            $cardId,
            $step,
            $play,
        ), self::REFUSED_AND_SERVED);
    }

    public static function unclassifiedWithUsage(string $cardId): self
    {
        return new self(
            sprintf('card "%s" is unclassified yet carries a usage.', $cardId),
            self::UNCLASSIFIED_WITH_USAGE,
        );
    }

    public static function unclassifiedRefusalUnlisted(string $cardId): self
    {
        return new self(sprintf(
            'card "%s" is refused as "%s" but is not listed as unclassified.',
            $cardId,
            RefusalReason::CardUnclassified->value,
        ), self::UNCLASSIFIED_REFUSAL_UNLISTED);
    }

    public static function refusalShape(RefusalReason $reason, string $field, bool $expected): self
    {
        return new self(sprintf(
            'a "%s" refusal %s a %s.',
            $reason->value,
            $expected ? 'must name' : 'cannot name',
            $field,
        ), self::REFUSAL_SHAPE);
    }

    public static function fullStateBox(PreconditionVariable $variable): self
    {
        return new self(sprintf(
            'precondition on "%s" is resolved against "%s", which no seat checks in a game.',
            $variable->value,
            InformationBox::FullState->value,
        ), self::FULL_STATE_BOX);
    }
}
