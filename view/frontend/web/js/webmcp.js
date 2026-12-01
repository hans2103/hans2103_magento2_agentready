/**
 * Agent Ready for Magento 2: WebMCP tools.
 *
 * Registers the shop's tools with the WebMCP API (document.modelContext, or
 * navigator.modelContext in older Chrome builds), so an AI agent in the visitor's browser can
 * call them. Browsers without WebMCP skip everything. The configuration comes from the
 * data-config attribute of this script tag (see ViewModel/WebMcp).
 *
 * @copyright  (C) 2026 Hans Kuijpers <https://hkweb.nl>
 * @license    GPL-2.0-or-later; see LICENSE.txt
 */
(() => {
    'use strict';

    const script = document.currentScript;
    const modelContext = document.modelContext || navigator.modelContext;

    if (!script || !modelContext || typeof modelContext.registerTool !== 'function') {
        return;
    }

    let config;

    try {
        config = JSON.parse(script.dataset.config || '{}');
    } catch (e) {
        return;
    }

    const tools = config.tools || {};
    const controller = new AbortController();
    const MAX_RESULTS = 50;

    /**
     * Text content with collapsed white space.
     *
     * @param {Element|null} element
     * @returns {string}
     */
    const text = (element) => (element ? element.textContent.replace(/\s+/g, ' ').trim() : '');

    /**
     * The products on a search results page.
     *
     * @param {Document} doc       The parsed results page
     * @param {string}   selector  Selector of the product name link
     * @param {URL}      base      URL of the results page, to resolve relative links
     * @param {number}   limit     Maximum number of products
     * @returns {Array<{name: string, url: string, price: (number|null)}>}
     */
    const products = (doc, selector, base, limit) => {
        const found = [];
        const seen = new Set();

        for (const link of doc.querySelectorAll(selector)) {
            const href = link.getAttribute('href');

            if (!href) {
                continue;
            }

            const url = new URL(href, base).href;

            if (seen.has(url)) {
                continue;
            }

            seen.add(url);

            const item = link.closest('.product-item') || link.parentElement;
            const price = item
                ? item.querySelector('[data-price-type="finalPrice"][data-price-amount], [data-price-amount]')
                : null;
            const amount = price ? Number.parseFloat(price.getAttribute('data-price-amount')) : Number.NaN;

            found.push({
                name: text(link) || link.getAttribute('aria-label') || link.getAttribute('title') || '',
                url,
                price: Number.isFinite(amount) ? amount : null,
            });

            if (found.length >= limit) {
                break;
            }
        }

        return found;
    };

    /**
     * Register one tool. registerTool() returns a Promise in current builds; older builds
     * return nothing or throw when the name is taken.
     *
     * @param {object} tool
     */
    const register = (tool) => {
        try {
            Promise.resolve(modelContext.registerTool(tool, { signal: controller.signal })).catch(() => {});
        } catch (e) {
            // A tool with this name already exists, or the API rejected the definition.
        }
    };

    if (tools.search_products) {
        const search = tools.search_products;
        const store = search.store ? ` of ${search.store}` : '';

        register({
            name: 'search_products',
            description: `Search the product catalog${store}. Returns the products found with their name, `
                + 'product page URL and price (including VAT, in the shop currency). '
                + 'Search by product name, brand, part number or appliance model number.',
            inputSchema: {
                type: 'object',
                properties: {
                    query: {
                        type: 'string',
                        description: 'What to search for, e.g. a product name, brand, part number or appliance model number.',
                    },
                    limit: {
                        type: 'integer',
                        description: `Maximum number of products to return (1-${MAX_RESULTS}, default 10).`,
                        minimum: 1,
                        maximum: MAX_RESULTS,
                    },
                },
                required: ['query'],
            },
            annotations: { readOnlyHint: true },
            async execute(input, options) {
                const query = String((input && input.query) || '').trim();
                const limit = Math.min(Math.max(Number.parseInt(input && input.limit, 10) || 10, 1), MAX_RESULTS);

                if (query === '') {
                    return { error: 'query is empty' };
                }

                const url = new URL(search.url, document.baseURI);
                url.searchParams.set(search.param || 'q', query);

                const response = await fetch(url, {
                    credentials: 'same-origin',
                    headers: { Accept: 'text/html' },
                    signal: options && options.signal,
                });

                if (!response.ok) {
                    return { query, url: url.href, error: `HTTP ${response.status}` };
                }

                const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                const results = products(doc, search.selector || 'a.product-item-link', new URL(response.url || url.href), limit);

                return { query, url: url.href, count: results.length, results };
            },
        });
    }

    window.addEventListener('pagehide', (event) => {
        if (!event.persisted) {
            controller.abort();
        }
    });
})();
