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

namespace Invertus\SaferPay\Service;

use Address;
use Configuration;
use Context;
use Currency;
use Invertus\SaferPay\Adapter\Tools as ToolsAdapter;
use Invertus\SaferPay\Config\SaferPayConfig;
use Invertus\SaferPay\Utility\VersionUtility;
use Mail;
use Module;
use Order;
use OrderState;
use Product;
use State;
use Tools;

if (!defined('_PS_VERSION_')) {
    exit;
}

class SaferPayMailService
{
    const FILE_NAME = 'SaferPayMailService';

    /** @var Context|null */
    private $context;
    /** @var \SaferPayOfficial  */
    private $module;
    /** @var ToolsAdapter */
    private $tools;

    public function __construct(\SaferPayOfficial $module, ToolsAdapter $tools)
    {
        $this->module = $module;
        $this->tools = $tools;
        $this->context = Context::getContext();
    }

    /**
     * @param Order $order
     * @param int $orderStateId
     *
     * @throws \PrestaShopDatabaseException
     * @throws \PrestaShopException
     */
    public function sendOrderConfMail(Order $order, $orderStateId)
    {
        // Sent from the notification or a back office request, so the shopper's language is not the context one
        $contextLanguage = $this->context->language;
        $this->context->language = new \Language((int) $order->id_lang);

        try {
            $data = $this->getOrderConfData($order);
            $fileAttachment = $this->getFileAttachment($orderStateId, $order);
        } finally {
            $this->context->language = $contextLanguage;
        }

        $customer = $order->getCustomer();

        Mail::Send(
            (int) $order->id_lang,
            'order_conf',
            Mail::l('Order confirmation', (int) $order->id_lang),
            $data,
            $customer->email,
            implode(' ', [$customer->firstname, $customer->lastname]),
            null,
            null,
            $fileAttachment,
            null,
            _PS_MAIL_DIR_,
            false,
            (int) $order->id_shop
        );
    }

    /**
     * @param Order $order
     * @param int $orderStateId
     *
     * @throws \PrestaShopDatabaseException
     * @throws \PrestaShopException
     */
    public function sendNewOrderMail(Order $order, $orderStateId)
    {
        if (!Module::isEnabled(SaferPayConfig::EMAIL_ALERTS_MODULE_NAME)) {
            return;
        }

        $customer = $order->getCustomer();

        /** @var \Ps_EmailAlerts $emailAlertsModule */
        $emailAlertsModule = Module::getInstanceByName(SaferPayConfig::EMAIL_ALERTS_MODULE_NAME);

        $emailAlertsModule->hookActionValidateOrder(
            [
                'currency' => $this->context->currency,
                'order' => $order,
                'customer' => $customer,
                'cart' => $this->context->cart,
                'orderStatus' => new OrderState($orderStateId),
            ]
        );
    }

