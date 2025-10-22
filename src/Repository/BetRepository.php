<?php

namespace App\Repository;

use App\Entity\Bet;
use App\Entity\BetParticipant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Bet>
 *
 * @method Bet|null find($id, $lockMode = null, $lockVersion = null)
 * @method Bet|null findOneBy(array $criteria, array $orderBy = null)
 * @method Bet[]    findAll()
 * @method Bet[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Bet::class);
    }

    public function add(Bet $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Bet $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Récupère le classement de tous les joueurs
     * @return array
     */
    public function getPlayersRanking(): array
    {
        // Récupérer tous les paris terminés et validés
        $bets = $this->findBy([
            'status' => 'finished',
            'isValidated' => true
        ]);

        // Grouper les statistiques par joueur
        $playerStats = [];

        foreach ($bets as $bet) {
            $participations = $this->getEntityManager()->getRepository(BetParticipant::class)->findBy([
                'bet' => $bet
            ]);
            // Stats pour le créateur du pari
            $user = $bet->getUser();
            $userId = $user->getId();
            
            if (!isset($playerStats[$userId])) {
                $playerStats[$userId] = [
                    'id' => $userId,
                    'username' => $user->getFullName(),
                    'email' => $user->getEmail(),
                    'date' => $user->getDateCreated(),
                    'imageUrl' => $user->getImageUrl(),
                    'tokens' => $user->getTokens(),
                    'played' => 0,
                    'won' => 0,
                    'points' => 0
                ];
            }
            
            $playerStats[$userId]['played']++;
            
            if ($bet->getWinner() === $userId) {
                $playerStats[$userId]['won']++;
            }

            foreach ($participations as $participation) {
                $bet = $participation->getBet();
                $member = $participation->getUser();
                $memberId = $member->getId();

                if (!isset($playerStats[$memberId])) {
                    $playerStats[$memberId] = [
                        'id' => $memberId,
                        'username' => $member->getFullName(),
                        'email' => $member->getEmail(),
                        'date' => $member->getDateCreated(),
                        'imageUrl' => $member->getImageUrl(),
                        'tokens' => $member->getTokens(),
                        'played' => 0,
                        'won' => 0,
                        'points' => 0
                    ];
                }
                
                $playerStats[$memberId]['played']++;
                
                if ($bet->getWinner() === $memberId) {
                    $playerStats[$memberId]['won']++;
                }
            }

            // Stats pour l'invité (s'il existe)
            /*if ($bet->getInvitedUser()) {
                $invitedUser = $bet->getInvitedUser();
                $invitedUserId = $invitedUser->getId();
                
                if (!isset($playerStats[$invitedUserId])) {
                    $playerStats[$invitedUserId] = [
                        'id' => $invitedUserId,
                        'username' => $invitedUser->getFullName(),
                        'email' => $invitedUser->getEmail(),
                        'date' => $invitedUser->getDateCreated(),
                        'imageUrl' => $invitedUser->getImageUrl(),
                        'tokens' => $invitedUser->getTokens(),
                        'played' => 0,
                        'won' => 0,
                        'points' => 0
                    ];
                }
                
                $playerStats[$invitedUserId]['played']++;
                
                if ($bet->getWinner() === $invitedUserId) {
                    $playerStats[$invitedUserId]['won']++;
                }
            }*/
        }

        // Calculer les points pour chaque joueur
        foreach ($playerStats as &$stats) {
            $matchsGagnes = $stats['won'];
            $matchsJoues = $stats['played'];
            
            // Calcul des points : victoires^1.2 * log(matchs_joués + 1)
            $stats['points'] = round(pow($matchsGagnes, 1.2) * log($matchsJoues + 1), 2);
        }

        // Convertir en tableau indexé
        $ranking = array_values($playerStats);

        // Trier par points décroissants, puis par matchs gagnés, puis par matchs joués
        usort($ranking, function($a, $b) {
            if ($a['points'] != $b['points']) {
                return $b['points'] <=> $a['points'];
            }
            if ($a['won'] != $b['won']) {
                return $b['won'] <=> $a['won'];
            }
            return $b['played'] <=> $a['played'];
        });

        return $ranking;
    }

    public function getNotifiedBets($userId){
        return $this->createQueryBuilder('b')
        ->join('b.match', 'm')
        ->where('(b.invitedUser = :userId AND b.invitedChoice IS NULL)')
        ->orWhere('(b.user = :userId AND b.invitedChoice IS NOT NULL)')
        ->andWhere('m.status = :status')
        ->setParameter('userId', $userId)
        ->setParameter('status', 'notstarted') // ou 'notstarted' selon ton modèle
        ->orderBy('b.dateBet', 'DESC')
        ->getQuery()
        ->getResult();
    }
}
