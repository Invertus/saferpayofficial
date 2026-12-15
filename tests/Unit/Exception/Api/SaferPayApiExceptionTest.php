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

namespace Invertus\SaferPay\Tests\Unit\Exception\Api;

use Invertus\SaferPay\Exception\Api\SaferPayApiException;
use PHPUnit\Framework\TestCase;

class SaferPayApiExceptionTest extends TestCase
{
    public function testItKeepsWhatSaferpayAnswered()
    {
        $exception = SaferPayApiException::fromResponse(
            'Initialize API failed',
            SaferPayApiException::INITIALIZE,
            402,
            (object) ['ErrorName' => 'TRANSACTION_DECLINED', 'Behavior' => 'DO_NOT_RETRY']
        );

        $this->assertSame(402, $exception->getHttpStatusCode());
        $this->assertSame('TRANSACTION_DECLINED', $exception->getErrorName());
        $this->assertSame('DO_NOT_RETRY', $exception->getBehavior());
        $this->assertSame(SaferPayApiException::INITIALIZE, $exception->getCode());
    }

    public function testItKeepsTheStatusWhenTheBodyIsNotSaferpayJson()
    {
        // e.g. a 502 page from a proxy or web application firewall in front of Saferpay
        $exception = SaferPayApiException::fromResponse('Initialize API failed', SaferPayApiException::INITIALIZE, 502, '<html>Bad gateway</html>');

        $this->assertSame(502, $exception->getHttpStatusCode());
        $this->assertNull($exception->getErrorName());
        $this->assertNull($exception->getBehavior());
    }

    public function testWrappingKeepsSaferpaysAnswerAndTheOriginalException()
    {
        $original = SaferPayApiException::fromResponse(
            'Initialize API failed',
            SaferPayApiException::INITIALIZE,
            500,
            (object) ['ErrorName' => 'INTERNAL_ERROR', 'Behavior' => 'RETRY']
        );

        $wrapped = SaferPayApiException::wrap($original, 'Assert API failed', SaferPayApiException::ASSERT);

        $this->assertSame(SaferPayApiException::ASSERT, $wrapped->getCode());
        $this->assertSame($original, $wrapped->getPrevious());
        $this->assertSame(500, $wrapped->getHttpStatusCode());
        $this->assertSame('INTERNAL_ERROR', $wrapped->getErrorName());
        $this->assertSame('RETRY', $wrapped->getBehavior());
    }

    public function testWrappingAConnectionErrorLeavesTheStatusEmpty()
    {
        $wrapped = SaferPayApiException::wrap(new \Exception('Operation timed out'), 'Assert API failed', SaferPayApiException::ASSERT);

        $this->assertNull($wrapped->getHttpStatusCode());
        $this->assertNull($wrapped->getErrorName());
    }

    public function testTheLogContextShowsWhatSaferpayAnswered()
    {
        $exception = SaferPayApiException::fromResponse(
            'Initialize API failed',
            SaferPayApiException::INITIALIZE,
            402,
            (object) ['ErrorName' => 'TRANSACTION_ABORTED', 'Behavior' => 'DO_NOT_RETRY']
        );

        $this->assertSame([
            'http_status_code' => 402,
            'error_name' => 'TRANSACTION_ABORTED',
            'behavior' => 'DO_NOT_RETRY',
        ], $exception->getContext());
    }
}
