<?php

namespace App\Repository;

use App\Entity\TransactionJeton;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TransactionJeton>
 *
 * @method TransactionJeton|null find($id, $lockMode = null, $lockVersion = null)
 * @method TransactionJeton|null findOneBy(array $criteria, array $orderBy = null)
 * @method TransactionJeton[]    findAll()
 * @method TransactionJeton[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TransactionJetonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TransactionJeton::class);
    }

    public function add(TransactionJeton $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(TransactionJeton $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
