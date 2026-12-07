<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Tool\Upload;

use Koh\McpUpload\Error\UploadError;
use Koh\McpUpload\Finalize\TargetRejection;
use Koh\McpUpload\PathB\UploadRequest;
use Koh\McpUpload\Policy\ToolPolicy;
use Koh\SyliusMcp\Policy\ToolPolicyProvider;
use Koh\SyliusMcp\Security\McpCallerResolver;
use Koh\SyliusMcp\Security\ToolAccessDecider;
use Koh\SyliusMcp\Upload\UploadRuntime;
use Koh\SyliusMcp\Upload\UploadToolResults;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Result\CallToolResult;

/**
 * Path B of koh/mcp-upload: an upload ticket. The bytes never pass through
 * MCP — the agent PUTs them to the presigned URL, or the user opens the
 * browser link on the admin host — and the target tool takes the file_ref.
 */
#[McpTool(
    name: 'request_upload',
    description: 'Prepare a file upload for a target tool. Returns a file_ref, a one-time upload URL with the exact headers to send (PUT of the raw bytes, e.g. with curl from a shell that has the file), and a browserUrl the user can open in the shop admin to upload it instead. Then pass file_ref to the tool named as purpose. The file never goes through this conversation.',
)]
final class RequestUploadTool
{
    public function __construct(
        private readonly UploadRuntime $runtime,
        private readonly ToolPolicyProvider $policies,
        private readonly ToolAccessDecider $access,
        private readonly McpCallerResolver $callers,
    ) {
    }

    /**
     * @param string      $name     File name with its extension, without a path, e.g. "front.jpg".
     * @param int         $size     Exact file size in bytes (at most 25 MiB).
     * @param string      $mimeType Declared MIME type, e.g. "image/jpeg". The server checks the bytes, not this value.
     * @param string      $purpose  The tool the file is for: add_product_image_by_ref (JPEG, PNG, WebP, AVIF) or upload_cms_media_by_ref (images, MP4/WebM video, PDF). Sets the accepted types and the size limit.
     * @param string|null $sha256   Optional SHA-256 digest of the file, base64url without padding (43 characters). Checked after the upload.
     */
    public function __invoke(string $name, int $size, string $mimeType, string $purpose, ?string $sha256 = null): CallToolResult
    {
        $core = $this->runtime->core();
        if (null === $core) {
            return UploadToolResults::error(UploadToolResults::NOT_CONFIGURED);
        }
        $caller = $this->runtime->caller();
        if (null === $caller) {
            return UploadToolResults::error(UploadToolResults::NO_ADMINISTRATOR);
        }

        $ticket = $core->requestUpload->request(
            $caller,
            new UploadRequest($name, $size, $mimeType, $purpose, $sha256),
            // Whoever may not run the target tool gets no upload for it.
            fn (UploadRequest $request, ToolPolicy $policy): ?TargetRejection => $this->access->decide($this->policies->get($policy->purpose), $this->callers->resolve())->allowed
                ? null
                : new TargetRejection(\sprintf('You may not use %s, so no upload can be prepared for it.', $policy->purpose)),
        );

        if ($ticket instanceof UploadError) {
            return UploadToolResults::error($ticket);
        }

        return new CallToolResult([new TextContent($ticket->instruction())], false, $ticket->structuredContent());
    }
}
