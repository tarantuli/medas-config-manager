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

class EnvVariableNotFound extends BaseException
{
    public function __construct(string $variableName)
    {
        parent::__construct($variableName);
    }

    public function pattern(): string
    {
        return 'env variable "%s" not found';
    }
}
