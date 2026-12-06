<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Policy;

use Koh\SyliusMcp\Policy\PreviewMode;
use Koh\SyliusMcp\Policy\ToolClass;
use Koh\SyliusMcp\Policy\ToolPolicyProvider;
use Mcp\Schema\ToolAnnotations;
use PHPUnit\Framework\TestCase;

final class ToolPolicyProviderTest extends TestCase
{
    public function testThePluginsCartToolsAreLowRiskWritesAndCheckoutIsHighRisk(): void
    {
        $policies = new ToolPolicyProvider();

        self::assertSame(ToolClass::Read, $policies->get('fetch_order')->class);
        self::assertSame(ToolClass::Write, $policies->get('add_item_to_order')->class);
        self::assertSame(ToolClass::HighRisk, $policies->get('complete_checkout')->class);
    }

    /** Financial transactions are not permitted for agents (handbook). */
    public function testCheckoutIsSwitchedOffUnlessTheApplicationSwitchesItOn(): void
    {
        self::assertFalse((new ToolPolicyProvider())->get('complete_checkout')->enabled);
        self::assertTrue((new ToolPolicyProvider(['complete_checkout' => ['enabled' => true]]))->get('complete_checkout')->enabled);
    }

    public function testHighRiskToolsNeedConfirmationAndReadToolsNever(): void
    {
        self::assertTrue((new ToolPolicyProvider())->get('update_product')->confirm);
        self::assertFalse((new ToolPolicyProvider())->get('add_item_to_order')->confirm);
        self::assertFalse((new ToolPolicyProvider(['search_products' => ['confirm' => true]]))->get('search_products')->confirm);
        self::assertFalse((new ToolPolicyProvider([], 'high_risk', false))->get('update_product')->confirm);
        self::assertTrue((new ToolPolicyProvider(['create_order' => ['confirm' => true]]))->get('create_order')->confirm);
    }

    public function testTheApplicationsCatalogueToolsAreHighRisk(): void
    {
        $policies = new ToolPolicyProvider();

        foreach (['create_product', 'import_product', 'update_product', 'create_article', 'update_article'] as $name) {
            self::assertSame(ToolClass::HighRisk, $policies->get($name)->class, $name);
        }
    }

    /** A tool nobody has classified is not assumed to be harmless. */
    public function testAnUnknownToolIsHighRiskByDefault(): void
    {
        $policy = (new ToolPolicyProvider())->get('delete_everything');

        self::assertSame(ToolClass::HighRisk, $policy->class);
        self::assertTrue($policy->unknown);
        self::assertTrue($policy->enabled);
    }

    public function testTheDefaultClassForUnknownToolsIsConfigurable(): void
    {
        self::assertSame(ToolClass::Read, (new ToolPolicyProvider([], 'read'))->get('anything')->class);
    }

    public function testConfigurationOverridesTheBuiltInTable(): void
    {
        $policies = new ToolPolicyProvider([
            'search_products' => ['enabled' => false],
            'create_order' => ['class' => 'high_risk', 'idempotent' => true],
        ]);

        self::assertFalse($policies->get('search_products')->enabled);
        self::assertSame(ToolClass::HighRisk, $policies->get('create_order')->class);
        self::assertTrue($policies->get('create_order')->idempotent);
        self::assertFalse($policies->get('create_order')->unknown);
    }

    public function testReadToolsAreAnnotatedAsSafe(): void
    {
        $hints = (new ToolPolicyProvider())->get('search_products')->annotations();

        self::assertTrue($hints->readOnlyHint);
        self::assertFalse($hints->destructiveHint);
        self::assertTrue($hints->idempotentHint);
        self::assertFalse($hints->openWorldHint);
    }

    public function testWriteToolsCarryTheirOwnHints(): void
    {
        $hints = (new ToolPolicyProvider())->get('complete_checkout')->annotations();

        self::assertFalse($hints->readOnlyHint);
        self::assertTrue($hints->destructiveHint);
        self::assertFalse($hints->idempotentHint);
    }

    /**
     * The policy is what the server enforces; a hint from the tool that
     * contradicts it would describe a tool the server does not serve.
     */
    public function testThePolicyWinsOverTheToolsOwnHintsButKeepsItsTitle(): void
    {
        $own = new ToolAnnotations(title: 'Checkout', readOnlyHint: true, destructiveHint: false);

        $hints = (new ToolPolicyProvider())->get('complete_checkout')->annotations($own);

        self::assertSame('Checkout', $hints->title);
        self::assertFalse($hints->readOnlyHint);
        self::assertTrue($hints->destructiveHint);
    }

    public function testAnUnclassifiedWriteToolIsAssumedDestructiveAndNotIdempotent(): void
    {
        $hints = (new ToolPolicyProvider())->get('unknown_tool')->annotations();

        self::assertTrue($hints->destructiveHint);
        self::assertFalse($hints->idempotentHint);
    }

    /**
     * The preview mode the portal gateway pins per tool: high-risk tools
     * preview without `confirm`, other writes with `dryRun`, reads need none.
     */
    public function testThePreviewModeFollowsClassAndConfirmation(): void
    {
        $policies = new ToolPolicyProvider();
        $expected = [
            'fetch_product' => PreviewMode::None,
            'list_articles' => PreviewMode::None,
            'content_product_search' => PreviewMode::None,
            'add_item_to_order' => PreviewMode::DryRun,
            'create_order' => PreviewMode::DryRun,
            'update_order_address' => PreviewMode::DryRun,
            'select_payment_method' => PreviewMode::DryRun,
            'select_shipping_method' => PreviewMode::DryRun,
            'complete_checkout' => PreviewMode::Confirm,
            'create_product' => PreviewMode::Confirm,
            'import_product' => PreviewMode::Confirm,
            'update_product' => PreviewMode::Confirm,
            'create_article' => PreviewMode::Confirm,
            'update_article' => PreviewMode::Confirm,
            'some_unclassified_tool' => PreviewMode::Confirm,
        ];
        foreach ($expected as $tool => $mode) {
            self::assertSame($mode, $policies->get($tool)->previewMode(), $tool);
        }

        self::assertSame(PreviewMode::DryRun, (new ToolPolicyProvider(['update_product' => ['confirm' => false]]))->get('update_product')->previewMode());
        self::assertSame(PreviewMode::DryRun, (new ToolPolicyProvider([], 'high_risk', false))->get('update_product')->previewMode());
        self::assertSame(PreviewMode::Confirm, (new ToolPolicyProvider(['create_order' => ['confirm' => true]]))->get('create_order')->previewMode());
    }
}
