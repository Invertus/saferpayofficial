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

namespace Invertus\SaferPay\Exception\Api;

if (!defined('_PS_VERSION_')) {
    exit;
}

class SaferPayApiException extends \RuntimeException
{
    public const INITIALIZE = 0;

    public const AUTHORIZE = 1;

    public const CAPTURE = 2;

    public const CANCEL = 3;

    public const REFUND = 4;

    public const ASSERT = 5;

    /**
     * HTTP status Saferpay answered with, or null when no answer was received (e.g. a timeout).
     *
     * @var int|null
     */
    private $httpStatusCode;

    /**
     * Saferpay's ErrorName, which Saferpay documents as stable and safe to attach logic to.
     *
     * @var string|null
     */
    private $errorName;

    /**
     * Saferpay's Behavior: DO_NOT_RETRY, RETRY, RETRY_LATER or OTHER_MEANS.
     *
     * @var string|null
     */
    private $behavior;

    /**
     * @param string $message
     * @param int $code
     * @param int $httpStatusCode
     * @param mixed $responseBody the decoded error body, an object when Saferpay sent JSON
     *
     * @return self
     */
    public static function fromResponse($message, $code, $httpStatusCode, $responseBody)
    {
        $exception = new self($message, $code);
        $exception->httpStatusCode = (int) $httpStatusCode;

        if (is_object($responseBody)) {
            $exception->errorName = isset($responseBody->ErrorName) && is_string($responseBody->ErrorName)
                ? $responseBody->ErrorName
                : null;
            $exception->behavior = isset($responseBody->Behavior) && is_string($responseBody->Behavior)
                ? $responseBody->Behavior
                : null;
        }

        return $exception;
    }

    /**
     * Rethrows a lower level failure under a caller specific code, keeping what Saferpay answered,
     * so callers can still tell a declined payment from Saferpay being unavailable.
     *
     * @param \Exception $previous
     * @param string $message
     * @param int $code
     *
     * @return self
     */
    public static function wrap(\Exception $previous, $message, $code)
    {
        $exception = new self($message, $code, $previous);

        if ($previous instanceof self) {
            $exception->httpStatusCode = $previous->getHttpStatusCode();
            $exception->errorName = $previous->getErrorName();
            $exception->behavior = $previous->getBehavior();
        }

        return $exception;
    }

    /**
     * @return int|null
     */
    public function getHttpStatusCode()
    {
        return $this->httpStatusCode;
    }

    /**
     * @return string|null
     */
    public function getErrorName()
    {
        return $this->errorName;
    }

    /**
     * @return string|null
     */
    public function getBehavior()
    {
        return $this->behavior;
    }

    /**
     * Read by ExceptionUtility, so the module logs show what Saferpay answered.
     *
     * @return array
     */
    public function getContext()
    {
        return [
            'http_status_code' => $this->httpStatusCode,
            'error_name' => $this->errorName,
            'behavior' => $this->behavior,
        ];
    }
}
