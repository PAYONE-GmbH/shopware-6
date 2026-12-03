<?php

declare(strict_types=1);

namespace PayonePayment\Provider\ApplePay\DependencyInjection\Compiler;

use PayonePayment\DependencyInjection\Compiler\MergeRequestParameterEnricherCompilerPassInterface;
use PayonePayment\DependencyInjection\Compiler\MergeRequestParameterEnricherCompilerPassTrait;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class MergeRequestParameterEnricherCompilerPass implements
    CompilerPassInterface,
    MergeRequestParameterEnricherCompilerPassInterface
{
    use MergeRequestParameterEnricherCompilerPassTrait;

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        $this->merge($container,
            'payone.request_enricher_chain.pay.apple_pay.standard',
            'payone.request_enricher.pay.apple_pay.standard',
        );

        $this->merge($container,
            'payone.request_enricher_chain.session.apple_pay.init',
            'payone.request_enricher.session.apple_pay.init',
            generalTag: 'payone.request_enricher.system.general',
        );
    }
}
