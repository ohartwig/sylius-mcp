<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Write;

use Koh\SyliusMcp\Security\McpCaller;
use Koh\SyliusMcp\Write\ConfirmationTokens;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * A confirm token confirms exactly the call that was previewed: same tool,
 * same arguments, same administrator, same access token, within its lifetime,
 * once.
 */
final class ConfirmationTokensTest extends TestCase
{
    private McpCaller $caller;

    protected function setUp(): void
    {
        $this->caller = new McpCaller('admin@example.com', ['mcp:write'], 42, 'mcpc_a', '203.0.113.7');
    }

    public function testTheTokenConfirmsThePreviewedCall(): void
    {
        $tokens = new ConfirmationTokens('secret');
        $token = $tokens->issue('update_product', ['code' => 'MUG', 'description' => 'New'], $this->caller);

        self::assertNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG', 'description' => 'New'], $this->caller));
    }

    /** Argument order is the client's serialisation detail, not part of the call. */
    public function testArgumentOrderDoesNotMatter(): void
    {
        $tokens = new ConfirmationTokens('secret');
        $token = $tokens->issue('update_product', ['code' => 'MUG', 'description' => 'New'], $this->caller);

        self::assertNull($tokens->verify($token->value, 'update_product', ['description' => 'New', 'code' => 'MUG'], $this->caller));
    }

    public function testChangedArgumentsAreNotConfirmed(): void
    {
        $tokens = new ConfirmationTokens('secret');
        $token = $tokens->issue('update_product', ['code' => 'MUG', 'description' => 'New'], $this->caller);

        self::assertNotNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG', 'description' => 'Other'], $this->caller));
        self::assertNotNull($tokens->verify($token->value, 'create_product', ['code' => 'MUG', 'description' => 'New'], $this->caller));
    }

    /** Another administrator — or the same one through another token — cannot use it. */
    public function testAnotherCallerCannotUseTheToken(): void
    {
        $tokens = new ConfirmationTokens('secret');
        $token = $tokens->issue('update_product', ['code' => 'MUG'], $this->caller);

        self::assertNotNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG'], new McpCaller('other@example.com', ['mcp:write'], 42)));
        self::assertNotNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG'], new McpCaller('admin@example.com', ['mcp:write'], 43)));
    }

    public function testAnExpiredTokenIsRefused(): void
    {
        $now = 1_000_000;
        $tokens = new ConfirmationTokens('secret', 300, null, static function () use (&$now): int {
            return $now;
        });
        $token = $tokens->issue('update_product', ['code' => 'MUG'], $this->caller);

        $now += 301;
        self::assertStringContainsString('expired', (string) $tokens->verify($token->value, 'update_product', ['code' => 'MUG'], $this->caller));
    }

    public function testATokenWorksOnceWhereACacheIsWired(): void
    {
        $tokens = new ConfirmationTokens('secret', 300, new ArrayAdapter());
        $token = $tokens->issue('update_product', ['code' => 'MUG'], $this->caller);

        self::assertNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG'], $this->caller));
        self::assertStringContainsString('already been used', (string) $tokens->verify($token->value, 'update_product', ['code' => 'MUG'], $this->caller));
    }

    public function testATokenSignedWithAnotherSecretIsRefused(): void
    {
        $token = (new ConfirmationTokens('one'))->issue('update_product', ['code' => 'MUG'], $this->caller);

        self::assertNotNull((new ConfirmationTokens('two'))->verify($token->value, 'update_product', ['code' => 'MUG'], $this->caller));
        self::assertNotNull((new ConfirmationTokens('two'))->verify('garbage', 'update_product', ['code' => 'MUG'], $this->caller));
    }

    /**
     * An exchanged token lives five minutes and the portal gateway exchanges
     * again for the confirming call: the token is bound to the portal link and
     * the administrator, so it survives the new access token.
     */
    public function testAPortalTokenSurvivesAFreshTokenExchange(): void
    {
        $tokens = new ConfirmationTokens('secret', 300, new ArrayAdapter());
        $token = $tokens->issue('update_product', ['code' => 'MUG'], self::portal(tokenId: 77, link: '5'));

        self::assertNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG'], self::portal(tokenId: 78, link: '5', exchangeId: 'jti-2')));
    }

    /** Another link — another person or portal — or another administrator cannot use it. */
    public function testAPortalTokenIsBoundToLinkAndAdministrator(): void
    {
        $tokens = new ConfirmationTokens('secret');
        $token = $tokens->issue('update_product', ['code' => 'MUG'], self::portal(tokenId: 77, link: '5'));

        self::assertNotNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG'], self::portal(tokenId: 77, link: '6')));
        self::assertNotNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG'], self::portal(tokenId: 77, link: '5', user: 'other@example.com')));
        self::assertNotNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG', 'description' => 'x'], self::portal(tokenId: 78, link: '5')));
    }

    /** A token from one path never confirms on the other, even where the ids look alike. */
    public function testPortalAndDirectBindingsDoNotCross(): void
    {
        $tokens = new ConfirmationTokens('secret');
        $direct = new McpCaller('admin@example.com', ['mcp:write'], 5);
        $portal = self::portal(tokenId: 5, link: '5');

        self::assertNotNull($tokens->verify($tokens->issue('update_product', ['code' => 'MUG'], $direct)->value, 'update_product', ['code' => 'MUG'], $portal));
        self::assertNotNull($tokens->verify($tokens->issue('update_product', ['code' => 'MUG'], $portal)->value, 'update_product', ['code' => 'MUG'], $direct));
    }

    /** A direct token keeps today's binding: a second access token of the same administrator cannot confirm. */
    public function testADirectTokenStaysBoundToItsAccessToken(): void
    {
        $tokens = new ConfirmationTokens('secret');
        $token = $tokens->issue('update_product', ['code' => 'MUG'], new McpCaller('admin@example.com', ['mcp:write'], 42));

        self::assertNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG'], new McpCaller('admin@example.com', ['mcp:write'], 42, 'mcpc_other')));
        self::assertNotNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG'], new McpCaller('admin@example.com', ['mcp:write'], 43)));
    }

    private static function portal(int $tokenId, string $link, string $exchangeId = 'jti-1', string $user = 'admin@example.com'): McpCaller
    {
        return new McpCaller(
            $user,
            ['mcp:read', 'mcp:write'],
            $tokenId,
            act: ['sub' => 'portal-gateway', 'grant' => 'grant-9', 'client_id' => 'assistant-3'],
            exchangeId: $exchangeId,
            portalLink: $link,
        );
    }
}
