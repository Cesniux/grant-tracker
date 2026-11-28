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
- [x] Reminder emails 30, 14 and 3 days before deadlines (daily scheduled check + Redis queue)
- [x] Docker Compose (app, MySQL, Redis, queue worker, scheduler)

Later: an iCal feed, and a Node/TypeScript worker that reads a separate, dedicated
inbox for funding newsletters. It never reads a personal mailbox.

## Run it with Docker

One image runs three containers: the web app, the queue worker and the scheduler.
MySQL and Redis run next to them.

1. Create a `.env` file next to `docker-compose.yml` with at least:

   ```
   APP_KEY=base64:...        # from: php artisan key:generate --show
   DB_PASSWORD=pick-a-long-password
   ```

   Optional: `APP_URL`, `APP_PORT` (default 8080), `DEMO_PASSWORD`, and `MAIL_*`
   settings. Without `MAIL_*`, emails are written to the log instead of sent.

2. Start everything:

   ```bash
   docker compose up -d --build
   ```

   The app runs its database migrations when it starts.

3. Add the demo user and made-up calls:

   ```bash
   docker compose exec -u www-data app php artisan db:seed --force
   ```

4. Open http://localhost:8080.

Logs: `docker compose logs -f app queue scheduler`.

## Run it locally without Docker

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

## Reminders

Every morning at 07:00 (Vilnius time) the scheduler runs `php artisan reminders:send`.
It queues one email for each call whose deadline is exactly 30, 14 or 3 days away,
skipping calls closed to private individuals and calls marked "not for me", submitted,
won or not won. A queue worker sends them. Each reminder is recorded, so running the
check twice never sends the same email twice.

To try it locally with Redis:

```bash
QUEUE_CONNECTION=redis MAIL_MAILER=log php artisan reminders:send
QUEUE_CONNECTION=redis MAIL_MAILER=log php artisan queue:work --stop-when-empty
```

The email lands in `storage/logs/laravel.log`.

## Tests

```bash
php artisan test
```
