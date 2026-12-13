<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Enums\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use UAMSWeb\Aether\Enums\Scopes\EntriesBySchemaType;

/**
 * Clears, warms or refreshes the entries-by-schema-type alias list.
 */
#[Description('Clear, warm, or refresh the entries-by-schema-type scope alias cache')]
#[Signature('scope-alias-cache {action : The action to perform (clear, warm, refresh)}')]
class ScopeAliasCache extends Command
{
    /**
     * Run the requested action.
     *
     * @return int The command's exit code.
     */
    public function handle(): int
    {
        $action = $this->argument('action');

        // The action is a string, and the three names are not numeric, so a loose comparison matches the same values.
        // @pest-mutate-ignore: TrueToFalse
        if (! \in_array($action, ['clear', 'warm', 'refresh'], true)) {
            $this->components->error('Invalid action. Must be: clear, warm, or refresh.');

            return self::FAILURE;
        }

        // A refresh clears first, so a warm that fails leaves no stale list behind
        if ($action !== 'warm') {
            EntriesBySchemaType::clearAliasesCache();
            $this->components->info('Scope alias cache cleared successfully.');
        }

        if ($action !== 'clear') {
            $typeNames = EntriesBySchemaType::typeNames();
            EntriesBySchemaType::warmAliasesCache($typeNames);
            $this->components->info(sprintf('Scope alias cache warmed successfully (%d types).', \count($typeNames)));
        }

        return self::SUCCESS;
    }
}
