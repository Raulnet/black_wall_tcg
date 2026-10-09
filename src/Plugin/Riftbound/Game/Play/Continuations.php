<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **La PILE de continuations** — ce que le plateau porte à la place de l'enregistrement plat que le
 * schéma 1.15 avait posé (schéma **1.49**, [ADR 0070](../../../../../docs/adr/0070-schema-1-49-la-pile-de-continuations.md)).
 *
 * <a id="pourquoi-une-pile"></a>
 * ## Pourquoi une pile, alors que neuf arrêts ont tenu sur un seul rang
 *
 * ```
 * 340.1.   The item resolves: execute its game effects in their entirety.
 * 359.3.   (un sort finalisé reste sur la Chain jusqu'à sa résolution — il « lingers »)
 * 359.3.c. (la fenêtre de Reactions qu'un sort ouvre)
 * 420.3.   Game effects may result in cards being played as part of their resolution.
 * ```
 *
 * {@see SuspendedResolution} portait UNE question, posée par UN item, et c'est ce qui a permis neuf
 * arrêts sans jamais empiler : chacun demande quelque chose au contrôleur, qui répond, et la
 * résolution repart. La 420.3 appliquée à un **sort** casse cette forme — le sort *lingers* (359.3),
 * la fenêtre de la 359.3.c s'ouvre à l'AUTRE siège, et ce siège peut jouer une Reaction qui résout
 * et pose sa propre question. À cet instant deux résolutions sont ouvertes, et l'enregistrement plat
 * ne peut en nommer qu'une.
 *
 * <a id="la-tete"></a>
 * ## La TÊTE est la question ouverte, les frames dessous attendent
 *
 * L'invariant tient tout le reste : `Boardgame::suspendedResolution()` rend la **tête** quand c'est
 * une résolution, donc les neuf arrêts, leurs énumérateurs, `awaiting.detail` et les identifiants
 * d'action n'ont pas bougé d'un caractère — ils opèrent sur la tête, qui est ce qu'ils lisaient
 * déjà. Une frame dessous ne se lit jamais tant qu'une frame est posée dessus.
 *
 * **Une frame PARQUÉE n'attend personne** ({@see Continuation} `#parquee`) : `awaitedSeat()` rend
 * `null` et le moteur continue sa marche — c'est la Chain qui a le sol, avec le sort dessus.
 *
 * <a id="immuable"></a>
 * ## Immuable, comme `PendingTriggers`
 *
 * Chaque geste rend une **nouvelle** pile. C'est la forme des autres états de ce plateau, et elle
 * évite le défaut qu'un `array_pop()` en place produit : un appelant qui garderait une référence
 * lirait une pile que quelqu'un d'autre a dépilée.
 */
final readonly class Continuations implements \JsonSerializable, \Countable
{
    /**
     * @param list<Continuation> $frames de la plus ancienne à la plus récente — la **dernière** est
     *                                   la tête (`#la-tete`)
     */
    public function __construct(private array $frames = [])
    {
    }

    /** La question ouverte, ou `null` quand rien ne s'est interrompu. */
    public function head(): ?Continuation
    {
        return $this->frames === [] ? null : $this->frames[count($this->frames) - 1];
    }

    /**
     * La tête si c'est une résolution, `null` sinon.
     *
     * Ce que `Boardgame::suspendedResolution()` rend, et le seul accès que les neuf arrêts aient
     * jamais eu : une frame d'une autre sorte ne porte ni rang d'instruction ni compte de
     * désignations, donc la lire comme une résolution serait un fait fabriqué.
     */
    public function suspendedResolution(): ?SuspendedResolution
    {
        $head = $this->head();

        return $head instanceof SuspendedResolution ? $head : null;
    }

    /** Une frame de plus au-dessus — l'ancienne tête attend désormais (`#la-tete`). */
    public function pushed(Continuation $frame): self
    {
        return new self([...$this->frames, $frame]);
    }

    /** La tête part ; ce qui était dessous redevient la question ouverte. */
    public function popped(): self
    {
        $frames = $this->frames;
        array_pop($frames);

        return new self($frames);
    }

    /** La tête est REMPLACÉE — une désignation de moins, un arrêt qui en remplace un autre. */
    public function withHead(Continuation $frame): self
    {
        return $this->popped()->pushed($frame);
    }

    /**
     * Le siège que cette pile fait attendre, ou `null` quand c'est le moteur.
     *
     * **La tête seule répond**, et c'est `#la-tete` : une frame dessous est parquée par
     * construction — ce qui l'a parquée est précisément d'avoir posé quelque chose au-dessus.
     */
    public function awaitedSeat(): ?int
    {
        return $this->head()?->awaitedSeat();
    }

    /** La PROFONDEUR, que la mesure publie — jamais une borne, ce moteur n'en pose aucune ici. */
    public function count(): int
    {
        return count($this->frames);
    }

    /** @return list<Continuation> */
    public function frames(): array
    {
        return $this->frames;
    }

    /** @return list<array<string, mixed>> */
    public function jsonSerialize(): array
    {
        return array_map(
            static fn (Continuation $frame): array => $frame->jsonSerialize(),
            $this->frames,
        );
    }

    /**
     * **La relecture, et le `kind` est ce qu'elle lit en premier.**
     *
     * Un payload **1.48** n'avait pas de pile mais un `suspended` : `Boardgame::fromArray()` le
     * convertit en une pile d'UNE frame, ce qui est la lecture **exacte** et non un défaut — le seul
     * arrêt qu'un moteur 1.48 savait produire était celui d'une résolution, et il n'y en avait
     * jamais qu'un (`Boardgame::suspendResolution()` refusait le second). Cette méthode le relit
     * donc aussi : une entrée SANS `kind` est une frame `resolution`.
     *
     * @param list<array<string, mixed>> $data
     *
     * @throws \ValueError 1.49 — un `kind` inconnu LÈVE plutôt que d'être lu à moitié
     */
    public static function fromArray(array $data): self
    {
        $frames = [];

        foreach ($data as $frame) {
            $kind = ContinuationKind::from((string) ($frame['kind'] ?? ContinuationKind::Resolution->value));

            $frames[] = match ($kind) {
                ContinuationKind::Resolution => SuspendedResolution::fromArray($frame),
                // `#une-seule-est-ecrite` — aucun producteur, donc aucune relecture non plus : un
                // payload qui en porterait une viendrait d'un moteur que ce dépôt n'a pas écrit.
                ContinuationKind::CombatCleanup => throw new \ValueError(sprintf(
                    'Rule 468.1: continuation kind "%s" has no reader in this engine.',
                    $kind->value,
                )),
            };
        }

        return new self($frames);
    }
}
