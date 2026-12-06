<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Support;

use Koh\SyliusMcp\Security\McpCallerResolver;
use Koh\SyliusMcp\Security\McpTokenAttributes;
use Koh\SyliusMcp\Security\ToolAccessDecider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\User\InMemoryUser;

/**
 * A caller behind a bearer token, the way the firewall leaves it in the token
 * storage: user, roles, and the token attributes koh/sylius-mcp-oauth sets.
 */
trait McpSecurityFixtures
{
    /**
     * @param list<string>      $roles
     * @param list<string>|null $scopes null: the authenticator set no scope attribute
     */
    private static function callers(?string $user = 'admin@example.com', array $roles = ['ROLE_ADMINISTRATION_ACCESS'], ?array $scopes = ['mcp'], string $ip = '203.0.113.7'): McpCallerResolver
    {
        [$storage, $requests] = self::securityState($user, $roles, $scopes, $ip);

        return new McpCallerResolver($storage, $requests, consoleIsOperator: false);
    }

    /**
     * @param list<string>      $roles
     * @param list<string>|null $scopes
     *
     * @return array{TokenStorage, RequestStack}
     */
    private static function securityState(?string $user = 'admin@example.com', array $roles = ['ROLE_ADMINISTRATION_ACCESS'], ?array $scopes = ['mcp'], string $ip = '203.0.113.7'): array
    {
        $storage = new TokenStorage();
        if (null !== $user) {
            $token = new UsernamePasswordToken(new InMemoryUser($user, null, $roles), 'mcp', $roles);
            if (null !== $scopes) {
                $token->setAttribute(McpTokenAttributes::SCOPES, $scopes);
            }
            $token->setAttribute(McpTokenAttributes::TOKEN_ID, 42);
            $token->setAttribute(McpTokenAttributes::CLIENT_ID, 'mcpc_test');
            $storage->setToken($token);
        }

        $requests = new RequestStack();
        $requests->push(Request::create('https://shop.example.com/_mcp', 'POST', server: ['REMOTE_ADDR' => $ip]));

        return [$storage, $requests];
    }

    /**
     * A caller behind a token from portal token exchange: no OAuth client of
     * the shop, an actor, an exchange id and a portal link.
     *
     * @param list<string> $scopes
     */
    private static function portalCallers(int $tokenId = 77, int|string $link = 5, string $exchangeId = 'jti-1', string $user = 'admin@example.com', array $scopes = ['mcp:read', 'mcp:write']): McpCallerResolver
    {
        $roles = ['ROLE_ADMINISTRATION_ACCESS'];
        $storage = new TokenStorage();
        $token = new UsernamePasswordToken(new InMemoryUser($user, null, $roles), 'mcp', $roles);
        $token->setAttribute(McpTokenAttributes::SCOPES, $scopes);
        $token->setAttribute(McpTokenAttributes::TOKEN_ID, $tokenId);
        $token->setAttribute(McpTokenAttributes::CLIENT_ID, null);
        $token->setAttribute(McpTokenAttributes::ACT, ['sub' => 'portal-gateway', 'grant' => 'grant-9', 'client_id' => 'assistant-3']);
        $token->setAttribute(McpTokenAttributes::EXCHANGE_ID, $exchangeId);
        $token->setAttribute(McpTokenAttributes::PORTAL_LINK, $link);
        $storage->setToken($token);

        $requests = new RequestStack();
        $requests->push(Request::create('https://shop.example.com/_mcp', 'POST', server: ['REMOTE_ADDR' => '198.51.100.2']));

        return new McpCallerResolver($storage, $requests, consoleIsOperator: false);
    }

    /** @param list<string> $granted */
    private static function checker(array $granted): AuthorizationCheckerInterface
    {
        return new class($granted) implements AuthorizationCheckerInterface {
            /** @param list<string> $granted */
            public function __construct(private readonly array $granted)
            {
            }

            public function isGranted(mixed $attribute, mixed $subject = null, ?AccessDecision $accessDecision = null): bool
            {
                return \in_array($attribute, $this->granted, true);
            }
        };
    }

    /**
     * The fixtures' installation has named its high-risk role; a fresh one
     * has not and refuses high-risk tools (AUD-016-F01).
     *
     * @var array<string, list<string>>
     */
    private const CONFIGURED_CLASS_ROLES = ['high_risk' => ['ROLE_ADMINISTRATION_ACCESS']];

    /**
     * @param list<string>                               $granted
     * @param array<string, list<string>>                $classRoles
     * @param array<string, array{roles?: list<string>}> $toolRoles
     */
    private static function decider(array $granted = ['ROLE_ADMINISTRATION_ACCESS'], array $classRoles = self::CONFIGURED_CLASS_ROLES, array $toolRoles = []): ToolAccessDecider
    {
        return new ToolAccessDecider(self::checker($granted), $classRoles, $toolRoles);
    }
}
