<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\Certificate;

use League\Flysystem\FilesystemOperator;
use PayonePayment\Components\ConfigReader\ConfigReaderInterface;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Stores and resolves the Apple Pay merchant identity certificate and private key.
 *
 * Lookup order for a sales channel:
 *  1. files uploaded for this sales channel
 *  2. files uploaded for "all sales channels"
 *  3. legacy files in <project>/config/apple-pay-cert/ (manual upload before 7.5)
 */
class ApplePayCertificateService
{
    final public const TYPE_CERTIFICATE = 'certificate';

    final public const TYPE_PRIVATE_KEY = 'privateKey';

    final public const SOURCE_SALES_CHANNEL = 'salesChannel';

    final public const SOURCE_DEFAULT = 'default';

    final public const SOURCE_LEGACY = 'legacy';

    final public const LEGACY_FOLDER = '/config/apple-pay-cert/';

    final public const MAX_FILE_SIZE = 65536;

    private const STORAGE_FOLDER = 'payone/apple-pay';

    private const DEFAULT_SCOPE = 'default';

    private const FILE_NAMES = [
        self::TYPE_CERTIFICATE => 'merchant_id.pem',
        self::TYPE_PRIVATE_KEY => 'merchant_id.key',
    ];

    public function __construct(
        private readonly FilesystemOperator $privateFilesystem,
        private readonly ConfigReaderInterface $configReader,
        private readonly LoggerInterface $logger,
        private readonly string $projectDir,
    ) {
    }

    /**
     * @throws CertificateValidationException
     */
    public function upload(
        string $type,
        string $content,
        string|null $salesChannelId,
        string|null $passphrase = null,
    ): void {
        if (!\array_key_exists($type, self::FILE_NAMES)) {
            throw CertificateValidationException::invalidType($type);
        }

        if ('' === \trim($content)) {
            throw CertificateValidationException::emptyFile();
        }

        if (\strlen($content) > self::MAX_FILE_SIZE) {
            throw CertificateValidationException::fileTooLarge(self::MAX_FILE_SIZE);
        }

        if (self::TYPE_CERTIFICATE === $type && false === @\openssl_x509_read($content)) {
            throw CertificateValidationException::invalidCertificate();
        }

        if (self::TYPE_PRIVATE_KEY === $type) {
            $passphrase ??= $this->getPassphrase($salesChannelId);

            if (false === @\openssl_pkey_get_private($content, $passphrase)) {
                throw CertificateValidationException::invalidPrivateKey();
            }
        }

        $this->privateFilesystem->write($this->getStoragePath($this->getScope($salesChannelId), $type), $content);
    }

    public function delete(string|null $salesChannelId): void
    {
        $scope = $this->getScope($salesChannelId);

        foreach (\array_keys(self::FILE_NAMES) as $type) {
            $path = $this->getStoragePath($scope, $type);

            if ($this->privateFilesystem->fileExists($path)) {
                $this->privateFilesystem->delete($path);
            }
        }
    }

    public function isConfigured(string|null $salesChannelId): bool
    {
        return null !== $this->resolve($salesChannelId);
    }

    /**
     * @return array{
     *     configured: bool,
     *     source: string|null,
     *     ownFiles: array{certificate: bool, privateKey: bool},
     *     legacyFilesPresent: bool,
     *     subject: string|null,
     *     validTo: string|null,
     *     expired: bool|null,
     *     privateKeyMatches: bool|null
     * }
     */
    public function getStatus(string|null $salesChannelId): array
    {
        $scope    = $this->getScope($salesChannelId);
        $resolved = $this->resolve($salesChannelId);

        $status = [
            'configured'         => false,
            'source'             => $resolved['source'] ?? null,
            'ownFiles'           => [
                'certificate' => $this->privateFilesystem->fileExists($this->getStoragePath($scope, self::TYPE_CERTIFICATE)),
                'privateKey'  => $this->privateFilesystem->fileExists($this->getStoragePath($scope, self::TYPE_PRIVATE_KEY)),
            ],
            'legacyFilesPresent' => null !== $this->readLegacyFiles(),
            'subject'            => null,
            'validTo'            => null,
            'expired'            => null,
            'privateKeyMatches'  => null,
        ];

        if (null === $resolved) {
            return $status;
        }

        $parsed = @\openssl_x509_parse($resolved[self::TYPE_CERTIFICATE]);

        if (\is_array($parsed)) {
            $validTo           = (int) ($parsed['validTo_time_t'] ?? 0);
            $status['subject'] = isset($parsed['subject']['CN']) ? (string) $parsed['subject']['CN'] : null;
            $status['validTo'] = $validTo > 0 ? (new \DateTimeImmutable('@' . $validTo))->format(\DATE_ATOM) : null;
            $status['expired'] = $validTo > 0 && $validTo < \time();
        }

        $status['privateKeyMatches'] = @\openssl_x509_check_private_key(
            $resolved[self::TYPE_CERTIFICATE],
            [ $resolved[self::TYPE_PRIVATE_KEY], $this->getPassphrase($salesChannelId) ],
        );

        $status['configured'] = \is_array($parsed)
            && false === $status['expired']
            && true === $status['privateKeyMatches'];

        return $status;
    }

