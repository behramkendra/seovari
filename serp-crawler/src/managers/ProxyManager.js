const Database = require('../database/Database');

class ProxyManager {
    constructor(database) {
        this.database = database;
        this.proxies = [];
        this.lastUpdate = null;
        this.updateInterval = 5 * 60 * 1000; // 5 minutes
    }

    async initialize() {
        await this.loadProxies();
        this.startUpdateTimer();
    }

    async loadProxies() {
        try {
            const query = `
                SELECT id, host, port, username, password, type, country, is_active, success_rate, failure_count
                FROM proxies 
                WHERE is_active = 1 
                ORDER BY success_rate DESC, failure_count ASC
            `;
            
            const [rows] = await this.database.query(query);
            this.proxies = rows;
            this.lastUpdate = new Date();
            
            console.log(`Loaded ${this.proxies.length} active proxies`);
        } catch (error) {
            console.error('Failed to load proxies:', error);
            this.proxies = [];
        }
    }

    async getRandomProxy() {
        if (this.proxies.length === 0) {
            return null;
        }

        // Filter healthy proxies (success rate > 50% and failure count < 5)
        const healthyProxies = this.proxies.filter(proxy => 
            proxy.success_rate >= 50 && proxy.failure_count < 5
        );

        if (healthyProxies.length === 0) {
            // If no healthy proxies, use any available
            const randomIndex = Math.floor(Math.random() * this.proxies.length);
            return this.proxies[randomIndex];
        }

        // Weighted random selection based on success rate
        const totalWeight = healthyProxies.reduce((sum, proxy) => sum + proxy.success_rate, 0);
        let random = Math.random() * totalWeight;

        for (const proxy of healthyProxies) {
            random -= proxy.success_rate;
            if (random <= 0) {
                return proxy;
            }
        }

        // Fallback to first healthy proxy
        return healthyProxies[0];
    }

    async markProxyUsed(proxyId, success) {
        try {
            const proxy = this.proxies.find(p => p.id === proxyId);
            if (!proxy) return;

            if (success) {
                // Increase success rate and reset failure count
                proxy.success_rate = Math.min(100, proxy.success_rate + 1);
                proxy.failure_count = 0;
            } else {
                // Increase failure count and decrease success rate
                proxy.failure_count += 1;
                proxy.success_rate = Math.max(0, proxy.success_rate - 2);
                
                // Deactivate if too many failures
                if (proxy.failure_count >= 5) {
                    proxy.is_active = 0;
                }
            }

            // Update in database
            const query = `
                UPDATE proxies 
                SET success_rate = ?, failure_count = ?, is_active = ?, last_used = NOW()
                WHERE id = ?
            `;
            
            await this.database.query(query, [
                proxy.success_rate,
                proxy.failure_count,
                proxy.is_active,
                proxyId
            ]);

            // Update local cache
            const index = this.proxies.findIndex(p => p.id === proxyId);
            if (index !== -1) {
                this.proxies[index] = proxy;
            }

        } catch (error) {
            console.error('Failed to update proxy stats:', error);
        }
    }

    async testProxy(proxyId) {
        try {
            const proxy = this.proxies.find(p => p.id === proxyId);
            if (!proxy) {
                throw new Error('Proxy not found');
            }

            const startTime = Date.now();
            
            // Test proxy by making a request to a test URL
            const testUrl = 'https://httpbin.org/ip';
            const proxyUrl = `http://${proxy.username}:${proxy.password}@${proxy.host}:${proxy.port}`;
            
            const response = await fetch(testUrl, {
                method: 'GET',
                headers: {
                    'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
                },
                // Note: In a real implementation, you would use a proper proxy library
                // This is a simplified test
            });

            const responseTime = Date.now() - startTime;
            const success = response.ok;

            // Update proxy stats
            await this.markProxyUsed(proxyId, success);

            return {
                proxyId,
                success,
                responseTime,
                status: success ? 'working' : 'failed',
                timestamp: new Date().toISOString()
            };

        } catch (error) {
            await this.markProxyUsed(proxyId, false);
            return {
                proxyId,
                success: false,
                error: error.message,
                status: 'failed',
                timestamp: new Date().toISOString()
            };
        }
    }

    async getAllProxies() {
        return this.proxies.map(proxy => ({
            id: proxy.id,
            host: proxy.host,
            port: proxy.port,
            type: proxy.type,
            country: proxy.country,
            success_rate: proxy.success_rate,
            failure_count: proxy.failure_count,
            is_active: proxy.is_active,
            status: this.getProxyStatus(proxy)
        }));
    }

    getProxyStatus(proxy) {
        if (!proxy.is_active) {
            return 'inactive';
        }
        
        if (proxy.success_rate >= 80) {
            return 'excellent';
        } else if (proxy.success_rate >= 60) {
            return 'good';
        } else if (proxy.success_rate >= 40) {
            return 'fair';
        } else {
            return 'poor';
        }
    }

    startUpdateTimer() {
        setInterval(async () => {
            await this.loadProxies();
        }, this.updateInterval);
    }

    async addProxy(proxyData) {
        try {
            const query = `
                INSERT INTO proxies (host, port, username, password, type, country, is_active, success_rate, failure_count)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            `;
            
            const result = await this.database.query(query, [
                proxyData.host,
                proxyData.port,
                proxyData.username || null,
                proxyData.password || null,
                proxyData.type || 'http',
                proxyData.country || null,
                proxyData.is_active !== undefined ? proxyData.is_active : 1,
                proxyData.success_rate || 0,
                proxyData.failure_count || 0
            ]);

            // Reload proxies to include the new one
            await this.loadProxies();

            return {
                id: result.insertId,
                ...proxyData
            };

        } catch (error) {
            throw new Error(`Failed to add proxy: ${error.message}`);
        }
    }

    async updateProxy(proxyId, updateData) {
        try {
            const fields = [];
            const values = [];

            Object.keys(updateData).forEach(key => {
                if (updateData[key] !== undefined) {
                    fields.push(`${key} = ?`);
                    values.push(updateData[key]);
                }
            });

            if (fields.length === 0) {
                throw new Error('No fields to update');
            }

            values.push(proxyId);

            const query = `
                UPDATE proxies 
                SET ${fields.join(', ')}
                WHERE id = ?
            `;
            
            await this.database.query(query, values);

            // Reload proxies to reflect changes
            await this.loadProxies();

            return true;

        } catch (error) {
            throw new Error(`Failed to update proxy: ${error.message}`);
        }
    }

    async deleteProxy(proxyId) {
        try {
            const query = 'DELETE FROM proxies WHERE id = ?';
            await this.database.query(query, [proxyId]);

            // Reload proxies to reflect changes
            await this.loadProxies();

            return true;

        } catch (error) {
            throw new Error(`Failed to delete proxy: ${error.message}`);
        }
    }
}

module.exports = ProxyManager;

