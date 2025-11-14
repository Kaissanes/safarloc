<?php

namespace App\Repository;

use App\Entity\PrixMois;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PrixMois>
 *
 * @method PrixMois|null find($id, $lockMode = null, $lockVersion = null)
 * @method PrixMois|null findOneBy(array $criteria, array $orderBy = null)
 * @method PrixMois[]    findAll()
 * @method PrixMois[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PrixMoisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PrixMois::class);
    }

//    /**
//     * @return PrixMois[] Returns an array of PrixMois objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('p.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?PrixMois
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
