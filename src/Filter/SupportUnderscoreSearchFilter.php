<?php

namespace App\Filter;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\SearchFilter;
use Doctrine\ORM\QueryBuilder;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;

final class SupportUnderscoreSearchFilter extends SearchFilter
{
    /**
     * {@inheritdoc}
     */
    protected function filterProperty(string $property, $value, QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, string $operationName = null)
    {
        $property = str_replace('_', '.', $property);
        parent::filterProperty($property, $value, $queryBuilder, $queryNameGenerator, $resourceClass, $operationName = null);
    }
}
