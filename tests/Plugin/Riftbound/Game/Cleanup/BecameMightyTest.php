<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Combat\CombatStep;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **709 — « devenir Mighty », le premier détecteur de TRANSITION de ce moteur.**
 *
 * ```
 * 708. A Unit "is Mighty" as long as its Might is 5 or greater.
 * 709. A Unit "becomes Mighty" at the moment its Might changes from being less than 5 to being 5
 *      or greater. Example: A Unit with Might 4 that gets +1 [M] becomes Mighty. Example: A Unit
 *      with Might 5 that gets +1 [M] does not become Mighty, because it was already Mighty.
 * 710. Units on the board are evaluated according to their current Might.
 * ```
 *
 * <a id="deux-exemples"></a>
 * ## Les deux exemples du règlement sont les deux premiers tests, mot pour mot
 *
 * La 709 prend soin de donner un cas **et** son contre-cas, et c'est exactement ce qui distingue un
 * seuil d'un changement : « 4 puis +1 » crie, « 5 puis +1 » ne crie pas. Un détecteur qui lirait
 * `might >= 5` passerait le premier et échouerait au second sans que rien ne le dise, parce que la
 * Might résultante est la même — d'où deux tests plutôt qu'un.
 *
 * <a id="pourquoi-un-fichier"></a>
 * ## Pourquoi un fichier à part de `CleanupTest`
 *
 * `CleanupTest` éprouve ce qu'un Cleanup **constate** — des morts, des soins, des rappels, des
 * désignations —, et son plateau déclare deux cartes à Might 1 et 3, taillées pour la 142.4.b.
 * Celui-ci éprouve ce qu'il **compare**, ce qui demande des Might autour de 5 et une mémoire qui
 * survit d'un Cleanup au suivant. Les deux questions ne partagent ni le montage ni les cartes ; les
 * mêler ferait un fichier dont la moitié des constantes ne servirait qu'à l'autre moitié.
 *
 * @see \App\Plugin\Riftbound\Game\Cleanup\Cleanup::observeMight()  la sous-étape, et ses arbitrages
 * @see \App\Plugin\Riftbound\Game\CardInstance::$lastObservedMight la mémoire, et pourquoi §7.3 tient
 */
final class BecameMightyTest extends TestCase
{
    /** Une unité à un cheveu du seuil : c'est le premier exemple de la 709. */
    private const ALMOST = 'almost-mighty';

    /** Une unité déjà Mighty en imprimé (708) : c'est le second. */
    private const ALREADY = 'already-mighty';

    /** Might 3 et `[Assault 2]` : 5 une fois désignée attaquante (807.1.d.1), 3 le reste du temps. */
    private const ASSAULT_2 = 'assaulting-unit';

    /** Un Gear : il n'a aucune Might imprimée, donc `UnitMight::of()` rend `null` (710). */
    private const GEAR = 'a-gear';

    /** Might 4 et « *[Empowered] > I have +1 [M]* » (828.1.b.1) : 5 une fois le statut posé. */
    private const EMPOWERED_PLUS_ONE = 'empowered-plus-one';

    /** 363 / 740.1.a — « *Other friendly units have +1 [M]* », la SIXIÈME source (task-43). */
    private const COMMANDER = 'a-commander';

    /**
     * **Premier exemple de la 709** — « *A Unit with Might 4 that gets +1 [M] becomes Mighty.* »
     *
     * Le premier Cleanup ne crie pas : il **observe** 4 pour la première fois, et rien n'a changé
     * (`observeMight()` `#la-premiere-ne-crie-pas`). C'est le second, après le `+1`, qui compare.
     */
    public function test_a_unit_at_four_that_gains_one_becomes_mighty(): void
    {
        $game = $this->board();
        $unit = $this->unit($game, self::ALMOST);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([], $this->becameMighty($game), 'une première observation ne crie pas');

        $game->addActiveEffect($this->plusOne($unit));
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame([$unit->instanceId], $this->becameMighty($game), '709');
    }

