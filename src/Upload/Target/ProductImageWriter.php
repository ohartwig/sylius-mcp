<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload\Target;

use Koh\McpUpload\Finalize\VerifiedUpload;

/**
 * Stores a verified upload as a product image. The bundle ships
 * {@see SyliusProductImageWriter} on Sylius' own image uploader and storage;
 * an application with its own image entity rules aliases this interface to
 * its implementation.
 */
interface ProductImageWriter
{
    /**
     * Re-checked inside finalize, after the scan and before the upload is
     * consumed: null when the image can be added, otherwise one sentence for
     * the user. The upload stays usable after a refusal.
     */
    public function check(string $productCode, ?string $type): ?string;

    /**
     * @param \SplFileInfo $file a local copy of exactly the verified bytes,
     *                           with an extension matching its MIME type;
     *                           deleted by the caller afterwards
     *
     * @return array<string, mixed> metadata for the tool result, never file content
     */
    public function add(string $productCode, ?string $type, VerifiedUpload $upload, \SplFileInfo $file): array;
}
