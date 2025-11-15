<?php

namespace App\Controller;

use App\Entity\Vehicule;
use App\Entity\Reservation;
use App\Entity\Category;
use App\Entity\Paiement;
use App\Entity\Incident;
use App\Entity\ETATLIEUX;
use App\Entity\Carburant;
use App\Service\EmailService;
use App\Form\ReservationType;
use App\Entity\Contact; // AJOUT
use App\Entity\Favoris;
use App\Form\ContactType; 
use App\Repository\VehiculeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use App\Repository\ReservationRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use App\Service\PasswordResetService;
use App\Entity\AVIS;
 use Symfony\Component\Security\Core\Exception\AccessDeniedException;
 use Symfony\Component\Validator\Validator\ValidatorInterface;




class SiteController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private EmailService $emailService,
        private MailerInterface $mailer,
        private PasswordResetService $passwordResetService
    ) {}


 #[Route('/api/carburant/summary', name: 'api_carburant_summary', methods: ['GET'])]
    public function summary(Request $request): JsonResponse
    {
        $reservationId = (int) $request->query->get('reservation_id', 0);
        if ($reservationId <= 0) {
            return $this->json(['success' => false, 'message' => 'reservation_id manquant'], 400);
        }

        $reservation = $this->reservationRepo->find($reservationId);
        if (!$reservation) {
            return $this->json(['success' => false, 'message' => 'Réservation introuvable'], 404);
        }

        // Récupérer toutes les entrées carburant de cette réservation
        $entries = $this->carburantRepo->createQueryBuilder('c')
            ->andWhere('c.reservation = :r')->setParameter('r', $reservation)
            ->orderBy('c.date', 'ASC')
            ->getQuery()->getResult();

        if (!$entries) {
            return $this->json(['success' => true, 'data' => [
                'niveau' => 0,
                'distance_km' => 0,
                'cout_total' => 0.0,
                'conso_l_100' => 0.0,
            ]]);
        }

        // Dernier niveau connu (affichage barre)
        $last = end($entries);
        $niveau = $last->getNiveauCarburant() ?? 0;

        // Distance = (max km - min km) si kilométrage saisi
        $kms = array_values(array_filter(array_map(fn($e) => $e->getKilometrage(), $entries), fn($v) => $v !== null));
        $distance = 0;
        if ($kms) {
            $distance = max($kms) - min($kms);
            if ($distance < 0) $distance = 0;
        }

        // Coût total cumulé
        $coutTotal = 0.0;
        foreach ($entries as $e) {
            $coutTotal += (float) ($e->getCoutTotal() ?? 0);
        }

        // Conso moyenne (L/100km) – somme des quantités / (distance/100)
        $sumQuantite = 0.0;
        foreach ($entries as $e) {
            $sumQuantite += (float) ($e->getQuantite() ?? 0);
        }
        $conso = ($distance > 0) ? ($sumQuantite / ($distance / 100)) : 0.0;

        return $this->json([
            'success' => true,
            'data' => [
                'niveau'       => round($niveau, 1),
                'distance_km'  => $distance,
                'cout_total'   => round($coutTotal, 2),
                'conso_l_100'  => round($conso, 1),
            ]
        ]);
    }
    
    #[Route('/vehicules/{id}/details', name: 'app_vehicule_details', methods: ['GET'])]
public function vehiculeDetails(int $id, VehiculeRepository $vehiculeRepository): Response
{
    $vehicule = $vehiculeRepository->find($id);
    
    if (!$vehicule) {
        throw $this->createNotFoundException('Véhicule non trouvé');
    }

    // Récupérer les véhicules similaires
    $similarVehicles = $vehiculeRepository->createQueryBuilder('v')
        ->andWhere('v.marque = :marque')
        ->andWhere('v.id != :currentId')
        ->andWhere('v.statut = :statut')
        ->setParameter('marque', $vehicule->getMarque())
        ->setParameter('currentId', $vehicule->getId())
        ->setParameter('statut', 'disponible')
        ->setMaxResults(4)
        ->getQuery()
        ->getResult();

    return $this->render('site/vehicule_details.html.twig', [
        'vehicule' => $vehicule,
        'similarVehicles' => $similarVehicles,
    ]);
}
#[Route('/contacts/submit', name: 'app_contact_submit', methods: ['POST'])]
public function contactSubmit(Request $request): Response
{
    try {
        // Récupérer le contenu brut de la requête
        $content = $request->getContent();
        error_log('📨 Contenu brut reçu: ' . $content);
        
        // Essayer de décoder le JSON
        $data = json_decode($content, true);
        
        // Vérifier les erreurs JSON
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('❌ Erreur JSON: ' . json_last_error_msg());
            
            // Essayer avec les données de formulaire standard
            $data = $request->request->all();
            error_log('📨 Données formulaire: ' . print_r($data, true));
        }
        
        error_log('📨 Données finales: ' . print_r($data, true));

        // Vérifier si les données sont valides
        if (empty($data)) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Aucune donnée reçue'
                ], 400);
            } else {
                $this->addFlash('error', 'Aucune donnée reçue');
                return $this->redirectToRoute('app_site', ['_fragment' => 'contact']);
            }
        }

        // Validation détaillée avec messages d'erreur spécifiques
        $missingFields = [];
        if (empty($data['nom'])) $missingFields[] = 'nom';
        if (empty($data['email'])) $missingFields[] = 'email';
        if (empty($data['sujet'])) $missingFields[] = 'sujet';
        if (empty($data['message'])) $missingFields[] = 'message';

        if (!empty($missingFields)) {
            $errorMessage = 'Champs manquants: ' . implode(', ', $missingFields);
            
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => $errorMessage
                ], 400);
            } else {
                $this->addFlash('error', $errorMessage);
                return $this->redirectToRoute('app_site', ['_fragment' => 'contact']);
            }
        }

        // Validation de l'email
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'L\'adresse email n\'est pas valide.';
            
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => $errorMessage
                ], 400);
            } else {
                $this->addFlash('error', $errorMessage);
                return $this->redirectToRoute('app_site', ['_fragment' => 'contact']);
            }
        }

        // Créer et sauvegarder le contact
        $contact = new Contact();
        $contact->setNom($data['nom']);
        $contact->setEmail($data['email']);
        $contact->setTelephone($data['telephone'] ?? null);
        $contact->setWhatsapp($data['whatsapp'] ?? null);
        $contact->setSujet($data['sujet']);
        $contact->setMessage($data['message']);
        $contact->setStatut('nouveau');
        $contact->setDateEnvoi(new \DateTime());

        $this->entityManager->persist($contact);
        $this->entityManager->flush();

        error_log('✅ Contact sauvegardé avec ID: ' . $contact->getId());

        // Envoyer les emails
        try {
            $emailResults = $this->sendContactEmails($contact);
            error_log('✅ Emails envoyés: ' . print_r($emailResults, true));
        } catch (\Exception $emailError) {
            error_log('⚠️ Erreur email: ' . $emailError->getMessage());
        }

        $successMessage = 'Votre message a été envoyé avec succès ! Nous vous répondrons dans les plus brefs délais.';

        // Retourner la réponse selon le type de requête
        if ($request->isXmlHttpRequest()) {
            return new JsonResponse([
                'success' => true,
                'message' => $successMessage,
                'contact_id' => $contact->getId()
            ]);
        } else {
            $this->addFlash('success', $successMessage);
            return $this->redirectToRoute('app_site', ['_fragment' => 'contact']);
        }

    } catch (\Exception $e) {
        error_log('❌ Erreur contact: ' . $e->getMessage());
        
        $errorMessage = 'Une erreur est survenue lors de l\'envoi du message. Veuillez réessayer.';
        
        if ($request->isXmlHttpRequest()) {
            return new JsonResponse([
                'success' => false,
                'message' => $errorMessage
            ], 500);
        } else {
            $this->addFlash('error', $errorMessage);
            return $this->redirectToRoute('app_site', ['_fragment' => 'contact']);
        }
    }
}


private function sendContactEmails(Contact $contact): array
{
    $results = [
        'confirmation' => false,
        'notification' => false
    ];

    try {
        // 1. Email de confirmation au client
        $confirmationEmail = (new \Symfony\Component\Mime\Email())
            ->from('safaringenieering@gmail.com')
            ->to($contact->getEmail())
            ->subject('Confirmation de réception de votre message - Safarloc')
            ->html($this->renderView('emails/contact_confirmation.html.twig', [
                'contact' => $contact
            ]));

        $this->mailer->send($confirmationEmail);
        $results['confirmation'] = true;

    } catch (\Exception $e) {
        error_log('Erreur email confirmation: ' . $e->getMessage());
    }

    try {
        // 2. Email de notification à l'admin
        $notificationEmail = (new \Symfony\Component\Mime\Email())
            ->from($contact->getEmail())
            ->to('safaringenieering@gmail.com') // Remplacez par l'email admin réel
            ->subject('Nouveau message de contact: ' . $contact->getSujet())
            ->html($this->renderView('emails/contact_notification.html.twig', [
                'contact' => $contact
            ]));

        $this->mailer->send($notificationEmail);
        $results['notification'] = true;

    } catch (\Exception $e) {
        error_log('Erreur email notification: ' . $e->getMessage());
    }

    return $results;
}

#[Route('/', name: 'app_site')]
public function index(Request $request): Response
{
    // Récupérer les véhicules populaires
    $vehicles = $this->entityManager->getRepository(Vehicule::class)
        ->createQueryBuilder('v')
        ->where('v.statut = :statut')
        ->setParameter('statut', 'disponible')
        ->orderBy('v.id', 'DESC')
        ->setMaxResults(4)
        ->getQuery()
        ->getResult();

    // Récupérer les avis approuvés pour les afficher dans les témoignages
    $avisApprouves = $this->entityManager->getRepository(AVIS::class)
        ->createQueryBuilder('a')
        ->where('a.statut = :statut')
        ->setParameter('statut', 'approuve')
        ->orderBy('a.date_avis', 'DESC')
        ->setMaxResults(6)
        ->getQuery()
        ->getResult();

    return $this->render('site/index.html.twig', [
        'controller_name' => 'SiteController',
        'popular_vehicles' => $vehicles,
        'avis_approuves' => $avisApprouves,
    ]);
}


#[Route('/favoris/toggle/{vehiculeId}', name: 'app_favoris_toggle', methods: ['POST'])]
public function toggleFavoris(int $vehiculeId, EntityManagerInterface $entityManager): JsonResponse
{
    $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
    
    $user = $this->getUser();
    $vehicule = $entityManager->getRepository(Vehicule::class)->find($vehiculeId);
    
    if (!$vehicule) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Véhicule non trouvé'
        ], 404);
    }

    $favorisRepository = $entityManager->getRepository(Favoris::class);
    $existingFavoris = $favorisRepository->findFavorisByUserAndVehicule($user, $vehicule);

    try {
        if ($existingFavoris) {
            // Supprimer des favoris
            $entityManager->remove($existingFavoris);
            $action = 'removed';
            $message = 'Véhicule retiré des favoris';
        } else {
            // Ajouter aux favoris
            $favoris = new Favoris();
            $favoris->setUser($user);
            $favoris->setVehicule($vehicule);
            $entityManager->persist($favoris);
            $action = 'added';
            $message = 'Véhicule ajouté aux favoris';
        }

        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'action' => $action,
            'message' => $message,
            'favoris_count' => $favorisRepository->count(['user' => $user])
        ]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors de la mise à jour des favoris: ' . $e->getMessage()
        ], 500);
    }
}

