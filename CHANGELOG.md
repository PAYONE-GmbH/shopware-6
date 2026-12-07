# 1.0.0
- First version of the PAYONE Payment integration for Shopware 6.1

# 1.0.1
Bugfixes

* Corrected encoding of response parameters during PayPal ECS
* Added missing CVC length configs for less used card types
* Fixed a bug where custom fields weren't shown in checkout when using non-default shop languages. We currently support DE and EN and plan to improve this further

Maintenance

* Incorporated best practices for Shopware Code Review

# 1.0.2
Enhancement

* Add new possibility for partial capture and refund

# 1.1.0

New Features

* Partial Captures and Refunds are now possible!
* UI improvements in Settings (these are now collapsible)
* You can now choose the authorization method for every payment method!
* New payment method: iDeal
* New payment method: EPS

Bugfixes

* fixed PayPal ECS button
* fixed translation bugs during checkout
* Better feedback when verifiyng API credentials without active PAYONE payment methods
* fixed a bug that could occur when migrating from 1.0.0 to 1.0.1

Known Incompatibilities

* Backurlhandling in Shopware 6.2 is currently broken. If a customer gets redirected to their favorite payment method but decides to cancel and choose another one, no PAYONE payment methods are available. We're working on a fix to enable correct handling of this use case.

# 2.0.0

New Features

* Enables the switch to PAYONE payment methods after ordering
* Multiple PAYONE transactions can now be handled in the administration per order
* New payment method: Prepayment
* New payment method: Paydirekt

Bugfixes

* fixed a bug where existing settings like payment method assignments could get lost after a plugin update (thx @boxblinkracer)
* fixed wrong sales channel routing of PayPal Express Payments (thx @boxblinkracer)
* various smaller fixes

Maintenance

* Added compatibility for new status transitions in Shopware 6.2
* Shopware 6.2.x support
* We had to drop support for Shopware <6.2.0

# 2.1.0

New Features

* new payment method: PAYONE safe invoice
* new payment method: Trustly
* added optional submission of order number in the "narrative_text" parameter. This will show the shopware order number on the customer's bank statement or payment info (depending on payment method). If left out, our internal txid is shown.

Bugfix(es)

* fixed payone_allow_refund and payone_allow_capture custom fields to better reflect the current status of an order. This can help when issuing captures and debits via third party systems

Maintenance

* tested with Shopware 6.3.4.1

# 2.2.0

New Features

* compatibility with Shopware 6.4.x

Bugfixes

* fixed API Test for paydirekt
* always provide shipping address for paypal payments
* fixed labels for PAYONE status mapping (finally!)

Maintenance

* tested with Shop version 6.4.1.0
* better error message translations

# 2.3.0

New Features

* new PAYONE permissions management
* status mapping per payment method possible

Bugfixes

* fix for unlock the buy now button
* PayPal Express: telephone number not a mandatory field

Maintenance

* Shopware 6.4.3.1 compatibility
* massive refactoring effort
* Elasticsearch compatibility

# 2.3.1

Bugfix

* backward compatibility to version <6.4.0

# 2.3.2

Bugfix

* transaction status transmission of txstatus "paid"

Maintenance

* Shopware 6.4.4.0 compatibility

Notice

* We're dropping compatibility with Shopware 6.2.* in a future release of this plugin

# 2.4.0

New Features

* New payment method: Apple Pay
* Enable forwarding of transaction status to third-party systems

Bugfixes

* Various fixes for different languages
* Fixed the bug for Prepayment method

Maintenance

* Compatibility with 0€ orders
* tested with 6.4.1

# 2.4.1

New Features

* Deactivate payone payment methods on zero amount carts
* Add apple-pay
* Add payment method description

Bugfixes

* Fix config loading error
* Fix storefront requests
* Fix missing service
* Fix missing customer parameter on prepayment

Maintenance

* Fix backwards compatibility
* Removed cardtype type discover
* Add dependency to GitHub pipeline
* Add fix for Version 6.4.5.0

# 3.0.0

Bugfixes

* Customer deletion now possible
* Refund only from not yet refunded items possible
* Adjustment missing dependencies when installing via store

Maintenance

* fix compatibility 6.4.7.0
* drop support for 6.2

# 3.1.0

New Features

* New payment method: Open Invoice
* Add checkbox for credit card payments to save or remove payment data

Bugfixes

* remove capturemode param if completed
* update ZeroAmountCartValidator
* always set data protection check

Maintenance
* include line items with no tax for capture
* add shipping information to Unzer

Tested with:
Shopware 6.4.10.0

# 3.2.0

New Features

* New payment method: Bancontact
* Added bankgrouptypes for iDEAL
* Add scheduled task to clean up redirect table
* Add due date for invoice on standard invoice

Bugfixes

* added shipping costs to line items
* fixed removal of secure invoice

Maintenance

* Changed renaming of payment methods
* Changed PAYONE Logo
* tested with 6.4.12

# 3.3.0

New Features

* New payment method: Ratepay Open Invoice
* New payment method: Ratepay Direct Debit
* New payment method: Ratepay Installments

Maintenance

