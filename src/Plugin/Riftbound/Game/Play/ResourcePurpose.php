<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * <a id="la-borne"></a>
 * **CE QU'UNE RESSOURCE AJOUTÉE A LE DROIT DE PAYER** (377.2.b, 430.1, 002) — la borne que six
 * cartes du corpus écrivent, sous deux grammaires que le schéma CardAst 2.161 ramène à une
 * ([ADR 0062](../../../../../docs/adr/0062-schema-cardast-2-161-une-representation-pour-deux-grammaires.md)).
 *
 * ```
 * 430.1.   Adding is the action of putting resources into a player's Rune Pool.
 * 166.     Rune Pools
 * 002.     Card text supersedes rules text.
 * ```
 *
 * **Le règlement ne connaît AUCUNE ressource fléchée** : la 166 décrit un Rune Pool dont tout est
 * librement dépensable, et aucune règle numérotée ne dit le contraire. La borne est donc du
 * **texte de carte** (002), et cette classe est le seul endroit du moteur qui sache la lire.
 *
 * <a id="plusieurs-clauses"></a>
 * ## UNE borne, PLUSIEURS clauses — et c'est la carte qui l'impose
 *
 * `Fire Below the Mountain` écrit « *Use only to play gear **or use gear abilities*** » et
 * `Butcher of the Sands` « *play units **or activated abilities of units*** » : deux façons de
 * dépenser une **même** poche. Un `purpose` est donc une **liste** de clauses dont il suffit qu'une
 * admette — la lecture disjonctive que le « or » imprime. C'est un écart nommé au ⚖️ n°2 de la
 * task-104, qui écrivait `purpose: {action?, cardTypes?, window?}` au singulier : deux poches
 * auraient SÉPARÉ la ressource, ce qu'aucune carte ne dit.
 *
 * <a id="la-clef"></a>
 * ## La poche est clefée par sa BORNE et jamais par sa source
 *
 * Deux `[Add]` qui flèchent vers la même chose remplissent la **même** poche : ce que la carte
 * borne est la ressource, pas la capacité qui l'a produite. Clefer par carte source (l'option B
 * du ⚖️ n°2) aurait multiplié les clefs pour la même question, et fait répondre « non » à un
 * paiement que deux poches couvrent ensemble.
 */
final readonly class ResourcePurpose implements \JsonSerializable
{
    /** @param list<PurposeClause> $clauses */
    public function __construct(public array $clauses)
    {
        if ($clauses === []) {
            // Une borne sans clause serait une poche que rien n'admet, c'est-à-dire une ressource
            // ajoutée et perdue — le contraire de ce que la 430.1 fait.
            throw new \InvalidArgumentException('Rule 377.2.b: a purpose bounds at least one thing.');
        }
    }

    /**
     * **054 / 356.7 — cette poche peut-elle payer CE geste ?**
     *
     * Disjonctive par construction (`#plusieurs-clauses`) : il suffit qu'une clause admette.
     */
    public function admits(Payable $for): bool
    {
        foreach ($this->clauses as $clause) {
            if ($clause->admits($for)) {
                return true;
            }
        }

        return false;
    }

    /** `#la-clef` — deux bornes identiques sont une seule poche. */
    public function key(): string
    {
        return (string) json_encode($this->jsonSerialize());
    }

    /** @return list<array<string, mixed>> */
    public function jsonSerialize(): array
    {
        return array_map(static fn (PurposeClause $clause): array => $clause->jsonSerialize(), $this->clauses);
    }

    /**
     * La borne relue d'un snapshot — et elle **LÈVE** sur ce qu'elle ne connaît pas.
     *
     * C'est la stance de `RestrictedPermission::from()` et de `SuspensionStage::from()` : une poche
     * qu'un moteur plus récent sait borner ne doit pas se relire comme une poche libre, ce qui
     * rendrait dépensable une Energy que la carte réserve.
     *
     * @param mixed $data
     */
    public static function fromArray(mixed $data): self
    {
        if (!is_array($data) || $data === []) {
            throw new \InvalidArgumentException('Rule 377.2.b: a stored purpose is a non-empty list of clauses.');
        }

        return new self(array_values(array_map(PurposeClause::fromArray(...), $data)));
    }
}
