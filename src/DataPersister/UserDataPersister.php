<?php

namespace App\DataPersister;

use ApiPlatform\Core\DataPersister\ContextAwareDataPersisterInterface;
use ApiPlatform\Core\DataPersister\ResumableDataPersisterInterface;
use App\Entity\User;

final class UserDataPersister implements ContextAwareDataPersisterInterface, ResumableDataPersisterInterface
{
    /**
     * {@inheritdoc}
     */
    public function supports($data, array $context = []): bool
    {
        return $data instanceof User; // Add your custom conditions here
    }

    /**
     * {@inheritdoc}
     */
    public function resumable(array $context = []): bool
    {
        return false; // Set it to true if you want to call the other data persisters
    }

    /**
     * {@inheritdoc}
     */
    public function persist($data, array $context = []): User
    {
        // Call your persistence layer to save $data

        return $data;
    }

    /**
     * {@inheritdoc}
     */
    public function remove($data, array $context = []): void
    {
        // Call your persistence layer to delete $data
    }
}
