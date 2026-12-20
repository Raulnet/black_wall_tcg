<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\CardImport;

use App\Core\Card\Entity\Card;
use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Analyzer\RiftboundCardNormalizer;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\GameSetup\TagVocabulary;
use Doctrine\ORM\EntityManagerInterface;
use Throwable;

/**
 * Turns raw `Resources/Cards/cards.json` entries into `CardRiftbound` rows, creating the
 * shared `Domain` and `Classification` vocabularies on the way — one row per distinct
 * domain and per distinct (category, originId) classification, never a duplicate.
 *
 * Raw cards are run through `RiftboundCardNormalizer` in memory rather than reading
 * `cards.normalized.json`: it keeps a single source of truth, and the raw entry is still
 * needed for the card image, which the normalized shape does not carry.
 *
 * The importer never flushes — the caller owns the transaction boundary.
 */
final class RiftboundCardImporter
{
    /**
     * L'ordre dans lequel CE JEU énumère ses domaines, recopié de la règle qui les pose :
     *
     * ```
     * 164.1. There are six Basic Runes, each with a Domain corresponding to its name:
     *        Fury Rune  Calm Rune  Mind Rune  Body Rune  Chaos Rune  Order Rune
     * ```
     *
     * **Une liste FERMÉE du plugin, et le Core n'en connaît rien** : il trie sur
     * `domain.position` (`DomainRepository::findAllOrdered()`), un entier. Ce qui a été écarté
     * est de coder ces six noms dans `src/Core/`, où un second jeu hériterait d'un ordre faux
     * pour lui (⚖️ n°2 de la task-67).
     *
     * **Un `originId` absent d'ici reçoit `null`**, ce qui est une réponse et pas un oubli :
     * `colorless` est « *no domain* » (163.1.a) et la 164.1 ne l'énumère nulle part, donc il n'a
     * aucun rang et se trie en dernier.
     *
     * La position est **réécrite à chaque passage**, comme `name` — c'est une donnée dérivée que
     * l'import idempotent reconstruit, l'inverse exact de `cards.banned` (`.agent/database.md`).
     *
     * @var array<string, int>
     */
    private const DOMAIN_POSITIONS = [
        'fury' => 1,
        'calm' => 2,
        'mind' => 3,
        'body' => 4,
        'chaos' => 5,
        'order' => 6,
    ];

    /** @var array<string, Domain> originId => entity */
    private array $domains = [];

    /** @var array<string, Classification> "category|originId" => entity */
    private array $classifications = [];

    private int $domainsCreated = 0;

    private int $classificationsCreated = 0;

    /** The game being imported: the owner of every classification created (ADR 0512). */
    private Game $game;

    private int $imagesDownloaded = 0;

    private int $imagesReused = 0;

    private int $imagesFailed = 0;

    private bool $downloadImages = true;

    private int $imageWidth = RiftboundCardImageDownloader::DEFAULT_WIDTH;

    private bool $refreshImages = false;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RiftboundCardNormalizer $normalizer,
        private readonly RiftboundCardImageDownloader $imageDownloader,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $rawCards      entries of the `cards` array of cards.json
     * @param array<string, CardSet>     $cardSets      set originId => already persisted CardSet
     * @param bool                       $downloadImages mirror artwork into public/ and point
     *                                                   `Card::$imgUrl` at the local copy
     * @param int                        $imageWidth    width asked from the CDN; 0 = original
     * @param (callable(): void)|null    $onProgress    called once per raw card, for the CLI
     * @param bool                       $refreshImages download again the artwork already mirrored and
     *                                                   overwrite it (ADR 0881)
     */
    public function import(
        array $rawCards,
        Game $game,
        array $cardSets,
        bool $downloadImages = true,
        int $imageWidth = RiftboundCardImageDownloader::DEFAULT_WIDTH,
        ?callable $onProgress = null,
        bool $refreshImages = false,
    ): RiftboundImportReport {
        $this->downloadImages = $downloadImages;
        $this->refreshImages = $refreshImages;
        $this->imageWidth = $imageWidth;
        $this->primeVocabularies($game);
        $existing = $this->indexExistingCards($game);

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($rawCards as $rawCard) {
            if ($onProgress !== null) {
                $onProgress();
            }

            $normalized = $this->normalizeImportable($rawCard);
            $cardSet = $normalized === null ? null : ($cardSets[$normalized['set']['id'] ?? ''] ?? null);
            if ($normalized === null || $cardSet === null) {
                $skipped++;

                continue;
            }

            $card = $existing[$normalized['id']] ?? null;
            if ($card === null) {
                $card = new CardRiftbound();
                $this->entityManager->persist($card);
                // An id the source lists twice (`sfd-193-221`, byte for byte) is ONE card: the
                // second entry updates the row the first created instead of inserting a second —
                // the normalizer already reduces it, the import now agrees (task-188).
                $existing[$normalized['id']] = $card;
                $created++;
            } else {
                $updated++;
            }

            $this->fillCard($card, $rawCard, $normalized, $game, $cardSet);
        }

        return new RiftboundImportReport(
            $created,
            $updated,
            $skipped,
            $this->domainsCreated,
            $this->classificationsCreated,
            $this->imagesDownloaded,
            $this->imagesReused,
            $this->imagesFailed,
        );
    }

