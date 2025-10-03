# SEO Vari - SEO Analiz ve Sıra Takip Platformu

SEO Vari, SEO uzmanları, ajanslar, web site sahipleri ve e-ticaret işletmeleri için geliştirilmiş, tamamen kendi altyapısına sahip, ücretsiz API bağımlılığı olmayan, otomatik çalışan bir **SEO Analiz ve Sıra Takip Platformu**dur.

## 🎯 Özellikler

### ✅ Tamamlanan Özellikler

- **Kapsamlı SEO Analizi**: 9 farklı analyzer ile detaylı SEO analizi
- **Anahtar Kelime Takibi**: Google sıralamalarını otomatik takip
- **Çoklu Ülke Desteği**: 16+ farklı ülke için Google arama sonuçları
- **Detaylı Raporlar**: PDF ve Excel formatında raporlar
- **Kullanıcı Yönetimi**: JWT tabanlı güvenli kimlik doğrulama
- **Kredi Sistemi**: Kullanım bazlı kredi sistemi
- **Bildirim Sistemi**: Rank değişikliği bildirimleri
- **Admin Paneli**: Kapsamlı yönetim arayüzü
- **API**: RESTful API ile entegrasyon
- **Responsive Tasarım**: Mobil uyumlu modern arayüz

### 🔧 Teknik Özellikler

- **Backend**: Laravel 11 + PHP 8.3
- **Frontend**: Next.js 15 + React 18 + TypeScript
- **SERP Crawler**: Node.js + Puppeteer
- **Veritabanı**: MySQL 8.0
- **Web Server**: Nginx
- **Deployment**: Ubuntu 22.04 + Systemd

## 🚀 Kurulum

### Gereksinimler

- Ubuntu 22.04 LTS
- PHP 8.3+
- Node.js 18+
- MySQL 8.0+
- Composer
- NPM
- Nginx

### Otomatik Kurulum

```bash
# Repository'yi klonlayın
git clone https://github.com/yourusername/seovari.git
cd seovari

# Kurulum scriptini çalıştırın
chmod +x scripts/install.sh
./scripts/install.sh
```

### Manuel Kurulum

#### 1. Sistem Güncellemesi
```bash
sudo apt update && sudo apt upgrade -y
```

#### 2. Gerekli Paketleri Yükleyin
```bash
sudo apt install -y nginx mysql-server php8.3 php8.3-fpm php8.3-mysql \
  php8.3-xml php8.3-mbstring php8.3-curl nodejs npm composer
```

#### 3. Veritabanını Yapılandırın
```bash
sudo mysql
CREATE DATABASE seovari_db;
CREATE USER 'seovari_user'@'localhost' IDENTIFIED BY 'SecurePassword123!';
GRANT ALL PRIVILEGES ON seovari_db.* TO 'seovari_user'@'localhost';
FLUSH PRIVILEGES;
```

#### 4. Backend Kurulumu
```bash
cd backend
composer install
cp env.example .env
php artisan key:generate
php artisan migrate
php artisan serve --host=0.0.0.0 --port=8000
```

#### 5. Frontend Kurulumu
```bash
cd frontend
npm install
npm run build
npm start
```

#### 6. SERP Crawler Kurulumu
```bash
cd serp-crawler
npm install
node src/index.js
```

## 📁 Proje Yapısı

```
seovari/
├── backend/                 # Laravel 11 Backend
│   ├── app/
│   │   ├── Http/Controllers/Api/
│   │   ├── Models/
│   │   └── Services/SeoAnalyzer/
│   ├── database/migrations/
│   ├── routes/
│   └── config/
├── frontend/                # Next.js 15 Frontend
│   ├── app/
│   ├── components/
│   ├── lib/
│   └── store/
├── serp-crawler/            # Node.js SERP Crawler
│   ├── src/
│   │   ├── crawler/
│   │   ├── managers/
│   │   ├── database/
│   │   └── utils/
│   └── logs/
├── deployment/              # Deployment Dosyaları
│   ├── nginx.conf
│   └── *.service
├── scripts/                 # Yardımcı Scriptler
│   ├── install.sh
│   ├── update.sh
│   ├── backup.sh
│   └── restore.sh
└── README.md
```

## 🔧 Yapılandırma

