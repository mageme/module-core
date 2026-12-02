<?php
/**
 * Copyright © MageMe. All rights reserved.
 * See LICENSE for license terms, or https://mageme.com/license.
 */

declare(strict_types=1);

namespace MageMe\Core\Model\Config\Backend;

use MageMe\Core\Model\Network\TrustedProxyList;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

/**
 * A Trusted Proxies list is saved only when every entry is an address or a range, in the admin and with
 * bin/magento config:set alike.
 */
class TrustedProxies extends Value
{
    /**
     * @return $this
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        foreach (TrustedProxyList::errors((string)$this->getValue()) as [$line, $entry]) {
            throw new LocalizedException(
                __('Trusted Proxies, line %1: "%2" is not an IP address or a CIDR range.', $line, $entry)
            );
        }

        return parent::beforeSave();
    }
}
