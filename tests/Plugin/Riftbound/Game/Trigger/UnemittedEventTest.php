<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Trigger;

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
 *
 * <a id="un-test-rendu-au-typage"></a>
 * ## Un test a été RETIRÉ le 2026-08-25 et rendu à l'analyse statique (task-37)
 *
 * `test_only_the_move_carries_the_withheld_action_verdict` verrouillait la paire
 * « `OwnStandardMove` ↔ `move_completed` » — le **cas 2** de `EventProducer` `#grain`, où une carte
 * est jouable *contre* une retenue d'action. Il disait ceci :
 *
 * > Ce verdict-là rend une carte jouable **contre** une retenue d'action, et la retenue écrite est
 * > celle du Standard Move (144) et d'elle seule. Un second événement qui le prendrait sans que
 * > quiconque retienne l'action correspondante ferait exactement le mensonge que la décision
 * > voulait supprimer — d'où un test qui verrouille la paire.
 *
 * `move_completed` a son émetteur, donc le verdict n'a plus de porteur et le `case` est parti
 * (`EventProducer` `#le-cas-2-est-vide`). **La garantie n'a pas disparu, elle a changé de gardien** :
 * `EventProducer` n'a plus que deux valeurs et `producer()` est un `match` exhaustif, donc « aucun
 * événement ne porte un verdict que rien ne paie » est vrai **par typage**. Le réaffirmer ici est une
 * tautologie que `make stan` refuse, à juste titre — c'est le bénéfice qu'un vocabulaire fermé est
 * censé rendre, et il vaut mieux qu'un test.
 *
 * Le jour où un troisième verdict apparaîtra, c'est le `match` qui parlera le premier — et ce
 * paragraphe dit ce qu'il faudra relire avec lui : **le site qui le paie**.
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
     * **`move_completed` a CHANGÉ DE CÔTÉ le 2026-08-25**, et c'est le déplacement lui-même qu'on
     * verrouille — pas une propriété de l'un des deux enums.
     *
     * Les deux tests de partition ci-dessus restent verts **par construction** quand un identifiant
     * migre : l'union ne bouge pas et l'intersection reste vide. Ils ne diraient donc rien d'un
     * retour en arrière. Celui-ci nomme la carte et le sens du voyage (455,
     * `GameEvent::MoveCompleted` `#le-cas-2`), donc il rougit si quelqu'un ré-inscrit l'événement
     * du mauvais côté — ce qui rendrait `Traveling Merchant` immobile une seconde fois.
     */
    public function test_the_move_is_emitted_and_no_longer_awaits_a_producer(): void
    {
        self::assertSame(GameEvent::MoveCompleted, GameEvent::emitted('move_completed'));
        self::assertNull(UnemittedEvent::of('move_completed'));
        self::assertSame('453', GameEvent::MoveCompleted->rule());
    }

    /**
     * **`became_empowered` a CHANGÉ DE CÔTÉ le 2026-08-27**, et c'est le déplacement qu'on
     * verrouille — pas une propriété de l'un des deux enums.
     *
     * Les deux tests de partition ci-dessus restent verts **par construction** quand un identifiant
     * migre : l'union ne bouge pas et l'intersection reste vide. Ils ne diraient donc rien d'un
     * retour en arrière. Celui-ci nomme la règle et le sens du voyage (442.2.a,
     * `GameEvent::BecameEmpowered` `#empowered-releve`), donc il rougit si quelqu'un ré-inscrit
     * l'événement du mauvais côté — ce qui rendrait inertes les dix capacités qui l'écoutent.
     */
    public function test_the_empower_is_emitted_and_no_longer_awaits_a_producer(): void
    {
        self::assertSame(GameEvent::BecameEmpowered, GameEvent::emitted('became_empowered'));
        self::assertNull(UnemittedEvent::of('became_empowered'));
        self::assertSame('441.2.a', GameEvent::BecameEmpowered->rule());
    }

    /**
     * **`chosen` a CHANGÉ DE CÔTÉ le 2026-09-06 (task-87)** — et c'est le **premier départ d'un
     * `EngineFact`** de cette table, ce qui en fait un voyage d'une autre nature que les deux
     * ci-dessus.
     *
     * `move_completed` et `became_empowered` attendaient un **geste** ; celui-ci l'avait depuis la
     * task-16 — la 355.8 fait choisir des cibles à chaque sort ciblé —, et ce qui manquait était le
     * **cri**. Le sens du voyage est donc le seul fait qu'un test puisse tenir : les deux tests de
     * partition ci-dessus restent verts par construction quand un identifiant migre, donc ils ne
     * diraient rien d'un retour en arrière — qui refermerait les cinq Irelia, Fervent.
     */
    public function test_the_choice_is_emitted_and_no_longer_awaits_a_producer(): void
    {
        self::assertSame(GameEvent::Chosen, GameEvent::emitted('chosen'));
        self::assertNull(UnemittedEvent::of('chosen'));
        self::assertSame('355.8', GameEvent::Chosen->rule());
    }

    /**
     * **`recycle` et `draw` ont CHANGÉ DE CÔTÉ le même jour** (task-87, tranche 2) — les deux
     * derniers `EngineFact` que le moteur faisait sans le dire.
     *
     * Ils voyagent ensemble ici parce que leur départ tranche **une** question, et la tranche dans
     * deux sens opposés : le GRAIN du cri. Un test qui ne garderait qu'un des deux laisserait
     * l'autre revenir sans qu'on relise le couple.
     */
    public function test_the_recycle_and_the_draw_are_emitted_and_no_longer_await_a_producer(): void
    {
        self::assertSame(GameEvent::Recycle, GameEvent::emitted('recycle'));
        self::assertNull(UnemittedEvent::of('recycle'));
        self::assertSame('416', GameEvent::Recycle->rule());

        self::assertSame(GameEvent::Draw, GameEvent::emitted('draw'));
        self::assertNull(UnemittedEvent::of('draw'));
        self::assertSame('413', GameEvent::Draw->rule());
    }

    /**
     * **828.1.d — DIX cartes du corpus écoutent ce cri, et c'est ce qui distingue cet émetteur des
     * quatre précédents livrés sans auditeur.**
     *
     * `became_mighty` (task-25), `buff_spent` (task-26) et les deux désignations (task-40) sont
     * entrés dans `GameEvent` sans qu'une seule capacité du corpus ne les entende. Celui-ci en a
     * dix — et **aucune de leurs cartes n'entre quand même**, parce qu'elles butent ailleurs
     * (`Empower` `#pas-encore-atteinte`).
     *
     * Le compte est donc pris sur les **artefacts** et non sur une liste recopiée : le jour où un
     * Set en ajoute, ce test le dira.
     */
    public function test_the_corpus_listens_for_the_empower_ten_times(): void
    {
        // **12 depuis la task-188 : Radiance (RAD, Set partiel) et les dix cartes VEN/SFD entrées le 2026-10-06.**
        self::assertSame(12, $this->corpusEvents()['became_empowered'] ?? 0);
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
