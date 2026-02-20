<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateApiToken extends Command
{
    protected $signature = 'app:create-api-token {name}';
    protected $description = 'Create a Sanctum API token for external system integration';

    public function handle(): int
    {
        $name = $this->argument('name');

        $user = User::firstOrCreate(
            ['email' => "{$name}@api.local"],
            [
                'name' => "api-{$name}",
                'password' => bcrypt(str()->random(32)),
            ]
        );

        $token = $user->createToken($name)->plainTextToken;

        $this->info("API Token: {$token}");

        return self::SUCCESS;
    }
}