    /**
     * **Second exemple de la 709** — « *A Unit with Might 5 that gets +1 [M] does **not** become
     * Mighty, because it was already Mighty.* »
     *
     * C'est le test qui rend le premier concluant : sans lui, un détecteur qui lirait simplement
     * « la Might vaut 5 ou plus » serait vert des deux côtés du seuil.
     */
    public function test_a_unit_already_mighty_does_not_become_mighty_again(): void
    {
        $game = $this->board();
        $unit = $this->unit($game, self::ALREADY);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        $game->addActiveEffect($this->plusOne($unit));
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame([], $this->becameMighty($game), '709 — elle l’était déjà');
    }

    /**
     * **709 lue en entier** — le seuil se franchit « *from being less than 5* », donc une unité qui
     * en redescend peut le franchir **de nouveau**.
     *
     * C'est ce que la mémoire d'`observeMight()` `#jamais-sur-une-baisse` garantit : elle suit la
     * baisse, sans quoi le premier franchissement deviendrait un état permanent et la seconde
     * montée serait muette. Trois pas ici, et le second est celui qui ne crie pas — une baisse n'a
     * aucun événement au corpus, et la 710 se contente de constater (« *it will no longer be
     * Mighty* »).
     */
    public function test_a_unit_that_falls_back_can_become_mighty_a_second_time(): void
    {
        $game = $this->board();
        $unit = $this->unit($game, self::ALMOST);

        $game->addActiveEffect($this->plusOne($unit));
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([], $this->drain($game), 'première observation, déjà à 5');

        // 317.2.c — la 3d vide la liste en fin de tour, et la Might retombe à 4.
        $game->expireActiveEffects(EffectDuration::ThisTurn);
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([], $this->drain($game), 'une baisse ne crie jamais');

        $game->addActiveEffect($this->plusOne($unit));
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame([$unit->instanceId], $this->drain($game), '709 — le seuil est refranchi');
    }

    /**
     * **322 — le point fixe ne fait pas crier deux fois**, et la garde est structurelle.
     *
     * Un Cleanup qui constate quelque chose recommence sa séquence (`Cleanup` `#point-fixe`). La
     * seconde passe relit la même Might contre une mémoire qui vaut désormais cette Might, donc
     * elle se tait — il n'y a **aucune condition** écrite pour ça
     * (`observeMight()` `#ne-fait-pas-boucler`).
     *
     * Le montage force le rebouclage par un vrai constat : une unité à Lethal Damage meurt à la
     * première passe (323.5), donc le rapport dit « quelque chose a changé » et la 322 rejoue tout.
     */
    public function test_the_fixed_point_does_not_shout_twice(): void
    {
        $game = $this->board();
        $unit = $this->unit($game, self::ALMOST);
        $game->addActiveEffect($this->plusOne($unit));

        // Une première observation, pour que la suivante ait de quoi comparer.
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        $this->drain($game);

        // Elle redescend, puis remonte — et un voisin condamné fait tourner la boucle deux fois.
        $game->expireActiveEffects(EffectDuration::ThisTurn);
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        $this->drain($game);
        $game->addActiveEffect($this->plusOne($unit));

        $doomed = $this->unit($game, self::ALREADY);
        $doomed->markDamage(9);

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertGreaterThan(1, $report->iterations, 'le montage doit vraiment faire reboucler la 322');
        self::assertSame([$unit->instanceId], $this->becameMighty($game), 'un seul cri pour un seul franchissement');
    }

