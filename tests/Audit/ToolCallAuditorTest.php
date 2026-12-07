<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Audit;

use Koh\SyliusMcp\Audit\ToolCallAuditor;
use Koh\SyliusMcp\Policy\ToolPolicyProvider;
use Koh\SyliusMcp\Security\McpCaller;
use Koh\SyliusMcp\Tests\Support\MemoryLogger;
use PHPUnit\Framework\TestCase;

final class ToolCallAuditorTest extends TestCase
{
    /**
     * The record answers the governance questions: who (user, token, client,
     * address), what (tool, class, arguments), and what came of it.
     */
    public function testARecordCarriesWhoWhatAndOutcome(): void
    {
        $logger = new MemoryLogger();
        (new ToolCallAuditor($logger))->record(
            'update_product',
            (new ToolPolicyProvider())->get('update_product'),
            new McpCaller('admin@example.com', ['mcp:write'], 42, 'mcpc_abc', '203.0.113.7'),
            ['code' => 'MUG'],
            'ok',
            microtime(true),
        );

        $context = $logger->records[0]['context'];
        self::assertSame(ToolCallAuditor::MESSAGE, $logger->records[0]['message']);
        self::assertSame('update_product', $context['tool']);
        self::assertSame('high_risk', $context['class']);
        self::assertSame('ok', $context['outcome']);
        self::assertSame('admin@example.com', $context['user']);
        self::assertSame(42, $context['token_id']);
        self::assertSame('mcpc_abc', $context['client_id']);
        self::assertSame('203.0.113.7', $context['ip']);
        self::assertSame(['code' => 'MUG'], $context['arguments']);
        self::assertIsInt($context['duration_ms']);
        self::assertNull($context['act']);
        self::assertNull($context['exchange_id']);
        self::assertNull($context['portal_link']);
    }

    /**
     * THR-PMG-026: a call through the portal gateway names the actor (the
     * gateway, the person's grant, the assistant), the exchange — the subject
     * token's jti, which the portal audit records too — and the link, beside
     * the administrator.
     */
    public function testAPortalCallRecordsActorExchangeAndLink(): void
    {
        $logger = new MemoryLogger();
        (new ToolCallAuditor($logger))->record(
            'update_product',
            (new ToolPolicyProvider())->get('update_product'),
            new McpCaller(
                'admin@example.com',
                ['mcp:read', 'mcp:write'],
                77,
                null,
                '198.51.100.2',
                act: ['sub' => 'portal-gateway', 'grant' => 'grant-9', 'client_id' => 'assistant-3'],
                exchangeId: 'jti-1',
                portalLink: '5',
            ),
            ['code' => 'MUG'],
            'preview',
            microtime(true),
        );

        $context = $logger->records[0]['context'];
        self::assertSame('admin@example.com', $context['user']);
        self::assertSame(77, $context['token_id']);
        self::assertSame(['sub' => 'portal-gateway', 'grant' => 'grant-9', 'client_id' => 'assistant-3'], $context['act']);
        self::assertSame('jti-1', $context['exchange_id']);
        self::assertSame('5', $context['portal_link']);
    }

    /** A cart's tokenValue is a bearer credential; addresses and e-mails are personal data. */
    public function testSecretsAndPersonalDataAreRedacted(): void
    {
        $redacted = (new ToolCallAuditor())->redact([
            'tokenValue' => 'cart-secret',
            'email' => 'jane@example.com',
            'billingAddress' => ['street' => 'Main 1', 'city' => 'Trier'],
            'shipping' => ['phoneNumber' => '0651', 'city' => 'Trier'],
            'code' => 'MUG',
        ]);

        self::assertSame([
            'tokenValue' => '[redacted]',
            'email' => '[redacted]',
            'billingAddress' => '[redacted]',
            'shipping' => ['phoneNumber' => '[redacted]', 'city' => 'Trier'],
            'code' => 'MUG',
        ], $redacted);
    }

