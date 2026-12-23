<?php
declare(strict_types=1);

namespace Tests;

use App\Models\Account;
use PhpToken;
use Tests\Support\TestCase;

/**
 * Reads the code instead of the pages: a role compared outside AccessPolicy
 * can give the right page today and still be a permission nobody will find.
 */
final class RoleChecksTest extends TestCase
{
    private const POLICY = 'app/Core/AccessPolicy.php';

    public function test_no_code_outside_the_policy_compares_an_accounts_role(): void
    {
        $root = dirname(__DIR__);
        $found = $this->comparisonsIn('index.php', file_get_contents("$root/index.php"));
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$root/app", \FilesystemIterator::SKIP_DOTS)) as $file) {
            $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            if ($file->getExtension() === 'php' && $path !== self::POLICY) {
                array_push($found, ...$this->comparisonsIn($path, file_get_contents($file->getPathname())));
            }
        }
        // The one exception: the form of a new account checks the role the admin chose, which is not a permission.
        $found = array_filter($found, fn(string $f) => !(str_starts_with($f, 'app/Models/Account.php:') && str_contains($f, "\$typed['role']")));

        sort($found);
        $this->assertSame([], $found, 'Rôle comparé hors de AccessPolicy : ajoutez une permission à la politique et utilisez can().');
    }

    /** Without this, a search that finds nothing at all would pass the test above. */
    public function test_the_search_recognises_the_ways_to_compare_a_role(): void
    {
        foreach ([
            'if ($target[\'role\'] !== \'manager\') {}',
            'if (($record["role"] ?? null) == "holder") {}',
            'if (\'admin\' === $role) {}',
            'if ($account->role === \'admin\') {}',
            'if (in_array($this->request->account()[\'role\'], [\'admin\', \'superadmin\'], true)) {}',
            'echo match ($account[\'role\']) { default => 1 };',
            'switch ($role) {}',
        ] as $code) {
            $this->assertSame(["x.php:2  $code"], $this->comparisonsIn('x.php', "<?php\n$code"));
        }
        foreach ([
            '// $role === \'admin\'',
            'if ($link[\'role\'] === \'coordinator\') {}', // a partner's role in a project
            'if ($institution[\'validation_mode\'] === \'manager\') {}',
            'echo Account::roleLabel($account[\'role\']);',
        ] as $code) {
            $this->assertSame([], $this->comparisonsIn('x.php', "<?php\n$code"));
        }
        $this->assertTrue($this->comparisonsIn(self::POLICY, file_get_contents(dirname(__DIR__) . '/' . self::POLICY)) !== [], 'La politique compare des rôles.');
    }

    /** @return string[] each line that compares a role, as "file:line  code" */
    private function comparisonsIn(string $path, string $code): array
    {
        // Comments may talk about roles: they are blanked, keeping their line breaks so the line numbers stay right.
        $code = implode('', array_map(
            fn(PhpToken $t) => $t->is([T_COMMENT, T_DOC_COMMENT]) ? preg_replace('/[^\n]/', ' ', $t->text) : $t->text, PhpToken::tokenize($code),
        ));
        $role = '(?:\[[\'"]role[\'"]\]|->role\b|\$role\b)';
        $name = '[\'"](?:' . implode('|', array_keys(Account::ROLE_LABELS)) . ')[\'"]';
        $compare = '(?:===|!==|==|!=)';
        $pattern = "/{$role}[^;,&|]{0,30}{$compare}\\s*{$name}|{$name}\\s*{$compare}[^;,&|]{0,60}{$role}|\\b(?:in_array|match|switch)\\s*\\([^;,{]{0,80}{$role}/";
        preg_match_all($pattern, $code, $matches, PREG_OFFSET_CAPTURE);

        $lines = explode("\n", $code);
        $found = [];
        foreach ($matches[0] as [, $offset]) {
            $line = substr_count($code, "\n", 0, $offset) + 1;
            $found[] = "$path:$line  " . trim($lines[$line - 1]);
        }
        return array_values(array_unique($found));
    }
}
