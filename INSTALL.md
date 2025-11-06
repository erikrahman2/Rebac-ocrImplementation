# SIDALINMAS - Installation Guide

## 📋 Prerequisites

Ensure you have the following installed:

- **PHP 8.2 or higher** with extensions:
  - BCMath
  - Ctype
  - Fileinfo
  - JSON
  - Mbstring
  - OpenSSL
  - PDO
  - Tokenizer
  - XML
  - GD (for image processing)
  - Intl
  - Zip

- **MySQL 8.0** or higher
- **Redis 7.0** or higher
- **Composer 2.6** or higher
- **Node.js 20** or higher with npm
- **Tesseract OCR 5.x** with Indonesian language pack

## 🚀 Installation Steps

### 1. Clone Repository

```bash
git clone <repository-url> sidalinmas
cd sidalinmas
```

### 2. Install PHP Dependencies

```bash
composer install
```

### 3. Install JavaScript Dependencies

```bash
npm install
```

### 4. Environment Configuration

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

### 5. Configure Database

Edit `.env` file:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sidalinmas
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

Create database:

```bash
# MySQL
mysql -u root -p
CREATE DATABASE sidalinmas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

### 6. Configure Redis

Edit `.env` file:

```env
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### 7. Install Tesseract OCR

#### Ubuntu/Debian:
```bash
sudo apt-get update
sudo apt-get install tesseract-ocr tesseract-ocr-ind tesseract-ocr-eng
```

#### Windows:
Download from: https://github.com/UB-Mannheim/tesseract/wiki

#### macOS:
```bash
brew install tesseract
brew install tesseract-lang
```

Verify installation:
```bash
tesseract --version
tesseract --list-langs
```

Configure in `.env`:
```env
OCR_ENGINE=tesseract
OCR_TESSERACT_PATH=/usr/bin/tesseract  # Adjust for your system
OCR_LANGUAGES=ind+eng
```

### 8. Run Migrations

```bash
php artisan migrate
```

### 9. Seed Database (Optional)

```bash
php artisan db:seed
```

### 10. Create Storage Links

```bash
php artisan storage:link
```

### 11. WhatsApp Configuration (Optional)

Choose a provider (Fonnte or Wablas) and configure in `.env`:

#### For Fonnte:
```env
WHATSAPP_DRIVER=fonnte
WHATSAPP_API_URL=https://api.fonnte.com/send
WHATSAPP_API_TOKEN=your_fonnte_token
WHATSAPP_ENABLED=true
```

#### For Wablas:
```env
WHATSAPP_DRIVER=wablas
WHATSAPP_API_URL=https://console.wablas.com/api/send-message
WHATSAPP_API_TOKEN=your_wablas_token
WHATSAPP_ENABLED=true
```

### 12. Build Frontend Assets

```bash
# Development
npm run dev

# Production
npm run build
```

### 13. Start Queue Workers

Open new terminal and run:

```bash
php artisan queue:work --queue=ocr,akta,notifications,default
```

Or use Supervisor (recommended for production - see production guide).

### 14. Start Development Server

```bash
php artisan serve
```

Visit: http://localhost:8000

## 🧪 Verify Installation

### Run Tests

```bash
php artisan test
```

### Test OCR

```bash
php artisan ocr:test
```

### Check Queue

```bash
php artisan queue:work --once
```

## 🔧 Troubleshooting

### OCR Not Working

1. Verify Tesseract installation:
   ```bash
   tesseract --version
   ```

2. Check language packs:
   ```bash
   tesseract --list-langs
   ```

3. Test Tesseract manually:
   ```bash
   tesseract sample.jpg output
   ```

### Queue Not Processing

1. Check Redis connection:
   ```bash
   redis-cli ping
   ```

2. Restart queue worker:
   ```bash
   php artisan queue:restart
   ```

3. Check failed jobs:
   ```bash
   php artisan queue:failed
   ```

### Permission Issues

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

### Database Connection Failed

1. Verify MySQL is running
2. Check credentials in `.env`
3. Ensure database exists
4. Test connection:
   ```bash
   php artisan db:show
   ```

## 📝 Default Users

After seeding, you can login with:

**Super Admin:**
- Email: admin@sidalinmas.local
- Password: password

**PA Management:**
- Email: pa@sidalinmas.local
- Password: password

**Disdukcapil:**
- Email: disdukcapil@sidalinmas.local
- Password: password

⚠️ **Change these passwords in production!**

## 🚀 Next Steps

1. Configure WhatsApp integration
2. Set up Supervisor for queue workers
3. Configure cron jobs for scheduled tasks
4. Review security settings
5. Set up backups
6. Configure monitoring

For production deployment, see `DEPLOYMENT.md`
