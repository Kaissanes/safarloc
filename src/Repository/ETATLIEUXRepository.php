<?php

namespace App\Repository;

use App\Entity\ETATLIEUX;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ETATLIEUX>
 *
 * @method ETATLIEUX|null find($id, $lockMode = null, $lockVersion = null)
 * @method ETATLIEUX|null findOneBy(array $criteria, array $orderBy = null)
 * @method ETATLIEUX[]    findAll()
 * @method ETATLIEUX[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ETATLIEUXRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ETATLIEUX::class);
    }

//    /**
//     * @return ETATLIEUX[] Returns an array of ETATLIEUX objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('e')
//            ->andWhere('e.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('e.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?ETATLIEUX
//    {
//        return $this->createQueryBuilder('e')
//            ->andWhere('e.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
