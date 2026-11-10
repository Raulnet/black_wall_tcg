<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Index;

use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Exception\InvalidDeckIndex;
use App\Plugin\Riftbound\Exception\InvalidPlay;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CostDimension;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Reservation;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
use BackedEnum;
use Closure;
use InvalidArgumentException;
use JsonException;
use LogicException;

/**
 * **Le lecteur d'un index de deck, et sa fraîcheur** (task E2/2.9) — `Resources/Decks/{slug}.index.json`, au format de
 * `DeckIndex.schema.json` (task 1.13), lu en {@see DeckIndex} (task 1.14). Il vit dans `Game/Decision/Playbook/` parce
 * que c'est lui que la décision appellera (E3).
 *
 * <a id="lu-ou-refuse"></a>
 * **Ce qu'il refuse** : un JSON qui ne se lit pas, une racine qui n'est pas un objet, une clef que le schéma ne déclare
 * pas ou qu'il exige, un type faux, une valeur hors de son vocabulaire fermé (variable, opérateur, case, motif de
 * refus, dimension de réservation, rôle et statut d'un Play non servi — une variable DÉRIVÉE de E3 compte comme hors
 * vocabulaire : `DeckIndex.schema.json` 1 n'énumère que les observées, ADR 0171), `formatVersion` autre que
 * {@see DeckIndex::FORMAT_VERSION}, `deck` autre que le slug du nom de fichier, `versions.compiler` autre que
 * {@see self::COMPILER}, `versions.classification` que `ClassificationVersion::fromString()` ne lit pas, `compiledAt`
 * qui n'est pas une date — chacun en {@see InvalidDeckIndex} avec le chemin du fichier et le chemin dans le document
 * (`InvalidDeckIndex#refus-du-lecteur`). Ce que les objets refusent à la construction (les refus de la 1.14 et de la
 * 3.4) n'est pas re-vérifié : la construction lève, le lecteur situe le refus au nœud qu'il construisait et
 * l'enveloppe du fichier.
 *
 * <a id="ce-qu-il-ne-garde-pas"></a>
 * **Deux champs lus et non gardés**, parce que {@see DeckIndex} ne les porte pas (1.14) : `compiledAt` (sa forme est
 * validée, sa valeur n'est servie à personne) et `versions.compiler` (comparé à sa constante). **Le rôle d'un
 * Play n'est pas dans l'index** (`$defs.Usage` porte `play` et `version`, pas `role`) : la {@see PlayReference}
 * d'un usage lu porte {@see PlayRole::Unspecified}, l'aveu du vocabulaire, et le rôle se lit dans le Playbook.
 *
 * <a id="fraicheur"></a>
 * **La fraîcheur** ({@see self::readFresh()}) : la cascade de la note du 2026-10-22 §3 — un changement de l'AST
 * invalide la classification donc tous les index de deck, un changement du Playbook d'un deck seulement le sien. Un
 * index périmé est refusé (`stale_classification`, `stale_playbook`), jamais servi ; quand les deux ont bougé, la
 * classification est nommée d'abord et le message dit que le Playbook a bougé aussi.
 */
final class DeckIndexReader
{
    /** La commande qui écrit un index (⚖️ E2-9, task 4.3), la `const` de `versions.compiler` du schéma. */
    public const COMPILER = 'riftbound:deck-index:build';

    /** Le suffixe d'un fichier d'index : `{slug}.index.json`. */
    public const SUFFIX = '.index.json';

    /**
     * Chaque objet du format, par sa forme (`DeckIndexJsonNode::$shape`), et les clefs qu'il déclare. `*` est la clef
     * d'une carte (`patternProperties` de `cards`).
     */
    public const SHAPE = [
        '' => ['formatVersion', 'deck', 'versions', 'compiledAt', 'cards', 'refused', 'unclassified', 'unservable'],
        'versions' => ['playbook', 'classification', 'compiler'],
        'cards.*' => ['usages'],
        'cards.*.usages[]' => ['play', 'version', 'step', 'preconditions', 'reservation'],
        'cards.*.usages[].preconditions[]' => ['variable', 'operator', 'value', 'box'],
        'cards.*.usages[].reservation' => ['energy', 'power', 'cards', 'might'],
        'refused[]' => ['cardId', 'play', 'step', 'variable', 'box', 'reason'],
        'unservable[]' => ['id', 'version', 'role', 'status'],
    ];

    private const DATE_PATTERN = '/^(\d{4})-(\d{2})-(\d{2})$/';

    public function read(string $path): DeckIndex
    {
        try {
            return $this->build($this->decode($path), basename($path, self::SUFFIX));
        } catch (InvalidDeckIndex $refusal) {
            throw null === $refusal->indexFile ? InvalidDeckIndex::inFile($path, $refusal) : $refusal;
        }
    }

