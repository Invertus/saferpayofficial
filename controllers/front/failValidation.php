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

use Invertus\SaferPay\Controller\AbstractSaferPayController;
use Invertus\SaferPay\Logger\LoggerInterface;
use Invertus\SaferPay\Repository\SaferPayOrderRepository;
use Invertus\SaferPay\Service\CartDuplicationService;
use Invertus\SaferPay\Validation\OrderBelongsToCartValidation;

if (!defined('_PS_VERSION_')) {
    exit;
}

class SaferPayOfficialFailValidationModuleFrontController extends AbstractSaferPayController
{
    public const FILE_NAME = 'failValidation';

    public function postProcess()
    {
        /** @var LoggerInterface $logger */
        $logger = $this->module->getService(LoggerInterface::class);

        $logger->debug(sprintf('%s - Controller called', self::FILE_NAME));

        $cartId = Tools::getValue('cartId');
        $orderId = Tools::getValue('orderId');
        $secureKey = Tools::getValue('secureKey');

        $cart = new Cart($cartId);
        if ($cart->secure_key !== $secureKey) {
            $redirectLink = $this->context->link->getPageLink(
                'order',
                true,
                null,
                [
                    'step' => 1,
                ]
            );

            Tools::redirect($redirectLink);
        }

        $order = new Order($orderId);

        /** @var SaferPayOrderRepository $orderRepo */
        $orderRepo = $this->module->getService(SaferPayOrderRepository::class);

        /** @var CartDuplicationService $cartDuplicationService */
        $cartDuplicationService = $this->module->getService(CartDuplicationService::class);

        /** @var OrderBelongsToCartValidation $orderBelongsToCartValidation */
        $orderBelongsToCartValidation = $this->module->getService(OrderBelongsToCartValidation::class);

        $saferPayOrderId = $orderRepo->getIdByCartId($cartId);
        $saferPayOrder = new SaferPayOrder($saferPayOrderId);

        // A payment confirmed through another path (e.g. the notify webhook) must never be overridden.
        $isPaymentConfirmed = $saferPayOrder->authorized || $saferPayOrder->captured;

        $orderBelongsToCart = $orderBelongsToCartValidation->validate($order, $cart, $this->module->name);

        if (!$orderBelongsToCart) {
            $logger->warning(sprintf('%s - Order does not belong to the validated cart', self::FILE_NAME), [
                'context' => [
                    'id_order' => (int) $orderId,
                    'id_cart' => (int) $cartId,
                ],
            ]);
        }

        if (!$isPaymentConfirmed && $orderBelongsToCart) {
            $order->setCurrentState(_SAFERPAY_PAYMENT_AUTHORIZATION_FAILED_);
        }

        if (!$isPaymentConfirmed) {
            $saferPayOrder->canceled = 1;
            $saferPayOrder->update();
        }

        $cartDuplicationService->restoreCart($cartId);

        $failUrl = $this->context->link->getModuleLink(
            $this->module->name,
            'fail',
            [
                'cartId' => $cartId,
                'secureKey' => $secureKey,
                'orderId' => $orderId,
                'moduleId' => $this->module->id,
            ],
            true
        );

        $logger->debug(sprintf('%s - Controller action ended', self::FILE_NAME));

        Tools::redirect($failUrl);
    }
}
