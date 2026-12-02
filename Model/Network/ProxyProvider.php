<?php
/**
 * Copyright © MageMe. All rights reserved.
 * See LICENSE for license terms, or https://mageme.com/license.
 */

declare(strict_types=1);

namespace MageMe\Core\Model\Network;

/**
 * A CDN or proxy service a store can put in front of Magento: the networks its requests come from and where it
 * passes the visitor's address.
 */
class ProxyProvider
{
    private string $code;
    private string $label;
    /** @var string[] */
    private array $networks;
    private ?string $clientIpHeader;

    /**
     * @param string[] $networks IPv4 and IPv6 CIDR ranges
     * @param string|null $clientIpHeader server variable of the header with the visitor's address; null when the
     *     visitor is read from X-Forwarded-For
     */
    public function __construct(string $code, string $label, array $networks, ?string $clientIpHeader)
    {
        $this->code           = $code;
        $this->label          = $label;
        $this->networks       = $networks;
        $this->clientIpHeader = $clientIpHeader;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @return string[]
     */
    public function getNetworks(): array
    {
        return $this->networks;
    }

    public function getClientIpHeader(): ?string
    {
        return $this->clientIpHeader;
    }
}
