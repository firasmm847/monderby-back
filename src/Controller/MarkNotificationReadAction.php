<?php
// src/Controller/MarkNotificationReadAction.php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Notification;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class MarkNotificationReadAction
{
    private $em;
    private $user;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage)
    {
        $this->em = $em;
        $this->user = $tokenStorage->getToken()->getUser();
    }

    public function __invoke(Notification $data)
    {
        try {
            if (!$this->user instanceof User) {
                throw new BadRequestHttpException('Utilisateur non authentifié');
            }

            // Vérifier que la notification appartient à l'utilisateur
            if ($data->getRecipient()->getId() !== $this->user->getId()) {
                throw new BadRequestHttpException('Cette notification ne vous appartient pas');
            }

            $data->setIsRead(true);
            $this->em->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Notification marquée comme lue'
            ]);

        } catch (BadRequestHttpException $e) {
            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}