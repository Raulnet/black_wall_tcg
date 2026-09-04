<?php

declare(strict_types=1);

namespace App\Tests\Core\Card\Query;

use App\Core\Card\Query\CardFilterChip;
use App\Core\Card\Query\CardListFilter;
use PHPUnit\Framework\TestCase;

/**
 * Les puces sont la seule explication visible d'une liste courte : la barre de filtres est
 * repliée par défaut (`getdesign.md` §10.2). Un critère qui n'y apparaît pas est donc un
 * filtre invisible — c'est ce que ces tests verrouillent, pas la mise en forme.
 */
final class CardFilterChipTest extends TestCase
{
    private const LABELS = [
        'game' => [1 => 'Riftbound'],
        'set' => [3 => 'Origins'],
        'domain' => [4 => 'Calm', 6 => 'Fury'],
        'type' => [5 => 'Unit'],
    ];

    public function test_an_untouched_filter_has_no_chip(): void
    {
        self::assertSame([], CardFilterChip::fromFilter(CardListFilter::fromQuery([]), self::LABELS));
    }

    /** Un id doit s'afficher sous son nom : « Set : Origins », jamais « Set : 3 ». */
    public function test_an_identifier_criterion_is_shown_under_its_label(): void
    {
        $chips = CardFilterChip::fromFilter(
            CardListFilter::fromQuery(['set' => '3', 'domain' => '6']),
            self::LABELS,
        );

        self::assertCount(2, $chips);
        self::assertSame('Set', $chips[0]->key);
        self::assertSame('Origins', $chips[0]->value);
        self::assertSame('Fury', $chips[1]->value);
    }

    /**
     * La croix de la puce pointe sur la même liste **sans ce critère** — et en gardant tous
     * les autres. Une croix qui réinitialiserait tout serait un bouton « Tout effacer »
     * déguisé, et le §10.2 en prévoit déjà un, séparé.
     */
    public function test_removing_a_chip_keeps_every_other_criterion(): void
    {
        $chips = CardFilterChip::fromFilter(
            CardListFilter::fromQuery(['set' => '3', 'domain' => '6', 'q' => 'Yasuo']),
            self::LABELS,
        );

        $set = $chips[0];

        self::assertArrayNotHasKey('set', $set->query);
        self::assertSame([6], $set->query['domain']);
        self::assertSame('Yasuo', $set->query['q']);
    }

    /**
     * **Une puce PAR domaine coché**, jamais une puce « Fury, Calm » : chaque domaine est un
     * critère à part entière puisqu'ils sont en union, donc chacun doit pouvoir se retirer
     * seul. Une puce groupée n'aurait qu'une croix et il n'y aurait plus aucun geste pour
     * « finalement, pas Calm ».
     */
    public function test_each_checked_domain_gets_its_own_chip(): void
    {
        $chips = CardFilterChip::fromFilter(
            CardListFilter::fromQuery(['domain' => ['6', '4']]),
            self::LABELS,
        );

        self::assertCount(2, $chips);
        self::assertSame(['Domain', 'Domain'], [$chips[0]->key, $chips[1]->key]);
        // Triés par le filtre : l'ordre des puces ne dépend pas de l'ordre des clics.
        self::assertSame(['Calm', 'Fury'], [$chips[0]->value, $chips[1]->value]);
    }

    /**
     * La croix d'une puce de domaine retire CE domaine et laisse les autres — c'est là que
     * l'union se paie. Effacer la clef entière ferait d'un geste deux suppressions.
     */
    public function test_removing_one_domain_chip_keeps_the_other_domains(): void
    {
        $chips = CardFilterChip::fromFilter(
            CardListFilter::fromQuery(['domain' => ['4', '6'], 'q' => 'Yasuo']),
            self::LABELS,
        );

        // La puce « Name » ouvre la liste : les domaines sont les deux suivantes.
        [$calm, $fury] = [$chips[1], $chips[2]];

        self::assertSame(['Calm', 'Fury'], [$calm->value, $fury->value]);
        self::assertSame([6], $calm->query['domain']);
        self::assertSame([4], $fury->query['domain']);
        self::assertSame('Yasuo', $calm->query['q']);
    }

    /** Le dernier domaine retiré fait disparaître la clef : plus rien n'est coché. */
    public function test_removing_the_last_domain_drops_the_key_entirely(): void
    {
        $chips = CardFilterChip::fromFilter(
            CardListFilter::fromQuery(['domain' => '6']),
            self::LABELS,
        );

        self::assertCount(1, $chips);
        self::assertArrayNotHasKey('domain', $chips[0]->query);
    }

    /**
     * `sort` et `per` sont des réglages d'affichage : ils ne retirent aucune carte. En
     * faire des puces laisserait croire qu'effacer « trier par nom » ramènerait des
     * résultats.
     */
    public function test_display_settings_are_not_filters(): void
    {
        $chips = CardFilterChip::fromFilter(
            CardListFilter::fromQuery(['sort' => 'name', 'per' => '72']),
            self::LABELS,
        );

        self::assertSame([], $chips);
    }

    /** Le tri reste dans l'URL de suppression : retirer un filtre ne réordonne pas la liste. */
    public function test_the_removal_link_preserves_the_display_settings(): void
    {
        $chips = CardFilterChip::fromFilter(
            CardListFilter::fromQuery(['set' => '3', 'sort' => 'name', 'per' => '72']),
            self::LABELS,
        );

        self::assertSame('name', $chips[0]->query['sort']);
        self::assertSame(72, $chips[0]->query['per']);
    }

    /**
     * Un libellé introuvable (vocabulaire rechargé, id d'une autre base) ne doit pas faire
     * disparaître la puce : la liste resterait filtrée sans explication, ce que tout le
     * composant existe pour empêcher.
     */
    public function test_an_unknown_identifier_still_produces_a_chip(): void
    {
        $chips = CardFilterChip::fromFilter(CardListFilter::fromQuery(['domain' => '99']), []);

        self::assertCount(1, $chips);
        self::assertSame('#99', $chips[0]->value);
    }

    public function test_the_legality_criterion_is_shown_under_its_form_label(): void
    {
        $chips = CardFilterChip::fromFilter(
            CardListFilter::fromQuery(['legality' => CardListFilter::LEGALITY_BANNED]),
            self::LABELS,
        );

        self::assertSame('Legality', $chips[0]->key);
        self::assertSame(CardListFilter::LEGALITIES[CardListFilter::LEGALITY_BANNED], $chips[0]->value);
    }
}
