# 01: Base project setup and test runner

**What to build:** The smallest working path through the whole application. A visitor opens the site and sees a home page rendered by a class-based view inside the shared layout. Behind it: a thin front controller builds a request object, hands it to the application object, and sends back the response the application returns. The application resolves a query-string route (no `.htaccess`) to a controller action. Everything later builds on this. A developer can run one command that rebuilds `TDW_test` from the schema file and runs every test through the request handler (the single test seam from the spec).

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [x] Opening the site's root URL in XAMPP shows a home page inside a shared layout (header, menu area, footer), rendered by view classes
- [x] The application object receives its database connection, mailer, clock, upload folder and configuration when it is built. Production wiring uses MySQL `TDW` (user `root`, empty password); tests use `TDW_test`, a fake mailer that keeps sent messages in memory, a clock that can be set to any time, and a temporary folder
- [x] A schema SQL file creates the database with `utf8mb4_bin` collation on the database and every table. A seed SQL file is kept beside it, and both import cleanly through phpMyAdmin
- [x] An unknown route returns a 404 page; a route the user isn't allowed to open returns 403 (or a redirect to login when nobody is logged in)
- [x] Every form that changes data carries a CSRF token, and a POST without a valid token is refused
- [x] Views escape all output by default
- [x] A test runner script, run with XAMPP's PHP, rebuilds `TDW_test` from the schema file, finds the tests, runs them, and prints a pass/fail summary with a non-zero exit code on failure
- [x] At least one passing test calls the request handler for the home page and checks the response
- [x] A short README section explains how to install (import the SQL files) and how to run the tests

## Comments

Implemented in 33aeebd. Interim choices that later tickets must pick up:

- **03 (login):** the login form exists (GET) but `auth/login` accepts no POST yet, so submitting it gives 405. `app/routes.php` declares allowed roles per route, checked once in `Application::dispatch`; replace this with the access policy rather than extend it. Logout (`auth/logout`, POST + CSRF) clears the session but is not audit-logged and does not regenerate the session ID yet. The session key is `account` (`Request::account()`).
- **04 (sign-up):** production uses `LogMailer` (writes to `storage/logs/mail.log.php`); swap in PHPMailer over SMTP behind the `Mailer` interface.
- **12 (documents):** `storage/uploads` sits under the web root; without `.htaccess`, stored files must not be guessable or must move outside `htdocs`.
- `sql/schema.sql` starts each table with `DROP TABLE IF EXISTS`, so re-importing resets it. The test runner splits SQL on `;` at the end of a line: no triggers or procedures in those files.
