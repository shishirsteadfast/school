# School Website & School Management System (SMS / School ERP)

A full-stack School Website, School Management ERP, and Role-Based Portals built strictly according to [school_management_system_srs.md](school_management_system_srs.md) and [docs/REQUIREMENT_CHANGES.md](docs/REQUIREMENT_CHANGES.md).

## Architecture & Tech Stack
- **Backend:** Laravel 13 (PHP 8.4+), Laravel Sanctum (SPA stateful + token REST API), Spatie Laravel Permission, mPDF (Bangla Unicode OpenType shaping)
- **Frontend:** Vite 8 + Vue 3 (`<script setup lang="ts">`) + Vue Router + Pinia + Axios + Tailwind CSS v4
- **Database:** MySQL 8.0+ (`utf8mb4_unicode_ci`, strict mode, foreign keys, `DECIMAL(12,2)` for money)
- **Localization & Timezone:** Bilingual UI (`bn` / `en` switcher), `Asia/Dhaka` timezone, BDT (`৳`), local `Hind Siliguri` & `Noto Sans Bengali` fonts

## Quick Start (Local Development)

1. **Install dependencies:**
   ```bash
   composer install
   npm install
   ```

2. **Configure environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` (and `phpunit.xml` for `sms_test`).

3. **Create MySQL databases (`sms` and `sms_test`):**
   ```sql
   CREATE DATABASE sms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE sms_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'sms_user'@'127.0.0.1' IDENTIFIED BY 'your_strong_password';
   GRANT ALL PRIVILEGES ON sms.* TO 'sms_user'@'127.0.0.1';
   GRANT ALL PRIVILEGES ON sms_test.* TO 'sms_user'@'127.0.0.1';
   FLUSH PRIVILEGES;
   ```

4. **Migrate, link storage, and seed:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. **Build frontend & run dev server:**
   ```bash
   npm run build
   php artisan serve
   # Or run Vite HMR alongside php artisan serve:
   npm run dev
   ```

## Quality Checks & Testing
```bash
# PHP code style check (Laravel Pint)
./vendor/bin/pint --test

# Frontend TypeScript & Vue check
npm run typecheck

# Frontend production build
npm run build

# Automated Unit & Feature tests (runs on MySQL sms_test)
php artisan test
```

## Documentation & Operations
- [SRS Baseline](school_management_system_srs.md)
- [Requirement Changes & Clarifications](docs/REQUIREMENT_CHANGES.md)
- [Implementation Checklist](IMPLEMENTATION_CHECKLIST.md)
- [REST API Documentation](docs/API.md)
- [Production Deployment & Bilingual Staff Guide](docs/DEPLOYMENT_AND_USER_GUIDE.md)
- CLI Backup & Restore: `scripts/backup.sh` and `scripts/restore.sh`
