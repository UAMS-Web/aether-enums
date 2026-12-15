<?php

declare(strict_types=1);

use UAMSWeb\Aether\Enums\Generation\GeneratorUtils;

/**
 * `GeneratorUtils::downloadToFile()` against a local server (UAMS-Web/aether-enums#28).
 *
 * These tests start PHP servers and wait out timeouts, so they are kept in files of their own: a
 * parallel run is shared out by file, and one file holding all of them outgrew the
 * slowest-class share ceiling on a fast runner (UAMS-Web/aether-enums#190).
 *
 * @command  vendor/bin/pest tests/Unit/Generation/GeneratorUtilsDownloadTest.php
 */

/**
 * Run a callback with a scratch directory for a download, removed afterwards.
 *
 * @template T
 *
 * @param  Closure(string): T  $callback  Receives the directory.
 * @return T
 */
function generatorUtilsDownload(Closure $callback): mixed
{
    $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'download-'.md5(uniqid('', true));
    mkdir($dir);

    try {
        return $callback($dir);
    } finally {
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($dir);
    }
}

/**
 * Download a path of the local server to a file and return the result and the file's content.
 *
 * @param  ?array{headers: array<int|string, string>, timeoutSeconds: int, userAgent: string}  $custom  Values to send in place of the defaults.
 * @return array{bool, string}
 */
function generatorUtilsFetch(string $path, ?array $custom = null): array
{
    return generatorUtilsDownload(fn (string $dir): array => withLocalHttpServer(function (string $url) use ($dir, $path, $custom): array {
        $destination = $dir.DIRECTORY_SEPARATOR.'out.txt';
        $ok = $custom === null
            ? GeneratorUtils::downloadToFile($url.$path, $destination)
            : GeneratorUtils::downloadToFile($url.$path, $destination, $custom['headers'], $custom['timeoutSeconds'], $custom['userAgent']);

        return [$ok, is_file($destination) ? (string) file_get_contents($destination) : ''];
    }));
}

it('downloads a 200 response to the file, following a redirect, with the default headers', function (): void {
    [$ok, $content] = generatorUtilsFetch('/redirect');

    expect($ok)->toBeTrue()
        ->and(generatorUtilsEcho($content))->toBe([
            'user_agent' => 'UAMS-Statamic-Enum-Generator/1.0',
            'accept' => 'text/csv,application/csv,*/*',
            'probe' => null,
        ]);
});

it('downloads with the headers and user agent it is given', function (): void {
    [, $content] = generatorUtilsFetch('/echo', [
        'headers' => ['Accept' => 'text/plain', 'X-Probe: listed'],
        'timeoutSeconds' => 5,
        'userAgent' => 'Probe-Agent/2',
    ]);

    expect(generatorUtilsEcho($content))->toBe(['user_agent' => 'Probe-Agent/2', 'accept' => 'text/plain', 'probe' => 'listed']);
});

it('returns false for a non-200 download', function (): void {
    expect(generatorUtilsFetch('/missing')[0])->toBeFalse();
});

it('returns false for a download slower than its timeout', function (): void {
    expect(generatorUtilsFetch('/slow', ['headers' => ['Accept' => '*/*'], 'timeoutSeconds' => 1, 'userAgent' => 'Probe'])[0])->toBeFalse();
});

it('returns false when the destination cannot be opened', function (): void {
    set_error_handler(static fn (): bool => true);

    try {
        $result = GeneratorUtils::downloadToFile('http://127.0.0.1:1/never', sys_get_temp_dir().DIRECTORY_SEPARATOR.'no-such-dir-'.md5(uniqid('', true)).DIRECTORY_SEPARATOR.'out.txt');
    } finally {
        restore_error_handler();
    }

    expect($result)->toBeFalse();
});

beforeEach(function (): void {
    putenv('PROBE_START='.microtime(true));
});

afterEach(function (): void {
    fwrite(STDERR, sprintf("\nTIMING GeneratorUtilsDownloadTest %.2f\n", microtime(true) - (float) getenv('PROBE_START')));
    file_put_contents(sys_get_temp_dir().'/probe-GeneratorUtilsDownloadTest.txt', sprintf("%.2f\n", microtime(true) - (float) getenv('PROBE_START')), FILE_APPEND);
});

it('probe: prints the timings', function (): void {
    expect((string) file_get_contents(sys_get_temp_dir().'/probe-GeneratorUtilsDownloadTest.txt'))->toBe('TIMING GeneratorUtilsDownloadTest');
});
