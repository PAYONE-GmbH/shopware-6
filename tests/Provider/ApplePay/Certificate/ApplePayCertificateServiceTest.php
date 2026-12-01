<?php

declare(strict_types=1);

namespace PayonePayment\Tests\Provider\ApplePay\Certificate;

use League\Flysystem\Filesystem;
use League\Flysystem\InMemory\InMemoryFilesystemAdapter;
use PayonePayment\Components\ConfigReader\ConfigReaderInterface;
use PayonePayment\Provider\ApplePay\Certificate\ApplePayCertificateService;
use PayonePayment\Provider\ApplePay\Certificate\CertificateValidationException;
use PayonePayment\Struct\Configuration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

#[CoversClass(ApplePayCertificateService::class)]
class ApplePayCertificateServiceTest extends TestCase
{
    private const SALES_CHANNEL_ID = '0196a0d1a0a7728b8d1f5f8e3f0c1a2b';

    private const PASSPHRASE = 'secret-passphrase';

    private string $projectDir;

    /**
     * @var array<string, string>
     */
    private array $passphrases = [];

    protected function setUp(): void
    {
        $this->projectDir  = \sys_get_temp_dir() . '/payone-apl-test-' . \bin2hex(\random_bytes(4));
        $this->passphrases = [];

        \mkdir($this->projectDir);
    }

    protected function tearDown(): void
    {
        $legacyFolder = $this->projectDir . ApplePayCertificateService::LEGACY_FOLDER;

        foreach ([ 'merchant_id.pem', 'merchant_id.key' ] as $file) {
            if (\is_file($legacyFolder . $file)) {
                \unlink($legacyFolder . $file);
            }
        }

        if (\is_dir($legacyFolder)) {
            \rmdir($legacyFolder);
            \rmdir(\dirname($legacyFolder));
        }

        \rmdir($this->projectDir);
    }

    public function testIsNotConfiguredWithoutFiles(): void
    {
        $service = $this->createService();
        $status  = $service->getStatus(null);

        static::assertFalse($service->isConfigured(null));
        static::assertFalse($status['configured']);
        static::assertNull($status['source']);
        static::assertFalse($status['ownFiles']['certificate']);
        static::assertFalse($status['ownFiles']['privateKey']);
        static::assertNull($service->createLocalFiles(null));
    }

    public function testUploadedFilesForAllSalesChannelsAreUsed(): void
    {
        [ $certificate, $privateKey ] = self::createCertificate('merchant.de.example', null);

        $service = $this->createService();
        $service->upload(ApplePayCertificateService::TYPE_CERTIFICATE, $certificate, null);
        $service->upload(ApplePayCertificateService::TYPE_PRIVATE_KEY, $privateKey, null);

        $status = $service->getStatus(self::SALES_CHANNEL_ID);

        static::assertTrue($status['configured']);
        static::assertSame(ApplePayCertificateService::SOURCE_DEFAULT, $status['source']);
        static::assertSame('merchant.de.example', $status['subject']);
        static::assertFalse($status['expired']);
        static::assertTrue($status['privateKeyMatches']);
        static::assertNotNull($status['validTo']);
        static::assertFalse($status['ownFiles']['certificate'], 'The sales channel has no own files.');
    }

    public function testSalesChannelFilesOverrideTheDefaultFiles(): void
    {
        [ $defaultCertificate, $defaultKey ] = self::createCertificate('default.example', null);
        [ $channelCertificate, $channelKey ] = self::createCertificate('channel.example', null);

        $service = $this->createService();
        $service->upload(ApplePayCertificateService::TYPE_CERTIFICATE, $defaultCertificate, null);
        $service->upload(ApplePayCertificateService::TYPE_PRIVATE_KEY, $defaultKey, null);
        $service->upload(ApplePayCertificateService::TYPE_CERTIFICATE, $channelCertificate, self::SALES_CHANNEL_ID);
        $service->upload(ApplePayCertificateService::TYPE_PRIVATE_KEY, $channelKey, self::SALES_CHANNEL_ID);

        $status = $service->getStatus(self::SALES_CHANNEL_ID);

        static::assertTrue($status['configured']);
        static::assertSame(ApplePayCertificateService::SOURCE_SALES_CHANNEL, $status['source']);
        static::assertSame('channel.example', $status['subject']);
        static::assertSame('default.example', $service->getStatus(null)['subject']);
    }

