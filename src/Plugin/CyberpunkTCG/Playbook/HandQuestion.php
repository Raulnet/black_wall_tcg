<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Deck\Playbook\PlaybookRefusal;
use App\Core\Deck\Playbook\PlaybookRefused;

/**
 * A hand as a person asks it, of the command or of the API (cyberpunk E18/4.1 and 4.2,
 * `document/playbook/README.md#demander`): what is not said is the board of the start, its three Legends face down, and
 * everything it refuses is named. {@see AnsweredHand} answers it.
 */
final readonly class HandQuestion
{
    public AskedHand $asked;

    /**
     * @param array<string, mixed> $playbook
     * @param list<string>         $hand
     * @param list<string>|null    $board    `null`: the three Legends of the list
     * @param list<string>         $faceUp   those of the board that are face up
     *
     * @throws PlaybookRefused the playbook has no plans and hands
     */
    public function __construct(
        private array $playbook,
        ?string $opponent,
        string $position,
        array $hand,
        ?array $board,
        private array $faceUp,
    ) {
        if (!isset($playbook['plans'], $playbook['hands'])) {
            throw new PlaybookRefused(PlaybookRefusal::NotInPlaybook, \sprintf(
                'Le playbook de `%s` n\'a pas ses plans et ses mains : aucune réponse. Seule la seconde passe de '
                .'la série les relève (document/playbook/README.md#main-derivee).',
                $playbook['deck']['list'],
            ));
        }
        $board = array_values(array_unique($board ?? $playbook['deck']['legends']));
        $faceDown = array_values(array_diff($board, $faceUp));
        $this->asked = new AskedHand($opponent, $position, $hand, $board, $faceDown);
    }

    /** @return list<string> the slugs of `a,b`, repeated as they are written; none when it is empty */
    public static function slugs(string $text): array
    {
        return array_values(array_filter(
            array_map(trim(...), explode(',', $text)),
            static fn (string $slug): bool => '' !== $slug,
        ));
    }

    /** @return list<string> what {@see AskedHand} refuses, and what it cannot see */
    public function faults(): array
    {
        $faults = $this->asked->faults(
            array_column($this->playbook['hands']['cards'], 'copies', 'card'),
            $this->playbook['deck']['legends'],
        );
        foreach (array_diff(array_unique($this->faceUp), $this->asked->board) as $card) {
            $faults[] = \sprintf('%s : face visible, et n\'est pas sur le board', $card);
        }
        $signatures = array_column($this->playbook['matchups'], 'signature');
        if (null !== $this->asked->signature && !\in_array($this->asked->signature, $signatures, true)) {
            $faults[] = \sprintf(
                'adversaire « %s » : le playbook a joué contre %s ; sans adversaire nommé, '
                .'il répond tous adversaires confondus',
                $this->asked->signature,
                implode(', ', $signatures),
            );
        }

        return $faults;
    }

    /** @return list<string> what a hand of this list is made of, said beside a refusal */
    public function deck(): array
    {
        return [
            'Le main deck : '.implode(', ', array_map(
                static fn (array $card): string => $card['copies'].' '.$card['card'],
                $this->playbook['hands']['cards'],
            )),
            'Les Legends : '.implode(', ', $this->playbook['deck']['legends']),
        ];
    }

    /** @throws \InvalidArgumentException it has {@see faults()} */
    public function answer(): AnsweredHand
    {
        return new AnsweredHand($this->playbook, $this->asked);
    }
}
