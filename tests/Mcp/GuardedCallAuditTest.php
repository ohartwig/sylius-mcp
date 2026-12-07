<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Mcp;

use Doctrine\Persistence\ObjectRepository;
use Koh\SyliusMcp\Audit\ToolCallAuditor;
use Koh\SyliusMcp\Mcp\GuardedCallToolHandler;
use Koh\SyliusMcp\Mcp\GuardedReadResourceHandler;
use Koh\SyliusMcp\Mcp\PolicyRegistry;
use Koh\SyliusMcp\Policy\ToolPolicyProvider;
use Koh\SyliusMcp\Security\McpCallerResolver;
use Koh\SyliusMcp\Tests\Support\McpHarness;
use Koh\SyliusMcp\Tests\Support\McpSecurityFixtures;
use Koh\SyliusMcp\Tests\Support\MemoryLogger;
use Koh\SyliusMcp\Tests\Support\RecordingTool;
use Koh\SyliusMcp\Write\ConfirmationTokens;
use Koh\SyliusMcp\Write\DraftPolicy;
use Koh\SyliusMcp\Write\WriteGate;
use Mcp\Capability\Registry;
use Mcp\Capability\Registry\ReferenceHandler;
use Mcp\Schema\Content\TextResourceContents;
use Mcp\Schema\JsonRpc\Error;
use Mcp\Schema\JsonRpc\Request;
use Mcp\Schema\JsonRpc\Response;
use Mcp\Schema\Request\CallToolRequest;
use Mcp\Schema\Request\ReadResourceRequest;
use Mcp\Schema\Result\ReadResourceResult;
use Mcp\Schema\Tool;
use Mcp\Server\Handler\Request\CallToolHandler;
use Mcp\Server\Handler\Request\RequestHandlerInterface;
use Mcp\Server\Session\InMemorySessionStore;
use Mcp\Server\Session\Session;
use Mcp\Server\Session\SessionInterface;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Product;

/**
 * Every way a call ends leaves exactly one audit record that says how, and
 * the operator log names the tool — the trail an incident is read from.
 */
final class GuardedCallAuditTest extends TestCase
{
    use McpHarness;
    use McpSecurityFixtures;

    /** @var array<string, RecordingTool> */
    private array $tools = [];

    private PolicyRegistry $registry;

    private MemoryLogger $audit;

    private MemoryLogger $log;

    private Product $product;

    protected function setUp(): void
    {
        $this->registry = new PolicyRegistry(new Registry(), new ToolPolicyProvider());
        $this->audit = new MemoryLogger();
        $this->log = new MemoryLogger();
        $this->product = new Product();
        $this->product->setCode('NEW');
        $this->product->setEnabled(true);

        foreach (['update_product' => ['code' => 'MUG', 'status' => 'updated'], 'create_product' => ['code' => 'NEW', 'status' => 'created'], 'update_article' => ['ok' => true], 'search_products' => ['ok' => true]] as $name => $result) {
            $this->tools[$name] = new RecordingTool($result);
            $this->registry->registerTool(
                new Tool($name, null, ['type' => 'object', 'properties' => ['code' => ['type' => 'string'], 'description' => ['type' => 'string']]], $name, null),
                [$this->tools[$name], '__invoke'],
            );
        }
    }

    public function testAnUnknownToolIsRecordedOnceAndAnsweredByTheSdk(): void
    {
        $response = $this->handler()->handle(self::request('nope', ['code' => 'X']), new Session(new InMemorySessionStore()));

        self::assertInstanceOf(Error::class, $response);
        self::assertSame(['unknown_tool'], $this->outcomes());
        self::assertNull($this->audit->records[0]['context']['class']);
        self::assertSame('nope', $this->audit->records[0]['context']['tool']);
    }

    public function testARefusalIsLoggedWithToolUserAndReason(): void
    {
        self::callTool($this->handler(self::callers(scopes: ['mcp:read'])), 'update_product', ['code' => 'MUG']);

        self::assertSame(['denied'], $this->outcomes());
        self::assertCount(1, $this->log->records);
        self::assertSame('warning', $this->log->records[0]['level']);
        $context = $this->log->records[0]['context'];
        self::assertSame('update_product', $context['tool']);
        self::assertSame('admin@example.com', $context['user']);
        self::assertStringContainsString('mcp:write', (string) $context['reason']);
    }

    /** A failing gate is logged in full for the operator and recorded by exception class. */
    public function testAFailingGateIsLoggedAndRecorded(): void
    {
        $products = $this->createStub(ObjectRepository::class);
        $products->method('findOneBy')->willThrowException(new \RuntimeException('SQLSTATE[HY000]'));

        $response = $this->handler(products: $products)->handle(self::request('update_product', ['code' => 'MUG', 'description' => 'x']), new Session(new InMemorySessionStore()));

        self::assertInstanceOf(Error::class, $response);
        self::assertSame(['error'], $this->outcomes());
        self::assertSame(\RuntimeException::class, $this->audit->records[0]['context']['error']);
        self::assertSame('error', $this->log->records[0]['level']);
        self::assertSame('update_product', $this->log->records[0]['context']['tool']);
        self::assertInstanceOf(\RuntimeException::class, $this->log->records[0]['context']['exception']);
    }

    public function testADraftRefusalIsRecordedWithItsReason(): void
    {
        $result = self::callTool($this->handler(), 'update_article', ['code' => 'a', 'enabled' => true]);

        self::assertTrue($result->isError);
        self::assertSame(['draft_refused'], $this->outcomes());
        self::assertStringStartsWith('Refused: ', (string) $this->audit->records[0]['context']['reason']);
    }

