<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Write;

use Doctrine\Persistence\ObjectRepository;
use Koh\SyliusMcp\Policy\ToolClass;
use Koh\SyliusMcp\Policy\ToolPolicy;
use Koh\SyliusMcp\Security\McpCaller;
use Koh\SyliusMcp\Write\ConfirmationTokens;
use Koh\SyliusMcp\Write\DraftPolicy;
use Koh\SyliusMcp\Write\Preview\ToolPreviewInterface;
use Koh\SyliusMcp\Write\WriteGate;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Product;

/**
 * The write gate on its own: what a preview says, and what a read tool never
 * goes through.
 */
final class WriteGateTest extends TestCase
{
    private McpCaller $caller;

    protected function setUp(): void
    {
        $this->caller = new McpCaller('admin@example.com', ['mcp:write'], 42);
    }

    /** A read tool passes untouched: even a dryRun argument is the tool's own business. */
    public function testAReadToolRunsWithItsArgumentsUntouched(): void
    {
        $decision = $this->gate()->before(new ToolPolicy('search_products', ToolClass::Read), $this->caller, ['q' => 'mug', 'dryRun' => true]);

        self::assertTrue($decision->runs);
        self::assertSame(['q' => 'mug', 'dryRun' => true], $decision->arguments);
        self::assertNull($decision->preview);
    }

    public function testADraftRefusalSaysItIsARefusal(): void
    {
        $decision = $this->gate()->before(new ToolPolicy('update_article', ToolClass::Write), $this->caller, ['code' => 'a', 'enabled' => true]);

        self::assertFalse($decision->runs);
        self::assertSame('draft_refused', $decision->outcome);
        self::assertStringStartsWith('Refused: enabled: true is not allowed', (string) $decision->refusal);
    }

    /** The preview names tool, class, mode and the arguments the tool would get. */
    public function testThePreviewDescribesTheCall(): void
    {
        $draft = $this->gate()->before(new ToolPolicy('create_article', ToolClass::Write), $this->caller, ['title' => 'T', 'dryRun' => true]);
        self::assertSame([
            'dry_run' => true,
            'tool' => 'create_article',
            'class' => 'write',
            'executed' => false,
            'mode' => 'draft',
            'arguments' => ['title' => 'T', 'publish' => false],
            'preview' => ['summary' => 'No preview is available for this tool; it would be called with the arguments above.'],
            'draft_notes' => ['publish set to false (draft mode).'],
        ], $draft->preview);

        $live = $this->gate()->before(new ToolPolicy('my_tool', ToolClass::Write), $this->caller, ['x' => 1, 'dryRun' => true]);
        self::assertSame('live', $live->preview['mode'] ?? null);
        self::assertArrayNotHasKey('draft_notes', (array) $live->preview);
        self::assertArrayNotHasKey('confirm', (array) $live->preview);
    }

    /** The first provider that supports the tool writes the preview. */
    public function testTheFirstSupportingPreviewWins(): void
    {
        $gate = $this->gate([self::preview('first'), self::preview('second')]);

        $decision = $gate->before(new ToolPolicy('my_tool', ToolClass::Write), $this->caller, ['dryRun' => true]);

        self::assertSame(['by' => 'first'], $decision->preview['preview'] ?? null);
    }

    /** A confirmed write runs with the draft arguments and says it was confirmed. */
    public function testAConfirmedWriteRunsConfirmed(): void
    {
        $gate = $this->gate();
        $policy = new ToolPolicy('my_tool', ToolClass::HighRisk, confirm: true);
        $preview = $gate->before($policy, $this->caller, ['x' => 1]);
        self::assertIsString($preview->preview['confirm'] ?? null);
        self::assertStringContainsString('call my_tool again', (string) ($preview->preview['next_step'] ?? ''));

        $decision = $gate->before($policy, $this->caller, ['x' => 1, 'confirm' => $preview->preview['confirm']]);

        self::assertTrue($decision->runs);
        self::assertTrue($decision->confirmed);
        self::assertSame(['x' => 1], $decision->arguments);
    }

    /** After the call only a write tool has draft work to do. */
    public function testOnlyAWriteToolIsHandedToTheDraftPolicyAfterwards(): void
    {
        $product = new Product();
        $product->setCode('NEW');
        $product->setEnabled(true);
        $products = $this->createStub(ObjectRepository::class);
        $products->method('findOneBy')->willReturn($product);
        $gate = new WriteGate(new DraftPolicy(false, [], $products), new ConfirmationTokens('secret'));

        self::assertNull($gate->after(new ToolPolicy('create_product', ToolClass::Read), ['code' => 'NEW'], ['status' => 'created']));
        self::assertTrue($product->isEnabled());

        self::assertStringContainsString('saved as a draft', (string) $gate->after(new ToolPolicy('create_product', ToolClass::HighRisk), ['code' => 'NEW'], ['status' => 'created']));
        self::assertFalse($product->isEnabled());
    }

    /** @param list<ToolPreviewInterface> $previews */
    private function gate(array $previews = []): WriteGate
    {
        return new WriteGate(new DraftPolicy(), new ConfirmationTokens('secret'), $previews);
    }

    private static function preview(string $by): ToolPreviewInterface
    {
        return new class($by) implements ToolPreviewInterface {
            public function __construct(private readonly string $by)
            {
            }

            public function supports(string $tool): bool
            {
                return true;
            }

            public function preview(string $tool, array $arguments): array
            {
                return ['by' => $this->by];
            }
        };
    }
}
