<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Enums;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Statamic\Providers\AddonServiceProvider;
use UAMSWeb\Aether\Enums\Cache\SchemaTypeAliasCacheWarmer;
use UAMSWeb\Aether\Enums\Console\GenerateCountyEnum;
use UAMSWeb\Aether\Enums\Console\GenerateCredentialRegistryEnum;
use UAMSWeb\Aether\Enums\Console\GenerateInternationalCodeDesignatorEnum;
use UAMSWeb\Aether\Enums\Console\GenerateIscedEnums;
use UAMSWeb\Aether\Enums\Console\GenerateIsco08Enum;
use UAMSWeb\Aether\Enums\Console\GenerateMimeTypeEnum;
use UAMSWeb\Aether\Enums\Console\GenerateSchemaTypeEnum;
use UAMSWeb\Aether\Enums\Console\GenerateStateEnum;
use UAMSWeb\Aether\Enums\Console\GenerateZipCodeEnum;
use UAMSWeb\Aether\Enums\Console\ScopeAliasCache;
use UAMSWeb\Aether\Enums\Generation\Schema\AliasCacheWarmer;
use UAMSWeb\Aether\Enums\Rules\EntrySchemaTypeIn;

/**
 * Service provider for the add-on.
 *
 * The host application discovers it through `extra.laravel.providers` in
 * `composer.json`. Register the add-on's tags, fieldtypes, listeners, routes and
 * the like here, using the properties `AddonServiceProvider` documents, or in
 * `bootAddon()` for anything that needs Statamic booted first.
 */
class ServiceProvider extends AddonServiceProvider
{
    /**
     * The generator commands that rebuild the enums from their sources, and the
     * command that manages the schema type scope's alias cache.
     *
     * @var list<class-string<Command>>
     */
    protected $commands = [
        // A property default holds no executable line, so coverage reports the item as uncovered although
        // tests/Integration/ServiceProviderTest.php pins the command it registers.
        // @pest-mutate-ignore: RemoveArrayItem
        GenerateCountyEnum::class,
        // A property default holds no executable line, so coverage reports the item as uncovered although
        // tests/Integration/ServiceProviderTest.php pins the command it registers.
        // @pest-mutate-ignore: RemoveArrayItem
        GenerateCredentialRegistryEnum::class,
        // A property default holds no executable line, so coverage reports the item as uncovered although
        // tests/Integration/ServiceProviderTest.php pins the command it registers.
        // @pest-mutate-ignore: RemoveArrayItem
        GenerateInternationalCodeDesignatorEnum::class,
        // A property default holds no executable line, so coverage reports the item as uncovered although
        // tests/Integration/ServiceProviderTest.php pins the command it registers.
        // @pest-mutate-ignore: RemoveArrayItem
        GenerateIscedEnums::class,
        // A property default holds no executable line, so coverage reports the item as uncovered although
        // tests/Integration/ServiceProviderTest.php pins the command it registers.
        // @pest-mutate-ignore: RemoveArrayItem
        GenerateIsco08Enum::class,
        // A property default holds no executable line, so coverage reports the item as uncovered although
        // tests/Integration/ServiceProviderTest.php pins the command it registers.
        // @pest-mutate-ignore: RemoveArrayItem
        GenerateMimeTypeEnum::class,
        // A property default holds no executable line, so coverage reports the item as uncovered although
        // tests/Integration/ServiceProviderTest.php pins the command it registers.
        // @pest-mutate-ignore: RemoveArrayItem
        GenerateSchemaTypeEnum::class,
        // A property default holds no executable line, so coverage reports the item as uncovered although
        // tests/Integration/ServiceProviderTest.php pins the command it registers.
        // @pest-mutate-ignore: RemoveArrayItem
        GenerateStateEnum::class,
        // A property default holds no executable line, so coverage reports the item as uncovered although
        // tests/Integration/ServiceProviderTest.php pins the command it registers.
        // @pest-mutate-ignore: RemoveArrayItem
        GenerateZipCodeEnum::class,
        // A property default holds no executable line, so coverage reports the item as uncovered although
        // tests/Integration/ServiceProviderTest.php pins the command it registers.
        // @pest-mutate-ignore: RemoveArrayItem
        ScopeAliasCache::class,
    ];

    /**
     * The Vite build of the Control Panel assets. `input` and `publicDirectory`
     * must match `vite.config.js`; the built files are committed under
     * `resources/dist`.
     *
     * @var array{input: list<string>, publicDirectory: string}
     */
    // A property default holds no executable line, so coverage reports each item as uncovered
    // although tests/Unit/ViteBuildTest.php pins the whole array against vite.config.js.
    // @pest-mutate-ignore: RemoveArrayItem
    protected $vite = [
        'input' => [
            'resources/js/cp.js',
            'resources/css/cp.css',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    /**
     * Bind the add-on's alias cache warmer, unless the host has bound its own.
     */
    #[\Override]
    public function register(): void
    {
        parent::register();

        $this->app->bindIf(AliasCacheWarmer::class, SchemaTypeAliasCacheWarmer::class);
    }

    /**
     * Register the `entry_schema_type_in` rule blueprints name.
     *
     * It is registered here, before an application's own providers boot, so a
     * host that registers a rule of the same name keeps its own.
     */
    #[\Override]
    public function boot(): void
    {
        parent::boot();

        Validator::extend(EntrySchemaTypeIn::NAME, static function (string $attribute, mixed $value, array $parameters, \Illuminate\Validation\Validator $validator): bool {
            /** @var list<string> $parameters */
            new EntrySchemaTypeIn(...$parameters)->validate($attribute, $value, static function (mixed $message) use ($attribute, $validator): void {
                $validator->errors()->add($attribute, \is_string($message) ? $message : '');
            });

            // The rule has already recorded its own message
            return true;
        });
    }
}
