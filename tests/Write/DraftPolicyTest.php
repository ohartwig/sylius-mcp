<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Write;

use Doctrine\Persistence\ObjectManager;
use Doctrine\Persistence\ObjectRepository;
use Koh\SyliusMcp\Write\DraftPolicy;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Product;

/**
 * What an agent writes stays off the storefront until a person publishes it.
 */
final class DraftPolicyTest extends TestCase
{
    public function testANewArticleIsNotPublished(): void
    {
        $outcome = (new DraftPolicy())->before('create_article', ['title' => 'T', 'content' => 'C', 'publish' => true]);

        self::assertFalse($outcome->arguments['publish']);
        self::assertNotSame([], $outcome->notes);
    }

    public function testAnAgentMayEditAnArticleButNotPublishIt(): void
    {
        $policy = new DraftPolicy();

        self::assertNotNull($policy->before('update_article', ['code' => 'a', 'enabled' => true])->refusal);
        self::assertNull($policy->before('update_article', ['code' => 'a', 'title' => 'T'])->refusal);
        self::assertNull($policy->before('update_article', ['code' => 'a', 'enabled' => false])->refusal);
    }

    /**
     * AUD-016-F03: the confirmation comes from the agent that asked for the
     * preview, so it cannot be the guard for an edit customers see at once.
     * By default update_product edits drafts only; a draft stays editable.
     */
    public function testF03ALiveProductIsRefusedByDefault(): void
    {
        $policy = new DraftPolicy(false, [], $this->repository(['MUG' => $this->product('MUG', true), 'NEW' => $this->product('NEW', false)]));

        self::assertStringContainsString('is live', (string) $policy->before('update_product', ['code' => 'MUG', 'description' => 'x'])->refusal);
        self::assertNull($policy->before('update_product', ['code' => 'NEW', 'description' => 'x'])->refusal);
    }

    /**
     * An image on a live product follows the live-edit rule of update_product
     * (owner decision 2026-12-07): refused by default, allowed where the
     * installation lets agents edit live products, still configurable alone.
     */
    public function testProductImagesFollowTheLiveEditRule(): void
    {
        $products = $this->repository(['MUG' => $this->product('MUG', true)]);
        $call = ['product' => 'MUG', 'file_ref' => 'mcp-upload:v1:x'];

        self::assertStringContainsString('is live', (string) (new DraftPolicy(false, [], $products))->before('add_product_image_by_ref', $call)->refusal);
        self::assertNull((new DraftPolicy(false, ['update_product' => ['refuse_live_product' => null]], $products))->before('add_product_image_by_ref', $call)->refusal);
        self::assertNull((new DraftPolicy(true, [], $products))->before('add_product_image_by_ref', $call)->refusal);
        self::assertNotNull((new DraftPolicy(false, ['update_product' => ['refuse_live_product' => null], 'add_product_image_by_ref' => ['refuse_live_product' => 'product']], $products))->before('add_product_image_by_ref', $call)->refusal);
    }

    /** `writes.live: true` is the operator's opt-in to edits of live products. */
    public function testF03LiveWritesAllowEditsToLiveProducts(): void
    {
        $policy = new DraftPolicy(true, [], $this->repository(['MUG' => $this->product('MUG', true)]));

        self::assertNull($policy->before('update_product', ['code' => 'MUG', 'description' => 'x'])->refusal);
    }

    /** The rule still exists for an application that wants it. */
    public function testAConfiguredRuleRefusesEditsToLiveProducts(): void
    {
        $policy = new DraftPolicy(false, ['update_product' => ['refuse_live_product' => 'code']], $this->repository(['MUG' => $this->product('MUG', true), 'NEW' => $this->product('NEW', false)]));

        self::assertStringContainsString('is live', (string) $policy->before('update_product', ['code' => 'MUG', 'description' => 'x'])->refusal);
        self::assertNull($policy->before('update_product', ['code' => 'NEW', 'description' => 'x'])->refusal);
    }

