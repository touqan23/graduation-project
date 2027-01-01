# DIEMS: Damascus International Fair Management System

One Laravel API that runs company registration, event booking, ticketing and gate entry for an international fair.

Graduation project, Information Technology Engineering, Damascus University, 2026.
[Read the case study](https://touqan23.github.io/projects/diems/)

## The problem

Company registration for the fair was on paper and slow, visitors queued at the gates, and organisers had no live data. DIEMS replaces this with online requests, payments, QR tickets and an admin dashboard.

## What it does

- **Companies** submit a participation request with documents, pay a 25% deposit, then manage their products and promotions.
- **Admins** approve, reject or return requests, assign booths, manage event slots and site content, and back up the database.
- **Visitors** browse companies and events, and buy tickets.
- **Gate staff** sign in with a daily code and scan QR tickets, which must be paid and unused.

The API has 98 endpoints and serves a Flutter visitor app, React admin and company portals, and a gate scanner. This repository contains the backend only.

## Architecture

```mermaid
flowchart LR
    Clients["Visitor app, portals, gate scanner"] --> Nginx
    Nginx --> API["Laravel API"]
    API --> DB[("PostgreSQL")]
    API --> Redis[("Redis: cache and locks")]
    API --> Jobs["Queued jobs: email, SMS, uploads"]
    API --> Reverb["Reverb: live slot updates"]
    API --> Ext["S3, Paymera, FCM"]
```

Controllers handle the request and validation. Each business operation has its own class in `app/Actions`, and integrations such as the payment gateway live in `app/Services`.

## Main problem solved: two admins, one slot

Several organisers can request the same event slot, and two admins can approve competing requests at the same moment. Three layers prevent a double booking:

1. A Redis lock makes approvals for the same slot wait their turn.
2. Row locks keep the availability check safe inside the transaction.
3. A partial unique index rejects a second approved request, even if the code is wrong.

```mermaid
sequenceDiagram
    participant A as Admin A
    participant B as Admin B
    participant API
    participant R as Redis lock
    participant DB as PostgreSQL
    A->>API: approve request 1
    API->>R: take slot lock
    B->>API: approve request 2
    API-->>R: wait, up to 5 s
    API->>DB: lock rows, approve, close slot
    API->>DB: reject competing requests
    R-->>API: lock released
    API->>DB: request 2 reads the slot as closed
    API-->>B: already booked
```

Code: [`ApproveEventRequestAction.php`](app/Actions/Admin/Events/ApproveEventRequestAction.php) and the [`event_requests` migration](database/migrations/2026_04_25_103749_create_event_requests_table.php).

## Other design decisions

| Decision | Reason |
|---|---|
| One Action class per operation | Approving a request changes rows, sends emails, broadcasts an update and clears caches. One class keeps that in one place. |
| One polymorphic `payments` table | Tickets, company requests and event requests share the same gateway and verification code. |
| A materialized view for ticket statistics, refreshed hourly | The dashboard does not recalculate totals on every page load. |
| Hashed one-time codes with expiry, attempt and resend limits | A leaked database does not reveal usable codes, and guessing is limited. |

## Load test

After adding Redis and route/config caching, one write request went from **8.7 s to 3.5 s** on average.

Conditions: JMeter, 100 users over a 60-second ramp-up, 0% errors, on a 4-core laptop with Nginx balancing four PHP-FPM containers. Write requests are still the slowest part. The test plans are the `.jmx` files in this repository.

## Who built what

Two backend developers shared the API and the database.

- **Touqa Nouh:** company requests, products, promotions and translation, event requests and the first version of their approval (row locks and the unique index), content management, activity log, and database backup and restore.
- **Teammate:** payments, ticketing, gate scanning, the Redis lock, automatic rejection of competing requests, and the test suite.

## Tech stack

Laravel 11, PHP 8.4, PostgreSQL, Redis, Laravel Reverb, Sanctum, Spatie Permission, S3 storage, Firebase Cloud Messaging, Paymera, Docker, Nginx, PHPUnit, JMeter.

## Run it locally

You need Docker and Git. Run these in PowerShell or Bash.

1. Get the code and install the packages:

   ```bash
   git clone https://github.com/touqan23/graduation-project.git
   cd graduation-project
   docker run --rm -v "${PWD}:/app" composer:2 install --ignore-platform-reqs --no-scripts
   cp .env.example .env
   ```

2. In `.env`, set these values:

   ```ini
   DB_CONNECTION=pgsql
   DB_HOST=pgsql
   DB_PORT=5432
   DB_DATABASE=diems
   DB_USERNAME=diems
   DB_PASSWORD=secret
   REDIS_HOST=redis
   CACHE_STORE=redis
   ```

3. Start the containers and prepare the database with demo data:

   ```bash
   docker compose up -d --build
   docker compose exec laravel.test php artisan key:generate
   docker compose exec laravel.test php artisan migrate --seed
   ```

4. Check that `http://localhost:8080/up` opens. Then run the queue worker, which sends emails and uploads files:

   ```bash
   docker compose exec laravel.test php artisan queue:work
   ```

Payments, SMS, file storage and push notifications need your own keys: `PAYMERA_*`, `SMSCHEF_SECRET`, `AWS_*` and `FIREBASE_*`.

### Tests

The migrations use PostgreSQL features, so run the tests on PostgreSQL:

```bash
docker compose exec -e DB_CONNECTION=pgsql -e DB_DATABASE=testing laravel.test php artisan test
```