#[Route('/favoris/list', name: 'app_favoris_list', methods: ['GET'])]
public function getFavorisList(EntityManagerInterface $entityManager): JsonResponse
{
    $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
    
    $user = $this->getUser();
    $favorisRepository = $entityManager->getRepository(Favoris::class);
    $favoris = $favorisRepository->findFavorisByUser($user);

    $data = [];
    foreach ($favoris as $favori) {
        $vehicule = $favori->getVehicule();
        $data[] = [
            'id' => $favori->getId(),
            'vehicule' => [
                'id' => $vehicule->getId(),
                'marque' => $vehicule->getMarque(),
                'modele' => $vehicule->getModele(),
                'prixJour' => $vehicule->getPrixJour(),
                'annee' => $vehicule->getAnnee(),
                'typeCarburant' => $vehicule->getTypeCarburant(),
                'nbPlaces' => $vehicule->getNbPlaces(),
                'nbPortes' => $vehicule->getNbPortes(),
                'category' => $vehicule->getCategory() ? $vehicule->getCategory()->getNom() : null,
                'photos' => array_map(function($photo) {
                    return [
                        'url' => $photo->getFichierFile() ? $this->getParameter('kernel.project_dir') . '/public/uploads/vehicules/' . $photo->getFichierFile() : null
                    ];
                }, $vehicule->getPhotos()->toArray())
            ],
            'added_at' => $favori->getCreatedAt()->format('d/m/Y H:i')
        ];
    }

    return new JsonResponse([
        'success' => true,
        'favoris' => $data,
        'total' => count($data)
    ]);
}

#[Route('/favoris/check/{vehiculeId}', name: 'app_favoris_check', methods: ['GET'])]
public function checkFavoris(int $vehiculeId, EntityManagerInterface $entityManager): JsonResponse
{
    $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
    
    $user = $this->getUser();
    $vehicule = $entityManager->getRepository(Vehicule::class)->find($vehiculeId);
    
    if (!$vehicule) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Véhicule non trouvé'
        ], 404);
    }

    $favorisRepository = $entityManager->getRepository(Favoris::class);
    $isFavori = $favorisRepository->isVehiculeInFavoris($user, $vehicule);

    return new JsonResponse([
        'success' => true,
        'is_favori' => $isFavori
    ]);
}



    #[Route('/user/upload-document', name: 'app_user_upload_document', methods: ['POST'])]
    public function uploadDocument(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        
        $user = $this->getUser();
        $uploadedFile = $request->files->get('document');
        $documentType = $request->request->get('document_type');

        if (!$uploadedFile) {
            return $this->json([
                'success' => false,
                'message' => 'Aucun fichier téléchargé'
            ], 400);
        }

        // Validation du type de fichier
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        if (!in_array($uploadedFile->getMimeType(), $allowedMimeTypes)) {
            return $this->json([
                'success' => false,
                'message' => 'Type de fichier non autorisé. Formats acceptés: JPG, PNG, PDF'
            ], 400);
        }

        // Validation de la taille (max 5MB)
        if ($uploadedFile->getSize() > 5 * 1024 * 1024) {
            return $this->json([
                'success' => false,
                'message' => 'Fichier trop volumineux. Taille maximum: 5MB'
            ], 400);
        }

        try {
            // Création du répertoire si nécessaire
            $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/documents/';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0755, true);
            }

            // Génération d'un nom de fichier unique
            $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = transliterator_transliterate(
                'Any-Latin; Latin-ASCII; [^A-Za-z0-9_] remove; Lower()',
                $originalFilename
            );
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $uploadedFile->guessExtension();

            // Déplacement du fichier
            $uploadedFile->move($uploadsDir, $newFilename);

            // Sauvegarde en base de données
            if ($documentType === 'piece_identite') {
                // Supprimer l'ancien fichier si existe
                if ($user->getPieceIdentite()) {
                    $oldFile = $uploadsDir . $user->getPieceIdentite();
                    if (file_exists($oldFile)) {
                        unlink($oldFile);
                    }
                }
                $user->setPieceIdentite($newFilename);
            } elseif ($documentType === 'permis_conduire') {
                // Supprimer l'ancien fichier si existe
                if ($user->getPermisConduire()) {
                    $oldFile = $uploadsDir . $user->getPermisConduire();
                    if (file_exists($oldFile)) {
                        unlink($oldFile);
                    }
                }
                $user->setPermisConduire($newFilename);
            }

            $entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Document téléchargé avec succès',
                'filename' => $newFilename,
                'document_type' => $documentType
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors du téléchargement: ' . $e->getMessage()
            ], 500);
        }
    }
    
   
  

private function getPopularVehicles()
{
    return $this->entityManager->getRepository(Vehicule::class)
        ->createQueryBuilder('v')
        ->where('v.statut = :statut')
        ->setParameter('statut', 'disponible')
        ->orderBy('v.id', 'DESC')
        ->setMaxResults(4)
        ->getQuery()
        ->getResult();
}

private function getAvisApprouves()
{
    return $this->entityManager->getRepository(AVIS::class)
        ->createQueryBuilder('a')
        ->where('a.statut = :statut')
        ->setParameter('statut', 'approuve')
        ->orderBy('a.date_avis', 'DESC')
        ->setMaxResults(6)
        ->getQuery()
        ->getResult();
}

    private function sendConfirmationEmail(Contact $contact): void
    {
        try {
            $email = (new \Symfony\Component\Mime\Email())
                ->from('noreply@safarloc.fr')
                ->to($contact->getEmail())
                ->subject('Confirmation de réception de votre message - Safarloc')
                ->html($this->renderView('emails/confirmation_contact.html.twig', [
                    'contact' => $contact
                ]));

            $this->mailer->send($email);
        } catch (\Exception $e) {
            // Logger l'erreur mais ne pas bloquer le processus
            error_log('Erreur envoi email confirmation contact: ' . $e->getMessage());
        }
    }

    private function sendNotificationEmail(Contact $contact): void
    {
        try {
            $email = (new \Symfony\Component\Mime\Email())
                ->from($contact->getEmail())
                ->to('contact@safarloc.fr')
                ->subject('Nouveau message de contact: ' . $contact->getSujet())
                ->html($this->renderView('emails/notification_contact.html.twig', [
                    'contact' => $contact
                ]));

            $this->mailer->send($email);
        } catch (\Exception $e) {
            // Logger l'erreur mais ne pas bloquer le processus
            error_log('Erreur envoi email notification contact: ' . $e->getMessage());
        }
    }

    #[Route('/user/remove-document', name: 'app_user_remove_document', methods: ['POST'])]
    public function removeDocument(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        
        $user = $this->getUser();
        $data = json_decode($request->getContent(), true);
        $documentType = $data['document_type'] ?? '';

        try {
            $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/documents/';

            if ($documentType === 'piece_identite' && $user->getPieceIdentite()) {
                $filePath = $uploadsDir . $user->getPieceIdentite();
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                $user->setPieceIdentite(null);
            } elseif ($documentType === 'permis_conduire' && $user->getPermisConduire()) {
                $filePath = $uploadsDir . $user->getPermisConduire();
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                $user->setPermisConduire(null);
            }

            $entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Document supprimé avec succès'
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
            ], 500);
        }
    }
    
#[Route('/carburant/details/{id}', name: 'app_carburant_details', methods: ['GET'])]
public function getCarburantDetails(int $id, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        
        $etatLieux = $entityManager->getRepository(ETATLIEUX::class)->find($id);
        
        if (!$etatLieux) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Détails carburant non trouvés'
            ], 404);
        }

        $user = $this->getUser();
        $reservation = $etatLieux->getReservation();
        
        if (!$reservation || $reservation->getUser()->getId() !== $user->getId()) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé'
            ], 403);
        }

        $data = [
            'id' => $etatLieux->getId(),
            'niveau_carburant' => $etatLieux->getNiveauCarburant(),
            'kilometrage' => $etatLieux->getKilometrage(),
            'date_etat' => $etatLieux->getDateEtat() ? $etatLieux->getDateEtat()->format('Y-m-d H:i:s') : null,
            'commentaire' => $etatLieux->getCommentaire(),
            'reservation' => [
                'numeroReservation' => $reservation->getNumeroReservation(),
                'vehicule' => [
                    'marque' => $reservation->getVehicule()->getMarque(),
                    'modele' => $reservation->getVehicule()->getModele()
                ]
            ]
        ];

        return $this->jsonResponse([
            'success' => true,
            'carburant' => $data
        ]);

    } catch (\Exception $e) {
        return $this->jsonResponse([
            'success' => false,
            'message' => 'Erreur lors du chargement des détails carburant'
        ], 500);
    }
}

private function jsonResponse($data, int $status = 200, array $headers = []): JsonResponse
{
    try {
        return new JsonResponse($data, $status, $headers);
    } catch (\Exception $e) {
        // En cas d'erreur d'encodage JSON, retourner une erreur propre
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur de format des données'
        ], 500);
    }
}

#[Route('/profil', name: 'app_profile')]
public function profil(): Response
{
    $user = $this->getUser();
    if (!$user) {
        return $this->redirectToRoute('app_login');
    }

    $reservations = $this->entityManager->getRepository(Reservation::class)
        ->findBy(['user' => $user], ['id' => 'DESC']);

    // --- Détermination "en cours" : date_debut <= maintenant <= date_fin
    // Si tu veux comparer sur la date (pas l'heure), décommente les 3 lignes suivantes
    // $now = new \DateTimeImmutable('today'); 
    // $normalize = fn(\DateTimeInterface $d) => (new \DateTimeImmutable($d->format('Y-m-d')))->setTime(0,0,0);
    // puis utilise $normalize(...) au lieu de $dateDebut / $dateFin ci-dessous

    $now = new \DateTimeImmutable(); // comparaison date+heure
    $reservationsEnCours = array_values(array_filter($reservations, function($reservation) use ($now) {
        $dateDebut = $reservation->getDateDebut();
        $dateFin   = $reservation->getDateFin();
        if (!$dateDebut || !$dateFin) {
            return false;
        }
        return $dateDebut <= $now && $now <= $dateFin;
    }));
    $hasActiveReservations = !empty($reservationsEnCours);

    // Incidents / Avis / Favoris (inchangé)
    $incidents = $this->entityManager->getRepository(Incident::class)
        ->findBy(['User' => $user], ['date' => 'DESC']);

    $avis = $this->entityManager->getRepository(AVIS::class)
        ->findBy(['user' => $user], ['date_avis' => 'DESC']);

    $favoris = $this->entityManager->getRepository(Favoris::class)
        ->findBy(['user' => $user], ['id' => 'DESC']);

    // --- Carburant : seulement pour les réservations EN COURS
    $carburantData = [];
    foreach ($reservationsEnCours as $reservation) {
        try {
            $carburant = $this->entityManager->getRepository(Carburant::class)
                ->findOneBy(['reservation' => $reservation], ['date' => 'DESC']);

            $carburantData[$reservation->getId()] = [
                'niveau'        => $carburant ? $carburant->getNiveauCarburant() : 0,
                'dernier_plein' => $carburant ? $carburant->getDate()->format('d/m/Y') : null,
                'kilometrage'   => $carburant ? $carburant->getKilometrage() : null,
            ];
        } catch (\Throwable $e) {
            $carburantData[$reservation->getId()] = [
                'niveau' => 0,
                'dernier_plein' => null,
                'kilometrage' => null,
            ];
        }
    }

    // Stats (option : tu peux laisser basé sur toutes les réservations)
    $reservationStats = [
        'total'     => count($reservations),
        'confirmed' => count(array_filter($reservations, fn($r) => $r->getStatut() === 'confirmée')),
        'pending'   => count(array_filter($reservations, fn($r) => in_array($r->getStatut(), ['en_attente_paiement','en_attente'], true))),
        'completed' => count(array_filter($reservations, fn($r) => in_array($r->getStatut(), ['terminee','terminée'], true))),
        'cancelled' => count(array_filter($reservations, fn($r) => in_array($r->getStatut(), ['annulee','annulée'], true))),
        'en_cours'  => count($reservationsEnCours),
    ];

    $incidentStats = [
        'total'      => count($incidents),
        'declared'   => count(array_filter($incidents, fn($i) => $i->getStatut() === 'déclaré')),
        'in_progress'=> count(array_filter($incidents, fn($i) => $i->getStatut() === 'en_cours')),
        'resolved'   => count(array_filter($incidents, fn($i) => $i->getStatut() === 'résolu')),
    ];

    $avisStats = [
        'total'      => count($avis),
        'approuves'  => count(array_filter($avis, fn($a) => $a->getStatut() === 'approuve')),
        'en_attente' => count(array_filter($avis, fn($a) => $a->getStatut() === 'en_attente')),
        'rejetes'    => count(array_filter($avis, fn($a) => $a->getStatut() === 'rejete')),
    ];

    $favorisStats = ['total' => count($favoris)];

    $hasEtatLieux = false;
    foreach ($reservations as $reservation) {
        if (!$reservation->getETATLIEUXes()->isEmpty()) {
            $hasEtatLieux = true;
            break;
        }
    }

    return $this->render('site/profil.html.twig', [
        'controller_name'          => 'SiteController',
        'user'                     => $user,
        'reservations'             => $reservations,         // conservé si utilisé ailleurs
        'reservations_en_cours'    => $reservationsEnCours,  // <-- à utiliser pour l’affichage carburant
        'incidents'                => $incidents,
        'avis'                     => $avis,
        'carburant_data'          => $carburantData,
        'reservation_stats'        => $reservationStats,
        'incident_stats'           => $incidentStats,
        'avis_stats'               => $avisStats,
        'has_etat_lieux'           => $hasEtatLieux,
        'favoris'                  => $favoris,
        'has_active_reservations'  => $hasActiveReservations,
        'favoris_stats'            => $favorisStats,
    ]);
}