    public function testIncompleteSalesChannelFilesFallBackToTheDefaultFiles(): void
    {
        [ $defaultCertificate, $defaultKey ] = self::createCertificate('default.example', null);
        [ $channelCertificate ]              = self::createCertificate('channel.example', null);

        $service = $this->createService();
        $service->upload(ApplePayCertificateService::TYPE_CERTIFICATE, $defaultCertificate, null);
        $service->upload(ApplePayCertificateService::TYPE_PRIVATE_KEY, $defaultKey, null);
        $service->upload(ApplePayCertificateService::TYPE_CERTIFICATE, $channelCertificate, self::SALES_CHANNEL_ID);

        $status = $service->getStatus(self::SALES_CHANNEL_ID);

        static::assertSame(ApplePayCertificateService::SOURCE_DEFAULT, $status['source']);
        static::assertTrue($status['ownFiles']['certificate']);
        static::assertFalse($status['ownFiles']['privateKey']);
    }

    public function testEncryptedPrivateKeyIsValidatedWithThePassphrase(): void
    {
        [ $certificate, $privateKey ] = self::createCertificate('merchant.example', self::PASSPHRASE);

        $this->passphrases[''] = self::PASSPHRASE;

        $service = $this->createService();
        $service->upload(ApplePayCertificateService::TYPE_CERTIFICATE, $certificate, null);
        $service->upload(ApplePayCertificateService::TYPE_PRIVATE_KEY, $privateKey, null);

        static::assertTrue($service->getStatus(null)['configured']);
    }

    public function testPassphraseFromTheUploadRequestIsPreferred(): void
    {
        [ , $privateKey ] = self::createCertificate('merchant.example', self::PASSPHRASE);

        $service = $this->createService();
        $service->upload(ApplePayCertificateService::TYPE_PRIVATE_KEY, $privateKey, null, self::PASSPHRASE);

        static::assertTrue($service->getStatus(null)['ownFiles']['privateKey']);
    }

    public function testPrivateKeyWithWrongPassphraseIsRejected(): void
    {
        [ , $privateKey ] = self::createCertificate('merchant.example', self::PASSPHRASE);

        $this->passphrases[''] = 'wrong';

        $this->expectExceptionObject(CertificateValidationException::invalidPrivateKey());

        $this->createService()->upload(ApplePayCertificateService::TYPE_PRIVATE_KEY, $privateKey, null);
    }

    public function testInvalidCertificateIsRejected(): void
    {
        try {
            $this->createService()->upload(ApplePayCertificateService::TYPE_CERTIFICATE, 'no certificate', null);
            static::fail('Expected exception was not thrown.');
        } catch (CertificateValidationException $exception) {
            static::assertSame(CertificateValidationException::INVALID_CERTIFICATE, $exception->getErrorCode());
        }
    }

    public function testEmptyFileAndUnknownTypeAreRejected(): void
    {
        $service = $this->createService();

        try {
            $service->upload(ApplePayCertificateService::TYPE_CERTIFICATE, '  ', null);
            static::fail('Expected exception was not thrown.');
        } catch (CertificateValidationException $exception) {
            static::assertSame(CertificateValidationException::EMPTY_FILE, $exception->getErrorCode());
        }

        try {
            $service->upload('somethingElse', 'content', null);
            static::fail('Expected exception was not thrown.');
        } catch (CertificateValidationException $exception) {
            static::assertSame(CertificateValidationException::INVALID_TYPE, $exception->getErrorCode());
        }
    }

    public function testKeyNotMatchingTheCertificateIsReported(): void
    {
        [ $certificate ]      = self::createCertificate('merchant.example', null);
        [ , $otherPrivateKey ] = self::createCertificate('other.example', null);

        $service = $this->createService();
        $service->upload(ApplePayCertificateService::TYPE_CERTIFICATE, $certificate, null);
        $service->upload(ApplePayCertificateService::TYPE_PRIVATE_KEY, $otherPrivateKey, null);

        $status = $service->getStatus(null);

        static::assertFalse($status['configured']);
        static::assertFalse($status['privateKeyMatches']);
        static::assertSame(ApplePayCertificateService::SOURCE_DEFAULT, $status['source']);
    }