    /**
     * Guard kept even though callers are expected to hand over corpus cards only: the
     * importer is a service, not a private helper of one command.
     *
     * @param array<string, mixed> $rawCard
     * @return array<string, mixed>|null null when the entry is not importable
     */
    private function normalizeImportable(array $rawCard): ?array
    {
        if (!$this->normalizer->isCorpusCard($rawCard)) {
            return null;
        }

        return $this->normalizer->normalize($rawCard);
    }

    /**
     * @param array<string, mixed> $rawCard
     * @param array<string, mixed> $normalized
     */
    private function fillCard(
        CardRiftbound $card,
        array $rawCard,
        array $normalized,
        Game $game,
        CardSet $cardSet,
    ): void {
        $cardId = (string) $normalized['id'];

        $card->setOriginId($cardId);
        $card->setName((string) $normalized['name']);
        $card->setImgUrl($this->resolveImageUrl($cardId, $rawCard['cardImage']['url'] ?? null));
        $card->setGame($game);
        $card->setCardSet($cardSet);

        $card->setPublicCode((string) ($normalized['publicCode'] ?? ''));
        $card->setRarity((string) ($normalized['rarity']['id'] ?? ''));
        $card->setEnergy($normalized['costs']['energy'] ?? null);
        $card->setPower($normalized['costs']['power'] ?? null);
        $card->setMight($normalized['might'] ?? null);
        // Les deux caractéristiques que la 150.2 donne aux Equipment — le Might Bonus (137) et
        // l'Effect Text (136) — sont recopiées telles quelles depuis la carte normalisée. Aucune
        // dérivation ici : `mightBonus` vaut `0` quand la carte imprime `+0` (137.2) et `null`
        // quand elle n'en a pas, et le normaliseur a déjà tranché lequel des deux.
        $card->setMightBonus($normalized['mightBonus'] ?? null);
        $card->setRulesText($this->nullableString($normalized['rules']['text'] ?? null));
        $card->setEffectText($this->nullableString($normalized['rules']['effectText'] ?? null));

        $this->syncDomains($card, $this->resolveDomains($normalized));
        $this->syncClassifications($card, $this->resolveClassifications($normalized));
    }

    /**
     * Points `Card::$imgUrl` at the local mirror as soon as the file is on disk, and falls
     * back to the remote URL when the download is disabled or fails — a missing image must
     * never cost us the card row. A refresh asks again for a mirrored image and overwrites it;
     * when that request fails the file already on disk stays, and stays the card's image.
     */
    private function resolveImageUrl(string $cardId, mixed $remoteUrl): ?string
    {
        $remoteUrl = $this->nullableString($remoteUrl);
        if ($remoteUrl === null || !$this->downloadImages) {
            return $remoteUrl;
        }

        $mirrored = $this->imageDownloader->exists($cardId, $remoteUrl);
        if ($mirrored && !$this->refreshImages) {
            $this->imagesReused++;

            return $this->imageDownloader->publicPath($cardId, $remoteUrl);
        }

        try {
            $this->imageDownloader->download($cardId, $remoteUrl, $this->imageWidth);
            $this->imagesDownloaded++;

            return $this->imageDownloader->publicPath($cardId, $remoteUrl);
        } catch (Throwable) {
            $this->imagesFailed++;

            return $mirrored ? $this->imageDownloader->publicPath($cardId, $remoteUrl) : $remoteUrl;
        }
    }

    /**
     * @param array<string, mixed> $normalized
     * @return list<Domain>
     */
    private function resolveDomains(array $normalized): array
    {
        $resolved = [];
        foreach ($normalized['domains'] ?? [] as $value) {
            $originId = $this->nullableString($value['id'] ?? null);
            if ($originId === null) {
                continue;
            }

            $resolved[] = $this->resolveDomain($originId, (string) ($value['label'] ?? $originId));
        }

        return $resolved;
    }

    private function resolveDomain(string $originId, string $name): Domain
    {
        $domain = $this->domains[$originId] ?? null;
        if ($domain === null) {
            $domain = new Domain();
            $domain->setOriginId($originId);
            $this->entityManager->persist($domain);
            $this->domains[$originId] = $domain;
            $this->domainsCreated++;
        }

        $domain->setName($name);
        $domain->setPosition(self::DOMAIN_POSITIONS[$originId] ?? null);

        return $domain;
    }

