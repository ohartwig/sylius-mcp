<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Security;

use Symfony\Contracts\Service\ResetInterface;

/**
 * The scopes the current MCP request lacked, collected while its JSON-RPC
 * messages are handled and turned into an HTTP answer afterwards by
 * {@see \Koh\SyliusMcp\EventSubscriber\InsufficientScopeSubscriber}.
 *
 * The SDK's request handlers answer in JSON-RPC and know nothing of HTTP, yet
 * MCP authorization 2026-07-28 ("Runtime Insufficient Scope Errors") wants a
 * request whose token lacks a scope answered with `403` and
 * `WWW-Authenticate: Bearer error="insufficient_scope", scope="…"`. The
 * handlers note the missing scopes here; the subscriber reads them once the
 * response exists. Reset per request (and by kernel.reset for long-running
 * workers), so nothing leaks from one request into the next.
 */
final class ScopeChallenge implements ResetInterface
{
    /** @var array<string, true> */
    private array $required = [];

    public function require(string ...$scopes): void
    {
        foreach ($scopes as $scope) {
            if ('' !== $scope) {
                $this->required[$scope] = true;
            }
        }
    }

    /** @return list<string> every scope required so far, in the order first required */
    public function required(): array
    {
        return array_map('strval', array_keys($this->required));
    }

    public function reset(): void
    {
        $this->required = [];
    }
}
