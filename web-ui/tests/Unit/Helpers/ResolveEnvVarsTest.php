<?php

namespace Tests\Unit\Helpers;

use PHPUnit\Framework\TestCase;

class ResolveEnvVarsTest extends TestCase
{
    public function test_resolves_single_env_var(): void
    {
        putenv('TEST_FTP_HOST=ftp.example.com');

        $this->assertEquals('ftp.example.com', resolve_env_vars('${TEST_FTP_HOST}'));

        putenv('TEST_FTP_HOST'); // cleanup
    }

    public function test_resolves_multiple_env_vars(): void
    {
        putenv('TEST_HOST=10.0.0.1');
        putenv('TEST_PORT=2121');

        $this->assertEquals('10.0.0.1:2121', resolve_env_vars('${TEST_HOST}:${TEST_PORT}'));

        putenv('TEST_HOST');
        putenv('TEST_PORT');
    }

    public function test_keeps_placeholder_when_env_not_set(): void
    {
        $this->assertEquals('${NONEXISTENT_VAR}', resolve_env_vars('${NONEXISTENT_VAR}'));
    }

    public function test_handles_plain_string_without_placeholders(): void
    {
        $this->assertEquals('plain-value', resolve_env_vars('plain-value'));
    }

    public function test_handles_numeric_input(): void
    {
        $this->assertEquals('21', resolve_env_vars(21));
    }

    public function test_handles_empty_string(): void
    {
        $this->assertEquals('', resolve_env_vars(''));
    }
}
