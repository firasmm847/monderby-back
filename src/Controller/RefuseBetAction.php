<?php
// src/Controller/RefuseBetAction.php
namespace App\Controller;

use App\Entity\User;
use App\Entity\Bet;
use App\Entity\BetParticipant;
use App\Services\NotificationManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class RefuseBetAction
{
    private $em;
    private $user;
    private $notificationManager;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage, NotificationManager $notificationManager)
    {
        $this->em = $em;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->notificationManager = $notificationManager;
    }

    public function __invoke(Bet $data, Request $request)
    {
        try {
            // Vérifier que l'utilisateur est connecté
            if (!$this->user instanceof User) {
                throw new BadRequestHttpException('Utilisateur non authentifié');
            }

            // Vérifier si l'utilisateur a une participation
            $participantRepo = $this->em->getRepository(BetParticipant::class);
            $participant = $participantRepo->findOneBy([
                'bet' => $data,
                'user' => $this->user
            ]);

            if (!$participant) {
                throw new BadRequestHttpException('Vous n\'êtes pas invité à ce pari');
            }

            if ($participant->getStatus() === 'refused') {
                throw new BadRequestHttpException('Vous avez déjà refusé ce pari');
            }

            if ($participant->getStatus() === 'accepted') {
                throw new BadRequestHttpException('Vous avez déjà accepté ce pari, impossible de le refuser');
            }

            // Mettre à jour le statut
            $participant->setStatus('refused');

            $this->notificationManager->createBetRefusedNotification(
                $data->getUser(), // créateur
                $this->user,      // qui refuse
                $data             // le pari
            );

            $this->em->persist($participant);
            $this->em->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Pari refusé',
                'data' => [
                    'betId' => $data->getId(),
                    'participantId' => $participant->getId()
                ]
            ]);

        } catch (BadRequestHttpException $e) {
            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du refus du pari',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}