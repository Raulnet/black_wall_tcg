<?php

declare(strict_types=1);

namespace App\Core\Session\Fixture;

/**
 * Ce que la porte de copie écrit d'une partie de fixture (task 242) : UN point nommé, comme le premier rang (0) d'une
 * session neuve, et la déclaration de la partie. Le Core ne lit ni l'état ni la déclaration.
 *
 * <a id="un-point-une-session"></a>
 * **Un point, une session** : le journal d'un jeu remonte les rangs jusqu'au rang 0, et suit `rolled_back_from` vers
 * le rang recopié (One Piece, `OnePieceJournal::walk()`), qui doit donc exister dans la session. Un point nommé rangé
 * derrière un autre devrait soit porter tous les rangs qui le précèdent (la forme « tous les rangs », mesurée à
 * l'enregistrement), soit prétendre recopier un rang qu'il ne recopie pas. Posé en rang 0, il ouvre sa session, et le
 * rang de la partie enregistrée qu'il est reste dans le fichier de la fixture (`rank`).
 */
final readonly class E2eFixtureCopy
{
    /**
     * @param array{name: string, rank: int, schemaVersion: string, turnNumber: int, phase: string|null,
     *              state: array<string, mixed>} $point
     * @param array<string, mixed> $declaration
     */
    public function __construct(
        public array $point,
        public array $declaration,
    ) {
    }
}
