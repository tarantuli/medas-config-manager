<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */

declare(strict_types=1);

namespace Medas\ConfigManager\Exceptions;

use Medas\Core\Exceptions\{BaseException, Suggestions};

class InvalidSecretName extends BaseException implements Suggestions
{
    public function __construct(string $name)
    {
        parent::__construct($name);
    }

    public function pattern(): string
    {
        return 'Invalid secret name %s';
    }

    public function suggestions(): array
    {
        return ['Secret names must be alphanumeric and contain only letters, numbers, and underscores.'];
    }
}
