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

use Invertus\SaferPay\Api\Enum\TransactionStatus;
use Invertus\SaferPay\Config\SaferPayConfig;
use Invertus\SaferPay\Controller\AbstractSaferPayController;
use Invertus\SaferPay\Core\Order\Verification\IsOrderAwaitingPayment;
use Invertus\SaferPay\Core\Payment\DTO\CheckoutData;
use Invertus\SaferPay\Exception\Api\SaferPayApiException;
use Invertus\SaferPay\Exception\AuthorizedAmountMismatchException;
use Invertus\SaferPay\Logger\LoggerInterface;
use Invertus\SaferPay\Processor\CheckoutProcessor;
use Invertus\SaferPay\Repository\SaferPayOrderRepository;
use Invertus\SaferPay\Service\SaferPayOrderStatusService;
use Invertus\SaferPay\Service\TransactionFlow\SaferPayNotificationFailureClassifier;
use Invertus\SaferPay\Service\TransactionFlow\SaferPayTransactionAssertion;
use Invertus\SaferPay\Service\TransactionFlow\SaferPayTransactionProcessedGuard;
use Invertus\SaferPay\Utility\ExceptionUtility;

if (!defined('_PS_VERSION_')) {
    exit;
}

class SaferPayOfficialNotifyModuleFrontController extends AbstractSaferPayController
{
    const FILE_NAME = 'notify';

