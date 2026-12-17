<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */

declare(strict_types=1);

namespace Medas\ConfigManagerTest;

use Medas\ConfigManager\ConsoleCommands\CreateEnvSecret;
use Medas\ConfigManager\Exceptions\{InvalidSecretLength, SecretAlreadyExistsInEnvFile};
use Medas\Console\Commands\CommandInput;
use PHPUnit\Framework\TestCase;

class CreateEnvSecretTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'env');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
    }

    public function testAddsTheSecretToTheFile(): void
    {
        file_put_contents($this->file, "OTHER=1\n");

        $this->create(['length' => '20']);

        self::assertMatchesRegularExpression('/^OTHER=1\nNAME=[a-zA-Z0-9]{20}\n$/', file_get_contents($this->file));

        // A secret that's in use must not be replaced
        $this->expectException(SecretAlreadyExistsInEnvFile::class);

        $this->create();
    }

    public function testRefusesALengthThatWouldGiveAnEmptySecret(): void
    {
        foreach (['0', 'abc', '-3'] as $length) {
            try {
                $this->create(['length' => $length]);
                self::fail("Length $length was accepted");
            }
            catch (InvalidSecretLength) {
                self::assertSame('', file_get_contents($this->file));
            }
        }
    }

    private function create(array $options = []): void
    {
        service(CreateEnvSecret::class)->process(
            new CommandInput(['name' => 'NAME'], ['file' => $this->file, ...$options])
        );
    }
}
