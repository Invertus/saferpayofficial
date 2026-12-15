# Change log

## [1.0.0] - 2019-09-13

- BO : Module compatible with PS 1.6.* - 1.7.*
- FO : Module compatible with PS 1.6.* - 1.7.*

## [1.0.2] - 2020-07-03

- FO : Fixed issue with cart disappearance after declined transaction

## [1.0.3] - 2020-11-12

- BO : Added ApplePay and Klarna payment settings
- BO : Added SaferPay Fields settings with possibility to show custom payment form template
- FO : Added ApplePay and Klarna payment options

## [1.0.4] - 2020-11-20

- BO : Added possibility to change Awaiting SaferPay Payment default order state

## [1.0.5] - 2020-12-03

- BO : Removed brands setting from payments to not send other payment with wallets

## [1.0.6] - 2020-12-31

- BO : Order page bootstrap templates upgraded to new version
- BO : Hooks added for prestashop 1.7.7 order page
- BO : Admin controllers refactored to work with new prestashop version

## [1.0.7] - 2021-01-20

- BO : Added gender information to Payer.BillingAddress and Payer.DeliveryAddress
- BO : Added shipping fee information to Order.Items
- BO : Added order reference information to Refund request

## [1.0.8] - 2021-05-31

- BO : 3DS capture fix
- BO : Updates from bitbucket
- BO : Module install fix

## [1.0.9] - 2021-07-15

- BO : Fixed invoice_date not being set on order when using module as payment option with CAPTURE default payment method behaviour.

## [1.0.10] - 2021-08-12

- FO : Fixed issue with maintenance mode and notification controller.
- BO : Fixed status issue with Bancontact payment.

## [1.0.11] - 2021-08-26

- FO : Added Belgium for Klarna payment

## [1.0.12] - 2021-08-26

- FO : Added missing countries for Klarna payment

## [1.0.13] - 2021-10-29

- FO : Updated payment images

## [1.0.14] - 2022-02-11

- FO : Updated payment methods loading functionality

## [1.0.15] - 2022-05-31

- BO : "Invalid credentials" exception catcher added.

## [1.0.16] - 2022-06-07

- BO : Changed mastercard config name from MASTERCARD to MasterCard.

## [1.0.17] - 2022-06-14

- FO : Fixed issue where API missing response would throw 500 error in checkout page.

## [1.0.18] - 2022-06-21

- BO: Added new switch to control when new order mail is sent to merchant.
- BO : Fixed issue where on older PS version capture order would send wrong price.
-
## [1.0.19] - *

- FO: added ability to save and use saved cards with hosted fields payment

## [1.0.20] - *

- FO: Fixed issue when payment was cancelled due to 3DS failure but Order confirmation was still shown
- FO: Fixed issue when 3DS failed, but it still captured/authorized payment

## [1.0.21] - *

- FO: Fixed issue with payments not being displayed when currency option was not set to "ALL"
- BO: Fixed issue with "Maestro Intl." not being enabled in BO

## [1.0.22] - *

- BO: Fixed issue with Bancontact payment being captured twice, thus causing an error from API.

## [1.0.23] - *

- BO: Fixed release script.

## [1.0.24] - *

- BO: Fixed uninstall functionality not working for later versions of PrestaShop.

## [1.1.0] - *

- BO : Module compatible with PS 1.6.* - 8.0.*
- FO : Module compatible with PS 1.6.* - 8.0.*

## [1.1.1] - *

- FO : Fixed ApplePay payment method was not displayed on Macintosh PC's.

## [1.1.2] - *

- BO : Fixed problems with install and tab display.

## [1.1.3] - *

- BO : Increased API version from 1.23 => 1.32
- BO : Fixed compatibility with Notification Container for SaferPay API version lower than 1.35.
- BO : ReturnSuccessUrl and ReturnFailUrl replaced by ReturnUrl container
- BO : NotificationUrl container replaced by SuccessNotificationUrl and FailNotificationUrl,
- BO : Display from BillingAddressForm and DeliveryAddressForm containers replaced by AddressSource

## [1.1.4] - *

- BO : Fixed API version issue

