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

namespace Invertus\SaferPay\Tests\Unit\Service\TransactionFlow;

use Invertus\SaferPay\Exception\Api\SaferPayApiException;
use Invertus\SaferPay\Exception\CouldNotProcessCheckout;
use Invertus\SaferPay\Service\TransactionFlow\SaferPayNotificationFailureClassifier;
use PHPUnit\Framework\TestCase;

class SaferPayNotificationFailureClassifierTest extends TestCase
{
    /**
     * @dataProvider declinedAssertProvider
     */
    public function testADeclineConfirmedBySaferpayIsDefinitive($errorName, $behavior)
    {
        $classifier = new SaferPayNotificationFailureClassifier();

        $this->assertTrue($classifier->isDefinitiveDecline($this->failedAssert(402, $errorName, $behavior)));
    }

    public function declinedAssertProvider()
    {
        return [
            'declined by the processor' => ['TRANSACTION_DECLINED', 'DO_NOT_RETRY'],
            'aborted by the payer' => ['TRANSACTION_ABORTED', 'DO_NOT_RETRY'],
            '3-D Secure failed' => ['3DS_AUTHENTICATION_FAILED', 'OTHER_MEANS'],
            // the payer may try again later, but this transaction stays declined
            'soft decline the payer may retry' => ['TRANSACTION_DECLINED', 'RETRY'],
            'no error body' => [null, null],
            // no retry can succeed for these, so they close the order as before
            'token expired' => ['TOKEN_EXPIRED', null],
            'token invalid' => ['TOKEN_INVALID', null],
            'payer never started the payment' => ['TRANSACTION_NOT_STARTED', null],
        ];
    }

    /**
     * @dataProvider unconfirmedOutcomeProvider
     */
    public function testAFailureThatDoesNotDeclineThePaymentIsNotDefinitive($httpStatusCode, $errorName)
    {
        $classifier = new SaferPayNotificationFailureClassifier();

        $this->assertFalse($classifier->isDefinitiveDecline($this->failedAssert($httpStatusCode, $errorName, null)));
    }

    public function unconfirmedOutcomeProvider()
    {
        return [
            'Saferpay internal error' => [500, 'INTERNAL_ERROR'],
            'gateway error without body' => [502, null],
            'service unavailable' => [503, null],
            'internal error answered as 402' => [402, 'INTERNAL_ERROR'],
            'wrong merchant credentials' => [401, 'AUTHENTICATION_FAILED'],
            'access denied' => [403, 'PERMISSION_DENIED'],
            'invalid request' => [400, 'VALIDATION_FAILED'],
            // Saferpay: "It's possible that an authorization was created, but Saferpay is not able to know this"
            'acquirer timeout' => [402, 'COMMUNICATION_TIMEOUT'],
            'processor unreachable' => [402, 'COMMUNICATION_FAILED'],
            'unexpected acquirer error' => [402, 'UNEXPECTED_ERROR_BY_ACQUIRER'],
            'merchant out of transaction credits' => [402, 'NO_CREDITS_AVAILABLE'],
        ];
    }

    public function testATimeoutIsNotDefinitive()
    {
        $classifier = new SaferPayNotificationFailureClassifier();
        $timeout = SaferPayApiException::wrap(new \Exception('Operation timed out after 100000 milliseconds'), 'Assert API failed', SaferPayApiException::ASSERT);

        $this->assertFalse($classifier->isDefinitiveDecline($timeout));
    }

    public function testAShopFailureAfterThePaymentIsNotDefinitive()
    {
        $classifier = new SaferPayNotificationFailureClassifier();

        $this->assertFalse($classifier->isDefinitiveDecline(CouldNotProcessCheckout::failedToCreateOrder(12)));
    }

    public function testAnExceptionWithoutSaferpaysAnswerIsNotDefinitive()
    {
        $classifier = new SaferPayNotificationFailureClassifier();

        $this->assertFalse($classifier->isDefinitiveDecline(new SaferPayApiException('Failed to initialize payment API', SaferPayApiException::INITIALIZE)));
    }

    /**
     * @dataProvider otherCallProvider
     */
    public function testA402FromAnotherCallThanTheAssertIsNotADecline($code, $message)
    {
        $classifier = new SaferPayNotificationFailureClassifier();
        $apiFailure = SaferPayApiException::fromResponse('Initialize API failed', SaferPayApiException::INITIALIZE, 402, (object) ['ErrorName' => 'TRANSACTION_IN_WRONG_STATE']);

        $this->assertFalse($classifier->isDefinitiveDecline(SaferPayApiException::wrap($apiFailure, $message, $code)));
    }

    public function otherCallProvider()
    {
        return [
            'cancel' => [SaferPayApiException::CANCEL, 'Cancel API failed'],
            'capture' => [SaferPayApiException::CAPTURE, 'Capture API failed'],
            'initialize' => [SaferPayApiException::INITIALIZE, 'Failed to initialize payment API'],
        ];
    }

    public function testItFindsSaferpaysAnswerBehindAnotherException()
    {
        $classifier = new SaferPayNotificationFailureClassifier();
        $declined = SaferPayApiException::wrap(
            SaferPayApiException::fromResponse('Initialize API failed', SaferPayApiException::INITIALIZE, 402, (object) ['ErrorName' => 'TRANSACTION_DECLINED']),
            'Assert API failed',
            SaferPayApiException::ASSERT
        );

        $this->assertTrue($classifier->isDefinitiveDecline(new \RuntimeException('Notification failed', 0, $declined)));
    }

    private function failedAssert($httpStatusCode, $errorName, $behavior)
    {
        $body = new \stdClass();

        if ($errorName !== null) {
            $body->ErrorName = $errorName;
        }

        if ($behavior !== null) {
            $body->Behavior = $behavior;
        }

        $apiFailure = SaferPayApiException::fromResponse('Initialize API failed', SaferPayApiException::INITIALIZE, $httpStatusCode, $body);

        // AssertService rethrows the API failure under its own code, as the notify controller receives it
        return SaferPayApiException::wrap($apiFailure, 'Assert API failed', SaferPayApiException::ASSERT);
    }
}
