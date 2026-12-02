<?php
/**
 * Copyright © MageMe. All rights reserved.
 * See LICENSE for license terms, or https://mageme.com/license.
 */

declare(strict_types=1);

namespace MageMe\Core\Model\Network;

/**
 * The proxy providers MageMe modules offer in their Proxy Provider setting. None and Custom bring no networks: with
 * either, only the server itself and the store's own Trusted Proxies list are trusted.
 */
class ProxyProviders
{
    public const NONE       = 'none';
    public const CLOUDFLARE = 'cloudflare';
    public const FASTLY     = 'fastly';
    public const CUSTOM     = 'custom';

    private const CLOUDFLARE_NETWORKS = [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ];

    private const FASTLY_NETWORKS = [
        '23.235.32.0/20',
        '43.249.72.0/22',
        '90.98.0.0/17',
        '90.98.128.0/18',
        '103.244.50.0/24',
        '103.245.222.0/23',
        '103.245.224.0/24',
        '104.156.80.0/20',
        '140.248.64.0/18',
        '140.248.128.0/17',
        '146.75.0.0/17',
        '151.101.0.0/16',
        '157.52.64.0/18',
        '167.82.0.0/17',
        '167.82.128.0/20',
        '167.82.160.0/20',
        '167.82.224.0/20',
        '172.111.64.0/18',
        '185.31.16.0/22',
        '199.27.72.0/21',
        '199.232.0.0/16',
        '2a04:4e40::/32',
        '2a04:4e42::/31',
        '2a04:4e44::/32',
    ];

    /**
     * Cloudflare overwrites CF-Connecting-IP with the address it saw. Fastly passes a Fastly-Client-IP the visitor
     * sent unchanged, but appends the address it saw to X-Forwarded-For, so for Fastly the chain is read.
     *
     * @return array<string, ProxyProvider> by code, in the order a list shows them
     */
    public static function all(): array
    {
        return [
            self::NONE       => new ProxyProvider(self::NONE, 'None', [], null),
            self::CLOUDFLARE => new ProxyProvider(
                self::CLOUDFLARE,
                'Cloudflare',
                self::CLOUDFLARE_NETWORKS,
                'HTTP_CF_CONNECTING_IP'
            ),
            self::FASTLY     => new ProxyProvider(self::FASTLY, 'Fastly', self::FASTLY_NETWORKS, null),
            self::CUSTOM     => new ProxyProvider(self::CUSTOM, 'Custom', [], null),
        ];
    }

    /**
     * @return ProxyProvider the provider with this code; None for an empty or unknown code
     */
    public static function get(string $code): ProxyProvider
    {
        $providers = self::all();

        return $providers[$code] ?? $providers[self::NONE];
    }
}
