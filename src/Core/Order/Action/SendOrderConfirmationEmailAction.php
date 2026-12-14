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

namespace Invertus\SaferPay\Core\Order\Action;

use Invertus\SaferPay\Adapter\Configuration;
use Invertus\SaferPay\Config\SaferPayConfig;
use Invertus\SaferPay\Core\Order\Verification\CanSendOrderConfirmationEmail;
use Invertus\SaferPay\Repository\OrderHistoryRepository;
use Invertus\SaferPay\Service\SaferPayMailService;
use Order;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Orders are created in the awaiting payment state, so the order confirmation PrestaShop sends
 * from validateOrder() is held back and sent from here once Saferpay has authorized or captured.
 */
class SendOrderConfirmationEmailAction
{
    const MODULE_NAME = 'saferpayofficial';

    /** @var Configuration */
    private $configuration;
    /** @var CanSendOrderConfirmationEmail */
    private $canSendOrderConfirmationEmail;
    /** @var OrderHistoryRepository */
    private $orderHistoryRepository;
    /** @var SaferPayMailService */
    private $mailService;

    public function __construct(
        Configuration $configuration,
        CanSendOrderConfirmationEmail $canSendOrderConfirmationEmail,
        OrderHistoryRepository $orderHistoryRepository,
        SaferPayMailService $mailService
    ) {
        $this->configuration = $configuration;
        $this->canSendOrderConfirmationEmail = $canSendOrderConfirmationEmail;
        $this->orderHistoryRepository = $orderHistoryRepository;
        $this->mailService = $mailService;
    }

    /**
     * Called before the new state is written to the order history, so the history
     * only holds the earlier states.
     *
     * @param Order $order
     * @param int $newOrderStatusId
     *
     * @throws \PrestaShopDatabaseException
     * @throws \PrestaShopException
     */
    public function run(Order $order, $newOrderStatusId)
    {
        if ($order->module !== self::MODULE_NAME) {
            return;
        }

        if (!$this->configuration->get(SaferPayConfig::SAFERPAY_SEND_ORDER_CONF_MAIL, (int) $order->id_shop)) {
            return;
        }

        if (!$this->canSendOrderConfirmationEmail->verify($newOrderStatusId)) {
            return;
        }

        if ($this->orderHistoryRepository->hasOrderBeenInAnyState((int) $order->id, $this->canSendOrderConfirmationEmail->getOrderStatusIds())) {
            return;
        }

        $this->mailService->sendOrderConfMail($order, (int) $newOrderStatusId);
    }
}
