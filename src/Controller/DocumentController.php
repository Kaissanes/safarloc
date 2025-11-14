<?php
namespace App\Controller;

use App\Entity\Document;
use App\Entity\Vehicule;
use App\Form\DocumentType;
use App\Repository\DocumentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/document')]
class DocumentController extends AbstractController
{
        #[Route('', name: 'app_document_index', methods: ['GET'])]
    public function index(DocumentRepository $documentRepository): Response
    {
        $documents = $documentRepository->findBy([], ['date_upload' => 'DESC']);
        
        // Calcul des statistiques
        $stats = [
            'total' => count($documents),
            'valide' => $documentRepository->count(['statut' => 'valide']),
            'expire' => $documentRepository->count(['statut' => 'expire']),
            'a_renouveler' => $documentRepository->count(['statut' => 'a_renouveler'])
        ];

        return $this->render('document/index.html.twig', [
            'documents' => $documents,
            'stats' => $stats,
        ]);
    }

    #[Route('/new', name: 'app_document_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $document = new Document();
        $form = $this->createForm(DocumentType::class, $document);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Gérer l'upload du fichier
            $fichier = $form->get('fichier')->getData();
            
            if ($fichier) {
                $originalFilename = pathinfo($fichier->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$fichier->guessExtension();
                
                $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/documents';
                
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                try {
                    $fichier->move($uploadDir, $newFilename);
                    $document->setUrlFichier($newFilename);
                    // Le nom_fichier est déjà défini par le formulaire
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload du fichier');
                    return $this->redirectToRoute('app_document_new');
                }
            }
            
            $document->setDateUpload(new \DateTime());
            
            $em->persist($document);
            $em->flush();

            $this->addFlash('success', 'Document ajouté avec succès !');
            return $this->redirectToRoute('app_document_index');
        }

        return $this->render('document/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_document_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Document $document, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $form = $this->createForm(DocumentType::class, $document);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $fichier = $form->get('fichier')->getData();
            
            if ($fichier) {
                $originalFilename = pathinfo($fichier->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$fichier->guessExtension();
                
                $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/documents';
                
                try {
                    $fichier->move($uploadDir, $newFilename);
                    
                    // Supprimer l'ancien fichier
                    if ($document->getUrlFichier()) {
                        $oldFile = $uploadDir . '/' . $document->getUrlFichier();
                        if (file_exists($oldFile)) {
                            unlink($oldFile);
                        }
                    }
                    
                    $document->setUrlFichier($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload');
                    return $this->redirectToRoute('app_document_edit', ['id' => $document->getId()]);
                }
            }
            
            $em->flush();

            $this->addFlash('success', 'Document modifié !');
            return $this->redirectToRoute('app_document_index');
        }

        return $this->render('document/edit.html.twig', [
            'form' => $form->createView(),
            'document' => $document,
        ]);
    }
    #[Route('/{id}', name: 'app_document_show', methods: ['GET'])]
    public function show(Document $document): Response
    {
        return $this->render('document/show.html.twig', [
            'document' => $document,
        ]);
    }

    #[Route('/{id}/download', name: 'app_document_download', methods: ['GET'])]
    public function download(Document $document): Response
    {
        $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/documents/';
        $filePath = $uploadDir . $document->getUrlFichier();
        
        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('Le fichier n\'existe pas.');
        }

        return $this->file($filePath, $document->getNomFichier());
    }

    #[Route('/{id}', name: 'app_document_delete', methods: ['POST'])]
    public function delete(Request $request, Document $document, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$document->getId(), $request->request->get('_token'))) {
            // Supprimer le fichier physique
            if ($document->getUrlFichier()) {
                $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/documents/' . $document->getUrlFichier();
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
            
            $em->remove($document);
            $em->flush();
            
            $this->addFlash('success', 'Document supprimé !');
        }

        return $this->redirectToRoute('app_document_index');
    }

    private function determinerStatut(Document $document): void
    {
        $dateExpiration = $document->getDateExpiration();
        if (!$dateExpiration) {
            $document->setStatut('valide');
            return;
        }

        $today = new \DateTime();
        $interval = $today->diff($dateExpiration);
        $joursRestants = $interval->days;

        if ($joursRestants <= 0) {
            $document->setStatut('expire');
        } elseif ($joursRestants <= 30) {
            $document->setStatut('a_renouveler');
        } else {
            $document->setStatut('valide');
        }
    }
}