    private function getOrderConfData(Order $order)
    {
        $currency = new Currency((int) $order->id_currency);
        $virtual_product = true;
        $carrier = new \Carrier($order->id_carrier);
        $customer = $order->getCustomer();

        $taxExcluded = PS_TAX_EXC == Product::getTaxCalculationMethod((int) $order->id_customer);

        $product_var_tpl_list = [];
        foreach ($order->getProducts() as $product) {
            $product_price = (float) ($taxExcluded ? $product['unit_price_tax_excl'] : $product['unit_price_tax_incl']);
            $product_total = (float) ($taxExcluded ? $product['total_price_tax_excl'] : $product['total_price_tax_incl']);

            $attribute = $this->getProductAttribute((int) $product['product_attribute_id'], $this->context->language->id);
            $product_var_tpl = [
                'id_product' => $product['id_product'],
                'reference' => $product['reference'],
                'name' => $product['product_name'] . (\Validate::isLoadedObject($attribute) ? ' - ' . $attribute->name : ''),
                'price' => $this->formatPrice($product_total, $currency),
                'quantity' => $product['product_quantity'],
                'customization' => [],
            ];

            if (isset($product['price']) && $product['price']) {
                $product_var_tpl['unit_price'] = $this->formatPrice($product_price, $currency);
                $product_var_tpl['unit_price_full'] = $this->formatPrice($product_price, $currency)
                    . ' ' . $product['unity'];
            } else {
                $product_var_tpl['unit_price'] = $product_var_tpl['unit_price_full'] = '';
            }

            /* @phpstan-ignore-next-line */
            $customized_datas = Product::getAllCustomizedDatas((int) $order->id_cart, null, true, null, (int) $product['id_customization']);
            if (isset($customized_datas[$product['id_product']][$product['product_attribute_id']])) {
                $product_var_tpl['customization'] = [];
                foreach ($customized_datas[$product['id_product']][$product['product_attribute_id']][$order->id_address_delivery] as $customization) {
                    $customization_text = '';
                    if (isset($customization['datas'][Product::CUSTOMIZE_TEXTFIELD])) {
                        foreach ($customization['datas'][Product::CUSTOMIZE_TEXTFIELD] as $text) {
                            $customization_text .= '<strong>' . $text['name'] . '</strong>: ' . $text['value'] . '<br />';
                        }
                    }

                    if (isset($customization['datas'][Product::CUSTOMIZE_FILE])) {
                        $customization_text .= Context::getContext()->getTranslator()->trans('%d image(s)', [count($customization['datas'][Product::CUSTOMIZE_FILE])], 'Admin.Payment.Notification') . '<br />';
                    }

                    $customization_quantity = (int) $customization['quantity'];

                    $product_var_tpl['customization'][] = [
                        'customization_text' => $customization_text,
                        'customization_quantity' => $customization_quantity,
                        'quantity' => $this->formatPrice($customization_quantity * $product_price, $currency),
                    ];
                }
            }

            $product_var_tpl_list[] = $product_var_tpl;
            // Check if is not a virutal product for the displaying of shipping
            if (!$product['is_virtual']) {
                $virtual_product &= false;
            }
        }

        $invoice = new Address((int) $order->id_address_invoice);
        $delivery = new Address((int) $order->id_address_delivery);
        $delivery_state = $delivery->id_state ? new State((int) $delivery->id_state) : false;
        $invoice_state = $invoice->id_state ? new State((int) $invoice->id_state) : false;

        $product_list_txt = '';
        $product_list_html = '';
        if (count($product_var_tpl_list) > 0) {
            $product_list_txt = $this->getEmailTemplateContent('order_conf_product_list.txt', Mail::TYPE_TEXT, $product_var_tpl_list);
            $product_list_html = $this->getEmailTemplateContent('order_conf_product_list.tpl', Mail::TYPE_HTML, $product_var_tpl_list);
        }

        $cart_rules_list = $this->getCartRuleList($order, $currency);
        $cart_rules_list_txt = '';
        $cart_rules_list_html = '';
        if (count($cart_rules_list) > 0) {
            $cart_rules_list_txt = $this->getEmailTemplateContent('order_conf_cart_rules.txt', Mail::TYPE_TEXT, $cart_rules_list);
            $cart_rules_list_html = $this->getEmailTemplateContent('order_conf_cart_rules.tpl', Mail::TYPE_HTML, $cart_rules_list);
        }

        return [
            '{firstname}' => $customer->firstname,
            '{lastname}' => $customer->lastname,
            '{email}' => $customer->email,
            '{delivery_block_txt}' => $this->_getFormatedAddress($delivery, "\n"),
            '{invoice_block_txt}' => $this->_getFormatedAddress($invoice, "\n"),
            '{delivery_block_html}' => $this->_getFormatedAddress($delivery, '<br />', [
                'firstname' => '<span style="font-weight:bold;">%s</span>',
                'lastname' => '<span style="font-weight:bold;">%s</span>',
            ]),
            '{invoice_block_html}' => $this->_getFormatedAddress($invoice, '<br />', [
                'firstname' => '<span style="font-weight:bold;">%s</span>',
                'lastname' => '<span style="font-weight:bold;">%s</span>',
            ]),
            '{delivery_company}' => $delivery->company,
            '{delivery_firstname}' => $delivery->firstname,
            '{delivery_lastname}' => $delivery->lastname,
            '{delivery_address1}' => $delivery->address1,
            '{delivery_address2}' => $delivery->address2,
            '{delivery_city}' => $delivery->city,
            '{delivery_postal_code}' => $delivery->postcode,
            '{delivery_country}' => $delivery->country,
            '{delivery_state}' => $delivery->id_state ? $delivery_state->name : '',
            '{delivery_phone}' => ($delivery->phone) ? $delivery->phone : $delivery->phone_mobile,
            '{delivery_other}' => $delivery->other,
            '{invoice_company}' => $invoice->company,
            '{invoice_vat_number}' => $invoice->vat_number,
            '{invoice_firstname}' => $invoice->firstname,
            '{invoice_lastname}' => $invoice->lastname,
            '{invoice_address2}' => $invoice->address2,
            '{invoice_address1}' => $invoice->address1,
            '{invoice_city}' => $invoice->city,
            '{invoice_postal_code}' => $invoice->postcode,
            '{invoice_country}' => $invoice->country,
            '{invoice_state}' => $invoice->id_state ? $invoice_state->name : '',
            '{invoice_phone}' => ($invoice->phone) ? $invoice->phone : $invoice->phone_mobile,
            '{invoice_other}' => $invoice->other,
            '{order_name}' => $order->getUniqReference(),
            '{date}' => $this->getCurrentDate(),
            '{carrier}' => ($virtual_product || !isset($carrier->name)) ? $this->module->l('No carrier', self::FILE_NAME) : $carrier->name,
            '{payment}' => Tools::substr($order->payment, 0, 255),
            '{products}' => $product_list_html,
            '{products_txt}' => $product_list_txt,
            '{discounts}' => $cart_rules_list_html,
            '{discounts_txt}' => $cart_rules_list_txt,
            '{total_paid}' => $this->formatPrice($order->total_paid, $currency),
            '{total_products}' => $this->formatPrice($taxExcluded ? $order->total_products : $order->total_products_wt, $currency),
            '{total_discounts}' => $this->formatPrice($order->total_discounts, $currency),
            '{total_shipping}' => $this->formatPrice($order->total_shipping, $currency),
            '{total_wrapping}' => $this->formatPrice($order->total_wrapping, $currency),
            '{total_tax_paid}' => $this->formatPrice($order->total_paid_tax_incl - $order->total_paid_tax_excl, $currency),
            '{id_order}' => $order->id,
            '{total_paid_tax_excl}' => $this->formatPrice($order->total_paid_tax_excl, $currency),
            '{total_shipping_tax_excl}' => $this->formatPrice($order->total_shipping_tax_excl, $currency),
            '{total_shipping_tax_incl}' => $this->formatPrice($order->total_shipping_tax_incl, $currency),
            '{recycled_packaging_label}' => $this->context->getTranslator()->trans($order->recyclable ? 'Yes' : 'No', [], 'Shop.Theme.Global', $this->context->language->locale),
            '{message}' => $order->getFirstMessage(),
        ];
    }

