<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Game\RefusalCode;

/**
 * **La réponse de la porte « légalité et arithmétique »** — guideline §7.1 : la séquence trouvée par un balayage est
 * **rejouée** sur une copie, et le moteur en fait l'arithmétique, dont la règle du dernier point (473.1.b). La porte
 * ne calcule rien : elle rapporte ce que le moteur a répondu.
 *
 * <a id="refus"></a>
 * ## Un refus porte le code ET la règle du moteur
 *
 * Un refus du moteur (`TurnRuleViolationException`) porte un {@see RefusalCode} — ce qui n'allait pas — et la règle qui
 * a refusé. Les deux sont gardés : `RefusalCode` `#codes` dit qu'un code n'est pas un numéro de règle et que les
 * fusionner perdrait l'un ou l'autre. `accepted` est vrai si et seulement si aucun refus n'est porté.
 *
 * Le seul import hors `Game\Decision\` du dossier est `RefusalCode` : un **nom** de refus, un enum sans comportement,
 * jamais une mécanique (ADR 0065).
 */
final readonly class LegalityResult
{
    /** @throws \InvalidArgumentException un résultat accepté qui porte un refus, ou refusé sans code ni règle */
    public function __construct(
        public bool $accepted,
        public ?RefusalCode $refusal,
        public ?string $refusalRule,
    ) {
        if ($accepted && (null !== $refusal || null !== $refusalRule)) {
            throw new \InvalidArgumentException('An accepted sequence carries no refusal.');
        }
        if (!$accepted && (null === $refusal || null === $refusalRule || '' === trim($refusalRule))) {
            throw new \InvalidArgumentException('A refused sequence names the engine refusal code and its rule.');
        }
    }

    public static function accepted(): self
    {
        return new self(true, null, null);
    }

    public static function refused(RefusalCode $refusal, string $rule): self
    {
        return new self(false, $refusal, $rule);
    }

    /** @return array{accepted: bool, refusal: ?string, rule: ?string} */
    public function toArray(): array
    {
        return ['accepted' => $this->accepted, 'refusal' => $this->refusal?->value, 'rule' => $this->refusalRule];
    }
}
