<?php
// src/Repository/FavorisRepository.php

namespace App\Repository;

use App\Entity\Favoris;
use App\Entity\User;
use App\Entity\Vehicule;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Favoris>
 */
class FavorisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Favoris::class);
    }

    public function findFavorisByUser(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->leftJoin('f.vehicule', 'v')
            ->addSelect('v')
            ->leftJoin('v.photos', 'p')
            ->addSelect('p')
            ->leftJoin('v.category', 'c')
            ->addSelect('c')
            ->where('f.user = :user')
            ->setParameter('user', $user)
            ->orderBy('f.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findFavorisByUserAndVehicule(User $user, Vehicule $vehicule): ?Favoris
    {
        return $this->createQueryBuilder('f')
            ->where('f.user = :user')
            ->andWhere('f.vehicule = :vehicule')
            ->setParameter('user', $user)
            ->setParameter('vehicule', $vehicule)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function isVehiculeInFavoris(User $user, Vehicule $vehicule): bool
    {
        $favoris = $this->findFavorisByUserAndVehicule($user, $vehicule);
        return $favoris !== null;
    }
}