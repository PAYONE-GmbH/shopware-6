<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\Administration\Controller;

use PayonePayment\Provider\ApplePay\Certificate\ApplePayCertificateService;
use PayonePayment\Provider\ApplePay\Certificate\CertificateValidationException;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(
    defaults: [
        '_routeScope' => [ 'api' ],
        '_acl'        => [ 'payone:configuration' ],
    ],
)]
class CertificateController extends AbstractController
{
    public function __construct(
        private readonly ApplePayCertificateService $certificateService,
    ) {
    }

    #[Route(
        path: '/api/_action/payone_payment/apple-pay/certificate',
        name: 'api.action.payone_payment.apple_pay.certificate.status',
        methods: [ 'GET' ],
    )]
    public function status(Request $request): JsonResponse
    {
        $salesChannelId = $this->getSalesChannelId($request);

        if (false === $salesChannelId) {
            return $this->createError('invalid-sales-channel', Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse($this->certificateService->getStatus($salesChannelId));
    }

    #[Route(
        path: '/api/_action/payone_payment/apple-pay/certificate',
        name: 'api.action.payone_payment.apple_pay.certificate.upload',
        methods: [ 'POST' ],
    )]
    public function upload(Request $request): JsonResponse
    {
        $salesChannelId = $this->getSalesChannelId($request);

        if (false === $salesChannelId) {
            return $this->createError('invalid-sales-channel', Response::HTTP_BAD_REQUEST);
        }

        $file = $request->files->get('file');

        if (!$file instanceof UploadedFile || !$file->isValid()) {
            return $this->createError(CertificateValidationException::EMPTY_FILE, Response::HTTP_BAD_REQUEST);
        }

        if ($file->getSize() > ApplePayCertificateService::MAX_FILE_SIZE) {
            return $this->createError(CertificateValidationException::FILE_TOO_LARGE, Response::HTTP_BAD_REQUEST);
        }

        $passphrase = $request->request->get('passphrase');

        try {
            $this->certificateService->upload(
                (string) $request->request->get('type', ''),
                (string) \file_get_contents($file->getPathname()),
                $salesChannelId,
                \is_string($passphrase) ? $passphrase : null,
            );
        } catch (CertificateValidationException $exception) {
            return $this->createError($exception->getErrorCode(), Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse($this->certificateService->getStatus($salesChannelId));
    }

    #[Route(
        path: '/api/_action/payone_payment/apple-pay/certificate',
        name: 'api.action.payone_payment.apple_pay.certificate.delete',
        methods: [ 'DELETE' ],
    )]
    public function delete(Request $request): JsonResponse
    {
        $salesChannelId = $this->getSalesChannelId($request);

        if (false === $salesChannelId) {
            return $this->createError('invalid-sales-channel', Response::HTTP_BAD_REQUEST);
        }

        $this->certificateService->delete($salesChannelId);

        return new JsonResponse($this->certificateService->getStatus($salesChannelId));
    }

    /**
     * @return string|false|null null = all sales channels, false = invalid id
     */
    private function getSalesChannelId(Request $request): string|false|null
    {
        $salesChannelId = $request->get('salesChannelId');

        if (null === $salesChannelId || '' === $salesChannelId || 'null' === $salesChannelId) {
            return null;
        }

        if (!\is_string($salesChannelId) || !Uuid::isValid($salesChannelId)) {
            return false;
        }

        return $salesChannelId;
    }

    private function createError(string $code, int $status): JsonResponse
    {
        return new JsonResponse([ 'success' => false, 'error' => $code ], $status);
    }
}