#[Route('/etat-lieux/signer', name: 'app_etat_lieux_signer', methods: ['POST'])]
public function signerEtatLieux(Request $request, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $data = $request->request->all();
        $signatureData = $data['signature'] ?? null;
        $etatLieuxId = $data['etat_lieux_id'] ?? null;

        if (!$signatureData || !$etatLieuxId) {
            return $this->json([
                'success' => false,
                'message' => 'Données manquantes'
            ], 400);
        }

        // Récupérer l'état des lieux
        $etatLieux = $entityManager->getRepository(ETATLIEUX::class)->find($etatLieuxId);
        
        if (!$etatLieux) {
            return $this->json([
                'success' => false,
                'message' => 'État des lieux non trouvé'
            ], 404);
        }

        // Vérifier que l'utilisateur peut signer cet état des lieux
        $user = $this->getUser();
        $reservation = $etatLieux->getReservation();
        
        if (!$reservation || $reservation->getUser()->getId() !== $user->getId()) {
            return $this->json([
                'success' => false,
                'message' => 'Non autorisé à signer cet état des lieux'
            ], 403);
        }

        // Vérifier si déjà signé
        if ($etatLieux->getSignatureClient()) {
            return $this->json([
                'success' => false,
                'message' => 'Cet état des lieux est déjà signé'
            ]);
        }

        // Convertir la signature base64 en fichier
        $signatureContent = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $signatureData));
        $filename = 'signature_client_' . $etatLieuxId . '_' . uniqid() . '.png';
        $filepath = $this->getParameter('kernel.project_dir') . '/public/uploads/signatures/' . $filename;
        
        // Créer le dossier si nécessaire
        $signatureDir = dirname($filepath);
        if (!is_dir($signatureDir)) {
            mkdir($signatureDir, 0777, true);
        }
        
        file_put_contents($filepath, $signatureContent);

        // Mettre à jour l'état des lieux
        $etatLieux->setSignatureClient($filename);
        $etatLieux->setStatus('signe'); // Mettre à jour le statut
        
        $entityManager->flush();

        // Envoyer un email de confirmation (optionnel)
        $this->envoyerEmailConfirmationSignature($etatLieux, $user);

        return $this->json([
            'success' => true,
            'message' => 'Signature enregistrée avec succès'
        ]);

    } catch (\Exception $e) {
        return $this->json([
            'success' => false,
            'message' => 'Erreur lors de la signature: ' . $e->getMessage()
        ], 500);
    }
}



// Méthode pour envoyer un email de confirmation (optionnelle)
private function envoyerEmailConfirmationSignature(ETATLIEUX $etatLieux, User $user): void
{
    // Implémentez l'envoi d'email ici si nécessaire
    // Utilisez le service Mailer de Symfony
}

// ROUTES POUR LA GESTION DES AVIS
#[Route('/avis/nouveau', name: 'app_avis_new', methods: ['POST'])]
public function newAvis(Request $request, EntityManagerInterface $entityManager): JsonResponse
{
    $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
    
    $user = $this->getUser();
    
    try {
        // DEBUG: Voir ce qui est reçu
        $data = $request->request->all();
        $rawContent = $request->getContent();
        
        error_log('📥 Données reçues: ' . print_r($data, true));
        error_log('📥 Contenu brut: ' . $rawContent);
        error_log('📥 Headers: ' . print_r($request->headers->all(), true));

        // Essayer différentes méthodes pour récupérer les données
        if (empty($data)) {
            $data = json_decode($rawContent, true) ?? [];
            error_log('📥 Données JSON: ' . print_r($data, true));
        }

        // Validation des données obligatoires avec messages plus précis
        if (empty($data['commentaire'])) {
            error_log('❌ Commentaire manquant');
            return new JsonResponse([
                'success' => false,
                'message' => 'Le commentaire est obligatoire'
            ], 400);
        }

        if (empty($data['note'])) {
            error_log('❌ Note manquante');
            return new JsonResponse([
                'success' => false,
                'message' => 'La note est obligatoire'
            ], 400);
        }

        // Debug des valeurs
        error_log('📝 Commentaire: ' . $data['commentaire']);
        error_log('⭐ Note: ' . $data['note']);

        // Validation de la note
        $note = (int) $data['note'];
        if ($note < 1 || $note > 5) {
            return new JsonResponse([
                'success' => false,
                'message' => 'La note doit être comprise entre 1 et 5'
            ], 400);
        }

        // Créer le nouvel avis
        $avis = new AVIS();
        $avis->setUser($user);
        $avis->setCommentaire($data['commentaire']);
        $avis->setNote((string) $note);
        $avis->setDateAvis(date('Y-m-d H:i:s'));
        $avis->setStatut('en_attente');

        $entityManager->persist($avis);
        $entityManager->flush();

        error_log('✅ Avis créé avec ID: ' . $avis->getId());

        return new JsonResponse([
            'success' => true,
            'message' => 'Votre avis a été publié avec succès! Il sera visible après modération.',
            'avis_id' => $avis->getId()
        ]);

    } catch (\Exception $e) {
        error_log('❌ Erreur création avis: ' . $e->getMessage());
        error_log('❌ Stack trace: ' . $e->getTraceAsString());
        
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors de la publication de l\'avis: ' . $e->getMessage()
        ], 500);
    }
}


#[Route('/avis/{id}/details', name: 'app_avis_details', methods: ['GET'])]
public function getAvisDetails(int $id, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $avis = $entityManager->getRepository(AVIS::class)->find($id);
        
        if (!$avis) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Avis non trouvé'
            ], 404);
        }

        // Vérifier que l'utilisateur peut voir cet avis
        $user = $this->getUser();
        if ($avis->getUser()->getId() !== $user->getId() && !$this->isGranted('ROLE_ADMIN')) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé'
            ], 403);
        }

        $data = [
            'id' => $avis->getId(),
            'commentaire' => $avis->getCommentaire(),
            'note' => $avis->getNote(),
            'date_avis' => $avis->getDateAvis(),
            'statut' => $avis->getStatut(),
            'reponse_agence' => $avis->getReponseAgence(),
            'date_reponse' => $avis->getDateReponse() ? $avis->getDateReponse()->format('Y-m-d') : null
        ];

        return new JsonResponse([
            'success' => true,
            'avis' => $data
        ]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors du chargement des détails: ' . $e->getMessage()
        ], 500);
    }
}


#[Route('/avis/{id}/modifier', name: 'app_avis_edit', methods: ['POST'])]
public function editAvis(int $id, Request $request, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $avis = $entityManager->getRepository(AVIS::class)->find($id);
        
        if (!$avis) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Avis non trouvé'
            ], 404);
        }

        // Vérifier que l'utilisateur peut modifier cet avis
        $user = $this->getUser();
        if ($avis->getUser()->getId() !== $user->getId()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé'
            ], 403);
        }

        // Vérifier que l'avis peut être modifié (seulement en attente)
        if ($avis->getStatut() !== 'en_attente') {
            return new JsonResponse([
                'success' => false,
                'message' => 'Cet avis ne peut plus être modifié'
            ], 400);
        }

        $data = $request->request->all();

        // Validation des données
        if (empty($data['commentaire']) || empty($data['note'])) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Le commentaire et la note sont obligatoires'
            ], 400);
        }

        $note = (int) $data['note'];
        if ($note < 1 || $note > 5) {
            return new JsonResponse([
                'success' => false,
                'message' => 'La note doit être comprise entre 1 et 5'
            ], 400);
        }

        // Mettre à jour l'avis
        $avis->setCommentaire($data['commentaire']);
        $avis->setNote((string) $note);
        $avis->setDateAvis(date('Y-m-d H:i:s')); // Mettre à jour la date de modification

        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'message' => 'Avis modifié avec succès',
            'avis' => [
                'id' => $avis->getId(),
                'commentaire' => $avis->getCommentaire(),
                'note' => $avis->getNote()
            ]
        ]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors de la modification: ' . $e->getMessage()
        ], 500);
    }
}

#[Route('/avis/{id}/delete', name: 'app_avis_delete', methods: ['POST'])]
public function deleteAvis(int $id, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $avis = $entityManager->getRepository(AVIS::class)->find($id);
        
        if (!$avis) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Avis non trouvé'
            ], 404);
        }

        // Vérifier que l'utilisateur peut supprimer cet avis
        $user = $this->getUser();
        if ($avis->getUser()->getId() !== $user->getId()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé'
            ], 403);
        }

        // Vérifier que l'avis peut être supprimé (seulement en attente)
        if ($avis->getStatut() !== 'en_attente') {
            return new JsonResponse([
                'success' => false,
                'message' => 'Cet avis ne peut plus être supprimé'
            ], 400);
        }

        $entityManager->remove($avis);
        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'message' => 'Avis supprimé avec succès'
        ]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
        ], 500);
    }
}

    #[Route('/site/vehicule_location', name: 'app_vehicule_location')]
    public function vehicule_location(
        PaginatorInterface $paginator,
        Request $request
    ): Response
    {    
        // Récupérer tous les véhicules
        $qb = $this->entityManager->createQueryBuilder();
        $query = $qb->select('v')
            ->from(Vehicule::class, 'v')
            ->where('v.statut = :statut')
        ->setParameter('statut', 'disponible')
        ->orderBy('v.id', 'DESC')
            ->getQuery();
        
        $vehicules = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            6
        );
        
        // Récupérer toutes les catégories depuis la base de données
        $categories = $this->entityManager->getRepository(Category::class)->findAll();
        
        return $this->render('site/vehicule.html.twig', [
            'controller_name' => 'SiteController',
            'vehicules' => $vehicules,
            'categories' => $categories,
        ]);
    }
    
    
    #[Route('/carburant/declare', name: 'app_carburant_declare', methods: ['POST'])]
