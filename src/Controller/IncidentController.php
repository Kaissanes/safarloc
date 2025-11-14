<?php
namespace App\Controller;

use App\Entity\Incident;
use App\Form\IncidentType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/incident')]
class IncidentController extends AbstractController
{
    #[Route('/new', name: 'app_incident_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $incident = new Incident();
        
        // Définir l'utilisateur connecté si nécessaire
        if ($this->getUser()) {
            $incident->setUser($this->getUser());
        }
        
        $form = $this->createForm(IncidentType::class, $incident);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Gérer l'upload des photos
            $photoFiles = $form->get('photo')->getData();
            
            if ($photoFiles) {
                $uploadedPhotos = [];
                foreach ($photoFiles as $photoFile) {
                    $newFilename = uniqid() . '.' . $photoFile->guessExtension();
                    
                    try {
                        $photoFile->move(
                            $this->getParameter('kernel.project_dir') . '/public/uploads/incidents',
                            $newFilename
                        );
                        $uploadedPhotos[] = $newFilename;
                    } catch (\Exception $e) {
                        $this->addFlash('error', 'Erreur lors de l\'upload des photos');
                    }
                }
                
                // Stocker les photos (en JSON)
                // if (!empty($uploadedPhotos)) {
                //     $incident->setPhoto(json_encode($uploadedPhotos));
                // }
            }
            
            // Générer le numéro d'incident si vide
            if (!$incident->getNumeroIncident()) {
                $incident->setNumeroIncident('INC-' . date('YmdHis'));
            }
            
            // Définir updatedAt
            $incident->setUpdatedAt(new \DateTime());
            
            $em->persist($incident);
            $em->flush();

            $this->addFlash('success', 'L\'incident a été déclaré avec succès !');
            return $this->redirectToRoute('app_incident_index');
        }

        return $this->render('incident/new.html.twig', [
            'form' => $form->createView(), // ⚠️ IMPORTANT : createView()
            'incident' => $incident,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_incident_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Incident $incident, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(IncidentType::class, $incident);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Gérer l'upload des nouvelles photos
            $photoFiles = $form->get('photo')->getData();
            
            if ($photoFiles) {
                $uploadedPhotos = [];
                
                // Récupérer les anciennes photos si elles existent
                if ($incident->getPhoto()) {
                    $oldPhotos = json_decode($incident->getPhoto(), true);
                    if (is_array($oldPhotos)) {
                        $uploadedPhotos = $oldPhotos;
                    }
                }
                
                foreach ($photoFiles as $photoFile) {
                    $newFilename = uniqid() . '.' . $photoFile->guessExtension();
                    
                    try {
                        $photoFile->move(
                            $this->getParameter('kernel.project_dir') . '/public/uploads/incidents',
                            $newFilename
                        );
                        $uploadedPhotos[] = $newFilename;
                    } catch (\Exception $e) {
                        $this->addFlash('error', 'Erreur lors de l\'upload des photos');
                    }
                }
                
                $incident->setPhoto(json_encode($uploadedPhotos));
            }
            
            $incident->setUpdatedAt(new \DateTime());
            $em->flush();

            $this->addFlash('success', 'L\'incident a été modifié avec succès !');
            return $this->redirectToRoute('app_incident_index');
        }

        return $this->render('incident/edit.html.twig', [
            'form' => $form->createView(), // ⚠️ IMPORTANT : createView()
            'incident' => $incident,
        ]);
    }

    #[Route('', name: 'app_incident_index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $incidents = $em->getRepository(Incident::class)->findAll();

        return $this->render('incident/index.html.twig', [
            'incidents' => $incidents,
        ]);
    }

    #[Route('/{id}', name: 'app_incident_show', methods: ['GET'])]
    public function show(Incident $incident): Response
    {
        return $this->render('incident/show.html.twig', [
            'incident' => $incident,
        ]);
    }

    #[Route('/{id}', name: 'app_incident_delete', methods: ['POST'])]
    public function delete(Request $request, Incident $incident, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$incident->getId(), $request->request->get('_token'))) {
            // Supprimer les photos physiques
            if ($incident->getPhoto()) {
                $photos = json_decode($incident->getPhoto(), true);
                if (is_array($photos)) {
                    foreach ($photos as $photo) {
                        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/incidents/' . $photo;
                        if (file_exists($filePath)) {
                            unlink($filePath);
                        }
                    }
                }
            }
            
            $em->remove($incident);
            $em->flush();
            
            $this->addFlash('success', 'L\'incident a été supprimé avec succès !');
        }

        return $this->redirectToRoute('app_incident_index');
    }
}