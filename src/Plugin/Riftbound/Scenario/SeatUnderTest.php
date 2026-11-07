<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InformationBoxesException;
use App\Plugin\Riftbound\Exception\InvalidScenario;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;

/**
 * `seat_under_test` de `Scenario.schema.json` : le siège dont le scénario éprouve la décision, son comportement,
 * et les cases qu'il a le droit de savoir.
 *
 * **Les cases sont un {@see InformationBoxes} de PARTIE**, construit ici et non par le coureur (3.10) : un
 * ensemble invalide — une dépendance manquante, `full_state` coché, un identifiant inconnu ou répété — est un
 * scénario invalide, et cet objet ne peut pas exister avec. Comme {@see InformationBoxes} ne retient pas par
 * quel chemin il est né, le constructeur refuse lui-même `full_state` : ce siège ne voit que `PlayGame`.
 *
 * `behaviour` n'est vérifié que non vide : la liste des comportements offerts est en partie lue en base
 * (`RiftboundSessionSetup::seatBehaviours()`), c'est le lecteur (2.12) qui la confronte.
 */
final readonly class SeatUnderTest
{
    public function __construct(public int $index, public string $behaviour, public InformationBoxes $boxes)
    {
        if ($index !== 0 && $index !== 1) {
            throw InvalidScenario::seatIndex($index);
        }
        ScenarioGuard::text($behaviour, 'seat_under_test.behaviour');
        if ($boxes->has(InformationBox::FullState)) {
            $refusal = InformationBoxesException::notCheckableInPlay(InformationBox::FullState);

            throw InvalidScenario::invalidBoxes($refusal);
        }
    }

    /**
     * Les cases telles que le fichier les écrit : `uniqueItems` du schéma, donc un doublon est refusé et non
     * fusionné comme {@see InformationBoxes::fromIds()} le ferait.
     *
     * @param list<string> $boxIds
     */
    public static function fromIds(int $index, string $behaviour, array $boxIds): self
    {
        ScenarioGuard::list($boxIds, 'seat_under_test.boxes');
        if (count(array_unique($boxIds)) !== count($boxIds)) {
            throw InvalidScenario::invalidBoxes(new \InvalidArgumentException(sprintf(
                'Information boxes are listed twice: %s.',
                implode(', ', array_unique(array_diff_assoc($boxIds, array_unique($boxIds)))),
            )));
        }
        try {
            $boxes = InformationBoxes::fromIds($boxIds, forPlay: true);
        } catch (InformationBoxesException $refusal) {
            throw InvalidScenario::invalidBoxes($refusal);
        }

        return new self($index, $behaviour, $boxes);
    }
}
