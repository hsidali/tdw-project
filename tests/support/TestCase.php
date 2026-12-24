<?php
declare(strict_types=1);

namespace Tests\Support;

use App\Core\Application;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use PDO;

/**
 * Base class of every test. A test talks to the application only through
 * its request handler: it builds a request, calls handle(), and checks the
 * response, the database afterwards, or the emails kept by the fake mailer.
 */
abstract class TestCase
{
    private static ?PDO $connection = null;

    protected PDO $db;
    protected FakeMailer $mailer;
    protected FixedClock $clock;
    protected string $uploadDir;

    /** The browser's session, kept between the requests of one test. */
    protected array $session = [];

    /** How many times the application gave the session a new ID. */
    protected int $sessionIdRegenerations = 0;

    public function setUp(): void
    {
        self::$connection ??= TestDatabase::connect();
        $this->db = self::$connection;
        $this->db->beginTransaction();

        $this->mailer = new FakeMailer();
        $this->clock = new FixedClock();
        $this->uploadDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tdw_test_' . bin2hex(random_bytes(6));
        mkdir($this->uploadDir);
    }

    public function tearDown(): void
    {
        if (isset($this->db) && $this->db->inTransaction()) {
            $this->db->rollBack();
        }
        if (isset($this->uploadDir)) {
            self::removeDir($this->uploadDir);
        }
    }

    // ---------------------------------------------------------------
    // Requests
    // ---------------------------------------------------------------

    protected function app(): Application
    {
        return new Application($this->db, $this->mailer, $this->clock, $this->uploadDir, ['debug' => true]);
    }

    /** GET index.php?{query} */
    protected function get(array $query = []): Response
    {
        $request = new Request('GET', $query, [], [], $this->browserSession(), '127.0.0.1');
        return $this->app()->handle($request);
    }

    /**
     * POST index.php?{query} with a form body. The CSRF token is read from
     * a page, as a browser would, unless the test gives its own.
     */
    protected function post(array $query, array $form = []): Response
    {
        if (!array_key_exists('csrf_token', $form)) {
            $form['csrf_token'] = $this->csrfToken();
        }
        $request = new Request('POST', $query, $form, [], $this->browserSession(), '127.0.0.1');
        return $this->app()->handle($request);
    }

    private function browserSession(): Session
    {
        return new Session($this->session, function (): void { $this->sessionIdRegenerations++; });
    }

    /** The CSRF token the layout gives to the current session, read on a page every account can open. */
    protected function csrfToken(): string
    {
        $html = $this->get(['controller' => 'call', 'action' => 'open'])->body;
        if (!preg_match('/<meta name="csrf-token" content="([^"]+)">/', $html, $m)) {
            throw new AssertionFailed('Aucun jeton CSRF dans la page des appels ouverts.');
        }
        return $m[1];
    }

    /** Puts an account in the session, as if it had logged in. */
    protected function actingAs(int $id, string $username, string $role, ?int $institutionId = null): void
    {
        $this->session['account'] = ['id' => $id, 'username' => $username, 'role' => $role, 'institution_id' => $institutionId];
    }

    // ---------------------------------------------------------------
    // Assertions
    // ---------------------------------------------------------------

    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            throw new AssertionFailed(trim($message . ' Attendu ' . var_export($expected, true)
                . ', obtenu ' . var_export($actual, true) . '.'));
        }
    }

    protected function assertTrue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new AssertionFailed($message);
        }
    }

    protected function assertStatus(int $expected, Response $response): void
    {
        $this->assertSame($expected, $response->status, 'Code HTTP.');
    }

    protected function assertRedirect(string $expectedUrl, Response $response): void
    {
        $this->assertStatus(302, $response);
        $this->assertSame($expectedUrl, $response->headers['Location'] ?? null, 'Cible de la redirection.');
    }

    protected function assertSee(string $needle, Response $response): void
    {
        if (!str_contains($response->body, $needle)) {
            throw new AssertionFailed("La page ne contient pas « $needle ».");
        }
    }

    protected function assertDontSee(string $needle, Response $response): void
    {
        if (str_contains($response->body, $needle)) {
            throw new AssertionFailed("La page contient « $needle » alors qu'elle ne devrait pas.");
        }
    }

    // ---------------------------------------------------------------

    private static function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            is_dir($path) ? self::removeDir($path) : unlink($path);
        }
        rmdir($dir);
    }
}
