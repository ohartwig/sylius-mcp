<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Support;

use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;

/**
 * A cache pool that keeps what was saved, with the value and the lifetime
 * the caller asked for — the evidence a replay guard writes what it should.
 */
final class RecordingCachePool implements CacheItemPoolInterface
{
    /** @var array<string, array{value: mixed, ttl: int|\DateInterval|null}> */
    public array $saved = [];

    public function getItem(string $key): CacheItemInterface
    {
        return new RecordingCacheItem($key, \array_key_exists($key, $this->saved), $this->saved[$key]['value'] ?? null);
    }

    public function getItems(array $keys = []): iterable
    {
        foreach ($keys as $key) {
            yield $key => $this->getItem($key);
        }
    }

    public function hasItem(string $key): bool
    {
        return \array_key_exists($key, $this->saved);
    }

    public function clear(): bool
    {
        $this->saved = [];

        return true;
    }

    public function deleteItem(string $key): bool
    {
        unset($this->saved[$key]);

        return true;
    }

    public function deleteItems(array $keys): bool
    {
        foreach ($keys as $key) {
            unset($this->saved[$key]);
        }

        return true;
    }

    public function save(CacheItemInterface $item): bool
    {
        \assert($item instanceof RecordingCacheItem);
        $this->saved[$item->getKey()] = ['value' => $item->get(), 'ttl' => $item->ttl];

        return true;
    }

    public function saveDeferred(CacheItemInterface $item): bool
    {
        return $this->save($item);
    }

    public function commit(): bool
    {
        return true;
    }
}