## [1.1.5] - *

- BO : Fixed the redirect issue when payment was aborted.

## [1.1.6] - *
- BO : Added additional check for confirmation email regarding payment status and customer behavior

## [1.1.7] - *
- BO : Added PrestaShop module security validations
- FO : Added PrestaShop module security validations

## [1.1.8] - *
- BO : Added a toggle setting for Saferpay email sending option
- BO : Added a configuration field for the customization of the description parameter
- BO : Increased module's API version
- BO : Added a more descriptive payment method name in invoices
- BO : Additional improvements and fixes

- ## [1.2.0] - *
- BO : Added order creation after authorization functionality

- ## [1.2.1] - *
- FO : Increased compatibility with PrestaShop 1.6

- ## [1.2.2] - *
- FO : Confirmation email after order authorization fix
- BO : Order confirmation email setting removed
- BO : Security improvements

- ## [1.2.3] - *
- FO : Increased API version to 1.40
- FO : WeChat Pay payment method added
- FO : AccountToAccount Pay payment method added
- BO : Security improvements
- BO : Bug fixes and improvements

## [1.2.4]
- Fixed credit card saving
- Implemented code logging
- Requiring card holder name when entering card details
- Removed depreciated feature for custom CSS
- Compatibility with most popular OPC modules (The Checkout, Super Checkout, One Page Checkout PS)

## [1.2.5]
- Fixed issue with JSON API Password escaping HTML entities
- Added new payment methods: Blik, ClickToPay
- Fixed performance issues when loading "Payments" tab in Back office.
- Fixed issue when saferpay logic is executing on other payment methods which is not saferpay

## [2.0.0]
- Fixed issues with default awaiting status on installation
- Fixed issues with double same statuses in order
- Fixed issue with failure after user come back after initializing payment
- PrestaShop 9 compatibility

## [2.0.1]
- Fixed issue when user is redirected to payment page in Back office when module is disabled
- Fixed issue when payment is showing but it is disabled

## [2.0.2]
- Remove WL Crypto payment method
- Added setting to toggle order confirmation email sending
- Added feature to group card payment methods into unified "Card" payment method

## [2.0.3]
- Optimized database performance
- Dynamic termimal selection
- Removed uneccesary inputs from admin settings
- Checked overall module stability
- API update to V1.50: added WERO and GIFTCARD payment methods, removed deprecated GIROPAY/PAYDIREKT/SOFORT

