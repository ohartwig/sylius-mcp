<?php

// SPDX-FileCopyrightText: 2026 Kai Ole Hartwig
// SPDX-License-Identifier: MIT

declare(strict_types=1);

namespace Koh\SyliusMcp\Controller;

use Koh\SyliusAgentContracts\Context\AgentContext;
use Koh\SyliusAgentContracts\Context\AgentContextFactoryInterface;
use Koh\SyliusAgentContracts\Http\AgentJsonResponder;
use Koh\SyliusMcp\Mcp\McpCatalogue;
use Koh\SyliusMcp\Mcp\NegotiatingInitializeHandler;
use Mcp\Schema\Enum\ProtocolVersion;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the MCP Server Card (SEP-2127, Extensions Track, final; format of
 * modelcontextprotocol/ext-server-card `schema.ts`, discovery per its
 * `docs/discovery.md`).
 *
 * Location: `<streamable-http-url>/server-card` — `/_mcp/server-card` by
 * default — the location MCP reserves for it. The AI Catalog at
 * `/.well-known/ai-catalog.json` links to it through the `mcp` agent endpoint
 * ({@see \Koh\SyliusMcp\Agent\McpEndpointProvider}). The former location
 * `/.well-known/mcp/server-card.json` answers with the same card (any
 * unreserved URI is valid; `.well-known` is merely not recommended) and points
 * at the canonical one with a `Link` header.
 *
 * The card says what a client needs before connecting — identity, the
 * streamable-HTTP endpoint, the protocol revisions it answers — and nothing
 * else. Tools, resources, prompts and capabilities are deliberately absent:
 * the SEP excludes them, because what a token may call differs per caller;
 * `tools/list` and `server/discover` say it once connected. The version is the
 * one `initialize` / `server/discover` report (copied from the server builder
 * by {@see \Koh\SyliusMcp\DependencyInjection\McpReferenceContainerPass}), so
 * the two do not contradict each other.
 *
 * Served as `application/mcp-server-card+json`, public, cacheable for an
 * hour, with an ETag and `Access-Control-Allow-Origin: *` (discovery.md,
 * "CORS Requirements" and "Caching").
 */
final class McpServerCardController
{
    public const MEDIA_TYPE = 'application/mcp-server-card+json';

    public const SCHEMA = 'https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json';

    public const SUFFIX = '/server-card';

    private const MAX_AGE = 3600;

    /**
     * @param McpCatalogue|null $catalogue        unused since the card stopped listing tools; kept for the constructor's shape
     * @param list<string>|null $protocolVersions revisions the endpoint answers; null = every revision the SDK and the initialize handler serve
     */
    public function __construct(
        ?McpCatalogue $catalogue,
        private readonly AgentContextFactoryInterface $contextFactory,
        private readonly AgentJsonResponder $responder,
        private readonly ?string $version = null,
        private readonly string $transportPath = '/_mcp',
        private readonly ?string $description = null,
        private readonly ?array $protocolVersions = null,
    ) {
        unset($catalogue);
    }

    public function __invoke(Request $request): Response
    {
        $context = $this->contextFactory->create();
        $response = $this->responder->respond($this->card($context), self::MEDIA_TYPE, self::MAX_AGE, $request);
        $response->headers->set('Access-Control-Allow-Methods', 'GET');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, If-None-Match');
        $response->headers->set('Access-Control-Expose-Headers', 'ETag');

        $canonical = $context->url(rtrim($this->transportPath, '/').self::SUFFIX);
        if ($request->getSchemeAndHttpHost().$request->getPathInfo() !== $canonical) {
            $response->headers->set('Link', \sprintf('<%s>; rel="canonical"', $canonical));
        }

        return $response;
    }

    /** CORS preflight of a browser client that sends If-None-Match. */
    public function preflight(): Response
    {
        return new Response('', Response::HTTP_NO_CONTENT, [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET',
            'Access-Control-Allow-Headers' => 'Content-Type, If-None-Match',
            'Access-Control-Max-Age' => '86400',
        ]);
    }

    /** @return array<string, mixed> */
    public function card(AgentContext $context): array
    {
        $shop = trim($context->channel->getName() ?? '');
        $shop = '' !== $shop ? $shop : 'Shop';
        $description = trim($this->description ?? '');
        $description = '' !== $description ? $description : \sprintf('MCP server of %s', $shop);

        return [
            '$schema' => self::SCHEMA,
            'name' => self::name($context->baseUrl),
            'version' => $this->version ?? '1.0.0',
            'description' => self::truncate($description, 100),
            'title' => self::truncate($shop, 100),
            'websiteUrl' => $context->baseUrl,
            'remotes' => [[
                'type' => 'streamable-http',
                'url' => $context->url($this->transportPath),
                'supportedProtocolVersions' => $this->protocolVersions ?? self::defaultProtocolVersions(),
            ]],
        ];
    }

    /**
     * `com.example.shop/mcp` for https://shop.example.com — the reverse-DNS
     * form the schema asks for (`^[a-zA-Z0-9.-]+/[a-zA-Z0-9._-]+$`).
     */
    public static function name(string $baseUrl): string
    {
        $host = strtolower((string) parse_url($baseUrl, \PHP_URL_HOST));
        $host = preg_replace('/[^a-z0-9.-]/', '-', $host) ?? '';
        $labels = array_values(array_filter(explode('.', $host), static fn (string $l): bool => '' !== $l));
        $namespace = [] === $labels ? 'localhost' : implode('.', array_reverse($labels));

        return substr($namespace, 0, 195).'/mcp';
    }

    /** @return list<string> newest first */
    public static function defaultProtocolVersions(): array
    {
        $versions = [];
        foreach ([...array_reverse(ProtocolVersion::modernVersions()), ...NegotiatingInitializeHandler::SUPPORTED] as $version) {
            $versions[$version->value] = true;
        }

        return array_keys($versions);
    }

    private static function truncate(string $text, int $length): string
    {
        return mb_strlen($text) <= $length ? $text : rtrim(mb_substr($text, 0, $length - 1)).'…';
    }
}
