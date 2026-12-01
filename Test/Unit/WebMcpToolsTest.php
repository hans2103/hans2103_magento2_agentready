<?php

/**
 * Agent Ready for Magento 2
 *
 * @copyright  (C) 2026 Hans Kuijpers <https://hkweb.nl>
 * @license    GPL-2.0-or-later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Hans2103\AgentReady\Test\Unit;

use Hans2103\AgentReady\Model\Settings;
use Hans2103\AgentReady\Model\WebMcpTools;
use PHPUnit\Framework\TestCase;

final class WebMcpToolsTest extends TestCase
{
    private const SEARCH = 'https://shop.example.com/catalogsearch/result/';

    public function testOffByDefault(): void
    {
        self::assertNull(WebMcpTools::build(new Settings(), self::SEARCH, 'Shop'));
    }

    public function testSearchTool(): void
    {
        self::assertSame(
            ['tools' => ['search_products' => [
                'url'      => self::SEARCH,
                'param'    => 'q',
                'selector' => 'a.product-item-link',
                'store'    => 'Shop',
            ]]],
            WebMcpTools::build(new Settings(webMcp: true), self::SEARCH, ' Shop '),
        );
    }

    public function testCustomSelectorAndEmptyFallback(): void
    {
        $custom = WebMcpTools::build(new Settings(webMcp: true, webMcpResultSelector: ' .result a '), self::SEARCH, 'Shop');
        $empty  = WebMcpTools::build(new Settings(webMcp: true, webMcpResultSelector: '  '), self::SEARCH, 'Shop');

        self::assertSame('.result a', $custom['tools']['search_products']['selector'] ?? null);
        self::assertSame(Settings::DEFAULT_RESULT_SELECTOR, $empty['tools']['search_products']['selector'] ?? null);
    }

    public function testNullWhenNoToolIsOn(): void
    {
        self::assertNull(WebMcpTools::build(new Settings(webMcp: true, webMcpSearch: false), self::SEARCH, 'Shop'));
        self::assertNull(WebMcpTools::build(new Settings(webMcp: true), '', 'Shop'));
    }
}
