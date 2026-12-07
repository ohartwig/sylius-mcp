<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tests\Write\Preview;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Persistence\ObjectRepository;
use Koh\SyliusMcp\Write\Preview\CheckoutPreview;
use Koh\SyliusMcp\Write\Preview\ProductWritePreview;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Core\Model\Product;
use Sylius\Component\Core\Model\ProductVariantInterface;

final class PreviewTest extends TestCase
{
    public function testCreatingAnExistingProductIsANoOp(): void
    {
        $existing = new Product();
        $existing->setCode('MUG');
        $existing->setCurrentLocale('de_DE');
        $existing->setFallbackLocale('de_DE');
        $existing->setName('Mug');

        $preview = (new ProductWritePreview($this->repo(['MUG' => $existing]), $this->repo([]), $this->repo([])))
            ->preview('create_product', ['code' => 'MUG', 'name' => 'Mug', 'price' => 100]);

        self::assertSame('none', $preview['effect']);
    }

    /** A reviewer sees whether the channel and taxon the call names exist. */
    public function testCreatingReportsMissingChannelAndTaxon(): void
    {
        $preview = (new ProductWritePreview($this->repo([]), $this->repo(['example' => new \stdClass()]), $this->repo([])))
            ->preview('create_product', ['code' => 'NEW', 'name' => 'New', 'price' => 1150, 'channelCode' => 'example', 'taxonCode' => 'pfeifen']);

        self::assertSame('create', $preview['effect']);
        self::assertTrue($preview['checks']['channel']['exists']);
        self::assertFalse($preview['checks']['taxon']['exists']);
    }

    public function testCheckoutPreviewShowsWhatWouldBeBought(): void
    {
        $variant = $this->createStub(ProductVariantInterface::class);
        $variant->method('getCode')->willReturn('MUG-RED');
        $item = $this->createStub(OrderItemInterface::class);
        $item->method('getVariant')->willReturn($variant);
        $item->method('getVariantName')->willReturn('Red mug');
        $item->method('getQuantity')->willReturn(2);
        $item->method('getTotal')->willReturn(2300);

        $order = $this->createStub(OrderInterface::class);
        $order->method('getItems')->willReturn(new ArrayCollection([$item]));
        $order->method('getTotalQuantity')->willReturn(2);
        $order->method('getTotal')->willReturn(2790);
        $order->method('getCurrencyCode')->willReturn('EUR');
        $order->method('getShipments')->willReturn(new ArrayCollection());

        $preview = (new CheckoutPreview($this->repo(['cart-token' => $order], 'tokenValue')))
            ->preview('complete_checkout', ['tokenValue' => 'cart-token']);

        self::assertSame('place_order', $preview['effect']);
        self::assertStringContainsString('27.90 EUR', $preview['summary']);
        self::assertSame([['variant' => 'MUG-RED', 'name' => 'Red mug', 'quantity' => 2, 'total' => 2300]], $preview['items']);
        self::assertArrayNotHasKey('email', $preview);
    }

    /** The no-op answer still shows whether the existing product is live. */
    public function testCreatingAnExistingProductShowsItsState(): void
    {
        $existing = self::product('MUG', true);
        $existing->setName('Mug');

        $preview = (new ProductWritePreview($this->repo(['MUG' => $existing]), $this->repo([]), $this->repo([])))
            ->preview('import_product', ['code' => 'MUG']);

        self::assertSame(['enabled' => true, 'name' => 'Mug'], $preview['existing']);
    }

    /** The checks name what they looked up; a product without variants is one variant. */
    public function testCreatingNamesTheCodesItChecked(): void
    {
        $preview = (new ProductWritePreview($this->repo([]), $this->repo([]), $this->repo(['pfeifen' => new \stdClass()])))
            ->preview('create_product', ['code' => 'NEW', 'channelCode' => 'example', 'taxonCode' => 'pfeifen']);

        self::assertSame(['channel' => ['code' => 'example', 'exists' => false], 'taxon' => ['code' => 'pfeifen', 'exists' => true]], $preview['checks']);
        self::assertSame('Would create product "NEW" with 1 variant(s).', $preview['summary']);
        self::assertSame('Would create product "NEW" with 2 variant(s).', (new ProductWritePreview($this->repo([]), $this->repo([]), $this->repo([])))->preview('create_product', ['code' => 'NEW', 'variants' => [[], []]])['summary']);
    }

    /**
     * An update preview shows every changed text field, from and to, cut at
     * 300 characters; empty or omitted fields are left alone, and a live
     * product is called live.
     */
    public function testAnUpdatePreviewShowsEachChangedField(): void
    {
        $product = self::product('MUG', true);
        $product->setDescription('Old');
        $product->setShortDescription('Short');
        $product->setMetaKeywords('mug');
        $product->setMetaDescription(str_repeat('ä', 300));

        $preview = (new ProductWritePreview($this->repo(['MUG' => $product]), $this->repo([]), $this->repo([])))
            ->preview('update_product', ['code' => 'MUG', 'description' => '', 'shortDescription' => 'Shorter', 'metaKeywords' => 'cup', 'metaDescription' => str_repeat('ö', 301)]);

        self::assertSame('update', $preview['effect']);
        self::assertTrue($preview['live']);
        self::assertSame('Would change 3 field(s) of product "MUG", which is LIVE.', $preview['summary']);
        self::assertSame([
            'shortDescription' => ['from' => 'Short', 'to' => 'Shorter'],
            'metaKeywords' => ['from' => 'mug', 'to' => 'cup'],
            'metaDescription' => ['from' => str_repeat('ä', 300), 'to' => str_repeat('ö', 300).'… [301 chars]'],
        ], $preview['changes']);
    }

    public function testAnUpdateThatChangesNothingSaysSo(): void
    {
        $product = self::product('MUG', false);
        $product->setDescription('Same');

        $preview = (new ProductWritePreview($this->repo(['MUG' => $product]), $this->repo([]), $this->repo([])))
            ->preview('update_product', ['code' => 'MUG', 'description' => 'Same']);

        self::assertSame('none', $preview['effect']);
        self::assertFalse($preview['live']);
        self::assertSame('Would change 0 field(s) of product "MUG" (disabled, a draft).', $preview['summary']);
    }

    private static function product(string $code, bool $enabled): Product
    {
        $product = new Product();
        $product->setCode($code);
        $product->setCurrentLocale('de_DE');
        $product->setFallbackLocale('de_DE');
        $product->setEnabled($enabled);

        return $product;
    }

    /**
     * @param array<string, object> $rows
     *
     * @return ObjectRepository<object>
     */
    private function repo(array $rows, string $key = 'code'): ObjectRepository
    {
        $repository = $this->createStub(ObjectRepository::class);
        $repository->method('findOneBy')->willReturnCallback(static fn (array $c): ?object => $rows[$c[$key] ?? ''] ?? null);

        return $repository;
    }
}
