<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPlanView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use PHPUnit\Framework\TestCase;

/**
 * **Le plan que ce siège suit AUJOURD'HUI** — ⚖️ n°1 de la tranche 8 de la task-19.
 *
 * Ce que ce test garde tient en deux phrases, et la seconde compte autant que la première :
 *
 *  - la clef `plan` porte `{slug, version}` quand un siège suit le plan dérivé de son deck, et
 *    c'est ce que le tiroir de journal compare à `detail.plan.version` — deux chaînes servies, pas
 *    une dérivation ;
 *  - la clef est **ABSENTE** dans les quatre autres cas, jamais `null`. Un `plan: null` se lirait
 *    « ce siège suit un plan qui n'a pas de nom », ce qui est faux à chaque fois : un humain décide
 *    lui-même, un `behaviour` nommé est un ordre, un deck sans playbook est un aveu, et un siège
 *    qui n'existe pas n'a pas de question.
 *
 * Le répertoire de playbooks est un temporaire à nous, jamais `Resources/Decks/` : le dépôt y suit
 * 26 fichiers dérivés, et un test qui en lirait un rougirait le jour où une re-dérivation les
 * déplace — ce qui est précisément le mouvement que la tranche 8 existe pour rendre visible.
 */
final class RiftboundSeatPlanViewTest extends TestCase
{
    private string $playbookDir = '';

    protected function setUp(): void
    {
        $this->playbookDir = sys_get_temp_dir().'/seat-plans-'.bin2hex(random_bytes(6));
        mkdir($this->playbookDir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->playbookDir.'/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->playbookDir);
    }

    /**
     * Le cas qui donne son lecteur au temps 3 du cycle du plan : un siège CPU par défaut, un deck
     * dont le dériveur a écrit le playbook.
     *
     * Le slug n'est pas recopié à la main : c'est celui que
     * {@see RiftboundDeckListParser::deckSlugFromName()} produit, le même que le résolveur emploie.
     */
    public function test_a_default_cpu_seat_serves_the_slug_and_the_version_of_its_playbook(): void
    {
        $this->writePlaybook('zed_lex_1', 'fingerprint-du-jour');

        $served = $this->view()->of($this->seat(RiftboundSeatPolicyResolver::DEFAULT, 'Zed Lex 1'));

        self::assertSame(
            ['plan' => ['slug' => 'zed_lex_1', 'version' => 'fingerprint-du-jour']],
            $served,
            'deux chaînes servies — le tiroir les compare, il n’en dérive aucune',
        );
    }

    /**
     * Un siège **humain** n'a pas de plan, et la question ne se pose pas.
     *
     * C'est la première des trois absences, et la plus facile à écrire de travers : un humain a un
     * deck, qui peut parfaitement porter un playbook. Ce n'est pas le fichier qui décide, c'est
     * **qui décide** — le lire ici afficherait, dans le tiroir d'un joueur, la dérive d'un plan que
     * personne n'a suivi.
     */
    public function test_a_human_seat_has_no_plan_even_when_its_deck_declares_one(): void
    {
        $this->writePlaybook('zed_lex_1', 'fingerprint-du-jour');

        $seat = (new GameSessionSeat())
            ->setPosition(0)
            ->setController(SeatController::Human)
            ->setDeck((new Deck())->setName('Zed Lex 1'));

        self::assertSame([], $this->view()->of($seat));
    }

    /**
     * Un `behaviour` **nommé** est un ordre, pas un plan.
     *
     * `keep` et `unplayable_first_turn` sont les profils de mesure (`.agent/database.md`) : on a dit
     * à ce siège quoi faire, donc aucun playbook n'est en jeu — même si le fichier existe.
     */
    public function test_a_named_behaviour_has_no_plan(): void
    {
        $this->writePlaybook('zed_lex_1', 'fingerprint-du-jour');

        self::assertSame([], $this->view()->of($this->seat('unplayable_first_turn', 'Zed Lex 1')));
    }

    /**
     * Un deck **sans** playbook : 10 listes du corpus sur 36 n'ont aucune chaîne, et le dériveur
     * refuse de leur écrire un plan. L'absence est l'aveu, et elle se sert comme tel.
     */
    public function test_a_deck_without_a_playbook_has_no_plan(): void
    {
        self::assertSame([], $this->view()->of($this->seat(RiftboundSeatPolicyResolver::DEFAULT, 'Zed Lex 1')));
    }

    /** Un siège CPU dont la liste a été supprimée depuis n'a plus rien à lire. */
    public function test_a_seat_without_a_deck_has_no_plan(): void
    {
        $seat = (new GameSessionSeat())->setPosition(1)->setController(SeatController::Cpu)
            ->setBehaviour(RiftboundSeatPolicyResolver::DEFAULT);

        self::assertSame([], $this->view()->of($seat));
    }

    /** Une partie de `{jeu}:game:init` peut n'avoir aucun siège à cette position. */
    public function test_no_seat_at_all_is_no_plan(): void
    {
        self::assertSame([], $this->view()->of(null));
    }

    /**
     * Un playbook antérieur à la task-15 n'a pas d'empreinte, et sa `version` vaut `null` — servie
     * telle quelle.
     *
     * La clef `plan` reste **posée** : ce siège suit bel et bien un plan nommé, et c'est sa version
     * qu'on ignore. Le tiroir range alors la comparaison sous `Drift.Unknown` (`journal.js`) plutôt
     * que d'affirmer un écart — rien n'a dérivé, et personne ne sait de quoi.
     */
    public function test_a_playbook_without_a_fingerprint_serves_a_null_version(): void
    {
        $this->writePlaybook('zed_lex_1', null);

        self::assertSame(
            ['plan' => ['slug' => 'zed_lex_1', 'version' => null]],
            $this->view()->of($this->seat(RiftboundSeatPolicyResolver::DEFAULT, 'Zed Lex 1')),
        );
    }

    private function view(): RiftboundSeatPlanView
    {
        return new RiftboundSeatPlanView(
            new DeckPlaybookLoader($this->playbookDir),
            new RiftboundDeckListParser(),
        );
    }

    private function seat(string $behaviour, string $deckName): GameSessionSeat
    {
        return (new GameSessionSeat())
            ->setPosition(0)
            ->setController(SeatController::Cpu)
            ->setBehaviour($behaviour)
            ->setDeck((new Deck())->setName($deckName));
    }

    private function writePlaybook(string $slug, ?string $fingerprint): void
    {
        $data = [
            'deck' => $slug,
            'formatVersion' => 1,
            'archetype' => ['tempo'],
            'entries' => [['name' => 'default', 'criterion' => 'chain_distance:event:move_completed:d0']],
        ];

        if ($fingerprint !== null) {
            $data['derivedFrom'] = ['contentFingerprint' => $fingerprint];
        }

        file_put_contents(
            $this->playbookDir.'/'.$slug.'.playbook.json',
            json_encode($data, \JSON_THROW_ON_ERROR),
        );
    }
}