    /** A preview is recorded as such and answered as text too, for clients that read only text. */
    public function testAPreviewIsRecordedAndAnsweredAsText(): void
    {
        $result = self::callTool($this->handler(), 'update_product', ['code' => 'MUG', 'description' => 'x']);

        self::assertSame(['preview'], $this->outcomes());
        self::assertStringContainsString('"dry_run": true', self::text($result));
        self::assertSame([], $this->tools['update_product']->calls);
    }

    /** The confirmed call is marked confirmed in the audit; an unconfirmed one is not. */
    public function testAConfirmedCallIsRecordedAsConfirmed(): void
    {
        $handler = $this->handler();
        $confirm = self::callTool($handler, 'update_product', ['code' => 'MUG', 'description' => 'x'])->structuredContent['data']['confirm'] ?? null;
        self::assertIsString($confirm);
        self::callTool($handler, 'update_product', ['code' => 'MUG', 'description' => 'x', 'confirm' => $confirm]);
        self::callTool($handler, 'search_products', ['code' => 'MUG']);

        self::assertSame(['preview', 'ok', 'ok'], $this->outcomes());
        self::assertTrue($this->audit->records[1]['context']['confirmed'] ?? null);
        self::assertArrayNotHasKey('confirmed', $this->audit->records[2]['context']);
    }

    /** The draft policy's note on a created product reaches the agent, after the fence. */
    public function testTheDraftNoteOnACreatedProductReachesTheAgent(): void
    {
        $handler = $this->handler();
        $confirm = self::callTool($handler, 'create_product', ['code' => 'NEW'])->structuredContent['data']['confirm'] ?? null;
        self::assertIsString($confirm);

        $result = self::callTool($handler, 'create_product', ['code' => 'NEW', 'confirm' => $confirm]);

        self::assertFalse($this->product->isEnabled());
        self::assertStringContainsString('Product "NEW" was saved as a draft', self::text($result));
        $notes = $result->meta['koh/notes'] ?? [];
        self::assertCount(2, $notes);
        self::assertStringContainsString('saved disabled', $notes[0]);
    }

    /** A plain read leaves the result as the tool made it: no notes appended. */
    public function testACallWithoutNotesGetsNoNotes(): void
    {
        $result = self::callTool($this->handler(), 'search_products', ['code' => 'MUG']);

        self::assertArrayNotHasKey('koh/notes', $result->meta ?? []);
    }

    public function testResourceReadsAreRecordedUnderTheirUri(): void
    {
        $ok = $this->resources(self::callers(), new Response(1, new ReadResourceResult([new TextResourceContents('sylius://channels', 'application/json', '[]')])));
        $ok->handle(self::readRequest(), new Session(new InMemorySessionStore()));
        $failing = $this->resources(self::callers(), new Error(1, Error::INTERNAL_ERROR, 'boom'));
        $failing->handle(self::readRequest(), new Session(new InMemorySessionStore()));
        $denied = $this->resources(self::callers(user: null), new Error(1, Error::INTERNAL_ERROR, 'never reached'));
        $denied->handle(self::readRequest(), new Session(new InMemorySessionStore()));

        self::assertSame(['ok', 'error', 'denied'], $this->outcomes());
        foreach ($this->audit->records as $record) {
            self::assertSame('resource:sylius://channels', $record['context']['tool']);
        }
        self::assertSame('no read scope', $this->audit->records[2]['context']['reason']);
    }

    /** @return list<mixed> */
    private function outcomes(): array
    {
        return array_map(static fn (array $r): mixed => $r['context']['outcome'], $this->audit->records);
    }

    /** @param ObjectRepository<object>|null $products */
    private function handler(?McpCallerResolver $callers = null, ?ObjectRepository $products = null): GuardedCallToolHandler
    {
        if (null === $products) {
            $products = $this->createStub(ObjectRepository::class);
            $products->method('findOneBy')->willReturnCallback(fn (array $c): ?Product => 'NEW' === ($c['code'] ?? null) ? $this->product : null);
        }

        return new GuardedCallToolHandler(
            $this->registry,
            new CallToolHandler($this->registry, new ReferenceHandler()),
            new ToolPolicyProvider(),
            self::decider(),
            $callers ?? self::callers(),
            auditor: new ToolCallAuditor($this->audit),
            writes: new WriteGate(new DraftPolicy(false, [], $products), new ConfirmationTokens('secret')),
            logger: $this->log,
        );
    }

    /** @param Response<ReadResourceResult>|Error $answer */
    private function resources(McpCallerResolver $callers, Response|Error $answer): GuardedReadResourceHandler
    {
        $inner = new class($answer) implements RequestHandlerInterface {
            /** @param Response<ReadResourceResult>|Error $answer */
            public function __construct(private readonly Response|Error $answer)
            {
            }

            public function supports(Request $request): bool
            {
                return true;
            }

            public function handle(Request $request, SessionInterface $session): Response|Error
            {
                return $this->answer;
            }
        };

        return new GuardedReadResourceHandler($inner, $callers, new ToolCallAuditor($this->audit));
    }

    /** @param array<string, mixed> $arguments */
    private static function request(string $name, array $arguments): CallToolRequest
    {
        return CallToolRequest::fromArray(['jsonrpc' => '2.0', 'id' => 7, 'method' => 'tools/call', 'params' => ['name' => $name, 'arguments' => $arguments]]);
    }

    private static function readRequest(): ReadResourceRequest
    {
        return ReadResourceRequest::fromArray(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'resources/read', 'params' => ['uri' => 'sylius://channels']]);
    }
}
