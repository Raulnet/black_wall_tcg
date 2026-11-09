<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Evaluation\TermStatus;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Ast\Index\CardCosts;
use App\Plugin\Riftbound\Ast\Index\CardTypes;
use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\ChainYield;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use App\Plugin\Riftbound\Ast\Index\ReplayChain;
use App\Plugin\Riftbound\Ast\Index\ReplayRoute;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlan;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Kpi\RiftboundComboKpi;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckInteractions;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\Playbook\ChainSelectionNotNamedException;
use App\Plugin\Riftbound\Service\Playbook\DeckValueAvowals;
use App\Plugin\Riftbound\Service\Playbook\RiftboundChainCandidates;
use App\Plugin\Riftbound\Service\Playbook\RiftboundPlaybookDeriver;
use App\Plugin\Riftbound\Service\Playbook\RiftboundPlaybookV2Guard;
use App\Plugin\Riftbound\Service\Playbook\RiftboundPlaybookWriter;
use PHPUnit\Framework\TestCase;

/**
 * Le dériveur de playbook : **ce qu'il écrit, et surtout ce qu'il refuse d'écrire.**
 *
 * <a id="refus"></a>
 * **Le refus est le sujet, pas le cas de bord.** Vingt-six des trente-quatre decks du corpus
 * portent plusieurs chaînes, donc « choisir laquelle » est le chemin réel — et c'est précisément la
 * décision qui doit se mesurer plutôt que se prendre. Un dériveur qui trancherait en attendant
 * écrirait un plan que personne n'a choisi, suivi dans git, que la confrontation mesurerait comme
 * s'il voulait dire quelque chose.
 *
 * <a id="tracabilite"></a>
 * **La traçabilité est vérifiée sur la STRUCTURE, jamais sur un exemple.** Le test ne compare pas
 * le fichier à un modèle attendu : il énumère les chemins de valeur que le payload porte
 * réellement et exige que **chacun** soit cité dans `derivedFrom.values`. Un champ ajouté demain
 * sans sa mesure fait rougir ce test sans que personne ait à y penser — c'est la différence
 * contractuelle entre une hypothèse et un verdict, tenue par une forme et pas par une promesse.
 */
final class RiftboundPlaybookDeriverTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge';

    /**
     * Le payload que le dériveur rendait à `a1f57370`, avant la v2 (task E2/3.3), sur le deck et la
     * chaîne de {@see self::v2()} : la preuve que la v2 n'a retiré que `against`.
     */
    private const V1_FROZEN = __DIR__ . '/../../Fixtures/Playbooks/deriver_v1_frozen.json';

    /** Les clefs que la v2 ajoute à `derivedFrom.values` : `plays`, puis les sept données du deck. */
    private const V2_VALUES = ['plays', ...DeckValues::KEYS];

    private string $dir = '';

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/playbook-derive-' . bin2hex(random_bytes(6));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /** Une seule chaîne : le plan se dérive, et il nomme cette chaîne-là. */
    public function test_a_deck_with_one_chain_yields_that_chain_as_its_plan(): void
    {
        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());

        self::assertIsArray($payload);
        self::assertSame(['event:move'], $payload['entries'][0]['chains']);
        self::assertSame('chain_distance:event:move:d0', $payload['entries'][0]['criterion']);
    }

    /**
     * Plusieurs chaînes : la sélection est une **mesure** (⚖️ n°1) — plafond de l'étape 12, puis
     * assemblage du KPI 6 en départage.
     *
     * Ce test éprouve le départage : sans artefact CardAst, tous les plafonds valent 0, donc c'est
     * l'assemblage qui tranche — et il désigne la chaîne dont les deux bouts sont les plus
     * nombreux, ici celle qui a trois exemplaires de chaque côté.
     */
    public function test_several_chains_are_separated_by_a_measure(): void
    {
        $payload = $this->deriver([
            // Deux bouts à 3 exemplaires — l'assemblage le plus probable.
            'event:move' => ['provides' => ['p1'], 'requires' => ['c1']],
            // Un bout à 1 exemplaire — le même plafond, un assemblage plus faible.
            'event:kill' => ['provides' => ['p2'], 'requires' => ['rare']],
        ])->derive($this->deck());

        self::assertIsArray($payload);
        self::assertSame(['event:move'], $payload['entries'][0]['chains']);

        $cited = $payload['derivedFrom']['values']['entries[0].chains[0]'];
        self::assertSame(2, $cited['contestedBy'], 'la provenance dit contre combien elle a gagné');
        self::assertTrue($cited['tieBrokenByAssembly'], 'et que c\'est l\'assemblage qui a tranché');
    }

    /**
     * Une égalité sur les **deux** mesures reste un refus.
     *
     * Départager par l'ordre des clefs nommerait un plan que rien n'a mesuré, ce que tout le
     * dériveur existe pour empêcher. Aucun deck du corpus n'y tombe — ce test est le seul endroit
     * où le cas existe, et c'est pour ça qu'il vaut d'être construit.
     */
    public function test_a_tie_on_both_measures_is_refused(): void
    {
        $deriver = $this->deriver([
            'event:move' => ['provides' => ['p1'], 'requires' => ['c1']],
            'event:kill' => ['provides' => ['p2'], 'requires' => ['c2']],
        ]);

        try {
            $deriver->derive($this->deck());
            self::fail('deux chaînes que rien ne départage doivent être refusées');
        } catch (ChainSelectionNotNamedException $refusal) {
            self::assertCount(2, $refusal->candidates);
            self::assertStringContainsString('event:move', $refusal->getMessage());
            self::assertStringContainsString('event:kill', $refusal->getMessage());
        }
    }

    /**
     * **Une chaîne est un appariement `trigger_enabling`**, et rien d'autre (⚖️ n°1).
     *
     * `zone:` et `resource:` sont `cost_enabling` : deux cartes qui touchent la même zone, ce qui
     * est un fait réel mais pas un plan. Sans ce bornage, `zone:self:hand` gagnait la sélection sur
     * plusieurs decks du corpus parce que ses deux bouts sont nombreux — le critère le plus large
     * l'emportait sur le plus caractéristique.
     */
    public function test_a_cost_enabling_pairing_is_not_a_chain(): void
    {
        $deriver = $this->deriver(['zone:self:hand' => ['provides' => ['p1'], 'requires' => ['c1']]]);

        self::assertNull($deriver->derive($this->deck()), 'un appariement de coût n\'est pas une chaîne');
    }

    /** Aucune chaîne : rien à dériver, et rien n'est écrit — un plan vide se lirait comme un plan. */
    public function test_a_deck_with_no_chain_yields_no_playbook(): void
    {
        self::assertNull($this->deriver([])->derive($this->deck()));
    }

    /**
     * Une chaîne dont une extrémité n'est **jamais tirable** ne peut pas fonder un plan.
     *
     * Le critère la chercherait en main à chaque fois sans jamais l'y trouver, donc la politique du
     * plan mulliganerait toutes les mains jusqu'à la limite. Ici le consommateur n'est qu'au
     * Champion Zone : le KPI le tient pour toujours disponible, la main ne le voit jamais.
     */
    public function test_a_chain_no_hand_can_reach_is_not_a_plan(): void
    {
        $deriver = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['champ']]]);

        self::assertNull($deriver->derive($this->deck()), 'une extrémité hors main ne fonde aucun plan');
    }

    /**
     * **Chaque valeur du fichier cite sa mesure** — vérifié en énumérant les chemins que le payload
     * porte, pas en le comparant à un modèle.
     */
    public function test_every_value_of_the_playbook_names_the_measure_it_rests_on(): void
    {
        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());

        self::assertIsArray($payload);
        $cited = array_keys($payload['derivedFrom']['values']);

        $paths = self::valuePathsOf($payload);
        self::assertNotSame([], $paths, 'un payload sans chemin de valeur ne prouverait rien');

        foreach ($paths as $path) {
            self::assertContains(
                $path,
                $cited,
                sprintf('la valeur "%s" n\'est adossée à aucune mesure — une hypothèse cite ce qui la fonde', $path),
            );
        }
    }

    /** L'aveu est écrit, et le loader le relit comme une **absence** de plan, jamais comme un plan. */
    public function test_the_archetype_is_an_aveu_the_loader_reads_as_no_plan(): void
    {
        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());

        self::assertIsArray($payload);
        self::assertSame(DeckPlan::UNDERIVED, $payload['archetype']);

        $this->writer()->write('a_deck', $payload, '2026-08-15');
        $playbook = (new DeckPlaybookLoader($this->dir))->load('a_deck');

        self::assertNotNull($playbook);
        self::assertNull($playbook->plan, 'un aveu ne doit pas pouvoir se comparer à un archétype réel');
        self::assertSame('chain_distance:event:move:d0', $playbook->entries[0]->criterion);
    }

    /**
     * **Deux passages, aucun diff** — la propriété qui rend le suivi git utile.
     *
     * Le second passage se fait un jour plus tard exprès : c'est le cas qu'une horloge posée à
     * chaque exécution casserait, et il serait invisible en relançant dans la même seconde.
     */
    public function test_deriving_twice_changes_nothing_even_on_another_day(): void
    {
        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());
        self::assertIsArray($payload);

        $writer = $this->writer();
        self::assertTrue($writer->write('a_deck', $payload, '2026-08-15'), 'le premier passage écrit');
        $first = (string) file_get_contents($writer->pathFor('a_deck'));

        self::assertFalse($writer->write('a_deck', $payload, '2026-09-30'), 'le second ne réécrit rien');
        self::assertSame($first, (string) file_get_contents($writer->pathFor('a_deck')));
        self::assertStringContainsString('"derivedAt": "2026-08-15"', $first, 'la date data le CONTENU');
    }

    /**
     * **L'empreinte identifie la dérivation, pas le passage** — task-15.
     *
     * Deux passages sur la même étude rendent la même empreinte, ce qui est ce qui permet à
     * l'idempotence de survivre à son introduction : une empreinte qui couvrirait la date ou
     * elle-même changerait à chaque écriture, et le fichier suivi bougerait pour rien.
     */
    public function test_the_content_fingerprint_is_stable_across_runs(): void
    {
        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());
        self::assertIsArray($payload);

        $writer = $this->writer();
        $writer->write('a_deck', $payload, '2026-08-15');
        $fingerprint = $this->fingerprintOf($writer->pathFor('a_deck'));

        self::assertMatchesRegularExpression('/^sha256:[0-9a-f]{64}$/', $fingerprint);

        self::assertFalse($writer->write('a_deck', $payload, '2026-09-30'), 'le second passage ne réécrit rien');
        self::assertSame($fingerprint, $this->fingerprintOf($writer->pathFor('a_deck')));
    }

    /**
     * **Et elle bouge quand la dérivation bouge**, ce qui est la moitié qui rend la première utile.
     *
     * C'est précisément ce que `list.fingerprint` ne sait PAS faire : la liste est la même des deux
     * côtés ici — seule l'étude a changé d'avis — et c'est le cas réel du bornage du ⚖️ n°1, qui a
     * déplacé quatre plans sous des listes inchangées.
     */
    public function test_the_content_fingerprint_moves_when_the_derivation_does(): void
    {
        $writer = $this->writer();

        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());
        self::assertIsArray($payload);
        $writer->write('a_deck', $payload, '2026-08-15');
        $before = $this->fingerprintOf($writer->pathFor('a_deck'));

        $other = $this->deriver(['event:kill' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());
        self::assertIsArray($other);
        $writer->write('a_deck', $other, '2026-09-30');
        $after = $this->fingerprintOf($writer->pathFor('a_deck'));

        self::assertNotSame($before, $after, 'une autre dérivation est une autre version du plan');
        self::assertSame(
            $payload['derivedFrom']['list']['fingerprint'],
            $other['derivedFrom']['list']['fingerprint'],
            'la LISTE, elle, n\'a pas bougé — c\'est pourquoi son empreinte ne suffisait pas',
        );
    }

    private function fingerprintOf(string $path): string
    {
        /** @var array{derivedFrom: array{contentFingerprint: string}} $decoded */
        $decoded = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);

        return $decoded['derivedFrom']['contentFingerprint'];
    }

    /** Un contenu qui change renouvelle la date : le fichier ne bouge que quand l'étude bouge. */
    public function test_a_changed_derivation_renews_the_date(): void
    {
        $writer = $this->writer();
        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());
        self::assertIsArray($payload);
        $writer->write('a_deck', $payload, '2026-08-15');

        $other = $this->deriver(['event:kill' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());
        self::assertIsArray($other);
        self::assertTrue($writer->write('a_deck', $other, '2026-09-30'));
        self::assertStringContainsString(
            '"derivedAt": "2026-09-30"',
            (string) file_get_contents($writer->pathFor('a_deck')),
        );
    }

    /**
     * Les chemins de **valeur** du payload — ce dont la provenance doit rendre compte.
     *
     * `derivedFrom` en est exclu : c'est la provenance elle-même, et exiger qu'elle se cite
     * produirait une récursion sans rien garder. Les champs de forme (`formatVersion`, `deck`) le
     * sont aussi : ils identifient le fichier, ils n'affirment rien sur le deck.
     *
     * @param array<string, mixed> $payload
     *
     * @return list<string>
     */
    private static function valuePathsOf(array $payload): array
    {
        $paths = ['archetype'];
        foreach ($payload['entries'] as $index => $entry) {
            foreach (array_keys($entry) as $field) {
                $paths[] = $field === 'chains'
                    ? sprintf('entries[%d].chains[0]', $index)
                    : sprintf('entries[%d].%s', $index, $field);
            }
        }

        return $paths;
    }

    /**
     * **Une chaîne démontrée inerte ne fonde aucun plan, même seule** (⚖️ n°1 amendé, Raulnet
     * 2026-08-16) — et ce test aurait rougi la veille : le dériveur écrivait alors un playbook
     * nommant cette chaîne-là.
     *
     * Les deux cartes sont **réelles** et leur lien est celui que `ChainLinkTest` démontre :
     * `Fizz, Trickster` rejoue un **sort** depuis la corbeille, `Tideturner` est une **unité** qui
     * n'écoute que sa propre entrée (383.4.a). Aucun rejeu de sort ne joue une unité, donc les
     * deux cartes partagent un événement sans jamais se déclencher. Un montage synthétique
     * prouverait seulement que le code fait ce qu'il fait ; le grief est un fait du corpus.
     */
    public function test_a_chain_demonstrated_inert_yields_no_playbook(): void
    {
        $deriver = $this->deriver(
            ['event:card_played' => ['provides' => ['sfd-140-221'], 'requires' => ['ogn-199-298']]],
            self::KNOWLEDGE . '/CardAst',
        );

        self::assertNull(
            $deriver->derive($this->realDeck()),
            'une chaîne dont la mesure démontre qu\'elle ne se déclenche jamais ne peut pas être un plan',
        );
    }

    /**
     * Et elle perd **malgré un plafond supérieur** — c'est la moitié qui dit que le motif écarte
     * avant que la sélection ne classe.
     *
     * La rivale ici est délibérément muette : ses deux cartes n'ont aucun artefact, donc son
     * plafond vaut 0 et **aucun couple n'a pu être confronté**. Elle reste éligible pour cette
     * raison précise — un résumé `nominal` sans couple est une absence de mesure et non une
     * démonstration ({@see ChainCandidate::linkIsDemonstratedInert()}) —, là où la chaîne réelle,
     * elle, est démontrée inerte sur son unique couple.
     */
    public function test_an_inert_chain_loses_to_a_rival_it_dominated_on_the_ceiling(): void
    {
        $payload = $this->deriver([
            // Plafond 1 (Fizz rejoue une carte, 420.4) — la plus haute des deux, et inerte.
            'event:card_played' => ['provides' => ['sfd-140-221'], 'requires' => ['ogn-199-298']],
            // Plafond 0, aucun artefact, donc rien de confronté.
            'event:move_completed' => ['provides' => ['p1'], 'requires' => ['c1']],
        ], self::KNOWLEDGE . '/CardAst')->derive($this->realDeck());

        self::assertIsArray($payload);
        self::assertSame(['event:move_completed'], $payload['entries'][0]['chains']);
        self::assertSame(
            1,
            $payload['derivedFrom']['values']['entries[0].chains[0]']['contestedBy'],
            'la chaîne inerte n\'est plus une candidate du tout — elle ne dispute plus la sélection',
        );
    }

    /**
     * @param array<string, array{provides: list<string>, requires: list<string>}> $chains
     * @param string|null                                                          $cardAstDir les
     *        artefacts à confronter, ou `null` pour n'en avoir aucun — le cas de la plupart des
     *        tests ci-dessus, où le plafond vaut 0 et où rien n'entre dans les valeurs éprouvées
     */
    private function deriver(array $chains, ?string $cardAstDir = null): RiftboundPlaybookDeriver
    {
        $provides = $requires = [];
        foreach ($chains as $key => $ends) {
            $provides[$key] = $ends['provides'];
            $requires[$key] = $ends['requires'];
        }

        file_put_contents(
            $this->dir . '/index.json',
            json_encode(['provides' => $provides, 'requires' => $requires], \JSON_THROW_ON_ERROR),
        );

        return new RiftboundPlaybookDeriver(
            new RiftboundChainCandidates(
                new RiftboundDeckCompositionBuilder(),
                new RiftboundDeckInteractions(
                    new InteractionIndex($this->dir . '/index.json'),
                    new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'), new NodeEffect()),
                    new ChainYield(),
                    // Sans dossier d'artefacts : le plafond vaut 0 et le rendement est vide, ce
                    // qui n'entre dans aucune des valeurs éprouvées par la plupart des tests.
                    new RiftboundCardAstReader($cardAstDir ?? $this->dir),
                    new ChainLink(new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'), new NodeEffect()), new CardTypes(self::KNOWLEDGE . '/../Cards/cards.normalized.json')),
                    new ReplayChain(new ReplayRoute(new NodeEffect()), new CardTypes(self::KNOWLEDGE . '/../Cards/cards.normalized.json'), new CardCosts(self::KNOWLEDGE . '/../Cards/cards.normalized.json'), new ChainYield()),
                ),
                new RiftboundComboKpi(
                    new Hypergeometric(),
                    new RiftboundRecursionProfiler(new RiftboundCardAstReader($this->dir)),
                ),
            ),
            new RiftboundDeckListParser(),
        );
    }

    private function writer(): RiftboundPlaybookWriter
    {
        return new RiftboundPlaybookWriter($this->dir);
    }

    /**
     * Le deck des deux tests à artefacts : les **vraies** cartes du grief de 14.1, plus une paire
     * muette qui sert de rivale.
     *
     * Les artefacts sont générés et gitignorés, donc leur absence est un état légitime d'un clone
     * frais : le test se saute plutôt que d'échouer, comme les deux autres lecteurs d'artefacts du
     * dépôt.
     */
    private function realDeck(): Deck
    {
        if ((glob(self::KNOWLEDGE . '/CardAst/*.json') ?: []) === []) {
            self::markTestSkipped('No generated CardAst artifacts - run `riftbound:ast:generate` first.');
        }

        return $this->deckOf([
            ['sfd-140-221', RiftboundDeckListParser::SECTIONS['maindeck'], 3],
            ['ogn-199-298', RiftboundDeckListParser::SECTIONS['maindeck'], 3],
            ['p1', RiftboundDeckListParser::SECTIONS['maindeck'], 3],
            ['c1', RiftboundDeckListParser::SECTIONS['maindeck'], 3],
        ]);
    }

    /**
     * Un deck à trois cartes tirables et un Chosen Champion — de quoi porter une chaîne dont les
     * deux bouts se piochent, et une dont un bout ne se pioche jamais.
     */
    private function deck(): Deck
    {
        return $this->deckOf([
            ['p1', RiftboundDeckListParser::SECTIONS['maindeck'], 3],
            ['p2', RiftboundDeckListParser::SECTIONS['maindeck'], 3],
            ['c1', RiftboundDeckListParser::SECTIONS['maindeck'], 3],
            ['c2', RiftboundDeckListParser::SECTIONS['maindeck'], 3],
            // Un seul exemplaire : de quoi rendre un assemblage franchement plus faible sans
            // rendre la chaîne inatteignable, qui est un autre cas.
            ['rare', RiftboundDeckListParser::SECTIONS['maindeck'], 1],
            ['champ', RiftboundDeckListParser::SECTIONS['champion'], 1],
        ]);
    }

    /**
     * @param list<array{0: string, 1: string, 2: int}> $lines identifiant corpus, section, copies
     */
    private function deckOf(array $lines): Deck
    {
        $deck = (new Deck())->setName('A Deck');
        foreach ($lines as [$originId, $section, $quantity]) {
            $card = new CardRiftbound();
            $card->setOriginId($originId)->setName($originId);
            $deck->addDeckCard(
                (new DeckCard())->setCard($card)->setSection($section)->setQuantity($quantity),
            );
        }

        return $deck;
    }

    /**
     * **La forme v2** (task E2/3.3, ⚖️ E2-7) : les clefs du schéma dans son ordre, aucun Play, les sept
     * données du deck `null`, aucune entrée qui porte `against` — et le garde de l'écrivain l'accepte.
     */
    public function test_the_payload_is_a_v2_with_no_play_and_seven_null_deck_values(): void
    {
        $payload = $this->v2();

        self::assertSame(
            ['formatVersion', 'deck', 'archetype', 'entries', 'plays', 'deckValues', 'derivedFrom'],
            array_keys($payload),
        );
        self::assertSame(2, $payload['formatVersion']);
        self::assertSame([], $payload['plays']);
        self::assertSame(array_fill_keys(DeckValues::KEYS, null), $payload['deckValues']);
        foreach ($payload['entries'] as $entry) {
            self::assertArrayNotHasKey('against', $entry);
        }
        self::assertArrayNotHasKey('entries[0].against', $payload['derivedFrom']['values']);

        (new RiftboundPlaybookV2Guard())->assertWritable('a_deck', $payload);
    }

    /**
     * **Chaque donnée a SON aveu** : `measure: none`, une phrase non vide, et huit phrases distinctes —
     * un texte recopié sept fois ne dirait à personne ce qui fonderait la valeur.
     */
    public function test_plays_and_each_deck_value_carry_their_own_avowal(): void
    {
        $values = $this->v2()['derivedFrom']['values'];

        $derivations = [];
        foreach (self::V2_VALUES as $key) {
            self::assertArrayHasKey($key, $values);
            self::assertSame(['measure', 'derivation'], array_keys($values[$key]), $key);
            self::assertSame('none', $values[$key]['measure'], $key);
            self::assertIsString($values[$key]['derivation']);
            self::assertNotSame('', trim($values[$key]['derivation']), $key);
            $derivations[$key] = $values[$key]['derivation'];
        }

        self::assertCount(8, array_unique($derivations), 'huit aveux, huit phrases distinctes');
        self::assertStringContainsString('aucun Play n\'est dérivé en E2', $derivations['plays']);
        self::assertStringContainsString('08-6-2 §8', $derivations['costPriority']);
        self::assertStringContainsString('07-5-1 §8', $derivations['theta']);
        self::assertStringContainsString('06-4-3 §10', $derivations['epsilon']);
        self::assertStringContainsString('aveu archetype', $derivations['planPrior']);
        self::assertSame(DeckValueAvowals::PLAYS, $derivations['plays']);
    }

    /**
     * **Les champs v1 n'ont pas bougé d'un octet**, `against` en moins : le payload d'aujourd'hui,
     * privé de ce que la v2 ajoute, égale celui de `a1f57370` privé de `against`.
     */
    public function test_the_v1_fields_are_those_derived_before_the_v2(): void
    {
        $v1 = self::frozenV1();
        self::assertSame(1, $v1['formatVersion']);
        unset($v1['formatVersion'], $v1['derivedFrom']['values']['entries[0].against']);
        foreach (array_keys($v1['entries']) as $index) {
            unset($v1['entries'][$index]['against']);
        }

        $v2 = $this->v2();
        unset($v2['formatVersion'], $v2['plays'], $v2['deckValues']);
        foreach (self::V2_VALUES as $key) {
            unset($v2['derivedFrom']['values'][$key]);
        }

        self::assertSame($v1, $v2);
    }

    /**
     * **Ce que le dériveur écrit, le chargeur le relit en v2** — aucun Play, sept termes `unavailable`
     * `not_derived` — et ses entrées, son plan et son nom sont ceux de la v1 relue.
     */
    public function test_the_v2_written_then_loaded_reads_as_the_v1_plus_its_avowals(): void
    {
        $writer = $this->writer();
        $writer->write('a_deck', $this->v2(), '2026-11-09');
        $writer->write('a_deck_v1', self::frozenV1(), '2026-11-09');

        $loader = new DeckPlaybookLoader($this->dir);
        $v2 = $loader->load('a_deck');
        $old = $loader->load('a_deck_v1');
        self::assertInstanceOf(DeckPlaybook::class, $v2);
        self::assertInstanceOf(DeckPlaybook::class, $old);

        self::assertSame(DeckPlaybook::FORMAT_V2, $v2->formatVersion);
        self::assertSame(DeckPlaybook::FORMAT_V1, $old->formatVersion);
        self::assertSame([], $v2->plays);
        foreach ($v2->values->terms() as $term) {
            self::assertSame(TermStatus::Unavailable, $term->status);
            self::assertSame(DeckValues::NOT_DERIVED, $term->reason);
        }
        self::assertEquals($old->entries, $v2->entries);
        self::assertEquals($old->plan, $v2->plan);
        self::assertSame($old->deckName, $v2->deckName);
    }

    /** @return array<string, mixed> le payload v2 du deck de test, à la chaîne de `V1_FROZEN` */
    private function v2(): array
    {
        $payload = $this->deriver(['event:move' => ['provides' => ['p1'], 'requires' => ['c1']]])
            ->derive($this->deck());
        self::assertIsArray($payload);

        return $payload;
    }

    /** @return array<string, mixed> */
    private static function frozenV1(): array
    {
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode((string) file_get_contents(self::V1_FROZEN), true, 512, \JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
