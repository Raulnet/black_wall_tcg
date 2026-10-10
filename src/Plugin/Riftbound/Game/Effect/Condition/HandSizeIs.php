<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *if you have one or fewer cards in your hand* »** (`Loose Cannon`, ogn-301-298) — la TAILLE
 * d'une main, confrontée à un nombre.
 *
 * ```
 * 108.7.  [la main d'un joueur — une zone privée]
 * 128.    [le statut d'information : ce que chaque joueur a le droit de savoir]
 * ```
 *
 * <a id="compter-nest-pas-regarder"></a>
 * ## Compter une main n'est PAS la regarder, et c'est ce qui rend ce prédicat licite
 *
 * La 108.7 fait de la main une zone **privée** : son CONTENU est de l'Information Privée. Son
 * **compte**, lui, ne l'est pas — c'est la 128 qui sépare les deux, et une partie physique le rend
 * évident (on voit combien de cartes l'adversaire tient sans voir lesquelles). Ce prédicat lit donc
 * `count()` et n'ouvre jamais la zone, ce qui est aussi pourquoi il n'a besoin d'aucun masquage :
 * il ne peut rien faire fuir.
 *
 * <a id="le-siege-est-le-controleur"></a>
 * ## « *you* » est le contrôleur de l'item (740.1.a)
 *
 * Le `seatIndex` reçu EST ce contrôleur, donc « *your hand* » se lit sans qu'aucune signature
 * change — la lecture que {@see PlayerXpAtLeast} a posée pour la 824.1.b et que {@see UnitExists}
 * fait pour « *friendly* ». **Aucune carte du corpus ne demande la main d'EN FACE** : les quatre
 * nœuds portent tous `of.reference.role: controller`, et une autre portée est refusée par son nom
 * plutôt que servie par un booléen que rien ne remplirait.
 */
final readonly class HandSizeIs implements BoardPredicate
{
    public function __construct(
        private StatComparison $comparison,
        /** Le nombre que la carte imprime — une constante, jamais dérivée. */
        private int $quantity,
        /**
         * <a id="hors-de-lacte"></a>
         * **383.2.a.1 / 414.1 — « *with 9 or more OTHER cards in your hand* »** (`Zero Point Inflection`, task-218) : la
         * main comptée hors des cartes de l'acte de pioche que le fait porte (`EventFact::ActSize`). Un fait qui ne porte
         * pas d'acte ne répond pas : la clause ne parle de rien.
         */
        private bool $besidesTheAct = false,
    ) {
    }

    /** 108.7 — la main, la zone dont ce prédicat compte les cartes. */
    public function rule(): string
    {
        return '108.7';
    }

    public function label(): string
    {
        return 'hand_size:' . ($this->besidesTheAct ? 'other:' : '') . $this->comparison->value . ':' . $this->quantity;
    }

    /** Le sujet n'est jamais lu : une main appartient à un JOUEUR et non à un objet. */
    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $act = $this->besidesTheAct ? $facts->count(EventFact::ActSize) : 0;

        return $act !== null && $this->comparison->satisfiedBy(
            count($game->player($seatIndex)->hand->cards()) - $act,
            $this->quantity,
        );
    }
}
