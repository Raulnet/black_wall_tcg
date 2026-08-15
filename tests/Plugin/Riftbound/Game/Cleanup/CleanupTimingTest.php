<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\ExpireTurn;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ReadyAll;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ScoreHolds;
use App\Plugin\Riftbound\Game\Action\TurnDraw;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Cleanup\DeclaredMight;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PaymentMode;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\Play\PaymentSolver;
use App\Plugin\Riftbound\Game\Play\PaymentSource;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\Turn\TurnTaskId;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **Les timings de la 319** — un Cleanup est-il rendu Outstanding là où la règle le dit ?
 *
 * <a id="deux-questions"></a>
 * ## Deux questions, et il faut les deux
 *
 * « Le Cleanup court-il après avoir joué une carte ? » se prouve en regardant le plateau : on y
 * pose une unité à Lethal Damage, on joue, et on regarde si elle est au Trash. C'est le test de
 * comportement, et c'est le meilleur — il éprouve l'insertion *et* la routine.
 *
 * Mais plusieurs timings tombent dans le **même appel** — `begin()` en rend deux Outstanding
 * (319.3 puis 319.1) et `complete()` jusqu'à quatre — donc aucun comportement ne les distingue.
 * D'où le recensement, qui lit les sources et pose l'autre question : **existe-t-il un `case` que
 * personne n'appelle**. C'est l'idiome de `RefusalCodeTest`, et pour la même raison — aucun test
 * de comportement ne peut trouver ce qu'on a oublié d'écrire.
 *
 * <a id="huitieme"></a>
 * **La 319.8 a gagné son `case` avec la task-06**, et c'est le recensement qui l'a réclamé jusque-là
 * : « *After a Move is completed* » supposait le Standard Move (144), donc une valeur sans
 * producteur — une promesse que rien ne tient, même discipline qu'`AwaitingKind::producers()`. Les
 * huit occasions de la 319 ont désormais chacune leur site.
 */
final class CleanupTimingTest extends TestCase
{
    /**
     * Chaque site où un Cleanup devient Outstanding, dans l'ordre du fichier.
     *
     * La table **est** le recensement : elle se lit comme la liste des moments où ce moteur remet
     * le Board en cohérence, et un appel ajouté ailleurs la fait échouer tant qu'il n'y figure pas.
     *
     * @var array<string, list<string>>
     */
    private const SITES = [
        // 319.8 / 453 — « *When a Move action is complete, perform a Cleanup.* » Un seul site, et
        // c'est ce que la 446.3 garantit : un Move est instantané et ne passe pas par la Chain, donc
        // il n'a qu'un moment où il s'achève.
        'src/Plugin/Riftbound/Game/Action/StandardMove.php' => [
            'MoveCompleted',      // 319.8
        ],
        // 319.1 — un Showdown qui se ferme (348) et un Combat qui se termine (466.7) font tous deux
        // repasser le tour d'un Showdown State à un Neutral State. **Le Combat Cleanup de la 466.1
        // n'est PAS ici** : c'est un `SpecialCleanup` invoqué par `invokeSpecial()`, pas un
        // déclencheur de la 319 — la 324 en fait une étape de la Resolution, pas une réaction à un
        // changement d'état.
        'src/Plugin/Riftbound/Game/Combat/CombatProcess.php' => [
            'StateChanged',       // 319.1 — 348.2, le Non-Combat Showdown se ferme
            'StateChanged',       // 319.1 — 466.7, le Combat se termine
        ],
        'src/Plugin/Riftbound/Game/Play/PlayCard.php' => [
            'PendingItemAdded',   // 319.3 — la carte arrive sur la Chain (354)
            'StateChanged',       // 319.1 — et l'état se ferme (354.1)
            'ItemFinalized',      // 319.4 — 359.1 / 329.3
            'StateChanged',       // 319.1 — un sort *lingers*, la fenêtre s'ouvre (359.3.c)
            'ItemRemoved',        // 319.5 — 337.2, l'unité quitte la Chain
            'BoardChanged',       // 319.6 — 359.2.c, elle entre sur le plateau
            'StateChanged',       // 319.1 — 340.2, la Chain est vide
            'BoardChanged',       // 319.6 — les effets d'un sort qui résout (340.1)
            'ItemRemoved',        // 319.5 — le sort quitte la Chain
            'StateChanged',       // 319.1 — 340.2 de nouveau
            'StatusChanged',      // 319.7 — une rune est épuisée ou recyclée pour payer (415)
        ],
        // **Un site pour deux appelants** : `perform()` et `pass()` changent tous deux de Phase et
        // passent par `cleanupIfPhaseChanged()`, qui nomme le déclencheur une seule fois. C'est la
        // forme voulue — la 319.2 pose une condition (« la Phase a-t-elle changé ? »), et l'écrire
        // deux fois serait deux endroits où se tromper. Les deux chemins ont chacun leur test de
        // comportement ci-dessous.
        'src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php' => [
            'PhaseChanged',       // 319.2
        ],
    ];