    /**
     * The order already holds its cart rules (validateOrder() applied them), so they are only read here.
     */
    private function getCartRuleList(Order $order, Currency $currency)
    {
        $cart_rules_list = [];

        foreach ($order->getCartRules() as $cart_rule) {
            $cart_rules_list[] = [
                'voucher_name' => $cart_rule['name'],
                'voucher_reduction' => (0.00 != $cart_rule['value'] ? '-' : '') . $this->formatPrice($cart_rule['value'], $currency),
            ];
        }

        return $cart_rules_list;
    }

    private function getCurrentDate()
    {
        if (VersionUtility::isPsVersionGreaterOrEqualTo('8.0.0')) {
            return Tools::displayDate(date('Y-m-d H:i:s'), true);
        }

        /* @phpstan-ignore-next-line */
        return Tools::displayDate(date('Y-m-d H:i:s'), null, true);
    }

    private function formatPrice($price, Currency $currency)
    {
        return $this->tools->displayPrice($price, $currency, false, $this->context);
    }

    private function getEmailTemplateContent($template_name, $mail_type, $var)
    {
        $email_configuration = Configuration::get('PS_MAIL_TYPE');
        if ($email_configuration != $mail_type && Mail::TYPE_BOTH != $email_configuration) {
            return '';
        }

        $pathToFindEmail = [
            _PS_THEME_DIR_ . 'mails' . DIRECTORY_SEPARATOR . $this->context->language->iso_code . DIRECTORY_SEPARATOR . $template_name,
            _PS_THEME_DIR_ . 'mails' . DIRECTORY_SEPARATOR . 'en' . DIRECTORY_SEPARATOR . $template_name,
            _PS_MAIL_DIR_ . $this->context->language->iso_code . DIRECTORY_SEPARATOR . $template_name,
            _PS_MAIL_DIR_ . 'en' . DIRECTORY_SEPARATOR . $template_name,
            _PS_MAIL_DIR_ . '_partials' . DIRECTORY_SEPARATOR . $template_name,
        ];

        foreach ($pathToFindEmail as $path) {
            if (Tools::file_exists_cache($path)) {
                $this->context->smarty->assign('list', $var);

                return $this->context->smarty->fetch($path);
            }
        }

        return '';
    }

    private function getFileAttachment($orderStatusId, Order $order)
    {
        $order_status = new OrderState((int) $orderStatusId, (int) $this->context->language->id);

        // Join PDF invoice
        if ((int) Configuration::get('PS_INVOICE') && $order_status->invoice && $order->invoice_number) {
            $fileAttachment = [];
            $order_invoice_list = $order->getInvoicesCollection();
            \Hook::exec('actionPDFInvoiceRender', ['order_invoice_list' => $order_invoice_list]);
            $pdf = new \PDF($order_invoice_list, \PDF::TEMPLATE_INVOICE, $this->context->smarty);
            $fileAttachment['content'] = $pdf->render(false);
            $fileAttachment['name'] = Configuration::get('PS_INVOICE_PREFIX', (int) $order->id_lang, null, $order->id_shop) . sprintf('%06d', $order->invoice_number) . '.pdf';
            $fileAttachment['mime'] = 'application/pdf';
        } else {
            $fileAttachment = null;
        }

        return $fileAttachment;
    }

    private function _getFormatedAddress(Address $the_address, $line_sep, $fields_style = [])
    {
        return \AddressFormat::generateAddress($the_address, ['avoid' => []], $line_sep, ' ', $fields_style);
    }

    public function getProductAttribute($id = null, $idLang = null, $idShop = null)
    {
        if (class_exists('AttributeCore')) {
            return new \AttributeCore($id, $idLang, $idShop);
        }

        if (class_exists('ProductAttributeCore')) {
            return new \ProductAttributeCore($id, $idLang, $idShop);
        }

        throw new \Exception('Attribute class was not found');
    }
}
