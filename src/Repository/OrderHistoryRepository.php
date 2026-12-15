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

namespace Invertus\SaferPay\Repository;

if (!defined('_PS_VERSION_')) {
    exit;
}

class OrderHistoryRepository
{
    /**
     * @param int $orderId
     * @param int[] $orderStateIds
     *
     * @return bool
     */
    public function hasOrderBeenInAnyState($orderId, array $orderStateIds)
    {
        if (empty($orderStateIds)) {
            return false;
        }

        $query = new \DbQuery();
        $query->select('COUNT(*)');
        $query->from('order_history');
        $query->where('id_order = ' . (int) $orderId);
        $query->where('id_order_state IN (' . implode(',', array_map('intval', $orderStateIds)) . ')');

        return (bool) \Db::getInstance()->getValue($query);
    }
}
