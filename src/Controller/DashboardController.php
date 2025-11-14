<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    #[Route('/admin/dashboard', name: 'app_dashboard')]
    public function index(EntityManagerInterface $em): Response
    {
        // Sécurité (redondant avec l'attribut, mais OK)
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // Périodes utiles
        $today = new \DateTime('today');
        $start = new \DateTime('first day of this month 00:00:00');
        $end   = new \DateTime('last day of this month 23:59:59');

        // ======================
        //      KPI (cartes)
        // ======================

        // Réservations actives : Confirmée/En cours et non terminées
        $activeReservations = (int) $em->createQuery(
            'SELECT COUNT(r.id)
             FROM App\Entity\Reservation r
             WHERE r.statut IN (:st)
               AND (r.date_fin IS NULL OR r.date_fin >= :d)'
        )
        ->setParameter('st', ['Confirmée','En cours'])
        ->setParameter('d', $today)
        ->getSingleScalarResult();

        // Véhicules disponibles
        $availableVehicles = (int) $em->createQuery(
            'SELECT COUNT(v.id) FROM App\Entity\Vehicule v WHERE v.statut = :st'
        )
        ->setParameter('st', 'Disponible')
        ->getSingleScalarResult();

        // Véhicules en maintenance
        $vehiclesInMaintenance = (int) $em->createQuery(
            'SELECT COUNT(v.id) FROM App\Entity\Vehicule v WHERE v.statut = :st'
        )
        ->setParameter('st', 'Maintenance')
        ->getSingleScalarResult();

        // Chiffre d’affaires du mois (somme de Reservation.prix_total sur la période)
        $revenues = $em->createQuery(
            'SELECT r.prix_total AS total
             FROM App\Entity\Reservation r
             WHERE r.date_reservation BETWEEN :s AND :e
               AND r.statut IN (:st)'
        )
        ->setParameter('s', $start)
        ->setParameter('e', $end)
        ->setParameter('st', ['Confirmée','En cours'])
        ->getScalarResult();

        $revenueThisMonth = 0.0;
        foreach ($revenues as $row) {
            $val = (string) ($row['total'] ?? '0');
            // gère "455", "455,00" ou "455.00"
            $revenueThisMonth += (float) str_replace(',', '.', $val);
        }

        // =================================
        //   Listes (récentes & parc auto)
        // =================================

        // Réservations récentes (avec jointures minimales)
        $recentReservations = $em->createQuery(
            'SELECT r, v, u
             FROM App\Entity\Reservation r
             LEFT JOIN r.vehicule v
             LEFT JOIN r.user u
             ORDER BY r.date_reservation DESC, r.id DESC'
        )
        ->setMaxResults(5)
        ->getResult();

        // Parc automobile pour le tableau (avec catégorie et agence)
        $fleet = $em->createQuery(
            'SELECT v, c, a
             FROM App\Entity\Vehicule v
             LEFT JOIN v.category c
             LEFT JOIN v.agence a
             ORDER BY v.id DESC'
        )
        ->setMaxResults(50)
        ->getResult();

        // ===============================
        //  Compteurs pour le SIDE BAR
        // ===============================

        // Véhicules
        $vehiclesTotal = (int) $em->createQuery(
            'SELECT COUNT(v.id) FROM App\Entity\Vehicule v'
        )->getSingleScalarResult();

        // Documents réglementaires (si entité Document existe)
        // Si tu n’as pas l’entité -> commente ces 4 lignes.
        $documentsTotal = (int) $em->createQuery(
            'SELECT COUNT(d.id) FROM App\Entity\Document d'
        )->getSingleScalarResult();

        // Réservations (totaux et par statut)
        $reservationsTotal = (int) $em->createQuery(
            'SELECT COUNT(r.id) FROM App\Entity\Reservation r'
        )->getSingleScalarResult();

        $reservationsPending = (int) $em->createQuery(
            'SELECT COUNT(r.id) FROM App\Entity\Reservation r WHERE r.statut = :s'
        )
        ->setParameter('s', 'En attente')
        ->getSingleScalarResult();

        // "Payé" : si tu utilises une entité Paiement, adapte la requête.
        $reservationsPaid = (int) $em->createQuery(
            'SELECT COUNT(r.id) FROM App\Entity\Reservation r WHERE r.date_paiement IS NOT NULL'
        )->getSingleScalarResult();

        $reservationsConfirmed = (int) $em->createQuery(
            'SELECT COUNT(r.id) FROM App\Entity\Reservation r WHERE r.statut = :s'
        )
        ->setParameter('s', 'Confirmée')
        ->getSingleScalarResult();

        $reservationsCancelled = (int) $em->createQuery(
            'SELECT COUNT(r.id) FROM App\Entity\Reservation r WHERE r.statut = :s'
        )
        ->setParameter('s', 'Annulée')
        ->getSingleScalarResult();

        // Clients / Avis / Incidents / Carburant (si entités présentes)
        $usersTotal = (int) $em->createQuery(
            'SELECT COUNT(u.id) FROM App\Entity\User u'
        )->getSingleScalarResult();

        // Si l’entité s’appelle autrement (ex: Avis), adapte le FQCN
        $avisTotal = (int) $em->createQuery(
            'SELECT COUNT(a.id) FROM App\Entity\AVIS a'
        )->getSingleScalarResult();

        $incidentsTotal = (int) $em->createQuery(
            'SELECT COUNT(i.id) FROM App\Entity\Incident i'
        )->getSingleScalarResult();

        $carburantTotal = (int) $em->createQuery(
            'SELECT COUNT(ca.id) FROM App\Entity\Carburant ca'
        )->getSingleScalarResult();

        $sidebar = [
            'vehicles' => [
                'total'       => $vehiclesTotal,
                'maintenance' => $vehiclesInMaintenance, // déjà calculé
            ],
            'reservations' => [
                'total'     => $reservationsTotal,
                'pending'   => $reservationsPending,
                'paid'      => $reservationsPaid,
                'confirmed' => $reservationsConfirmed,
                'cancelled' => $reservationsCancelled,
            ],
            'documents' => $documentsTotal,
            'users'     => $usersTotal,
            'avis'      => $avisTotal,
            'incidents' => $incidentsTotal,
            'carburant' => $carburantTotal,
        ];

        // ===============================
        //       Rendu unique (Twig)
        // ===============================
        return $this->render('dashboard/index.html.twig', [
            'user'  => $this->getUser(),
            'stats' => [
                'activeReservations'    => $activeReservations,
                'availableVehicles'     => $availableVehicles,
                'revenueThisMonth'      => $revenueThisMonth, // float
                'vehiclesInMaintenance' => $vehiclesInMaintenance,
            ],
            'recentReservations' => $recentReservations,
            'fleet'              => $fleet,
            'sidebar'            => $sidebar,
        ]);
    }
}
