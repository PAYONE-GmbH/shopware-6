<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\Certificate;

class CertificateValidationException extends \RuntimeException
{
    final public const INVALID_TYPE = 'invalid-type';

    final public const EMPTY_FILE = 'empty-file';

    final public const FILE_TOO_LARGE = 'file-too-large';

    final public const INVALID_CERTIFICATE = 'invalid-certificate';

    final public const INVALID_PRIVATE_KEY = 'invalid-private-key';

    public function __construct(
        private readonly string $errorCode,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function invalidType(string $type): self
    {
        return new self(self::INVALID_TYPE, \sprintf('Unknown Apple Pay certificate file type "%s".', $type));
    }

    public static function emptyFile(): self
    {
        return new self(self::EMPTY_FILE, 'The uploaded file is empty.');
    }

    public static function fileTooLarge(int $maxBytes): self
    {
        return new self(self::FILE_TOO_LARGE, \sprintf('The uploaded file is larger than %d bytes.', $maxBytes));
    }

    public static function invalidCertificate(): self
    {
        return new self(self::INVALID_CERTIFICATE, 'The uploaded file is not a valid PEM certificate.');
    }

    public static function invalidPrivateKey(): self
    {
        return new self(
            self::INVALID_PRIVATE_KEY,
            'The uploaded file is not a valid private key or the passphrase does not match.',
        );
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
