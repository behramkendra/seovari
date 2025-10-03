const puppeteer = require('puppeteer');
const cheerio = require('cheerio');
const UserAgent = require('user-agents');
const { ProxyAgent } = require('proxy-agent');

class SerpCrawler {
    constructor(database, proxyManager, logger) {
        this.database = database;
        this.proxyManager = proxyManager;
        this.logger = logger;
        this.browser = null;
        this.userAgents = new UserAgent();
        this.countries = require('../config/countries');
    }

    async initialize() {
        try {
            this.browser = await puppeteer.launch({
                headless: 'new',
                args: [
                    '--no-sandbox',
                    '--disable-setuid-sandbox',
                    '--disable-dev-shm-usage',
                    '--disable-accelerated-2d-canvas',
                    '--no-first-run',
                    '--no-zygote',
                    '--disable-gpu',
                    '--disable-web-security',
                    '--disable-features=VizDisplayCompositor'
                ]
            });
            this.logger.info('Puppeteer browser initialized');
        } catch (error) {
            this.logger.error('Failed to initialize browser:', error);
            throw error;
        }
    }

    async search(keyword, options = {}) {
        const {
            domain = null,
            country = 'tr',
            page = 1,
            maxResults = 10
        } = options;

        const googleDomain = this.countries[country] || this.countries['tr'];
        const searchUrl = this.buildSearchUrl(keyword, googleDomain, page);

        this.logger.info(`Searching: ${keyword} on ${googleDomain}`);

        try {
            const page = await this.browser.newPage();
            
            // Set random user agent
            await page.setUserAgent(this.userAgents.toString());
            
            // Set viewport
            await page.setViewport({ width: 1366, height: 768 });

            // Set proxy if available
            const proxy = await this.proxyManager.getRandomProxy();
            if (proxy) {
                await this.setProxy(page, proxy);
            }

            // Navigate to search page
            await page.goto(searchUrl, { 
                waitUntil: 'networkidle2',
                timeout: 30000 
            });

            // Wait for results to load
            await page.waitForSelector('#search', { timeout: 10000 });

            // Get page content
            const content = await page.content();
            await page.close();

            // Parse results
            const results = this.parseSearchResults(content, keyword, domain);

            // Log successful search
            if (proxy) {
                await this.proxyManager.markProxyUsed(proxy.id, true);
            }

            return {
                keyword,
                country,
                page,
                results: results.slice(0, maxResults),
                totalResults: results.length,
                searchUrl,
                timestamp: new Date().toISOString()
            };

        } catch (error) {
            this.logger.error(`Search failed for ${keyword}:`, error);
            
            // Mark proxy as failed if used
            if (proxy) {
                await this.proxyManager.markProxyUsed(proxy.id, false);
            }
            
            throw error;
        }
    }

    async checkRank(keyword, domain, options = {}) {
        const {
            country = 'tr',
            maxPages = 5
        } = options;

        this.logger.info(`Checking rank for: ${keyword} -> ${domain} in ${country}`);

        for (let page = 1; page <= maxPages; page++) {
            try {
                const searchResults = await this.search(keyword, {
                    domain,
                    country,
                    page,
                    maxResults: 100
                });

                // Look for domain in results
                const domainRank = this.findDomainInResults(searchResults.results, domain);
                
                if (domainRank) {
                    return {
                        keyword,
                        domain,
                        rank: domainRank.position,
                        page: domainRank.page,
                        url: domainRank.url,
                        position: domainRank.position,
                        country,
                        found: true
                    };
                }

                // Add delay between pages
                await this.delay(2000);

            } catch (error) {
                this.logger.error(`Failed to check page ${page} for ${keyword}:`, error);
                if (page === maxPages) {
                    throw error;
                }
            }
        }

        return {
            keyword,
            domain,
            rank: null,
            page: maxPages,
            url: null,
            position: null,
            country,
            found: false
        };
    }

    buildSearchUrl(keyword, googleDomain, page = 1) {
        const start = (page - 1) * 10;
        const encodedKeyword = encodeURIComponent(keyword);
        return `https://${googleDomain}/search?q=${encodedKeyword}&start=${start}&num=10`;
    }

    parseSearchResults(html, keyword, targetDomain = null) {
        const $ = cheerio.load(html);
        const results = [];

        // Parse organic results
        $('#search .g').each((index, element) => {
            const $element = $(element);
            const titleElement = $element.find('h3');
            const linkElement = $element.find('a[href]');
            const snippetElement = $element.find('.VwiC3b, .s3v9rd, .st');

            if (titleElement.length && linkElement.length) {
                const title = titleElement.text().trim();
                const url = linkElement.attr('href');
                const snippet = snippetElement.text().trim();

                // Skip if URL is not valid
                if (!url || url.startsWith('/search') || url.startsWith('/url?q=')) {
                    return;
                }

                // Clean URL
                const cleanUrl = this.cleanUrl(url);
                if (!cleanUrl) return;

                const result = {
                    position: index + 1,
                    title,
                    url: cleanUrl,
                    snippet,
                    domain: this.extractDomain(cleanUrl),
                    isTarget: targetDomain ? cleanUrl.includes(targetDomain) : false,
                    type: 'organic'
                };

                results.push(result);
            }
        });

        // Parse featured snippets
        $('.g .g .g').each((index, element) => {
            const $element = $(element);
            const titleElement = $element.find('h3');
            const linkElement = $element.find('a[href]');
            const snippetElement = $element.find('.VwiC3b, .s3v9rd, .st');

            if (titleElement.length && linkElement.length) {
                const title = titleElement.text().trim();
                const url = linkElement.attr('href');
                const snippet = snippetElement.text().trim();

                if (url && !url.startsWith('/search')) {
                    const cleanUrl = this.cleanUrl(url);
                    if (cleanUrl) {
                        results.push({
                            position: results.length + 1,
                            title,
                            url: cleanUrl,
                            snippet,
                            domain: this.extractDomain(cleanUrl),
                            isTarget: targetDomain ? cleanUrl.includes(targetDomain) : false,
                            type: 'featured_snippet'
                        });
                    }
                }
            }
        });

        return results;
    }

    findDomainInResults(results, domain) {
        for (const result of results) {
            if (result.url.includes(domain) || result.domain.includes(domain)) {
                return result;
            }
        }
        return null;
    }

    cleanUrl(url) {
        try {
            // Remove Google redirect
            if (url.startsWith('/url?q=')) {
                const match = url.match(/\/url\?q=([^&]+)/);
                if (match) {
                    url = decodeURIComponent(match[1]);
                }
            }

            // Validate URL
            new URL(url);
            return url;
        } catch (error) {
            return null;
        }
    }

    extractDomain(url) {
        try {
            return new URL(url).hostname.replace('www.', '');
        } catch (error) {
            return '';
        }
    }

    async setProxy(page, proxy) {
        try {
            const proxyUrl = `http://${proxy.username}:${proxy.password}@${proxy.host}:${proxy.port}`;
            await page.authenticate({
                username: proxy.username,
                password: proxy.password
            });
            
            // Set proxy for requests
            await page.setExtraHTTPHeaders({
                'Proxy-Authorization': `Basic ${Buffer.from(`${proxy.username}:${proxy.password}`).toString('base64')}`
            });
        } catch (error) {
            this.logger.error('Failed to set proxy:', error);
        }
    }

    delay(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }

    async close() {
        if (this.browser) {
            await this.browser.close();
            this.logger.info('Browser closed');
        }
    }
}

module.exports = SerpCrawler;

