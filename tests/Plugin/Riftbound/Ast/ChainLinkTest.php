<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\Index\CardTypes;
use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use PHPUnit\Framework\TestCase;

/**
 * La confrontation fournisseur → écouteur (14.1), éprouvée sur les **cartes réelles** du cas qui a
 * ouvert l'étape.
 *
 * `event:card_played` sur `Zed Lex 1` est le lien nominal au lien pratique vide : `Fizz, Trickster`
 * rejoue un **sort** depuis la corbeille, et aucun des cinq écouteurs du deck n'attend un sort. Les
 * tests ci-dessous prennent ces cartes-là plutôt qu'un artefact fabriqué, parce que le grief est un
 * fait du corpus et qu'un montage synthétique prouverait seulement que le code fait ce qu'il fait.
 *
 * **Chacun de ces tests aurait rougi avant 14.1** : `RiftboundDeckInteractions` ne rendait aucun
 * niveau de lien, et l'écran ne pouvait pas distinguer « ces cartes partagent un événement » de
 * « ces cartes se déclenchent entre elles ».
 */
final class ChainLinkTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Knowledge';

    private const CORPUS = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';

    private ChainLink $link;

    protected function setUp(): void
    {
        if ((glob(self::KNOWLEDGE . '/CardAst/*.json') ?: []) === []) {
            self::markTestSkipped('No generated CardAst artifacts - run `riftbound:ast:generate` first.');
        }

        $this->link = new ChainLink(
            new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'), new NodeEffect()),
            new CardTypes(self::CORPUS),
        );
    }

    /**
     * Le cœur du grief : « quand tu joues **moi** » ne se déclenche pas parce qu'un autre joue.
     *
     * `Tideturner` est une **unité** dont la capacité écoute sa propre entrée (`subject.object:
     * self`, 383.4.a) ; `Fizz` rejoue un **sort**. Aucun rejeu de sort ne joue une unité, donc la
     * mesure le démontre au lieu de laisser croire à une chaîne.
     */
    public function test_a_play_effect_is_not_triggered_by_someone_else_playing_something_else(): void
    {
        self::assertSame(
            ChainLink::NOMINAL,
            $this->between('sfd-140-221', 'ogn-199-298', 'card_played'),
        );
    }

    /**
     * L'autre moitié du grief : deux restrictions écrites, disjointes.
     *
     * `Ravenbloom Prefect` attend un **gear** (« *When an opponent plays a gear* ») et Fizz rejoue
     * un **sort**. Les deux filtres portent la même dimension et ne se rencontrent pas.
     */
    public function test_two_written_filters_that_cannot_meet_are_demonstrated_nominal(): void
    {
        self::assertSame(
            ChainLink::NOMINAL,
            $this->between('sfd-140-221', 'ven-102-166', 'card_played'),
        );
    }

    /**
     * **`unrecorded` reste `unrecorded`** — et c'est ce qui empêche 14.1 de refaire, une couche
     * plus haut, l'erreur qu'elle corrige.
     *
     * `Vex, Apathetic` lit « *when an opponent plays a unit **while I'm at a battlefield*** » : la
     * localité est réelle et la grammaire ne la représente pas (`location: unrecorded`, tarifé dans
     * `report-gaps`). La compter comme `any` rendrait « pratique » un lien que le corpus ne sait pas
     * juger ; la compter comme `nominal` affirmerait une réfutation qu'on n'a pas.
     */
    public function test_a_restriction_the_grammar_did_not_record_stays_undecided(): void
    {
        self::assertSame(
            ChainLink::INDETERMINATE,
            $this->between('sfd-140-221', 'unl-150-219', 'card_played'),
        );
    }

    /**
     * Et le contre-exemple, sans lequel les trois précédents ne prouveraient qu'une chose : que
     * cette classe sait dire non.
     *
     * `Temporal Breach` banni une unité puis **son propriétaire la joue** ; `Kai'Sa` écoute sa
     * propre entrée et **est** une unité. Rien n'interdit que ce soit elle, donc le lien est
     * atteignable — ce que `practical` affirme, et rien de plus (un plafond, jamais une promesse).
     */
    public function test_nothing_forbidding_the_trigger_reads_practical(): void
    {
        self::assertSame(
            ChainLink::PRACTICAL,
            $this->between('ven-066-166', 'ven-069-166', 'card_played'),
        );
    }

    /**
     * Un Deathknell d'unité ne part pas parce qu'on a tué du **gear** (428.1, 808.1.c).
     *
     * C'est la chaîne que le plan de `Kai'Sa` retient aujourd'hui : `Brittle Steel` (« *Kill a
     * gear* ») face à `Ferrous Forerunner`, une unité dont la capacité lit « *When I die* ». La
     * confrontation démontre qu'aucune des deux ne déclenche l'autre.
     */
    public function test_killing_gear_never_fires_a_units_deathknell(): void
    {
        self::assertSame(
            ChainLink::NOMINAL,
            $this->between('ven-003-166', 'sfd-021-221', 'permanent_killed'),
        );
    }

    /** Un niveau ne se moyenne pas : le plus fort d'un lot l'emporte, et `practical` domine. */
    public function test_the_strongest_level_wins_and_practical_dominates(): void
    {
        self::assertSame(ChainLink::PRACTICAL, $this->link->strongest(ChainLink::NOMINAL, ChainLink::PRACTICAL));
        self::assertSame(ChainLink::PRACTICAL, $this->link->strongest(ChainLink::PRACTICAL, ChainLink::INDETERMINATE));
        // Un doute n'est pas une réfutation : l'inverse ferait passer pour démontré ce qui est inconnu.
        self::assertSame(ChainLink::INDETERMINATE, $this->link->strongest(ChainLink::NOMINAL, ChainLink::INDETERMINATE));
    }

    private function between(string $providerId, string $consumerId, string $eventId): string
    {
        return $this->link->between(
            $this->artifact($providerId),
            $this->artifact($consumerId),
            $eventId,
            $consumerId,
        );
    }

    /** @return array<string, mixed> */
    private function artifact(string $cardId): array
    {
        $path = self::KNOWLEDGE . '/CardAst/' . $cardId . '.json';
        self::assertFileExists($path);

        $decoded = json_decode((string) file_get_contents($path), true);
        self::assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