    /**
     * This code is being called by SaferPay by using NotifyUrl in InitializeRequest.
     * # WILL NOT work for local development, to AUTHORIZE payment this must be called manually. #
     * Example manual request: https://saferpay.demo.com/en/module/saferpayofficial/notify?success=1&cartId=12&orderId=12&secureKey=9366c61b59e918b2cd96ed0567c82e90
     */
    public function postProcess()
    {
        /** @var LoggerInterface $logger */
        $logger = $this->module->getService(LoggerInterface::class);

        $logger->debug(sprintf('%s - Controller called', self::FILE_NAME), [
            'context' => [],
            'HTTP_STATUS_CODE' => http_response_code(),
        ]);

        $cartId = Tools::getValue('cartId');
        $secureKey = Tools::getValue('secureKey');
        $cart = new Cart($cartId);

        if (!Validate::isLoadedObject($cart)) {
            $logger->error(sprintf('%s - Cart not found', self::FILE_NAME), [
                'context' => [],
                'exceptions' => [],
            ]);

            $this->ajaxRender(json_encode([
                'error_type' => 'unknown_error',
                'error_text' => $this->module->l('An unknown error error occurred. Please contact support', self::FILE_NAME),
            ]));
        }

        if ($cart->secure_key !== $secureKey) {
            $logger->error(sprintf('%s - Insecure cart', self::FILE_NAME), [
                'context' => [
                    'cart_id' => $cartId,
                ],
                'exceptions' => [],
            ]);

            die($this->module->l('Error. Insecure cart', self::FILE_NAME));
        }

        $lockResult = $this->applyLock(sprintf(
            '%s-%s',
            $cartId,
            $secureKey
        ));

        if (!$lockResult->isSuccessful()) {
            // Another request (usually the shopper's return) is handling this payment, or locking failed.
            // Answer with an error so Saferpay checks again later: by then it is done, or it needs this call.
            http_response_code($lockResult->getStatusCode());

            die($this->module->l('Lock already exists', self::FILE_NAME));
        }

        /** @var \Invertus\SaferPay\Adapter\Cart $cartAdapter */
        $cartAdapter = $this->module->getService(\Invertus\SaferPay\Adapter\Cart::class);

        $order = new Order(Order::getIdByCartId($cartId));

        /** @var IsOrderAwaitingPayment $isOrderAwaitingPayment */
        $isOrderAwaitingPayment = $this->module->getService(IsOrderAwaitingPayment::class);

        if ($cartAdapter->orderExists($cartId) && !$isOrderAwaitingPayment->verify($order->getCurrentState(), $order->module) && $order->payment != SaferPayConfig::PAYMENT_ACCOUNTTOACCOUNT) {
            $logger->debug(sprintf('%s - Order already created. Dying.', self::FILE_NAME), [
                'context' => [
                    'id_order' => $order->id,
                    'current_state' => $order->current_state,
                ],
            ]);

            die($this->module->l('Order already complete', self::FILE_NAME));
        }

        /** @var SaferPayTransactionProcessedGuard $processedGuard */
        $processedGuard = $this->module->getService(SaferPayTransactionProcessedGuard::class);

        if ($processedGuard->isProcessed($cartId)) {
            $logger->debug(sprintf('%s - Payment already processed. Dying.', self::FILE_NAME), [
                'context' => [
                    'cart_id' => $cartId,
                ],
            ]);

            die($this->module->l('Order already complete', self::FILE_NAME));
        }

        /** @var SaferPayOrderRepository $saferPayOrderRepository */
        $saferPayOrderRepository = $this->module->getService(SaferPayOrderRepository::class);

        try {
            $assertResponseBody = $this->assertTransaction($cartId);
            $transactionStatus = $assertResponseBody->getTransaction()->getStatus();

            /** @var CheckoutProcessor $checkoutProcessor **/
            $checkoutProcessor = $this->module->getService(CheckoutProcessor::class);

            $checkoutData = CheckoutData::create(
                (int) $cart->id,
                $assertResponseBody->getPaymentMeans()->getBrand()->getPaymentMethod(),
                (int) Configuration::get(SaferPayConfig::IS_BUSINESS_LICENCE),
                -1,
                null,
                null,
                false,
                1
            );

            $checkoutData->setOrderStatus($transactionStatus);
            $checkoutData->setAuthorizedAmount($assertResponseBody->getTransaction()->getAmount());
            $checkoutProcessor->run($checkoutData);

            $orderId = Order::getIdByCartId($cartId);

            // @NOTE: Pipeline design pattern could improve readability when order is modified in multiple places.
            // Must be left below assert action to get newest information.
            $order = new Order($orderId);

            $paymentBehaviorWithout3D = (int) Configuration::get(SaferPayConfig::PAYMENT_BEHAVIOR_WITHOUT_3D);

            // $order->payment holds the checkout option's name, which is "Cards" for the grouped
            // option and never matches a brand, silently skipping the whole without-3DS behaviour.
            // The brand Saferpay asserted is what this setting is about.
            $assertedPaymentMethod = $assertResponseBody->getPaymentMeans()->getBrand()->getPaymentMethod();

            if (!$assertResponseBody->getLiability()->getLiabilityShift() &&
                in_array($assertedPaymentMethod, SaferPayConfig::SUPPORTED_3DS_PAYMENT_METHODS)
            ) {
                /** @var SaferPayOrderStatusService $orderStatusService */
                $orderStatusService = $this->module->getService(SaferPayOrderStatusService::class);

                if ($paymentBehaviorWithout3D === SaferPayConfig::PAYMENT_BEHAVIOR_WITHOUT_3D_CANCEL) {
                    $orderStatusService->cancel($order);

                    $logger->debug(sprintf('%s - Liability shift is false, canceling order', self::FILE_NAME), [
                        'context' => [
                            'id_order' => $order->id,
                        ],
                    ]);

                    die($this->module->l('Liability shift is false', self::FILE_NAME));
                }

                if ($paymentBehaviorWithout3D === SaferPayConfig::PAYMENT_BEHAVIOR_WITHOUT_3D_AUTHORIZE) {
                    $logger->debug(sprintf('%s - Liability shift is false, order left authorized', self::FILE_NAME), [
                        'context' => [
                            'id_order' => $order->id,
                        ],
                    ]);

                    die($this->module->l('Liability shift is false, order left authorized', self::FILE_NAME));
                }

                if ($paymentBehaviorWithout3D === SaferPayConfig::PAYMENT_BEHAVIOR_WITHOUT_3D_CAPTURE
                    && SaferPayConfig::supportsOrderCapture($order->payment)
                    && $transactionStatus !== TransactionStatus::CAPTURED
                ) {
                    if (!$this->captureKeepingAuthorization($order, $logger)) {
                        die($this->module->l('Liability shift is false, capture failed, order left authorized', self::FILE_NAME));
                    }

                    $logger->debug(sprintf('%s - Liability shift is false, capturing order', self::FILE_NAME), [
                        'context' => [
                            'id_order' => $order->id,
                        ],
                    ]);

                    die($this->module->l('Liability shift is false, capturing order', self::FILE_NAME));
                }
            }

            //NOTE to get latest information possible and not override new information.
            $order = new Order($orderId);
            $paymentMethod = $assertResponseBody->getPaymentMeans()->getBrand()->getPaymentMethod();

            // if payment does not support order capture, it means it always auto-captures it (at least with accountToAccount payment),
            // so in this case if status comes back "captured" we just update the order state accordingly
            if (!SaferPayConfig::supportsOrderCapture($paymentMethod) &&
                $transactionStatus === TransactionStatus::CAPTURED
            ) {
                $logger->debug(sprintf('%s - order completed', self::FILE_NAME), [
                    'context' => [
                        'id_order' => $order->id,
                    ],
                ]);

                /** @var SaferPayOrderStatusService $orderStatusService */
                $orderStatusService = $this->module->getService(SaferPayOrderStatusService::class);
                $orderStatusService->setComplete($order);

                return;
            }

            if (SaferPayConfig::supportsOrderCapture($paymentMethod) &&
                (int) Configuration::get(SaferPayConfig::PAYMENT_BEHAVIOR) === SaferPayConfig::DEFAULT_PAYMENT_BEHAVIOR_CAPTURE &&
                $transactionStatus !== TransactionStatus::CAPTURED
            ) {
                $logger->debug(sprintf('%s - order captured', self::FILE_NAME), [
                    'context' => [
                        'id_order' => $order->id,
                    ],
                ]);

                $this->captureKeepingAuthorization($order, $logger);
            }
        } catch (AuthorizedAmountMismatchException $e) {
            // The order stays in Payment error for the merchant, the declined handling below would overwrite it.
            $this->releaseLock();
            die($this->module->l('Authorized amount does not match the order total', self::FILE_NAME));
        } catch (Exception $e) {
            /** @var SaferPayNotificationFailureClassifier $failureClassifier */
            $failureClassifier = $this->module->getService(SaferPayNotificationFailureClassifier::class);

            if (!$failureClassifier->isDefinitiveDecline($e) && $processedGuard->isProcessed($cartId)) {
                // The payment was confirmed and the order already processed, then a later step failed
                // (e.g. cancelling a payment without liability shift). A new notification would stop at the
                // processed check, so keep the order as it is and leave the step to the merchant.
                $logger->error(sprintf('%s - Payment is authorized but a follow-up step failed, it has to be done manually', self::FILE_NAME), [
                    'context' => [
                        'cart_id' => $cartId,
                        'id_order' => (int) Order::getIdByCartId($cartId),
                    ],
                    'exceptions' => ExceptionUtility::getExceptions($e),
                ]);

                $this->releaseLock();

                die($this->module->l('Payment authorized, follow-up step failed', self::FILE_NAME));
            }

            if (!$failureClassifier->isDefinitiveDecline($e)) {
                // Saferpay did not say the payment failed: it may be unavailable for a moment, or the shop
                // failed after the payment went through. Leave the order as it is and answer with an error,
                // so Saferpay sends the notification again (up to six times in total).
                $logger->error(sprintf('%s - Payment outcome could not be confirmed, Saferpay will retry the notification', self::FILE_NAME), [
                    'context' => [
                        'cart_id' => $cartId,
                    ],
                    'exceptions' => ExceptionUtility::getExceptions($e),
                ]);

                $this->releaseLock();
                http_response_code(500);

                die($this->module->l('Payment outcome could not be confirmed, please retry', self::FILE_NAME));
            }

            $logger->debug($e->getMessage(), [
                'context' => [],
                'exceptions' => ExceptionUtility::getExceptions($e),
            ]);

            // this might be executed after pending transaction is declined (e.g. with accountToAccount payment)
            if (!Validate::isLoadedObject($order)) {
                $order = new Order(Order::getIdByCartId($cartId));
            }

            $orderId = (int) $order->id;

            if ($orderId) {
                $saferPayCapturedStatus = (int) Configuration::get(\Invertus\SaferPay\Config\SaferPayConfig::SAFERPAY_PAYMENT_COMPLETED);

                if ((int) $order->current_state === $saferPayCapturedStatus) {
                    die($this->module->l('Order already created', self::FILE_NAME));
                }

                // Saferpay confirmed the transaction was declined
                $order->setCurrentState(_SAFERPAY_PAYMENT_AUTHORIZATION_FAILED_);
            }

            // using cartId, because ps order might not be assigned yet
            $saferPayOrder = new SaferPayOrder($saferPayOrderRepository->getIdByCartId($cartId));

            if ($saferPayOrder->id) {
                $saferPayOrder->authorized = false;
                $saferPayOrder->pending = false;
                $saferPayOrder->canceled = true;

                if ($orderId) {
                    // assign ps order to saferpay order id in case it was not assigned previously
                    $saferPayOrder->id_order = $orderId;
                }

                $saferPayOrder->update();
                $this->releaseLock();
                die($this->module->l('canceled'));
            }

            /** @var LoggerInterface $logger */
            $logger = $this->module->getService(LoggerInterface::class);
            $logger->error(sprintf('%s - AccountToAccount order is declined', self::FILE_NAME), [
                'context' => [
                    'orderId' => $orderId,
                ],
                'exceptions' => ExceptionUtility::getExceptions($e),
            ]);

            $this->releaseLock();

            die($this->module->l($e->getMessage(), self::FILE_NAME));
        }

        $logger->debug(sprintf('%s - Controller action ended', self::FILE_NAME));

        die($this->module->l('Success', self::FILE_NAME));
    }

