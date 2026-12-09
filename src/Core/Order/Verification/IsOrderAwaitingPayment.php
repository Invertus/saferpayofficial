<?php
/**
 *NOTICE OF LICENSE
 *
 *This source file is subject to the Open Software License (OSL 3.0)
 *that is bundled with this package in the file LICENSE.txt.
 *It is also available through the world-wide-web at this URL:
 *http://opensource.org/licenses/osl-3.0.php
 *If you did not receive a copy of the license and are unable to
 *obtain it through the world-wide-web, please send an email
 *to license@prestashop.com so we can send you a copy immediately.
 *
 *DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade PrestaShop to newer
 *versions in the future. If you wish to customize PrestaShop for your
 *needs please refer to http://www.prestashop.com for more information.
 *
 *@author INVERTUS UAB www.invertus.eu  <support@invertus.eu>
 *@copyright SIX Payment Services
 *@license   SIX Payment Services
 */


namespace Invertus\SaferPay\Core\Order\Verification;

use Invertus\SaferPay\Adapter\Configuration;
use Invertus\SaferPay\Config\SaferPayConfig;

if (!defined('_PS_VERSION_')) {
    exit;
}

class IsOrderAwaitingPayment
{
    /**
     * @var Configuration
     */
    private $configuration;

    public function __construct(Configuration $configuration)
    {
        $this->configuration = $configuration;
    }

    /**
     * PrestaShop moves an order with out of stock products from the awaiting state
     * to "On backorder (not paid)" right after it is created, so that state still waits for the payment.
     *
     * @param int $orderStatusId
     * @param string $orderModule
     *
     * @return bool
     */
    public function verify($orderStatusId, $orderModule)
    {
        if ($orderModule !== SaferPayConfig::MODULE_NAME) {
            return false;
        }

        $awaitingStates = array_filter([
            $this->configuration->getAsInteger(SaferPayConfig::SAFERPAY_ORDER_STATE_CHOICE_AWAITING_PAYMENT),
            $this->configuration->getAsInteger(SaferPayConfig::STATUS_PS_OS_OUTOFSTOCK_UNPAID),
        ]);

        return in_array((int) $orderStatusId, $awaitingStates, true);
    }
}
