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

declare(strict_types=1);

namespace Invertus\SaferPay\Service;

use Invertus\SaferPay\Adapter\Configuration;
use Invertus\SaferPay\Config\SaferPayConfig;
use Invertus\SaferPay\Core\Order\Verification\CanSendOrderConfirmationEmail;
use Invertus\SaferPay\Repository\OrderRepositoryInterface;
use Order;

if (!defined('_PS_VERSION_')) {
    exit;
}

class SaferPayEmailTemplateControlService implements SaferPayEmailTemplateControlServiceInterface
{
    private const MODULE_NAME = 'saferpayofficial';

    private const CONTROLLED_TEMPLATES = [
        'new_order' => SaferPayConfig::SAFERPAY_SEND_NEW_ORDER_MAIL,
        'order_conf' => SaferPayConfig::SAFERPAY_SEND_ORDER_CONF_MAIL,
    ];

    /** @var OrderRepositoryInterface */
    private $orderRepository;
    /** @var Configuration */
    private $configuration;
    /** @var CanSendOrderConfirmationEmail */
    private $canSendOrderConfirmationEmail;

    public function __construct(
        OrderRepositoryInterface $orderRepository,
        Configuration $configuration,
        CanSendOrderConfirmationEmail $canSendOrderConfirmationEmail
    ) {
        $this->orderRepository = $orderRepository;
        $this->configuration = $configuration;
        $this->canSendOrderConfirmationEmail = $canSendOrderConfirmationEmail;
    }

    public function shouldSendEmail(array $params): bool
    {
        $order = $this->findSaferPayOrder($params);

        if (!$order) {
            return true;
        }

        if (!$this->isControlledTemplate($params['template'])) {
            return true;
        }

        if (!$this->isTemplateEnabled($params['template'], (int) $order->id_shop)) {
            return false;
        }

        if ($params['template'] === 'order_conf') {
            return $this->canSendOrderConfirmationEmail->verify((int) $order->current_state);
        }

        return true;
    }

    /**
     * @return Order|null
     */
    private function findSaferPayOrder(array $params)
    {
        if (!isset($params['cart'])) {
            return null;
        }

        $order = $this->orderRepository->findOneByCartId($params['cart']->id);

        if (!$order || $order->module !== self::MODULE_NAME) {
            return null;
        }

        return $order;
    }

    private function isControlledTemplate(string $template): bool
    {
        return isset(self::CONTROLLED_TEMPLATES[$template]);
    }

    private function isTemplateEnabled(string $template, int $shopId): bool
    {
        $configKey = self::CONTROLLED_TEMPLATES[$template];

        return (bool) $this->configuration->get($configKey, $shopId);
    }
}
