<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * Le type imprimé d'une carte, lu une fois sur le corpus normalisé — la seule chose que la
 * confrontation de 14.1 ne trouve pas dans un artefact.
 *
 * <a id="pourquoi-le-corpus"></a>
 * **Pourquoi il faut une quatrième source.** Un artefact CardAst décrit ce qu'une carte *fait* ;
 * il ne dit nulle part ce qu'elle *est*. Or la question centrale d'un écouteur `subject.object:
 * self` est « ce fournisseur peut-il produire l'événement **sur cette carte-ci** ? », et elle se
 * tranche sur le type : `Fizz, Trickster` rejoue *un sort* depuis la corbeille, et les cinq
 * écouteurs de `event:card_played` de `Zed Lex 1` sont des **unités** — donc aucun ne peut être ce
 * que Fizz rejoue. Sans le type, cette chaîne resterait « indéterminée » alors que l'artefact et
 * la liste suffisent à la démontrer vide.
 *
 * **C'est une lecture, pas une dérivation**, et c'est ce qui la rend inoffensive : le fichier est
 * celui que le générateur d'artefacts consomme déjà (`app:riftbound:cards:normalize`), la valeur
 * est le `classification.cardTypes[].id` imprimé sur la carte, et rien ici ne l'interprète. Un
 * identifiant absent rend une liste **vide**, jamais un type supposé — et une liste vide fait
 * répondre « je ne peux pas trancher » à la confrontation plutôt que « incompatible », ce qui est
 * la différence entre nommer un trou et fabriquer un verdict.
 */
final readonly class CardTypes
{
    /** @var array<string, list<string>> */
    private array $types;

    public function __construct(string $path)
    {
        $payload = json_decode((string) @file_get_contents($path), true);
        $cards = \is_array($payload) ? ($payload['cards'] ?? $payload) : [];

        $types = [];
        foreach (\is_array($cards) ? $cards : [] as $card) {
            if (!\is_array($card) || !\is_string($card['id'] ?? null)) {
                continue;
            }

            $declared = $card['classification']['cardTypes'] ?? null;
            $ids = [];
            foreach (\is_array($declared) ? $declared : [] as $type) {
                if (\is_array($type) && \is_string($type['id'] ?? null)) {
                    $ids[] = $type['id'];
                }
            }

            $types[$card['id']] = $ids;
        }

        $this->types = $types;
    }

    /**
     * Les types de cette carte, ou **une liste vide** quand le corpus ne la connaît pas.
     *
     * Le vide est un aveu que l'appelant doit savoir lire : il ne veut pas dire « aucun type »
     * mais « je ne sais pas », et la confrontation en tire `indeterminate`.
     *
     * @return list<string>
     */
    public function of(string $cardId): array
    {
        return $this->types[$cardId] ?? [];
    }
}
