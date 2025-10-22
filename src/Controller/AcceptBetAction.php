<?php
// src/Controller/AcceptBetAction.php
namespace App\Controller;

use App\Entity\User;
use App\Entity\Bet;
use App\Entity\BetParticipant;
use App\Services\NotificationManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class AcceptBetAction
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

            // Récupérer le choix depuis la query
            $choice = $request->query->get('choice');

            // Vérifier que le pari existe et est ouvert
            if ($data->getStatus() !== 'open') {
                throw new BadRequestHttpException('Ce pari n\'est plus ouvert');
            }

            // Vérifier que le pari n'est pas expiré
            if ($data->isExpired()) {
                throw new BadRequestHttpException('Ce pari est expiré');
            }

            // Vérifier que l'utilisateur n'est pas le créateur
            if ($data->getUser()->getId() === $this->user->getId()) {
                throw new BadRequestHttpException('Vous ne pouvez pas accepter votre propre pari');
            }

            // Vérifier si l'utilisateur a déjà une participation
            $participantRepo = $this->em->getRepository(BetParticipant::class);
            $existingParticipant = $participantRepo->findOneBy([
                'bet' => $data,
                'user' => $this->user
            ]);

            if ($existingParticipant) {
                if ($existingParticipant->getStatus() === 'accepted') {
                    throw new BadRequestHttpException('Vous avez déjà accepté ce pari');
                }
                // Mettre à jour le participant existant
                $participant = $existingParticipant;
            } else {
                throw new BadRequestHttpException('Vous n\'êtes pas invité à ce pari');
            }

            // Vérifier que l'utilisateur a assez de tokens
            if ($this->user->getTokens() < $data->getEntryFee()) {
                throw new BadRequestHttpException('Vous n\'avez pas assez de tokens');
            }

            // Pour les paris sur match, le choix est obligatoire
            if ($data->getType() === 'match' && empty($choice)) {
                throw new BadRequestHttpException('Le choix est obligatoire pour les paris sur match');
            }

            // Débiter les tokens
            $this->user->setTokens($this->user->getTokens() - $data->getEntryFee());

            // Mettre à jour le participant
            $participant->setStatus('accepted');
            $participant->setChoice($choice);
            $participant->setHasPaid(true);
            $participant->setAcceptedAt(new \DateTime());

            // Mettre à jour la cagnotte
            $data->calculateTotalPot();

            $this->notificationManager->createBetAcceptedNotification(
                $data->getUser(), // créateur
                $this->user,      // qui accepte
                $data             // le pari
            );

            // Sauvegarder
            $this->em->persist($participant);
            $this->em->persist($this->user);
            $this->em->persist($data);
            $this->em->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Pari accepté avec succès',
                'data' => [
                    'betId' => $data->getId(),
                    'participantId' => $participant->getId(),
                    'choice' => $participant->getChoice(),
                    'remainingTokens' => $this->user->getTokens(),
                    'totalPot' => $data->getTotalPot()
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
                'message' => 'Erreur lors de l\'acceptation du pari',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}