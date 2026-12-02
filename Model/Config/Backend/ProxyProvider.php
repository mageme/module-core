<?php
/**
 * Copyright © MageMe. All rights reserved.
 * See LICENSE for license terms, or https://mageme.com/license.
 */

declare(strict_types=1);

namespace MageMe\Core\Model\Config\Backend;

use MageMe\Core\Helper\NetworkHelper;
use MageMe\Core\Model\Network\ProxyProviders;
use MageMe\Core\Model\Network\ProxySettings;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

/**
 * A Proxy Provider setting is saved only with a provider code or empty (none), in the admin and with
 * bin/magento config:set alike.
 *
 * A module's Proxy Provider without a value of its own shows the choice that applies to the module through Core
 * (ProxySettings): saving the screen as shown then keeps what is trusted. Its Trusted Proxies list is the
 * trusted_proxies setting beside it.
 */
class ProxyProvider extends Value
{
    private const LIST_FIELD = 'trusted_proxies';

    /**
     * @return $this
     */
    public function afterLoad()
    {
        $path = (string)$this->getPath();
        if ($this->getValue() === null && $path !== '' && $path !== NetworkHelper::XML_PATH_PROXY_PROVIDER) {
            $listPath = substr($path, 0, (int)strrpos($path, '/') + 1) . self::LIST_FIELD;
            $this->setValue(ProxySettings::read($this->_config, $listPath, $path)->getCode());
        }

        return parent::afterLoad();
    }

    /**
     * @return $this
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        $code  = (string)$this->getValue();
        $codes = array_keys(ProxyProviders::all());
        if ($code !== '' && !in_array($code, $codes, true)) {
            throw new LocalizedException(
                __('Proxy Provider: "%1" is not a provider code. Use one of: %2.', $code, implode(', ', $codes))
            );
        }

        return parent::beforeSave();
    }
}
