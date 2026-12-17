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
readonly class ValueProcessor
{
    public function __construct(
        private EnvValueReplacer $envValueReplacer,
    )
    {
    }

    public function process(mixed $value, array $env): mixed
    {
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
