<?php

namespace App\Repository;

use App\Entity\BetParticipant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class BetParticipantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BetParticipant::class);
    }

    /**
     * Trouver les participants d'un pari
     */
    public function findByBet(string $betId): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.bet = :betId')
            ->setParameter('betId', $betId)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les participations d'un utilisateur
     */
    public function findByUser(string $userId): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.user = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getResult();
    }

    /**
     * Vérifier si un user participe déjà à un bet
     */
    public function isUserInBet(string $userId, string $betId): bool
    {
        return $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.user = :userId')
            ->andWhere('p.bet = :betId')
            ->setParameter('userId', $userId)
            ->setParameter('betId', $betId)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }
}