    /**
     * **323.2 puis 466.7.a — un Combat fait franchir 5, et le referme.**
     *
     * C'est le producteur que la task-23 a rendu réel : `[Assault X]` ne vaut rien sans la
     * désignation d'Attacker (807.1.d.1), et le **seul** écrivain de cette désignation est la
     * sous-étape 323.2 du Cleanup. La transition se produit donc *à l'intérieur* d'un Cleanup, entre
     * sa deuxième sous-étape et sa dernière — ce qui est exactement pourquoi `observeMight()` passe
     * en dernier (`#la-derniere-passe`).
     *
     * Trois choses, dans l'ordre : elle crie en étant désignée, elle **ne crie pas** au Cleanup
     * suivant du même Combat (sa Might n'a pas rebougé), et elle crie **de nouveau** au Combat
     * d'après, une fois la désignation retirée et reposée.
     *
     * <a id="le-combat-pose-la-designation"></a>
     * **La désignation n'est PAS posée à la main ici, et une première rédaction s'y est trompée**
     * (verte à l'envers) : la 323.2 est le seul écrivain (464.2.c.3.a), et elle *retire* toute
     * désignation qu'aucun Combat ne justifie. Un marqueur posé par le test était donc effacé à la
     * deuxième sous-étape avant d'être lu à la dernière. Ce qui met la Might à 5 est un vrai
     * `Showdown` de Combat sur le plateau — c'est-à-dire le seul chemin par lequel ça arrive en
     * partie.
     */
    public function test_a_designated_attacker_becomes_mighty_and_can_do_it_again(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, self::ASSAULT_2);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([], $this->drain($game), 'première observation à 3');

        $game->beginShowdown($this->combat());
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([$unit->instanceId], $this->drain($game), '807.1.d.1 — 3 + 2 franchit 5');

        // Le Step suivant du même Combat : la désignation tient, la Might n'a pas bougé.
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([], $this->drain($game), '709 — rien n’a changé, donc rien ne se produit');

        // 466.7.a — le Combat finit, les désignations tombent (323.2), la Might redescend à 3.
        $game->endShowdown();
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([], $this->drain($game), 'une baisse ne crie jamais');

