# Grant Tracker

A small private web app for tracking open funding calls for my creative projects
(an album, music videos, a book, an audiobook, learning and mobility grants), and
for reminding me before deadlines.

It is my first Laravel project. I built it with AI coding agents and reviewed the work
myself; a short write-up of how that went will live on my portfolio.

## Status

Version 1 is in progress.

- [x] Log in (owner + demo user)
- [x] Calls: list, add, edit, delete
- [x] Eligibility field ("open to private individuals"); calls marked "no" are hidden by default
- [x] Expected calls: a separate list of calls likely to open in the next year or two, turned into a real call once announced
- [x] Applications with status, notes, budget and files
- [x] Dashboard: open calls I can apply for, deadlines within 14 days, applications in progress
- [ ] Reminder emails 30, 14 and 3 days before deadlines (scheduler + Redis queue)
- [ ] Docker Compose (app, MySQL, Redis, queue worker)

Later: an iCal feed, and a Node/TypeScript worker that reads a separate, dedicated
inbox for funding newsletters. It never reads a personal mailbox.

## Run it locally

Needs PHP 8.3+, Composer and Node 20+.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Log in as `demo@example.com` with the password from `DEMO_PASSWORD` (default `demo-password`).
The demo data is made up.

## Tests

```bash
php artisan test
```