    /**
     * An explicit null lifts one built-in rule for one tool: agents may edit
     * live products, and every other draft rule stays.
     */
    public function testANullRefuseLiveProductLetsAgentsEditLiveProducts(): void
    {
        $created = $this->product('NEW', true);
        $policy = new DraftPolicy(false, ['update_product' => ['refuse_live_product' => null]], $this->repository(['MUG' => $this->product('MUG', true), 'NEW' => $created]));

        self::assertNull($policy->before('update_product', ['code' => 'MUG', 'description' => 'x'])->refusal);
        self::assertFalse($policy->governs('update_product'), 'nothing left to enforce: the preview says live');

        self::assertFalse($policy->before('create_article', ['publish' => true])->arguments['publish'], 'articles stay unpublished');
        self::assertNotNull($policy->before('update_article', ['code' => 'a', 'enabled' => true])->refusal, 'articles are not published by an agent');
        $policy->after('create_product', ['code' => 'NEW'], ['status' => 'created']);
        self::assertFalse($created->isEnabled(), 'created products stay disabled');
    }

    /** A key that is not configured keeps the built-in value. */
    public function testAnAbsentKeyKeepsTheBuiltInRule(): void
    {
        $policy = new DraftPolicy(false, ['update_product' => ['force' => ['note' => 'agent']]], $this->repository(['MUG' => $this->product('MUG', true)]));

        self::assertStringContainsString('is live', (string) $policy->before('update_product', ['code' => 'MUG', 'description' => 'x'])->refusal);
    }

    public function testANullDisableCreatedProductOnlyLiftsThatTool(): void
    {
        $imported = $this->product('IMP', true);
        $created = $this->product('NEW', true);
        $policy = new DraftPolicy(false, ['import_product' => ['disable_created_product' => null]], $this->repository(['IMP' => $imported, 'NEW' => $created, 'MUG' => $this->product('MUG', true)]));

        self::assertNull($policy->after('import_product', ['code' => 'IMP'], ['status' => 'created']));
        self::assertTrue($imported->isEnabled());
        $policy->after('create_product', ['code' => 'NEW'], ['status' => 'created']);
        self::assertFalse($created->isEnabled(), 'create_product keeps its rule');
        self::assertNotNull($policy->before('update_product', ['code' => 'MUG'])->refusal, 'update_product keeps its rule');
    }

    /**
     * create_product enables what it creates. The policy disables it right
     * after — only when this call created it.
     */
    public function testACreatedProductIsDisabledAfterwards(): void
    {
        $product = $this->product('NEW', true);
        $manager = $this->createMock(ObjectManager::class);
        $manager->expects(self::once())->method('flush');
        $policy = new DraftPolicy(false, [], $this->repository(['NEW' => $product]), $manager);

        $note = $policy->after('create_product', ['code' => 'NEW'], ['code' => 'NEW', 'status' => 'created']);

        self::assertFalse($product->isEnabled());
        self::assertStringContainsString('draft', (string) $note);
    }

    public function testAnExistingProductIsLeftAlone(): void
    {
        $product = $this->product('OLD', true);
        $policy = new DraftPolicy(false, [], $this->repository(['OLD' => $product]));

        self::assertNull($policy->after('import_product', ['code' => 'OLD'], ['code' => 'OLD', 'status' => 'exists']));
        self::assertTrue($product->isEnabled());
    }

    public function testLiveModeChangesNothing(): void
    {
        $product = $this->product('NEW', true);
        $policy = new DraftPolicy(true, [], $this->repository(['NEW' => $product]));

        self::assertTrue($policy->before('create_article', ['publish' => true])->arguments['publish']);
        self::assertNull($policy->before('update_article', ['enabled' => true])->refusal);
        self::assertNull($policy->after('create_product', ['code' => 'NEW'], ['status' => 'created']));
        self::assertTrue($product->isEnabled());
    }