    /**
     * **Aucun timing n'est anonyme, et le recensement dit où il est.**
     *
     * L'échec le plus utile de ce test est celui qu'on ne cherchait pas : un appel ajouté dans un
     * fichier que la table ne connaît pas.
     */
    public function test_every_cleanup_site_is_accounted_for(): void
    {
        $found = [];

        foreach ($this->sources() as $relative => $source) {
            $triggers = $this->triggersIn($source);

            if ($triggers !== []) {
                $found[$relative] = $triggers;
            }
        }

        self::assertSame(self::SITES, $found, 'le recensement des timings de la 319');
    }

    /**
     * **Et l'inverse : aucun `case` n'attend un site.**
     *
     * Un déclencheur ajouté « pour la suite » est un moment que l'enum annonce et que le moteur
     * n'atteint jamais. La 319.8 est écartée en n'ayant pas de `case` du tout (`#huitieme`), ce qui
     * est précisément ce que cette discipline demande.
     */
    public function test_no_trigger_exists_without_a_site(): void
    {
        $used = array_unique(array_merge(...array_values(self::SITES)));

        foreach (CleanupTrigger::cases() as $case) {
            self::assertContains($case->name, $used, sprintf(
                'CleanupTrigger::%s n’est levé nulle part — un timing sans site est une promesse vide',
                $case->name,
            ));
        }
    }

    /** Chaque `case` cite la règle qui le fonde, et toutes sont des sous-règles de la 319. */
    public function test_every_trigger_cites_a_sub_rule_of_319(): void
    {
        foreach (CleanupTrigger::cases() as $case) {
            self::assertMatchesRegularExpression('/^319\.[1-8]$/', $case->rule());
        }
    }

