<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload;

use Doctrine\Persistence\ObjectRepository;
use Koh\McpUpload\Error\UploadError;
use Koh\SyliusMcp\Write\Preview\ToolPreviewInterface;
use Sylius\Component\Core\Model\ProductInterface;

/**
 * The write gate's preview of the two by-ref tools. It reads the upload's
 * state and the target; it never finalizes, so the first call leaves the
 * file_ref as it was.
 */
final class UploadWritePreview implements ToolPreviewInterface
{
    /** @param ObjectRepository<object>|null $products */
    public function __construct(
        private readonly UploadRuntime $runtime,
        private readonly ?ObjectRepository $products = null,
    ) {
    }

    public function supports(string $tool): bool
    {
        return UploadPurposes::PRODUCT_IMAGE === $tool || UploadPurposes::CMS_MEDIA === $tool;
    }

    public function preview(string $tool, array $arguments): array
    {
        $fileRef = \is_string($arguments['file_ref'] ?? null) ? $arguments['file_ref'] : '';
        $preview = ['upload' => ['file_ref' => $fileRef, 'state' => $this->state($fileRef)]];

        if (UploadPurposes::PRODUCT_IMAGE === $tool) {
            $code = \is_string($arguments['product'] ?? null) ? $arguments['product'] : '';
            $product = '' === $code ? null : $this->products?->findOneBy(['code' => $code]);
            $preview['target'] = $product instanceof ProductInterface
                ? ['product' => $code, 'name' => $product->getName(), 'enabled' => $product->isEnabled(), 'images' => $product->getImages()->count(), 'type' => $arguments['type'] ?? null]
                : ['product' => $code, 'exists' => false];
            $preview['summary'] = \sprintf('Would add the uploaded image to product "%s" after checking its size, type, digest and a malware scan.', $code);
        } else {
            $preview['target'] = ['name' => $arguments['name'] ?? null, 'type' => $arguments['type'] ?? null];
            $preview['summary'] = 'Would create a CMS media item from the uploaded file after checking its size, type, digest and a malware scan.';
        }
        if ('issued' === $preview['upload']['state']) {
            $preview['note'] = 'The file has not been uploaded yet; upload it before confirming.';
        }

        return $preview;
    }

    private function state(string $fileRef): string
    {
        $core = $this->runtime->core();
        $caller = $this->runtime->caller();
        if (null === $core || null === $caller) {
            return 'unavailable';
        }
        $state = $core->uploadStatus->status($fileRef, $caller);

        // Unknown, foreign and used read alike, as in the core.
        return $state instanceof UploadError ? 'unknown' : $state->value;
    }
}