public function declareCarburantIncident(Request $request, EntityManagerInterface $entityManager): JsonResponse
{
    $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
    
    $user = $this->getUser();
    
    try {
        $data = json_decode($request->getContent(), true);
        
        // Validation des données obligatoires
        if (empty($data['reservation_id']) || empty($data['niveau_carburant']) || empty($data['date'])) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Les champs réservation, niveau carburant et date sont obligatoires'
            ], 400);
        }

        // Vérifier que la réservation appartient à l'utilisateur
        $reservation = $entityManager->getRepository(Reservation::class)->find($data['reservation_id']);
        if (!$reservation || $reservation->getUser()->getId() !== $user->getId()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Réservation non trouvée ou non autorisée'
            ], 400);
        }

        // Créer un nouvel incident pour le carburant
        $incident = new Incident();
        $incident->setUser($user);
        $incident->setReservation($reservation);
        $incident->setVehicule($reservation->getVehicule());
        $incident->setDate(new \DateTime($data['date']));
        $incident->setDetail("Problème de carburant: " . ($data['details'] ?? 'Niveau anormal'));
        $incident->setStatut('déclaré');
        $incident->setGravite($data['gravite'] ?? 'mineur');
        $incident->setLieu($data['lieu'] ?? '');
        $incident->setKilometrage($data['kilometrage'] ?? null);
        $incident->setUpdatedAt(new \DateTime());

        // Générer un numéro d'incident unique
        $numeroIncident = 'CARB-' . date('Ymd') . '-' . uniqid();
        $incident->setNumeroIncident($numeroIncident);

        // Stocker les informations spécifiques au carburant
        $niveauCarburant = $data['niveau_carburant'];
        $photos = $data['photos'] ?? [];
        
        // Vous pouvez stocker ces informations dans un champ dédié ou utiliser le champ existant
        $incident->setPhoto($photos);

        $entityManager->persist($incident);
        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'message' => 'Incident carburant déclaré avec succès',
            'incident_id' => $incident->getId(),
            'numero_incident' => $numeroIncident
        ]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors de la déclaration de l\'incident carburant: ' . $e->getMessage()
        ], 500);
    }
}
#[Route('/api/carburant/declarer', name: 'api_carburant_declarer', methods: ['POST'])]
public function declarer(
    Request $request,
    EntityManagerInterface $em,
    ReservationRepository $reservationRepo,
    ValidatorInterface $validator
): JsonResponse {
    // lire JSON
    $payload = json_decode($request->getContent(), true) ?? [];

    // --- 1) Récupérer la réservation
    $reservationId = (int) ($payload['reservation_id'] ?? 0);
    $reservation = $reservationRepo->find($reservationId);
    if (!$reservation) {
        return $this->json(['success' => false, 'message' => 'Réservation introuvable'], 400);
    }

    // --- 2) Normaliser le type
    $typeRaw = (string) ($payload['type'] ?? 'declaration');
    $typeMap = [
        'declaration'         => 'declaration',
        'plein'               => 'plein',
        'appoint'             => 'appoint',
        'controle'            => 'controle',
        // mapping depuis le front
        'plein_depart'        => 'plein',
        'plein_retour'        => 'plein',
        'plein_intermediaire' => 'appoint',
    ];
    $type = $typeMap[$typeRaw] ?? 'declaration';

    // --- 3) Convertir la date avec le fuseau horaire de La Réunion (UTC+4)
    try {
        $dateStr = (string) ($payload['date'] ?? null);
        if (!$dateStr) {
            return $this->json(['success' => false, 'message' => 'La date est obligatoire'], 400);
        }
        
        // Créer la date avec le fuseau horaire de La Réunion
        $reunionTimezone = new \DateTimeZone('Indian/Reunion');
        $date = \DateTime::createFromFormat('Y-m-d\TH:i', $dateStr, $reunionTimezone);
        
        if (!$date) {
            // Essayer un autre format si nécessaire
            $date = new \DateTime($dateStr, $reunionTimezone);
        }
        
    } catch (\Throwable $e) {
        return $this->json(['success' => false, 'message' => 'Format de date invalide'], 400);
    }

    // --- 4) Lire/normaliser les nombres
    $niveau       = isset($payload['niveau_carburant']) ? (float) $payload['niveau_carburant'] : null;
    $kilometrage  = isset($payload['kilometrage']) ? (int) $payload['kilometrage'] : null;
    $quantite     = array_key_exists('quantite', $payload) ? ($payload['quantite'] !== null ? (float) $payload['quantite'] : null) : null;
    $prixLitre    = array_key_exists('prix_litre', $payload) ? ($payload['prix_litre'] !== null ? (float) $payload['prix_litre'] : null) : null;
    $commentaire  = $payload['commentaire'] ?? null;

    // --- 5) Construire l'entité
    $carb = new Carburant();
    $carb->setReservation($reservation)
         ->setDate($date)
         ->setType($type)
         ->setNiveauCarburant($niveau)
         ->setKilometrage($kilometrage)
         ->setQuantite($quantite)
         ->setCommentaire($commentaire);

    // Calculer le coût total si possible
    if ($quantite !== null && $prixLitre !== null) {
        $carb->setCoutTotal(round($quantite * $prixLitre, 2));
    } else {
        // si tu envoies directement un cout_total côté front, tu peux l'accepter :
        if (array_key_exists('cout_total', $payload) && $payload['cout_total'] !== null) {
            $carb->setCoutTotal((float) $payload['cout_total']);
        } else {
            $carb->setCoutTotal(null);
        }
    }

    // --- 6) Validation Symfony
    $errors = $validator->validate($carb);
    if (count($errors) > 0) {
        $messages = [];
        foreach ($errors as $violation) {
            $messages[] = $violation->getPropertyPath() . ' : ' . $violation->getMessage();
        }
        return $this->json(['success' => false, 'message' => implode(' | ', $messages)], 400);
    }

    // --- 7) Persistance
    $em->persist($carb);
    $em->flush();

    // --- 8) Rafraîchir l'affichage des cartes carburant
    $this->refreshCarburantDisplay($reservationId);

    return $this->json([
        'success' => true,
        'message' => 'Déclaration enregistrée',
        'data' => [
            'id' => $carb->getId(),
            'niveau_carburant' => $carb->getNiveauCarburant(),
            'kilometrage' => $carb->getKilometrage(),
            'date' => $carb->getDate()->format('d/m/Y H:i'),
        ],
    ]);
}

// Nouvelle méthode pour rafraîchir l'affichage
private function refreshCarburantDisplay(int $reservationId): void
{
    // Cette méthode peut être utilisée pour déclencher une mise à jour
    // des statistiques carburant après une nouvelle déclaration
    // Vous pouvez y ajouter de la logique de cache ou de notification si nécessaire
}


private function validateCarburant(Carburant $carburant): array
{
    $errors = [];
    
    // Validation manuelle des règles métier
    if ($carburant->getNiveauCarburant() !== null && ($carburant->getNiveauCarburant() < 0 || $carburant->getNiveauCarburant() > 100)) {
        $errors[] = 'Le niveau de carburant doit être entre 0 et 100%';
    }
    
    if ($carburant->getKilometrage() !== null && $carburant->getKilometrage() < 0) {
        $errors[] = 'Le kilométrage ne peut pas être négatif';
    }
    
    if ($carburant->getQuantite() !== null && $carburant->getQuantite() < 0) {
        $errors[] = 'La quantité ne peut pas être négative';
    }
    
    if ($carburant->getCoutTotal() !== null && $carburant->getCoutTotal() < 0) {
        $errors[] = 'Le coût total ne peut pas être négatif';
    }
    
    return $errors;
}

#[Route('/carburant/historique-reservation/{reservationId}', name: 'app_carburant_historique_reservation', methods: ['GET'])]
public function getHistoriqueCarburantReservation(int $reservationId, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $reservation = $entityManager->getRepository(Reservation::class)->find($reservationId);
        
        if (!$reservation) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Réservation non trouvée'
            ], 404);
        }

        // Vérifier les permissions
        $user = $this->getUser();
        if ($reservation->getUser()->getId() !== $user->getId()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé'
            ], 403);
        }

        // Récupérer l'historique carburant trié par date
        $historique = $entityManager->getRepository(Carburant::class)
            ->findBy(
                ['reservation' => $reservation],
                ['date' => 'DESC']
            );

        $data = [];
        foreach ($historique as $carburant) {
            $data[] = [
                'id' => $carburant->getId(),
                'type' => $carburant->getType(),
                'date' => $carburant->getDate()->format('d/m/Y H:i'),
                'niveau_carburant' => $carburant->getNiveauCarburant(),
                'kilometrage' => $carburant->getKilometrage(),
                'quantite' => $carburant->getQuantite(),
                'prix_litre' => $carburant->getPrixAuLitre(),
                'cout_total' => $carburant->getCoutTotal(),
                'commentaire' => $carburant->getCommentaire()
            ];
        }

        return new JsonResponse([
            'success' => true,
            'historique' => $data,
            'total_declarations' => count($data)
        ]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors du chargement de l\'historique: ' . $e->getMessage()
        ], 500);
    }
}

#[Route('/carburant/historique/{reservationId}', name: 'app_carburant_historique', methods: ['GET'])]
public function getHistoriqueCarburant(int $reservationId, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $reservation = $entityManager->getRepository(Reservation::class)->find($reservationId);
        
        if (!$reservation) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Réservation non trouvée'
            ], 404);
        }

        // Vérifier les permissions
        $user = $this->getUser();
        if ($reservation->getUser()->getId() !== $user->getId()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé'
            ], 403);
        }

        // Récupérer l'historique carburant
        $historique = $entityManager->getRepository(Carburant::class)
            ->findBy(['reservation' => $reservation], ['date' => 'DESC']);

        $data = [];
        foreach ($historique as $carburant) {
            $data[] = [
                'id' => $carburant->getId(),
                'type' => $carburant->getType(),
                'date' => $carburant->getDate()->format('Y-m-d H:i:s'),
                'niveau_carburant' => $carburant->getNiveauCarburant(),
                'kilometrage' => $carburant->getKilometrage(),
                'quantite' => $carburant->getQuantite(),
                'prix_litre' => $carburant->getPrixAuLitre(),
                'cout_total' => $carburant->getCoutTotal(),
                'commentaire' => $carburant->getCommentaire()
            ];
        }

        return new JsonResponse([
            'success' => true,
            'historique' => $data
        ]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors du chargement de l\'historique: ' . $e->getMessage()
        ], 500);
    }
}


#[Route('/carburant/statistiques/{reservationId}', name: 'app_carburant_statistiques', methods: ['GET'])]
public function getStatistiquesCarburant(int $reservationId, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $reservation = $entityManager->getRepository(Reservation::class)->find($reservationId);
        
        if (!$reservation) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Réservation non trouvée'
            ], 404);
        }

        // Vérifier les permissions
        $user = $this->getUser();
        if ($reservation->getUser()->getId() !== $user->getId()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé'
            ], 403);
        }

        // Récupérer les données carburant pour calculer les statistiques
        $carburantData = $entityManager->getRepository(Carburant::class)
            ->findBy(['reservation' => $reservation]);

        // Calculer les statistiques
        $statistiques = $this->calculerStatistiquesCarburant($carburantData, $reservation);

        return new JsonResponse([
            'success' => true,
            'statistiques' => $statistiques
        ]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors du chargement des statistiques: ' . $e->getMessage()
        ], 500);
    }
}

