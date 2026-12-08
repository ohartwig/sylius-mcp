<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Security;

final readonly class AccessDecision
{
    private function __construct(
        public bool $allowed,
        public ?string $reason = null,
        public ?string $missingScope = null,
    ) {
    }

    public static function allow(): self
    {
        return new self(true);
    }

    public static function deny(string $reason): self
    {
        return new self(false, $reason);
    }

    /** Refused because the token lacks $scope — a 403 insufficient_scope at the HTTP layer. */
    public static function insufficientScope(string $reason, string $scope): self
    {
        return new self(false, $reason, $scope);
    }
}
