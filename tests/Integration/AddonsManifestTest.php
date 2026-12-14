<?php

declare(strict_types=1);

it('gives a parallel worker its own add-on manifest before the providers register', function (): void {
    // Keep the values this worker booted with
    $token = $_SERVER['TEST_TOKEN'] ?? null;
    $manifest = $_SERVER['STATAMIC_ADDONS_CACHE'] ?? null;

    try {
        // Ask for the providers as worker 7 would, with no manifest path set yet
        $_SERVER['TEST_TOKEN'] = '7';
        unset($_SERVER['STATAMIC_ADDONS_CACHE']);
        $this->getPackageProviders(app());

        // Expect the path Statamic reads when it registers its manifest
        expect($_SERVER['STATAMIC_ADDONS_CACHE'] ?? null)->toBe('bootstrap/cache/test_7_addons.php');
    } finally {
        // Put this worker's own values back
        foreach (['TEST_TOKEN' => $token, 'STATAMIC_ADDONS_CACHE' => $manifest] as $key => $value) {
            if ($value === null) {
                unset($_SERVER[$key]);
            } else {
                $_SERVER[$key] = $value;
            }
        }
    }
});
