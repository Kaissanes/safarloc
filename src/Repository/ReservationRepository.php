<?php

namespace App\Repository;

use App\Entity\Reservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    public function findOverlappingReservation(int $vehiculeId, \DateTimeInterface $dateDebut, \DateTimeInterface $dateFin, ?int $excludeReservationId = null)
    {
        $qb = $this->createQueryBuilder('r')
            ->where('r.vehicule = :vehiculeId')
            ->andWhere('r.statut IN (:statuts)')
            ->andWhere('(r.date_debut BETWEEN :dateDebut AND :dateFin OR r.date_fin BETWEEN :dateDebut AND :dateFin OR (r.date_debut <= :dateDebut AND r.date_fin >= :dateFin))')
            ->setParameter('vehiculeId', $vehiculeId)
            ->setParameter('dateDebut', $dateDebut)
            ->setParameter('dateFin', $dateFin)
            ->setParameter('statuts', ['confirmée', 'en_cours']);

        if ($excludeReservationId) {
            $qb->andWhere('r.id != :excludeId')
                ->setParameter('excludeId', $excludeReservationId);
        }

        return $qb->getQuery()->getOneOrNullResult();
    }
}