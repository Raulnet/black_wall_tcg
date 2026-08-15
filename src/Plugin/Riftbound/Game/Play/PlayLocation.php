<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * Où une unité entre en jeu — le choix de la règle 355.2, fait à l'étape 2 du Process of Play.
 *
 * ```
 * 355.2.   For Units, choose a valid Location where that Unit will enter upon being Played.
 * 355.2.a. By default, Valid locations include the controller's Base or a Battlefield the
 *          controller controls.
 * ```
 *
 * <a id="une-seule"></a>
 * **Aujourd'hui il n'y en a qu'une, et ce n'est pas une simplification.** La 355.2.a fait d'un
 * Battlefield une Location valide *à la condition que le contrôleur le contrôle*, et le contrôle
 * d'un Battlefield ne s'obtient que par un Conquer (469.1) ou un Hold (469.2) — dont le premier
 * suppose le combat et le second suppose le premier. Aucun siège n'en contrôle donc jamais un dans
 * ce moteur, et la Base est la seule réponse. **C'est la raison pour laquelle jouer une unité
 * n'insère aucun pas de décision** : la spec de la tranche dit qu'un choix sans alternative réelle
 * n'est pas une Decision Request, et celui-ci n'en a pas une.
 *
 * **Le cas Battlefield existe quand même**, et il n'est pas du squelette : c'est lui qui porte le
 * refus. Sans lui, une Location illégale ne serait pas *refusée*, elle serait *inexprimable*, et
 * le jour où le combat arrive la vérification n'aurait jamais été écrite. Il est refusé par
 * `PlayCard` avec le numéro de la règle qui le refuse (355.2.a), pas par un type qui l'ignore.
 *
 * <a id="depuis-la-task-06"></a>
 * **Deux des trois obstacles sont tombés avec la task-06, et le troisième tient toujours.** Une
 * unité peut désormais être rangée *à* un Battlefield (`Battlefield::$units`) et un siège peut en
 * **contrôler** un (466.5, un Conquer) — donc la 355.2.a peut enfin être vraie. Ce qui n'est pas
 * écrit est la **question** : offrir le choix demanderait une Decision Request (`AwaitingKind`) au
 * moment de jouer l'unité, et `RiftboundPlayableCard::location()` rend toujours la Base seule.
 *
 * Ce n'est donc plus « inexprimable » mais « pas encore demandé », ce qui est une autre limite : le
 * moteur offre **moins** que la règle, ce qui est sûr. La 462.2 sera à lire le jour où on l'ouvrira
 * — jouer une unité à un Battlefield où un Combat est en cours a ses propres refus.
 */
final readonly class PlayLocation
{
    public const BASE = 'base';

    private const BATTLEFIELD = 'battlefield';

    private function __construct(
        /** `null` pour la Base, l'index du Battlefield sinon. */
        public ?int $battlefieldIndex,
    ) {
    }

    /** 355.2.a — la Base du contrôleur, toujours valide. */
    public static function base(): self
    {
        return new self(null);
    }

    /** 355.2.a — un Battlefield, valide **si** le contrôleur le contrôle : c'est `PlayCard` qui le vérifie. */
    public static function battlefield(int $index): self
    {
        if ($index < 0) {
            throw new \InvalidArgumentException('A Battlefield is designated by its position, from 0.');
        }

        return new self($index);
    }

    /**
     * L'identifiant tel qu'il traverse HTTP et le snapshot : `base` ou `battlefield:2`.
     *
     * @throws \InvalidArgumentException si la chaîne ne nomme aucune Location
     */
    public static function fromId(string $id): self
    {
        if ($id === self::BASE) {
            return self::base();
        }

        $parts = explode(':', $id, 2);
        if (count($parts) === 2 && $parts[0] === self::BATTLEFIELD && ctype_digit($parts[1])) {
            return self::battlefield((int) $parts[1]);
        }

        throw new \InvalidArgumentException(sprintf('"%s" names no Location (rule 355.2).', $id));
    }

    public function isBase(): bool
    {
        return $this->battlefieldIndex === null;
    }

    public function id(): string
    {
        return $this->battlefieldIndex === null
            ? self::BASE
            : sprintf('%s:%d', self::BATTLEFIELD, $this->battlefieldIndex);
    }
}
