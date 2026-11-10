<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Le verdict d'un étage de la comparaison** — un étage ({@see ComparisonStage}), ce qu'il a fait
 * ({@see StageStatus}), pourquoi il s'est tu, et les options encore en lice après lui.
 *
 * <a id="aucun-nombre"></a>
 * ## Aucun nombre — RFT-IA-005
 *
 * « *Aucun nombre ne traverse la frontière deck / profil* » (guideline §15, RFT-IA-005). Ce type ne porte **aucun
 * champ numérique** — pas de score, pas de poids, pas de rang : un étage dit **qui reste**, jamais **de combien**.
 * Un score de profil ne peut donc entrer dans la trace d'un étage 1 à 3 par construction ; le test le vérifie par
 * réflexion sur les propriétés. Les nombres de l'étage 4 restent où `LinearFeatureScorer` les écrit déjà
 * (`detail.scores`, `.agent/database.md` § `session_decisions`), hors de ce verdict.
 *
 * <a id="forme"></a>
 * ## Ce que la construction refuse, seule
 *
 * - `mute_by_default` sans raison (⚖️ E3-2 : muet **et le dit**) — une raison est permise partout ailleurs ;
 * - `decided` avec autre chose qu'**une** option en lice ;
 * - `narrowed` avec moins de **deux** options en lice : une seule a tranché, aucune ne rétrécit rien ;
 * - un identifiant d'option vide ou répété dans `remaining`.
 *
 * Ce qui relie un étage au précédent (`silent` et `mute_by_default` inchangés, `remaining` qui ne grandit jamais)
 * se lit dans {@see ComparisonTrace}, seul à voir la suite.
 */
final readonly class StageVerdict
{
    /**
     * @param list<string> $remaining les {@see OptionGroup::id()} encore en lice après l'étage
     *
     * @throws \InvalidArgumentException `#forme`
     */
    public function __construct(
        public ComparisonStage $stage,
        public StageStatus $status,
        public ?string $reason,
        public array $remaining,
    ) {
        if (StageStatus::MuteByDefault === $status && (null === $reason || '' === trim($reason))) {
            throw new \InvalidArgumentException(sprintf(
                'The stage %s is mute by default and says why: a reason is required.',
                $stage->value,
            ));
        }
        self::assertIds($stage, $remaining);
        if (StageStatus::Decided === $status && !self::isSingle($remaining)) {
            throw new \InvalidArgumentException(sprintf(
                'The stage %s decided: exactly one option remains, not %d.',
                $stage->value,
                \count($remaining),
            ));
        }
        if (StageStatus::Narrowed === $status && ([] === $remaining || self::isSingle($remaining))) {
            throw new \InvalidArgumentException(sprintf(
                'The stage %s narrowed without deciding: at least two options remain, not %d.',
                $stage->value,
                \count($remaining),
            ));
        }
    }

    /**
     * Clefs triées, `remaining` trié.
     *
     * @return array{reason: ?string, remaining: list<string>, stage: string, status: string}
     */
    public function toArray(): array
    {
        $remaining = $this->remaining;
        sort($remaining, \SORT_STRING);

        return [
            'reason' => $this->reason,
            'remaining' => $remaining,
            'stage' => $this->stage->value,
            'status' => $this->status->value,
        ];
    }

    /**
     * Une liste non vide dont la première clef est la dernière — sans littéral (`OptionTest::testNoNumericLiteral`).
     *
     * @param list<string> $remaining
     */
    private static function isSingle(array $remaining): bool
    {
        return [] !== $remaining && array_key_first($remaining) === array_key_last($remaining);
    }

    /** @param list<string> $remaining */
    private static function assertIds(ComparisonStage $stage, array $remaining): void
    {
        foreach ($remaining as $id) {
            if ('' === $id) {
                throw new \InvalidArgumentException(sprintf('The stage %s keeps no empty option id.', $stage->value));
            }
        }
        if (\count(array_unique($remaining)) !== \count($remaining)) {
            throw new \InvalidArgumentException(sprintf('The stage %s keeps an option once.', $stage->value));
        }
    }
}
