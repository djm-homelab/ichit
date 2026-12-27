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
Change the initial password after the first login. A member is also the login
identity: names, contact details, username, password hash, role, and ledger
balance live on the same record. New members can sign up at `/register`;
sign-in uses username, while signup asks for an email address. Passwords are
stored as one-way hashes, not reversible encryption. Administrators manage
member details and login credentials, including password resets, at
`/admin/members`. Members can update their own profile and password and see
their current balance, bill snapshots, account activity, and purchase history
at `/account`.

The identity consolidation migration moves each existing user account onto its
linked member record and removes the separate `users` table. Existing members
without login accounts receive generated usernames and inaccessible random
passwords; an administrator must set their real email and initial password from
`/admin/members` before those members can sign in. The migration clears old
sessions, so everyone must sign in again after deployment.

Regular members are restricted to the point of sale and their own account page.
Their sales are always charged to their own member balance, and they cannot
choose another member. Administrators retain access to club-wide operations,
reports, settings, and member administration.

The migration creates the legacy-compatible tables on a new database. If the
tables already exist, it leaves their structure and contents in place; the
upgrade migrations add audit attribution and consolidate existing accounts
without changing historical ledger records. The seed step inserts only missing
titles, journal event descriptions, and settings, creates a default unit name
only if none exists, and creates the admin account if it is missing. Migrations
deliberately do not drop application data when rolled back.

## Main workflows

- The workspace uses direct routes: `/` for the administrator overview,
  `/sales` for point of sale, and `/account` for a member's own account and
  bill. Administrators also have `/members`, `/inventory`, `/reports`,
  `/settings`, and `/admin/members`.
- Record member-account and shout sales, and assemble multi-product cash-sale
  baskets with a running total before committing stock and journal updates
  together.
- Maintain members and their titles, products, categories, and member payments.
- Mark members as eligible to pay subscriptions; subscription posting applies
  only to active members with this option enabled.
- Manage member identities and login access as an administrator; members can
  manage their own profile and password.
- Add member charges and subscriptions; receive stock, write off inventory,
  and reconcile counts.
- Generate journal reports filtered by product, acting member, and inclusive
  date range, alongside balance, stock-level, and product gross-margin reports.
- Export the currently selected report and filters as a PDF.
- Configure member/stock thresholds and the shared shout balance.
- Record bill-cycle balance snapshots in the journal.
- Print balance, stock, and journal reports from the browser.
- Record the authenticated member on each purchase, payment, restock, and
  journal event; historical user audit IDs are remapped to their member IDs.

The old operating-system clock controls and journal purge/database dump pages
are not exposed in the rewrite; use MySQL's normal backup tooling and retain
the journal as the audit trail.

## Tests

Run the feature suite with `php artisan test`. Tests use an in-memory SQLite
database; normal application configuration remains MySQL.
