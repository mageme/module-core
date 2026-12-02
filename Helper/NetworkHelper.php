<?php
/**
 * MageMe
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MageMe.com license that is
 * available through the world-wide-web at this URL:
 * https://mageme.com/license
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to a newer
 * version in the future.
 *
 * Copyright (c) MageMe (https://mageme.com)
 **/

declare(strict_types=1);

namespace MageMe\Core\Helper;

use MageMe\Core\Model\Network\ProxySettings;
use MageMe\Core\Model\Network\TrustedProxyList;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;

/**
 * The visitor's IP address as MageMe modules record it (submissions, quote and price requests).
 *
 * A module passes the configuration paths of its own Trusted Proxies list and Proxy Provider; without them the
 * settings at mageme/network/* apply. Which provider and list apply to a module is ProxySettings' rule: a module
 * Proxy Provider without a value follows Core, a module's None trusts no list, and an empty module list falls back
 * to the list of Core.
 *
 * Without a list, the provider connects to the server: a peer from the provider's networks passes the provider's
 * header, when it has one and it holds a valid IP. With a list, the store's own proxies stand behind the provider:
 * only they and the server itself (127.0.0.1, ::1) may connect, and the provider's networks are trusted only inside
 * X-Forwarded-For. From a trusted peer X-Forwarded-For is walked from the right past the store's proxies, the
 * provider's networks and the server itself, and the first other address is the visitor; an entry that cannot be read
 * ends the walk with REMOTE_ADDR. A request from any other peer is recorded with REMOTE_ADDR.
 */
class NetworkHelper
{
    public const XML_PATH_TRUSTED_PROXIES = 'mageme/network/trusted_proxies';
    public const XML_PATH_PROXY_PROVIDER  = 'mageme/network/proxy_provider';

    private const LOCAL_ADDRESSES = ['127.0.0.1', '::1'];

    private const HEADER_XFF = 'HTTP_X_FORWARDED_FOR';

    private RemoteAddress $remoteAddress;
    private HttpRequest $request;
    private ScopeConfigInterface $scopeConfig;

    public function __construct(RemoteAddress $remoteAddress, HttpRequest $request, ScopeConfigInterface $scopeConfig)
    {
        $this->remoteAddress = $remoteAddress;
        $this->request       = $request;
        $this->scopeConfig   = $scopeConfig;
    }

    /**
     * @param string|null $trustedProxiesPath configuration path of the calling module's own Trusted Proxies list
     * @param string|null $proxyProviderPath configuration path of the calling module's own Proxy Provider setting
     */
    public function getRealIp(?string $trustedProxiesPath = null, ?string $proxyProviderPath = null): string
    {
        $peer = $this->validIp((string)$this->request->getServer('REMOTE_ADDR', '')) ?? '';
        if ($peer === '') {
            return '';
        }

        $settings = ProxySettings::read($this->scopeConfig, $trustedProxiesPath, $proxyProviderPath);
        $provider = $settings->getProvider();
        $networks = $provider->getNetworks();
        $own      = $settings->getList();
        if ($own === null) {
            $header = $provider->getClientIpHeader();
            if ($header !== null && $this->isTrusted($peer, $networks)) {
                $visitor = $this->validIp((string)$this->request->getServer($header, ''));
                if ($visitor !== null) {
                    return $visitor;
                }
            }
            $connecting = array_merge($networks, self::LOCAL_ADDRESSES);
        } else {
            $connecting = array_merge($own, self::LOCAL_ADDRESSES);
        }
        if (!$this->isTrusted($peer, $connecting)) {
            return $peer;
        }

        $trusted = array_merge($own ?? [], $networks, self::LOCAL_ADDRESSES);
        $chain = array_reverse(explode(',', (string)$this->request->getServer(self::HEADER_XFF, '')));
        foreach ($chain as $candidate) {
            $ip = $this->validIp($this->withoutPort($candidate));
            if ($ip === null) {
                return $peer;
            }
            if (!$this->isTrusted($ip, $trusted)) {
                return $ip;
            }
        }

        return $peer;
    }

    /**
     * Trusted proxies from the configuration: IPv4/IPv6 addresses or CIDR ranges, separated by commas, spaces or
     * new lines. Entries that are neither are ignored.
     *
     * @return string[]
     */
    public function getTrustedProxies(): array
    {
        return TrustedProxyList::entries((string)$this->scopeConfig->getValue(self::XML_PATH_TRUSTED_PROXIES));
    }

    /** 203.0.113.9:51234 and [2001:db8::1]:443 as some proxies append them */
    private function withoutPort(string $entry): string
    {
        $entry = trim($entry);
        if (preg_match('/^\[([0-9A-Fa-f:.]+)\](?::\d+)?$/', $entry, $m) === 1) {
            return $m[1];
        }
        if (preg_match('/^(\d{1,3}(?:\.\d{1,3}){3}):\d+$/', $entry, $m) === 1) {
            return $m[1];
        }

        return $entry;
    }

    /**
     * @param string[] $trusted
     */
    private function isTrusted(string $ip, array $trusted): bool
    {
        $address = $this->packed($ip);
        if ($address === null) {
            return false;
        }
        foreach ($trusted as $entry) {
            if (strpos($entry, '/') === false) {
                if ($this->packed($entry) === $address) {
                    return true;
                }
                continue;
            }
            [$network, $prefix] = explode('/', $entry, 2);
            $range = $this->packed($network);
            $bits  = (int)$prefix;
            if ($range !== null && strlen($range) === 4 && strlen((string)inet_pton($network)) === 16) {
                $bits -= 96;
            }
            if ($range !== null && $bits >= 0 && strlen($range) === strlen($address)
                && $this->sameNetwork($address, $range, $bits)) {
                return true;
            }
        }

        return false;
    }

    /** Binary form of an address, an IPv4-mapped IPv6 address (::ffff:10.1.2.3) as its IPv4 form. */
    private function packed(string $ip): ?string
    {
        $binary = inet_pton($ip);
        if ($binary === false) {
            return null;
        }
        if (strlen($binary) === 16 && strncmp($binary, str_repeat("\0", 10) . "\xff\xff", 12) === 0) {
            return substr($binary, 12);
        }

        return $binary;
    }

    private function sameNetwork(string $address, string $range, int $prefix): bool
    {
        $bytes = intdiv($prefix, 8);
        if (substr($address, 0, $bytes) !== substr($range, 0, $bytes)) {
            return false;
        }
        $bits = $prefix % 8;
        if ($bits === 0) {
            return true;
        }
        $mask = (0xff << (8 - $bits)) & 0xff;

        return (ord($address[$bytes]) & $mask) === (ord($range[$bytes]) & $mask);
    }

    /**
     * @return string|null the trimmed address when it is a valid IPv4/IPv6 address
     */
    private function validIp(string $value): ?string
    {
        $value = trim($value);

        return $value !== '' && filter_var($value, FILTER_VALIDATE_IP) !== false ? $value : null;
    }
}
