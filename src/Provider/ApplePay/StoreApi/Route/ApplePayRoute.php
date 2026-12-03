<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\StoreApi\Route;

use GuzzleHttp\Client;
use PayonePayment\Components\ConfigReader\ConfigReaderInterface;
use PayonePayment\Payone\Client\Exception\PayoneRequestException;
use PayonePayment\Provider\ApplePay\Certificate\ApplePayCertificateService;
use PayonePayment\Provider\ApplePay\MassEnablement\ApplePaySessionService;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Plugin\Exception\DecorationPatternException;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: [ '_routeScope' => [ 'store-api' ] ])]
class ApplePayRoute extends AbstractApplePayRoute
{
    /**
     * @deprecated tag:v8.0.0 - Use ApplePayCertificateService::LEGACY_FOLDER instead.
     */
    final public const CERT_FOLDER = ApplePayCertificateService::LEGACY_FOLDER;

    private const DEFAULT_VALIDATION_URL = 'https://apple-pay-gateway.apple.com/paymentservices/paymentSession';

    public function __construct(
        private readonly Client $httpClient,
        private readonly LoggerInterface $logger,
        private readonly ConfigReaderInterface $configReader,
        private readonly ApplePayCertificateService $certificateService,
        private readonly ApplePaySessionService $sessionService,
    ) {
    }

    #[\Override]
    public function getDecorated(): AbstractApplePayRoute
    {
        throw new DecorationPatternException(self::class);
    }

    #[\Override]
    #[Route(
        path: '/store-api/payone/apple-pay/validate-merchant',
        name: 'store-api.payone.apple-pay.validate-merchant',
        defaults: [ '_contextTokenRequired' => true ],
        methods: [ 'POST' ],
    )]
    public function validateMerchant(Request $request, SalesChannelContext $salesChannelContext): Response
    {
        $salesChannelId = $salesChannelContext->getSalesChannelId();

        if ($this->sessionService->isEnabled($salesChannelId)) {
            return $this->createSessionViaPayone($request, $salesChannelContext);
        }

        $validationUrl = (string) $request->get('validationUrl', self::DEFAULT_VALIDATION_URL);

        if (!self::isAppleValidationUrl($validationUrl)) {
            $this->logger->error('ApplePay merchant validation rejected: invalid validation URL.', [
                'url' => $validationUrl,
            ]);

            return new JsonResponse([ 'error' => 'invalid-validation-url' ], Response::HTTP_BAD_REQUEST);
        }

        $certificateFiles = $this->certificateService->createLocalFiles($salesChannelId);

        if (null === $certificateFiles) {
            $this->logger->error('ApplePay merchant validation failed: no certificate configured.', [
                'salesChannelId' => $salesChannelId,
            ]);

            return new JsonResponse([ 'error' => 'certificate-missing' ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $configuration = $this->configReader->read($salesChannelId);

        $body = [
            'merchantIdentifier' => $configuration->get('applePayMerchantName'),
            'displayName'        => $configuration->get('applePayDisplayName'),
            'initiative'         => 'web',
            'initiativeContext'  => $request->getHost(),
        ];

        try {
            $response = $this->httpClient->request('POST', $validationUrl, [
                'json'        => $body,
                'cert'        => '' === $certificateFiles->passphrase
                    ? $certificateFiles->certificatePath
                    : [ $certificateFiles->certificatePath, $certificateFiles->passphrase ],
                'ssl_key'     => '' === $certificateFiles->passphrase
                    ? $certificateFiles->privateKeyPath
                    : [ $certificateFiles->privateKeyPath, $certificateFiles->passphrase ],
                'http_errors' => false,
                'timeout'     => 10,
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('ApplePay merchant validation failed.', [
                'body'    => $body,
                'message' => $e->getMessage(),
                'url'     => $validationUrl,
            ]);

            return new JsonResponse([ 'error' => 'validation-failed' ], Response::HTTP_BAD_GATEWAY);
        } finally {
            $certificateFiles->cleanup();
        }

        $statusCode = $response->getStatusCode();
        $content    = $response->getBody()->getContents();

        if (Response::HTTP_OK !== $statusCode) {
            $this->logger->error('ApplePay merchant validation failed.', [
                'url'        => $validationUrl,
                'body'       => $body,
                'statusCode' => $statusCode,
                'response'   => $content,
            ]);

            return new JsonResponse([ 'error' => 'validation-failed' ], Response::HTTP_BAD_GATEWAY);
        }

        return new JsonResponse($content, Response::HTTP_OK, [], true);
    }

    /**
     * Apple Pay without own developer account: PAYONE creates the merchant session.
     */
    private function createSessionViaPayone(Request $request, SalesChannelContext $salesChannelContext): Response
    {
        try {
            $session = $this->sessionService->createMerchantSession($salesChannelContext, $request->getHost());
        } catch (\Throwable $e) {
            $this->logger->error('ApplePay merchant session could not be created via PAYONE.', [
                'domain'   => $request->getHost(),
                'message'  => $e->getMessage(),
                'response' => $e instanceof PayoneRequestException ? $e->getResponse() : null,
            ]);

            return new JsonResponse([ 'error' => 'validation-failed' ], Response::HTTP_BAD_GATEWAY);
        }

        return new JsonResponse($session, Response::HTTP_OK, [], true);
    }

    /**
     * Apple sends the validation URL to the browser. Only Apple Pay gateway hosts are accepted,
     * otherwise the merchant certificate could be presented to any server.
     */
    public static function isAppleValidationUrl(string $url): bool
    {
        $parts = \parse_url($url);

        if (!\is_array($parts) || 'https' !== ($parts['scheme'] ?? null) || !isset($parts['host'])) {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return false;
        }

        return 1 === \preg_match('/^(cn-)?apple-pay-gateway(-[a-z0-9-]+)?\.apple\.com$/', \strtolower($parts['host']));
    }
}
