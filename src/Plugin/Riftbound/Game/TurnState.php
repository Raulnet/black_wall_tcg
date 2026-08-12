<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * Les quatre états d'un tour (règle 310) — **dérivés de deux axes, jamais stockés**.
 *
 * La 310 ne définit pas quatre états : elle en combine deux paires qui, elles, sont définies
 * ailleurs, et c'est ce qui rend la dérivation obligatoire plutôt qu'élégante.
 *
 * | Axe | Ce qui le décide | Règle |
 * |---|---|---|
 * | Neutral / Showdown | un Showdown ou un Combat est en cours | 308.1 / 308.2 |
 * | Open / Closed | une Chain existe | 309.1 / 309.2 |
 *
 * **Un champ stocké pourrait contredire la Chain ; une dérivation ne le peut pas.** C'est la même
 * discipline que `docs/getdesign.md` §12.12 applique partout ailleurs, et elle se paie ici en une
 * ligne : `Boardgame::turnState()` lit la longueur de la Chain et rien d'autre.
 *
 * **Deux valeurs sur quatre ont un producteur**, et les énumérer toutes est ce qui empêche d'en
 * inventer une cinquième en passant — même contrat que `AwaitingKind::producers()`. Ce moteur n'a
 * **ni Showdown ni Combat** (task-06) : l'axe de la 308 répond donc toujours *Neutral*, ce qui est
 * exact et non un défaut. Le jour où le Showdown arrive, il **s'ajoute à cette dérivation** et non
 * à côté d'elle — sans quoi les deux axes se contrediraient sur l'état d'un même tour.
 */
enum TurnState: string
{
    /** 310.1 — aucun Showdown ni Combat, aucune Chain. L'état par défaut d'un tour. */
    case NeutralOpen = 'neutral_open';

    /** 310.2 — aucun Showdown ni Combat, et une Chain existe. */
    case NeutralClosed = 'neutral_closed';

    /** 310.3 — un Showdown ou un Combat est en cours, aucune Chain. Sans producteur (task-06). */
    case ShowdownOpen = 'showdown_open';

    /** 310.4 — un Showdown ou un Combat est en cours, et une Chain existe. Sans producteur. */
    case ShowdownClosed = 'showdown_closed';

    /** Le numéro de règle qui définit cet état. */
    public function rule(): string
    {
        return match ($this) {
            self::NeutralOpen => '310.1',
            self::NeutralClosed => '310.2',
            self::ShowdownOpen => '310.3',
            self::ShowdownClosed => '310.4',
        };
    }

    /**
     * 309.1 — une Chain existe.
     *
     * C'est la question que pose la 331.1.a (« *cards of all Categories, by default, cannot be
     * played during a Closed State* ») et la 309.1.a : seules les Reactions y sont ouvertes.
     */
    public function isClosed(): bool
    {
        return $this === self::NeutralClosed || $this === self::ShowdownClosed;
    }

    /**
     * 308.2 — aucun Showdown ni Combat n'est en cours.
     *
     * La question que pose la 313.5 : **en Neutral State, personne n'a le Focus.**
     */
    public function isNeutral(): bool
    {
        return $this === self::NeutralOpen || $this === self::NeutralClosed;
    }

    /**
     * Les états que ce moteur sait réellement produire.
     *
     * Elle existe pour être **assertée**, comme `AwaitingKind::producers()` : le jour où une
     * troisième valeur devient atteignable sans que le Showdown soit écrit, quelque chose le dit.
     *
     * @return list<self>
     */
    public static function producers(): array
    {
        return [self::NeutralOpen, self::NeutralClosed];
    }

    public function hasProducer(): bool
    {
        return in_array($this, self::producers(), true);
    }
}
