<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **La réponse de l'audit de réponse** (porte 4) — guideline §7.1, `12-9-17` §8 (b). Ce type porte une classe et ce
 * qui a été lu pour la poser ; l'audit lui-même est `ResponseAudit` (E3/2.13), sur les ressources publiques adverses.
 *
 * <a id="ne-bloque-pas"></a>
 * ## L'audit qualifie, il ne bloque jamais
 *
 * {@see self::blocks()} rend `false` pour **les quatre** classes, et pas seulement pour `uncertain`. La fiche demande
 * qu'*incertain* ne bloque pas et se dise ; ⚖️ E3-8 ajoute qu'une victoire trouvée sous un audit `open` « *n'est pas
 * forcée, et la trace le dit* » — **la trace**, pas un veto. Ce que la décision fait d'un `open` ou d'un `limited` est
 * une lecture de la politique (`ChainMainPhasePolicy`, 2.18) sur la trace ; l'écrire ici en ferait une règle cachée
 * dans un type qui ne décide rien. La méthode existe pour que ce choix soit nommé et testé, et qu'un lecteur ne le
 * redérive pas de la classe.
 *
 * <a id="raisons"></a>
 * ## Ce qui a été lu
 *
 * `reasons` dit ce que l'audit a lu : runes prêtes, cartes à coût nul dans la plage, effet public déclenché par notre
 * séquence. Une classe `uncertain` est un **aveu** et un aveu se dit : elle porte au moins une raison. Une raison vide
 * ou répétée se refuse.
 */
final readonly class ResponseAuditResult
{
    /**
     * @param list<string> $reasons
     *
     * @throws \InvalidArgumentException un `uncertain` sans raison, une raison vide ou répétée
     */
    public function __construct(
        public ResponseClass $class,
        public array $reasons,
    ) {
        if (ResponseClass::Uncertain === $class && [] === $reasons) {
            throw new \InvalidArgumentException('An uncertain audit says what it could not read.');
        }
        foreach ($reasons as $reason) {
            if ('' === trim($reason)) {
                throw new \InvalidArgumentException('An audit reason is never empty.');
            }
        }
        if (count(array_unique($reasons)) !== count($reasons)) {
            throw new \InvalidArgumentException('An audit never reads the same reason twice.');
        }
    }

    /** `#ne-bloque-pas` — toujours `false` : l'audit qualifie une décision, la trace en garde la classe. */
    public function blocks(): bool
    {
        return false;
    }

    /** @return array{class: string, reasons: list<string>} */
    public function toArray(): array
    {
        return ['class' => $this->class->value, 'reasons' => $this->reasons];
    }
}
