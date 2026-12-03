import template from './payone-apple-pay-certificate.html.twig';
import './payone-apple-pay-certificate.scss';

const { Mixin } = Shopware;

export default {
    template,

    inject: ['PayonePaymentSettingsService'],

    mixins: [
        Mixin.getByName('notification'),
    ],

    props: {
        salesChannelId: {
            type: String,
            required: false,
            default: null,
        },
        passphrase: {
            type: String,
            required: false,
            default: null,
        },
        massEnablement: {
            type: Boolean,
            required: false,
            default: false,
        },
    },

    data() {
        return {
            isLoading: false,
            uploadingType: null,
            status: null,
            fileTypes: [
                {
                    name: 'certificate',
                    label: 'payone-payment.applePay.certificate.certificateLabel',
                    accept: '.pem,.crt,.cer',
                },
                {
                    name: 'privateKey',
                    label: 'payone-payment.applePay.certificate.privateKeyLabel',
                    accept: '.key,.pem',
                },
            ],
        };
    },

    computed: {
        statusVariant() {
            if (!this.status) {
                return 'info';
            }

            if (this.status.configured) {
                return 'positive';
            }

            return this.status.source ? 'critical' : 'attention';
        },

        statusText() {
            if (!this.status) {
                return '';
            }

            if (this.status.configured) {
                return this.$t('payone-payment.applePay.certificate.status.configured');
            }

            if (!this.status.source) {
                return this.$t('payone-payment.applePay.certificate.status.missing');
            }

            if (this.status.expired === null) {
                return this.$t('payone-payment.applePay.certificate.status.invalid');
            }

            if (this.status.expired) {
                return this.$t('payone-payment.applePay.certificate.status.expired');
            }

            return this.$t('payone-payment.applePay.certificate.status.keyMismatch');
        },

        sourceText() {
            if (!this.status || !this.status.source) {
                return '';
            }

            return this.$t(`payone-payment.applePay.certificate.source.${this.status.source}`);
        },

        formattedValidTo() {
            if (!this.status || !this.status.validTo) {
                return '';
            }

            return new Date(this.status.validTo).toLocaleDateString();
        },

        hasOwnFiles() {
            return !!this.status && (this.status.ownFiles.certificate || this.status.ownFiles.privateKey);
        },
    },

    watch: {
        salesChannelId() {
            this.loadStatus();
        },
    },

    created() {
        this.loadStatus();
    },

    methods: {
        loadStatus() {
            this.isLoading = true;

            return this.PayonePaymentSettingsService.getApplePayCertificateStatus(this.salesChannelId)
                .then((status) => {
                    this.status = status;
                })
                .catch((error) => {
                    this.showError(error);
                })
                .finally(() => {
                    this.isLoading = false;
                });
        },

        isUploaded(type) {
            return !!this.status && !!this.status.ownFiles[type];
        },

        openFileDialog(type) {
            const input = this.$el.querySelector(`input[data-type="${type}"]`);

            if (input) {
                input.value = '';
                input.click();
            }
        },

        onFileSelected(type, event) {
            const file = event.target.files && event.target.files[0];

            if (!file) {
                return Promise.resolve();
            }

            this.uploadingType = type;

            return this.PayonePaymentSettingsService
                .uploadApplePayCertificate(this.salesChannelId, type, file, this.passphrase)
                .then((status) => {
                    this.status = status;
                    this.createNotificationSuccess({
                        message: this.$t('payone-payment.applePay.certificate.uploadSuccess'),
                    });
                })
                .catch((error) => {
                    this.showError(error);
                })
                .finally(() => {
                    this.uploadingType = null;
                });
        },

        onDelete() {
            this.isLoading = true;

            return this.PayonePaymentSettingsService.deleteApplePayCertificate(this.salesChannelId)
                .then((status) => {
                    this.status = status;
                    this.createNotificationSuccess({
                        message: this.$t('payone-payment.applePay.certificate.deleteSuccess'),
                    });
                })
                .catch((error) => {
                    this.showError(error);
                })
                .finally(() => {
                    this.isLoading = false;
                });
        },

        showError(error) {
            const code = error && error.response && error.response.data && error.response.data.error;
            const key = `payone-payment.applePay.certificate.errors.${code}`;
            const message = code && this.$te(key)
                ? this.$t(key)
                : this.$t('payone-payment.applePay.certificate.errors.generic');

            this.createNotificationError({ message });
        },
    },
};
