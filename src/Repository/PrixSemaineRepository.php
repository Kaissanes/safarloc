<?php

namespace App\Repository;

use App\Entity\PrixSemaine;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PrixSemaine>
 *
 * @method PrixSemaine|null find($id, $lockMode = null, $lockVersion = null)
 * @method PrixSemaine|null findOneBy(array $criteria, array $orderBy = null)
 * @method PrixSemaine[]    findAll()
 * @method PrixSemaine[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PrixSemaineRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PrixSemaine::class);
    }

//    /**
//     * @return PrixSemaine[] Returns an array of PrixSemaine objects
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

//    public function findOneBySomeField($value): ?PrixSemaine
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
