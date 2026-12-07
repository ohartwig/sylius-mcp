<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Write;

use Koh\SyliusMcp\Security\McpCaller;
use Koh\SyliusMcp\Tests\Support\RecordingCachePool;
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

    /** expiry.nonce.signature: digits, 16 hex characters, an unpadded base64url HMAC-SHA256. */
    public function testATokenHasTheDocumentedShapeAndLifetime(): void
    {
        $tokens = new ConfirmationTokens('secret', clock: static fn (): int => 1_000_000);
        $token = $tokens->issue('update_product', ['code' => 'MUG'], $this->caller);

        self::assertMatchesRegularExpression('/^1000300\.[0-9a-f]{16}\.[A-Za-z0-9_-]{43}$/', $token->value);
        self::assertSame(1_000_300, $token->expiresAt->getTimestamp());
    }

    /** A clock with sub-second precision still yields whole seconds in the token. */
    public function testAFractionalClockIsCutToWholeSeconds(): void
    {
        $tokens = new ConfirmationTokens('secret', 300, null, static fn (): float => 1_000_000.9);
        $token = $tokens->issue('update_product', ['code' => 'MUG'], $this->caller);

        self::assertStringStartsWith('1000300.', $token->value);
        self::assertNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG'], $this->caller));
    }

    public function testAnEmptySecretIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ConfirmationTokens('');
    }

    /**
     * The expiry and the nonce are signed: pushing the expiry out, or
     * swapping the nonce to slip past the replay guard, breaks the signature.
     */
    public function testExpiryAndNonceCannotBeRewritten(): void
    {
        $now = 1_000_000;
        $tokens = new ConfirmationTokens('secret', 300, new ArrayAdapter(), static function () use (&$now): int {
            return $now;
        });
        [$expires, $nonce, $signature] = explode('.', $tokens->issue('update_product', ['code' => 'MUG'], $this->caller)->value);

        $later = ((int) $expires + 3600).'.'.$nonce.'.'.$signature;
        $otherNonce = $expires.'.'.str_repeat('0', 16).'.'.$signature;
        self::assertStringContainsString('does not belong', (string) $tokens->verify($later, 'update_product', ['code' => 'MUG'], $this->caller));
        self::assertStringContainsString('does not belong', (string) $tokens->verify($otherNonce, 'update_product', ['code' => 'MUG'], $this->caller));
    }

    /** @return iterable<string, array{string}> */
    public static function malformedTokens(): iterable
    {
        yield 'expiry not a number' => ['soon.0123456789abcdef.c2lnbmF0dXJl'];
        yield 'two parts' => ['1000300.c2lnbmF0dXJl'];
        yield 'four parts' => ['1000300.0123.4567.c2lnbmF0dXJl'];
        yield 'empty' => [''];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('malformedTokens')]
    public function testAMalformedTokenIsNamedAsSuch(string $token): void
    {
        self::assertSame('The confirm token is malformed.', (new ConfirmationTokens('secret'))->verify($token, 'update_product', ['code' => 'MUG'], $this->caller));
    }

    /** The expiry second itself still counts; the next one does not. */
    public function testATokenIsValidUpToAndIncludingItsExpirySecond(): void
    {
        $now = 1_000_000;
        $tokens = new ConfirmationTokens('secret', 300, null, static function () use (&$now): int {
            return $now;
        });
        $token = $tokens->issue('update_product', ['code' => 'MUG'], $this->caller);

        $now += 300;
        self::assertNull($tokens->verify($token->value, 'update_product', ['code' => 'MUG'], $this->caller));
        $now += 1;
        self::assertSame('The confirm token has expired. Ask for a new preview.', $tokens->verify($token->value, 'update_product', ['code' => 'MUG'], $this->caller));
    }

    /**
     * The replay guard is keyed by the nonce, remembers a use for the token's
     * lifetime plus a margin, and keeps each token's use apart from the next.
     */
    public function testTheReplayGuardRemembersEachTokenByItsNonce(): void
    {
        $pool = new RecordingCachePool();
        $tokens = new ConfirmationTokens('secret', 300, $pool);
        $first = $tokens->issue('update_product', ['code' => 'MUG'], $this->caller);
        $second = $tokens->issue('update_product', ['code' => 'MUG'], $this->caller);

        self::assertNull($tokens->verify($first->value, 'update_product', ['code' => 'MUG'], $this->caller));
        self::assertNull($tokens->verify($second->value, 'update_product', ['code' => 'MUG'], $this->caller), 'another token is not used up by the first');

        $nonce = explode('.', $first->value)[1];
        self::assertSame(['value' => true, 'ttl' => 360], $pool->saved['koh_mcp_confirm_'.$nonce]);
        self::assertCount(2, $pool->saved);
        self::assertSame('The confirm token has already been used. Ask for a new preview.', $tokens->verify($first->value, 'update_product', ['code' => 'MUG'], $this->caller));
    }

    /** Key order does not matter at any depth; the order of a list does. */
    public function testNestedArgumentsAreCanonicalised(): void
    {
        $tokens = new ConfirmationTokens('secret');
        $token = $tokens->issue('update_product', ['code' => 'MUG', 'translations' => ['de' => ['name' => 'Becher', 'slug' => 'becher']]], $this->caller)->value;

        self::assertNull($tokens->verify($token, 'update_product', ['translations' => ['de' => ['slug' => 'becher', 'name' => 'Becher']], 'code' => 'MUG'], $this->caller));
        $list = $tokens->issue('set_product_taxons', ['taxons' => ['a', 'b']], $this->caller)->value;
        self::assertNotNull($tokens->verify($list, 'set_product_taxons', ['taxons' => ['b', 'a']], $this->caller));
    }

    /**
     * The tag on the binding: a portal caller whose link id equals a direct
     * caller's token id, both without any other difference, still signs apart.
     */
    public function testALinkIdNeverSignsLikeATokenId(): void
    {
        $tokens = new ConfirmationTokens('secret');
        $direct = new McpCaller('admin@example.com', null, 5);
        $portal = new McpCaller('admin@example.com', null, null, portalLink: '5');

        self::assertNotNull($tokens->verify($tokens->issue('update_product', ['code' => 'MUG'], $direct)->value, 'update_product', ['code' => 'MUG'], $portal));
        self::assertNotNull($tokens->verify($tokens->issue('update_product', ['code' => 'MUG'], $portal)->value, 'update_product', ['code' => 'MUG'], $direct));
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
