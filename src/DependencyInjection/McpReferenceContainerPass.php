<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\DependencyInjection;

use Koh\SyliusMcp\Controller\McpServerCardController;
use Koh\SyliusMcp\Mcp\NegotiatingInitializeHandler;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Hands our handlers what the mcp-bundle only gives the server builder.
 *
 * The mcp-bundle's McpPass builds a service locator from every MCP element
 * service the server exposes and passes it to the builder through a
 * setContainer() call; it is not a service of its own. The guarded tools/call
 * and resources/read handlers delegate to SDK handlers that need the very
 * same locator, or they would instantiate tool classes with `new` and no
 * arguments.
 *
 * Likewise, since mcp-bundle 0.13 the server's name, version, description,
 * website and instructions are no longer container parameters, only
 * arguments of the builder's setServerInfo() and setInstructions() calls.
 * NegotiatingInitializeHandler answers initialize with them.
 *
 * The server card gets the same version unless `koh_sylius_mcp.version`
 * names one, and the modern-era revisions when the application narrowed them
 * (`protocol_versions`), so card and server/discover agree (SEP-2127,
 * "Consistency with Runtime Behavior").
 *
 * Registered to run after McpPass.
 */
final class McpReferenceContainerPass implements CompilerPassInterface
{
    public const REFERENCE_HANDLER = 'koh_sylius_mcp.reference_handler';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(McpServerIds::BUILDER)) {
            return;
        }

        foreach ($container->getDefinition(McpServerIds::BUILDER)->getMethodCalls() as [$method, $arguments]) {
            if ('setContainer' === $method && isset($arguments[0]) && $container->hasDefinition(self::REFERENCE_HANDLER)) {
                $container->getDefinition(self::REFERENCE_HANDLER)->setArgument(0, $arguments[0]);
            }

            if ($container->hasDefinition(McpServerCardController::class)) {
                $this->configureCard($container, $container->getDefinition(McpServerCardController::class), $method, $arguments);
            }

            if (!$container->hasDefinition(NegotiatingInitializeHandler::class)) {
                continue;
            }
            $initialize = $container->getDefinition(NegotiatingInitializeHandler::class);

            // setServerInfo(name, version, description, icons, websiteUrl)
            if ('setServerInfo' === $method) {
                $initialize->setArgument('$name', $arguments[0] ?? 'app');
                $initialize->setArgument('$version', $arguments[1] ?? '0.0.1');
                $initialize->setArgument('$description', $arguments[2] ?? null);
                $initialize->setArgument('$websiteUrl', $arguments[4] ?? null);
            }

            if ('setInstructions' === $method) {
                $initialize->setArgument('$instructions', $arguments[0] ?? null);
            }
        }
    }

    /** @param array<int|string, mixed> $arguments */
    private function configureCard(ContainerBuilder $container, Definition $card, string $method, array $arguments): void
    {
        if ('setServerInfo' === $method && null === $container->getParameterBag()->resolveValue($card->getArgument(3)) && \is_string($arguments[1] ?? null)) {
            $card->setArgument(3, $arguments[1]);
        }
        if ('setServerInfo' === $method && \is_string($arguments[2] ?? null) && '' !== $arguments[2]) {
            $card->setArgument(5, $arguments[2]);
        }

        $modern = match ($method) {
            'withoutModernEra' => [],
            'setModernVersions' => array_values(array_filter(array_map(self::versionOf(...), \is_array($arguments[0] ?? null) ? $arguments[0] : []), static fn (?string $v): bool => null !== $v)),
            default => null,
        };
        if (null !== $modern) {
            $card->setArgument(6, [...array_reverse($modern), ...array_map(static fn ($v): string => $v->value, NegotiatingInitializeHandler::SUPPORTED)]);
        }
    }

    private static function versionOf(mixed $version): ?string
    {
        if ($version instanceof Definition) {
            $value = $version->getArguments()[0] ?? null;

            return \is_string($value) ? $value : null;
        }

        return \is_string($version) ? $version : null;
    }
}
