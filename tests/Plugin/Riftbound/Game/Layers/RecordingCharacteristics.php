<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * **Une source d'imprimés qui COMPTE ses passages** — le seul moyen d'observer le point fixe de la
 * 476 sans ouvrir le résolveur.
 *
 * Elle ne décide de rien et ne masque rien : elle délègue les deux questions de la couche 0 et
 * compte celle que `applyLayers()` pose **une fois par passage et par mot-clef**. Le nombre de
 * passages en est le quotient exact, et il monterait au premier effet dont la couche Ability
 * dépendrait de l'Arithmetic (476.3, l'exemple de Fiora).
 *
 * Un espion plutôt qu'une assertion sur la valeur, parce qu'une valeur juste est vraie d'un
 * passage comme de trois : ce qu'on veut prouver est qu'**il n'y en a pas eu un troisième**.
 */
final class RecordingCharacteristics implements PrintedCharacteristics
{
    private int $keywordCalls = 0;

    public function __construct(private readonly PrintedCharacteristics $inner)
    {
    }

    public function mightOf(CardInstance $card): ?int
    {
        return $this->inner->mightOf($card);
    }

    public function keywordValue(CardInstance $card, MightKeyword $keyword): ?int
    {
        ++$this->keywordCalls;

        return $this->inner->keywordValue($card, $keyword);
    }

    /** 476 — un passage interroge chaque `MightKeyword` exactement une fois. */
    public function passes(): int
    {
        return intdiv($this->keywordCalls, count(MightKeyword::cases()));
    }
}