private function calculerStatistiquesCarburant(array $carburantData, Reservation $reservation): array
{
    $totalCarburant = 0;
    $totalCout = 0;
    $distanceParcourue = 0;
    $dernierKilometrage = 0;
    $premierKilometrage = null;

    foreach ($carburantData as $carburant) {
        if ($carburant->getQuantite()) {
            $totalCarburant += $carburant->getQuantite();
        }
        if ($carburant->getCoutTotal()) {
            $totalCout += $carburant->getCoutTotal();
        }
        
        // Trouver le premier et dernier kilométrage
        if ($carburant->getKilometrage()) {
            if ($premierKilometrage === null) {
                $premierKilometrage = $carburant->getKilometrage();
            }
            $dernierKilometrage = max($dernierKilometrage, $carburant->getKilometrage());
        }
    }

    // Calculer la distance parcourue
    if ($premierKilometrage && $dernierKilometrage) {
        $distanceParcourue = $dernierKilometrage - $premierKilometrage;
    }

    // Calculer la consommation moyenne
    $consommationMoyenne = 0;
    if ($distanceParcourue > 0 && $totalCarburant > 0) {
        $consommationMoyenne = ($totalCarburant / $distanceParcourue) * 100;
    }

    return [
        'distance_parcourue' => $distanceParcourue,
        'carburant_consomme' => $totalCarburant,
        'consommation_moyenne' => round($consommationMoyenne, 2),
        'cout_total' => $totalCout,
        'niveau_actuel' => $this->getNiveauCarburantActuel($carburantData),
        'nombre_pleins' => count(array_filter($carburantData, fn($c) => $c->getType() === 'plein'))
    ];
}

private function getNiveauCarburantActuel(array $carburantData): int
{
    if (empty($carburantData)) {
        return 0;
    }

    // Trier par date décroissante et retourner le niveau le plus récent
    usort($carburantData, fn($a, $b) => $b->getDateDeclaration() <=> $a->getDateDeclaration());
    
    return $carburantData[0]->getNiveauCarburant() ?? 0;
}


    #[Route('/juridique', name: 'app_juridique')]
    public function juridique(): Response
    {
        return $this->render('site/juridique.html.twig', [
            'controller_name' => 'SiteController',
        ]);
    }
    
    #[Route('/apropos', name: 'app_apropos')]
    public function apropos(): Response
    {
        return $this->render('site/apropos.html.twig', [
            'controller_name' => 'SiteController',
        ]);
    }

    #[Route('/paiement/{id}', name: 'app_paiement')]
    public function paiement(int $id): Response
    {
        // Rediriger simplement vers la route Stripe existante
        return $this->redirectToRoute('app_paiement_stripe', ['reservationId' => $id]);
    }

    #[Route('/site/reservation/{id}', name: 'app_reservation_vehicule')]
    public function reservation(
        Vehicule $vehicule,
        Request $request
    ): Response
    {   
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        // Vérifier si c'est une redirection après paiement réussi
        $session = $request->getSession();
        $paiementSuccessData = $session->get('paiement_success');
        $reservationSuccess = null;
        
        if ($paiementSuccessData) {
            $session->remove('paiement_success');
            $reservationSuccess = $this->entityManager->getRepository(Reservation::class)->find($paiementSuccessData['reservation_id']);
            if ($reservationSuccess && $reservationSuccess->getUser() === $this->getUser()) {
                $message = '✅ Paiement confirmé ! Votre réservation a été validée. Numéro: ' . $reservationSuccess->getNumeroReservation();
                $this->addFlash('success', $message);
            }
        }

        // Récupérer les dates indisponibles pour ce véhicule
        $unavailableDates = $this->getUnavailableDatesForVehicle($vehicule);

        // Véhicules similaires
        $similarVehicles = $this->entityManager->getRepository(Vehicule::class)
            ->createQueryBuilder('v')
            ->andWhere('v.marque = :marque')
            ->andWhere('v.id != :currentId')
            ->andWhere('v.statut = :statut')
            ->setParameter('marque', $vehicule->getMarque())
            ->setParameter('currentId', $vehicule->getId())
            ->setParameter('statut', 'disponible')
            ->setMaxResults(6)
            ->getQuery()
            ->getResult();

        $reservation = new Reservation();
        $reservation->setVehicule($vehicule);
        $reservation->setUser($this->getUser());
        $reservation->setDateReservation(new \DateTime());
        $reservation->setStatut('en_attente');

        $form = $this->createForm(ReservationType::class, $reservation, [
            'mode_public' => true,
            'user' => $this->getUser(),
            'vehicule' => $vehicule
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Vérifier la disponibilité des dates sélectionnées
                $dateDebut = $reservation->getDateDebut();
                $dateFin = $reservation->getDateFin();
                
                // Vérifier les conflits de réservation
                if ($this->hasReservationConflict($vehicule, $dateDebut, $dateFin)) {
                    $this->addFlash('error', 'Certaines dates sélectionnées sont déjà réservées. Veuillez choisir d\'autres dates.');
                } else {
                    $prixTotal = $this->calculerPrixTotal($reservation);
                    $reservation->setPrixTotal((string)$prixTotal);
                    $reservation->setPrixLocation((string)$prixTotal);

                    $date = date('dmy');

// Génère un identifiant unique (par exemple, un numéro incrémental ou un identifiant unique basé sur uniqid)
 static $compteur = 0;

    // Incrémenter l'ID
    $compteur++;

    // Formater le numéro de réservation avec l'ID incrémenté
    $numeroReservation = 'RES-' . $date . '-' . str_pad($compteur, 3, '0', STR_PAD_LEFT);


// Assigne à ton objet reservation
$reservation->setNumeroReservation($numeroReservation);

                    // Sauvegarder la réservation en attente de paiement
                    $reservation->setStatut('en_attente_paiement');
                    $this->entityManager->persist($reservation);
                    $this->entityManager->flush();

                    // Rediriger vers la page de paiement Stripe
                    return $this->redirectToRoute('app_paiement_stripe', [
                        'reservationId' => $reservation->getId()
                    ]);
                }
                
            } catch (\Exception $e) {
                $this->addFlash('error', 'Une erreur est survenue lors de la réservation : ' . $e->getMessage());
            }
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            $errors = [];
            foreach ($form->getErrors(true) as $error) {
                $errors[] = $error->getMessage();
            }
            $this->addFlash('error', 'Veuillez corriger les erreurs dans le formulaire: ' . implode(', ', $errors));
        }

        return $this->render('site/reservation.html.twig', [
            'controller_name' => 'SiteController',
            'user' => $this->getUser(),
            'vehicule' => $vehicule,
            'similarVehicles' => $similarVehicles,
            'form' => $form->createView(),
            'unavailableDates' => $unavailableDates,
            'stripe_public_key' => $_ENV['STRIPE_PUBLIC_KEY'] ?? '',
            'reservation_success' => $reservationSuccess,
        ]);
    }

    /**
     * Récupère toutes les dates indisponibles pour un véhicule donné
     */
    private function getUnavailableDatesForVehicle(Vehicule $vehicule): array
    {
        $unavailableDates = [];
        
        // Récupérer toutes les réservations confirmées ou en cours pour ce véhicule
        $reservations = $this->entityManager->getRepository(Reservation::class)
            ->createQueryBuilder('r')
            ->where('r.vehicule = :vehicule')
            ->andWhere('r.statut IN (:statuts)')
            ->setParameter('vehicule', $vehicule)
            ->setParameter('statuts', ['confirmée', 'en_cours', 'terminee'])
            ->getQuery()
            ->getResult();

        foreach ($reservations as $reservation) {
            $dateDebut = $reservation->getDateDebut();
            $dateFin = $reservation->getDateFin();
            
            if ($dateDebut && $dateFin) {
                // Créer un intervalle de dates entre le début et la fin
                $interval = new \DateInterval('P1D');
                $dateFinModifiee = (clone $dateFin)->modify('+1 day');
                $dateRange = new \DatePeriod($dateDebut, $interval, $dateFinModifiee);
                
                // Ajouter chaque date de l'intervalle aux dates indisponibles
                foreach ($dateRange as $date) {
                    $unavailableDates[] = $date->format('Y-m-d');
                }
            }
        }
        
        // Supprimer les doublons et trier
        $unavailableDates = array_unique($unavailableDates);
        sort($unavailableDates);
        
        return $unavailableDates;
    }

  

    private function calculerPrixTotal(Reservation $reservation): float
    {
        $vehicule = $reservation->getVehicule();
        
        $dateDebut = $reservation->getDateDebut();
        $dateFin = $reservation->getDateFin();
        
        if (!$dateDebut || !$dateFin) {
            return 0.0;
        }
        
        $interval = $dateDebut->diff($dateFin);
        $nombreJours = $interval->days;
        
        if ($nombreJours === 0) {
            $nombreJours = 1;
        }
        
        $prixJour = $vehicule->getPrixJour() ? (float) $vehicule->getPrixJour() : 0.0;
        $prixBase = $prixJour * $nombreJours;
        
        $prixOptions = 0;
        if (method_exists($reservation, 'getRESERVATIONOPTIONs')) {
            foreach ($reservation->getRESERVATIONOPTIONs() as $option) {
                $prixOptions += $option->getPrix() * $nombreJours;
            }
        }
        
        $prixTotal = $prixBase + $prixOptions;
        
        // Appliquer les remises pour les locations longues durées
        if ($nombreJours >= 30) {
            $prixTotal *= 0.85; // 15% de réduction
        } elseif ($nombreJours >= 7) {
            $prixTotal *= 0.90; // 10% de réduction
        }
        
        return round($prixTotal, 2);
    }

  

    /**
     * Vérifie s'il y a un conflit de réservation pour les dates sélectionnées
     * Méthode robuste inspirée des systèmes de réservation professionnels
     */
    private function hasReservationConflict(Vehicule $vehicule, ?\DateTimeInterface $dateDebut, ?\DateTimeInterface $dateFin): bool
    {
        if (!$dateDebut || !$dateFin) {
            return false;
        }
        
        // Vérifier les réservations qui se chevauchent
        $conflictingReservations = $this->entityManager->getRepository(Reservation::class)
            ->createQueryBuilder('r')
            ->where('r.vehicule = :vehicule')
            ->andWhere('r.statut IN (:statuts)')
            ->andWhere('(r.date_debut  BETWEEN :startDate AND :endDate OR r.date_fin  BETWEEN :startDate AND :endDate) OR (:startDate BETWEEN r.date_debut  AND r.date_fin)')
            ->setParameter('vehicule', $vehicule)
            ->setParameter('statuts', ['confirmée', 'en_cours'])
            ->setParameter('startDate', $dateDebut->format('Y-m-d'))
            ->setParameter('endDate', $dateFin->format('Y-m-d'))
            ->getQuery()
            ->getResult();

        return count($conflictingReservations) > 0;
    }

   

    #[Route('/paiement/stripe/{reservationId}', name: 'app_paiement_stripe')]
    public function paiementStripe(int $reservationId): Response
    {
        $reservation = $this->entityManager->getRepository(Reservation::class)->find($reservationId);
        
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation non trouvée');
        }

        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Accès non autorisé');
        }

        \Stripe\Stripe::setApiKey($_ENV['STRIPE_SECRET_KEY']);

        try {
            $session = \Stripe\Checkout\Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'eur',
                        'product_data' => [
                            'name' => $reservation->getVehicule()->getMarque() . ' ' . $reservation->getVehicule()->getModele(),
                            'description' => 'Réservation du ' . $reservation->getDateDebut()->format('d/m/Y') . ' au ' . $reservation->getDateFin()->format('d/m/Y'),
                        ],
                        'unit_amount' => (int)($reservation->getPrixTotal() * 100),
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => $this->generateUrl('app_paiement_success', ['reservationId' => $reservationId], UrlGeneratorInterface::ABSOLUTE_URL),
                'cancel_url' => $this->generateUrl('app_paiement_cancel', ['reservationId' => $reservationId], UrlGeneratorInterface::ABSOLUTE_URL),
                'customer_email' => $this->getUser()->getEmail(),
                'metadata' => [
                    'reservation_id' => $reservationId
                ]
            ]);

            return $this->redirect($session->url);
            
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la création de la session de paiement: ' . $e->getMessage());
            return $this->redirectToRoute('app_reservation_vehicule', ['id' => $reservation->getVehicule()->getId()]);
        }
    }

    #[Route('/paiement/success/{reservationId}', name: 'app_paiement_success')]
    public function paiementSuccess(int $reservationId, Request $request): Response
    {
        $reservation = $this->entityManager->getRepository(Reservation::class)->find($reservationId);
        
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation non trouvée');
        }

        // Mettre à jour le statut de la réservation
        $reservation->setStatut('confirmée');
        
        // Utiliser la méthode correcte pour la date de paiement
        if (method_exists($reservation, 'setDatePaiement')) {
            $reservation->setDatePaiement(new \DateTime());
        }
        
        $this->entityManager->flush();

        // Envoyer l'email de confirmation et capturer le résultat
        $emailSent = false;
        try {
            $this->emailService->sendReservationConfirmation($reservation, $reservation->getUser());
            $emailSent = true;
        } catch (\Exception $e) {
            // Logger l'erreur mais ne pas bloquer le processus
            error_log('Erreur envoi email: ' . $e->getMessage());
        }

        // Stocker les informations de succès dans la session
        $session = $request->getSession();
        $session->set('paiement_success', [
            'reservation_id' => $reservationId,
            'numero_reservation' => $reservation->getNumeroReservation(),
            'email_sent' => $emailSent
        ]);

        // Rediriger vers la page de réservation
        return $this->redirectToRoute('app_reservation_vehicule', [
            'id' => $reservation->getVehicule()->getId()
        ]);
    }

    #[Route('/paiement/cancel/{reservationId}', name: 'app_paiement_cancel')]
    public function paiementCancel(int $reservationId): Response
    {
        $reservation = $this->entityManager->getRepository(Reservation::class)->find($reservationId);
        
        if ($reservation) {
            $this->addFlash('warning', 'Paiement annulé. Vous pouvez réessayer.');
            return $this->redirectToRoute('app_reservation_vehicule', ['id' => $reservation->getVehicule()->getId()]);
        }

        return $this->redirectToRoute('app_site');
    }

   
    
    #[Route('/reservation/details/{id}', name: 'app_reservation_details', methods: ['GET'])]
    public function getReservationDetails(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $reservation = $entityManager->getRepository(Reservation::class)->find($id);
            
            if (!$reservation) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Réservation non trouvée'
                ], 404);
            }

            // Vérifier que l'utilisateur peut voir cette réservation
            $user = $this->getUser();
            if ($reservation->getUser()->getId() !== $user->getId() && !$this->isGranted('ROLE_ADMIN')) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Accès non autorisé'
                ], 403);
            }

            $data = [
                'id' => $reservation->getId(),
                'numeroReservation' => $reservation->getNumeroReservation(),
                'statut' => $reservation->getStatut(),
                'prixTotal' => $reservation->getPrixTotal(),
                'dateDebut' => $reservation->getDateDebut()->format('Y-m-d'),
                'dateFin' => $reservation->getDateFin()->format('Y-m-d'),
                'dateReservation' => $reservation->getDateReservation()->format('Y-m-d H:i:s'),
                'lieuDepart' => $reservation->getLieuDepart(),
                'lieuRetour' => $reservation->getLieuRetour(),
                'vehicule' => [
                    'marque' => $reservation->getVehicule() ? $reservation->getVehicule()->getMarque() : 'Non spécifié',
                    'modele' => $reservation->getVehicule() ? $reservation->getVehicule()->getModele() : 'Non spécifié',
                    'immatriculation' => $reservation->getVehicule() ? $reservation->getVehicule()->getImmatriculation() : 'N/A'
                ],
                'user' => [
                    'nom' => $reservation->getUser()->getNom(),
                    'prenom' => $reservation->getUser()->getPrenom(),
                    'email' => $reservation->getUser()->getEmail()
                ]
            ];

            return new JsonResponse([
                'success' => true,
                'reservation' => $data
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du chargement des détails: ' . $e->getMessage()
            ], 500);
        }
    }

  #[Route('/reservation/modify/{id}', name: 'app_reservation_modify', methods: ['POST'])]
