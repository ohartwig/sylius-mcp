<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Mcp;

/**
 * Whether a registered tool can work on this installation right now.
 *
 * The policy's `enabled` is decided when the container is built. Some tools
 * depend on configuration that only exists at runtime — environment variables
 * a tenant sets or leaves out (the upload tools need a staging bucket). A tool
 * that is not available is left out of tools/list and refused on tools/call,
 * exactly like a tool the caller may not use. Tagged
 * `koh_sylius_mcp.tool_availability`.
 */
interface ToolAvailability
{
    /** False when this checker knows the tool and it cannot work; true otherwise. */
    public function isAvailable(string $tool): bool;
}
