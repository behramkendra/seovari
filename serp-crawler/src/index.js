const express = require('express');
const cors = require('cors');
const helmet = require('helmet');
const rateLimit = require('express-rate-limit');
const winston = require('winston');
const SerpCrawler = require('./crawler/SerpCrawler');
const Database = require('./database/Database');
const ProxyManager = require('./managers/ProxyManager');

// Initialize logger
const logger = winston.createLogger({
    level: 'info',
    format: winston.format.combine(
        winston.format.timestamp(),
        winston.format.errors({ stack: true }),
        winston.format.json()
    ),
    defaultMeta: { service: 'serp-crawler' },
    transports: [
        new winston.transports.File({ filename: 'logs/error.log', level: 'error' }),
        new winston.transports.File({ filename: 'logs/combined.log' }),
        new winston.transports.Console({
            format: winston.format.simple()
        })
    ]
});

// Initialize Express app
const app = express();
const PORT = process.env.PORT || 3001;

// Middleware
app.use(helmet());
app.use(cors());
app.use(express.json({ limit: '10mb' }));
app.use(express.urlencoded({ extended: true }));

// Rate limiting
const limiter = rateLimit({
    windowMs: 15 * 60 * 1000, // 15 minutes
    max: 100, // limit each IP to 100 requests per windowMs
    message: 'Too many requests from this IP, please try again later.'
});
app.use('/api/', limiter);

// Initialize services
let database, proxyManager, serpCrawler;

async function initializeServices() {
    try {
        // Initialize database
        database = new Database();
        await database.connect();
        logger.info('Database connected successfully');

        // Initialize proxy manager
        proxyManager = new ProxyManager(database);
        await proxyManager.initialize();
        logger.info('Proxy manager initialized');

        // Initialize SERP crawler
        serpCrawler = new SerpCrawler(database, proxyManager, logger);
        logger.info('SERP crawler initialized');

    } catch (error) {
        logger.error('Failed to initialize services:', error);
        process.exit(1);
    }
}

// Health check endpoint
app.get('/health', (req, res) => {
    res.json({
        status: 'ok',
        timestamp: new Date().toISOString(),
        version: '1.0.0',
        services: {
            database: database ? 'connected' : 'disconnected',
            proxyManager: proxyManager ? 'initialized' : 'not initialized',
            serpCrawler: serpCrawler ? 'initialized' : 'not initialized'
        }
    });
});

// Search endpoint
app.post('/api/search', async (req, res) => {
    try {
        const { keyword, domain, country = 'tr', page = 1, maxResults = 10 } = req.body;

        if (!keyword) {
            return res.status(400).json({
                success: false,
                message: 'Keyword is required'
            });
        }

        logger.info(`Search request: ${keyword} for ${domain} in ${country}`);

        const results = await serpCrawler.search(keyword, {
            domain,
            country,
            page,
            maxResults
        });

        res.json({
            success: true,
            data: results
        });

    } catch (error) {
        logger.error('Search error:', error);
        res.status(500).json({
            success: false,
            message: 'Search failed',
            error: error.message
        });
    }
});

// Rank check endpoint
app.post('/api/check-rank', async (req, res) => {
    try {
        const { keyword, domain, country = 'tr', maxPages = 5 } = req.body;

        if (!keyword || !domain) {
            return res.status(400).json({
                success: false,
                message: 'Keyword and domain are required'
            });
        }

        logger.info(`Rank check request: ${keyword} for ${domain} in ${country}`);

        const rank = await serpCrawler.checkRank(keyword, domain, {
            country,
            maxPages
        });

        res.json({
            success: true,
            data: {
                keyword,
                domain,
                rank: rank.rank,
                page: rank.page,
                url: rank.url,
                position: rank.position,
                country
            }
        });

    } catch (error) {
        logger.error('Rank check error:', error);
        res.status(500).json({
            success: false,
            message: 'Rank check failed',
            error: error.message
        });
    }
});

// Bulk rank check endpoint
app.post('/api/bulk-check-rank', async (req, res) => {
    try {
        const { keywords, domain, country = 'tr', maxPages = 5 } = req.body;

        if (!keywords || !Array.isArray(keywords) || keywords.length === 0) {
            return res.status(400).json({
                success: false,
                message: 'Keywords array is required'
            });
        }

        if (!domain) {
            return res.status(400).json({
                success: false,
                message: 'Domain is required'
            });
        }

        logger.info(`Bulk rank check request: ${keywords.length} keywords for ${domain} in ${country}`);

        const results = [];
        for (const keyword of keywords) {
            try {
                const rank = await serpCrawler.checkRank(keyword, domain, {
                    country,
                    maxPages
                });
                results.push({
                    keyword,
                    rank: rank.rank,
                    page: rank.page,
                    url: rank.url,
                    position: rank.position
                });
            } catch (error) {
                logger.error(`Failed to check rank for keyword: ${keyword}`, error);
                results.push({
                    keyword,
                    rank: null,
                    error: error.message
                });
            }
        }

        res.json({
            success: true,
            data: {
                results,
                total: keywords.length,
                successful: results.filter(r => r.rank !== null).length,
                failed: results.filter(r => r.rank === null).length
            }
        });

    } catch (error) {
        logger.error('Bulk rank check error:', error);
        res.status(500).json({
            success: false,
            message: 'Bulk rank check failed',
            error: error.message
        });
    }
});

// Proxy management endpoints
app.get('/api/proxies', async (req, res) => {
    try {
        const proxies = await proxyManager.getAllProxies();
        res.json({
            success: true,
            data: proxies
        });
    } catch (error) {
        logger.error('Get proxies error:', error);
        res.status(500).json({
            success: false,
            message: 'Failed to get proxies',
            error: error.message
        });
    }
});

app.post('/api/proxies/test', async (req, res) => {
    try {
        const { proxyId } = req.body;
        const result = await proxyManager.testProxy(proxyId);
        res.json({
            success: true,
            data: result
        });
    } catch (error) {
        logger.error('Test proxy error:', error);
        res.status(500).json({
            success: false,
            message: 'Failed to test proxy',
            error: error.message
        });
    }
});

// Error handling middleware
app.use((error, req, res, next) => {
    logger.error('Unhandled error:', error);
    res.status(500).json({
        success: false,
        message: 'Internal server error',
        error: process.env.NODE_ENV === 'development' ? error.message : 'Something went wrong'
    });
});

// 404 handler
app.use('*', (req, res) => {
    res.status(404).json({
        success: false,
        message: 'Endpoint not found'
    });
});

// Graceful shutdown
process.on('SIGTERM', async () => {
    logger.info('SIGTERM received, shutting down gracefully');
    if (database) {
        await database.disconnect();
    }
    process.exit(0);
});

process.on('SIGINT', async () => {
    logger.info('SIGINT received, shutting down gracefully');
    if (database) {
        await database.disconnect();
    }
    process.exit(0);
});

// Start server
async function startServer() {
    await initializeServices();
    
    app.listen(PORT, '0.0.0.0', () => {
        logger.info(`SERP Crawler server running on port ${PORT}`);
        console.log(`🚀 SERP Crawler server running on http://localhost:${PORT}`);
    });
}

startServer().catch(error => {
    logger.error('Failed to start server:', error);
    process.exit(1);
});