public function modifyReservation(int $id, Request $request, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $reservation = $entityManager->getRepository(Reservation::class)->find($id);
        
        if (!$reservation) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Réservation non trouvée'
            ], 404);
        }

        // Vérifier les permissions
        $user = $this->getUser();
        if ($reservation->getUser()->getId() !== $user->getId()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé'
            ], 403);
        }

        // Vérifier que la réservation peut être modifiée
        if (!in_array($reservation->getStatut(), ['en_attente_paiement', 'confirmée'])) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Cette réservation ne peut plus être modifiée'
            ], 400);
        }

        // Récupérer les données depuis FormData
        $data = $request->request->all();
        $modificationLieuxSeulement = filter_var($data['modificationLieuxSeulement'] ?? false, FILTER_VALIDATE_BOOLEAN);

        // Si c'est une modification après paiement, on ne change que les lieux
        if ($modificationLieuxSeulement && $reservation->getStatut() === 'confirmée') {
            // Validation des lieux seulement
            if (empty($data['lieuDepart']) || empty($data['lieuRetour'])) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Les lieux de départ et retour sont obligatoires'
                ], 400);
            }

            // Mettre à jour seulement les lieux
            $reservation->setLieuDepart($data['lieuDepart']);
            $reservation->setLieuRetour($data['lieuRetour']);

            $entityManager->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Lieux de réservation modifiés avec succès',
                'reservation' => [
                    'id' => $reservation->getId(),
                    'lieuDepart' => $reservation->getLieuDepart(),
                    'lieuRetour' => $reservation->getLieuRetour()
                ]
            ]);
        }

        // Sinon, modification normale (avant paiement)
        // Validation des données pour modification complète
        if (empty($data['dateDebut']) || empty($data['dateFin'])) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Les dates sont obligatoires'
            ], 400);
        }

        $dateDebut = new \DateTime($data['dateDebut']);
        $dateFin = new \DateTime($data['dateFin']);

        // Validation des dates
        if ($dateDebut >= $dateFin) {
            return new JsonResponse([
                'success' => false,
                'message' => 'La date de fin doit être après la date de début'
            ], 400);
        }

        if ($dateDebut < new \DateTime()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'La date de début ne peut pas être dans le passé'
            ], 400);
        }

        // Vérifier la disponibilité du véhicule pour les nouvelles dates
        $vehicule = $reservation->getVehicule();
        if ($vehicule) {
            $existingReservation = $entityManager->getRepository(Reservation::class)
                ->findOverlappingReservation($vehicule->getId(), $dateDebut, $dateFin, $id);

            if ($existingReservation) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Le véhicule n\'est pas disponible pour ces dates'
                ], 400);
            }
        }

        // Mettre à jour la réservation complète
        $reservation->setDateDebut($dateDebut);
        $reservation->setDateFin($dateFin);
        $reservation->setLieuDepart($data['lieuDepart'] ?? $reservation->getLieuDepart());
        $reservation->setLieuRetour($data['lieuRetour'] ?? $reservation->getLieuRetour());

        // Recalculer le prix si le véhicule a un prix journalier
        if ($vehicule && method_exists($vehicule, 'getPrixJour')) {
            $jours = $dateDebut->diff($dateFin)->days;
            $prixJour = $vehicule->getPrixJour() ? (float) $vehicule->getPrixJour() : 0.0;
            $nouveauPrix = $jours * $prixJour;
            $reservation->setPrixTotal((string) $nouveauPrix);
        }

        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'message' => 'Réservation modifiée avec succès',
            'reservation' => [
                'id' => $reservation->getId(),
                'dateDebut' => $reservation->getDateDebut()->format('Y-m-d'),
                'dateFin' => $reservation->getDateFin()->format('Y-m-d'),
                'prixTotal' => $reservation->getPrixTotal(),
                'lieuDepart' => $reservation->getLieuDepart(),
                'lieuRetour' => $reservation->getLieuRetour()
            ]
        ]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors de la modification: ' . $e->getMessage()
        ], 500);
    }
}

    #[Route('/reservation/cancel/{id}', name: 'app_reservation_cancel', methods: ['POST'])]
    public function cancelReservation(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $reservation = $entityManager->getRepository(Reservation::class)->find($id);
            
            if (!$reservation) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Réservation non trouvée'
                ], 404);
            }

            // Vérifier les permissions
            $user = $this->getUser();
            if ($reservation->getUser()->getId() !== $user->getId()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Accès non autorisé'
                ], 403);
            }

            // Vérifier que la réservation peut être annulée
            $statutsAnnulables = ['en_attente_paiement', 'confirmée'];
            if (!in_array($reservation->getStatut(), $statutsAnnulables)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Cette réservation ne peut pas être annulée'
                ], 400);
            }

            // Vérifier si l'annulation est trop proche de la date de début
            $now = new \DateTime();
            $dateDebut = $reservation->getDateDebut();
            $diff = $now->diff($dateDebut);

            if ($diff->days < 2 && $diff->invert == 0) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Impossible d\'annuler moins de 48h avant le début de la location'
                ], 400);
            }

            // Annuler la réservation
            $reservation->setStatut('annulée');
            
            // Ajouter la date d'annulation si la méthode existe
            if (method_exists($reservation, 'setDateAnnulation')) {
                $reservation->setDateAnnulation(new \DateTime());
            }

            $entityManager->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Réservation annulée avec succès'
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de l\'annulation: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/reservation/delete/{id}', name: 'app_reservation_delete', methods: ['POST'])]
    public function deleteReservation(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $reservation = $entityManager->getRepository(Reservation::class)->find($id);
            
            if (!$reservation) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Réservation non trouvée'
                ], 404);
            }

            // Vérifier les permissions
            $user = $this->getUser();
            if ($reservation->getUser()->getId() !== $user->getId()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Accès non autorisé'
                ], 403);
            }

            // Vérifier que la réservation peut être supprimée
            $statutsSupprimables = ['en_attente_paiement', 'annulée'];
            if (!in_array($reservation->getStatut(), $statutsSupprimables)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Cette réservation ne peut pas être supprimée'
                ], 400);
            }

            // Supprimer la réservation
            $entityManager->remove($reservation);
            $entityManager->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Réservation supprimée avec succès'
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/paiement/details/{id}', name: 'app_payment_details', methods: ['GET'])]
    public function getPaymentDetails(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $reservation = $entityManager->getRepository(Reservation::class)->find($id);
            
            if (!$reservation) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Réservation non trouvée'
                ], 404);
            }

            // Vérifier les permissions
            $user = $this->getUser();
            if ($reservation->getUser()->getId() !== $user->getId()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Accès non autorisé'
                ], 403);
            }

            // Données de paiement simulées
            $data = [
                'reference' => 'PAY-' . str_pad($reservation->getId(), 6, '0', STR_PAD_LEFT),
                'montant' => $reservation->getPrixTotal(),
                'statut' => $this->getPaymentStatus($reservation->getStatut()),
                'date' => $reservation->getDateReservation()->format('Y-m-d H:i:s'),
                'methode' => 'Carte bancaire',
                'transactionId' => 'STRIPE_' . uniqid()
            ];

            return new JsonResponse([
                'success' => true,
                'payment' => $data
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du chargement des détails: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/security/request-password-reset', name: 'app_security_request_password_reset', methods: ['POST'])]
    public function requestPasswordReset(Request $request, PasswordResetService $passwordResetService): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            $email = $data['email'] ?? '';

            if (empty($email)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Email requis'
                ], 400);
            }

            $user = $this->getUser();

            if (!$user) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Utilisateur non connecté'
                ], 401);
            }

            // Vérifier que l'email correspond à l'utilisateur connecté
            if ($user->getEmail() !== $email) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Email ne correspond pas à votre compte'
                ], 400);
            }

            // Utiliser le service d'envoi d'email RÉEL
            $emailSent = $passwordResetService->sendPasswordResetEmail($user);
            
            if ($emailSent) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Un lien de réinitialisation a été envoyé à votre adresse email: ' . $email
                ]);
            } else {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Erreur lors de l\'envoi de l\'email. Veuillez réessayer.'
                ], 500);
            }

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de l\'envoi du lien: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/user/update-profile-ajax', name: 'app_user_update_ajax', methods: ['POST'])]
    public function updateUserProfileAjax(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        
        $user = $this->getUser();
        
        try {
            // Récupérer les données du formulaire
            $data = $request->request->all();
            
            // Mettre à jour les informations de l'utilisateur
            if (isset($data['nom'])) {
                $user->setNom($data['nom']);
            }
            if (isset($data['prenom'])) {
                $user->setPrenom($data['prenom']);
            }
            if (isset($data['telephone'])) {
                $user->setTelephone($data['telephone']);
            }
            if (isset($data['dateNaissance']) && !empty($data['dateNaissance'])) {
                $user->setDateNaissance(new \DateTime($data['dateNaissance']));
            }
            if (isset($data['adresse'])) {
                $user->setAdresse($data['adresse']);
            }
            if (isset($data['codePostal'])) {
                $user->setCodePostal($data['codePostal']);
            }
            if (isset($data['ville'])) {
                $user->setVille($data['ville']);
            }
            if (isset($data['pays'])) {
                $user->setPays($data['pays']);
            }
            if (isset($data['numeroPermis'])) {
                $user->setNumeroPermis($data['numeroPermis']);
            }
            if (isset($data['dateExpirationPermis']) && !empty($data['dateExpirationPermis'])) {
                $user->setDateExpirationPermis(new \DateTime($data['dateExpirationPermis']));
            }
            if (isset($data['paysPermis'])) {
                $user->setPaysPermis($data['paysPermis']);
            }
            
            $this->entityManager->flush();
            
            return new JsonResponse([
                'success' => true,
                'message' => 'Vos informations ont été mises à jour avec succès.',
                'user' => [
                    'nom' => $user->getNom(),
                    'prenom' => $user->getPrenom(),
                    'email' => $user->getEmail(),
                    'telephone' => $user->getTelephone(),
                    'adresse' => $user->getAdresse(),
                    'codePostal' => $user->getCodePostal(),
                    'ville' => $user->getVille(),
                    'pays' => $user->getPays(),
                    'dateNaissance' => $user->getDateNaissance() ? $user->getDateNaissance()->format('Y-m-d') : null,
                    'numeroPermis' => $user->getNumeroPermis(),
                    'dateExpirationPermis' => $user->getDateExpirationPermis() ? $user->getDateExpirationPermis()->format('Y-m-d') : null,
                    'paysPermis' => $user->getPaysPermis()
                ]
            ]);
            
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/user/update-avatar', name: 'app_user_update_avatar', methods: ['POST'])]
    public function updateAvatar(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        
        $user = $this->getUser();
        $uploadedFile = $request->files->get('avatar');

        if (!$uploadedFile) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Aucun fichier téléchargé'
            ], 400);
        }

        // Validation du type de fichier
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/jpg'];
        if (!in_array($uploadedFile->getMimeType(), $allowedMimeTypes)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Type de fichier non autorisé. Formats acceptés: JPG, PNG'
            ], 400);
        }

        // Validation de la taille (max 2MB)
        if ($uploadedFile->getSize() > 2 * 1024 * 1024) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Image trop volumineuse. Taille maximum: 2MB'
            ], 400);
        }

        try {
            // Création du répertoire si nécessaire
            $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/profils/';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0755, true);
            }

            // Supprimer l'ancienne photo si elle existe
            if ($user->getPhotoProfil()) {
                $oldFile = $uploadsDir . $user->getPhotoProfil();
                if (file_exists($oldFile)) {
                    unlink($oldFile);
                }
            }

            // Génération d'un nom de fichier unique
            $newFilename = 'avatar_' . $user->getId() . '_' . uniqid() . '.' . $uploadedFile->guessExtension();

            // Déplacement du fichier
            $uploadedFile->move($uploadsDir, $newFilename);

            // Sauvegarde en base de données
            $user->setPhotoProfil($newFilename);
            $entityManager->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Photo de profil mise à jour avec succès',
                'filename' => $newFilename,
                'avatar_url' => $this->generateUrl('app_profile') . 'uploads/profils/' . $newFilename
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du téléchargement: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/api/incident/declare', name: 'app_api_incident_declare', methods: ['POST'])]
    public function declareIncident(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
            $user = $this->getUser();

            error_log('=== DÉBUT DÉCLARATION INCIDENT API ===');

            // Récupérer les données
            $data = $request->request->all();
            $uploadedFiles = $request->files->all();

            error_log('Données reçues: ' . print_r($data, true));
            error_log('Fichiers reçus: ' . print_r(array_keys($uploadedFiles), true));

            // Validation des champs requis
            $required = ['reservation_id', 'date', 'detail', 'lieu', 'gravite'];
            $missingFields = [];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    $missingFields[] = $field;
                }
            }

            if (!empty($missingFields)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Champs manquants: ' . implode(', ', $missingFields)
                ], 400);
            }

            // Vérifier la réservation
            $reservation = $entityManager->getRepository(Reservation::class)->find($data['reservation_id']);
            if (!$reservation) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Réservation non trouvée'
                ], 404);
            }

            // Vérifier les permissions
            if ($reservation->getUser()->getId() !== $user->getId()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Accès non autorisé à cette réservation'
                ], 403);
            }

            $vehicule = $reservation->getVehicule();
            if (!$vehicule) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Véhicule non trouvé pour cette réservation'
                ], 400);
            }

            // Créer l'incident
            $incident = new Incident();
            $incident->setUser($user);
            $incident->setReservation($reservation);
            $incident->setVehicule($vehicule);
            $incident->setDate(new \DateTime($data['date']));
            $incident->setDetail($data['detail']);
            $incident->setStatut('déclaré');
            $incident->setGravite($data['gravite']);
            $incident->setLieu($data['lieu']);
            $incident->setKilometrage($data['kilometrage'] ?? null);
            $incident->setUpdatedAt(new \DateTime());

            // Générer un numéro unique
            $numeroIncident = 'INC-' . date('Ymd-His') . '-' . random_int(1000, 9999);
            $incident->setNumeroIncident($numeroIncident);

            // Gestion des fichiers
            // Dans SiteController.php - méthode declareIncident
