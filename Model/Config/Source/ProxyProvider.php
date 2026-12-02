<?php
/**
 * Copyright © MageMe. All rights reserved.
 * See LICENSE for license terms, or https://mageme.com/license.
 */

declare(strict_types=1);

namespace MageMe\Core\Model\Config\Source;

use MageMe\Core\Model\Network\ProxyProviders;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The options of a module's Proxy Provider setting.
 */
class ProxyProvider implements OptionSourceInterface
{
    /**
     * @return array<int, array{value: string, label: \Magento\Framework\Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (ProxyProviders::all() as $code => $provider) {
            $options[] = ['value' => $code, 'label' => __($provider->getLabel())];
        }

        return $options;
    }
}
