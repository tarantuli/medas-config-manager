<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */

declare(strict_types=1);

namespace Medas\ConfigManager;

use Medas\Core\Attributes\Service;

/**
 * Replaces environment variables in a text from the configuration.
 *
 * - `$env(NAME)` as the whole text gives the variable, or `null` when it isn't set.
 * - `$envJson(NAME)` as the whole text gives what's in the JSON in the variable, or `null` when it isn't set. A JSON
 *   object becomes a `stdClass`.
 * - `$env(NAME)` in a longer text is replaced in place. Then the variable has to be set.
 */
#[Service]
readonly class EnvValueReplacer
{
    /**
     * @param array<string, string> $env The environment variables by name
     * @throws Exceptions\EnvVariableNotFound When a variable inside a longer text isn't set.
     * @throws \UnexpectedValueException When a variable for `$envJson()` doesn't have valid JSON.
     */
    public function process(string $value, array $env): mixed
    {
        if (preg_match('/^\$env\((\w+)\)$/', $value, $match)) {
            // If the string as a whole refers to one ENV variable, and that one isn't set,
            // return null
            return array_key_exists($match[1], $env) ? $env[$match[1]] : null;
        }

        if (preg_match('/^\$envJson\((\w+)\)$/', $value, $match)) {
            // If the string as a whole refers to one ENV variable, and that one isn't set,
            // return null
            if (!array_key_exists($match[1], $env)) {
                return null;
            }

            $decoded = json_decode($env[$match[1]]);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \UnexpectedValueException(sprintf(
                    'Failed to decode JSON for env variable "%s": %s',
                    $match[1],
                    json_last_error_msg(),
                ));
            }

            return $decoded;
        }

        if (preg_match_all('/\$env\((\w+)\)/', $value, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                if (!array_key_exists($match[1], $env)) {
                    throw new Exceptions\EnvVariableNotFound($match[1]);
                }

                $value = str_replace($match[0], $env[$match[1]], $value);
            }
        }

        return $value;
    }
}
