<?php

declare(strict_types=1);

namespace AlFalaq\Magnetic\Tests;

use PHPUnit\Framework\TestCase;

final class NoIoTest extends TestCase
{
    /** @var list<string> */
    private const FORBIDDEN_FUNCTIONS = [
        'file_get_contents',
        'file_put_contents',
        'fopen',
        'fread',
        'fwrite',
        'fclose',
        'file',
        'readfile',
        'file_exists',
        'is_file',
        'is_readable',
        'glob',
        'scandir',
        'opendir',
        'mkdir',
        'unlink',
        'rename',
        'tempnam',
        'tmpfile',
        'fsockopen',
        'getenv',
        'putenv',
        'exec',
        'shell_exec',
        'system',
        'passthru',
        'popen',
        'proc_open',
        'date',
        'time',
        'hrtime',
        'microtime',
        'gettimeofday',
    ];

    /** @var array<int, int> */
    private const FORBIDDEN_KEYWORDS = [
        T_REQUIRE,
        T_REQUIRE_ONCE,
        T_INCLUDE,
        T_INCLUDE_ONCE,
        T_EVAL,
        T_EXIT,
        T_ECHO,
        T_PRINT,
    ];

    /** @var list<string> */
    private const FORBIDDEN_SUPERGLOBALS = [
        '$_SERVER',
        '$_GET',
        '$_POST',
        '$_ENV',
        '$_FILES',
        '$_COOKIE',
        '$_REQUEST',
        '$_SESSION',
        '$GLOBALS',
    ];

    public function testSrcHasNoIoNetworkOrClockCalls(): void
    {
        $root = dirname(__DIR__) . '/src';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));

        /** @var list<string> $violations */
        $violations = [];
        foreach ($files as $file) {
            if (! $file instanceof \SplFileInfo || ! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $path = $file->getPathname();
            foreach (self::violations((string) file_get_contents($path)) as $token) {
                $violations[] = sprintf('%s: %s', str_replace($root . '/', 'src/', $path), $token);
            }
        }

        self::assertSame([], $violations, 'src/ must remain free of I/O, network and clock calls.');
    }

    public function testScannerDetectsSeededViolation(): void
    {
        $seeded = '<?php'
            . ' $a = file_get_contents("/etc/passwd");'
            . ' $b = curl_init();'
            . ' $c = DateTimeImmutable::now();'
            . ' $d = date("Y");'
            . ' $e = new DateTimeImmutable();'
            . ' $f = hrtime(true);'
            . ' $g = microtime(true);'
            . ' $h = file("x");'
            . ' $i = getenv("HOME");'
            . ' $j = $_SERVER["argv"];'
            . ' $k = new \DateTimeImmutable();'
            . ' $l = new \DateTime();';

        self::assertSame([
            'file_get_contents',
            'curl_',
            'DateTimeImmutable::now',
            'date',
            'new DateTimeImmutable',
            'hrtime',
            'microtime',
            'file',
            'getenv',
            '$_SERVER',
            'new DateTime',
        ], self::violations($seeded));
    }

    /**
     * Scan PHP code tokens, ignoring comments and string contents.
     *
     * @param string $code PHP source.
     * @return list<string> Forbidden identifiers found in code tokens.
     */
    private static function violations(string $code): array
    {
        $tokens = token_get_all($code);
        $found = [];

        foreach ($tokens as $index => $token) {
            if (! is_array($token)) {
                continue;
            }

            if (in_array($token[0], self::FORBIDDEN_KEYWORDS, true)) {
                $found[] = strtolower($token[1]);
                continue;
            }

            if ($token[0] === T_VARIABLE && in_array($token[1], self::FORBIDDEN_SUPERGLOBALS, true)) {
                $found[] = $token[1];
                continue;
            }

            if ($token[0] === T_NEW) {
                $constructed = self::constructedClass($tokens, $index);
                if ($constructed === 'datetimeimmutable' || $constructed === 'datetime') {
                    $found[] = 'new ' . ($constructed === 'datetimeimmutable' ? 'DateTimeImmutable' : 'DateTime');
                }
                continue;
            }

            if ($token[0] !== T_STRING) {
                continue;
            }

            $name = strtolower($token[1]);
            if (str_starts_with($name, 'curl_') || str_starts_with($name, 'stream_')) {
                $found[] = str_starts_with($name, 'curl_') ? 'curl_' : 'stream_';
                continue;
            }

            if (in_array($name, self::FORBIDDEN_FUNCTIONS, true) && self::isCall($tokens, $index)) {
                $found[] = $name;
                continue;
            }

            if ($name === 'datetimeimmutable'
                && is_array($tokens[$index + 1] ?? null)
                && $tokens[$index + 1][0] === T_DOUBLE_COLON
                && is_array($tokens[$index + 2] ?? null)
                && strtolower($tokens[$index + 2][1]) === 'now') {
                $found[] = 'DateTimeImmutable::now';
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * Resolve the lowercased class name introduced by a `new` expression.
     *
     * @param array<int, mixed> $tokens Token stream.
     * @param int $index Offset of the T_NEW token.
     * @return string Lowercased class name, or empty when unresolved.
     */
    private static function constructedClass(array $tokens, int $index): string
    {
        for ($next = $index + 1, $count = count($tokens); $next < $count; $next++) {
            $token = $tokens[$next];
            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_NS_SEPARATOR], true)) {
                continue;
            }

            if (is_array($token)
                && in_array($token[0], [T_STRING, T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED, T_NAME_RELATIVE], true)
                && is_string($token[1])) {
                $segments = explode('\\', ltrim($token[1], '\\'));

                return strtolower((string) end($segments));
            }

            return '';
        }

        return '';
    }

    /**
     * Whether the token at $index is immediately followed by an opening call paren.
     *
     * @param array<int, mixed> $tokens Token stream.
     * @param int $index Token offset.
     * @return bool True when a call paren follows.
     */
    private static function isCall(array $tokens, int $index): bool
    {
        for ($next = $index + 1, $count = count($tokens); $next < $count; $next++) {
            $token = $tokens[$next];
            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            return $token === '(';
        }

        return false;
    }
}
