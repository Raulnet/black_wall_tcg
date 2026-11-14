<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * Builds a `<dl class="modalCol">` block in the shape of the official list, to MUTILATE it one field at a time
 * (one-piece E1/2.1.1). A change is the inner markup of the field's element, keyed by its class; `null` removes the
 * element. `id` is the block's attribute; `image` is the inside of `.frontCol`.
 */
final class OnePieceCardListPageBlocks
{
    private const HEAD = ['infoCol', 'cardName'];
    private const BACK = ['cost', 'attribute', 'power', 'counter', 'color', 'block', 'feature', 'text', 'trigger',
        'getInfo'];
    private const DEFAULTS = [
        'id' => 'XX01-002',
        'infoCol' => '<span>XX01-002</span> | <span>C</span> | <span>PERSONNAGE</span>',
        'cardName' => 'Nom',
        'image' => '<img class="lazy" src="/dummy.gif" data-src="../images/cardlist/card/XX01-002.webp?1">',
        'cost' => '<h3>Coût</h3>2',
        'attribute' => '<h3>Attribut</h3><img src="/a.png" alt="Frappe"><i>Frappe</i>',
        'power' => '<h3>Puissance</h3>3000',
        'counter' => '<h3>Contre</h3>1000',
        'color' => '<h3>Couleur</h3>Rouge',
        'block' => '<h3>Numéro<br>de bloc</h3>5',
        'feature' => '<h3>Type</h3>Un type',
        'text' => '<h3>Effet</h3>-',
        'trigger' => null,
        'getInfo' => '<h3>Extension</h3>-UN SET- [XX-01]',
    ];

    /**
     * @param array<string, string|null> $changes
     */
    public static function block(array $changes): string
    {
        $field = [...self::DEFAULTS, ...$changes];
        $divs = static fn (array $classes): string => implode('', array_map(
            static fn (string $class): string => $field[$class] === null
                ? ''
                : "<div class=\"{$class}\">{$field[$class]}</div>\n",
            $classes,
        ));
        $front = $field['image'] ?? '';

        return "<dl class=\"modalCol\" id=\"{$field['id']}\">\n<dt>\n" . $divs(self::HEAD) . "</dt>\n<dd>\n"
            . "<div class=\"frontCol\">{$front}</div>\n<div class=\"backCol\">\n" . $divs(self::BACK)
            . "</div>\n</dd>\n</dl>\n";
    }

    public static function page(string ...$blocks): string
    {
        return "<!doctype html>\n<html lang=\"fr\"><head><meta charset=\"utf-8\"></head><body>\n"
            . implode('', $blocks) . "</body></html>\n";
    }
}
