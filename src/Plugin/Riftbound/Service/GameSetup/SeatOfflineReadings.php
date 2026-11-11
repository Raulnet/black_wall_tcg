<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexReader;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\Playbook\DeckIndexCompiler;
use App\Plugin\Riftbound\Service\Playbook\DeckIndexWriter;

/**
 * **Les trois lectures précalculées d'un siège** (task E3/3.2, ⚖️ E3-6) — ce que {@see PlayGameContextFactory} porte
 * au contexte (`PlayGameContext#precalcule`, 1.4) : le Playbook v2 du deck, l'index du deck **au niveau des cases du
 * siège**, et la classification de l'index général. Toutes trois **lues**, jamais l'AST : rien ici n'ouvre un
 * artefact CardAst, et `InteractionIndex` est le lecteur de `InteractionIndex.json`, construit une fois par le
 * conteneur — la section `classification` qu'il rend est celle qu'il a déjà décodée.
 *
 * <a id="niveau"></a>
 * ## L'index au niveau des cases du siège
 *
 * Cases égales à celles du niveau 1 ({@see DeckIndexCompiler::levelOne()}) : l'index est **le fichier suivi**
 * (`Resources/Decks/{slug}.index.json`), lu par {@see DeckIndexReader::readFresh()} contre l'empreinte du Playbook et
 * la version de la classification — un index périmé est refusé (`InvalidDeckIndex`), jamais servi. Toute autre case
 * cochée ou décochée : l'index est **recompilé en mémoire** par {@see DeckIndexCompiler::compile()} sous ces cases, et
 * **jamais écrit** (`DeckIndexCompiler#niveau-1`). Aucun cache entre deux appels : la recompilation coûte une lecture
 * de la liste en base et une compilation d'usages, mesurée à la 3.2 (`#mesures-3-2` de la fiche).
 *
 * <a id="absent"></a>
 * ## Absentes, et dites
 *
 * - pas de Playbook, ou un Playbook en format 1 : ni Playbook ni index (`DeckIndexCompiler#refus` : jamais un index
 *   sans Playbook) ;
 * - pas d'index général, ou un index 1.2 sans section `classification` : ni classification ni index (l'index d'un deck
 *   se date par la version de la classification) ;
 * - un Playbook v2 et une classification, mais aucun fichier suivi au niveau 1 : pas d'index.
 *
 * Une lecture absente est `null` ; le contexte la tient pour absente (`hasDeckIndex()` faux) et la refuse en la
 * nommant (`OfflineReadingAbsent`). Une partie sans ces lectures joue : la chaîne rendra `unavailable`.
 */
final readonly class SeatOfflineReadings
{
    public function __construct(
        private RiftboundDeckListParser $names,
        private DeckPlaybookLoader $playbooks,
        private InteractionIndex $index,
        private DeckIndexReader $reader,
        private DeckIndexCompiler $compiler,
        private DeckIndexWriter $files,
    ) {
    }

    /**
     * @return array{playbook: ?DeckPlaybook, deckIndex: ?DeckIndex, classification: ?ClassificationSection}
     */
    public function of(Deck $deck, InformationBoxes $boxes): array
    {
        $slug = $this->names->deckSlugFromName((string) $deck->getName());
        $playbook = $this->playbooks->load($slug);
        $playbook = null !== $playbook && DeckPlaybook::FORMAT_V2 === $playbook->formatVersion ? $playbook : null;
        $section = $this->index->classification();
        $classification = null === $section->version ? null : $section;

        return [
            'playbook' => $playbook,
            'deckIndex' => null === $playbook || null === $classification
                ? null
                : $this->deckIndex($slug, $playbook, $classification, $boxes),
            'classification' => $classification,
        ];
    }

    /** `#niveau` — le fichier suivi au niveau 1, la recompilation en mémoire sous toute autre case. */
    private function deckIndex(
        string $slug,
        DeckPlaybook $playbook,
        ClassificationSection $classification,
        InformationBoxes $boxes,
    ): ?DeckIndex {
        if ($boxes->ids() !== DeckIndexCompiler::levelOne()->ids()) {
            return $this->compiler->compile($slug, $boxes);
        }
        $path = $this->files->pathFor($slug);
        if (!is_file($path) || null === $playbook->version || null === $classification->version) {
            return null;
        }

        return $this->reader->readFresh($path, $playbook->version, $classification->version);
    }
}
