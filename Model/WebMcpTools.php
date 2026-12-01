<?php

/**
 * Agent Ready for Magento 2
 *
 * @copyright  (C) 2026 Hans Kuijpers <https://hkweb.nl>
 * @license    GPL-2.0-or-later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Hans2103\AgentReady\Model;

/**
 * The configuration the WebMCP script reads from its data-config attribute: which tools to
 * register and what they need. Null when no tool is on.
 *
 * @since  26.49.0
 */
final class WebMcpTools
{
    /**
     * @param   Settings  $settings   The store view settings
     * @param   string    $searchUrl  Absolute URL of the catalog search results page
     * @param   string    $storeName  Name of the store, used in the tool descriptions
     *
     * @return  array{tools: array<string, array<string, string>>}|null
     *
     * @since   26.49.0
     */
    public static function build(Settings $settings, string $searchUrl, string $storeName): ?array
    {
        if (!$settings->webMcp) {
            return null;
        }

        $tools = [];

        if ($settings->webMcpSearch && $searchUrl !== '') {
            $tools['search_products'] = [
                'url'      => $searchUrl,
                'param'    => 'q',
                'selector' => $settings->webMcpResultSelector(),
                'store'    => trim($storeName),
            ];
        }

        return $tools === [] ? null : ['tools' => $tools];
    }
}
