const mysql = require('mysql2/promise');

class Database {
    constructor() {
        this.connection = null;
        this.config = {
            host: process.env.DB_HOST || 'localhost',
            port: process.env.DB_PORT || 3306,
            user: process.env.DB_USERNAME || 'seovari_user',
            password: process.env.DB_PASSWORD || 'SecurePassword123!',
            database: process.env.DB_DATABASE || 'seovari_db',
            charset: 'utf8mb4',
            timezone: '+00:00',
            acquireTimeout: 60000,
            timeout: 60000,
            reconnect: true
        };
    }

    async connect() {
        try {
            this.connection = await mysql.createConnection(this.config);
            console.log('Database connected successfully');
        } catch (error) {
            console.error('Database connection failed:', error);
            throw error;
        }
    }

    async disconnect() {
        if (this.connection) {
            await this.connection.end();
            console.log('Database disconnected');
        }
    }

    async query(sql, params = []) {
        if (!this.connection) {
            throw new Error('Database not connected');
        }

        try {
            const [rows, fields] = await this.connection.execute(sql, params);
            return [rows, fields];
        } catch (error) {
            console.error('Database query error:', error);
            throw error;
        }
    }

    async getConnection() {
        if (!this.connection) {
            await this.connect();
        }
        return this.connection;
    }

    async testConnection() {
        try {
            await this.query('SELECT 1');
            return true;
        } catch (error) {
            console.error('Database connection test failed:', error);
            return false;
        }
    }

    async getStats() {
        try {
            const [rows] = await this.query(`
                SELECT 
                    (SELECT COUNT(*) FROM users) as total_users,
                    (SELECT COUNT(*) FROM projects) as total_projects,
                    (SELECT COUNT(*) FROM keywords) as total_keywords,
                    (SELECT COUNT(*) FROM seo_reports) as total_reports,
                    (SELECT COUNT(*) FROM proxies WHERE is_active = 1) as active_proxies,
                    (SELECT COUNT(*) FROM rankings) as total_rankings
            `);
            
            return rows[0];
        } catch (error) {
            console.error('Failed to get database stats:', error);
            return null;
        }
    }

    async logActivity(userId, action, description, metadata = null) {
        try {
            const query = `
                INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent, metadata)
                VALUES (?, ?, ?, ?, ?, ?)
            `;
            
            await this.query(query, [
                userId,
                action,
                description,
                '127.0.0.1', // SERP crawler IP
                'SEO Vari SERP Crawler/1.0.0',
                metadata ? JSON.stringify(metadata) : null
            ]);
        } catch (error) {
            console.error('Failed to log activity:', error);
        }
    }

    async saveRanking(keywordId, rank, page, url, searchDate = new Date()) {
        try {
            const query = `
                INSERT INTO rankings (keyword_id, rank, page, url, search_date)
                VALUES (?, ?, ?, ?, ?)
            `;
            
            await this.query(query, [keywordId, rank, page, url, searchDate]);
        } catch (error) {
            console.error('Failed to save ranking:', error);
        }
    }

    async updateKeywordRank(keywordId, currentRank, bestRank = null, worstRank = null) {
        try {
            const query = `
                UPDATE keywords 
                SET current_rank = ?, best_rank = ?, worst_rank = ?, updated_at = NOW()
                WHERE id = ?
            `;
            
            await this.query(query, [currentRank, bestRank, worstRank, keywordId]);
        } catch (error) {
            console.error('Failed to update keyword rank:', error);
        }
    }

    async getKeywordById(keywordId) {
        try {
            const [rows] = await this.query(`
                SELECT k.*, p.domain, p.target_country, p.user_id
                FROM keywords k
                JOIN projects p ON k.project_id = p.id
                WHERE k.id = ?
            `, [keywordId]);
            
            return rows[0] || null;
        } catch (error) {
            console.error('Failed to get keyword:', error);
            return null;
        }
    }

    async getProjectById(projectId) {
        try {
            const [rows] = await this.query(`
                SELECT * FROM projects WHERE id = ?
            `, [projectId]);
            
            return rows[0] || null;
        } catch (error) {
            console.error('Failed to get project:', error);
            return null;
        }
    }

    async getUserById(userId) {
        try {
            const [rows] = await this.query(`
                SELECT * FROM users WHERE id = ?
            `, [userId]);
            
            return rows[0] || null;
        } catch (error) {
            console.error('Failed to get user:', error);
            return null;
        }
    }

    async createAlert(userId, keywordId, type, title, message) {
        try {
            const query = `
                INSERT INTO alerts (user_id, keyword_id, type, title, message, is_read, email_sent)
                VALUES (?, ?, ?, ?, ?, 0, 0)
            `;
            
            const [result] = await this.query(query, [userId, keywordId, type, title, message]);
            return result.insertId;
        } catch (error) {
            console.error('Failed to create alert:', error);
            return null;
        }
    }

    async getActiveKeywords(limit = 100) {
        try {
            const [rows] = await this.query(`
                SELECT k.*, p.domain, p.target_country, p.user_id
                FROM keywords k
                JOIN projects p ON k.project_id = p.id
                WHERE k.is_active = 1 AND p.is_active = 1
                ORDER BY k.updated_at ASC
                LIMIT ?
            `, [limit]);
            
            return rows;
        } catch (error) {
            console.error('Failed to get active keywords:', error);
            return [];
        }
    }

    async getKeywordsForProject(projectId) {
        try {
            const [rows] = await this.query(`
                SELECT * FROM keywords 
                WHERE project_id = ? AND is_active = 1
                ORDER BY created_at DESC
            `, [projectId]);
            
            return rows;
        } catch (error) {
            console.error('Failed to get keywords for project:', error);
            return [];
        }
    }
}

module.exports = Database;

