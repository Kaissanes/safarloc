<?php

namespace App\Repository;

use App\Entity\AVIS;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AVIS>
 *
 * @method AVIS|null find($id, $lockMode = null, $lockVersion = null)
 * @method AVIS|null findOneBy(array $criteria, array $orderBy = null)
 * @method AVIS[]    findAll()
 * @method AVIS[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AVISRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AVIS::class);
    }

//    /**
//     * @return AVIS[] Returns an array of AVIS objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('a.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?AVIS
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
