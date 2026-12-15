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

use Invertus\SaferPay\Logger\LoggerInterface;
use Invertus\SaferPay\Repository\SaferPayPaymentRepository;
use Invertus\SaferPay\Service\SaferPayRefreshPaymentsService;
use Invertus\SaferPay\Service\SaferPayStoredPaymentMethods;
use PHPUnit\Framework\TestCase;

class SaferPayStoredPaymentMethodsTest extends TestCase
{
    public function testSkipsInvoiceStillStoredFromAnEarlierVersion()
    {
        $paymentRepository = $this->getMockBuilder(SaferPayPaymentRepository::class)
            ->disableOriginalConstructor()
            ->setMethods(['getAllPaymentMethods'])
            ->getMock();
        $paymentRepository->method('getAllPaymentMethods')->willReturn([
            ['name' => 'VISA', 'active' => '1', 'logo_url' => 'https://logo.example/visa.svg', 'currencies' => 'CHF'],
            ['name' => 'INVOICE', 'active' => '1', 'logo_url' => 'https://logo.example/invoice.svg', 'currencies' => 'CHF'],
        ]);

        $refreshPaymentsService = $this->getMockBuilder(SaferPayRefreshPaymentsService::class)
            ->disableOriginalConstructor()
            ->getMock();
        $refreshPaymentsService->expects($this->never())->method('refreshPayments');

        $service = new SaferPayStoredPaymentMethods(
            $paymentRepository,
            $refreshPaymentsService,
            $this->getMockBuilder(LoggerInterface::class)->getMock()
        );

        $this->assertSame(['VISA'], array_keys($service->getPaymentMethods()));
    }
}
