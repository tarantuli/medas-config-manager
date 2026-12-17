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

use Medas\Core\Exceptions\BaseException;

class SecretAlreadyExistsInEnvFile extends BaseException
{
    public function __construct(string $name, string $file)
    {
        parent::__construct($name, $file);
    }

    public function pattern(): string
    {
        return 'A secret with name %s already exists in the %s file';
    }
}
