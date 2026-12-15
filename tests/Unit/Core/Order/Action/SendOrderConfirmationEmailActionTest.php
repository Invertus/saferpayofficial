<?php

declare(strict_types=1);

namespace Invertus\SaferPay\Tests\Unit\Core\Order\Action;

use Invertus\SaferPay\Adapter\Configuration;
use Invertus\SaferPay\Config\SaferPayConfig;
use Invertus\SaferPay\Core\Order\Action\SendOrderConfirmationEmailAction;
use Invertus\SaferPay\Core\Order\Verification\CanSendOrderConfirmationEmail;
use Invertus\SaferPay\Repository\OrderHistoryRepository;
use Invertus\SaferPay\Service\SaferPayMailService;
use Invertus\SaferPay\Tests\Unit\Tools\UnitTestCase;

class SendOrderConfirmationEmailActionTest extends UnitTestCase
{
    public const AUTHORIZED_STATE_ID = 30;
    public const COMPLETED_STATE_ID = 31;
    public const AWAITING_STATE_ID = 23;

    private $configuration;
    private $canSendOrderConfirmationEmail;
    private $orderHistoryRepository;
    private $mailService;

    protected function setUp()
    {
        parent::setUp();

        $this->configuration = $this->createMock(Configuration::class);
        $this->canSendOrderConfirmationEmail = $this->createMock(CanSendOrderConfirmationEmail::class);
        $this->orderHistoryRepository = $this->createMock(OrderHistoryRepository::class);
        $this->mailService = $this->createMock(SaferPayMailService::class);

        $this->canSendOrderConfirmationEmail
            ->method('getOrderStatusIds')
            ->willReturn([self::AUTHORIZED_STATE_ID, self::COMPLETED_STATE_ID]);
        $this->canSendOrderConfirmationEmail
            ->method('verify')
            ->willReturnCallback(function ($orderStatusId) {
                return in_array((int) $orderStatusId, [self::AUTHORIZED_STATE_ID, self::COMPLETED_STATE_ID], true);
            });
    }

    public function testSendsConfirmationWhenOrderIsPaidForTheFirstTime()
    {
        $order = $this->createOrder('saferpayofficial');
        $this->enableOrderConfirmationEmail(true);
        $this->orderHistoryRepository->method('hasOrderBeenInAnyState')->willReturn(false);

        $this->mailService->expects($this->once())
            ->method('sendOrderConfMail')
            ->with($order, self::AUTHORIZED_STATE_ID);

        $this->createAction()->run($order, self::AUTHORIZED_STATE_ID);
    }

    public function testDoesNotSendConfirmationTwiceWhenAuthorizedOrderIsCaptured()
    {
        $order = $this->createOrder('saferpayofficial');
        $this->enableOrderConfirmationEmail(true);
        $this->orderHistoryRepository->method('hasOrderBeenInAnyState')
            ->with(15, [self::AUTHORIZED_STATE_ID, self::COMPLETED_STATE_ID])
            ->willReturn(true);

        $this->mailService->expects($this->never())->method('sendOrderConfMail');

        $this->createAction()->run($order, self::COMPLETED_STATE_ID);
    }

    public function testDoesNotSendConfirmationForUnpaidOrderState()
    {
        $order = $this->createOrder('saferpayofficial');
        $this->enableOrderConfirmationEmail(true);

        $this->mailService->expects($this->never())->method('sendOrderConfMail');

        $this->createAction()->run($order, self::AWAITING_STATE_ID);
    }

    public function testDoesNotSendConfirmationWhenSettingIsOff()
    {
        $order = $this->createOrder('saferpayofficial');
        $this->enableOrderConfirmationEmail(false);

        $this->mailService->expects($this->never())->method('sendOrderConfMail');

        $this->createAction()->run($order, self::AUTHORIZED_STATE_ID);
    }

    public function testDoesNotSendConfirmationForOtherPaymentModules()
    {
        $order = $this->createOrder('ps_wirepayment');
        $this->enableOrderConfirmationEmail(true);

        $this->mailService->expects($this->never())->method('sendOrderConfMail');

        $this->createAction()->run($order, self::AUTHORIZED_STATE_ID);
    }

    private function createAction()
    {
        return new SendOrderConfirmationEmailAction(
            $this->configuration,
            $this->canSendOrderConfirmationEmail,
            $this->orderHistoryRepository,
            $this->mailService
        );
    }

    private function createOrder($module)
    {
        $order = new \Order();
        $order->id = 15;
        $order->id_shop = 1;
        $order->module = $module;

        return $order;
    }

    private function enableOrderConfirmationEmail($enabled)
    {
        $this->configuration->method('get')
            ->with(SaferPayConfig::SAFERPAY_SEND_ORDER_CONF_MAIL, 1)
            ->willReturn($enabled ? '1' : null);
    }
}