    /**
     * Card types, super types and tags all land in the same vocabulary, told apart by
     * their category. Tags are printed labels only (`Bandle City`), so their closed-
     * vocabulary id is slugified from the label.
     *
     * @param array<string, mixed> $normalized
     * @return list<Classification>
     */
    private function resolveClassifications(array $normalized): array
    {
        $classification = $normalized['classification'] ?? [];
        $resolved = [];

        foreach ($classification['cardTypes'] ?? [] as $value) {
            $resolved[] = $this->resolveValueClassification(Classification::CATEGORY_CARD_TYPE, $value);
        }

        foreach ($classification['superTypes'] ?? [] as $value) {
            $resolved[] = $this->resolveValueClassification(Classification::CATEGORY_SUPER_TYPE, $value);
        }

        foreach ($classification['tags'] ?? [] as $tag) {
            $label = $this->nullableString($tag);
            if ($label === null) {
                continue;
            }

            $resolved[] = $this->resolveClassification(Classification::CATEGORY_TAG, $this->slugify($label), $label);
        }

        return array_values(array_filter($resolved));
    }

    /**
     * @param array<string, mixed>|mixed $value normalized `{id, label}` pair
     */
    private function resolveValueClassification(string $category, mixed $value): ?Classification
    {
        $originId = is_array($value) ? $this->nullableString($value['id'] ?? null) : null;
        if ($originId === null) {
            return null;
        }

        return $this->resolveClassification($category, $originId, (string) ($value['label'] ?? $originId));
    }

    private function resolveClassification(string $category, string $originId, string $name): Classification
    {
        $key = $category . '|' . $originId;

        $classification = $this->classifications[$key] ?? null;
        if ($classification === null) {
            $classification = new Classification();
            $classification->setGame($this->game);
            $classification->setCategory($category);
            $classification->setOriginId($originId);
            $this->entityManager->persist($classification);
            $this->classifications[$key] = $classification;
            $this->classificationsCreated++;
        }

        $classification->setName($name);

        return $classification;
    }

    /**
     * @param list<Domain> $targets
     */
    private function syncDomains(Card $card, array $targets): void
    {
        foreach ($card->getDomains() as $domain) {
            if (!in_array($domain, $targets, true)) {
                $card->removeDomain($domain);
            }
        }

        foreach ($targets as $domain) {
            $card->addDomain($domain);
        }
    }

    /**
     * @param list<Classification> $targets
     */
    private function syncClassifications(Card $card, array $targets): void
    {
        foreach ($card->getClassifications() as $classification) {
            if (!in_array($classification, $targets, true)) {
                $card->removeClassification($classification);
            }
        }

        foreach ($targets as $classification) {
            $card->addClassification($classification);
        }
    }

    /**
     * Loads the whole vocabulary up front: the import touches every card, so a single
     * query per vocabulary beats one lookup per value, and it makes re-runs idempotent.
     * The classifications are THIS game's only (ADR 0512): another game's `Unit` is never reused.
     */
    private function primeVocabularies(Game $game): void
    {
        $this->game = $game;
        $this->domains = [];
        $this->domainsCreated = 0;
        foreach ($this->entityManager->getRepository(Domain::class)->findAll() as $domain) {
            $this->domains[(string) $domain->getOriginId()] = $domain;
        }

        $this->imagesDownloaded = 0;
        $this->imagesReused = 0;
        $this->imagesFailed = 0;

        $this->classifications = [];
        $this->classificationsCreated = 0;
        $vocabulary = $game->getId() === null
            ? []
            : $this->entityManager->getRepository(Classification::class)->findBy(['game' => $game]);
        foreach ($vocabulary as $classification) {
            $key = $classification->getCategory() . '|' . $classification->getOriginId();
            $this->classifications[$key] = $classification;
        }
    }

    /**
     * @return array<string, CardRiftbound> originId => entity
     */
    private function indexExistingCards(Game $game): array
    {
        if ($game->getId() === null) {
            return [];
        }

        $indexed = [];
        foreach ($this->entityManager->getRepository(CardRiftbound::class)->findBy(['game' => $game]) as $card) {
            $indexed[(string) $card->getOriginId()] = $card;
        }

        return $indexed;
    }

    /**
     * 150.2 — l'`originId` d'un tag, dont la règle vit dans
     * {@see \App\Plugin\Riftbound\Service\GameSetup\TagVocabulary::slugify()} et nulle part
     * ailleurs : le moteur relit ce même identifiant depuis l'étiquette qu'un artefact imprime
     * (task-113), donc deux copies de la transformation auraient divergé sur le premier tag à
     * espace ou à point — `Sand Soldier`, `Dr. Mundo`.
     */
    private function slugify(string $value): string
    {
        return TagVocabulary::slugify($value);
    }

    private function nullableString(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }
}
