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

namespace Invertus\SaferPay\Tests\Unit\Service;

use Invertus\SaferPay\Api\Request\ObtainPaymentMethodsService;
use Invertus\SaferPay\DTO\Request\ObtainPaymentMethods\ObtainPaymentMethodsRequest;
use Invertus\SaferPay\Logger\LoggerInterface;
use Invertus\SaferPay\Service\Request\ObtainPaymentMethodsObjectCreator;
use Invertus\SaferPay\Service\SaferPayObtainPaymentMethods;
use Invertus\SaferPay\Service\SaferPayPaymentNotation;
use PHPUnit\Framework\TestCase;

class SaferPayObtainPaymentMethodsTest extends TestCase
{
    public function testDropsInvoiceReportedByTheTerminal()
    {
        $service = $this->makeService(['Visa', 'Invoice', 'Twint']);

        $this->assertSame(['VISA', 'TWINT'], array_keys($service->obtainPaymentMethods()));
        $this->assertSame(['VISA', 'TWINT'], $service->obtainPaymentMethodsNamesAsArray());
    }

    private function makeService(array $paymentMethodNames)
    {
        $response = new \stdClass();
        $response->PaymentMethods = [];

        foreach ($paymentMethodNames as $name) {
            $paymentMethod = new \stdClass();
            $paymentMethod->PaymentMethod = $name;
            $paymentMethod->LogoUrl = 'https://logo.example/' . $name . '.svg';
            $paymentMethod->Currencies = ['CHF'];
            $response->PaymentMethods[] = $paymentMethod;
        }

        $apiService = $this->getMockBuilder(ObtainPaymentMethodsService::class)
            ->disableOriginalConstructor()
            ->setMethods(['getPaymentMethods'])
            ->getMock();
        $apiService->method('getPaymentMethods')->willReturn($response);

        $objectCreator = $this->getMockBuilder(ObtainPaymentMethodsObjectCreator::class)
            ->disableOriginalConstructor()
            ->setMethods(['create'])
            ->getMock();
        $objectCreator->method('create')->willReturn(
            $this->getMockBuilder(ObtainPaymentMethodsRequest::class)->disableOriginalConstructor()->getMock()
        );

        return new SaferPayObtainPaymentMethods(
            $apiService,
            $objectCreator,
            new SaferPayPaymentNotation(),
            $this->getMockBuilder(LoggerInterface::class)->getMock()
        );
    }
}
