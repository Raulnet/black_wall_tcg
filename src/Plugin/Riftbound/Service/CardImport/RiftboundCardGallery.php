<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\CardImport;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Lit la galerie de cartes officielle (`playriftbound.com/{locale}/card-gallery/`) et en rend les
 * cartes dans la forme même où `Resources/Cards/cards.json` les stocke — c'est la source dont ce
 * fichier a toujours été une copie.
 *
 * La page est du Next.js : ses données sont dans `<script id="__NEXT_DATA__">`, sous
 * `props.pageProps.page.blades[]`, dans le blade de type `riftboundCardGallery`, à `cards.items`.
 * Le blade est cherché par son TYPE et non par son rang : un blade ajouté avant lui ne casse rien.
 */
final readonly class RiftboundCardGallery
{
    public const DEFAULT_LOCALE = 'fr-fr';

    private const URL = 'https://playriftbound.com/%s/card-gallery/';
    private const SCRIPT_TAG = '<script id="__NEXT_DATA__"';
    private const BLADE_TYPE = 'riftboundCardGallery';

    public function __construct(private HttpClientInterface $httpClient)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetch(string $locale = self::DEFAULT_LOCALE): array
    {
        $response = $this->httpClient->request('GET', \sprintf(self::URL, $locale));

        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException(\sprintf(
                'La galerie a répondu %d pour la locale "%s".',
                $response->getStatusCode(),
                $locale,
            ));
        }

        return $this->extract($response->getContent());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function extract(string $html): array
    {
        // Par recherche de chaîne et non par regex : le JSON pèse plusieurs Mo, et un `(.*?)` de
        // cette taille dépasse la limite de PCRE — `preg_match` rend alors `false`, qui se lit
        // comme « balise absente ».
        $tag = strpos($html, self::SCRIPT_TAG);
        $start = $tag === false ? false : strpos($html, '>', $tag);
        $end = $start === false ? false : strpos($html, '</script>', $start);

        if ($start === false || $end === false) {
            throw new \RuntimeException('Balise __NEXT_DATA__ introuvable dans la page de la galerie.');
        }

        $data = json_decode(substr($html, $start + 1, $end - $start - 1), true, flags: \JSON_THROW_ON_ERROR);

        foreach ($data['props']['pageProps']['page']['blades'] ?? [] as $blade) {
            if (($blade['type'] ?? null) !== self::BLADE_TYPE) {
                continue;
            }

            $items = $blade['cards']['items'] ?? null;
            if (\is_array($items) && array_is_list($items)) {
                return $items;
            }
        }

        throw new \RuntimeException(\sprintf(
            'Blade "%s" ou sa liste cards.items introuvable dans __NEXT_DATA__.',
            self::BLADE_TYPE,
        ));
    }
}