* Integrate a sales landingpage in backend
* Tested with version 6.4.14

# 4.0.0

New Features

* Shopware 6.3 support removed
* General code optimizations implemented

* Important change: The transaction data of PAYONE payments was
previously always stored in the additional fields of the orders.
Since the additional fields are stored as JSON in the database,
searching the transaction data was not very performant for large
amounts of data. Therefore, an entity extension was set up for
the transaction data so that the data is stored in an extra database
table that can be searched much more performantly. During the plugin
update, the old additional fields are migrated to the entity extension
and then the additional fields are deleted. If you have used our
additional fields in your own code or for example in the synchronization
to external systems, you have to adapt this to the new entity extension.

Bugfix

* Remove deletion of saved credit cards

Maintenance

* Remove BIC from debit
* Tested with 6.4.16

### Read transaction data ###
```
$criteria = (new Criteria())
->addAssociation(PayonePaymentOrderTransactionExtension::NAME)
->addFilter(new EqualsFilter(PayonePaymentOrderTransactionExtension::NAME . '.transactionId', $payoneTransactionId));

/** @var null|OrderTransactionEntity $transaction */
$transaction = $this->transactionRepository->search($criteria, $context)->first();

/** @var PayonePaymentOrderTransactionDataEntity $payoneTransactionData */
$payoneTransactionData = $transaction->getExtension(PayonePaymentOrderTransactionExtension::NAME);
   ```

### Update transaction data ###

```
$this->transactionRepository->upsert([[
   'id'                                         => $transaction->getId(),
   PayonePaymentOrderTransactionExtension::NAME => [
        'id' => $payoneTransactionData->getId(),
        'sequenceNumber' => 1,
        'transactionState' => 'appointed'
   ],
]], $context);
 ```

# 4.1.0

New Features

* New payment method: Klarna Rechnung
* New payment method: Klarna Sofort
* New payment method: Klarna Ratenkauf
* New payment method: P24
* The credit card - card type is now displayed in the backend at the order details

Bugfixes

* Fixed redirect routing when using multi-saleschannels - Thanks to @patchee500
* Fixed Unzer B2B
* Fixed Refund with wrong tx_id

Maintenance

* tested with 6.4.17.1

# 4.2.0

New Features

* New payment method: PAYONE Secured Invoice
* New payment method: PAYONE Secured Installment
* New payment method: PAYONE Secured Direct Debit
* New payment method: PAYONE WeChat Pay
* New payment method: PAYONE Postfinance Card
* New payment method: PAYONE Postfinance E-Finance
* New payment method: PAYONE AliPay
* Opt-in for automatic capture

Bugfixes

* fixed reference problem in paydirekt
* fixed capture problem in iDEAL
* fixed data-type-casting in migration
* fixed support for vouchers

Maintenance

* improve payment filter technology
* removed birthday field from open invoice
* update iDEAL issuer list
* tested with 6.4.20

# 4.2.1

Bugfixes

* Fixed capture for Bancontact
* Fixed typo in dfp snippet for Payla
* Fixed txid in database
* Fixed Klarna event name

Maintenance

* tested with 6.4.20.2

# 5.0.2

New Features

* Added support for Shopware 6.5
* Removed support for Shopware 6.4
* General code optimizations implemented
* If you use classes and functions of the plugin in your own plugins or extend code of the plugin, you should check your
  code for functionality after the update, because some places were adjusted

Maintenance

* Tested with 6.5.1.1
* 1st run tested with 6.5.2.1
* 2nd run tested with 6.5.3.0

# 6.0.0

New Features

* compatibility with SW 6.6 established
* improved refund handling on order detail page
* new logging function on order detail page
* new payment method: Amazon Pay Express
* new payment method: Amazon Pay
* implement B2B payments for BNPL Secured Invoice

Bugfixes

* updated the iDEAL issuer list
* fixed birthday field in Unzer B2B
* updated the hash method
* removed paydirekt and updated giropay
* fixed notification forwarding
* fixed notification logging

Maintenance

* tested with 6.5.8.9 and 6.6.1.2

# 6.0.1

Bugfix

* removed old .js file

# 6.1.2

New Features

* enable line items for all payment methods
* add line item details in order details page

Bugfixes

* fixed problems with payment filter
* fixed problems with rights assignment
* fixed problem with Notification Forward Detail Page (Thanks @hgnb99)
* fixed problem with Apple Pay

Maintenance

* add credit card holder
* removed storage of SEPA mandates
* edit composer.json
* tested with 6.6.5.1

# 6.2.0

New Features

* new payment method: PayPal v2
* new payment method: PayPal Express v2

Bugfix

* show error notification in backend only in case of an error

Maintenance

* webhooks: add sort-order for handlers to prevent wrong order
* tested with 6.6.9

# 6.3.0

Bugfixes

* Problem with the non-transmitted phone number has been fixed
* Fixed payment-filter on empty cart
* Validation of different shipping address has been fixed

Maintenance

* Add state for specific countries
* Change webhook for prepayment auto capture to 'paid'
* Remove bankgrouptype parameter for iDEAL
* tested with 6.6.10.5

# 7.0.0