// Remplacer la partie gestion des photos par :

// Gestion des fichiers
$uploadedPhotos = [];
if (isset($uploadedFiles['photos'])) {
    $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/incidents/';
    if (!is_dir($uploadsDir)) {
        mkdir($uploadsDir, 0755, true);
    }

    $files = $uploadedFiles['photos'];
    if (!is_array($files)) {
        $files = [$files];
    }

    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
    
    foreach ($files as $file) {
        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            continue;
        }

        $mimeType = $file->getMimeType();
        if (!in_array($mimeType, $allowedMimeTypes)) {
            continue;
        }

        if ($file->getSize() > 5 * 1024 * 1024) {
            continue;
        }

        try {
            $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalFilename);
            $safeFilename = strtolower($safeFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $file->guessExtension();

            $file->move($uploadsDir, $newFilename);
            $uploadedPhotos[] = $newFilename;
            
        } catch (\Exception $e) {
            error_log('Erreur upload photo: ' . $e->getMessage());
            continue;
        }
    }
}

// Stocker les photos dans le champ array
$incident->setPhoto($uploadedPhotos);
            


            $entityManager->persist($incident);
            $entityManager->flush();

            error_log('✅ Incident créé avec succès - ID: ' . $incident->getId());

            return new JsonResponse([
                'success' => true,
                'message' => 'Incident déclaré avec succès',
                'incident_id' => $incident->getId(),
                'numero_incident' => $numeroIncident,
                'photos_count' => count($photos)
            ]);

        } catch (\Exception $e) {
            error_log('❌ ERREUR CRITIQUE: ' . $e->getMessage());
            error_log('❌ STACK TRACE: ' . $e->getTraceAsString());
            
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la déclaration: ' . $e->getMessage()
            ], 500);
        }
    }
    
    #[Route('/incident/{id}/edit', name: 'app_incident_edit', methods: ['GET'])]
public function editIncident(int $id, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $incident = $entityManager->getRepository(Incident::class)->find($id);
        
        if (!$incident) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Incident non trouvé'
            ], 404);
        }

        // Vérifier que l'utilisateur peut modifier cet incident
        $user = $this->getUser();
        if ($incident->getUser()->getId() !== $user->getId()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé'
            ], 403);
        }

        // Vérifier que l'incident peut être modifié (seulement si statut "déclaré")
        if ($incident->getStatut() !== 'déclaré') {
            return new JsonResponse([
                'success' => false,
                'message' => 'Cet incident ne peut plus être modifié'
            ], 400);
        }

        $data = [
            'id' => $incident->getId(),
            'reservation_id' => $incident->getReservation()->getId(),
            'date' => $incident->getDate()->format('Y-m-d'),
            'detail' => $incident->getDetail(),
            'gravite' => $incident->getGravite(),
            'lieu' => $incident->getLieu(),
            'kilometrage' => $incident->getKilometrage(),
            'photos' => $incident->getPhoto() ?? []
        ];

        return new JsonResponse([
            'success' => true,
            'incident' => $data
        ]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors du chargement: ' . $e->getMessage()
        ], 500);
    }
}

#[Route('/incident/{id}/update', name: 'app_incident_update', methods: ['POST'])]
public function updateIncident(int $id, Request $request, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $incident = $entityManager->getRepository(Incident::class)->find($id);
        
        if (!$incident) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Incident non trouvé'
            ], 404);
        }

        // Vérifier que l'utilisateur peut modifier cet incident
        $user = $this->getUser();
        if ($incident->getUser()->getId() !== $user->getId()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé'
            ], 403);
        }

        // Vérifier que l'incident peut être modifié
        if ($incident->getStatut() !== 'déclaré') {
            return new JsonResponse([
                'success' => false,
                'message' => 'Cet incident ne peut plus être modifié'
            ], 400);
        }

        $data = $request->request->all();
        $uploadedFiles = $request->files->all();

        // Validation des champs requis
        $required = ['date', 'detail', 'lieu', 'gravite'];
        $missingFields = [];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $missingFields[] = $field;
            }
        }

        if (!empty($missingFields)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Champs manquants: ' . implode(', ', $missingFields)
            ], 400);
        }

        // Mettre à jour l'incident
        $incident->setDate(new \DateTime($data['date']));
        $incident->setDetail($data['detail']);
        $incident->setGravite($data['gravite']);
        $incident->setLieu($data['lieu']);
        $incident->setKilometrage($data['kilometrage'] ?? null);
        $incident->setUpdatedAt(new \DateTime());

        // Gestion des nouvelles photos
        $newPhotos = [];
        if (isset($uploadedFiles['photos'])) {
            $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/incidents/';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0755, true);
            }

            $files = $uploadedFiles['photos'];
            if (!is_array($files)) {
                $files = [$files];
            }

            $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
            
            foreach ($files as $file) {
                if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
                    continue;
                }

                $mimeType = $file->getMimeType();
                if (!in_array($mimeType, $allowedMimeTypes)) {
                    continue;
                }

                if ($file->getSize() > 5 * 1024 * 1024) {
                    continue;
                }

                try {
                    $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                    $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalFilename);
                    $safeFilename = strtolower($safeFilename);
                    $newFilename = $safeFilename . '-' . uniqid() . '.' . $file->guessExtension();

                    $file->move($uploadsDir, $newFilename);
                    $newPhotos[] = $newFilename;
                    
                } catch (\Exception $e) {
                    error_log('Erreur upload photo: ' . $e->getMessage());
                    continue;
                }
            }
        }

        // Gérer les photos existantes et nouvelles
        $existingPhotos = $incident->getPhoto() ?? [];
        
        // Si on a de nouvelles photos, on les ajoute aux existantes
        if (!empty($newPhotos)) {
            $allPhotos = array_merge($existingPhotos, $newPhotos);
            $incident->setPhoto($allPhotos);
        }

        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'message' => 'Incident modifié avec succès',
            'incident_id' => $incident->getId(),
            'photos_count' => count($incident->getPhoto() ?? [])
        ]);

    } catch (\Exception $e) {
        error_log('❌ ERREUR modification incident: ' . $e->getMessage());
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors de la modification: ' . $e->getMessage()
        ], 500);
    }
}

