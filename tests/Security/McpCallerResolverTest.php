<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Security;

use Koh\SyliusMcp\Security\McpCallerResolver;
use Koh\SyliusMcp\Security\McpTokenAttributes;
use Koh\SyliusMcp\Tests\Support\McpSecurityFixtures;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class McpCallerResolverTest extends TestCase
{
    use McpSecurityFixtures;

    /** The attribute names are the contract with koh/sylius-mcp-oauth; both sides pin them. */
    public function testTheAttributeNamesAreTheContract(): void
    {
        self::assertSame('koh_mcp.token_id', McpTokenAttributes::TOKEN_ID);
        self::assertSame('koh_mcp.client_id', McpTokenAttributes::CLIENT_ID);
        self::assertSame('koh_mcp.scopes', McpTokenAttributes::SCOPES);
        self::assertSame('koh_mcp.audience', McpTokenAttributes::AUDIENCE);
        self::assertSame('koh_mcp.act', McpTokenAttributes::ACT);
        self::assertSame('koh_mcp.exchange_id', McpTokenAttributes::EXCHANGE_ID);
        self::assertSame('koh_mcp.portal_link', McpTokenAttributes::PORTAL_LINK);
    }

    public function testADirectTokenHasNoPortalFacts(): void
    {
        $caller = self::callers()->resolve();

        self::assertSame(42, $caller->tokenId);
        self::assertSame('mcpc_test', $caller->clientId);
        self::assertNull($caller->act);
        self::assertNull($caller->exchangeId);
        self::assertNull($caller->portalLink);
        self::assertFalse($caller->viaPortal());
    }

    public function testAnExchangedTokenCarriesActorExchangeAndLink(): void
    {
        $caller = self::portalCallers(tokenId: 77, link: 5, exchangeId: 'jti-1')->resolve();

        self::assertSame('admin@example.com', $caller->user);
        self::assertSame(77, $caller->tokenId);
        self::assertNull($caller->clientId);
        self::assertSame(['sub' => 'portal-gateway', 'grant' => 'grant-9', 'client_id' => 'assistant-3'], $caller->act);
        self::assertSame('jti-1', $caller->exchangeId);
        self::assertSame('5', $caller->portalLink);
        self::assertTrue($caller->viaPortal());
        self::assertTrue($caller->mayWrite());
    }

    /** The actor goes into the audit verbatim: only the three defined members, only strings. */
    public function testMalformedPortalAttributesAreDropped(): void
    {
        $token = new UsernamePasswordToken(new InMemoryUser('admin@example.com', null, []), 'mcp', []);
        $token->setAttribute(McpTokenAttributes::ACT, ['sub' => 'portal-gateway', 'grant' => ['x'], 'injected' => 'y']);
        $token->setAttribute(McpTokenAttributes::EXCHANGE_ID, 12);
        $token->setAttribute(McpTokenAttributes::PORTAL_LINK, '');
        $storage = new TokenStorage();
        $storage->setToken($token);

        $caller = (new McpCallerResolver($storage, null, consoleIsOperator: false))->resolve();

        self::assertSame(['sub' => 'portal-gateway'], $caller->act);
        self::assertNull($caller->exchangeId);
        self::assertNull($caller->portalLink);
        self::assertFalse($caller->viaPortal());
    }
}
