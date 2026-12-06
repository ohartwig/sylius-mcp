<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Upload;

/**
 * Where the browser upload page lives. Under /admin so the admin firewall
 * covers it: the page needs the signed-in administrator the upload belongs
 * to. Like koh/sylius-mcp-oauth's /admin/mcp/authorize, a shop with a
 * customised admin path overrides the route in the application.
 */
final class UploadPaths
{
    public const PAGE = '/admin/mcp/upload/{ticket}';

    public const ROUTE = 'koh_mcp_upload_page';
}