    public function testConfiguredRulesExtendTheBuiltInOnes(): void
    {
        $policy = new DraftPolicy(false, ['my_tool' => ['force' => ['visible' => false]], 'create_article' => ['refuse' => ['category' => 'Ads']]]);

        self::assertFalse($policy->before('my_tool', ['visible' => true])->arguments['visible']);
        self::assertNotNull($policy->before('create_article', ['category' => 'Ads'])->refusal);
        self::assertFalse($policy->before('create_article', ['category' => 'News', 'publish' => true])->arguments['publish'], 'the built-in force stays');
    }

    /**
     * Lifting update_product's live-edit rule lifts it for images too, and
     * keeps whatever else the image tool is configured with.
     */
    public function testTheInheritedLiveEditRuleKeepsTheImageToolsOtherRules(): void
    {
        $products = $this->repository(['MUG' => $this->product('MUG', true)]);
        $policy = new DraftPolicy(false, [
            'update_product' => ['refuse_live_product' => null],
            'add_product_image_by_ref' => ['force' => ['position' => 'last']],
        ], $products);

        $outcome = $policy->before('add_product_image_by_ref', ['product' => 'MUG', 'file_ref' => 'mcp-upload:v1:x', 'position' => 'first']);

        self::assertNull($outcome->refusal);
        self::assertSame('last', $outcome->arguments['position']);
        self::assertSame(['position set to "last" (draft mode).'], $outcome->notes);
    }

    /** A configured argument name replaces the built-in one; an empty one keeps it. */
    public function testAConfiguredLiveProductArgumentReplacesTheBuiltInOne(): void
    {
        $products = $this->repository(['MUG' => $this->product('MUG', true)]);

        $bySku = new DraftPolicy(false, ['update_product' => ['refuse_live_product' => 'sku']], $products);
        self::assertNotNull($bySku->before('update_product', ['sku' => 'MUG'])->refusal);
        self::assertNull($bySku->before('update_product', ['code' => 'MUG'])->refusal);

        $empty = new DraftPolicy(false, ['update_product' => ['refuse_live_product' => '']], $products);
        self::assertNotNull($empty->before('update_product', ['code' => 'MUG'])->refusal);
    }

    /** A forced argument the agent did not send is still worth a note. */
    public function testAForcedArgumentThatWasMissingIsNoted(): void
    {
        $outcome = (new DraftPolicy())->before('create_article', ['title' => 'T']);

        self::assertFalse($outcome->arguments['publish']);
        self::assertSame(['publish set to false (draft mode).'], $outcome->notes);
        self::assertSame([], (new DraftPolicy())->before('create_article', ['title' => 'T', 'publish' => false])->notes);
    }

    /** Without a repository there is no product to look up, and nothing is refused. */
    public function testWithoutARepositoryNoProductIsLookedUp(): void
    {
        self::assertNull((new DraftPolicy())->before('update_product', ['code' => 'MUG'])->refusal);
    }

    /** An empty code names no product: the repository is not asked. */
    public function testAnEmptyCodeNamesNoProduct(): void
    {
        $repository = $this->createMock(ObjectRepository::class);
        $repository->expects(self::never())->method('findOneBy');

        self::assertNull((new DraftPolicy(false, [], $repository))->before('update_product', ['code' => ''])->refusal);
    }

    private function product(string $code, bool $enabled): Product
    {
        $product = new Product();
        $product->setCode($code);
        $product->setEnabled($enabled);

        return $product;
    }

    /**
     * @param array<string, Product> $products
     *
     * @return ObjectRepository<object>
     */
    private function repository(array $products): ObjectRepository
    {
        $repository = $this->createStub(ObjectRepository::class);
        $repository->method('findOneBy')->willReturnCallback(static fn (array $criteria): ?Product => $products[$criteria['code']] ?? null);

        return $repository;
    }
}
