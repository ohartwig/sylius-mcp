<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload;

use Koh\SyliusMcp\Mcp\ToolAvailability;

/**
 * The upload tools exist in the container when `uploads.enabled` is set, but
 * work only once the tenant's environment names a bucket, the tenant and the
 * admin origin. Until then they are not offered — fail closed, not a list of
 * tools that all answer "not set up".
 */
final class UploadToolAvailability implements ToolAvailability
{
    public const TOOLS = ['request_upload', 'get_upload_status', UploadPurposes::PRODUCT_IMAGE, UploadPurposes::CMS_MEDIA];

    public function __construct(private readonly UploadRuntime $runtime)
    {
    }

    public function isAvailable(string $tool): bool
    {
        if (!\in_array($tool, self::TOOLS, true)) {
            return true;
        }
        if (UploadPurposes::CMS_MEDIA === $tool && !$this->runtime->hasCmsMedia()) {
            return false;
        }

        return $this->runtime->isEnabled();
    }
}
