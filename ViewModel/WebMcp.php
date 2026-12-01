<?php

/**
 * Agent Ready for Magento 2
 *
 * @copyright  (C) 2026 Hans Kuijpers <https://hkweb.nl>
 * @license    GPL-2.0-or-later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Hans2103\AgentReady\ViewModel;

use Hans2103\AgentReady\Model\Config;
use Hans2103\AgentReady\Model\WebMcpTools;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The configuration of the WebMCP script at the end of the body.
 *
 * @since  26.49.0
 */
class WebMcp implements ArgumentInterface
{
    /**
     * @param   Config                 $config        The module settings
     * @param   UrlInterface           $url           The frontend URL builder
     * @param   StoreManagerInterface  $storeManager  The store manager
     * @param   Json                   $json          The JSON serializer
     *
     * @since   26.49.0
     */
    public function __construct(
        private readonly Config $config,
        private readonly UrlInterface $url,
        private readonly StoreManagerInterface $storeManager,
        private readonly Json $json,
    ) {
    }

    /**
     * The tool configuration as JSON, or null when no tool is on.
     *
     * @return  string|null
     *
     * @since   26.49.0
     */
    public function getConfigJson(): ?string
    {
        $settings = $this->config->settings();

        if (!$settings->webMcp) {
            return null;
        }

        $store = $this->storeManager->getStore();
        $name  = (string) $store->getFrontendName();
        $tools = WebMcpTools::build($settings, $this->url->getUrl('catalogsearch/result'), $name !== '' ? $name : (string) $store->getName());

        return $tools === null ? null : (string) $this->json->serialize($tools);
    }
}
