<?php

namespace App\Swagger;

use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class DocumentationNormalizer.
 */
final class DocumentationNormalizer implements NormalizerInterface
{
    /**
     * @var NormalizerInterface
     */
    private $normalizerDeferred;

    public function __construct(NormalizerInterface $normalizerDeferred)
    {
        $this->normalizerDeferred = $normalizerDeferred;
    }

    /**
     * {@inheritdoc}
     */
    public function normalize($object, $format = null, array $context = [])
    {
        $allowedFormat = ['application/ld+json', 'application/json', 'text/html'];

        $TokenDocumentation = [
            'definitions' => [
                'Refresh' => [
                    'properties' => [
                        'refresh_token' => [
                            'type' => 'string',
                        ],
                    ],
                ],
                'Token' => [
                    'type' => 'object',
                    'description' => 'test text',
                    'properties' => [
                        'token' => [
                            'type' => 'string',
                            'readOnly' => true,
                        ],
                        'refresh_token' => [
                            'type' => 'string',
                        ],
                        'id' => [
                            'type' => 'string',
                            'readOnly' => true,
                        ],
                        'image' => [
                            'type' => 'string',
                        ],
                        'email' => [
                            'type' => 'string',
                        ],
                        'gender' => [
                            'type' => 'string',
                        ],
                        'givenName' => [
                            'type' => 'string',
                        ],
                        'familyName' => [
                            'type' => 'string',
                        ],
                        'birthDate' => [
                            'type' => 'string',
                            'format' => 'date-time',
                        ],
                        'jobTitle' => [
                            'type' => 'string',
                        ],
                        'description' => [
                            'type' => 'string',
                        ],
                        'telephone' => [
                            'type' => 'string',
                        ],
                        'isActive' => [
                            'type' => 'string',
                        ],
                        'roles' => [
                            'type' => 'string',
                        ],
                    ],
                ],
            ],
        ];

        // $TokenDocumentation['paths']['/api/pub/register']['post']['tags']                       = ['Connexion'];
        // $TokenDocumentation['paths']['/api/pub/login']['post']['tags']                          = ['Connexion'];
        // $TokenDocumentation['paths']['/api/pub/forgot-password-request']['post']['tags']        = ['Connexion'];
        // $TokenDocumentation['paths']['/api/pub/renew-user-confirmation']['post']['tags']        = ['Connexion'];
        // $TokenDocumentation['paths']['/api/pub/reset-password-confirmation']['post']['tags']    = ['Connexion'];

        $officialDocumentation = $this->normalizerDeferred->normalize($object, $format, $context);

        return array_merge_recursive($officialDocumentation, $TokenDocumentation);
    }

    /**
     * {@inheritdoc}
     */
    public function supportsNormalization($data, $format = null)
    {
        return $this->normalizerDeferred->supportsNormalization($data, $format);
    }
}