#[Route('/incident/{id}/delete-photo', name: 'app_incident_delete_photo', methods: ['POST'])]
public function deleteIncidentPhoto(int $id, Request $request, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $incident = $entityManager->getRepository(Incident::class)->find($id);
        
        if (!$incident) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Incident non trouvé'
            ], 404);
        }

        // Vérifier les permissions
        $user = $this->getUser();
        if ($incident->getUser()->getId() !== $user->getId()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé'
            ], 403);
        }

        $data = json_decode($request->getContent(), true);
        $photoToDelete = $data['photo'] ?? null;

        if (!$photoToDelete) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Nom de photo manquant'
            ], 400);
        }

        $photos = $incident->getPhoto() ?? [];
        
        // Supprimer la photo du tableau
        $updatedPhotos = array_filter($photos, function($photo) use ($photoToDelete) {
            return $photo !== $photoToDelete;
        });

        // Supprimer le fichier physique
        $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/incidents/';
        $filePath = $uploadsDir . $photoToDelete;
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $incident->setPhoto(array_values($updatedPhotos)); // Réindexer le tableau
        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'message' => 'Photo supprimée avec succès',
            'remaining_photos' => count($updatedPhotos)
        ]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
        ], 500);
    }
}

#[Route('/incident/{id}/delete', name: 'app_incident_delete', methods: ['POST'])]
public function deleteIncident(int $id, EntityManagerInterface $entityManager): JsonResponse
{
    try {
        $incident = $entityManager->getRepository(Incident::class)->find($id);
        
        if (!$incident) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Incident non trouvé'
            ], 404);
        }

        // Vérifier que l'utilisateur peut supprimer cet incident
        $user = $this->getUser();
        if ($incident->getUser()->getId() !== $user->getId()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès non autorisé'
            ], 403);
        }

        // Vérifier que l'incident peut être supprimé (seulement si statut "déclaré")
        if ($incident->getStatut() !== 'déclaré') {
            return new JsonResponse([
                'success' => false,
                'message' => 'Cet incident ne peut plus être supprimé'
            ], 400);
        }

        // Supprimer les fichiers photos associés
        $photos = $incident->getPhoto() ?? [];
        if (!empty($photos)) {
            $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/incidents/';
            foreach ($photos as $photo) {
                $filePath = $uploadsDir . $photo;
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
        }

        // Supprimer l'incident
        $entityManager->remove($incident);
        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'message' => 'Incident supprimé avec succès'
        ]);

    } catch (\Exception $e) {
        error_log('❌ ERREUR suppression incident: ' . $e->getMessage());
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
        ], 500);
    }
}

    #[Route('/incident/new', name: 'app_site_incident_new', methods: ['POST'])]
    public function newIncident(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
            $user = $this->getUser();

            // Récupérer les données selon le format
            $data = [];
            $uploadedFiles = [];

            if ($request->isMethod('POST') && $request->headers->get('Content-Type') === 'application/x-www-form-urlencoded') {
                // Données de formulaire standard
                $data = $request->request->all();
            } else {
                // JSON ou multipart
                $data = $request->request->all();
                $uploadedFiles = $request->files->all();
            }

            error_log('Format de données: ' . $request->headers->get('Content-Type'));
            error_log('Données: ' . print_r($data, true));

            // Validation des champs requis
            $required = ['reservation_id', 'date', 'detail', 'lieu', 'gravite'];
            $missingFields = [];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    $missingFields[] = $field;
                }
            }

            if (!empty($missingFields)) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Champs manquants: ' . implode(', ', $missingFields)
                ], 400);
            }

            // Vérifier la réservation
            $reservation = $entityManager->getRepository(Reservation::class)->find($data['reservation_id']);
            if (!$reservation) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Réservation non trouvée'
                ], 404);
            }

            // Vérifier les permissions
            if ($reservation->getUser()->getId() !== $user->getId()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Accès non autorisé à cette réservation'
                ], 403);
            }

            $vehicule = $reservation->getVehicule();
            if (!$vehicule) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Véhicule non trouvé pour cette réservation'
                ], 400);
            }

            // Créer l'incident
            $incident = new Incident();
            $incident->setUser($user);
            $incident->setReservation($reservation);
            $incident->setVehicule($vehicule);
            $incident->setDate(new \DateTime($data['date']));
            $incident->setDetail($data['detail']);
            $incident->setStatut('déclaré');
            $incident->setGravite($data['gravite']);
            $incident->setLieu($data['lieu']);
            $incident->setKilometrage($data['kilometrage'] ?? null);
            $incident->setUpdatedAt(new \DateTime());

            // Générer un numéro unique
            $numeroIncident = 'INC-' . date('Ymd-His') . '-' . random_int(1000, 9999);
            $incident->setNumeroIncident($numeroIncident);

            // Gestion des fichiers
            $photos = [];
            if (isset($uploadedFiles['photos']) || isset($uploadedFiles['incident-photos'])) {
                $files = isset($uploadedFiles['photos']) ? $uploadedFiles['photos'] : $uploadedFiles['incident-photos'];
                
                $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/images/photos/';
                if (!is_dir($uploadsDir)) {
                    mkdir($uploadsDir, 0755, true);
                }

                if (!is_array($files)) {
                    $files = [$files];
                }

                $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
                foreach ($files as $file) {
                    if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
                        continue;
                    }

                    $mimeType = $file->getMimeType();
                    if (!in_array($mimeType, $allowedMimeTypes)) {
                        continue;
                    }

                    if ($file->getSize() > 5 * 1024 * 1024) {
                        continue;
                    }

                    $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                    $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalFilename);
                    $safeFilename = strtolower($safeFilename);
                    $newFilename = $safeFilename . '-' . uniqid() . '.' . $file->guessExtension();

                    $file->move($uploadsDir, $newFilename);
                    $photos[] = $newFilename;
                }
            }

            // Stocker les photos selon la structure de votre entité
            if (method_exists($incident, 'setPhotos')) {
                $incident->setPhotos($photos);
            } elseif (method_exists($incident, 'setPhoto')) {
                $incident->setPhoto(!empty($photos) ? $photos[0] : null);
            } else {
                // Fallback: stocker en JSON
                $incident->setPhotoJson(json_encode($photos));
            }

            $entityManager->persist($incident);
            $entityManager->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Incident déclaré avec succès',
                'incident_id' => $incident->getId(),
                'numero_incident' => $numeroIncident,
                'photos_count' => count($photos)
            ]);

        } catch (\Exception $e) {
            error_log('❌ ERREUR newIncident: ' . $e->getMessage());
            error_log('❌ STACK TRACE: ' . $e->getTraceAsString());
            
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la déclaration: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/incident/details/{id}', name: 'app_incident_details', methods: ['GET'])]
    public function getIncidentDetails(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $incident = $entityManager->getRepository(Incident::class)->find($id);
            
            if (!$incident) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Incident non trouvé'
                ], 404);
            }

            // Vérifier que l'utilisateur peut voir cet incident
            $user = $this->getUser();
            if ($incident->getUser()->getId() !== $user->getId() && !$this->isGranted('ROLE_ADMIN')) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Accès non autorisé'
                ], 403);
            }

            $data = [
                'id' => $incident->getId(),
                'numeroIncident' => $incident->getNumeroIncident(),
                'date' => $incident->getDate()->format('Y-m-d'),
                'statut' => $incident->getStatut(),
                'gravite' => $incident->getGravite(),
                'lieu' => $incident->getLieu(),
                'kilometrage' => $incident->getKilometrage(),
                'detail' => $incident->getDetail(),
                'photos' => $incident->getPhoto() ?? [],
                'vehicule' => [
                    'marque' => $incident->getVehicule() ? $incident->getVehicule()->getMarque() : 'Non spécifié',
                    'modele' => $incident->getVehicule() ? $incident->getVehicule()->getModele() : 'Non spécifié'
                ],
                'reservation' => [
                    'id' => $incident->getReservation() ? $incident->getReservation()->getId() : null,
                    'numeroReservation' => $incident->getReservation() ? $incident->getReservation()->getNumeroReservation() : 'N/A'
                ]
            ];

            return new JsonResponse([
                'success' => true,
                'incident' => $data
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du chargement des détails: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/etat-lieux/details/{id}', name: 'app_etat_lieux_details', methods: ['GET'])]
    public function getEtatLieuxDetails(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $etatLieux = $entityManager->getRepository(ETATLIEUX::class)->find($id);
            
            if (!$etatLieux) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'État des lieux non trouvé'
                ], 404);
            }

            // Vérifier que l'utilisateur peut voir cet état des lieux
            $user = $this->getUser();
            $reservation = $etatLieux->getReservation();
            if (!$reservation || $reservation->getUser()->getId() !== $user->getId()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Accès non autorisé'
                ], 403);
            }

            $data = [
                'id' => $etatLieux->getId(),
                'type' => $etatLieux->getType(),
                'date_etat' => $etatLieux->getDateEtat() ? $etatLieux->getDateEtat()->format('Y-m-d') : null,
                'kilometrage' => $etatLieux->getKilometrage(),
                'niveau_carburant' => $etatLieux->getNiveauCarburant(),
                'etat_carrosserie' => $etatLieux->getEtatCarrosserie(),
                'etat_interieur' => $etatLieux->getEtatInterieur(),
                'etat_pneumatiques' => $etatLieux->getEtatPneumatiques(),
                'etat_siege' => $etatLieux->getEtatSiege(),
                'commentaire' => $etatLieux->getCommentaire(),
                'photos' => $etatLieux->getPhotos() ?? [],
                'signature_client' => $etatLieux->getSignatureClient(),
                'signature_agent' => $etatLieux->getSignatureAgent(),
                'reservation' => [
                    'id' => $reservation->getId(),
                    'numeroReservation' => $reservation->getNumeroReservation(),
                    'vehicule' => [
                        'marque' => $reservation->getVehicule() ? $reservation->getVehicule()->getMarque() : 'Non spécifié',
                        'modele' => $reservation->getVehicule() ? $reservation->getVehicule()->getModele() : 'Non spécifié'
                    ]
                ]
            ];

            return new JsonResponse([
                'success' => true,
                'etat_lieux' => $data
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du chargement des détails: ' . $e->getMessage()
            ], 500);
        }
    }

    private function getPaymentStatus(string $reservationStatus): string
    {
        $statusMap = [
            'en_attente_paiement' => 'en_attente',
            'confirmée' => 'payé',
            'annulée' => 'annulé',
            'terminee' => 'payé',
            'terminée' => 'payé',
            'en_cours' => 'payé'
        ];

        return $statusMap[$reservationStatus] ?? 'inconnu';
    }
}

