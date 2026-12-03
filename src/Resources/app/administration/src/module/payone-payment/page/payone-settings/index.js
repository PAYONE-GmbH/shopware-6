import template from './payone-settings.html.twig';
import './style.scss';

const {Mixin} = Shopware;

export default {
    template,

    mixins: [
        Mixin.getByName('notification'),
        Mixin.getByName('sw-inline-snippet')
    ],

    inject: ['PayonePaymentSettingsService', 'acl'],

    data() {
        return {
            isLoading: false,
            isTesting: false,
            isSaveSuccessful: false,
            isTestSuccessful: false,
            isSupportModalOpen: false,
            stateMachineTransitionActions: [],
            displayStatusMapping: {},
        };
    },

    created() {
        this.createdComponent();
    },

    metaInfo() {
        return {
            title: this.$createTitle()
        };
    },

    methods: {
        createdComponent() {
        },

        getApplePaySetting(config, inheritance, field) {
            const key = `PayonePayment.settings.${field}`;
            const value = config ? config[key] : undefined;

            if (value !== undefined && value !== null && value !== '') {
                return value;
            }

            return inheritance ? (inheritance[key] ?? null) : null;
        },

        /**
         * Without supported card types Apple Pay reports the payment method as not available on the device,
         * the plugin then hides Apple Pay in the checkout.
         */
        isApplePayCardTypesMissing(config) {
            const key = 'PayonePayment.settings.applePaySupportedCardTypes';
            const hasCardTypes = value => Array.isArray(value) && value.some(cardType => !!cardType);

            if (config && hasCardTypes(config[key])) {
                return false;
            }

            const systemConfig = this.$refs.systemConfig;
            const inheritance = systemConfig && systemConfig.actualConfigData ? systemConfig.actualConfigData.null : null;
            const isDefaultSalesChannel = !systemConfig || !systemConfig.currentSalesChannelId;

            return isDefaultSalesChannel || !inheritance || !hasCardTypes(inheritance[key]);
        },

        saveFinish() {
            this.isSaveSuccessful = false;
        },

        testFinish() {
            this.isTestSuccessful = false;
        },

        getConfigValue(field) {
            const actualConfig = this.$refs.systemConfig.actualConfigData;
            const defaultConfig = actualConfig.null;
            const salesChannelId = this.$refs.systemConfig.currentSalesChannelId;

            if (salesChannelId === null) {
                return actualConfig.null[`PayonePayment.settings.${field}`];
            }

            return actualConfig[salesChannelId][`PayonePayment.settings.${field}`]
                || defaultConfig[`PayonePayment.settings.${field}`];
        },

        getPaymentConfigValue(field, prefix) {
            let uppercasedField = field.charAt(0).toUpperCase() + field.slice(1);

            return this.getConfigValue(prefix + uppercasedField)
                || this.getConfigValue(field);
        },

        onSave() {
            this.isSaveSuccessful = false;
            this.isLoading        = true;

            this.$refs.systemConfig.saveAll()
                .then(() => {
                    const salesChannelId = this.$refs.systemConfig.currentSalesChannelId;

                    return this.PayonePaymentSettingsService.reloadRatepayProfiles(salesChannelId);
                })
                .then((response) => {
                    this.handleRatepayProfileUpdates(response);
                    this.isSaveSuccessful = true;
                })
                .catch((error) => {
                    this.createNotificationError({
                        title: this.$t('payone-payment.settingsForm.titleError'),
                        message: this.$t('payone-payment.settingsForm.messageSaveError.general')
                    });
                })
                .finally(() => {
                    this.isLoading = false;
                });
        },

        onTest() {
            this.isTesting = true;
            this.isTestSuccessful = false;

            let credentials = {};
            this.$refs.systemConfig.config.forEach((cards) => {
                const match = cards.name.match(/^payment_(.+)$/);
                const paymentMethodKey = match ? match[1] : null
                if (!paymentMethodKey) {
                    return;
                }

                credentials[paymentMethodKey] = {
                    merchantId: this.getPaymentConfigValue('merchantId', paymentMethodKey),
                    accountId: this.getPaymentConfigValue('accountId', paymentMethodKey),
                    portalId: this.getPaymentConfigValue('portalId', paymentMethodKey),
                    portalKey: this.getPaymentConfigValue('portalKey', paymentMethodKey)
                };
            });

            this.PayonePaymentSettingsService.validateApiCredentials(credentials).then((response) => {
                const testCount = response.testCount;
                const credentialsValid = response.credentialsValid;
                const errors = response.errors;

                if (credentialsValid) {
                    this.createNotificationSuccess({
                        title: this.$t('payone-payment.settingsForm.titleSuccess'),
                        message: testCount > 0
                            ? this.$t('payone-payment.settingsForm.messageTestSuccess')
                            : this.$t('payone-payment.settingsForm.messageTestNoTestedPayments'),
                    });
                    this.isTestSuccessful = true;
                } else {
                    for (let key in errors) {
                        if (errors.hasOwnProperty(key)) {
                            this.createNotificationError({
                                title: this.$t('payone-payment.settingsForm.titleError'),
                                message: this.$t('payone-payment.settingsForm.messageTestError.' + key)
                            });
                            let message = errors[key];
                            if (typeof message === 'string') {
                                this.createNotificationError({
                                    title: this.$t('payone-payment.settingsForm.titleError'),
                                    message: message
                                });
                            }
                        }
                    }
                }
            }).catch((errorResponse) => {
                this.createNotificationError({
                    title: this.$t('payone-payment.settingsForm.titleError'),
                    message: this.$t('payone-payment.settingsForm.messageTestError.general')
                });
            }).finally(() => {
                this.isTesting = false;
            });
        },

        handleRatepayProfileUpdates(response) {
            const salesChannelId = this.$refs.systemConfig.currentSalesChannelId;

            if (response.payoneRatepayProfilesUpdateResult && response.payoneRatepayProfilesUpdateResult[salesChannelId]) {
                const resultBySalesChannel = response.payoneRatepayProfilesUpdateResult[salesChannelId];

                Shopware.Utils.EventBus.emit(
                    'payone-ratepay-profiles-update-result',
                    resultBySalesChannel
                );

                if (!Array.isArray(resultBySalesChannel.errors)) {
                    this.createNotificationError({
                        title: this.$t('payone-payment.settingsForm.titleError'),
                        message: this.$t('payone-payment.settingsForm.messageSaveError.ratepayProfilesUpdateFailed')
                    });
                }
            }
        }
    }
};
