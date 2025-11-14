<?php

namespace App\Repository;

use App\Entity\RESERVATIONOPTION;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RESERVATIONOPTION>
 *
 * @method RESERVATIONOPTION|null find($id, $lockMode = null, $lockVersion = null)
 * @method RESERVATIONOPTION|null findOneBy(array $criteria, array $orderBy = null)
 * @method RESERVATIONOPTION[]    findAll()
 * @method RESERVATIONOPTION[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RESERVATIONOPTIONRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RESERVATIONOPTION::class);
    }

//    /**
//     * @return RESERVATIONOPTION[] Returns an array of RESERVATIONOPTION objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('r')
//            ->andWhere('r.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('r.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?RESERVATIONOPTION
//    {
//        return $this->createQueryBuilder('r')
//            ->andWhere('r.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
