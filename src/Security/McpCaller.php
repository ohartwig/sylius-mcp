<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Security;

/**
 * Who is calling a tool: the administrator behind the bearer token, the token
 * itself, and where the request came from.
 *
 * A token issued by portal token exchange also names the portal link it was
 * issued through, the exchange, and the actor (the portal gateway, the
 * person's grant and the assistant's client). A direct token leaves the three
 * null.
 */
final readonly class McpCaller
{
    /** Scopes a token carried before mcp:read and mcp:write existed. */
    public const LEGACY_SCOPE = 'mcp';

    public const SCOPE_READ = 'mcp:read';

    public const SCOPE_WRITE = 'mcp:write';

    /**
     * @param list<string>|null                                            $scopes null: the authenticator did not say,
     *                                                                             which is read as the legacy full scope
     * @param array{sub?: string, grant?: string, client_id?: string}|null $act
     */
    public function __construct(
        public ?string $user,
        public ?array $scopes = null,
        public ?int $tokenId = null,
        public ?string $clientId = null,
        public ?string $ip = null,
        /** Console (stdio transport): the operator's shell, not a token. */
        public bool $console = false,
        public ?array $act = null,
        public ?string $exchangeId = null,
        public ?string $portalLink = null,
    ) {
    }

    /** The token came from a portal token exchange, not from the shop's own OAuth flow. */
    public function viaPortal(): bool
    {
        return null !== $this->portalLink;
    }

    public static function anonymous(?string $ip = null): self
    {
        return new self(null, [], ip: $ip);
    }

    public function isAuthenticated(): bool
    {
        return null !== $this->user || $this->console;
    }

    /** A write scope implies read: nobody wants a token that may change a product it may not look at. */
    public function mayRead(): bool
    {
        return null === $this->scopes
            || [] !== array_intersect($this->scopes, [self::LEGACY_SCOPE, self::SCOPE_READ, self::SCOPE_WRITE]);
    }

    public function mayWrite(): bool
    {
        return null === $this->scopes
            || [] !== array_intersect($this->scopes, [self::LEGACY_SCOPE, self::SCOPE_WRITE]);
    }
}
