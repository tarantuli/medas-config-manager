<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */

declare(strict_types=1);

namespace Medas\ConfigManager\ConsoleCommands;

use Medas\ConfigManager\Exceptions\{InvalidSecretLength, InvalidSecretName, SecretAlreadyExistsInEnvFile};
use Medas\Console\Commands\{
    Argument,
    BaseConsoleCommand,
    CommandInput,
    ConsoleCommandGroup,
    Option
};
use Medas\Core\{
    Attributes\Service,
    CodeGenerator,
    Exceptions\FailedToReadContent,
    Exceptions\FailedToWriteContent
};

/**
 * Console command `config-manager:create-env-secret`: adds a random secret of letters and digits to a `.env` file. It
 * creates the file if it doesn't exist, and never replaces a secret.
 *
 * @sideEffect Writes to the file. The secret isn't printed.
 * @notFor Making the secret available to the application right away. If the configuration is cached, clear the caches
 *         first.
 */
#[Service]
readonly class CreateEnvSecret extends BaseConsoleCommand
{
    public function __construct(
        /** Generates the secret. */
        private CodeGenerator      $codeGenerator,

        /** The `config-manager` group this command is listed under. */
        private ConfigManagerGroup $group,
    )
    {
    }

    public function group(): ConsoleCommandGroup
    {
        return $this->group;
    }

    public function name(): string
    {
        return 'create-env-secret';
    }

    public function description(): string
    {
        return 'Creates and writes a new secret to the .env file';
    }

    public function options(): array
    {
        return [
            Option::valueRequired('file', 'f', 'The file to write to, .env by default'),
            Option::valueRequired('length', 'l', 'The number of characters, 32 by default'),
        ];
    }

    public function arguments(): array
    {
        return [
            Argument::required('name', description: 'The name of the secret to create'),
        ];
    }

    public function process(CommandInput $input): void
    {
        $file = $input->getOption('file') ?? '.env';
        $length = $input->getOption('length') ?? '32';
        $name = $input->getArgument('name');

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            throw new InvalidSecretName($name);
        }

        // Anything else would be cast to 0, and give an empty secret
        if (!ctype_digit($length) || (int) $length === 0) {
            throw new InvalidSecretLength($length);
        }

        if (!file_exists($file) && !touch($file)) {
            throw new FailedToWriteContent($file, 'unknown error');
        }

        $content = file_get_contents($file);

        if ($content === false) {
            throw new FailedToReadContent($file, 'unknown error');
        }

        if (preg_match('/^' . preg_quote($name, '/') . '=(.*)$/m', $content)) {
            throw new SecretAlreadyExistsInEnvFile($name, $file);
        }

        $content = rtrim($content)
            . "\n$name="
            . $this->codeGenerator->generate((int) $length, CodeGenerator\CharacterSet::AlphaNumeric)
            . "\n";

        $writtenBytes = file_put_contents($file, $content);

        if ($writtenBytes === false) {
            throw new FailedToWriteContent($file, 'unknown error');
        }
    }
}
