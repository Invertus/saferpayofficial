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

namespace Invertus\SaferPay\Tests\Unit\Repository;

use Db;
use Invertus\SaferPay\Repository\SaferPayRestrictionRepository;
use Invertus\SaferPay\Service\SaferPayRestrictionCreator;
use Invertus\SaferPay\Tests\Unit\Tools\UnitTestCase;
use SaferPayCountry;
use SaferPayCurrency;

class SaferPayRestrictionRepositoryTest extends UnitTestCase
{
    const PAYMENT_NAME = 'SL420_TEST_METHOD';

    protected function tearDown()
    {
        Db::getInstance()->delete('saferpay_country', 'payment_name = "' . pSQL(self::PAYMENT_NAME) . '"');
        Db::getInstance()->delete('saferpay_currency', 'payment_name = "' . pSQL(self::PAYMENT_NAME) . '"');
    }

    public function testSelectedCountryIdsAreIntegers()
    {
        $country = new SaferPayCountry();
        $country->payment_name = self::PAYMENT_NAME;
        $country->id_country = 19;
        $country->add();

        $repository = new SaferPayRestrictionRepository();

        $this->assertSame(
            [19],
            $repository->getSelectedIdsByName(self::PAYMENT_NAME, SaferPayRestrictionCreator::RESTRICTION_COUNTRY)
        );
    }

    public function testSelectedCurrencyIdsAreIntegers()
    {
        $currency = new SaferPayCurrency();
        $currency->payment_name = self::PAYMENT_NAME;
        $currency->id_currency = 1;
        $currency->add();

        $repository = new SaferPayRestrictionRepository();

        $this->assertSame(
            [1],
            $repository->getSelectedIdsByName(self::PAYMENT_NAME, SaferPayRestrictionCreator::RESTRICTION_CURRENCY)
        );
    }

    public function testAllCurrenciesRowIsReturnedAsZero()
    {
        $currency = new SaferPayCurrency();
        $currency->payment_name = self::PAYMENT_NAME;
        $currency->all_currencies = 1;
        $currency->add();

        $repository = new SaferPayRestrictionRepository();

        $this->assertSame(
            [SaferPayRestrictionCreator::RESTRICTION_ALL],
            $repository->getSelectedIdsByName(self::PAYMENT_NAME, SaferPayRestrictionCreator::RESTRICTION_CURRENCY)
        );
    }

    public function testNoStoredRestrictionsGiveAnEmptyList()
    {
        $repository = new SaferPayRestrictionRepository();

        $this->assertSame(
            [],
            $repository->getSelectedIdsByName(self::PAYMENT_NAME, SaferPayRestrictionCreator::RESTRICTION_COUNTRY)
        );
    }
}
