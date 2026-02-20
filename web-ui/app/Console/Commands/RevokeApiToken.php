<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Laravel\Sanctum\PersonalAccessToken;

class RevokeApiToken extends Command
{
    protected $signature = 'app:revoke-api-token {id}';
    protected $description = 'Revoke a Sanctum API token by ID';

    public function handle(): int
    {
        $token = PersonalAccessToken::find($this->argument('id'));

        if (! $token) {
            $this->error('Token not found.');

            return self::FAILURE;
        }

        $name = $token->name;
        $token->delete();

        $this->info("Token \"{$name}\" (ID: {$this->argument('id')}) revoked.");

        return self::SUCCESS;
    }
}
