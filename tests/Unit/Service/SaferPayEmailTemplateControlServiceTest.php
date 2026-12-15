<?php

declare(strict_types=1);

namespace Invertus\SaferPay\Tests\Unit\Service;

use Invertus\SaferPay\Adapter\Configuration;
use Invertus\SaferPay\Config\SaferPayConfig;
use Invertus\SaferPay\Core\Order\Verification\CanSendOrderConfirmationEmail;
use Invertus\SaferPay\Repository\OrderRepositoryInterface;
use Invertus\SaferPay\Service\SaferPayEmailTemplateControlService;
use Invertus\SaferPay\Tests\Unit\Tools\UnitTestCase;
use Order;

class SaferPayEmailTemplateControlServiceTest extends UnitTestCase
{
    public function testShouldSendEmailReturnsTrueForNonSaferPayOrder()
    {
        $service = $this->createServiceWithoutOrder();
        $params = [
            'cart' => (object) ['id' => 1],
            'template' => 'new_order',
        ];

        $result = $service->shouldSendEmail($params);

        $this->assertTrue($result);
    }

    public function testShouldSendEmailReturnsTrueForNonControlledTemplate()
    {
        $service = $this->createServiceWithoutOrder();
        $params = [
            'cart' => (object) ['id' => 1],
            'template' => 'shipped',
        ];

        $result = $service->shouldSendEmail($params);

        $this->assertTrue($result);
    }

    public function testShouldSendEmailReturnsTrueWhenCartNotSet()
    {
        $service = $this->createServiceWithoutOrder();
        $params = [
            'template' => 'new_order',
        ];

        $result = $service->shouldSendEmail($params);

        $this->assertTrue($result);
    }

    public function testBlocksOrderConfirmationWhileSaferPayOrderAwaitsPayment()
    {
        $service = $this->createServiceForOrder($this->createSaferPayOrder(23), true, false);

        $this->assertFalse($service->shouldSendEmail(['cart' => (object) ['id' => 6], 'template' => 'order_conf']));
    }

    public function testAllowsOrderConfirmationOnceSaferPayOrderIsPaid()
    {
        $service = $this->createServiceForOrder($this->createSaferPayOrder(30), true, true);

        $this->assertTrue($service->shouldSendEmail(['cart' => (object) ['id' => 6], 'template' => 'order_conf']));
    }

    public function testBlocksOrderConfirmationForPaidSaferPayOrderWhenSettingIsOff()
    {
        $service = $this->createServiceForOrder($this->createSaferPayOrder(30), false, true);

        $this->assertFalse($service->shouldSendEmail(['cart' => (object) ['id' => 6], 'template' => 'order_conf']));
    }

    public function testNewOrderEmailStillFollowsItsSetting()
    {
        $service = $this->createServiceForOrder($this->createSaferPayOrder(23), true, false);

        $this->assertTrue($service->shouldSendEmail(['cart' => (object) ['id' => 6], 'template' => 'new_order']));
    }

    public function testReturnsTrueForOrderOfAnotherPaymentModule()
    {
        $order = $this->createSaferPayOrder(23);
        $order->module = 'ps_wirepayment';
        $service = $this->createServiceForOrder($order, false, false);

        $this->assertTrue($service->shouldSendEmail(['cart' => (object) ['id' => 6], 'template' => 'order_conf']));
    }

    public function testReadsTheSettingOfTheOrderShop()
    {
        $order = $this->createSaferPayOrder(30);
        $order->id_shop = 2;

        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->method('findOneByCartId')->willReturn($order);

        $configuration = $this->createMock(Configuration::class);
        $configuration->expects($this->once())
            ->method('get')
            ->with(SaferPayConfig::SAFERPAY_SEND_ORDER_CONF_MAIL, 2)
            ->willReturn('1');

        $canSendOrderConfirmationEmail = $this->createMock(CanSendOrderConfirmationEmail::class);
        $canSendOrderConfirmationEmail->method('verify')->willReturn(true);

        $service = new SaferPayEmailTemplateControlService($orderRepository, $configuration, $canSendOrderConfirmationEmail);

        $this->assertTrue($service->shouldSendEmail(['cart' => (object) ['id' => 6], 'template' => 'order_conf']));
    }

    private function createServiceWithoutOrder()
    {
        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->method('findOneByCartId')->willReturn(null);

        return new SaferPayEmailTemplateControlService(
            $orderRepository,
            $this->createMock(Configuration::class),
            $this->createMock(CanSendOrderConfirmationEmail::class)
        );
    }

    private function createServiceForOrder(Order $order, $templateEnabled, $orderStatePaid)
    {
        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->method('findOneByCartId')->with(6)->willReturn($order);

        $configuration = $this->createMock(Configuration::class);
        $configuration->method('get')->willReturn($templateEnabled ? '1' : null);

        $canSendOrderConfirmationEmail = $this->createMock(CanSendOrderConfirmationEmail::class);
        $canSendOrderConfirmationEmail->method('verify')->willReturn($orderStatePaid);

        return new SaferPayEmailTemplateControlService($orderRepository, $configuration, $canSendOrderConfirmationEmail);
    }

    private function createSaferPayOrder($currentState)
    {
        $order = new Order();
        $order->id = 6;
        $order->id_shop = 1;
        $order->module = 'saferpayofficial';
        $order->current_state = $currentState;

        return $order;
    }
}
