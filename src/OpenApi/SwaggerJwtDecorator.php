<?php /*
use ApiPlatform\Core\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\Core\OpenApi\OpenApi;
use ApiPlatform\Core\OpenApi\Model\SecurityScheme;
use ApiPlatform\Core\OpenApi\Model\Components;

final class SwaggerJwtDecorator implements OpenApiFactoryInterface
{
    private $decorated;

    public function __construct(OpenApiFactoryInterface $decorated)
    {
        $this->decorated = $decorated;
    }

    public function __invoke(array $context = []): OpenApi
    {
        $openApi = $this->decorated->__invoke($context);

        $securityScheme = new SecurityScheme(
            'http',      // type
            'bearer',    // scheme
            null,        // bearerFormat (non supporté ici)
            null,
            null,
            null
            // PAS de 7e argument ici
        );

        $components = $openApi->getComponents()->withSecuritySchemes([
            'bearerAuth' => $securityScheme
        ]);

        $openApi = $openApi->withComponents($components)
                           ->withSecurity([['bearerAuth' => []]]);

        return $openApi;
    }
}
*/