    /**
     * A capture only runs once the payment is authorized, so a failed capture must not mark the order
     * failed: the money stays reserved and the merchant can still capture it from the order page.
     * Retrying the notification would not help, as an authorized order is not processed again.
     *
     * @param Order $order
     * @param LoggerInterface $logger
     *
     * @return bool whether the capture went through
     */
    private function captureKeepingAuthorization(Order $order, LoggerInterface $logger)
    {
        /** @var SaferPayOrderStatusService $orderStatusService */
        $orderStatusService = $this->module->getService(SaferPayOrderStatusService::class);

        try {
            $orderStatusService->capture($order);

            return true;
        } catch (SaferPayApiException $e) {
            // Only the capture call itself failing leaves the money uncaptured. A failure after it went
            // through is handled by the caller as a failed follow-up step.
            if ($e->getCode() !== SaferPayApiException::CAPTURE) {
                throw $e;
            }

            $logger->error(sprintf('%s - Capture failed, order stays authorized and can be captured manually', self::FILE_NAME), [
                'context' => [
                    'id_order' => $order->id,
                ],
                'exceptions' => ExceptionUtility::getExceptions($e),
            ]);

            return false;
        }
    }

    private function assertTransaction($cartId)
    {
        /** @var SaferPayTransactionAssertion $transactionAssert */
        $transactionAssert = $this->module->getService(SaferPayTransactionAssertion::class);

        return $transactionAssert->assert($cartId);
    }

    protected function displayMaintenancePage()
    {
        return true;
    }
}
