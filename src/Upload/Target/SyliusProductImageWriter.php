<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload\Target;

use Doctrine\Persistence\ObjectManager;
use Koh\McpUpload\Finalize\TargetRejectedException;
use Koh\McpUpload\Finalize\VerifiedUpload;
use Sylius\Component\Core\Model\ProductImageInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Uploader\ImageUploaderInterface;
use Sylius\Component\Product\Repository\ProductRepositoryInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Component\HttpFoundation\File\File;

/**
 * A product image the way the admin's image form stores it: a new
 * ProductImage on the product, the file written through Sylius' image
 * uploader into its storage (sylius.storage — local or S3, whatever the
 * application configured), then flushed.
 */
final class SyliusProductImageWriter implements ProductImageWriter
{
    /**
     * @param ProductRepositoryInterface<ProductInterface> $products
     * @param FactoryInterface<ProductImageInterface>      $images
     */
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly FactoryInterface $images,
        private readonly ImageUploaderInterface $uploader,
        private readonly ObjectManager $manager,
    ) {
    }

    public function check(string $productCode, ?string $type): ?string
    {
        return null === $this->product($productCode)
            ? \sprintf('There is no product with the code "%s"; look the code up with search_products and try again with the same file_ref.', $productCode)
            : null;
    }

    public function add(string $productCode, ?string $type, VerifiedUpload $upload, \SplFileInfo $file): array
    {
        $product = $this->product($productCode);
        if (null === $product) {
            throw new TargetRejectedException(\sprintf('There is no product with the code "%s".', $productCode));
        }

        $image = $this->images->createNew();
        $image->setType($type);
        $image->setFile(new File($file->getPathname()));
        $product->addImage($image);
        $this->uploader->upload($image);

        try {
            $this->manager->flush();
        } catch (\Throwable $e) {
            // The bytes are already in the storage; do not leave them there
            // without the row that points at them.
            if (null !== $image->getPath()) {
                $this->uploader->remove($image->getPath());
            }

            throw $e;
        }

        return [
            'product' => (string) $product->getCode(),
            'image' => [
                'id' => $image->getId(),
                'type' => $image->getType(),
                'path' => $image->getPath(),
            ],
            'productEnabled' => $product->isEnabled(),
        ];
    }

    private function product(string $code): ?ProductInterface
    {
        $product = '' === $code ? null : $this->products->findOneBy(['code' => $code]);

        return $product instanceof ProductInterface ? $product : null;
    }
}
