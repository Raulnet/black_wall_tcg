<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Layers\AssignmentKeyword;
use App\Plugin\Riftbound\Game\Layers\GrantableKeywords;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use PHPUnit\Framework\TestCase;

/**
 * **Le registre des familles** (477.2) — et surtout ce qu'il garantit que le ⚖️ n°1 de la task-28
 * (option B) suppose sans le dire.
 */
final class GrantableKeywordsTest extends TestCase
{
    /**
     * <a id="pas-de-collision"></a>
     * **Deux familles ne peuvent pas déclarer le même identifiant.**
     *
     * Elles partagent l'espace de noms du corpus (`keywordId`, `grantedKeywordId`), donc un doublon
     * rendrait `tryFrom()` dépendant de l'ORDRE de la boucle — c'est-à-dire d'un détail de
     * rédaction. Le symptôme serait un `[Assault]` accordé rangé dans la famille des permissions,
     * donc un bonus de Might que le résolveur ne verrait jamais : silencieux, et faux.
     *
     * Le test balaie les cas réels et non une promesse, donc une troisième famille qui reprendrait
     * une chaîne existante le fait rougir sans qu'on y pense.
     */
    public function test_no_two_families_declare_the_same_identifier(): void
    {
        $seen = [];

        foreach (GrantableKeywords::all() as $keyword) {
            self::assertArrayNotHasKey(
                $keyword->value,
                $seen,
                sprintf('"%s" est déclaré par deux familles', $keyword->value),
            );
            $seen[$keyword->value] = $keyword::class;
        }

        self::assertNotSame([], $seen);
    }

    /** Chaque identifiant retrouve **sa** famille, et pas seulement une famille. */
    public function test_each_identifier_resolves_to_its_own_family(): void
    {
        self::assertSame(MightKeyword::Assault, GrantableKeywords::tryFrom('assault'));
        self::assertSame(MoveKeyword::Ganking, GrantableKeywords::tryFrom('ganking'));
        self::assertSame(AssignmentKeyword::Tank, GrantableKeywords::tryFrom('tank'), '815 — task-54');
        self::assertSame(AssignmentKeyword::Backline, GrantableKeywords::tryFrom('backline'), '826 — task-148');
    }

    /**
     * **`null` veut dire « ce moteur ne l'accorde pas »**, jamais « il n'existe pas » : le corpus
     * porte vingt-cinq mots-clefs (800-829) et chacun de ceux qui manquent ici est refusé sous son
     * propre nom, avec la task qui l'ouvrira.
     *
     * `hidden` (811 — une permission de CACHER, que la 811.3 fait ignorer à la compilation) remplace
     * `backline` comme exemple depuis la task-148 : ce dernier a rejoint la famille de Tank
     * (`AssignmentKeyword` `#backline`), et `test_each_identifier_resolves_to_its_own_family` en tient
     * l'assertion positive.
     */
    public function test_an_unknown_identifier_is_null(): void
    {
        self::assertNull(GrantableKeywords::tryFrom('hidden'), '811 — aucune famille ne l’accorde');
        self::assertNull(GrantableKeywords::tryFrom(''));
    }

    /**
     * **La relecture d'un snapshot LÈVE**, elle ne rend pas `null` : un `keyword` qu'aucune famille
     * ne connaît est un payload que ce moteur ne sait pas lire, et le lire à moitié ferait ignorer
     * l'effet par toutes les boucles — sans erreur et sans trace (`ActiveEffect` `#coherence`).
     */
    public function test_reading_an_unknown_identifier_throws(): void
    {
        $this->expectException(\ValueError::class);
        $this->expectExceptionMessage('477.2');

        GrantableKeywords::from('hidden');
    }

    /** Toute famille implémente le contrat, et chaque valeur cite sa règle. */
    public function test_every_keyword_carries_its_rule(): void
    {
        foreach (GrantableKeywords::all() as $keyword) {
            self::assertMatchesRegularExpression('/^\d{3}$/', $keyword->rule(), $keyword->value);
        }
    }
}