    /**
     * Returns local file paths for the HTTP client. Call cleanup() on the result when done.
     */
    public function createLocalFiles(string|null $salesChannelId): LocalCertificateFiles|null
    {
        $resolved = $this->resolve($salesChannelId);

        if (null === $resolved) {
            return null;
        }

        $passphrase = $this->getPassphrase($salesChannelId);

        if (self::SOURCE_LEGACY === $resolved['source']) {
            return new LocalCertificateFiles(
                $this->getLegacyPath(self::TYPE_CERTIFICATE),
                $this->getLegacyPath(self::TYPE_PRIVATE_KEY),
                $passphrase,
                false,
            );
        }

        $certificatePath = $this->writeTemporaryFile($resolved[self::TYPE_CERTIFICATE]);
        $privateKeyPath  = $this->writeTemporaryFile($resolved[self::TYPE_PRIVATE_KEY]);

        return new LocalCertificateFiles($certificatePath, $privateKeyPath, $passphrase, true);
    }

    /**
     * @return array{source: string, certificate: string, privateKey: string}|null
     */
    private function resolve(string|null $salesChannelId): array|null
    {
        $scopes = [];

        if (null !== $salesChannelId && '' !== $salesChannelId) {
            $scopes[self::SOURCE_SALES_CHANNEL] = $this->getScope($salesChannelId);
        }

        $scopes[self::SOURCE_DEFAULT] = self::DEFAULT_SCOPE;

        foreach ($scopes as $source => $scope) {
            $files = $this->readStoredFiles($scope);

            if (null !== $files) {
                return [ 'source' => $source, ...$files ];
            }
        }

        $legacy = $this->readLegacyFiles();

        if (null !== $legacy) {
            return [ 'source' => self::SOURCE_LEGACY, ...$legacy ];
        }

        return null;
    }

    /**
     * @return array{certificate: string, privateKey: string}|null
     */
    private function readStoredFiles(string $scope): array|null
    {
        $files = [];

        foreach (\array_keys(self::FILE_NAMES) as $type) {
            $path = $this->getStoragePath($scope, $type);

            try {
                if (!$this->privateFilesystem->fileExists($path)) {
                    return null;
                }

                $files[$type] = $this->privateFilesystem->read($path);
            } catch (\Throwable $exception) {
                $this->logger->error('Could not read Apple Pay certificate file.', [
                    'path'    => $path,
                    'message' => $exception->getMessage(),
                ]);

                return null;
            }
        }

        return $files;
    }

    /**
     * @return array{certificate: string, privateKey: string}|null
     */
    private function readLegacyFiles(): array|null
    {
        $files = [];

        foreach (\array_keys(self::FILE_NAMES) as $type) {
            $path = $this->getLegacyPath($type);

            if (!\is_file($path) || !\is_readable($path)) {
                return null;
            }

            $files[$type] = (string) \file_get_contents($path);
        }

        return $files;
    }

    private function writeTemporaryFile(string $content): string
    {
        $path = \tempnam(\sys_get_temp_dir(), 'payone-apl-');

        if (false === $path) {
            throw new \RuntimeException('Could not create a temporary file for the Apple Pay certificate.');
        }

        \chmod($path, 0600);
        \file_put_contents($path, $content);

        return $path;
    }

    private function getPassphrase(string|null $salesChannelId): string
    {
        return $this->configReader->read((string) $salesChannelId)->getString('applePayCertPassphrase');
    }

    private function getScope(string|null $salesChannelId): string
    {
        if (null === $salesChannelId || '' === $salesChannelId) {
            return self::DEFAULT_SCOPE;
        }

        if (!Uuid::isValid($salesChannelId)) {
            throw new \InvalidArgumentException(\sprintf('Invalid sales channel id "%s".', $salesChannelId));
        }

        return $salesChannelId;
    }

    private function getStoragePath(string $scope, string $type): string
    {
        return \sprintf('%s/%s/%s', self::STORAGE_FOLDER, $scope, self::FILE_NAMES[$type]);
    }

    private function getLegacyPath(string $type): string
    {
        return \rtrim($this->projectDir, '/\\') . self::LEGACY_FOLDER . self::FILE_NAMES[$type];
    }
}
