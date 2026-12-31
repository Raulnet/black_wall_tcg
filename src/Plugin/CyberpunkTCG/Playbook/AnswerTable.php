<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * The answer to a hand as a person reads it (cyberpunk E18/4.1, `document/playbook/README.md#demander`), each number
 * with its sample. It ranks nothing: the cards are in the order they were given, the plans in that of the book.
 */
final readonly class AnswerTable
{
    public const array HEADERS = ['Carte', 'En main', 'Poids', 'Mains', 'Parties', 'Victoires', 'Sell Tag'];

    private const array DECISIONS = [
        Mulligan::KEEP => 'GARDER',
        Mulligan::CHANGE => 'CHANGER',
        Mulligan::UNMEASURED => 'NON MESURÉ',
    ];

    private const array PARTS = ['weights' => 'la main de départ', 'plans' => 'le parcours'];

    public function __construct(private AnsweredHand $of)
    {
    }

    /** @return list<string> which numbers of the book answer: against whom, or all the opponents */
    public function sources(): array
    {
        $signature = $this->of->asked->signature;
        if (null === $signature) {
            return ['Aucun adversaire nommé : la réponse vient du plan généraliste, tous adversaires confondus.'];
        }
        $lines = [];
        foreach (self::PARTS as $part => $counted) {
            if ($signature !== $this->of->answer[$part]) {
                $lines[] = \sprintf(
                    'Contre %s, aucune campagne n\'a relevé %s à cette position : lu tous adversaires confondus.',
                    $signature,
                    $counted,
                );
            }
        }

        return [] === $lines ? [\sprintf('Les poids et les plans sont ceux relevés contre %s.', $signature)] : $lines;
    }

    public function decision(): string
    {
        $answer = $this->of->answer;
        $values = \sprintf(
            '%s : la main vaut %s, une repioche %s.',
            self::DECISIONS[$answer['decision']],
            Markdown::number($answer['value'], DeckDraws::VALUE),
            Markdown::number($answer['redraw'], DeckDraws::VALUE),
        );

        return [] === $answer['unweighed'] ? $values : $values.' Sans poids : '.implode(', ', $answer['unweighed']).'.';
    }

    /** @return list<string> what the two values stand on, and that nothing proves them */
    public function sample(): array
    {
        $kept = $this->of->kept();
        $least = $this->of->leastSeen();
        if (null === $kept || null === $least) {
            return ['Aucune main gardée n\'a été relevée ici : aucun poids n\'est écrit.'];
        }

        return [
            \sprintf(
                'Les poids sortent de %d mains gardées, %d parties, %d victoires.',
                $kept['hands'],
                $kept['games'],
                $kept['wins'],
            ),
            \sprintf(
                'La repioche demande le poids de toute la liste ; les moins vues, dans %d main(s) : %s.',
                $least['hands'],
                implode(', ', $least['cards']),
            ),
        ];
    }

    /** @return list<list<string>> the rows of {@see HEADERS} */
    public function hand(): array
    {
        return array_map(static fn (array $card): array => [
            $card['card'],
            (string) $card['held'],
            Markdown::number($card['weight'], DeckDraws::VALUE),
            (string) $card['hands'],
            (string) $card['games'],
            (string) $card['wins'],
            $card['sellTag'] ? 'oui' : 'non',
        ], $this->of->cards());
    }

    public function functional(): string
    {
        return match ($this->of->answer['functional']) {
            null => 'Main fonctionnelle : inconnue, aucun plan généraliste n\'est écrit à cette position.',
            true => 'Main fonctionnelle : oui, elle ouvre le plan généraliste par défaut.',
            false => 'Main fonctionnelle : non, elle n\'ouvre pas le plan généraliste par défaut.',
        };
    }

    /** @return list<string> one entry a plan the hand opens, on several lines */
    public function opened(): array
    {
        return array_map(function (array $opened): string {
            $plan = $this->of->plans[$opened['plan']];

            return implode("\n", [
                \sprintf(
                    'plan %d : %s',
                    $opened['plan'],
                    implode(' → ', array_map(PlanTable::step(...), $plan['steps'])),
                ),
                \sprintf(
                    '  %d parties, %d victoires ; main ultime : %s%s',
                    $plan['games'],
                    $plan['wins'],
                    match ($opened['ultimate']) {
                        null => 'inconnue, une pièce n\'a pas de poids',
                        true => 'oui',
                        false => 'non',
                    },
                    self::faceDown($opened['faceDown']),
                ),
                '  manque : '.([] === $opened['missing'] ? 'rien' : implode(', ', array_map(
                    static fn (array $card): string => \sprintf(
                        '%s (%s au tour %d)',
                        $card['card'],
                        self::chance($card['chance']),
                        $card['turn'],
                    ),
                    $opened['missing'],
                ))),
            ]);
        }, $this->of->answer['opened']);
    }

    /** @return list<string> one entry a plan belief, on several lines */
    public function beliefs(): array
    {
        return array_map(fn (array $belief): string => implode("\n", [
            \sprintf(
                '%s : %d plan(s) commencent ainsi, le premier est le plan %d',
                implode(' + ', $belief['pool']),
                \count($belief['plans']),
                $belief['plans'][0],
            ),
            \sprintf(
                '  manque : %s ; %s au tour %d, sa moyenne sur %d parties%s',
                implode(' + ', $belief['missing']),
                self::chance($belief['chance']),
                $belief['turn'],
                $this->alone($belief['plans']),
                self::faceDown($belief['faceDown']),
            ),
        ]), $this->of->answer['beliefs']);
    }

    /** @param list<int> $ranks the plans of a belief: the games of the one that is their first step alone */
    private function alone(array $ranks): int
    {
        $plans = array_intersect_key($this->of->plans, array_flip($ranks));

        return array_sum(array_map(
            static fn (array $plan): int => 1 === \count($plan['steps']) ? $plan['games'] : 0,
            $plans,
        ));
    }

    /** @param list<string> $legends */
    private static function faceDown(array $legends): string
    {
        return [] === $legends ? '' : ' ; à retourner : '.implode(', ', $legends);
    }

    /** Never « 0,0 % »: a nil chance is written by the book as zero, a small one is not. */
    private static function chance(int|float $chance): string
    {
        return 0 < $chance && $chance < 0.0005 ? 'moins de 0,1 %' : Markdown::number(100 * $chance).' %';
    }
}
