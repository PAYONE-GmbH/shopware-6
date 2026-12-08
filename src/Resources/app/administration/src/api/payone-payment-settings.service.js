const { Application } = Shopware;
const ApiService = Shopware.Classes.ApiService;

class PayonePaymentSettingsService extends ApiService {
    constructor(httpClient, loginService, apiEndpoint = 'payone_payment') {
        super(httpClient, loginService, apiEndpoint);
    }

    validateApiCredentials(credentials) {
        const headers = this.getBasicHeaders();

        return this.httpClient
            .post(
                `_action/${this.getApiBasePath()}/validate-api-credentials`,
                {
                    credentials: credentials,
                },
                {
                    headers: headers
                }
            )
            .then((response) => {
                return ApiService.handleResponse(response);
            });
    }

    reloadRatepayProfiles(salesChannelId) {
        const headers = this.getBasicHeaders();

        return this.httpClient.post(
            `/_action/payone/reload-ratepay-profiles`,
            { salesChannelId },
            { headers }
        ).then((response) => {
            return ApiService.handleResponse(response);
        });
    }

    getStateMachineTransitionActions() {
        const headers = this.getBasicHeaders();

        return this.httpClient
            .get(
                `_action/${this.getApiBasePath()}/get-state-machine-transition-actions`,
                {
                    headers: headers
                }
            )
            .then((response) => {
                return ApiService.handleResponse(response);
            });
    }

    hasApplePayCert() {
        const headers = this.getBasicHeaders();

        return this.httpClient
            .get(
                `_action/${this.getApiBasePath()}/check-apple-pay-cert`,
                {
                    headers: headers
                }
            )
            .catch(() => {
                return false;
            })
            .then((response) => {
                if(!response) {
                    return false;
                }
                return true;
            });
    }

    getApplePayCertificateStatus(salesChannelId) {
        return this.httpClient
            .get(
                `_action/${this.getApiBasePath()}/apple-pay/certificate`,
                {
                    headers: this.getBasicHeaders(),
                    params: { salesChannelId: salesChannelId || '' },
                }
            )
            .then((response) => {
                return ApiService.handleResponse(response);
            });
    }

    uploadApplePayCertificate(salesChannelId, type, file, passphrase) {
        const headers = this.getBasicHeaders();
        delete headers['Content-Type'];

        const formData = new FormData();
        formData.append('file', file);
        formData.append('type', type);
        formData.append('salesChannelId', salesChannelId || '');

        if (typeof passphrase === 'string') {
            formData.append('passphrase', passphrase);
        }

        return this.httpClient
            .post(
                `_action/${this.getApiBasePath()}/apple-pay/certificate`,
                formData,
                { headers }
            )
            .then((response) => {
                return ApiService.handleResponse(response);
            });
    }

    deleteApplePayCertificate(salesChannelId) {
        return this.httpClient
            .delete(
                `_action/${this.getApiBasePath()}/apple-pay/certificate`,
                {
                    headers: this.getBasicHeaders(),
                    params: { salesChannelId: salesChannelId || '' },
                }
            )
            .then((response) => {
                return ApiService.handleResponse(response);
            });
    }
}

Application.addServiceProvider('PayonePaymentSettingsService', (container) => {
    const initContainer = Application.getContainer('init');

    return new PayonePaymentSettingsService(initContainer.httpClient, container.loginService);
});

