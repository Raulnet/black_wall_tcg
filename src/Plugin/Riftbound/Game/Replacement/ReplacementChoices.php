<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

/**
 * **371.2.a — ce que le plateau retient des Replacements OPTIONNELS** (task-160, schéma 1.67,
 * [ADR 0098](../../../../../docs/adr/0098-schema-1-67-le-remplacement-optionnel-et-les-buffs-depenses-pour-payer.md)) :
 * la question ouverte, les décisions déjà prises pour le pas en cours, et le geste à rejouer.
 *
 * <a id="rejouer-le-pas"></a>
 * ## L'arrêt ne reprend pas le pas, il le REJOUE — et c'est ce qui le rend possible partout
 *
 * Une mort arrive au milieu d'un Cleanup que 29 sites invoquent au milieu de méthodes qui
 * continuent après (`DeathReplacementShape` `#la-pile-ne-suffit-pas`) : aucune frame ne sait où
 * reprendre. Ce moteur n'en a pas besoin. Un pas est une fonction du plateau d'avant lui, et
 * `randomizerFor()` porte ses compteurs DANS le payload : rejouer le même pas depuis le même état
 * refait exactement les mêmes gestes. Le point d'interception lève donc quand une décision manque
 * ({@see ReplacementChoiceRequired}), la session repart de l'état d'avant le pas avec la question
 * posée, et une fois la réponse donnée le MÊME pas est rejoué : cette fois la décision est là, et
 * le Cleanup la LIT sans jamais s'interrompre — la « file de décisions demandées avant le Cleanup »
 * que la task-124 nommait.
 *
 * Qui rejoue : un pas de MOTEUR ou la décision d'un siège CPU sont refaits par le `advance()`
 * suivant, sans rien stocker (le même plateau redonne le même pas). Le GESTE d'un siège humain ne
 * se refait pas tout seul : la question le porte ({@see ReplacementQuestion}), la réponse le pose
 * en `replay`, et le `advance()` suivant le rejoue par le même chemin que `POST /action`.
 *
 * <a id="une-decision-pas-un-cout"></a>
 * ## Ce qui est stocké est une DÉCISION, jamais un coût ni un effet
 *
 * Le coût et le corps se recompilent de l'artefact ; ce qu'aucun calcul ne retrouve est ce que le
 * contrôleur a répondu (371.2.a). Une décision est CONSOMMÉE par la mort qu'elle tranche : elle ne
 * survit pas au pas qui l'a lue, donc une unité rappelée qui meurt plus tard est redemandée.
 */
final class ReplacementChoices implements \JsonSerializable
{
    /**
     * @param array<string, bool|string> $decisions instance → « appliquer » (371.2.a), ou le Replacement
     *                                           retenu parmi plusieurs (372, schéma 1.70 : sa clef)
     */
    public function __construct(
        private ?ReplacementQuestion $question = null,
        private array $decisions = [],
        private ?string $replayActionId = null,
        private ?int $replaySeatIndex = null,
    ) {
    }

    public function question(): ?ReplacementQuestion
    {
        return $this->question;
    }

    public function ask(ReplacementQuestion $question): void
    {
        if ($this->question !== null) {
            throw new \LogicException('Rule 371.2.a: a replacement question is already open.');
        }

        $this->question = $question;
    }

    /**
     * **371.2.a — le contrôleur tranche** : la décision est retenue pour le pas rejoué, et le geste
     * que la question portait devient le `replay`.
     */
    public function answer(bool|string $applies): ReplacementQuestion
    {
        $question = $this->question ?? throw new \LogicException('Rule 371.2.a: no replacement question is open.');

        $this->decisions[$question->instanceId] = $applies;
        $this->question = null;

        if ($question->replayActionId !== null) {
            $this->replayActionId = $question->replayActionId;
            $this->replaySeatIndex = $question->replaySeatIndex;
        }

        return $question;
    }

    /** Une décision prise sans question — `false` quand rien ne pourrait payer (`#une-offre-doit-etre-vraie`). */
    public function decide(string $instanceId, bool|string $applies): void
    {
        $this->decisions[$instanceId] = $applies;
    }

    /** La décision retenue pour cette mort, CONSOMMÉE — `null` quand personne n'a tranché. */
    public function consume(string $instanceId): bool|string|null
    {
        $decision = $this->decisions[$instanceId] ?? null;
        unset($this->decisions[$instanceId]);

        return $decision;
    }

    /** @return array{actionId: string, seatIndex: int}|null le geste à rejouer, RETIRÉ. */
    public function takeReplay(): ?array
    {
        if ($this->replayActionId === null || $this->replaySeatIndex === null) {
            return null;
        }

        $replay = ['actionId' => $this->replayActionId, 'seatIndex' => $this->replaySeatIndex];
        $this->replayActionId = null;
        $this->replaySeatIndex = null;

        return $replay;
    }

    /** Le siège dont le geste attend d'être rejoué, sans le retirer — `null` quand aucun n'attend. */
    public function replaySeat(): ?int
    {
        return $this->replaySeatIndex;
    }

    public function hasReplay(): bool
    {
        return $this->replayActionId !== null;
    }

    public function isEmpty(): bool
    {
        return $this->question === null && $this->decisions === [] && $this->replayActionId === null;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            ...($this->question === null ? [] : ['question' => $this->question]),
            ...($this->decisions === [] ? [] : ['decisions' => $this->decisions]),
            ...($this->replayActionId === null ? [] : ['replay' => [
                'actionId' => $this->replayActionId,
                'seatIndex' => $this->replaySeatIndex,
            ]]),
        ];
    }

    /**
     * Absente d'un état 1.66, et « aucune question, aucune décision » en est la lecture EXACTE : le
     * compilateur refusait `would_instead:die:optional`. La relecture LÈVE sur une forme inconnue.
     */
    public static function fromArray(mixed $data, int $seats): self
    {
        if ($data === null || $data === []) {
            return new self();
        }

        if (!is_array($data)) {
            throw new \UnexpectedValueException('Rule 371.2.a: replacement choices are malformed.');
        }

        $decisions = $data['decisions'] ?? [];
        $replay = $data['replay'] ?? null;

        if (!is_array($decisions) || array_filter($decisions, static fn (mixed $v): bool => !is_bool($v) && !is_string($v)) !== []
            || ($replay !== null && (!is_array($replay) || !is_string($replay['actionId'] ?? null)
                || !is_int($replay['seatIndex'] ?? null)))
        ) {
            throw new \UnexpectedValueException('Rule 371.2.a: replacement choices are malformed.');
        }

        /** @var array<string, bool|string> $decisions */
        return new self(
            is_array($data['question'] ?? null) ? ReplacementQuestion::fromArray($data['question'], $seats) : null,
            $decisions,
            is_array($replay) ? $replay['actionId'] : null,
            is_array($replay) ? $replay['seatIndex'] : null,
        );
    }
}
