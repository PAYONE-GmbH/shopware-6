<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\Certificate;

/**
 * Paths of the merchant identity certificate and its private key on the local disk.
 * Files copied from the private filesystem are temporary and must be removed with cleanup().
 */
readonly class LocalCertificateFiles
{
    public function __construct(
        public string $certificatePath,
        public string $privateKeyPath,
        public string $passphrase,
        private bool $temporary,
    ) {
    }

    public function cleanup(): void
    {
        if (!$this->temporary) {
            return;
        }

        foreach ([ $this->certificatePath, $this->privateKeyPath ] as $path) {
            if (\is_file($path)) {
                @\unlink($path);
            }
        }
    }
}