    public function testLongTextIsCutAndTheFullCallIsHashed(): void
    {
        $logger = new MemoryLogger();
        $description = str_repeat('a', 5000);
        (new ToolCallAuditor($logger, 20))->record('update_product', null, McpCaller::anonymous(), ['description' => $description], 'denied', microtime(true));

        $context = $logger->records[0]['context'];
        self::assertSame(str_repeat('a', 20).'… [5000 chars]', $context['arguments']['description']);
        self::assertSame(hash('sha256', (string) json_encode(['description' => $description])), $context['arguments_sha256']);
    }

    /** 200 characters is the default cut, counted in characters, not bytes. */
    public function testTheDefaultCutIsTwoHundredCharacters(): void
    {
        $auditor = new ToolCallAuditor();

        self::assertSame(['t' => str_repeat('ü', 200)], $auditor->redact(['t' => str_repeat('ü', 200)]));
        self::assertSame(['t' => str_repeat('a', 200).'… [201 chars]'], $auditor->redact(['t' => str_repeat('a', 201)]));
    }

    public function testMultibyteTextIsCutByCharacters(): void
    {
        self::assertSame(['t' => 'äöüßé… [7 chars]'], (new ToolCallAuditor(maxLength: 5))->redact(['t' => 'äöüßéàè']));
    }

    /** Four levels below the arguments are kept; the fifth is summarised. */
    public function testDeepNestingIsCutBelowTheFourthLevel(): void
    {
        $redacted = (new ToolCallAuditor())->redact(['a' => ['b' => ['c' => ['d' => ['e' => ['f' => 1]], 'x' => 2]]]]);

        self::assertSame(['a' => ['b' => ['c' => ['d' => ['e' => ['…' => 'nested too deep']], 'x' => 2]]]], $redacted);
    }

    /** Scalars and null go in as they are; an object only by its type. */
    public function testObjectsAreRecordedByTypeOnly(): void
    {
        self::assertSame(
            ['n' => null, 'b' => false, 'i' => 3, 'o' => 'stdClass'],
            (new ToolCallAuditor())->redact(['n' => null, 'b' => false, 'i' => 3, 'o' => new \stdClass()]),
        );
    }

    /** Scopes, the hash over the unescaped call, duration in whole milliseconds, and the extra facts. */
    public function testScopesHashDurationAndExtraFactsAreRecorded(): void
    {
        $logger = new MemoryLogger();
        $auditor = new ToolCallAuditor($logger);
        $caller = new McpCaller('admin@example.com', ['mcp:read'], 42);

        $auditor->record('fetch_product', null, $caller, ['name' => 'Bücher'], 'ok', microtime(true) - 1000.0007, ['confirmed' => true]);
        $auditor->record('fetch_product', null, $caller, [], 'ok', microtime(true) - 1000.0002);

        $first = $logger->records[0]['context'];
        self::assertSame(['mcp:read'], $first['scopes']);
        self::assertNull($first['class']);
        self::assertSame(hash('sha256', '{"name":"Bücher"}'), $first['arguments_sha256']);
        self::assertSame(1_000_001, $first['duration_ms']);
        self::assertTrue($first['confirmed']);
        self::assertSame(1_000_000, $logger->records[1]['context']['duration_ms']);
    }

    /** Without a routed channel the auditor warns once; routed, never. */
    public function testAnUnroutedChannelIsWarnedAboutOnce(): void
    {
        $warnings = [];
        $warn = static function (string $message) use (&$warnings): void {
            $warnings[] = $message;
        };

        (new ToolCallAuditor(warn: $warn))->record('fetch_product', null, McpCaller::anonymous(), [], 'ok', microtime(true));
        self::assertSame([], $warnings);

        $unrouted = new ToolCallAuditor(unrouted: true, warn: $warn);
        $unrouted->record('fetch_product', null, McpCaller::anonymous(), [], 'ok', microtime(true));
        $unrouted->record('fetch_product', null, McpCaller::anonymous(), [], 'ok', microtime(true));
        self::assertCount(1, $warnings);
    }
}
