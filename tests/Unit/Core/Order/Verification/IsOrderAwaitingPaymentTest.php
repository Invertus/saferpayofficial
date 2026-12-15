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

namespace Invertus\SaferPay\Tests\Unit\Core\Order\Verification;

use Invertus\SaferPay\Adapter\Configuration;
use Invertus\SaferPay\Config\SaferPayConfig;
use Invertus\SaferPay\Core\Order\Verification\IsOrderAwaitingPayment;
use Invertus\SaferPay\Tests\Unit\Tools\UnitTestCase;

class IsOrderAwaitingPaymentTest extends UnitTestCase
{
    public const AWAITING_STATE = 20;
    public const BACKORDER_UNPAID_STATE = 12;

    public function testItTreatsTheAwaitingPaymentStateAsAwaiting()
    {
        $verification = new IsOrderAwaitingPayment($this->mockConfiguration());

        $this->assertTrue($verification->verify(self::AWAITING_STATE, 'saferpayofficial'));
    }

    public function testItTreatsTheUnpaidBackorderStateAsAwaiting()
    {
        $verification = new IsOrderAwaitingPayment($this->mockConfiguration());

        $this->assertTrue($verification->verify(self::BACKORDER_UNPAID_STATE, 'saferpayofficial'));
    }

    public function testItDoesNotTreatOtherStatesAsAwaiting()
    {
        $verification = new IsOrderAwaitingPayment($this->mockConfiguration());

        $this->assertFalse($verification->verify(2, 'saferpayofficial'));
    }

    public function testItDoesNotTreatAnUnpaidBackorderOfAnotherPaymentModuleAsAwaiting()
    {
        $verification = new IsOrderAwaitingPayment($this->mockConfiguration());

        $this->assertFalse($verification->verify(self::BACKORDER_UNPAID_STATE, 'ps_wirepayment'));
    }

    public function testItDoesNotTreatAMissingStateAsAwaitingWhenTheBackorderStateIsNotConfigured()
    {
        $configurationMock = $this
            ->getMockBuilder(Configuration::class)
            ->disableOriginalConstructor()
            ->getMock();

        $configurationMock
            ->method('getAsInteger')
            ->willReturnMap([
                [SaferPayConfig::SAFERPAY_ORDER_STATE_CHOICE_AWAITING_PAYMENT, null, self::AWAITING_STATE],
                [SaferPayConfig::STATUS_PS_OS_OUTOFSTOCK_UNPAID, null, 0],
            ]);

        $verification = new IsOrderAwaitingPayment($configurationMock);

        $this->assertFalse($verification->verify(0, 'saferpayofficial'));
    }

    private function mockConfiguration()
    {
        $configurationMock = $this
            ->getMockBuilder(Configuration::class)
            ->disableOriginalConstructor()
            ->getMock();

        $configurationMock
            ->method('getAsInteger')
            ->willReturnMap([
                [SaferPayConfig::SAFERPAY_ORDER_STATE_CHOICE_AWAITING_PAYMENT, null, self::AWAITING_STATE],
                [SaferPayConfig::STATUS_PS_OS_OUTOFSTOCK_UNPAID, null, self::BACKORDER_UNPAID_STATE],
            ]);

        return $configurationMock;
    }
}
