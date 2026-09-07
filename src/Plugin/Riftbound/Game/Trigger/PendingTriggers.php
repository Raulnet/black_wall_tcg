<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

/**
 * **Les capacités qui sont parties et attendent leur ORDRE** (383.3.d) — le second état interne
 * d'un pas que ce plateau porte, après la résolution suspendue de la 7b.
 *
 * <a id="pourquoi-le-plateau"></a>
 * ## Pourquoi c'est un état du PLATEAU et non une variable de `detect()`
 *
 * Une question posée est un pas qui s'arrête (la doctrine de la task-02 : « *un pas se termine là
 * où une fenêtre d'opportunité s'ouvre* »). Le détecteur tourne à la **fin** d'un pas, écrit son
 * snapshot, et rend la main ; si l'ordre restait dans une variable locale, la réponse arriverait
 * dans un pas suivant où plus rien ne saurait ce qui était parti — et la file d'événements, elle,
 * est déjà vidée (`Boardgame` `#transitoire`). C'est le raisonnement de `SuspendedResolution`
 * `#pourquoi` mot pour mot, appliqué un cran plus tôt dans le même pas.
 *
 * <a id="tout-le-reste"></a>
 * ## Elle porte TOUT ce qui reste à placer, et pas seulement le lot qu'on interroge
 *
 * La 383.3.d.1 ordonne les **joueurs** (« *starting with the Turn Player and proceeding in Turn
 * Order* ») et la 383.3.d laisse à chacun l'ordre de **ses** capacités. Les deux moitiés se
 * déroulent donc l'une après l'autre, et un siège interrogé pendant que les capacités du siège
 * suivant seraient oubliées produirait une partie où une moitié des déclenchements n'est jamais
 * partie. La liste garde donc la **queue entière**, dans l'ordre de la 383.3.d.1, et le siège
 * interrogé est simplement celui de sa tête.
 *
 * <a id="pas-de-question-a-un"></a>
 * ## Une seule capacité ne pose AUCUNE question
 *
 * La 383.3.d dit « *multiple Abilities* » : à une, il n'y a pas d'ordre à choisir. Le moteur place
 * donc sans demander, exactement comme la 355.10.d.2 pose une cible unique sans insérer de pas et
 * comme la 444 paie sans demander quand le pool couvre. C'est `RiftboundTriggerDetector::place()`
 * qui l'applique, et ce fichier ne connaît que la question — `awaitedSeat()` rend `null` quand il
 * n'y en a pas.
 *
 * <a id="l-ordre-de-l-offre-est-deja-un-ordre"></a>
 * ## L'ordre dans lequel elles arrivent EST l'ordre par défaut, et c'est ce qui rend l'aveu lisible
 *
 * Avant la task-40, le moteur ordonnait « *par la lecture des zones, puis par le rang de la
 * capacité, puis par l'ordre d'émission* » (`RiftboundTriggerDetector` `#ordre`) — un ordre
 * déterministe et arbitraire, que personne n'avait choisi. Cet ordre-là n'a pas disparu : c'est
 * celui de cette liste, donc celui que la politique d'aveu reprend et que l'offre présente en
 * premier. Ce qui change est qu'il est désormais **nommé** comme un défaut au lieu d'être le seul
 * comportement possible.
 */
final readonly class PendingTriggers implements \JsonSerializable
{
    /**
     * @param list<PendingTrigger> $triggers ce qui reste à placer, dans l'ordre de la 383.3.d.1
     */
    public function __construct(
        public array $triggers,
    ) {
    }

    /**
     * **Le siège que la 383.3.d interroge**, ou `null` si personne n'a de choix à faire.
     *
     * `null` couvre les deux cas où le moteur place seul : la liste est vide, ou sa tête n'a
     * qu'une capacité (`#pas-de-question-a-un`).
     */
    public function awaitedSeat(): ?int
    {
        return count($this->leadingBatch()) > 1 ? $this->triggers[0]->seatIndex : null;
    }

    /**
     * **Les capacités du siège interrogé** — celles, et seulement celles, dont il choisit l'ordre.
     *
     * C'est la tête de la liste et jamais un filtre sur tout le contenu : deux sièges peuvent
     * porter des capacités du même Cleanup, et celles du second se traitent **après** que le
     * premier a répondu (383.3.d.1). Un filtre les mélangerait.
     *
     * @return list<PendingTrigger>
     */
    public function leadingBatch(): array
    {
        if ($this->triggers === []) {
            return [];
        }

        $seat = $this->triggers[0]->seatIndex;
        $batch = [];
        foreach ($this->triggers as $trigger) {
            if ($trigger->seatIndex !== $seat) {
                break;
            }

            $batch[] = $trigger;
        }

        return $batch;
    }

    /**
     * La même file, la tête **réordonnée** par les rangs que le siège a donnés.
     *
     * <a id="une-permutation-et-rien-d-autre"></a>
     * **`$order` est une permutation des rangs du lot**, vérifiée par l'appelant qui l'a offerte
     * (`RiftboundTurnActions`) : un rang répété ferait partir deux fois la même capacité et en
     * perdre une autre, ce qui est exactement le silence qu'une garde d'offre existe pour empêcher.
     * Cette méthode ne rejoue pas la vérification — elle est **une** liste, et deux lectures de la
     * même règle finissent par ne plus dire la même chose (`#jamais-deux-listes`).
     *
     * @param list<int> $order les rangs du lot, dans l'ordre choisi
     */
    public function reordered(array $order): self
    {
        $batch = $this->leadingBatch();
        $rest = array_slice($this->triggers, count($batch));

        $head = [];
        foreach ($order as $rank) {
            $head[] = $batch[$rank];
        }

        return new self([...$head, ...$rest]);
    }

    /**
     * La file **privée de sa tête** — ce qui reste quand une capacité vient d'être posée.
     */
    public function withoutFirst(): self
    {
        return new self(array_slice($this->triggers, 1));
    }

    public function isEmpty(): bool
    {
        return $this->triggers === [];
    }

    /**
     * @return list<array{instanceId: string|null, seatIndex: int, abilityIndex: int|null, section: string, event: string, keyword: string|null, delayedCardId: string|null, delayedSection: string|null, delayedAbilityIndex: int|null, delayedChoices: array<string, mixed>|null, delayedStepIndex: int|null}>
     */
    public function jsonSerialize(): array
    {
        return array_map(
            static fn (PendingTrigger $trigger): array => $trigger->jsonSerialize(),
            $this->triggers,
        );
    }

    /**
     * @param list<array<string, mixed>> $data
     *
     * Un payload 1.23 n'a **pas** cette clef, et sa lecture est `[]` — la lecture EXACTE plutôt
     * qu'un défaut : avant le schéma 1.24, la détection posait chaque item au moment où elle le
     * trouvait, donc aucun plateau ne pouvait porter une capacité partie et non placée.
     */
    public static function fromArray(array $data): self
    {
        return new self(array_map(
            static fn (array $row): PendingTrigger => PendingTrigger::fromArray($row),
            $data,
        ));
    }
}
