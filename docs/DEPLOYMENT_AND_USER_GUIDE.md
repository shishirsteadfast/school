# Production Deployment & Bilingual Staff Guide

## 1. Production Deployment Guide

### Prerequisites
- PHP >= 8.3 (`pdo_mysql`, `bcmath`, `mbstring`, `gd`, `intl`, `xml`, `zip`)
- MySQL 8.0+ (`utf8mb4_unicode_ci`)
- Composer 2.x, Node.js 20+ & npm
- Nginx or Apache pointing document root to `public/`

### Deployment Steps
1. Configure `.env` from `.env.example`:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE=Asia/Dhaka`, `APP_LOCALE=bn`
   - `APP_URL=https://school.example.com`
   - `SANCTUM_STATEFUL_DOMAINS=school.example.com`
   - `DB_CONNECTION=mysql`, `DB_DATABASE=sms`, valid `DB_USERNAME` / `DB_PASSWORD`
2. Install PHP & frontend dependencies and compile assets:
   ```sh
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```
3. Migrate, link public storage, and cache configuration:
   ```sh
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force   # First installation only
   php artisan storage:link
   php artisan optimize
   ```
4. Configure Queue Worker & Cron Scheduler:
   ```cron
   * * * * * cd /var/www/sms && php artisan schedule:run >> /dev/null 2>&1
   ```
5. Automate Daily Nightly Backups (`SRS §21.3` & `RC-06`):
   ```cron
   0 2 * * * /var/www/sms/scripts/backup.sh /var/backups/sms >> /var/log/sms-backup.log 2>&1
   ```
   To restore a backup cleanly:
   ```sh
   ./scripts/restore.sh /var/backups/sms/<timestamp>/<db>.sql.gz --yes /var/backups/sms/<timestamp>/storage_app_<timestamp>.tar.gz
   ```

---

## 2. Staff Quick Guide (English)

- **Login:** Sign in using your **mandatory Phone Number** (or optional Email / Student ID) at `/login`. First-time auto-created Student and Parent accounts must change their temporary password on first login. Seeded Super Admin: `barnomalamodelschool@gmail.com` / `01717728779` (`SUPERADMIN`), password `Password@123`.
- **Admissions (`/admin/admissions`):** Review public applications submitted from `/admission/apply` (including replica paper form fields & printable official Bangla PDF via `/api/v1/admissions/{id}/pdf`). Approving creates a permanent **Student ID**, **Admission Roll**, active class enrollment, and linked **Student** + **Guardian** login accounts (temporary password shown once to admin).
- **Dynamic Landing, Social Links & Navigation (`/admin/settings`):** Configure all landing page copy, the school's key features list, section visibility toggles, branding emblem, and social media URLs (`Facebook`, `YouTube`, `WhatsApp`, `Instagram`, `X/Website`). Admin navigation is organized into permission-filtered collapsible menus and submenus.
- **Fees & Cash Collection (`/admin/fees-config`, `/admin/invoices-payments`):** Define Fee Types, Fee Structures, and Scholarship/Sibling/Scholarship rules; generate student invoices; collect **cash/manual payments** with itemized allocation, sequential cash receipt PDFs, and audited cancellation/reversal.
- **Attendance & Routine (`/admin/attendance`, `/admin/routines`):** Mark daily student & staff attendance; build conflict-free class routines and publish Bangla routine PDFs.
- **Exams & Promotion (`/admin/exams`, `/admin/promotions`):** Create dynamic exams & mark components; teachers enter & submit marks; admins verify, calculate GPA/merit ranks, approve, and publish marksheets/tabulation PDFs. Run annual class promotions & Class 10 graduation after final exam approval while preserving full history.
- **CMS, Portals, Library, Certificates & Reports (`/admin/cms`, `/admin/homework`, `/admin/library`, `/admin/certificates`, `/admin/reports`):** Manage website notices/gallery/downloads/pages, track homework, circulate library books, issue/cancel Bangla PDF certificates (TC, Testimonial, Character, Completion), and filter/export CSV across all 11 report families.

---

## 3. কর্মী ও শিক্ষক সহায়িকা (বাংলা)

- **লগইন ও নিরাপত্তা:** `/login` পাতায় আপনার **মোবাইল নম্বর** (অথবা ঐচ্ছিক ইমেইল/আইডি) দিয়ে লগইন করুন। প্রথম লগইনে অস্থায়ী পাসওয়ার্ড পরিবর্তন বাধ্যতামূলক।
- **ভর্তি ব্যবস্থাপনা (`/admin/admissions`):** `/admission/apply` থেকে আসা অনলাইন আবেদন যাচাই ও অনুমোদন করলে স্বয়ংক্রিয়ভাবে স্টুডেন্ট আইডি, ভর্তি রোল, শিক্ষার্থী ও অভিভাবক অ্যাকাউন্ট তৈরি হয়।
- **বেতন, ইনভয়েস ও নগদ আদায় (`/admin/fees-config`, `/admin/invoices-payments`):** শ্রেণিভিত্তিক ফি ও বৃত্তি/ভাইবোন ছাড় নির্ধারণ করে ইনভয়েস তৈরি ও নগদ রশিদ (PDF) প্রিন্ট করুন।
- **উপস্থিতি ও রুটিন (`/admin/attendance`, `/admin/routines`):** দৈনিক উপস্থিতি গ্রহণ ও দ্বন্দ্বমুক্ত ক্লাস রুটিন প্রকাশ করুন।
- **পরীক্ষা, ফলাফল ও পদোন্নতি (`/admin/exams`, `/admin/promotions`):** বিষয়ভিত্তিক নম্বর এন্ট্রি, যাচাই, GPA ও মেধাক্রম নির্ণয়, ফলাফল প্রকাশ এবং অনুমোদিত ফলাফলের ভিত্তিতে পরবর্তী শিক্ষাবর্ষে পদোন্নতি/উত্তীর্ণ করুন।
- **নোটিশ, বাড়ির কাজ, লাইব্রেরি, সনদ ও প্রতিবেদন:** ওয়েবসাইট নোটিশ/গ্যালারি পরিচালনা, বাড়ির কাজ প্রদান ও মূল্যায়ন, বই লেনদেন, বাংলা পিডিএফ ছাড়পত্র/প্রশংসাপত্র ইস্যু এবং ১১টি প্রতিবেদন পরিবারের CSV ডাউনলোড সুবিধা ব্যবহার করুন।
