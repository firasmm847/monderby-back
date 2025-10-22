<?php
// src/Controller/CreateBetAction.php
namespace App\Controller;

use App\Entity\User;
use App\Entity\Bet;
use App\Entity\BetParticipant;
use App\Entity\Match;
use App\Services\NotificationManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class CreateBetAction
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

    public function __invoke(Request $request)
    {
        try {
            // Vérifier que l'utilisateur est connecté
            if (!$this->user instanceof User) {
                throw new BadRequestHttpException('Utilisateur non authentifié');
            }

            // Récupérer les données de la requête
            $data = json_decode($request->getContent(), true);

            // Validation des données obligatoires
            if (!isset($data['type'])) {
                throw new BadRequestHttpException('Le type de pari est requis (match ou custom)');
            }

            if (!in_array($data['type'], ['match', 'custom'])) {
                throw new BadRequestHttpException('Type de pari invalide');
            }

            if (!isset($data['deadline'])) {
                throw new BadRequestHttpException('La date limite est requise');
            }

            if (!isset($data['invitedUsers']) || !is_array($data['invitedUsers']) || empty($data['invitedUsers'])) {
                throw new BadRequestHttpException('Au moins un participant doit être invité');
            }

            // Vérifier que l'utilisateur a assez de tokens (10 pour ouvrir)
            $entryFee = 10;
            if ($this->user->getTokens() < $entryFee) {
                throw new BadRequestHttpException('Vous n\'avez pas assez de tokens pour créer un pari (10 tokens requis)');
            }

            // Créer le pari
            $bet = new Bet();
            $bet->setUser($this->user);
            $bet->setType($data['type']);
            $bet->setDeadline(new \DateTime($data['deadline']));
            $bet->setTokenAmount($data['tokenAmount'] ?? 0);
            $bet->setEntryFee($entryFee);

            // Selon le type de pari
            if ($data['type'] === 'match') {
                // Pari sur match
                if (!isset($data['matchId'])) {
                    throw new BadRequestHttpException('L\'ID du match est requis pour un pari sur match');
                }

                $match = $this->em->getRepository(Match::class)->find($data['matchId']);
                if (!$match) {
                    throw new BadRequestHttpException('Match introuvable');
                }

                $bet->setMatch($match);
                $bet->setStatus('open');

            } else {
                // Pari personnalisé
                if (!isset($data['objective']) || empty($data['objective'])) {
                    throw new BadRequestHttpException('L\'objectif est requis pour un pari personnalisé');
                }

                if (!isset($data['maxAmount']) || $data['maxAmount'] <= 0) {
                    throw new BadRequestHttpException('Le montant maximum est requis pour un pari personnalisé');
                }

                $bet->setObjective($data['objective']);
                $bet->setMaxAmount($data['maxAmount']);
                $bet->setStatus('open');
            }

            // Débiter les tokens du créateur
            $this->user->setTokens($this->user->getTokens() - $entryFee);

            // Créer les participants
            $participants = [];
            foreach ($data['invitedUsers'] as $userId) {
                // Vérifier que l'utilisateur existe
                $invitedUser = $this->em->getRepository(User::class)->find($userId);
                
                if (!$invitedUser) {
                    throw new BadRequestHttpException("Utilisateur avec l'ID {$userId} introuvable");
                }

                // Vérifier que ce n'est pas le créateur
                if ($invitedUser->getId() === $this->user->getId()) {
                    throw new BadRequestHttpException('Vous ne pouvez pas vous inviter vous-même');
                }

                // Créer le participant
                $participant = new BetParticipant();
                $participant->setBet($bet);
                $participant->setUser($invitedUser);
                $participant->setStatus('pending');
                $participant->setHasPaid(false);

                $participants[] = $participant;
                $bet->addParticipant($participant);
            }

            // Calculer le pot initial (juste le créateur pour l'instant)
            $bet->setTotalPot($entryFee);

            // Sauvegarder tout
            $this->em->persist($bet);
            $this->em->persist($this->user);
            
            foreach ($participants as $participant) {
                $this->em->persist($participant);
            }

            $this->em->flush();

            foreach ($participants as $participant) {
                $this->notificationManager->createBetInvitationNotification(
                    $participant->getUser(), // L'invité
                    $this->user,              // Le créateur
                    $bet                      // Le pari
                );
            }

            return new JsonResponse([
                'success' => true,
                'message' => 'Pari créé avec succès',
                'data' => [
                    'betId' => $bet->getId(),
                    'type' => $bet->getType(),
                    'deadline' => $bet->getDeadline()->format('Y-m-d H:i:s'),
                    'entryFee' => $bet->getEntryFee(),
                    'totalPot' => $bet->getTotalPot(),
                    'creatorNewBalance' => $this->user->getTokens(),
                    'participantsCount' => count($participants),
                    'participants' => array_map(function($p) {
                        return [
                            'id' => $p->getId(),
                            'userId' => $p->getUser()->getId(),
                            'userName' => $p->getUser()->getFullName(),
                            'status' => $p->getStatus()
                        ];
                    }, $participants)
                ]
            ], 201);

        } catch (BadRequestHttpException $e) {
            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la création du pari',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}