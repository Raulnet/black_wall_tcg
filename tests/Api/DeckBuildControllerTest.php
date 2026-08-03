<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Les trois garanties qui rendent « une écriture par clic » sûre, vues du client.
 *
 * Chacune répond à un échec concret plutôt qu'à une inquiétude théorique, et c'est dans cet
 * ordre qu'ils se produisent : le double envoi arrive tous les jours, la divergence entre
 * deux onglets une fois par session, le refus métier dès qu'on construit sérieusement.
 *
 * Le test crée son propre deck **et son propre utilisateur** puis les supprime : les seize
 * listes préconstruites sont en lecture seule par construction, donc il n'y a rien
 * d'écrivable à emprunter. Voir `CardCatalogControllerTest` pour la base de test.
 */
final class DeckBuildControllerTest extends WebTestCase
{
    private ?EntityManagerInterface $entityManager = null;

    private ?Deck $deck = null;

    private ?User $user = null;

    private ?int $deckId = null;

    private ?int $userId = null;

    /**
     * Le nettoyage passe par des **identifiants et du DQL**, pas par les entités gardées en
     * champ : une requête HTTP vide l'unité de travail, donc `remove($this->deck)` porterait
     * sur un objet détaché. L'erreur n'est pas seulement locale — elle laisse le noyau
     * démarré, et le test *suivant* échoue alors sur « the kernel should only be booted
     * once », ce qui envoie chercher le problème au mauvais endroit.
     */
    protected function tearDown(): void
    {
        if ($this->deckId !== null && static::$kernel !== null) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\DeckCard dc WHERE dc.deck = :deck')
                ->setParameter('deck', $this->deckId)->execute();
            $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\Deck d WHERE d.id = :deck')
                ->setParameter('deck', $this->deckId)->execute();
            $entityManager->createQuery('DELETE FROM App\User\Entity\User u WHERE u.id = :user')
                ->setParameter('user', $this->userId)->execute();
        }

        $this->deck = null;
        $this->user = null;
        $this->deckId = null;
        $this->userId = null;
        $this->entityManager = null;