New Features

* Established compatibility with 6.7.x

Bugfix

* Fixed PayPal issue with mismatched shipping and billing addresses

Maintenance

* Removed deactivated payment methods from the frontend (Paydirekt, Trustly, Sofort)
* Tested with 6.7.3

# 7.0.1

New Features

* Improves credit card check process by introducing a dedicated request DTO and a generic request enricher
* Simplifies the credit card check request and reduces dependencies on specific order or cart information. It also centralizes request parameter enrichment logic

Bugfix

* Fixes a bug that causes problems when editing orders with failed credit card payments

Maintenance

* Removes twig/twig requirement

# 7.1.0

New Features

* New payment method: Wero
* New payment method: GooglePay
* Provides compatibility to the product set feature of Pickware Pro

Bugfixes

* Fixed RatePay profile configuration
* Reactivation of the optional transmission of order line items

Maintenance

* Tested with 6.7.4.2

# 7.2.0

New Features

* Clearing details for PAYONE Secured Invoice are now stored and shown on invoices

Bugfixes

* Delivery of gross prices for line items and shipping positions in payment requests (also for B2B customers)
* Compatibility established from Shopware version 6.7.5.0 onwards
* Fixed an occasional error during plugin update in PaymentMethodInstaller
* Fixed RatePay payment handling

Maintenance

* Tested with 6.7.6.2

# 7.3.0

New Features

* New payment method: Click to pay
* Expand browser support for Apple Pay for Chrome and Firefox

Bugfixes

* Improved handling of default values for payment method settings
* Optimization of the installation routine
* Adjust CI workflow for Shopware 6.7 migration
* Add index on order_transaction_id

Maintenance

* Bump cross-spawn to 7.0.6

# 7.3.1

Bugfixes

* Fixed an error in sales channel management (occurring with administrative languages other than German and English)
* Apple Pay: fixed issue with new orders
* Klarna: improved handling for new orders

# 7.3.2

Bugfixes

* Fixed a partial refund error for credit card transactions
* Apple Pay & Klarna: Fixed problems with identical reference number
* Fixed incorrect column name in API log and transaction log

# 7.3.3

New Features

* Google Pay: Button configuration integrated into the PAYONE settings
* Klarna: country restrictions removed

Bugfixes

* Fixed undefined array key access in partial payment check
* Credit Card: Validation error in the checkout (Compatibility adjustment for  Shopware 6.7.10.2)

# 7.4.0

Maintenance

* Apple Pay: Update to `1.latest` version, ensuring compatibility with the most recent version 1 features.

Bugfixes

* Fixed line items not being selectable for partial refunds on Credit Card / Click to Pay transactions

# 7.4.1

Bugfixes

* Fixed an issue where failed PAYONE payments were not transitioned to the configured payment status after a redirect

# 7.4.2

Bugfixes

* Fixed an issue where PAYONE payments used the customer's default billing address instead of the billing address used for the order
* Fixed logging error for Apple Pay
* Fixed twisted firstname/lastname transmission for Apple Pay
* Fixed notification forwarding for notifications containing special characters
* Fixed changing the payment method after cancelling an express checkout

# 7.4.3

Bugfixes

* Fixed an issue where shipping cost discounts were not included in the transmitted line items, which caused Klarna to decline such orders
* Fixed the transmitted shipping state for some countries, e.g. Argentina, Mexico and India

# 7.5.0

New Features

* Apple Pay: The merchant identity certificate and private key can now be uploaded in the plugin settings, either for all sales channels or per sales channel. The files are validated on upload and stored in the private file system. Files in `config/apple-pay-cert/` are still used as a fallback.
* Apple Pay: The content of the domain verification file from the Apple Developer portal can now be pasted into the plugin settings. The shop serves it at `/.well-known/apple-developer-merchantid-domain-association`, so the file no longer has to be uploaded to the server.
* Apple Pay: New setting to use Apple Pay without own Apple developer account (mass enablement). PAYONE then creates the Apple Pay session, no own merchant certificate is needed. Requires onboarding by PAYONE; currently only available in live mode.

Bugfixes

* Apple Pay: The order is now created before the payment is authorized. The authorization uses the real order number as reference, so approved Apple Pay payments can no longer end up without an order in the shop.
* Apple Pay: The Apple Pay sheet now shows an error if the order or the payment fails, instead of reporting success.
* Apple Pay: Only Apple Pay gateway URLs are accepted for the merchant validation.
* Apple Pay: The store API route `store-api.payone.apple-pay.validate-merchant` is callable again.
* Apple Pay: Apple Pay is no longer offered in the checkout if no supported card type is configured (Apple Pay then reports the payment method as not available). The plugin settings show a warning in this case.
* Failed payments are now logged in the PAYONE log with the PAYONE error code and message (without payment tokens, card data or credentials). Previously the reason was only visible in the PAYONE merchant interface.

Breaking Changes

* Apple Pay: Removed the routes `frontend.payone.apple-pay.process-payment` / `store-api.payone.apple-pay.process` and `AbstractApplePayRoute::process()`. The storefront now uses `frontend.payone.apple-pay.place-order`.
