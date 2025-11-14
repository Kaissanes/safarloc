<?php

namespace App\Repository;

use App\Entity\Datedebut;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Datedebut>
 *
 * @method Datedebut|null find($id, $lockMode = null, $lockVersion = null)
 * @method Datedebut|null findOneBy(array $criteria, array $orderBy = null)
 * @method Datedebut[]    findAll()
 * @method Datedebut[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class DatedebutRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Datedebut::class);
    }

//    /**
//     * @return Datedebut[] Returns an array of Datedebut objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('d')
//            ->andWhere('d.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('d.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Datedebut
//    {
//        return $this->createQueryBuilder('d')
//            ->andWhere('d.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
