<?php
/**
 * Copyright © MageMe. All rights reserved.
 * See LICENSE for license terms, or https://mageme.com/license.
 */

declare(strict_types=1);

namespace MageMe\Core\Model\Network;

use MageMe\Core\Helper\NetworkHelper;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * The Proxy Provider and the Trusted Proxies list that apply to a module.
 *
 * A module without a Proxy Provider path of its own, or whose Proxy Provider holds no value at all, follows Core: the
 * provider set at mageme/network/proxy_provider, and the module's list or, while that is empty, the list of Core.
 * A Proxy Provider value the module holds is its own choice. None there, or a code that is not a provider, trusts no
 * list either, only the server itself; Cloudflare, Fastly and Custom take the module's list or, while that is empty,
 * the list of Core. None set for Core keeps the list of Core in effect, as in Core 2.2.0–2.2.2.
 */
class ProxySettings
{
    private ProxyProvider $provider;
    /** @var string[]|null */
    private ?array $list;

    /**
     * @param string[]|null $list
     */
    private function __construct(ProxyProvider $provider, ?array $list)
    {
        $this->provider = $provider;
        $this->list     = $list;
    }

    /**
     * @param string|null $listPath configuration path of the module's own Trusted Proxies list
     * @param string|null $providerPath configuration path of the module's own Proxy Provider setting
     */
    public static function read(
        ScopeConfigInterface $config,
        ?string $listPath = null,
        ?string $providerPath = null
    ): self {
        $own = $providerPath !== null && $providerPath !== '' ? $config->getValue($providerPath) : null;
        if ($own === null) {
            $provider = ProxyProviders::get((string)$config->getValue(NetworkHelper::XML_PATH_PROXY_PROVIDER));

            return new self($provider, self::list($config, $listPath));
        }
        $provider = ProxyProviders::get((string)$own);
        $list    = $provider->getCode() === ProxyProviders::NONE ? null : self::list($config, $listPath);

        return new self($provider, $list);
    }

    public function getProvider(): ProxyProvider
    {
        return $this->provider;
    }

    /**
     * @return string[]|null the valid entries of the list that applies; null when no list applies. A list that is
     *     set without a valid entry trusts no proxy.
     */
    public function getList(): ?array
    {
        return $this->list;
    }

    /**
     * The choice these settings amount to: the provider when it brings networks, Custom while only a list applies,
     * None otherwise.
     */
    public function getCode(): string
    {
        if ($this->provider->getNetworks() !== []) {
            return $this->provider->getCode();
        }

        return $this->list !== null ? ProxyProviders::CUSTOM : ProxyProviders::NONE;
    }

    /**
     * @return string[]|null the module's list, or the list of Core while the module's is empty; null when neither
     *     is set
     */
    private static function list(ScopeConfigInterface $config, ?string $path): ?array
    {
        foreach ([$path, NetworkHelper::XML_PATH_TRUSTED_PROXIES] as $listPath) {
            $raw = $listPath !== null && $listPath !== '' ? (string)$config->getValue($listPath) : '';
            if (trim($raw, " \t\n\r\0\x0B\f,;") !== '') {
                return TrustedProxyList::entries($raw);
            }
        }

        return null;
    }
}
