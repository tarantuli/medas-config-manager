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
 * Turns a text from the configuration into the value it stands for. First it replaces environment variables, and then:
 *
 * - `Some\Enum::Case` becomes that enum case, and `Some\Class::CONSTANT` the value of that constant.
 * - The name of any other constant, such as `PHP_INT_MAX`, becomes its value. That includes `true`, `false` and `null`.
 *
 * It does the same for every value in an array, but not for the keys.
 *
 * @assumes No value is the name of a constant by accident. This also goes for environment variables, so a password
 *          `E_ALL` would become a number.
 * @see EnvValueReplacer
 */
#[Service]
readonly class ValueProcessor
{
    public function __construct(
        /** Replaces the environment variables. */
        private EnvValueReplacer $envValueReplacer,
    )
    {
    }

    /**
     * @param array<string, string> $env The environment variables by name
     * @throws \Error When a text names an enum that exists, but not one of its cases.
     */
    public function process(mixed $value, array $env): mixed
    {
        if (is_array($value)) {
            return array_map(fn(mixed $item): mixed => $this->process($item, $env), $value);
        }

        if (is_string($value)) {
            $value = $this->envValueReplacer->process($value, $env);
        }

        if (is_string($value) && str_contains($value, '::')) {
            [$className, $caseName] = explode('::', $value, 2);

            if (enum_exists($className)) {
                $value = constant("$className::$caseName");
            }
        }

        if (is_string($value) && defined($value)) {
            $value = constant($value);
        }

        return $value;
    }
}