### Backend (.env)
```env
APP_NAME="SEO Vari"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=seovari_db
DB_USERNAME=seovari_user
DB_PASSWORD=SecurePassword123!

SERP_CRAWLER_URL=http://localhost:3001
DEFAULT_CREDITS=1000
MAX_PROJECTS_PER_USER=10
MAX_KEYWORDS_PER_PROJECT=100
```

### Frontend (.env.local)
```env
NEXT_PUBLIC_API_URL=http://localhost:8000/api
NEXT_PUBLIC_SERP_CRAWLER_URL=http://localhost:3001/api
```

### SERP Crawler (.env)
```env
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=seovari_db
DB_USERNAME=seovari_user
DB_PASSWORD=SecurePassword123!

PORT=3001
NODE_ENV=production
```

## 🚀 Deployment

### Systemd Servisleri

```bash
# Servisleri etkinleştirin
sudo systemctl enable seovari-backend
sudo systemctl enable seovari-frontend
sudo systemctl enable seovari-crawler
sudo systemctl enable nginx

# Servisleri başlatın
sudo systemctl start seovari-backend
sudo systemctl start seovari-frontend
sudo systemctl start seovari-crawler
sudo systemctl restart nginx
```

### Nginx Yapılandırması

```nginx
server {
    listen 80;
    server_name yourdomain.com;
    
    location /api {
        proxy_pass http://127.0.0.1:8000;
    }
    
    location /crawler {
        rewrite ^/crawler/(.*)$ /$1 break;
        proxy_pass http://127.0.0.1:3001;
    }
    
    location / {
        proxy_pass http://127.0.0.1:3000;
    }
}
```

## 📊 API Kullanımı

### Authentication
```bash
# Register
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Test User","email":"test@example.com","password":"password123","password_confirmation":"password123"}'

# Login
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password123"}'
```

### Projects
```bash
# Create Project
curl -X POST http://localhost:8000/api/projects \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{"name":"My Website","domain":"example.com","target_country":"tr"}'
```

### Keywords
```bash
# Add Keyword
curl -X POST http://localhost:8000/api/projects/1/keywords \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{"keyword":"seo tools","search_volume":1000,"difficulty":50}'
```

### SEO Analysis
```bash
# Analyze URL
curl -X POST http://localhost:8000/api/projects/1/analyze \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{"url":"https://example.com"}'
```

## 🔧 Yönetim

### Backup
```bash
./scripts/backup.sh
```

### Restore
```bash
./scripts/restore.sh /path/to/backup.tar.gz
```

### Update
```bash
./scripts/update.sh
```

### Logs
```bash
# Backend logs
sudo journalctl -u seovari-backend -f

# Frontend logs
sudo journalctl -u seovari-frontend -f

# Crawler logs
sudo journalctl -u seovari-crawler -f
```

## 🛠️ Geliştirme

### Backend Geliştirme
```bash
cd backend
composer install
php artisan serve
```

### Frontend Geliştirme
```bash
cd frontend
npm install
npm run dev
```

### SERP Crawler Geliştirme
```bash
cd serp-crawler
npm install
npm run dev
```

## 📈 Performans

- **Backend**: ~6,000 satır PHP
- **SERP Crawler**: ~800 satır JavaScript
- **Frontend**: ~1,500 satır TypeScript/TSX
- **Toplam**: ~11,300+ satır kod

## 🔒 Güvenlik

- JWT tabanlı kimlik doğrulama
- CORS koruması
- Rate limiting
- SQL injection koruması
- XSS koruması
- CSRF koruması

## 📝 Lisans

Bu proje özel bir projedir. Tüm hakları saklıdır.

## 🤝 Katkıda Bulunma

1. Fork yapın
2. Feature branch oluşturun (`git checkout -b feature/amazing-feature`)
3. Commit yapın (`git commit -m 'Add amazing feature'`)
4. Push yapın (`git push origin feature/amazing-feature`)
5. Pull Request açın

## 📞 İletişim

- **Proje Sahibi**: SEO Vari Team
- **Email**: info@seovari.com
- **GitHub**: https://github.com/seovari

---

**Son Güncelleme**: 2024-10-02  
**Versiyon**: 1.0.0 (MVP)  
**Durum**: Production'da Çalışıyor ✅

