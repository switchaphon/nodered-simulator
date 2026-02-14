<?php

/**
 * Resolve environment variable placeholders in a string.
 *
 * Replaces ${VAR_NAME} patterns with the corresponding environment variable value.
 * Falls back to the original placeholder if the env var is not set.
 *
 * Used by Blade templates to display resolved FTP config values
 * (e.g., ${FTP_HOST} → actual hostname when running in K8s pod).
 */
function resolve_env_vars(mixed $value): string
{
    $str = (string) $value;

    return preg_replace_callback('/\$\{(\w+)\}/', function ($matches) {
        $envValue = env($matches[1]);

        return $envValue !== null ? $envValue : $matches[0];
    }, $str);
}
