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

class InvalidSecretLength extends BaseException
{
    public function __construct(string $length)
    {
        parent::__construct($length);
    }

    public function pattern(): string
    {
        return 'Invalid secret length %s, it must be a whole number of at least 1';
    }
}
