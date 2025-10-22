<?php

namespace App\Services;

use Doctrine\ORM\EntityManagerInterface;

class UserService
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->em = $entityManager;
    }

    public function saveFile($user, $file)
    {
        if (isset($file)) {
            $user->setImageFile($file);
            $user->setUpdatedAt(new \DateTime('now'));
            $this->em->persist($user);
            $this->em->flush();

            return $user;
        }

        return false;
    }
}
