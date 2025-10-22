<?php
// src/Controller/GetNotificationsAction.php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Notification;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class GetNotificationsAction
{
    private $em;
    private $user;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage)
    {
        $this->em = $em;
        $this->user = $tokenStorage->getToken()->getUser();
    }

    public function __invoke(Request $request)
    {
        try {
            if (!$this->user instanceof User) {
                throw new BadRequestHttpException('Utilisateur non authentifié');
            }

            $unreadOnly = $request->query->get('unreadOnly', false);
            
            $notificationRepo = $this->em->getRepository(Notification::class);
            $notifications = $notificationRepo->findByUser($this->user, $unreadOnly);

            $data = array_map(function($notif) {
                return $this->formatNotification($notif);
            }, $notifications);

            return new JsonResponse([
                'success' => true,
                'data' => $data,
                'total' => count($data)
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la récupération des notifications',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function formatNotification(Notification $notif): array
    {
        $data = [
            'id' => $notif->getId(),
            'type' => $notif->getType(),
            'title' => $notif->getTitle(),
            'message' => $notif->getMessage(),
            'icon' => $notif->getIcon(),
            'isRead' => $notif->getIsRead(),
            'createdAt' => $notif->getCreatedAt()->format('Y-m-d H:i:s'),
            'readAt' => $notif->getReadAt() ? $notif->getReadAt()->format('Y-m-d H:i:s') : null,
            'metadata' => $notif->getMetadata()
        ];

        if ($notif->getSender()) {
            $data['sender'] = [
                'id' => $notif->getSender()->getId(),
                'name' => $notif->getSender()->getFullName(),
                'avatar' => $notif->getSender()->getImageUrl()
            ];
        }

        if ($notif->getBet()) {
            $data['bet'] = [
                'id' => $notif->getBet()->getId(),
                'type' => $notif->getBet()->getType()
            ];
        }

        return $data;
    }
}