    /**
     * **319.2 — après une transition de Phase.**
     *
     * Le test de comportement : une unité condamnée sur le plateau, une tâche du tour qui change de
     * Phase, et elle est au Trash au retour. C'est aussi ce qui prouve que le Victory Check a bien
     * un siège ailleurs que dans `ScoreHolds`.
     */
    public function test_a_phase_transition_runs_a_cleanup(): void
    {
        $game = $this->board(runes: 0);
        $game->setPhase(Phase::Awaken);
        $doomed = $this->doomed($game);

        // Awaken → Beginning : la tâche de la 315.1.b, puis la transition de la 319.2.
        $this->engine()->perform($game, TurnTaskId::AwakenReady);

        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId), 'rule 319.2');
    }

    /**
     * **319.2 — la 305 aussi change de Phase**, et par un autre chemin que `perform()`.
     */
    public function test_ending_the_main_phase_runs_a_cleanup(): void
    {
        $game = $this->board(runes: 0);
        $doomed = $this->doomed($game);

        $this->engine()->pass($game, 0);

        self::assertSame(Phase::Ending, $game->currentPhase());
        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId), 'rule 319.2 via 305');
    }

    /**
     * **319.3 / 319.1 — poser un Pending Item sur la Chain, et fermer l'état.**
     *
     * Les deux tombent dans `begin()` et aucun comportement ne les sépare : ce que ce test prouve
     * est qu'un Cleanup court **là**, le recensement disant lesquels.
     */
    public function test_putting_a_card_on_the_chain_runs_a_cleanup(): void
    {
        $game = $this->board(runes: 3);
        $doomed = $this->doomed($game);

        $this->playCard()->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId), 'rules 319.3 et 319.1');
    }

    /**
     * **319.4 / 319.5 / 319.6 / 319.7 — finaliser, payer, quitter la Chain, entrer sur le Board.**
     *
     * Le plateau est nettoyé **avant** que l'unité condamnée n'ait la moindre chance d'être
     * confondue avec celle qui arrive : le Cleanup de `begin()` l'a déjà emportée. Ce que ce test
     * ajoute est que `complete()` en rend d'autres Outstanding — vérifié en condamnant une SECONDE
     * unité entre les deux appels, ce qu'aucun autre chemin ne fait.
     */
    public function test_finalizing_and_entering_the_board_runs_a_cleanup(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());
        $doomed = $this->doomed($game);
        $play->complete($game, 0, new CardCost(3, 0), $this->payWith($game, 3));

        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId), 'rules 319.4 à 319.7');
    }

    /**
     * **319.5 / 319.6 / 319.1 — la résolution d'un sort.**
     *
     * C'est le timing que la 321.1 rend possible : aucun Cleanup ne court **pendant** une
     * résolution, celui-ci court **après**, et c'est `resolveTopItem()` qui le rend Outstanding.
     */
    public function test_resolving_a_chain_item_runs_a_cleanup(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Spell, PlayLocation::base(), isReaction: true);
        $play->complete($game, 0, new CardCost(3, 0), $this->payWith($game, 3));

        $doomed = $this->doomed($game);
        $play->resolveTopItem($game, null);

        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId), 'rules 319.5, 319.6, 319.1');
    }

    /**
     * **321 — aucun Cleanup ne court PENDANT une résolution**, et c'est structurel.
     *
     * `EffectExecutor` ne connaît pas `Cleanup` : la vérification est qu'aucun de ses fichiers ne
     * le nomme, ce qui est plus fort qu'un test de comportement — un effet qui tuerait au milieu
     * d'une résolution n'existe pas encore, donc rien à exercer, mais la **forme** garantit déjà
     * que la 321 tiendra quand il existera. 321.1 rend alors le Cleanup Outstanding après coup, ce
     * que `resolveTopItem()` fait juste au-dessus.
     */
    public function test_the_effect_executor_cannot_run_a_cleanup(): void
    {
        $source = file_get_contents(
            \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Game/Effect/EffectExecutor.php',
        );

        self::assertIsString($source);
        self::assertStringNotContainsString('Cleanup', $source, 'rule 321');
    }

    /**
     * Les fichiers du moteur et de la session, lus une fois.
     *
     * Le balayage porte sur des dossiers et non sur la liste de `SITES`, sans quoi il ne pourrait
     * jamais découvrir un site que la table ignore — c'est-à-dire précisément ce qu'il cherche.
     *
     * @return array<string, string>
     */
    private function sources(): array
    {
        $root = \dirname(__DIR__, 5);
        $files = [];

        foreach (['src/Plugin/Riftbound/Game', 'src/Plugin/Riftbound/Service', 'src/Core/Session'] as $directory) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $directory));

            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                    continue;
                }

                $relative = substr($file->getPathname(), strlen($root) + 1);
                // La classe elle-même nomme tous ses `case` : elle les déclare, elle ne les appelle
                // pas. Même exclusion que `RefusalCode` dans son propre recensement.
                if (str_contains($relative, 'Game/Cleanup/')) {
                    continue;
                }

                $files[$relative] = (string) file_get_contents($file->getPathname());
            }
        }

        ksort($files);

        return $files;
    }

    /**
     * Les `CleanupTrigger::X` que ce fichier cite, dans l'ordre du texte.
     *
     * @return list<string>
     */
    private function triggersIn(string $source): array
    {
        preg_match_all('/CleanupTrigger::([A-Za-z]+)/', $source, $matches);

        return array_values(array_filter(
            $matches[1],
            // `cases()`, `from()` et consorts ne sont pas des timings.
            static fn (string $name): bool => ctype_upper($name[0]),
        ));
    }

    private function board(int $runes, int $hand = 1): Boardgame
    {
        $game = Boardgame::newDuel('m-timing', 'Alice', 'Bo', rngSeed: 7);
        $game->markMulliganed(0);
        $game->markMulliganed(1);
        $game->setPhase(Phase::Main);
        $game->openMainPhase();

        for ($i = 0; $i < $hand; $i++) {
            $game->player(0)->hand->add(
                new CardInstance(sprintf('p0:unit:%d', $i), 'a-unit', 0, 0, ZoneId::Hand),
            );
        }
        for ($i = 0; $i < $runes; $i++) {
            $game->player(0)->base->add(
                new CardInstance(sprintf('p0:rune:%d', $i), 'fury-rune', 0, 0, ZoneId::Base),
            );
        }

        return $game;
    }

    /**
     * Une unité condamnée : Might 1 déclaré, 1 dégât marqué. Elle ne meurt **que** si un Cleanup
     * court, ce qui en fait la sonde de tous les tests ci-dessus.
     */
    private function doomed(Boardgame $game): CardInstance
    {
        $card = new CardInstance('p0:doomed:' . $game->player(0)->base->count(), 'doomed', 0, 0, ZoneId::Base);
        $card->markDamage(1);
        $game->player(0)->base->add($card);

        return $card;
    }

    private function payWith(Boardgame $game, int $count): PaymentOption
    {
        $sources = [];
        foreach ($game->player(0)->base->cards() as $rune) {
            if ($rune->cardId !== 'fury-rune') {
                continue;
            }

            $sources[] = new PaymentSource(
                $rune->instanceId,
                $rune->cardId,
                PaymentMode::Exhaust,
                AddAbility::ruleGrantedRuneEnergy(),
                'fury',
            );
        }

        return (new PaymentSolver())->options(new CardCost($count, 0), $sources)[0];
    }

    private function cleanup(): Cleanup
    {
        return new Cleanup(new DeclaredMight(['doomed' => 1]), new Kill());
    }

    private function playCard(): PlayCard
    {
        return new PlayCard(
            new AddAbilities(),
            new ChainProcess(),
            $this->cleanup(),
            new EffectExecutor(new TurnDraw(new Draw(), new BurnOut(new Recycle())), new Channel(), new Kill()),
        );
    }

    private function engine(): RiftboundTurnEngine
    {
        $cleanup = $this->cleanup();

        return new RiftboundTurnEngine(
            new ReadyAll(),
            new ScoreHolds(),
            new Channel(),
            new TurnDraw(new Draw(), new BurnOut(new Recycle())),
            new ExpireTurn($cleanup),
            $cleanup,
        );
    }
}
