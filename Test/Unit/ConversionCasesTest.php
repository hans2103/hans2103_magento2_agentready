<?php

/**
 * Agent Ready for Magento 2
 *
 * @copyright  (C) 2026 Hans Kuijpers <https://hkweb.nl>
 * @license    GPL-2.0-or-later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Hans2103\AgentReady\Test\Unit;

use Hans2103\AgentReady\Model\Html\PageExtractor;
use Hans2103\AgentReady\Model\Markdown\MarkdownRenderer;
use Hans2103\AgentReady\Model\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * End-to-end HTML to Markdown: PageExtractor followed by MarkdownRenderer, with the default
 * remove selectors.
 */
final class ConversionCasesTest extends TestCase
{
    /**
     * @return  array<string, array{0: string, 1: string}>
     */
    public static function cases(): array
    {
        return [
            'headings and paragraphs' => [
                '<h1>Titel</h1><p>Een alinea met <strong>vet</strong> en <em>schuin</em>.</p><h2>Kop twee</h2><p>Tweede   alinea.</p>',
                "# Titel\n\nEen alinea met **vet** en *schuin*.\n\n## Kop twee\n\nTweede alinea.",
            ],
            'links absolute' => [
                '<p>Lees <a href="/over-ons">over ons</a> of <a href="https://example.org/a">extern</a>.</p>',
                'Lees [over ons](https://shop.example.com/over-ons) of [extern](https://example.org/a).',
            ],
            'mailto kept, anchor and javascript links become text' => [
                '<p><a href="mailto:info@example.com">Mail</a> en <a href="#top">naar boven</a> of <a href="javascript:void(0)">menu</a></p>',
                '[Mail](mailto:info@example.com) en naar boven of menu',
            ],
            'noise removed' => [
                '<script>alert(1)</script><style>p{}</style><p>Zichtbaar</p><p hidden>Weg</p><span aria-hidden="true">icoon</span><svg><title>x</title></svg><form><input name="q"></form><div class="toolbar">Sorteer</div>',
                'Zichtbaar',
            ],
            'image with alt kept, decorative image dropped' => [
                '<p><img src="/media/a.jpg" alt="Zwarte stoel"></p><p><img src="/media/deco.png" alt="">Tekst</p>',
                "![Zwarte stoel](https://shop.example.com/media/a.jpg)\n\nTekst",
            ],
            'br is a hard line break' => [
                '<blockquote><p>Citaat<br>regel twee</p></blockquote><p>Adres<br>Postcode</p>',
                "> Citaat  \n> regel twee\n\nAdres  \nPostcode",
            ],
            'table' => [
                '<table><thead><tr><th>Maat</th><th>Prijs</th></tr></thead><tbody><tr><td>M</td><td>€ 10,00</td></tr></tbody></table>',
                "| Maat | Prijs |\n|---|---|\n| M | € 10,00 |",
            ],
            'clickable product card becomes one link' => [
                '<a href="/stoel.html"><h3>Stoel</h3><p>Van eikenhout.</p></a>',
                '[Stoel Van eikenhout.](https://shop.example.com/stoel.html)',
            ],
            'name and job title get a space, avatar gone' => [
                '<ul><li><span aria-hidden="true">JJ</span><span><strong>Jan Jansen</strong><span>Inkoper</span></span></li></ul>',
                '- **Jan Jansen** Inkoper',
            ],
            'text glued to an element stays glued' => ['<p>Een <strong>vet</strong>woord</p>', 'Een **vet**woord'],
            'markdown characters escaped'          => ['<p>Prijs *korting* en 1_2</p>', 'Prijs \\*korting\\* en 1\\_2'],
            'JSON-LD inside main is no text'       => ['<script type="application/ld+json">{"@type":"Product"}</script><p>Inhoud</p>', 'Inhoud'],
            'nested list' => [
                '<ul><li>een</li><li>twee<ul><li>genest</li></ul></li></ul><ol><li>eerst</li><li>dan</li></ol>',
                "- een\n- twee\n    - genest\n\n1. eerst\n2. dan",
            ],
            'indented price is no code block' => [
                '<div class="price-box"><span class="price">
                         € 7,49
                    </span></div><p>Op voorraad</p>',
                "€ 7,49\n\nOp voorraad",
            ],
            'icon-only links dropped' => [
                '<p>Deel <a href="https://example.org/share"><svg><path d="M0"/></svg></a><a href="/wishlist"> </a><a href="/compare"><span aria-hidden="true">+</span></a><a href="/zoom"><img src="/media/zoom.svg" alt=""></a> hier</p>',
                'Deel hier',
            ],
            'image link with aria-label gets that as text' => [
                '<ul><li><a href="/merk/a" aria-label="Merk A onderdelen"><img src="/media/a.webp" alt=""></a></li><li><a href="/merk/b" title="Merk B"><svg></svg></a></li></ul>',
                "- [Merk A onderdelen](https://shop.example.com/merk/a)\n- [Merk B](https://shop.example.com/merk/b)",
            ],
            'empty list items and lists dropped' => [
                '<p>Voor</p><ul><li><a href="/x"><img src="/media/x.webp" alt=""></a></li><li>Blijft</li><li> </li></ul><ul><li><a href="/y"></a></li><li><button>Meer</button></li></ul><p>Na</p>',
                "Voor\n\n- Blijft\n\nNa",
            ],
            'spaces inside link text move outside' => [
                '<p>Zie<a href="/waarborg"> Veilig kopen </a>en <a href="/reviews"><span> 4,8 </span><span>Google</span> </a>nu</p>',
                'Zie [Veilig kopen](https://shop.example.com/waarborg) en [4,8 Google](https://shop.example.com/reviews) nu',
            ],
            'link around an image with alt kept' => [
                '<p><a href="/stoel.html"><img src="/media/a.jpg" alt="Stoel"></a></p>',
                '[![Stoel](https://shop.example.com/media/a.jpg)](https://shop.example.com/stoel.html)',
            ],
            'skip links removed' => [
                '<a href="#slider-end" class="sr-only focus:not-sr-only">Carrousel overslaan</a><a class="action skip gallery-next-area" href="#gallery-next">Naar het einde van de galerij</a><p>Product</p><span id="slider-end"></span>',
                'Product',
            ],
            'Hyvä product list: the add-to-cart form stays, its controls go' => [
                "<ol class=\"products\">\n<li>\n    <form method=\"post\" action=\"/checkout/cart/add\" class=\"product-item\">\n        <input type=\"hidden\" name=\"product\" value=\"1\">\n        <div><a href=\"/pomp.html\"><img src=\"/pomp.jpg\" alt=\"Pomp\"></a></div>\n        <div>\n            <div><span>Op voorraad</span></div>\n            <div><a class=\"product-item-link\" href=\"/pomp.html\">Pomp</a></div>\n            <div><span>€ 7,49</span></div>\n        </div>\n        <button type=\"submit\">In winkelwagen</button>\n    </form>\n</li>\n</ol>",
                "1. [![Pomp](https://shop.example.com/pomp.jpg)](https://shop.example.com/pomp.html)\n\n    Op voorraad\n\n    [Pomp](https://shop.example.com/pomp.html)\n\n    € 7,49",
            ],
            'Alpine @-attribute with an arrow function' => [
                '<div id="review-form" x-data="{ open: false }" @click.window="if (a > b) { $nextTick(() => $refs.body.focus()) }" @hashchange.window="open = true"><p>Schrijf een review</p><img src="/a.jpg" alt="Bel @ ons" title="x @click=y"></div>',
                "Schrijf een review\n\n![Bel @ ons](https://shop.example.com/a.jpg \"x @click=y\")",
            ],
            'label of a removed control removed' => [
                '<p>Prijs</p><label for="qty">Aantal</label><input id="qty" name="qty" type="number"><label><input type="checkbox" name="gift"> Cadeauverpakking</label><label for="elsewhere">Blijft</label><p>Einde</p>',
                "Prijs\n\nBlijft\n\nEinde",
            ],
        ];
    }

    #[DataProvider('cases')]
    public function testConversion(string $html, string $expected): void
    {
        $page = PageExtractor::extract('<html><body><main>' . $html . '</main></body></html>', 'main, body', Settings::DEFAULT_REMOVE_SELECTORS, 'https://shop.example.com/');

        self::assertNotNull($page);
        self::assertSame($expected, rtrim(MarkdownRenderer::render($page, false, false), "\n"));
    }
}