    /**
     * {@see self::read()}, puis la fraîcheur contre le Playbook du deck (son `derivedFrom.contentFingerprint`) et la
     * classification de l'index général (`InteractionIndex::classificationVersion()`).
     */
    public function readFresh(string $path, string $playbookVersion, ClassificationVersion $classification): DeckIndex
    {
        $index = $this->read($path);
        $version = $index->version;
        if (!$version->isStaleAgainst($playbookVersion, $classification)) {
            return $index;
        }
        $playbookMoved = $version->playbook !== $playbookVersion;
        if (!$version->classification->equals($classification)) {
            throw InvalidDeckIndex::staleClassification(
                $path,
                (string) $version->classification,
                (string) $classification,
                $playbookMoved ? [$version->playbook, $playbookVersion] : null,
            );
        }

        throw InvalidDeckIndex::stalePlaybook($path, $version->playbook, $playbookVersion);
    }

    /**
     * Chaque chemin de clef que le lecteur accepte, en forme (`cards.*.usages[].step`), trié : ce que le test d'accord
     * compare aux propriétés du schéma.
     *
     * @return list<string>
     */
    public static function acceptedPaths(): array
    {
        $paths = [];
        foreach (self::SHAPE as $object => $keys) {
            foreach ($keys as $key) {
                $paths[] = '' === $object ? $key : $object . '.' . $key;
            }
        }
        sort($paths);

        return $paths;
    }

    private function decode(string $path): DeckIndexJsonNode
    {
        $json = is_file($path) ? file_get_contents($path) : false;
        if (false === $json) {
            throw InvalidDeckIndex::invalidJson($path, 'the file cannot be read');
        }
        try {
            $root = DeckIndexJsonNode::root(json_decode($json, false, 512, \JSON_THROW_ON_ERROR));
        } catch (JsonException $error) {
            throw InvalidDeckIndex::invalidJson($path, $error->getMessage());
        }
        $version = $root->find('formatVersion') ?? throw InvalidDeckIndex::formatVersion('absent');
        try {
            $number = $version->int();
        } catch (InvalidDeckIndex) {
            throw InvalidDeckIndex::formatVersion('not an integer');
        }
        if (DeckIndex::FORMAT_VERSION !== $number) {
            throw InvalidDeckIndex::formatVersion((string) $number);
        }

        return $root;
    }

    private function build(DeckIndexJsonNode $root, string $fileSlug): DeckIndex
    {
        $this->open($root);
        $deckNode = $root->get('deck');
        $deck = self::slug($deckNode, 'deck slug');
        if ($deck !== $fileSlug) {
            throw InvalidDeckIndex::deckMismatch($deck, $fileSlug);
        }
        $version = $this->versions($root->get('versions'));
        self::date($root->get('compiledAt'));
        $cards = [];
        foreach ($root->get('cards')->entries() as $cardId => $entry) {
            $cards[self::at($entry, static fn (): string => DeckIndexGuard::cardId($cardId))] = $this->card($entry);
        }
        $refused = array_map($this->refusal(...), $root->get('refused')->items());
        $unclassified = array_map(self::cardId(...), $root->get('unclassified')->items());
        $unservable = array_map($this->unservable(...), $root->get('unservable')->items());
        $root->done();

        return self::at(
            $root,
            static fn (): DeckIndex => new DeckIndex($deck, $version, $cards, $refused, $unclassified, $unservable),
        );
    }

    private function open(DeckIndexJsonNode $node): void
    {
        $keys = self::SHAPE[$node->shape] ?? throw new LogicException(sprintf('No shape for "%s".', $node->shape));
        $node->open($keys);
    }

    private function versions(DeckIndexJsonNode $node): DeckIndexVersion
    {
        $this->open($node);
        $playbook = $node->get('playbook');
        $classificationNode = $node->get('classification');
        $classification = $classificationNode->string();
        try {
            $parsed = ClassificationVersion::fromString($classification);
        } catch (InvalidArgumentException $error) {
            throw InvalidDeckIndex::invalidClassification($classification, $error);
        }
        $compiler = $node->get('compiler')->string();
        if (self::COMPILER !== $compiler) {
            throw InvalidDeckIndex::compiler($compiler, self::COMPILER);
        }
        $node->done();
        $fingerprint = $playbook->string();

        return self::at($playbook, static fn (): DeckIndexVersion => new DeckIndexVersion($fingerprint, $parsed));
    }

    /** @return list<CardUsage> */
    private function card(DeckIndexJsonNode $node): array
    {
        $this->open($node);
        $usages = array_map($this->usage(...), $node->get('usages')->items());
        $node->done();

        return $usages;
    }

    private function usage(DeckIndexJsonNode $node): CardUsage
    {
        $this->open($node);
        $play = self::slug($node->get('play'), 'play id');
        $version = self::atLeast($node->get('version'), 1);
        $step = self::slug($node->get('step'), 'step id');
        $preconditions = array_map($this->precondition(...), $node->get('preconditions')->items());
        $reservation = $this->reservation($node->get('reservation'));
        $node->done();

        $reference = new PlayReference($play, $version, PlayRole::Unspecified);

        return new CardUsage($reference, $step, $preconditions, $reservation);
    }

