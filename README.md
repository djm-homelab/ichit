# iChit

iChit is a Laravel 12 and Livewire application for a club bar ledger. It uses
MySQL and retains the original iChit table names so an existing database can
be adopted without replacing its member, product, payment, stock, and journal
data.

## Setup

Requirements: PHP 8.2+, Composer, MySQL 5.7+ (or a compatible MariaDB), and the
PHP `pdo_mysql` extension.

1. Install PHP dependencies with `composer install`.
2. Create `.env` from `.env.example` only if you do not already have a local
   `.env`; configure `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, and
   `DB_PASSWORD`. The database must already exist.
3. Generate an application key with `php artisan key:generate`.
4. Run `php artisan migrate --seed`.
5. Point the web server document root at the repository's `public/` directory.
   For local development, run `composer dev`.

The migration creates the legacy-compatible tables on a new database. If the
tables already exist, it leaves their structure and contents in place; the
seed step only inserts missing ranks, journal event descriptions, and settings,
and creates a default unit name only if none exists. The migration deliberately
does not drop data when rolled back.

## Main workflows

- Record member-account, cash, and shout sales, with stock and journal updates
  committed together.
- Maintain members, ranks, products, categories, and member payments.
- Add member charges and subscriptions; receive stock, write off inventory,
  and reconcile counts.
- Review account balances, stock levels, and recent journal activity.
- Configure member/stock thresholds and the shared shout balance.
- Record bill-cycle balance snapshots in the journal.
- Print balance, stock, and journal reports from the browser.

This application does not include sign-in because the original system had no
authentication. Keep it on a trusted private network and do not expose it
directly to the public internet.

The old operating-system clock controls and journal purge/database dump pages
are not exposed in the rewrite; use MySQL's normal backup tooling and retain
the journal as the audit trail.

## Tests

Run the feature suite with `php artisan test`. Tests use an in-memory SQLite
database; normal application configuration remains MySQL.
