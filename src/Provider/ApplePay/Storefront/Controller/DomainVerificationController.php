<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\Storefront\Controller;

use PayonePayment\Components\ConfigReader\ConfigReaderInterface;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Serves the Apple Pay domain verification file. The merchant pastes the content of the file
 * downloaded from the Apple Developer portal into the plugin settings (per sales channel or for
 * all sales channels), and Apple fetches it from this URL to verify the shop domain.
 *
 * A physical file at the same path in the public folder is still served by the web server first.
 */
#[Route(defaults: [ '_routeScope' => [ 'storefront' ] ])]
class DomainVerificationController
{
    final public const CONFIG_KEY = 'applePayDomainAssociation';

    final public const PATH = '/.well-known/apple-developer-merchantid-domain-association';

    private const MAX_LENGTH = 65536;

    public function __construct(
        private readonly ConfigReaderInterface $configReader,
    ) {
    }

    #[Route(
        path: self::PATH,
        name: 'frontend.payone.apple-pay.domain-association',
        options: [ 'seo' => false ],
        defaults: [ '_httpCache' => false ],
        methods: [ 'GET' ],
    )]
    public function domainAssociation(SalesChannelContext $salesChannelContext): Response
    {
        $content = self::normalize(
            $this->configReader->read($salesChannelContext->getSalesChannelId())->get(self::CONFIG_KEY),
        );

        if (null === $content) {
            return new Response('', Response::HTTP_NOT_FOUND, [ 'Content-Type' => 'text/plain; charset=utf-8' ]);
        }

        return new Response($content, Response::HTTP_OK, [
            'Content-Type'           => 'text/plain; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'no-store',
        ]);
    }

    /**
     * Returns the trimmed file content, or null if nothing usable is configured.
     */
    public static function normalize(mixed $value): string|null
    {
        if (!\is_string($value)) {
            return null;
        }

        $value = \trim($value);

        if ('' === $value || \strlen($value) > self::MAX_LENGTH || 1 === \preg_match('/[^\x20-\x7E\r\n\t]/', $value)) {
            return null;
        }

        return $value;
    }
}
