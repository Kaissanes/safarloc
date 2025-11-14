<?php

namespace App\Repository;

use App\Entity\NOTIFICATION;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<NOTIFICATION>
 *
 * @method NOTIFICATION|null find($id, $lockMode = null, $lockVersion = null)
 * @method NOTIFICATION|null findOneBy(array $criteria, array $orderBy = null)
 * @method NOTIFICATION[]    findAll()
 * @method NOTIFICATION[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class NOTIFICATIONRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NOTIFICATION::class);
    }

//    /**
//     * @return NOTIFICATION[] Returns an array of NOTIFICATION objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('n')
//            ->andWhere('n.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('n.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?NOTIFICATION
//    {
//        return $this->createQueryBuilder('n')
//            ->andWhere('n.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
