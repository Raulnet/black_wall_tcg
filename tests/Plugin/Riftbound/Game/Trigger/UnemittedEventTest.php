<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\Trigger\EventProducer;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\UnemittedEvent;
use PHPUnit\Framework\TestCase;

/**
 * **Le recensement de la table « qui produirait quoi »** — pas d'événement sans verdict, pas de
 * verdict sans événement.
 *
 * Même discipline que `RefusalCodeTest` et qu'`AwaitingKindProducerTest`, et pour la même raison :
 * la table de `UnemittedEvent` décide, depuis le 2026-08-16, si une carte est **jouable ou refusée**
 * (`EventProducer` `#grain`). Une entrée inventée d'avance rendrait des cartes jouables sans que
 * personne ait vérifié le producteur ; une entrée manquante ferait refuser une carte pour un
 * événement dont on n'a rien dit — le repli conservateur, qui est sûr mais muet.
 *
 * Il lit **les artefacts du corpus** et non une liste recopiée : c'est la seule façon qu'un set
 * nouveau fasse rougir quelque chose plutôt que de se faufiler.
 */
final class UnemittedEventTest extends TestCase
{
    /** Les artefacts sont gitignorés : sans eux, ces deux tests ne mesurent rien et le disent. */
    private const ARTIFACTS = '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /**
     * **Les deux vocabulaires sont disjoints**, et il faut le dire parce que rien ne l'impose.
     *
     * Un identifiant présent des deux côtés serait la pire des ambiguïtés : `GameEvent::emitted()`
     * répondrait « je l'émets » et la table répondrait « voici son producteur manquant ». Le
     * compilateur lit le premier d'abord, donc la table serait morte en silence.
     */
    public function test_the_two_vocabularies_share_no_identifier(): void
    {
        $emitted = array_column(GameEvent::cases(), 'value');
        $unemitted = array_column(UnemittedEvent::cases(), 'value');

        self::assertSame([], array_intersect($emitted, $unemitted), 'un événement est émis, ou il ne l’est pas');
    }

    /**
     * **Tout ce que le corpus écoute est tranché** — par un émetteur, ou par un verdict.
     *
     * C'est ce qui rend la table *fermée sur le corpus* plutôt que sur une intention. Un set qui
     * arrive avec un événement neuf le fait rougir ici, et **en attendant** la carte est refusée :
     * le repli est sûr, mais il ne doit pas rester la réponse.
     */
    public function test_every_event_the_corpus_listens_for_is_accounted_for(): void
    {
        $known = [
            ...array_column(GameEvent::cases(), 'value'),
            ...array_column(UnemittedEvent::cases(), 'value'),
        ];

        $unaccounted = array_values(array_diff(array_keys($this->corpusEvents()), $known));
        sort($unaccounted);

        self::assertSame([], $unaccounted, 'un événement écouté et jamais tranché');
    }

    /**
     * **Et l'inverse : aucun verdict n'attend son événement.**
     *
     * La moitié que rien d'autre ne surveille. Un `case` ajouté « pour la suite » est un verdict que
     * personne n'a confronté à une carte réelle — et un verdict `NoProducer` posé à tort rend
     * jouable une carte qui mentira.
     */
    public function test_no_verdict_exists_without_a_card_that_listens_for_it(): void
    {
        $listened = array_keys($this->corpusEvents());

        foreach (UnemittedEvent::cases() as $case) {
            self::assertContains($case->value, $listened, sprintf(
                'UnemittedEvent::%s n’est écouté par aucune carte — un verdict sans cas',
                $case->name,
            ));
        }
    }

    /**
     * **`OwnStandardMove` n'est porté que par `move_completed`**, et ce n'est pas une redite du
     * `match`.
     *
     * Ce verdict-là rend une carte jouable **contre** une retenue d'action, et la retenue écrite est
     * celle du Standard Move (144) et d'elle seule. Un second événement qui le prendrait sans que
     * quiconque retienne l'action correspondante ferait exactement le mensonge que la décision
     * voulait supprimer — d'où un test qui verrouille la paire.
     */
    public function test_only_the_move_carries_the_withheld_action_verdict(): void
    {
        $withheld = array_values(array_map(
            static fn (UnemittedEvent $case): string => $case->value,
            array_filter(
                UnemittedEvent::cases(),
                static fn (UnemittedEvent $case): bool => $case->producer() === EventProducer::OwnStandardMove,
            ),
        ));

        self::assertSame([UnemittedEvent::MoveCompleted->value], $withheld);
    }

    /** Les valeurs sont en snake_case, comme `GameEvent` et `RefusalCode` : un vocabulaire, une casse. */
    public function test_the_values_are_snake_case(): void
    {
        foreach (UnemittedEvent::cases() as $case) {
            self::assertMatchesRegularExpression('/^[a-z]+(_[a-z]+)*$/', $case->value);
        }
    }

    /**
     * Chaque `eventId` que les nœuds `triggered` du corpus nomment, avec le nombre de nœuds.
     *
     * @return array<string, int>
     */
    private function corpusEvents(): array
    {
        $directory = \dirname(__DIR__, 5) . self::ARTIFACTS;
        $files = glob($directory . '/*.json') ?: [];

        if ($files === []) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }

        $events = [];
        foreach ($files as $file) {
            $this->collect(json_decode((string) file_get_contents($file), true), $events);
        }

        return $events;
    }

    /**
     * @param array<string, int> $events
     */
    private function collect(mixed $node, array &$events): void
    {
        if (!is_array($node)) {
            return;
        }

        if (($node['kind'] ?? null) === 'triggered' && is_array($node['trigger']['events'] ?? null)) {
            foreach ($node['trigger']['events'] as $event) {
                $events[(string) $event] = ($events[(string) $event] ?? 0) + 1;
            }
        }

        foreach ($node as $child) {
            $this->collect($child, $events);
        }
    }
}
