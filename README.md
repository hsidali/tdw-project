# TDW: national platform for tracking university projects

PHP MVC application (classes for models, views and controllers), MySQL, no external library and no `.htaccess`.

## Installation (XAMPP)

1. Put the project folder in `C:\xampp\htdocs\` (for example `C:\xampp\htdocs\TDW-Project`).
2. Start Apache and MySQL from the XAMPP control panel.
3. In phpMyAdmin, import `sql/schema.sql` (it creates the `TDW` database, `utf8mb4_bin` collation), then `sql/seed.sql`.
4. Open <http://localhost/TDW-Project/>.

The connection uses database `TDW`, user `root`, empty password (`config/config.php`). To change a value on one machine only, such as the MySQL port, create `config/config.local.php`:

```php
<?php
return ['db' => ['port' => 3307]];
```

## Routes

Every page goes through `index.php`, with the route in the query string: `index.php?controller=admin&action=index`. With no parameters, the home page is shown.

## Tests

The tests run against a separate database, `TDW_test`, which the runner drops and rebuilds from `sql/schema.sql` and `sql/seed.sql` on every run. The `TDW` database is never touched.

Run them with XAMPP's own PHP from the project folder:

```
C:\xampp\php\php.exe tests\run.php
```

To run only the files whose name contains a word:

```
C:\xampp\php\php.exe tests\run.php Home
```

The runner prints PASS or FAIL for each test, then a summary. It exits with code 0 when everything passes and 1 otherwise.

If MySQL is not on `127.0.0.1:3306`, set `TDW_DB_HOST` and `TDW_DB_PORT` first, for example in PowerShell: `$env:TDW_DB_PORT = 3307`.

### Writing a test

A test is a public method whose name starts with `test`, in a class that extends `Tests\Support\TestCase`, in a file `tests/*Test.php`. It talks to the application only through the request handler:

```php
public function test_holder_is_refused_the_admin_page_with_403(): void
{
    $this->actingAs(2, 'user', 'holder');
    $this->assertStatus(403, $this->get(['controller' => 'admin', 'action' => 'index']));
}
```

Each test runs inside a transaction that is rolled back afterwards, so every test starts from the seeded database. `$this->clock` can be set to any time, `$this->mailer->sent` holds the emails sent, and `$this->uploadDir` is a temporary folder.
