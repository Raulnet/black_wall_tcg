<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Plugin\OnePieceCardGame\Game\Battle\AttackBans;
use App\Plugin\OnePieceCardGame\Game\Battle\AttackRights;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\Referee;

/**
 * The Draft engine as the seat contracts play it (one-piece E5/4.4): the referee of `DraftRules`, **stepwise**
 * (`Referee::stepwise()`) — a fact is not advanced, the imposed steps that follow are taken one at a time, each its own
 * snapshot.
 *
 * Built on first use and kept for the request: the engine has no service container (the Draft is plain construction,
 * ADR 0250), and it holds nothing between two requests — every one re-reads the state from the last snapshot.
 */
final class OnePieceEngine
{
    private ?Referee $referee = null;

    /** @var array<int, Referee> the referee of each declared session, by its object id */
    private array $declaredReferees = [];

    private ?Readers $readers = null;

    private ?AttackRights $rights = null;
    private ?ArtefactFiles $texts = null;

    public function __construct(private readonly ?OnePieceDeclaredGames $declared = null)
    {
    }

    /**
     * The referee of `$session`: the one of every game with a seed, or — for a session whose declaration is persisted
     * (`OnePieceDeclaredGames`, one-piece E5/5.4, ADR 0495) — the one that draws on its declaration.
     */
    public function referee(?GameSession $session = null): Referee
    {
        $declared = $this->declared($session);
        if (null !== $declared) {
            return $this->declaredReferees[spl_object_id($declared)] ??= DraftRules::referee(
                new TrackedCorpus(),
                new ArtefactFiles(),
                $declared->draws,
            )->stepwise();
        }

        return $this->referee ??= DraftRules::referee(new TrackedCorpus())->stepwise();
    }

    /** What a declared session plays instead of chance, read from its persisted declaration (E5/5.6), or null. */
    public function declared(?GameSession $session): ?OnePieceDeclaredGame
    {
        return null === $session ? null : $this->declared?->of($session);
    }

    /** The readers of what a card is now (`Effect/Readers`) — the values the projection serves (E5/4.5). */
    public function readers(): Readers
    {
        return $this->readers ??= Readers::of(new TrackedCorpus(), new ArtefactFiles());
    }

    /** The compiled texts of the cards — the text of an effect that asks, served in `awaiting` (one-piece E5/4.23). */
    public function texts(): CompiledTexts
    {
        return $this->texts ??= new ArtefactFiles();
    }

    /**
     * Who may attack what (7.1.1, `Battle/AttackRights`), built as `DraftRules` builds the referee's — the targets the
     * projection serves with each `declare_attack` (one-piece E5/4.13.1, ADR 0384).
     */
    public function attackRights(): AttackRights
    {
        $readers = $this->readers();
        $bans = new AttackBans(new ArtefactFiles(), $readers->filters);

        return $this->rights ??= new AttackRights($readers->keywords, $bans);
    }
}
