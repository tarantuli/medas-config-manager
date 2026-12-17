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

#[Service]
readonly class EnvValueReplacer
{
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
