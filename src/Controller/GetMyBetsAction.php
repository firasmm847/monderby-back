<?php
// src/Controller/GetMyBetsAction.php
namespace App\Controller;

use App\Entity\User;
use App\Entity\Bet;
use App\Entity\BetParticipant;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class GetMyBetsAction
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
            // Vérifier que l'utilisateur est connecté
            if (!$this->user instanceof User) {
                throw new BadRequestHttpException('Utilisateur non authentifié');
            }

            // Récupérer les paris créés par l'utilisateur
            $createdBets = $this->em->getRepository(Bet::class)->findBy([
                'user' => $this->user
            ], ['dateBet' => 'DESC']);

            // Récupérer les paris où l'utilisateur participe
            $participations = $this->em->getRepository(BetParticipant::class)->findBy([
                'user' => $this->user
            ]);

            $participatedBets = array_map(function($p) {
                return $p->getBet();
            }, $participations);

            // Formater les paris créés
            $createdBetsData = array_map(function($bet) {
                return $this->formatBetData($bet, 'creator');
            }, $createdBets);

            // Formater les paris participés
            $participatedBetsData = [];
            foreach ($participations as $participation) {
                $bet = $participation->getBet();
                $participatedBetsData[] = array_merge(
                    $this->formatBetData($bet, 'participant'),
                    [
                        'myParticipation' => [
                            'status' => $participation->getStatus(),
                            'choice' => $participation->getChoice(),
                            'hasPaid' => $participation->getHasPaid(),
                            'acceptedAt' => $participation->getAcceptedAt() ? $participation->getAcceptedAt()->format('Y-m-d H:i:s') : null
                        ]
                    ]
                );
            }

            return new JsonResponse([
                'success' => true,
                'data' => [
                    'createdBets' => $createdBetsData,
                    'participatedBets' => $participatedBetsData,
                    'totalCreated' => count($createdBetsData),
                    'totalParticipated' => count($participatedBetsData)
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
                'message' => 'Erreur lors de la récupération des paris',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function formatBetData(Bet $bet, string $role)
    {
        $data = [
            'id' => $bet->getId(),
            'type' => $bet->getType(),
            'status' => $bet->getStatus(),
            'deadline' => $bet->getDeadline() ? $bet->getDeadline()->format('Y-m-d H:i:s') : null,
            'createdAt' => $bet->getDateBet()->format('Y-m-d H:i:s'),
            'entryFee' => $bet->getEntryFee(),
            'totalPot' => $bet->getTotalPot(),
            'isValidated' => $bet->getIsValidated(),
            'isExpired' => $bet->isExpired(),
            'role' => $role,
            'creator' => [
                'id' => $bet->getUser()->getId(),
                'name' => $bet->getUser()->getFullName(),
                'email' => $bet->getUser()->getEmail()
            ]
        ];

        // Ajouter les infos spécifiques selon le type
        if ($bet->getType() === 'match' && $bet->getMatch()) {
            $match = $bet->getMatch();
            $data['match'] = [
                'id' => $match->getId(),
                'homeTeam' => $match->getHomeTeam()->getName(),
                'awayTeam' => $match->getAwayTeam()->getName(),
                'date' => $match->getDate()->format('Y-m-d H:i:s')
            ];
        } else {
            $data['objective'] = $bet->getObjective();
            $data['maxAmount'] = $bet->getMaxAmount();
        }

        // Ajouter les participants
        $participants = [];
        foreach ($bet->getParticipants() as $participant) {
            $participants[] = [
                'id' => $participant->getId(),
                'user' => [
                    'id' => $participant->getUser()->getId(),
                    'name' => $participant->getUser()->getFullName()
                ],
                'status' => $participant->getStatus(),
                'choice' => $participant->getChoice(),
                'hasPaid' => $participant->getHasPaid()
            ];
        }
        $data['participants'] = $participants;

        // Ajouter le gagnant si validé
        if ($bet->getWinner()) {
            $winner = $this->em->getRepository(User::class)->find($bet->getWinner());
            $data['winner'] = [
                'id' => $winner->getId(),
                'name' => $winner->getFullName()
            ];
        }

        return $data;
    }
}