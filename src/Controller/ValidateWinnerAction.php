<?php
// src/Controller/ValidateWinnerAction.php
namespace App\Controller;

use App\Entity\User;
use App\Entity\Bet;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class ValidateWinnerAction
{
    private $em;
    private $user;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage)
    {
        $this->em = $em;
        $this->user = $tokenStorage->getToken()->getUser();
    }

    public function __invoke(Bet $data, Request $request)
    {
        try {
            // Vérifier que l'utilisateur est connecté
            if (!$this->user instanceof User) {
                throw new BadRequestHttpException('Utilisateur non authentifié');
            }

            // Vérifier que l'utilisateur est le créateur
            if ($data->getUser()->getId() !== $this->user->getId()) {
                throw new BadRequestHttpException('Seul le créateur peut valider le gagnant');
            }

            // Vérifier que le pari est en attente de validation
            if ($data->getStatus() === 'finished') {
                throw new BadRequestHttpException('Ce pari a déjà été validé');
            }

            // Vérifier que la deadline est dépassée
            if (!$data->isExpired()) {
                throw new BadRequestHttpException('La deadline n\'est pas encore atteinte');
            }

            // Récupérer l'ID du gagnant
            $winnerId = $request->query->get('winnerId');
            
            if (empty($winnerId)) {
                throw new BadRequestHttpException('L\'ID du gagnant est requis');
            }

            // Vérifier que le gagnant existe
            $winner = $this->em->getRepository(User::class)->find($winnerId);
            
            if (!$winner) {
                throw new BadRequestHttpException('Utilisateur gagnant introuvable');
            }

            // Vérifier que le gagnant est soit le créateur, soit un participant
            $isCreator = $data->getUser()->getId() === $winnerId;
            $isParticipant = false;
            
            foreach ($data->getAcceptedParticipants() as $participant) {
                if ($participant->getUser()->getId() === $winnerId) {
                    $isParticipant = true;
                    break;
                }
            }

            if (!$isCreator && !$isParticipant) {
                throw new BadRequestHttpException('Le gagnant doit être le créateur ou un participant du pari');
            }

            // Calculer la cagnotte totale
            $totalPot = $data->calculateTotalPot();

            // Créditer le gagnant
            $winner->setTokens($winner->getTokens() + $totalPot);

            // Mettre à jour le pari
            $data->setWinner($winnerId);
            $data->setStatus('finished');
            $data->setIsValidated(true);
            $data->setValidatedAt(new \DateTime());

            // Sauvegarder
            $this->em->persist($winner);
            $this->em->persist($data);
            $this->em->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Gagnant validé avec succès',
                'data' => [
                    'betId' => $data->getId(),
                    'winnerId' => $winnerId,
                    'winnerName' => $winner->getName(),
                    'totalPot' => $totalPot,
                    'winnerNewBalance' => $winner->getTokens()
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
                'message' => 'Erreur lors de la validation du gagnant',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}