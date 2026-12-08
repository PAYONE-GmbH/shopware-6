/* eslint-disable import/no-unresolved */
/* global ApplePaySession */

const Plugin = window.PluginBaseClass;

/**
 * Apple Pay checkout.
 *
 * The order is created first and the payment is authorized afterwards with the real order
 * (one request to "place-order"). The Apple Pay sheet is only completed with success when
 * the shop confirmed both steps, otherwise it is completed with a failure.
 */
export default class PayonePaymentApplePay extends Plugin {
    static options = {
        countryCode: '',
        currencyCode: '',
        supportedNetworks: [],
        merchantCapabilities: ['supports3DS', 'supportsDebit', 'supportsCredit'],
        total: {
            label: '',
            type: 'final',
            amount: '0.01',
        },
    };

    init() {
        this.validateMerchantUrl = this.el.dataset.validateMerchantUrl;
        this.placeOrderUrl = this.el.dataset.placeOrderUrl;
        this.orderId = this.el.dataset.orderId || '';
        this.orderForm = document.querySelector('#confirmOrderForm');
        this.errorContainer = document.querySelector('#payone-apple-pay-error');
        this.session = null;
        this.isProcessing = false;

        this.el.addEventListener('click', this._onButtonClick.bind(this));
    }

    _onButtonClick(event) {
        event.preventDefault();

        if (this.isProcessing) {
            return;
        }

        if (this.orderForm && !this.orderForm.reportValidity()) {
            return;
        }

        this._hideError();

        try {
            this.session = new ApplePaySession(3, this._getPaymentRequest());
        } catch (e) {
            this._showError();

            return;
        }

        this.session.onvalidatemerchant = this._onValidateMerchant.bind(this);
        this.session.onpaymentauthorized = this._onPaymentAuthorized.bind(this);
        this.session.oncancel = () => {
            this.session = null;
        };

        this.session.begin();
    }

    _getPaymentRequest() {
        const supportedNetworks = Array.isArray(this.options.supportedNetworks)
            ? this.options.supportedNetworks
            : [];

        return {
            countryCode: this.options.countryCode,
            currencyCode: this.options.currencyCode,
            supportedNetworks: supportedNetworks,
            merchantCapabilities: this.options.merchantCapabilities,
            total: {
                label: this.options.total.label,
                type: 'final',
                amount: String(this.options.total.amount),
            },
        };
    }

    async _onValidateMerchant(event) {
        try {
            const response = await fetch(this.validateMerchantUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ validationUrl: event.validationURL }),
            });

            if (!response.ok) {
                throw new Error(`Merchant validation failed with status ${response.status}`);
            }

            const merchantSession = await response.json();

            if (!merchantSession || !merchantSession.merchantSessionIdentifier || !merchantSession.signature) {
                throw new Error('Invalid merchant session');
            }

            this.session.completeMerchantValidation(merchantSession);
        } catch (e) {
            this._abortSession();
            this._showError();
        }
    }

    async _onPaymentAuthorized(event) {
        this.isProcessing = true;

        const body = this.orderForm ? new FormData(this.orderForm) : new FormData();
        body.set('applePayToken', JSON.stringify(event.payment.token));

        if (this.orderId) {
            body.set('orderId', this.orderId);
        }

        let result = null;

        try {
            const response = await fetch(this.placeOrderUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: body,
            });

            result = await response.json();
        } catch (e) {
            result = null;
        }

        if (result && result.success === true) {
            this._completePayment(ApplePaySession.STATUS_SUCCESS);
            window.location.assign(result.redirectUrl);

            return;
        }

        this._completePayment(ApplePaySession.STATUS_FAILURE);

        // The order exists, but the payment failed: Shopware lets the customer choose another payment.
        if (result && result.redirectUrl) {
            window.location.assign(result.redirectUrl);

            return;
        }

        // The order was not created and nothing was authorized: the reload shows cart errors and messages.
        if (result && result.stage === 'order') {
            window.location.reload();

            return;
        }

        this.isProcessing = false;
        this._showError();
    }

    _completePayment(status) {
        if (!this.session) {
            return;
        }

        try {
            this.session.completePayment({ status: status, errors: [] });
        } catch (e) {
            // The sheet may already be closed, e.g. after a timeout.
        }
    }

    _abortSession() {
        if (!this.session) {
            return;
        }

        try {
            this.session.abort();
        } catch (e) {
            // The session is already closed.
        }

        this.session = null;
    }

    _showError() {
        if (!this.errorContainer) {
            return;
        }

        this.errorContainer.style.display = 'block';
        this.errorContainer.scrollIntoView({ block: 'start' });
    }

    _hideError() {
        if (this.errorContainer) {
            this.errorContainer.style.display = 'none';
        }
    }
}
