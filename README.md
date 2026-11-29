# Group 25 Inventory

A historical group capstone project for managing food menus, ingredients, recipes and purchase orders with PHP and MySQL. The interface uses server-rendered HTML, Bootstrap and small amounts of JavaScript.

This repository is the inventory and staff-management side of the project. It is a learning project, not evidence of a production inventory service or individual authorship of every original contribution.

## What is included

- Staff login and a dashboard with totals from the database.
- Menu categories, menu items, ingredient stock and recipe forms.
- Purchase-order lists, approval of pending orders and record deletion.
- A schema-only setup file, an account-creation command and focused regression tests.

The November 2026 maintenance update restores the shared includes and stylesheet that the earlier public snapshot referenced but did not contain. Those are small replacement templates and helpers, not a recovered copy of missing original files.

## Status and access model

This is a local demonstration and code sample. The current schema has no staff roles or per-record owners. Any authenticated account can manage the shared inventory and orders. Authentication and CSRF checks enforce that existing shared-account model; they do not create a role-based permission system.

The maintenance update replaces interpolated request-ID mutations with bound parameters, changes delete and approval actions to POST forms, checks affected rows, adds CSRF protection and upgrades verified legacy MD5 passwords to Argon2id after login. Listing values are HTML-escaped. These changes are covered by focused tests, not a full production security assessment.

## Local setup

Requirements: PHP 8.3 or later with `mysqli`, mysqlnd and Argon2id support; a MySQL-compatible database; Python 3 for the HTTP regression tests. The pages load Bootstrap from its CDN and do not have a frontend build step.

1. Create an empty local database and a dedicated database account.
2. Import `schema.sql`. It contains the tables and indexes derived from the original schema, with no customer records or default login. `inventory.sql` is retained as a schema-only compatibility copy; historical customer and account seed records have been removed from the current source.
3. Set the database configuration in the PHP process environment:

```text
INVENTORY_DB_HOST=127.0.0.1
INVENTORY_DB_PORT=3306
INVENTORY_DB_NAME=your_database
INVENTORY_DB_USER=your_database_user
INVENTORY_DB_PASSWORD=your_database_password
```

The host and port have local defaults. The other variables are required. A `.env` file is not loaded automatically.

4. Create a local account. This Bash example reads the password without placing it in a command argument or shell history:

```bash
read -rsp 'New local account password: ' INVENTORY_NEW_PASSWORD
export INVENTORY_NEW_PASSWORD
php scripts/create_user.php local_staff 'Local Staff'
unset INVENTORY_NEW_PASSWORD
```

5. Start the application from the repository root with `php -S 127.0.0.1:8080` and open `http://127.0.0.1:8080/index.php`. Use synthetic data and keep the development server local.

## Existing copies

Review changes in a separate copy before deployment. Back up the database and code, configure the environment variables, check PHP Argon2id support, and review `migrations/20261129_password_storage.sql` against the existing schema. Importing `schema.sql` is for a new empty database, not an upgrade procedure.

Existing MD5 accounts can sign in with the original password, including the old quote and backslash escaping behavior. A successful login replaces that hash with Argon2id. The old MD5-only login cannot read the upgraded hashes, so code rollback needs a tested account-recovery plan. Do not downgrade hashes.

Legacy bookmarked GET links no longer delete or approve records. Use the POST forms in the current interface. Missing records and already-approved orders return a failure instead of claiming another successful change.

## Tests

The tests recreate tables only in a database named **`inventory_test`** and reject another database name. Use a separate disposable database service and test credentials.

```bash
export INVENTORY_DB_HOST=127.0.0.1
export INVENTORY_DB_PORT=3306
export INVENTORY_DB_USER=test_user
export INVENTORY_DB_PASSWORD=test_password
export INVENTORY_DB_NAME=inventory_test

php tests/security_unit.php
python3 tests/http_security_test.py
```

Set `PHP_BINARY` to use a different PHP executable. The HTTP test builds synthetic records, starts a local PHP server and exercises the actual pages and handlers. It verifies legacy-hash migration, authentication, CSRF rejection, bound IDs, approval transitions, deletion, invalid input, output escaping and access after an account is removed. The test workflow does not deploy anything.

## Code map

| Purpose | Files |
| --- | --- |
| Login and create handlers | `app_logic.php`, `index.php` |
| Password, session and CSRF helpers | `includes/security.php`, `includes/functions.php` |
| Delete and approval handlers | `includes/mutate.php`, `delete_*.php`, `approve.php` |
| Local schema and account setup | `schema.sql`, `scripts/create_user.php` |
| Regression checks | `tests/`, `.github/workflows/php-checks.yml` |

Before production use, the project would need a defined permission model, login throttling, broader validation and accessibility review, dependency maintenance, operational logging and backup/recovery procedures. The test coverage is deliberately limited to the behavior described above.

See [CONTRIBUTING.md](CONTRIBUTING.md) for change and review expectations.