        parent::tearDown();
    }

    public function test_a_card_lands_in_the_group_its_type_dictates(): void
    {
        $client = $this->clientWithDeck();

        $body = $this->mutate($client, $this->aCardOfType('rune'), ['delta' => 1]);

        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->groupCount($body, 'rune'));
        self::assertSame(0, $this->groupCount($body, 'main'));
        // Le groupe n'a pas été envoyé : c'est le serveur qui l'a déduit.
        self::assertSame(2, $body['data']['revision'], 'A mutation bumps the revision.');
    }

    /**
     * La garantie de l'`Idempotency-Key` : **la même clé deux fois produit un seul effet**.
     *
     * C'est ce qui distingue un rejeu d'une seconde intention, deux choses que le serveur
     * ne peut pas différencier autrement — les deux requêtes sont identiques à l'octet près.
     */
    public function test_the_same_idempotency_key_twice_has_one_effect(): void
    {
        $client = $this->clientWithDeck();
        $card = $this->aCardOfType('rune');
        $key = 'a-fixed-key-for-this-test';

        $first = $this->mutate($client, $card, ['delta' => 1], ['HTTP_Idempotency-Key' => $key]);
        $second = $this->mutate($client, $card, ['delta' => 1], ['HTTP_Idempotency-Key' => $key]);

        self::assertSame(1, $this->groupCount($first, 'rune'));
        self::assertSame(1, $this->groupCount($second, 'rune'), 'The replay must not add a second copy.');
        self::assertSame($first['data']['revision'], $second['data']['revision']);
    }

    /**
     * Une révision périmée n'est pas un échec sec : la réponse **porte l'état réel**, ce qui
     * permet à l'onglet perdant de se resynchroniser puis de rejouer sans second aller-retour.
     */
    public function test_a_stale_revision_conflicts_and_returns_the_real_state(): void
    {
        $client = $this->clientWithDeck();
        $card = $this->aCardOfType('rune');

        $this->mutate($client, $card, ['delta' => 1], ['HTTP_If-Match' => '1']);
        $conflict = $this->mutate($client, $card, ['delta' => 1], ['HTTP_If-Match' => '1']);

        self::assertResponseStatusCodeSame(409);
        self::assertFalse($conflict['success']);
        self::assertSame('STALE_REVISION', $conflict['error']['code']);
        self::assertSame(2, $conflict['data']['revision'], 'The body carries the state to adopt.');
        self::assertSame(1, $this->groupCount($conflict, 'rune'), 'The refused mutation left nothing behind.');
    }

    /**
     * `103.2.b` — trois exemplaires au plus, **par nom**. Le refus doit porter son numéro
     * de règle : un refus qu'on ne peut pas vérifier est un refus qu'il faut deviner.
     */
    public function test_a_refusal_carries_its_rule_number(): void
    {
        $client = $this->clientWithDeck();
        $card = $this->aCardOfType('spell');

        $this->mutate($client, $card, ['qty' => 3]);
        $refusal = $this->mutate($client, $card, ['delta' => 1]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('REFUSED', $refusal['error']['code']);
        self::assertSame('103.2.b', $refusal['error']['rule']);
        self::assertStringContainsString('3 copies', $refusal['error']['message']);
    }

    /** `delta` ou `qty`, jamais les deux — sinon le serveur devrait deviner l'intention. */
    public function test_delta_and_qty_are_mutually_exclusive(): void
    {
        $client = $this->clientWithDeck();

        $body = $this->mutate($client, $this->aCardOfType('rune'), ['delta' => 1, 'qty' => 4]);

        self::assertResponseStatusCodeSame(400);
        self::assertSame('AMBIGUOUS_QUANTITY', $body['error']['code']);
    }

    /**
     * Un deck importé est reconstruit par `{jeu}:decks:import` à chaque `make db`. L'écriture
     * est refusée ici plutôt que perdue là-bas, sans conflit et sans trace dans le diff.
     */
    public function test_an_imported_deck_is_read_only(): void
    {
        $client = $this->clientWithDeck();
        $this->deck->setImported(true);
        $this->entityManager->flush();

        $body = $this->mutate($client, $this->aCardOfType('rune'), ['delta' => 1]);

        self::assertResponseStatusCodeSame(403);
        self::assertSame('IMPORTED_DECK', $body['error']['code']);

        $this->deck->setImported(false);
        $this->entityManager->flush();
    }

    public function test_a_signed_out_visitor_cannot_write(): void
    {
        $client = $this->clientWithDeck(login: false);

        $body = $this->mutate($client, $this->aCardOfType('rune'), ['delta' => 1]);

        self::assertResponseStatusCodeSame(401);
        self::assertSame('NOT_AUTHENTICATED', $body['error']['code']);
    }

    /**
     * La vue Texte **est** le format d'import : elle doit repasser par le parseur sans
     * perte, sinon ce n'est plus un export, c'est un deuxième dialecte.
     */
    public function test_the_text_view_reimports_without_loss(): void
    {
        $client = $this->clientWithDeck();
        $rune = $this->aCardOfType('rune');
        $spell = $this->aCardOfType('spell');

        $this->mutate($client, $rune, ['qty' => 2]);
        $body = $this->mutate($client, $spell, ['qty' => 3]);

        $parsed = (new RiftboundDeckListParser())->parse($body['data']['text']);

        self::assertCount(2, $parsed);
        self::assertSame(
            [['quantity' => 3, 'name' => $spell->getName(), 'section' => 'main'],
                ['quantity' => 2, 'name' => $rune->getName(), 'section' => 'rune']],
            $parsed,
        );
    }

    /**
     * Le critère de recette du §11-L5 : **une liste dont trois lignes sont fautives importe
     * les autres**, après confirmation explicite. C'est tout l'écart entre un import
     * utilisable et un import qui rejette soixante lignes pour trois fautes de frappe.
     */
    public function test_an_import_keeps_the_good_lines_and_reports_the_bad_ones(): void
    {
        $client = $this->clientWithDeck();
        $rune = $this->aCardOfType('rune');
        $spell = $this->aCardOfType('spell');

        $text = sprintf(
            "Runes:\n2 %s\n1 Nonexistent Card\n\nMainDeck:\n1 %s\nnotaline\n",
            (string) $rune->getName(),
            (string) $spell->getName(),
        );

        $body = $this->import($client, ['text' => $text, 'mode' => 'merge', 'dryRun' => false]);

        self::assertResponseIsSuccessful();
        self::assertTrue($body['data']['applied']);
        self::assertCount(2, $body['data']['report']['errors']);
        self::assertSame(2, $this->groupCount(['data' => $body['data']['deck']], 'rune'));
        self::assertSame(1, $this->groupCount(['data' => $body['data']['deck']], 'main'));
    }

    /** `dryRun` est le mode par défaut : lire un rapport ne doit jamais écrire. */
    public function test_a_dry_run_writes_nothing(): void
    {
        $client = $this->clientWithDeck();
        $rune = $this->aCardOfType('rune');

        $body = $this->import($client, ['text' => sprintf("Runes:\n2 %s", (string) $rune->getName())]);

        self::assertFalse($body['data']['applied']);
        self::assertSame(2, $body['data']['report']['counts']['rune'], 'The preview counts before writing.');

        $client->request('GET', sprintf('/api/decks/%d', (int) $this->deck->getId()));
        $state = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertSame(0, $this->groupCount($state, 'rune'));
    }

    /**
     * Une règle qui refuse une ligne **n'annule pas les autres**. Le piège était côté
     * Doctrine : `wrapInTransaction` ferme l'EntityManager quand sa callback lève, donc une
     * transaction par ligne condamnait toutes les suivantes.
     */
    public function test_a_refused_line_does_not_cancel_the_import(): void
    {
        $client = $this->clientWithDeck();
        $spell = $this->aCardOfType('spell');
        $rune = $this->aCardOfType('rune');

        $text = sprintf(
            "MainDeck:\n9 %s\n\nRunes:\n4 %s\n",
            (string) $spell->getName(),
            (string) $rune->getName(),
        );

        $body = $this->import($client, ['text' => $text, 'mode' => 'merge', 'dryRun' => false]);

        self::assertResponseIsSuccessful();
        self::assertCount(1, $body['data']['report']['errors'], 'Only the over-limit line fails.');
        self::assertStringContainsString('103.2.b', $body['data']['report']['errors'][0]['reason']);
        self::assertSame(4, $this->groupCount(['data' => $body['data']['deck']], 'rune'));
    }

    public function test_clearing_empties_the_deck_and_bumps_the_revision(): void
    {
        $client = $this->clientWithDeck();
        $this->mutate($client, $this->aCardOfType('rune'), ['qty' => 4]);

        $client->request('POST', sprintf('/api/decks/%d/clear', (int) $this->deck->getId()), [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], '{}');

        $body = json_decode((string) $client->getResponse()->getContent(), true);

        self::assertResponseIsSuccessful();
        self::assertSame(0, $this->groupCount($body, 'rune'));
        self::assertSame(3, $body['data']['revision'], 'One mutation, one clear, from revision 1.');
    }

    public function test_renaming_changes_the_name_and_bumps_the_revision(): void
    {
        $client = $this->clientWithDeck();

        $client->request('PATCH', sprintf('/api/decks/%d', (int) $this->deck->getId()), [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['name' => '  Chaos Fury Aggro  '], JSON_THROW_ON_ERROR));

        $body = json_decode((string) $client->getResponse()->getContent(), true);

        self::assertResponseIsSuccessful();
        self::assertSame('Chaos Fury Aggro', $body['data']['name'], 'The name is trimmed.');
        self::assertSame(2, $body['data']['revision'], 'Renaming is a mutation like any other.');
    }

    /** Un deck sans nom ne se retrouve pas dans une liste : le vide est refusé. */
    public function test_an_empty_name_is_refused(): void
    {
        $client = $this->clientWithDeck();

        $client->request('PATCH', sprintf('/api/decks/%d', (int) $this->deck->getId()), [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['name' => '   '], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            'EMPTY_NAME',
            json_decode((string) $client->getResponse()->getContent(), true)['error']['code'],
        );
    }

    public function test_deleting_removes_the_deck_and_its_cards(): void
    {
        $client = $this->clientWithDeck();
        $this->mutate($client, $this->aCardOfType('rune'), ['qty' => 2]);

        $client->request('DELETE', sprintf('/api/decks/%d', (int) $this->deck->getId()));
        $body = json_decode((string) $client->getResponse()->getContent(), true);

        self::assertResponseIsSuccessful();
        self::assertTrue($body['data']['deleted']);
        self::assertSame('/decks', $body['data']['redirect']);

        $client->request('GET', sprintf('/api/decks/%d', $this->deckId));
        self::assertResponseStatusCodeSame(404);

        // Le `tearDown` n'a plus rien à supprimer, et surtout ne doit pas échouer dessus.
        $this->deckId = null;
    }

    /**
     * Un deck importé refuse le renommage **et** la suppression, par le même garde : il
     * reviendrait au prochain `{jeu}:decks:import`, ce qui ferait de l'un comme de l'autre
     * une illusion qui dure jusqu'au prochain `make db`.
     */
    public function test_an_imported_deck_refuses_rename_and_delete(): void
    {
        $client = $this->clientWithDeck();
        $this->deck->setImported(true);
        $this->entityManager->flush();

        $client->request('PATCH', sprintf('/api/decks/%d', (int) $this->deck->getId()), [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['name' => 'Nope'], JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(403);

        $client->request('DELETE', sprintf('/api/decks/%d', (int) $this->deck->getId()));
        self::assertResponseStatusCodeSame(403);

        $this->deck->setImported(false);
        $this->entityManager->flush();
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function import(KernelBrowser $client, array $payload): array
    {
        $client->request(
            'POST',
            sprintf('/api/decks/%d/import', (int) $this->deck->getId()),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload, JSON_THROW_ON_ERROR),
        );

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function clientWithDeck(bool $login = true): KernelBrowser
    {
        $client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $game = static::getContainer()->get(GameRepository::class)->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        $this->user = new User();
        $this->user->setEmail(sprintf('builder-%s@test.local', uniqid()));
        $this->user->setUsername('builder-test');
        $this->user->setPassword('irrelevant');

        $this->deck = new Deck();
        $this->deck->setName('Deck builder test ' . uniqid());
        $this->deck->setGame($game);
        $this->deck->setOwner($this->user);

        $this->entityManager->persist($this->user);
        $this->entityManager->persist($this->deck);
        $this->entityManager->flush();

        $this->deckId = (int) $this->deck->getId();
        $this->userId = (int) $this->user->getId();

        if ($login) {
            $client->loginUser($this->user);
        }

        return $client;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     *
     * @return array<string, mixed>
     */
    private function mutate(KernelBrowser $client, CardRiftbound $card, array $payload, array $headers = []): array
    {
        $client->request(
            'POST',
            sprintf('/api/decks/%d/cards', (int) $this->deck->getId()),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'] + $headers,
            json_encode(['cardId' => $card->getId()] + $payload, JSON_THROW_ON_ERROR),
        );

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function groupCount(array $body, string $key): int
    {
        foreach ($body['data']['groups'] as $group) {
            if ($group['key'] === $key) {
                return $group['count'];
            }
        }

        self::fail(sprintf('No group "%s" in the response.', $key));
    }

    private function aCardOfType(string $type): CardRiftbound
    {
        $card = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(CardRiftbound::class, 'c')
            ->innerJoin('c.classifications', 'cl')
            ->where('cl.originId = :type')
            ->andWhere('c.banned = false')
            ->setParameter('type', $type)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if ($card === null) {
            self::markTestSkipped(sprintf('No "%s" card in the corpus.', $type));
        }

        return $card;
    }
}
