<?php

declare(strict_types=1);

namespace Invertus\SaferPay\Tests\Unit\Core\Order\Verification;

use Configuration;
use Invertus\SaferPay\Config\SaferPayConfig;
use Invertus\SaferPay\Core\Order\Verification\CanSendOrderConfirmationEmail;
use Invertus\SaferPay\Tests\Unit\Tools\UnitTestCase;

class CanSendOrderConfirmationEmailTest extends UnitTestCase
{
    public function testAllowsAuthorizedCompletedAndPaidOutOfStockStates()
    {
        $verification = new CanSendOrderConfirmationEmail();

        $this->assertTrue($verification->verify(Configuration::get(SaferPayConfig::SAFERPAY_PAYMENT_AUTHORIZED)));
        $this->assertTrue($verification->verify(Configuration::get(SaferPayConfig::SAFERPAY_PAYMENT_COMPLETED)));
        $this->assertTrue($verification->verify(Configuration::get(SaferPayConfig::STATUS_PS_OS_OUTOFSTOCK_PAID)));
    }

    public function testRejectsAwaitingAndFailedStates()
    {
        $verification = new CanSendOrderConfirmationEmail();

        $this->assertFalse($verification->verify(Configuration::get(SaferPayConfig::SAFERPAY_PAYMENT_AWAITING)));
        $this->assertFalse($verification->verify(Configuration::get(SaferPayConfig::SAFERPAY_PAYMENT_AUTHORIZATION_FAILED)));
    }
}
