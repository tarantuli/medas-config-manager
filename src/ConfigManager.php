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

use Dotenv\Dotenv;
use Medas\Core\{
    Attributes\Service,
    Interfaces\CacheManager,
    Interfaces\ConfigManager as IntConfigManager
};
use Medas\ServiceManager\{DataTree\DataTree, Mapping\FileFinder};
use Symfony\Component\Yaml\Yaml;

/**
 * The default `ConfigManager`. It reads `.yaml` files, and environment variables from a `.env` file, and puts the two
 * together: `$env(NAME)` in a value stands for that variable.
 *
 * Everything is cached at the end of the first process that reads it. After that, `readEnv()` and `addDirectory()` do
 * nothing, and no file is read anymore.
 *
 * @assumes `readEnv()` and `addDirectory()` are called before anything asks for a value.
 * @cache All values, and all environment variables including secrets, are in the `'default'` cache until it's cleared.
 *        So a change in a `.yaml` or `.env` file has no effect before that.
 * @sideEffect Adds the variables to `$_ENV`, where `#[EnvValue]` finds them. Variables that exist already are kept.
 * @see ValueProcessor
 */
#[Service]
class ConfigManager implements IntConfigManager
{
    private const string CACHE_KEY = 'ConfigManager::valuesAndEnv';

    private bool $valuesWereAlreadyCached = true;
    private readonly DataTree $values;
    private array $env;
    private readonly FileFinder $fileFinder;

    public function __construct(
        /** Replaces environment variables, enum cases and constants in a value. */
        private readonly ValueProcessor $valueProcessor,

        /** Finds the `.yaml` files. */
        FileFinder                      $fileFinder = new FileFinder()
    )
    {
        $this->fileFinder = $fileFinder;
        $cached = $this->cachedValuesAndEnv();

        if ($cached === null) {
            // Nothing is cached until the configuration is complete, in __destruct(): concurrent requests would
            // otherwise take a placeholder from the cache for a configuration without any values or env
            $this->valuesWereAlreadyCached = false;
            $this->values = new DataTree();
            $this->env = $_ENV;

            return;
        }

        [$this->values, $this->env] = $cached;

        // On a cache hit readEnv() is skipped, so Dotenv never repopulates the $_ENV superglobal.
        // Resolvers such as EnvValueResolver read $_ENV directly, so restore the cached env into it.
        // '+=' keeps any real environment values already present (matches Dotenv-immutable semantics).
        $_ENV += $this->env;
    }

    /**
     * @return array{DataTree, array}|null
     */
    private function cachedValuesAndEnv(): array|null
    {
        $cache = service(CacheManager::class)->get();

        if (!$cache->contains(self::CACHE_KEY)) {
            return null;
        }

        // Cache::get() stores what its getter returns, so it's only called for an entry that exists; should the
        // entry disappear in between, the null it stores counts as a miss here and is overwritten in __destruct()
        $cached = $cache->get(self::CACHE_KEY, static fn() => null);

        return is_array($cached) ? $cached : null;
    }

    public function __destruct()
    {
        if (!$this->valuesWereAlreadyCached) {
            // Explicitly set the current values
            cacheSet(self::CACHE_KEY, [$this->values, $_ENV]);
        }
    }

    /**
     * Reads environment variables from a file, unless the configuration is cached.
     *
     * @param string      $filePath The directory the file is in
     * @param string|null $name     The name of the file, `.env` by default
     * @throws \InvalidArgumentException When the file doesn't exist or isn't valid.
     */
    public function readEnv(string $filePath, string|null $name = null): self
    {
        if ($this->valuesWereAlreadyCached) {
            return $this;
        }

        $dotEnv = Dotenv::createImmutable($filePath, $name);

        try {
            $dotEnv->load();

            $this->env = $_ENV;
        }
        catch (\InvalidArgumentException $e) {
            throw new \InvalidArgumentException($e->getMessage(), previous: $e);
        }

        return $this;
    }

    /**
     * Reads every `.yaml` file in a directory and its subdirectories, unless the configuration is cached.
     *
     * Values are merged with those that were read before, and replace them when they have the same path. Lists are
     * merged by position: a list with one item only replaces the first item of an earlier one, and an empty list counts
     * as no value at all.
     *
     * @throws \InvalidArgumentException When the directory doesn't exist.
     */
    public function addDirectory(string $directory): self
    {
        if ($this->valuesWereAlreadyCached) {
            return $this;
        }

        if (!file_exists($directory)) {
            throw new \InvalidArgumentException(sprintf('Directory "%s" not found.', $directory));
        }

        $this->loadConfigFiles($directory);

        return $this;
    }

    private function loadConfigFiles(string $directory): void
    {
        $files = $this->fileFinder->recursiveFindByExtension($directory, 'yaml');

        foreach ($files as $file) {
            $this->values->mergeArray(Yaml::parseFile($file) ?? [], $file);
        }
    }

    /** Whether there's a value. It may still turn out to be `null`, when it's an environment variable that isn't set. */
    public function hasValue(string $path): bool
    {
        return $this->values->has($path);
    }

    /**
     * Returns the value, processed by `ValueProcessor`. A path that isn't complete gives an array with everything below
     * it. Nothing in that array is processed, and neither are the items of a list.
     *
     * @throws \Medas\ServiceManager\Exceptions\IndexNotFoundInDataTree When there's no value.
     * @throws Exceptions\EnvVariableNotFound When an environment variable inside a longer text isn't set.
     */
    public function getValue(string $path): mixed
    {
        $value = $this->values->get($path);

        return $this->valueProcessor->process($value, $this->env);
    }

    /**
     * @sideEffect When the configuration isn't cached yet, this value ends up in the cache too.
     */
    public function setValue(string $path, mixed $value): void
    {
        $this->values->set($path, $value);
    }
}