        $game->beginShowdown($this->combat());
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame([$unit->instanceId], $this->drain($game), 'un second Combat crie de nouveau');
    }

    /**
     * **709 / 710 — seulement des Units, seulement sur le Board.**
     *
     * Le filtre n'est pas une liste de types écrite dans le Cleanup : `UnitMight::of()` rend `null`
     * pour tout ce qui n'a pas de Might imprimée (`UnitMight` `#null`), donc un Gear à côté d'une
     * unité qui franchit vraiment le seuil ne produit **rien**. Le test met les deux sur le même
     * plateau pour que le silence du Gear soit lisible comme un silence et non comme un plateau
     * vide.
     */
    public function test_only_units_are_observed(): void
    {
        $game = $this->board();
        $gear = $this->unit($game, self::GEAR);
        $unit = $this->unit($game, self::ALMOST);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        $game->addActiveEffect($this->plusOne($unit));
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame([$unit->instanceId], $this->becameMighty($game));
        self::assertNull($gear->lastObservedMight(), '710 — un Gear n’a rien à constater');
    }

    /**
     * **Le siège de l'événement est le CONTRÔLEUR de l'unité** (189).
     *
     * C'est ce que les quatre capacités du corpus filtrent — « *a unit **you control** becomes
     * [Mighty]* », « *one of **your** units* » —, et c'est aussi la seule réponse qu'un détecteur de
     * transition puisse donner : il sait que la valeur a monté, jamais qui l'a fait monter.
     */
    public function test_the_event_carries_the_controller_of_the_unit(): void
    {
        $game = $this->board();
        $unit = $this->unit($game, self::ALMOST, seat: 1);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        $game->addActiveEffect($this->plusOne($unit));
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        $events = $game->drainEvents();

        self::assertCount(1, $events);
        self::assertSame(GameEvent::BecameMighty, $events[0]->event);
        self::assertSame(1, $events[0]->seatIndex);
        self::assertSame($unit->instanceId, $events[0]->sourceInstanceId);
    }

    /**
     * **124.1 / 709 — une carte qui change de zone est un nouvel objet, et n'a rien constaté.**
     *
     * Sans cet oubli, une unité partie au Trash à 5 et revenue en jeu à 5 comparerait sa nouvelle
     * Might à une mémoire d'une vie antérieure. La condition est celle qui efface déjà les dégâts et
     * le compteur de Buff — une seule ligne, trois règles (`CardInstance::moveTo()`).
     */
    public function test_leaving_the_board_forgets_what_was_observed(): void
    {
        $game = $this->board();
        $unit = $this->unit($game, self::ALREADY);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame(5, $unit->lastObservedMight());

        $unit->moveTo(ZoneId::Trash);

        self::assertNull($unit->lastObservedMight(), '124.1');
    }

    /**
     * **Un déplacement Board → Board GARDE la mémoire**, et c'est le pendant du test précédent.
     *
     * La 124.1 ne parle que de la ligne Board / Non-Board : une unité qui marche de sa Base vers un
     * Battlefield (144, 141.1.a.1) est le **même** objet, donc oublier ce qu'on a lu d'elle la
     * ferait crier au Cleanup qui suit son Move alors qu'elle n'a rien changé.
     */
    public function test_walking_between_locations_keeps_the_memory(): void
    {
        $game = $this->board();
        $unit = $this->unit($game, self::ALREADY);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        $unit->moveTo(ZoneId::Battlefield);

        self::assertSame(5, $unit->lastObservedMight(), '141.1.a.1 — c’est la même unité qui marche');
    }

    /**
     * <a id="jamais-lue-par-le-resolveur"></a>
     * **§7.3 — la mémoire a UN seul lecteur, et la garde est sur les fichiers.**
     *
     * `lastObservedMight` est une Might rangée sur une `CardInstance`, ce que §7.3 interdit aux
     * *statistiques résolues par couches*. Ce qui l'autorise est qu'elle n'en est pas une : elle ne
     * répond à personne d'autre qu'au détecteur de transition (`CardInstance::$lastObservedMight`
     * `#une-memoire`). Un résolveur qui s'en servirait aurait deux sources pour la même valeur, dont
     * une périmée d'un Cleanup — et le défaut serait silencieux, puisque les deux coïncident la
     * plupart du temps.
     *
     * La vérification est donc la même que celle de la 321 (`CleanupTimingTest`) : **aucun fichier
     * de `Game/Layers/` ne nomme ce champ**, ce qui est plus fort qu'un test de comportement. Un
     * comportement qui divergerait demanderait un plateau où la mémoire est fausse ; la forme, elle,
     * garantit qu'elle ne peut pas l'être.
     */
    public function test_the_layers_never_read_the_observed_might(): void
    {
        $directory = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
            \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Game/Layers',
        ));

        $seen = 0;
        foreach ($directory as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }

            ++$seen;
            self::assertStringNotContainsString(
                'lastObservedMight',
                (string) file_get_contents($file->getPathname()),
                sprintf('§7.3 — %s lit une mémoire au lieu de dériver', $file->getFilename()),
            );
            self::assertStringNotContainsString(
                'noteMight',
                (string) file_get_contents($file->getPathname()),
                sprintf('709 — %s écrit une mémoire qui n’appartient qu’au Cleanup', $file->getFilename()),
            );
        }

        self::assertGreaterThan(1, $seen, 'un balayage vide ne garde rien');
    }

    /**
     * **709 sur une PASSIVE — une Empowered Ability qui pousse à 5 crie au Cleanup** (828.1.b.1).
     *
     * <a id="la-cinquieme-source-crie-aussi"></a>
     * C'est le contrôle que la task-41 (tranche 3) doit à la task-25 : le détecteur de transition ne
     * connaît **aucune** des cinq sources du résolveur — il compare deux lectures de
     * `UnitMight::of()` et rien d'autre —, donc une cinquième qui n'aurait pas crié aurait dit qu'il
     * lisait autre chose que la Might courante.
     *
     * **Le geste qui déclenche est le STATUT et non un effet posé** : `activeEffects` reste vide de
     * bout en bout, ce qu'un test de la même famille affirme déjà pour le Might Bonus
     * (`LayersResolverTest`). C'est le régime de `ContinuousGrant` `#derive-jamais-stocke` vérifié
     * par son effet plutôt que par sa forme.
     */
    public function test_an_empowered_ability_that_pushes_to_five_shouts(): void
    {
        $game = $this->board();
        $unit = $this->unit($game, self::EMPOWERED_PLUS_ONE);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([], $this->becameMighty($game), 'une première observation ne crie pas');

        $unit->empower();
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame([$unit->instanceId], $this->becameMighty($game), '709 / 828.1.c');
        self::assertSame([], $game->activeEffectsOn($unit->instanceId), '363 : rien n’est posé');
    }

    /**
     * **709 sur une passive AMIE — la sixième source crie aussi**, et elle est la première dont la
     * cause vive sur une **autre carte** (363, 740.1.a).
     *
     * <a id="la-sixieme-source-crie-aussi"></a>
     * C'est le contrôle que la task-43 (tranche 2) doit à la task-25, et il vaut un cran de plus que
     * celui de la cinquième : les cinq premières sources se lisent sur l'objet dont on demande la
     * Might (ou sur ce qui lui est attaché), donc un détecteur qui aurait lu la carte plutôt que la
     * Might courante serait resté vert. Celle-ci naît d'un objet que rien ne relie à l'unité, et le
     * cri part quand même — parce que `observeMight()` compare deux lectures d'`UnitMight::of()` et
     * rien d'autre.
     *
     * **Le commandant lui-même ne crie pas** : sa passive dit « *Other* » (355.9), donc sa propre
     * Might ne bouge pas — un détecteur qui l'aurait inclus l'aurait fait franchir un seuil que sa
     * carte ne lui donne pas.
     */
    public function test_a_friendly_passive_that_pushes_an_ally_to_five_shouts(): void
    {
        $game = $this->board();
        $ally = $this->unit($game, self::ALMOST);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([], $this->drain($game), 'une première observation ne crie pas');

        $this->unit($game, self::COMMANDER);
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame([$ally->instanceId], $this->becameMighty($game), '709 / 363');
        self::assertSame([], $game->activeEffectsOn($ally->instanceId), '363 : rien n’est posé');
    }

    /**
     * **363 — la passive tombe avec sa source, et la MÉMOIRE la suit.**
     *
     * « *as long as their source is on the board* » : le commandant parti, l'alliée redescend sous
     * le seuil. Le Cleanup ne crie **pas** sur une baisse (`observeMight()` `#jamais-sur-une-baisse`)
     * — aucun événement du corpus ne la nomme — mais il l'**enregistre**, sans quoi un commandant
     * qui reviendrait trouverait une unité déjà notée Mighty et le second franchissement serait
     * muet.
     *
     * Les trois pas sont donc affirmés ensemble : un cri, un silence, et un second cri. C'est la
     * seule façon de distinguer « la mémoire suit la baisse » de « le premier franchissement est
     * définitif », les deux rendant le même silence au deuxième pas.
     */
    public function test_the_passive_falls_with_its_source_and_can_shout_again(): void
    {
        $game = $this->board();
        $ally = $this->unit($game, self::ALMOST);
        $commander = $this->unit($game, self::COMMANDER);

        // Une première observation ne crie pas (`observeMight()` `#la-premiere-ne-crie-pas`), donc
        // le commandant arrive APRÈS elle — sans quoi le premier pas serait muet pour une raison
        // qui n'a rien à voir avec ce que ce test mesure.
        $game->player(0)->base->remove($commander->instanceId);
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([], $this->drain($game), 'une première observation ne crie pas');

        $game->player(0)->base->add($commander);
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([$ally->instanceId], $this->drain($game), '709 / 363');

        $game->player(0)->base->remove($commander->instanceId);
        $commander->moveTo(ZoneId::Trash);
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([], $this->drain($game), '710 — une baisse ne crie pas');

        $game->player(0)->base->add($commander);
        $commander->moveTo(ZoneId::Base);
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame([$ally->instanceId], $this->becameMighty($game), '709 — de nouveau');
    }

    /**
     * Les identifiants des unités qui viennent de devenir Mighty, **sans vider la file**.
     *
     * @return list<string>
     */
    private function becameMighty(Boardgame $game): array
    {
        $ids = [];

        foreach ($game->pendingEvents() as $event) {
            if ($event->event === GameEvent::BecameMighty) {
                $ids[] = (string) $event->sourceInstanceId;
            }
        }

        return $ids;
    }

    /**
     * La même chose, mais en **vidant** — pour les tests qui enchaînent plusieurs Cleanups et dont
     * chaque étape doit se lire seule.
     *
     * @return list<string>
     */
    private function drain(Boardgame $game): array
    {
        $ids = $this->becameMighty($game);
        $game->drainEvents();

        return $ids;
    }

    private function plusOne(CardInstance $unit): ActiveEffect
    {
        return new ActiveEffect(
            null,
            $unit->instanceId,
            EffectLayer::Arithmetic,
            ModifierOperation::Increase,
            1,
            EffectDuration::ThisTurn,
        );
    }

    private function cleanup(): Cleanup
    {
        return new Cleanup($this->resolver(), new Kill(new ZoneTransfer()));
    }

    private function resolver(): LayersResolver
    {
        return new LayersResolver(new DeclaredCharacteristics(
            [
                self::ALMOST => 4, self::ALREADY => 5, self::ASSAULT_2 => 3,
                self::EMPOWERED_PLUS_ONE => 4, self::COMMANDER => 3,
            ],
            [self::ASSAULT_2 => ['assault' => 2]],
            [],
            // 828.1.b.1 — ce que le `[Empowered] >` accorde ; le STATUT, lui, vit sur l'objet.
            [self::EMPOWERED_PLUS_ONE => [
                new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 1),
            ]],
            // 363 / 740.1.a — ce que le commandant accorde aux AUTRES unités amies. Sans « *here* »
            // (359.3.f.1) : les deux cartes sont à la Base, et ce test-ci ne mesure pas la Location.
            [self::COMMANDER => [
                new FriendlyGrant(
                    new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 1),
                    unitsOnly: true,
                    excludesSource: true,
                    atSourceLocation: false,
                ),
            ]],
        ));
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-mighty', 'Alice', 'Bo', rngSeed: 709, firstPlayerIndex: 0);
    }

    private function unit(Boardgame $game, string $cardId, int $seat = 0): CardInstance
    {
        $instanceId = sprintf('p%d:%s:%d', $seat, $cardId, $game->player($seat)->base->count());
        $card = new CardInstance($instanceId, $cardId, $seat, $seat, ZoneId::Base);
        $game->player($seat)->base->add($card);

        return $card;
    }

    /**
     * La même unité, mais **à un Battlefield** (141.1.a.1) — la seule Location où la 323.2 pose une
     * désignation, donc la seule où un `[Assault X]` puisse valoir quelque chose.
     */
    private function unitAtBattlefield(Boardgame $game, string $cardId, int $seat = 0): CardInstance
    {
        $game->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);

        $card = new CardInstance(sprintf('p%d:%s:0', $seat, $cardId), $cardId, $seat, $seat, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($card);

        return $card;
    }

    /** 465 — un Combat au Battlefield 0, dont le siège 0 est l'Attacker (464.2.c.1). */
    private function combat(): Showdown
    {
        return new Showdown(0, CombatStep::Showdown, attackerIndex: 0, defenderIndex: 1);
    }
}