    private function precondition(DeckIndexJsonNode $node): ResolvedPrecondition
    {
        $this->open($node);
        $variable = self::variable($node->get('variable'));
        $operator = self::enum($node->get('operator'), PreconditionOperator::class);
        $value = $node->get('value')->scalar();
        $box = self::enum($node->get('box'), InformationBox::class);
        $node->done();
        try {
            return self::at($node, static fn (): ResolvedPrecondition => new ResolvedPrecondition(
                $variable,
                $operator,
                $value,
                $box,
            ));
        } catch (InvalidPlay $refusal) {
            throw InvalidDeckIndex::precondition($node->where(), $refusal);
        }
    }

    private function reservation(DeckIndexJsonNode $node): Reservation
    {
        $this->open($node);
        $amounts = [];
        foreach (CostDimension::cases() as $dimension) {
            $amount = $node->find($dimension->value);
            if (null !== $amount) {
                $amounts[$dimension->value] = self::atLeast($amount, 0);
            }
        }
        $node->done();

        return Reservation::fromArray($amounts);
    }

    private function refusal(DeckIndexJsonNode $node): RefusedUsage
    {
        $this->open($node);
        $cardId = self::cardId($node->get('cardId'));
        $play = self::slug($node->get('play'), 'play id');
        $step = self::slug($node->get('step'), 'step id');
        $variableNode = $node->get('variable');
        $variable = $variableNode->isNull() ? null : self::variable($variableNode);
        $boxNode = $node->get('box');
        $box = $boxNode->isNull() ? null : self::enum($boxNode, InformationBox::class);
        $reason = self::enum($node->get('reason'), RefusalReason::class);
        $node->done();

        return self::at(
            $node,
            static fn (): RefusedUsage => new RefusedUsage($cardId, $play, $step, $variable, $box, $reason),
        );
    }

    /** Un Play épinglé qui ne sert pas (task 3.4) : sa référence, et son statut au magasin, `null` s'il n'y est pas. */
    private function unservable(DeckIndexJsonNode $node): UnservablePlay
    {
        $this->open($node);
        $id = self::slug($node->get('id'), 'play id');
        $version = self::atLeast($node->get('version'), 1);
        $role = self::enum($node->get('role'), PlayRole::class);
        $statusNode = $node->get('status');
        $status = $statusNode->isNull() ? null : self::enum($statusNode, PlayStatus::class);
        $node->done();

        return self::at(
            $node,
            static fn (): UnservablePlay => new UnservablePlay(new PlayReference($id, $version, $role), $status),
        );
    }

    /**
     * Construit, et situe au nœud un refus de construction qui n'a pas de chemin.
     *
     * @template T
     *
     * @param Closure(): T $build
     *
     * @return T
     */
    private static function at(DeckIndexJsonNode $node, Closure $build): mixed
    {
        try {
            return $build();
        } catch (InvalidDeckIndex $refusal) {
            throw InvalidDeckIndex::at($node->where(), $refusal);
        }
    }

    private static function slug(DeckIndexJsonNode $node, string $what): string
    {
        $value = $node->string();

        return self::at($node, static fn (): string => DeckIndexGuard::slug($value, $what));
    }

    private static function cardId(DeckIndexJsonNode $node): string
    {
        $value = $node->string();

        return self::at($node, static fn (): string => DeckIndexGuard::cardId($value));
    }

    private static function atLeast(DeckIndexJsonNode $node, int $minimum): int
    {
        $value = $node->int();

        return $value < $minimum ? throw InvalidDeckIndex::outOfRange($node->where(), $value, $minimum) : $value;
    }

    private static function date(DeckIndexJsonNode $node): void
    {
        $value = $node->string();
        if (1 !== preg_match(self::DATE_PATTERN, $value, $parts)
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw InvalidDeckIndex::invalidDate($node->where(), $value);
        }
    }

    /**
     * Une variable que `DeckIndex.schema.json` 1 énumère : les observées seules (`#lu-ou-refuse`) — une dérivée de E3
     * n'entre dans un index qu'avec la montée de son schéma.
     */
    private static function variable(DeckIndexJsonNode $node): PreconditionVariable
    {
        $value = $node->string();
        $admitted = PreconditionVariable::forFormat(1);
        $variable = PreconditionVariable::tryFrom($value);

        if (null !== $variable && in_array($variable, $admitted, true)) {
            return $variable;
        }

        throw InvalidDeckIndex::unknownValue(
            $node->where(),
            $value,
            array_map(static fn (PreconditionVariable $case): string => $case->value, $admitted),
        );
    }

    /**
     * @template E of BackedEnum
     *
     * @param class-string<E> $class
     *
     * @return E
     */
    private static function enum(DeckIndexJsonNode $node, string $class): BackedEnum
    {
        $value = $node->string();

        return $class::tryFrom($value) ?? throw InvalidDeckIndex::unknownValue(
            $node->where(),
            $value,
            array_map(static fn (BackedEnum $case): string => (string) $case->value, $class::cases()),
        );
    }
}
