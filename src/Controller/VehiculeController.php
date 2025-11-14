<?php

namespace App\Controller;

use App\Entity\Vehicule;
use App\Form\VehiculeType;
use App\Repository\VehiculeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/vehicule')]
class VehiculeController extends AbstractController
{
    #[Route('/', name: 'app_vehicule_index', methods: ['GET'])]
    public function index(VehiculeRepository $vehiculeRepository): Response
    {
        // Ne récupérer que les véhicules non archivés
        $vehicules = $vehiculeRepository->findBy(['statut' => ['disponible', 'loue', 'maintenance', 'indisponible']]);
        
        return $this->render('vehicule/index.html.twig', [
            'vehicules' => $vehicules,
        ]);
    }

    #[Route('/new', name: 'app_vehicule_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $vehicule = new Vehicule();
        $form = $this->createForm(VehiculeType::class, $vehicule);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Définir le statut par défaut
                $vehicule->setStatut('disponible');
                
                $entityManager->persist($vehicule);
                $entityManager->flush();

                $nbEquipements = $vehicule->getEquipements()->count();
                $this->addFlash(
                    'success',
                    sprintf(
                        'Le véhicule "%s" a été créé avec succès avec %d équipement(s) !',
                        $vehicule->getImmatriculation(), 
                        $nbEquipements
                    )
                );

                return $this->redirectToRoute('app_vehicule_index', [], Response::HTTP_SEE_OTHER);
                
            } catch (\Exception $e) {
                $this->addFlash(
                    'error',
                    'Une erreur est survenue lors de la création du véhicule : ' . $e->getMessage()
                );
            }
        }

        return $this->render('vehicule/new.html.twig', [
            'vehicule' => $vehicule,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'app_vehicule_show', methods: ['GET'])]
    public function show(Vehicule $vehicule): Response
    {
        return $this->render('vehicule/show.html.twig', [
            'vehicule' => $vehicule,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_vehicule_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Vehicule $vehicule, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(VehiculeType::class, $vehicule);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $entityManager->flush();

                $this->addFlash('success', 'Le véhicule a été modifié avec succès !');
                return $this->redirectToRoute('app_vehicule_index', [], Response::HTTP_SEE_OTHER);
                
            } catch (\Exception $e) {
                $this->addFlash('error', 'Une erreur est survenue lors de la modification : ' . $e->getMessage());
            }
        }

        return $this->render('vehicule/edit.html.twig', [
            'vehicule' => $vehicule,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/archive', name: 'app_vehicule_archive', methods: ['POST'])]
    public function archive(Request $request, Vehicule $vehicule, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('archive'.$vehicule->getId(), $request->request->get('_token'))) {
            try {
                $immatriculation = $vehicule->getImmatriculation();
                
                // Vérifier s'il y a des réservations actives
                $reservationsActives = $vehicule->getReservations()->filter(function($reservation) {
                    return $reservation->getStatut() !== 'termine' && $reservation->getStatut() !== 'annule';
                });
                
                if ($reservationsActives->count() > 0) {
                    $this->addFlash('warning', 
                        "Impossible d'archiver le véhicule \"$immatriculation\" car il a des réservations actives."
                    );
                    return $this->redirectToRoute('app_vehicule_index', [], Response::HTTP_SEE_OTHER);
                }
                
                // Archiver le véhicule
                $vehicule->setStatut('archive');
                $entityManager->flush();
                
                $this->addFlash('success', "Le véhicule \"$immatriculation\" a été archivé avec succès !");
                
            } catch (\Exception $e) {
                $this->addFlash('error', 'Une erreur est survenue lors de l\'archivage : ' . $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_vehicule_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/force-delete', name: 'app_vehicule_delete', methods: ['POST'])]
    public function forceDelete(Request $request, Vehicule $vehicule, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('force_delete'.$vehicule->getId(), $request->request->get('_token'))) {
            try {
                $immatriculation = $vehicule->getImmatriculation();
                
                // Vérifier s'il y a des réservations actives
                $reservationsActives = $vehicule->getReservations()->filter(function($reservation) {
                    return $reservation->getStatut() !== 'termine' && $reservation->getStatut() !== 'annule';
                });
                
                if ($reservationsActives->count() > 0) {
                    $this->addFlash('warning', 
                        "Impossible de supprimer le véhicule \"$immatriculation\" car il a des réservations actives."
                    );
                    return $this->redirectToRoute('app_vehicule_index', [], Response::HTTP_SEE_OTHER);
                }
                
                // Suppression forcée (avec cascade)
                $entityManager->remove($vehicule);
                $entityManager->flush();
                
                $this->addFlash('success', "Le véhicule \"$immatriculation\" a été supprimé définitivement avec succès !");
                
            } catch (\Exception $e) {
                $this->addFlash('error', 'Une erreur est survenue lors de la suppression : ' . $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_vehicule_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/archives', name: 'app_vehicule_archives', methods: ['GET'])]
    public function archives(VehiculeRepository $vehiculeRepository): Response
    {
        $vehiculesArchives = $vehiculeRepository->findBy(['statut' => 'archive']);
        
        return $this->render('vehicule/archives.html.twig', [
            'vehicules' => $vehiculesArchives,
        ]);
    }
}