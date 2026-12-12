# 01: Base project setup and test runner

**What to build:** The smallest working path through the whole application. A visitor opens the site and sees a home page rendered by a class-based view inside the shared layout. Behind it: a thin front controller builds a request object, hands it to the application object, and sends back the response the application returns. The application resolves a query-string route (no `.htaccess`) to a controller action. Everything later builds on this. A developer can run one command that rebuilds `TDW_test` from the schema file and runs every test through the request handler (the single test seam from the spec).

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Opening the site's root URL in XAMPP shows a home page inside a shared layout (header, menu area, footer), rendered by view classes
- [ ] The application object receives its database connection, mailer, clock, upload folder and configuration when it is built. Production wiring uses MySQL `TDW` (user `root`, empty password); tests use `TDW_test`, a fake mailer that keeps sent messages in memory, a clock that can be set to any time, and a temporary folder
- [ ] A schema SQL file creates the database with `utf8mb4_bin` collation on the database and every table. A seed SQL file is kept beside it, and both import cleanly through phpMyAdmin
- [ ] An unknown route returns a 404 page; a route the user isn't allowed to open returns 403 (or a redirect to login when nobody is logged in)
- [ ] Every form that changes data carries a CSRF token, and a POST without a valid token is refused
- [ ] Views escape all output by default
- [ ] A test runner script, run with XAMPP's PHP, rebuilds `TDW_test` from the schema file, finds the tests, runs them, and prints a pass/fail summary with a non-zero exit code on failure
- [ ] At least one passing test calls the request handler for the home page and checks the response
- [ ] A short README section explains how to install (import the SQL files) and how to run the tests
