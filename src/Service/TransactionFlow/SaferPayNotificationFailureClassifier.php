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

namespace Invertus\SaferPay\Service\TransactionFlow;

use Invertus\SaferPay\Exception\Api\SaferPayApiException;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Decides whether a failure while handling Saferpay's payment notification means the payment
 * was really declined, or only that its outcome could not be confirmed this time.
 *
 * Saferpay calls the notification URL again, up to six times in total with growing pauses of up to
 * a day, whenever it does not get HTTP 200 within 10 seconds. So anything short of a definite
 * decline is better left untouched and answered with an error, for Saferpay to try again, than
 * marked failed while the money may already be reserved.
 */
class SaferPayNotificationFailureClassifier
{
    /**
     * Saferpay answers "Requested action failed" with 402. Every other status is about the request
     * or Saferpay itself (400, 401, 403, 5xx...), never about the payment.
     */
    public const HTTP_REQUESTED_ACTION_FAILED = 402;

    /**
     * Error names that can come with a failed assert without the payment itself having failed, and
     * that a later notification can still get past.
     *
     * TOKEN_EXPIRED, TOKEN_INVALID and TRANSACTION_NOT_STARTED are deliberately left out: no retry can
     * ever succeed for them, and Saferpay advises closing a payment that has no final result after
     * an hour, so the order is marked failed as before rather than left awaiting payment for good.
     */
    public const ERROR_NAMES_NOT_DECLINING_PAYMENT = [
        // Saferpay's own failure, documented with "Try again".
        'INTERNAL_ERROR',
        // The acquirer or processor could not be reached or answered unexpectedly. On a timeout Saferpay
        // documents that an authorization may exist without Saferpay knowing about it.
        'COMMUNICATION_FAILED',
        'COMMUNICATION_TIMEOUT',
        'UNEXPECTED_ERROR_BY_ACQUIRER',
        // Problems with the merchant's account or the module's request, which the merchant can fix
        // before Saferpay's next attempt.
        'AUTHENTICATION_FAILED',
        'PERMISSION_DENIED',
        'VALIDATION_FAILED',
        'NO_CREDITS_AVAILABLE',
    ];

    /**
     * Saferpay's Behavior field is deliberately not used: it tells whether the payer may try the
     * payment again (a declined card can come with RETRY), while a declined transaction stays
     * declined however often it is asserted.
     *
     * @param \Exception $exception
     *
     * @return bool
     */
    public function isDefinitiveDecline(\Exception $exception)
    {
        $apiException = $this->findSaferPayAnswer($exception);

        if ($apiException === null) {
            // No answer to the assert (timeout, connection error), or a failure elsewhere.
            return false;
        }

        if ($apiException->getHttpStatusCode() !== self::HTTP_REQUESTED_ACTION_FAILED) {
            return false;
        }

        return !in_array($apiException->getErrorName(), self::ERROR_NAMES_NOT_DECLINING_PAYMENT, true);
    }

    /**
     * Only the assert reports the payment's outcome. A 402 from another call, such as a cancel or
     * a capture, says that call failed, not that the payment was declined.
     *
     * @param \Exception $exception
     *
     * @return SaferPayApiException|null the first exception in the chain carrying Saferpay's answer to the assert
     */
    private function findSaferPayAnswer(\Exception $exception)
    {
        $current = $exception;

        while ($current !== null) {
            if ($current instanceof SaferPayApiException
                && $current->getCode() === SaferPayApiException::ASSERT
                && $current->getHttpStatusCode() !== null
            ) {
                return $current;
            }

            $current = $current->getPrevious();
        }

        return null;
    }
}
