<?php

declare(strict_types=1);

use UAMSWeb\Aether\Enums\Generation\GeneratorUtils;

/**
 * `GeneratorUtils::httpGet()` against a local server (UAMS-Web/aether-enums#28).
 *
 * These tests start PHP servers and wait out timeouts, so they are kept in files of their own: a
 * parallel run is shared out by file, and one file holding all of them outgrew the
 * slowest-class share ceiling on a fast runner (UAMS-Web/aether-enums#190).
 *
 * @command  vendor/bin/pest tests/Unit/Generation/GeneratorUtilsHttpGetTest.php
 */

/**
 * Fetch a path of the local server with `httpGet()`.
 *
 * @param  ?array{headers: array<int|string, string>, timeoutSeconds: int, userAgent: string}  $custom  Values to send in place of the defaults.
 */
function generatorUtilsGet(string $path, ?array $custom = null): ?string
{
    return withLocalHttpServer(fn (string $url): ?string => $custom === null
        ? GeneratorUtils::httpGet($url.$path)
        : GeneratorUtils::httpGet($url.$path, $custom['headers'], $custom['timeoutSeconds'], $custom['userAgent']));
}

it('returns the body of a 200 response', function (): void {
    expect(generatorUtilsEcho(generatorUtilsGet('/echo')))->not->toBe([]);
});

it('sends the default headers and user agent', function (): void {
    expect(generatorUtilsEcho(generatorUtilsGet('/echo')))->toBe([
        'user_agent' => 'UAMS-Statamic-Enum-Generator/1.0',
        'accept' => 'application/json',
        'probe' => null,
    ]);
});

it('sends the headers and user agent it is given, as pairs or as lines', function (): void {
    $echoed = generatorUtilsEcho(generatorUtilsGet('/echo', [
        'headers' => ['Accept' => 'text/plain', 'X-Probe: listed'],
        'timeoutSeconds' => 5,
        'userAgent' => 'Probe-Agent/2',
    ]));

    expect($echoed)->toBe(['user_agent' => 'Probe-Agent/2', 'accept' => 'text/plain', 'probe' => 'listed']);
});

it('follows a redirect', function (): void {
    expect(generatorUtilsEcho(generatorUtilsGet('/redirect')))->not->toBe([]);
});

it('returns null for a non-200 response', function (): void {
    expect(generatorUtilsGet('/missing'))->toBeNull();
});

it('returns null for a refused connection', function (): void {
    $probe = stream_socket_server('tcp://127.0.0.1:0');
    $name = is_resource($probe) ? (string) stream_socket_get_name($probe, false) : '';

    if (is_resource($probe)) {
        fclose($probe);
    }

    expect($name)->not->toBe('')
        ->and(GeneratorUtils::httpGet('http://'.$name.'/echo', timeoutSeconds: 2))->toBeNull();
});

it('gives up on a response slower than its timeout', function (): void {
    expect(generatorUtilsGet('/slow', ['headers' => ['Accept' => '*/*'], 'timeoutSeconds' => 1, 'userAgent' => 'Probe']))->toBeNull();
});

beforeEach(function (): void {
    putenv('PROBE_START='.microtime(true));
});

afterEach(function (): void {
    fwrite(STDERR, sprintf("\nTIMING GeneratorUtilsHttpGetTest %.2f\n", microtime(true) - (float) getenv('PROBE_START')));
    file_put_contents(sys_get_temp_dir().'/probe-GeneratorUtilsHttpGetTest.txt', sprintf("%.2f\n", microtime(true) - (float) getenv('PROBE_START')), FILE_APPEND);
});

it('probe: prints the timings', function (): void {
    expect((string) file_get_contents(sys_get_temp_dir().'/probe-GeneratorUtilsHttpGetTest.txt'))->toBe('TIMING GeneratorUtilsHttpGetTest');
});