    public function testLegacyFilesAreUsedAsFallback(): void
    {
        [ $certificate, $privateKey ] = self::createCertificate('legacy.example', null);

        $legacyFolder = $this->projectDir . ApplePayCertificateService::LEGACY_FOLDER;
        \mkdir($legacyFolder, 0777, true);
        \file_put_contents($legacyFolder . 'merchant_id.pem', $certificate);
        \file_put_contents($legacyFolder . 'merchant_id.key', $privateKey);

        $service = $this->createService();
        $status  = $service->getStatus(self::SALES_CHANNEL_ID);

        static::assertTrue($status['configured']);
        static::assertSame(ApplePayCertificateService::SOURCE_LEGACY, $status['source']);
        static::assertTrue($status['legacyFilesPresent']);

        $files = $service->createLocalFiles(self::SALES_CHANNEL_ID);

        static::assertNotNull($files);
        static::assertSame($legacyFolder . 'merchant_id.pem', $files->certificatePath);

        $files->cleanup();

        static::assertFileExists($legacyFolder . 'merchant_id.pem', 'Legacy files must never be deleted.');
    }

    public function testLocalCopiesOfUploadedFilesAreRemovedOnCleanup(): void
    {
        [ $certificate, $privateKey ] = self::createCertificate('merchant.example', null);

        $this->passphrases[self::SALES_CHANNEL_ID] = self::PASSPHRASE;

        $service = $this->createService();
        $service->upload(ApplePayCertificateService::TYPE_CERTIFICATE, $certificate, self::SALES_CHANNEL_ID);
        $service->upload(ApplePayCertificateService::TYPE_PRIVATE_KEY, $privateKey, self::SALES_CHANNEL_ID);

        $files = $service->createLocalFiles(self::SALES_CHANNEL_ID);

        static::assertNotNull($files);
        static::assertSame($certificate, \file_get_contents($files->certificatePath));
        static::assertSame($privateKey, \file_get_contents($files->privateKeyPath));
        static::assertSame(self::PASSPHRASE, $files->passphrase);

        $files->cleanup();

        static::assertFileDoesNotExist($files->certificatePath);
        static::assertFileDoesNotExist($files->privateKeyPath);
    }

    public function testDeleteRemovesOnlyTheFilesOfTheGivenScope(): void
    {
        [ $certificate, $privateKey ] = self::createCertificate('merchant.example', null);

        $service = $this->createService();

        foreach ([ null, self::SALES_CHANNEL_ID ] as $salesChannelId) {
            $service->upload(ApplePayCertificateService::TYPE_CERTIFICATE, $certificate, $salesChannelId);
            $service->upload(ApplePayCertificateService::TYPE_PRIVATE_KEY, $privateKey, $salesChannelId);
        }

        $service->delete(self::SALES_CHANNEL_ID);

        $status = $service->getStatus(self::SALES_CHANNEL_ID);

        static::assertFalse($status['ownFiles']['certificate']);
        static::assertFalse($status['ownFiles']['privateKey']);
        static::assertSame(ApplePayCertificateService::SOURCE_DEFAULT, $status['source']);
        static::assertTrue($service->isConfigured(null));
    }

    private function createService(): ApplePayCertificateService
    {
        $configReader = $this->createMock(ConfigReaderInterface::class);
        $configReader
            ->method('read')
            ->willReturnCallback(fn (string $salesChannelId = '') => new Configuration([
                'applePayCertPassphrase' => $this->passphrases[$salesChannelId] ?? '',
            ]))
        ;

        return new ApplePayCertificateService(
            $this->filesystem ??= new Filesystem(new InMemoryFilesystemAdapter()),
            $configReader,
            new NullLogger(),
            $this->projectDir,
        );
    }

    private Filesystem|null $filesystem = null;

    /**
     * @return array{string, string}
     */
    private static function createCertificate(string $commonName, string|null $passphrase): array
    {
        $key = \openssl_pkey_new([ 'private_key_bits' => 2048, 'private_key_type' => \OPENSSL_KEYTYPE_RSA ]);
        static::assertNotFalse($key);

        $csr = \openssl_csr_new([ 'commonName' => $commonName ], $key);
        static::assertNotFalse($csr);

        $certificate = \openssl_csr_sign($csr, null, $key, 30);
        static::assertNotFalse($certificate);

        \openssl_x509_export($certificate, $certificatePem);
        \openssl_pkey_export($key, $privateKeyPem, $passphrase);

        return [ $certificatePem, $privateKeyPem ];
    }
}
