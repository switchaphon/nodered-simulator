<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Laravel\Sanctum\PersonalAccessToken;

class ListApiTokens extends Command
{
    protected $signature = 'app:list-api-tokens';
    protected $description = 'List all Sanctum API tokens';

    public function handle(): int
    {
        $tokens = PersonalAccessToken::with('tokenable')->get();

        if ($tokens->isEmpty()) {
            $this->info('No API tokens found.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Name', 'User', 'Created', 'Last Used'],
            $tokens->map(fn ($t) => [
                $t->id,
                $t->name,
                $t->tokenable?->name ?? 'deleted-user',
                $t->created_at->format('Y-m-d H:i'),
                $t->last_used_at?->format('Y-m-d H:i') ?? 'never',
            ])
        );

        return self::SUCCESS;
    }
}
