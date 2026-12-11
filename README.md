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

The seeded administrator signs in with username `admin` and the initial
password `ChangeMe123!`. Set `ICHIT_ADMIN_USERNAME`, `ICHIT_ADMIN_EMAIL`, and
`ICHIT_ADMIN_PASSWORD` in `.env` before seeding to choose different initial
credentials. The seeder does not reset a password for an existing account.
Change the initial password after the first login. Users can create additional
accounts at `/register`; sign-in uses username, while signup asks for an email
address. Passwords are stored as one-way hashes, not reversible encryption.
Administrators can create and manage accounts, link an account to an existing
member, and reset passwords at `/admin/users`. Each account is linked to one
member record; signup creates that record automatically. Users can update their
own name, email, username, and password from the profile section of the ledger.
The user/member upgrade migration matches existing accounts to members by name
and creates a member record for any account without a match.

The migration creates the legacy-compatible tables on a new database. If the
tables already exist, it leaves their structure and contents in place; the
upgrade migration adds user attribution to existing transaction and journal
tables without changing historical records. The seed step inserts only missing
titles, journal event descriptions, and settings, creates a default unit name
only if none exists, and creates the admin account if it is missing. Migrations
deliberately do not drop application data when rolled back.

## Main workflows

- Record member-account, cash, and shout sales, with stock and journal updates
  committed together.
- Maintain members and their titles, products, categories, and member payments.
- Mark members as eligible to pay subscriptions; subscription posting applies
  only to active members with this option enabled.
- Manage user/member accounts as an administrator, including profile details
  and password resets; users can manage their own profile and password.
- Add member charges and subscriptions; receive stock, write off inventory,
  and reconcile counts.
- Review account balances, stock levels, and recent journal activity.
- Configure member/stock thresholds and the shared shout balance.
- Record bill-cycle balance snapshots in the journal.
- Print balance, stock, and journal reports from the browser.
- Record the authenticated user on each purchase, payment, restock, and journal
  event; old records remain available with a null user attribution.

The old operating-system clock controls and journal purge/database dump pages
are not exposed in the rewrite; use MySQL's normal backup tooling and retain
the journal as the audit trail.

## Tests

Run the feature suite with `php artisan test`. Tests use an in-memory SQLite
database; normal application configuration remains MySQL.
