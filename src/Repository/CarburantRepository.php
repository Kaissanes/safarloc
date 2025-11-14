<?php

namespace App\Repository;

use App\Entity\Carburant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Carburant>
 */
class CarburantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Carburant::class);
    }

    public function findByReservation(int $reservationId): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.reservation = :reservationId')
            ->setParameter('reservationId', $reservationId)
            ->orderBy('c.date', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findDernierPlein(int $reservationId): ?Carburant
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.reservation = :reservationId')
            ->andWhere('c.type IN (:types)')
            ->setParameter('reservationId', $reservationId)
            ->setParameter('types', ['plein_depart', 'plein_retour', 'declaration'])
            ->orderBy('c.date', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
    
    /**
     * Récupère les statistiques de consommation
     */
    public function getConsumptionStats(): array
    {
        return $this->createQueryBuilder('c')
            ->select('
                COUNT(c.id) as total_entries,
                SUM(c.quantite) as total_litres,
                SUM(c.coutTotal) as total_cost,
                AVG(c.quantite) as avg_litres
            ')
            ->getQuery()
            ->getSingleResult();
    }
}