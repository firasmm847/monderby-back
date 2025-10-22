<?php
// src/Controller/CountUnreadNotificationsAction.php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Notification;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class CountUnreadNotificationsAction
{
    private $em;
    private $user;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage)
    {
        $this->em = $em;
        $this->user = $tokenStorage->getToken()->getUser();
    }

    public function __invoke()
    {
        try {
            if (!$this->user instanceof User) {
                throw new BadRequestHttpException('Utilisateur non authentifié');
            }

            $notificationRepo = $this->em->getRepository(Notification::class);
            $count = $notificationRepo->countUnread($this->user);

            return new JsonResponse([
                'success' => true,
                'count' => $count
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du comptage',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}