## [2.1.0]
- BO : Redesigned back-office settings into a React single-page admin
- BO : Conditionally show/hide Saferpay Fields settings based on account license
- BO : Replaced the per-brand "Saferpay Fields" toggles with a single "Use Saferpay Fields" setting, initialized from the old toggles during upgrade
- BO : Added a payment page configuration selector filled with the configurations available on the Saferpay account
- BO : Account payment methods are now reconciled against Saferpay when the settings page is opened and not only on save, falling back to the stored list when the account cannot be reached
- BO : Added validation that blocks saving while the JSON API username or password is empty or rejected by Saferpay
- BO : Added validation for Merchant Emails field (frontend + backend) to prevent saving invalid addresses
- FO : Card payments automatically fall back to the Saferpay Payment Page when the Saferpay Fields access token is missing
- Added automatic Saferpay Fields access token generation from stored API credentials during upgrade
- BO/FO : Accessibility improvements for EAA / WCAG 2.1 AA compliance
- Added configurable payment description and order reference on payment page
- BO/FO : Removed the Transaction Interface and the hosted Saferpay Fields page, card fields now render inline in the checkout and the no-JavaScript fallback for every payment method is the Saferpay Payment Page
- BO/FO : Added German and French translations for all module texts
- BO : Fixed issue when the module menu tabs stayed in English on German and French shops
- BO : Fixed issue when a freshly installed module logged an account error before any API credentials were entered
- BO : Fixed issue when the "Could not reach your Saferpay account" warning kept showing after payment methods had loaded successfully
- Fixed issue when files removed in this version stayed on disk after an upgrade, leaving obsolete iframe checkout controllers reachable and re-creating obsolete menu tabs on module reset
- BO : Fixed issue when a saved API password offered no visible way to enter a new one, and browser password manager icons covered the show/hide password control
- Fixed issue when newly enabled payment methods did not appear in checkout because default "all countries/currencies" restriction was not created on save
- Fixed issue when payment method country/currency dropdowns showed "0" instead of indicating that all countries/currencies are allowed
- FO : Removed the Saferpay Management API call from the checkout, payment methods are now read from local storage
- BO : Added a log entry when Saferpay stops offering a payment method, so a method disappearing from the settings and the checkout can be traced
- FO : Replaced the per-brand card list in checkout with a single "Cards" option that accepts only the enabled brands, with saved cards and Saferpay Fields support
- FO : Added American Express support to the Saferpay Fields form
- FO : Fixed issue when paying with a card brand other than the one selected left the payment authorized at Saferpay without a completed order
- FO : Fixed issue when reloading the payment return page sent a second authorization and failed an already paid order
- FO : Fixed issue when the payment behavior without 3-D Secure setting was ignored for orders paid through the grouped "Cards" option
- FO : Fixed issue when the grouped "Cards" option ignored payment method country and currency restrictions
- FO : Fixed issue when an order paid through the Saferpay hosted payment page stayed awaiting payment because the return page blocked the Saferpay notification
- FO : Fixed issue when clicking Pay a second time on a one-page checkout interrupted the redirect to Saferpay, leaving the order in awaiting payment with an emptied cart
- Fixed issue when customer was redirected to order history instead of cart after aborting a Saferpay transaction
- FO : Fixed issue when the Saferpay Fields CVC field looked editable while the card number was incomplete, showing no cursor and accepting no input
- FO : Fixed issue when the Saferpay Fields card form accepted clicks and keystrokes while it was still loading, so the first characters typed were invisible and appeared to be lost
- FO : Fixed issue when a rejected payment left the order stuck on awaiting payment and the checkout on an endless spinner, for shops that create the order before authorization
- FO : Fixed issue when Apple Pay failed with a type error on PrestaShop 9 because of the changed mobile detection
- API update to V1.53: all payment and lookup calls now declare the current Saferpay API version
- Fixed issues reported by the PrestaShop Addons validator

## [2.1.1]

- FO : Fixed issue when double-clicking Pay on the standard checkout left the order in awaiting payment with an emptied cart or showed an error instead of the Saferpay payment page
- BO : Fixed issue when another installed module shipping a different version of the Unirest HTTP library (e.g. Click to Pay) broke the settings page, the credentials check and order capture
- FO : Fixed issue when anyone could set another customer's order to "authorization failed" or remove another customer's saved card
- Removed unused order status code that the release build could not load
- BO : Fixed issue when the Saferpay API username and password were saved in the module logs and the log export
- Removed the PHP integration test that could not run and paused the old browser test workflows until they are rebuilt
- BO : Fixed issue when an API password containing "<" was saved with characters missing, so Saferpay rejected the credentials
- FO : Fixed issue when a shopper who added products to the cart while the Saferpay payment page was open got an order for the full cart with only the original amount paid, for shops that create the order after authorization
- Removed development and test files from the module zip
- BO : Fixed issue when iDEAL, Bancontact, BLIK, eps, Przelewy24 and Alipay+ were treated as payments that can be captured or cancelled, although Saferpay captures them at the moment of payment
- BO/FO : Removed the Invoice payment method, which Saferpay no longer accepts on its payment page, so shoppers can no longer pick it and get a failed payment
- FO : Fixed issue when one temporary Saferpay error marked a paid order as "Order authorization failed by Saferpay" and Saferpay was not asked to send the payment notification again, and when a failed capture did the same to an already authorized order
- FO : Fixed issue when an order with out of stock products stayed "On backorder (not paid)" after Saferpay confirmed the payment
- BO : Fixed issue when payment method country and currency restrictions were shown as "All" in the settings and a save replaced or removed them
- BO : Added a warning on enabled payment methods with no country or currency selected, since they are not shown at checkout
- FO : Fixed issue when the order confirmation email was sent as soon as the shopper clicked Pay, before paying, and never after the payment was authorized
