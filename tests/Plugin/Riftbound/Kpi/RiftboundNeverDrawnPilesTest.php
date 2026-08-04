<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Kpi;

use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Kpi\RiftboundBoardKpi;
use App\Plugin\Riftbound\Kpi\RiftboundComboKpi;
use App\Plugin\Riftbound\Kpi\RiftboundDrawKpi;
use App\Plugin\Riftbound\Kpi\RiftboundPermissionKpi;
use App\Plugin\Riftbound\Kpi\RiftboundResourceKpi;
use App\Plugin\Riftbound\Kpi\RiftboundSupplyKpi;
use App\Plugin\Riftbound\Kpi\RiftboundUsageBound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardProfile;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckAnalyse;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundSideboardSubstitution;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundDomainIdentity;
use App\Plugin\Riftbound\Service\RiftboundDeckLegality;
use App\Repository\CardLegalityRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Une carte des piles qu'on ne pioche jamais — Champion Legend et Chosen Champion — ne peut
 * pas être **invisible** à toute l'analyse.
 *
 * C'est le garde de l'[étape 7](../../../../src/Plugin/Riftbound/document/deck-analyse/roadmap.md#etape-7),
 * et son existence tient à une répétition. Le même oubli s'est produit **cinq fois** en une
 * séance, à chaque fois dans un KPI différent :
 *
 * 1. le KPI 6 ne cherchait un payoff de synergie que dans le main deck — le Legend
 *    `Swift Scout` de `Teemo Turbo Tempo`, sur lequel tout le deck repose, était ignoré ;
 * 2. corrigé pour le Legend, il ratait encore le Chosen Champion — et le trou était masqué
 *    par une liste qui tenait la carte aux deux endroits ;
 * 3. le KPI 24 ne voyait pas les moteurs à jetons de ces deux piles ;
 * 4. le KPI 23 ne voyait pas le removal du Chosen Champion ;
 * 5. et un jeton dont le Might est inconnu comptait pour zéro sans que rien ne le dise.
 *
 * Aucun test ne pouvait attraper ça, parce qu'aucun ne posait la question. Celui-ci la pose.
 *
 * ## Observé, jamais déclaré
 *
 * Il n'existe **aucune table** ici disant quel KPI devrait lire quelle pile : une telle table
 * serait une seconde écriture du code, et elle dériverait. Le garde procède par **mutation** —
 * la même méthode que `RecordingHypergeometric` applique aux populations de tirage :
 *
 * 1. une carte porteuse d'une capacité est placée dans la pile ;
 * 2. le deck est analysé ;
 * 3. la carte est retirée, le deck réanalysé ;
 * 4. **au moins un payload doit avoir bougé.**
 *
 * Si rien ne bouge, la carte est invisible — et c'est exactement la forme qu'avaient les cinq
 * défauts ci-dessus.
 *
 * ## Ce que le garde ne dit pas
 *
 * Il ne dit pas **quel** KPI aurait dû bouger, ni de combien. Une carte peut légitimement ne
 * toucher qu'un seul champ, et vouloir en juger demanderait précisément la table que ce
 * fichier refuse d'écrire. Il ne dit pas non plus que la valeur est juste : c'est le travail
 * de `RiftboundDeckAnalyseTest`, dont chaque attendu est calculé à la main.
 *
 * Il répond à une question, et une seule : **est-ce que quelqu'un regarde ?**
 *
 * Les cartes porteuses sont découvertes en balayant les artefacts de fixture et en profilant
 * chacun — un 28ᵉ artefact ajouté demain est couvert dès que son fichier existe, sans que
 * personne ait à l'inscrire dans une liste. Même raisonnement que
 * `RiftboundDrawablePopulationTest` et `RiftboundRecursionProfilerTest`.
 */
final class RiftboundNeverDrawnPilesTest extends TestCase
{
    private const FIXTURES = '/tests/Plugin/Riftbound/Fixtures/CardAst';

    /** Les deux piles dont aucune carte n'est jamais tirée — 174.2 et 103.2.a.1. */
    private const NEVER_DRAWN = ['legend', 'champion'];

    private RiftboundDeckAnalyse $analyser;

    protected function setUp(): void
    {
        $hypergeometric = new Hypergeometric();
        $reader = new RiftboundCardAstReader($this->fixtureDirectory());
        $profiler = new RiftboundRecursionProfiler($reader);
        $legality = new RiftboundDeckLegality(
            new RiftboundDomainIdentity(),
            new CardLegalityResolver($this->createStub(CardLegalityRepository::class)),
        );

        $this->analyser = new RiftboundDeckAnalyse(
            new RiftboundDeckCompositionBuilder(),
            new RiftboundDrawKpi($hypergeometric),
            new RiftboundResourceKpi($hypergeometric, $profiler),
            new RiftboundComboKpi($hypergeometric, $profiler),
            new RiftboundUsageBound($profiler),
            new RiftboundBoardKpi($hypergeometric, $profiler),
            new RiftboundPermissionKpi($hypergeometric, $profiler, $reader, new RiftboundDomainIdentity()),
            new RiftboundSupplyKpi($profiler, $hypergeometric),
            new RiftboundSideboardSubstitution(),
            $legality,
        );
    }

    /**
     * @param list<string> $capabilities ce que le profil de la carte porte, pour le message
     */
    #[DataProvider('bearers')]
    public function test_a_card_of_a_never_drawn_pile_is_never_invisible(
        string $section,
        string $originId,
        array $capabilities,
    ): void {
        $with = $this->analyse($this->deck($section, $originId));
        $blank = $this->analyse($this->deck($section, null, $this->card('fixture-blank-000', 'Blank', 3, 1)));

        self::assertNotSame(
            $blank,
            $with,
            sprintf(
                'La carte %s en pile « %s » porte %s, et la retirer ne change aucun payload : '
                . 'aucun KPI ne lit cette pile pour cette capacité.',
                $originId,
                $section,
                implode(', ', $capabilities),
            ),
        );
    }

    /**
     * Le garde doit pouvoir échouer, sans quoi il ne prouve rien. Une carte **sans** capacité
     * détectable dans une pile jamais tirée ne laisse effectivement aucune trace, et c'est
     * l'exacte forme du défaut : le test ci-dessus ne vaut que parce que ce cas-ci existe.
     */
    public function test_the_guard_can_fail_on_a_card_carrying_nothing(): void
    {
        $first = $this->analyse($this->deck('legend', null, $this->card('fixture-blank-000', 'Blank', 3, 1)));
        $second = $this->analyse($this->deck('legend', null, $this->card('fixture-blank-001', 'Other', 3, 1)));

        self::assertSame(
            $first,
            $second,
            'Deux cartes muettes de même forme donnent le même payload : le garde ne réagit '
            . 'qu’à une capacité, jamais à la simple présence d’une carte.',
        );
    }

    public function test_the_sweep_found_bearers_in_both_piles(): void
    {
        $sections = array_values(array_unique(array_column(self::bearers(), 0)));
        $expected = self::NEVER_DRAWN;
        sort($sections);
        sort($expected);

        self::assertSame($expected, $sections, 'Un balayage qui ne couvre qu’une pile est vide de sens.');
    }

    /**
     * Chaque artefact de fixture portant une capacité, décliné sur les deux piles.
     *
     * @return list<array{0: string, 1: string, 2: list<string>}>
     */
    public static function bearers(): array
    {
        $reader = new RiftboundCardAstReader(self::directory());
        $profiler = new RiftboundRecursionProfiler($reader);

        $cases = [];
        foreach (glob(self::directory() . '/*.json') ?: [] as $file) {
            $originId = basename($file, '.json');
            $profile = $profiler->profile(
                (new CardRiftbound())->setOriginId($originId)->setName($originId),
            );

            $capabilities = self::capabilitiesOf($profile);
            if ($capabilities === []) {
                continue;
            }

            foreach (self::NEVER_DRAWN as $section) {
                $cases[] = [$section, $originId, $capabilities];
            }
        }

        return $cases;
    }

    /**
     * Ce que le profileur sait tirer d'une carte. La liste est celle des collections du
     * profil et non un choix : un profil qui gagnerait un champ demain élargirait ce garde
     * sans qu'on y touche.
     *
     * @return list<string>
     */
    private static function capabilitiesOf(RiftboundCardProfile $profile): array
    {
        $carried = [
            'tokens' => $profile->tokens !== [],
            'removal' => $profile->removal !== [],
            'draw' => $profile->unconditionalDraw > 0 || $profile->conditionalDraw,
            'resources' => $profile->resourceSources !== [],
            'points' => $profile->pointGains !== [],
            'recursion' => $profile->trashRecursions !== [] || $profile->trashPlays !== [],
            'keywords' => $profile->printedKeywords !== [],
            'counters' => $profile->counters > 0,
            'battlefields' => $profile->battlefieldTokens['added'] > 0 || $profile->battlefieldTokens['replaced'] > 0,
        ];

        return array_keys(array_filter($carried));
    }

    /**
     * Le payload comparable : les vingt-sept KPI plus la borne, **sans** l'instantané de
     * composition ni les paramètres. Les deux diffèrent forcément quand une carte change de
     * place, et les inclure ferait passer le garde au vert sans qu'aucun KPI n'ait rien lu.
     *
     * Seules les **valeurs numériques** sont comparées : un nom ou un identifiant de carte
     * change dès qu'on remplace la carte, et les garder ferait passer le garde au vert sans
     * qu'aucun KPI ait rien lu.
     *
     * @return array<string, float|null>
     */
    private function analyse(Deck $deck): array
    {
        $result = $this->analyser->analyse($deck);

        $payloads = get_object_vars($result);
        unset($payloads['cards'], $payloads['parameters']);

        $numbers = [];
        $this->flatten($payloads, '', $numbers);

        return $numbers;
    }

    /**
     * @param array<array-key, mixed>   $node
     * @param array<string, float|null> $numbers
     */
    private function flatten(array $node, string $prefix, array &$numbers): void
    {
        foreach ($node as $key => $value) {
            $path = $prefix . '.' . $key;
            if (\is_array($value)) {
                $this->flatten($value, $path, $numbers);
            } elseif (\is_int($value) || \is_float($value)) {
                $numbers[$path] = (float) $value;
            } elseif (\is_bool($value)) {
                $numbers[$path] = $value ? 1.0 : 0.0;
            }
        }
    }

    private function deck(string $section, ?string $originId, ?CardRiftbound $card = null): Deck
    {
        $deck = (new Deck())->setName('Piles')->setGame((new Game())->setSlug('riftbound'));
        $chaos = (new Domain())->setOriginId('chaos')->setName('Chaos');

        $filler = $this->card('fixture-filler-000', 'Filler', 1, 1);
        $filler->addDomain($chaos);
        $this->add($deck, 'main', 33, $filler);

        // Trois sorts, et ils ne sont pas décoratifs : un enabler de récursion **cible** un
        // type de carte (`Annie, Fiery` ne ramène que des sorts). Un main deck qui n'en
        // contient aucun rend l'enabler inerte, et le garde accusait alors la pile d'une
        // cécité qui n'était que la composition du deck de test. Le faux positif était donc
        // dans la fixture, pas dans le KPI — et il a fallu profiler les trois cartes pour le
        // voir plutôt que le supposer.
        $spell = $this->card('ogn-001-298', 'Firestorm', 2, null);
        $spell->addDomain($chaos);
        // Et son type imprimé, sans quoi le filtre de l'enabler (« ramène un **sort** ») ne
        // l'atteint pas : `RecursionProfiler::matches()` apparie un filtre à des
        // classifications, et une carte qui n'en porte aucune ne satisfait aucun filtre.
        $spell->addClassification(
            (new Classification())->setOriginId('spell')->setName('Spell')->setCategory(Classification::CATEGORY_CARD_TYPE),
        );
        $this->add($deck, 'main', 3, $spell);

        // Et du gear, pour la même raison : un enabler qui ne ramène que du gear reste inerte
        // dans un deck qui n'en tient pas, et le garde accuserait alors la pile à tort.
        $gear = $this->card('ogn-005-298', 'Ionian Blade', 2, null);
        $gear->addDomain($chaos);
        $gear->addClassification(
            (new Classification())->setOriginId('gear')->setName('Gear')->setCategory(Classification::CATEGORY_CARD_TYPE),
        );
        $this->add($deck, 'main', 3, $gear);

        $rune = $this->card('fixture-rune-000', 'Chaos Rune', null, null);
        $rune->addDomain($chaos);
        $this->add($deck, 'rune', 12, $rune);

        // La carte muette doit être **identique en tout sauf en capacité** : même coût, même
        // Might, même domaine. Sans ça, l'identité de domaine du KPI 22 bougerait toute seule
        // et le garde passerait au vert pour une raison qui n'a rien à voir avec la question
        // posée — c'est ce qui l'a rendu vide de sens à son premier jet.
        $bearer = $card ?? ($originId === null ? null : $this->card($originId, $originId, 3, 1));
        if ($bearer !== null) {
            $bearer->addDomain($chaos);
            $this->add($deck, $section, 1, $bearer);
        }

        return $deck;
    }

    private function card(string $originId, string $name, ?int $energy, ?int $might): CardRiftbound
    {
        $card = (new CardRiftbound())->setEnergy($energy)->setMight($might);
        $card->setOriginId($originId)->setName($name);

        return $card;
    }

    private function add(Deck $deck, string $section, int $quantity, CardRiftbound $card): void
    {
        $deck->addDeckCard(
            (new DeckCard())->setCard($card)->setQuantity($quantity)->setSection($section),
        );
    }

    private function fixtureDirectory(): string
    {
        return self::directory();
    }

    private static function directory(): string
    {
        return \dirname(__DIR__, 4) . self::FIXTURES;
    }
}
