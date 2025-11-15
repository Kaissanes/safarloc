<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Agence;
use App\Entity\Vehicule;
use App\Entity\Reservation;
use App\Entity\Maintenance;
use App\Entity\Incident;
use App\Entity\ETATLIEUX;
use App\Entity\Document;
use App\Entity\Carburant;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[Route('/espacepro')]
class EspaceproController extends AbstractController
{
    private $security;
    private $entityManager;

    public function __construct(Security $security, EntityManagerInterface $entityManager)
    {
        $this->security = $security;
        $this->entityManager = $entityManager;
    }

    #[Route('/', name: 'app_espacepro')]
    public function index(): Response
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Récupérer l'agence de l'utilisateur
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);

        if (!$agence) {
            $this->addFlash('error', 'Aucune agence trouvée pour votre compte.');
            return $this->redirectToRoute('app_home');
        }

        // Récupérer les données pour le tableau de bord
        $vehicules = $this->entityManager->getRepository(Vehicule::class)
            ->findBy(['agence' => $agence]);
        
        $reservations = $this->entityManager->getRepository(Reservation::class)
            ->createQueryBuilder('r')
            ->join('r.vehicule', 'v')
            ->where('v.agence = :agence')
            ->setParameter('agence', $agence)
            ->getQuery()
            ->getResult();

        $maintenances = $this->entityManager->getRepository(Maintenance::class)
            ->createQueryBuilder('m')
            ->join('m.vehicule', 'v')
            ->where('v.agence = :agence')
            ->setParameter('agence', $agence)
            ->getQuery()
            ->getResult();

        $incidents = $this->entityManager->getRepository(Incident::class)
            ->createQueryBuilder('i')
            ->leftJoin('i.reservation', 'r')
            ->leftJoin('r.vehicule', 'v')
            ->where('v.agence = :agence')
            ->setParameter('agence', $agence)
            ->getQuery()
            ->getResult();

        $etatLieux = $this->entityManager->getRepository(ETATLIEUX::class)
            ->createQueryBuilder('e')
            ->join('e.reservation', 'r')
            ->join('r.vehicule', 'v')
            ->where('v.agence = :agence')
            ->setParameter('agence', $agence)
            ->getQuery()
            ->getResult();

        $documents = $this->entityManager->getRepository(Document::class)
            ->createQueryBuilder('d')
            ->leftJoin('d.Vehicule', 'v')
            ->where('v.agence = :agence OR d.Vehicule IS NULL')
            ->setParameter('agence', $agence)
            ->getQuery()
            ->getResult();

        $clients = $this->entityManager->getRepository(User::class)
            ->createQueryBuilder('u')
            ->join('u.reservations', 'r')
            ->join('r.vehicule', 'v')
            ->where('v.agence = :agence')
            ->setParameter('agence', $agence)
            ->groupBy('u.id')
            ->getQuery()
            ->getResult();
            // Dans la méthode index(), ajoute cette ligne :
$carburants = $this->entityManager->getRepository(Carburant::class)
    ->createQueryBuilder('c')
    ->join('c.reservation', 'r')
    ->join('r.vehicule', 'v')
    ->where('v.agence = :agence')
    ->setParameter('agence', $agence)
    ->orderBy('c.date', 'DESC')
    ->getQuery()
    ->getResult();



        // Calcul des statistiques
        $stats = $this->calculateStats($vehicules, $reservations, $maintenances, $incidents);

        return $this->render('espacepro/index.html.twig', [
            'user' => $user,
            'agence' => $agence,
            'vehicules' => $vehicules,
            'reservations' => $reservations,
            'reservations_recentes' => array_slice($reservations, 0, 5),
            'maintenances' => $maintenances,
            'incidents' => $incidents,
            'etat_lieux' => $etatLieux,
            'documents' => $documents,
            'clients' => $clients,
            'stats' => $stats,
            'carburants' => $carburants,
            'data' => [
                'vehicules_disponibles' => array_filter($vehicules, fn($v) => $v->getStatut() === 'disponible'),
                'vehicules_indisponibles' => array_filter($vehicules, fn($v) => $v->getStatut() === 'indisponible'),
                'vehicules_en_location' => array_filter($vehicules, fn($v) => $v->getStatut() === 'en_location'),
            ]
        ]);
    }



    #[Route('/vehicule/add', name: 'app_espacepro_add_vehicule', methods: ['POST'])]
    public function addVehicule(Request $request): Response
    {
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);

        if (!$agence) {
            $this->addFlash('error', 'Aucune agence trouvée pour votre compte.');
            return $this->redirectToRoute('app_espacepro');
        }

        $vehicule = new Vehicule();
        $vehicule->setMarque($request->request->get('marque'));
        $vehicule->setModele($request->request->get('modele'));
        $vehicule->setImmatriculation($request->request->get('immatriculation'));
        $vehicule->setAnnee($request->request->get('annee'));
        $vehicule->setTypeCarburant($request->request->get('type_carburant'));
        $vehicule->setPrixJour($request->request->get('prix_jour'));
        $vehicule->setDescription($request->request->get('description'));
        $vehicule->setStatut('disponible');
        $vehicule->setAgence($agence);

        $this->entityManager->persist($vehicule);
        $this->entityManager->flush();

        $this->addFlash('success', 'Véhicule ajouté avec succès.');
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'vehicules']);
    }

    #[Route('/vehicule/update', name: 'app_espacepro_update_vehicule', methods: ['POST'])]
    public function updateVehicule(Request $request): Response
    {
        $vehiculeId = $request->request->get('vehicule_id');
        $vehicule = $this->entityManager->getRepository(Vehicule::class)->find($vehiculeId);

        if (!$vehicule) {
            $this->addFlash('error', 'Véhicule non trouvé.');
            return $this->redirectToRoute('app_espacepro');
        }

        // Vérifier que le véhicule appartient à l'agence de l'utilisateur
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($vehicule->getAgence() !== $agence) {
            $this->addFlash('error', 'Vous n\'avez pas les droits pour modifier ce véhicule.');
            return $this->redirectToRoute('app_espacepro');
        }

        // Mettre à jour les champs de base
        $vehicule->setMarque($request->request->get('marque'));
        $vehicule->setModele($request->request->get('modele'));
        $vehicule->setImmatriculation($request->request->get('immatriculation'));
        $vehicule->setAnnee($request->request->get('annee'));
        $vehicule->setTypeCarburant($request->request->get('type_carburant'));
        $vehicule->setPrixJour($request->request->get('prix_jour'));
        $vehicule->setDescription($request->request->get('description'));

        // Mettre à jour les champs optionnels
        if ($request->request->get('kilometrage')) {
            $vehicule->setKilometrage($request->request->get('kilometrage'));
        }
        if ($request->request->get('transmission')) {
            $vehicule->setTransmission($request->request->get('transmission'));
        }
        if ($request->request->get('nb_portes')) {
            $vehicule->setNbPortes($request->request->get('nb_portes'));
        }
        if ($request->request->get('nb_places')) {
            $vehicule->setNbPlaces($request->request->get('nb_places'));
        }
        if ($request->request->get('cylindree')) {
            $vehicule->setCylindree($request->request->get('cylindree'));
        }
        if ($request->request->get('consommation')) {
            $vehicule->setConsommation($request->request->get('consommation'));
        }
        if ($request->request->get('prix_semaine')) {
            $vehicule->setPrixSemaine($request->request->get('prix_semaine'));
        }
        if ($request->request->get('prix_mois')) {
            $vehicule->setPrixMois($request->request->get('prix_mois'));
        }
        if ($request->request->get('caution')) {
            $vehicule->setCaution($request->request->get('caution'));
        }
        if ($request->request->get('numero_chassis')) {
            $vehicule->setNumeroChassis($request->request->get('numero_chassis'));
        }
        if ($request->request->get('puissance_fiscale')) {
            $vehicule->setPuissanceFiscale($request->request->get('puissance_fiscale'));
        }
        if ($request->request->get('commentaire')) {
            $vehicule->setCommentaire($request->request->get('commentaire'));
        }
        if ($request->request->get('date_mise_circulation')) {
            $vehicule->setDateMiseCirculation(new \DateTime($request->request->get('date_mise_circulation')));
        }

        $this->entityManager->flush();

        $this->addFlash('success', 'Véhicule modifié avec succès.');
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'vehicules']);
    }

   #[Route('/vehicule/toggle-disponibilite/{id}', name: 'app_espacepro_toggle_disponibilite', methods: ['POST'])]
public function toggleDisponibilite(int $id): JsonResponse
{
    try {
        $vehicule = $this->entityManager->getRepository(Vehicule::class)->find($id);
        
        if (!$vehicule) {
            return new JsonResponse(['success' => false, 'message' => 'Véhicule non trouvé'], 404);
        }

        // Vérifier les droits - méthode plus robuste
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if (!$agence || $vehicule->getAgence()->getId() !== $agence->getId()) {
            return new JsonResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
        }

        // Basculer le statut
        $nouveauStatut = $vehicule->getStatut() === 'disponible' ? 'indisponible' : 'disponible';
        $vehicule->setStatut($nouveauStatut);

        $this->entityManager->flush();

        return new JsonResponse([
            'success' => true, 
            'nouveau_statut' => $nouveauStatut,
            'message' => 'Disponibilité mise à jour avec succès'
        ]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false, 
            'message' => 'Erreur lors de la modification: ' . $e->getMessage()
        ], 500);
    }
}

    #[Route('/vehicule/delete/{id}', name: 'app_espacepro_delete_vehicule', methods: ['POST'])]
    public function deleteVehicule(int $id): JsonResponse
    {
        $vehicule = $this->entityManager->getRepository(Vehicule::class)->find($id);
        
        if (!$vehicule) {
            return new JsonResponse(['success' => false, 'message' => 'Véhicule non trouvé'], 404);
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($vehicule->getAgence() !== $agence) {
            return new JsonResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
        }

        try {
            $this->entityManager->remove($vehicule);
            $this->entityManager->flush();
            return new JsonResponse(['success' => true, 'message' => 'Véhicule supprimé avec succès']);
        } catch (\Exception $e) {
            return new JsonResponse(['success' => false, 'message' => 'Erreur lors de la suppression: ' . $e->getMessage()], 500);
        }
    }

    #[Route('/vehicule/{id}/edit', name: 'app_espacepro_vehicule_edit', methods: ['GET'])]
    public function getVehiculeForEdit(int $id): JsonResponse
    {
        $vehicule = $this->entityManager->getRepository(Vehicule::class)->find($id);
        
        if (!$vehicule) {
            return new JsonResponse(['success' => false, 'message' => 'Véhicule non trouvé'], 404);
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($vehicule->getAgence() !== $agence) {
            return new JsonResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
        }

        $data = [
            'id' => $vehicule->getId(),
            'marque' => $vehicule->getMarque(),
            'modele' => $vehicule->getModele(),
            'immatriculation' => $vehicule->getImmatriculation(),
            'annee' => $vehicule->getAnnee(),
            'kilometrage' => $vehicule->getKilometrage(),
            'type_carburant' => $vehicule->getTypeCarburant(),
            'prix_jour' => $vehicule->getPrixJour(),
            'description' => $vehicule->getDescription(),
            'statut' => $vehicule->getStatut(),
            'transmission' => $vehicule->getTransmission(),
            'nb_portes' => $vehicule->getNbPortes(),
            'nb_places' => $vehicule->getNbPlaces(),
            'cylindree' => $vehicule->getCylindree(),
            'consommation' => $vehicule->getConsommation(),
            'prix_semaine' => $vehicule->getPrixSemaine(),
            'prix_mois' => $vehicule->getPrixMois(),
            'caution' => $vehicule->getCaution(),
            'numero_chassis' => $vehicule->getNumeroChassis(),
            'puissance_fiscale' => $vehicule->getPuissanceFiscale(),
            'commentaire' => $vehicule->getCommentaire(),
            'date_mise_circulation' => $vehicule->getDateMiseCirculation() ? $vehicule->getDateMiseCirculation()->format('Y-m-d') : null,
        ];

        return new JsonResponse(['success' => true, 'data' => $data]);
    }

    #[Route('/vehicule/{id}/details', name: 'app_espacepro_vehicule_details', methods: ['GET'])]
    public function getVehiculeDetails(int $id): JsonResponse
    {
        $vehicule = $this->entityManager->getRepository(Vehicule::class)->find($id);
        
        if (!$vehicule) {
            return new JsonResponse(['success' => false, 'message' => 'Véhicule non trouvé'], 404);
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($vehicule->getAgence() !== $agence) {
            return new JsonResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
        }

        $data = [
            'id' => $vehicule->getId(),
            'marque' => $vehicule->getMarque(),
            'modele' => $vehicule->getModele(),
            'immatriculation' => $vehicule->getImmatriculation(),
            'annee' => $vehicule->getAnnee(),
            'type_carburant' => $vehicule->getTypeCarburant(),
            'prix_jour' => $vehicule->getPrixJour(),
            'statut' => $vehicule->getStatut(),
            'description' => $vehicule->getDescription(),
            'kilometrage' => $vehicule->getKilometrage(),
        ];

        return new JsonResponse(['success' => true, 'data' => $data]);
    }

    #[Route('/etat-lieux/add', name: 'app_espacepro_add_etat_lieux', methods: ['POST'])]
    public function addEtatLieux(Request $request): Response
    {
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);

        $reservation = $this->entityManager->getRepository(Reservation::class)->find($request->request->get('reservation_id'));
        
        if (!$reservation || $reservation->getVehicule()->getAgence() !== $agence) {
            $this->addFlash('error', 'Réservation non trouvée ou accès non autorisé.');
            return $this->redirectToRoute('app_espacepro');
        }

        $etatLieux = new ETATLIEUX();
        $etatLieux->setReservation($reservation);
        $etatLieux->setType($request->request->get('type'));
        $etatLieux->setDateEtat(new \DateTime($request->request->get('date_etat')));
        $etatLieux->setKilometrage((float)$request->request->get('kilometrage'));
        $etatLieux->setNiveauCarburant($request->request->get('niveau_carburant'));
        $etatLieux->setEtatCarrosserie($request->request->get('etat_carrosserie'));
        $etatLieux->setEtatInterieur($request->request->get('etat_interieur'));
       
        $etatLieux->setCommentaire($request->request->get('commentaire'));

        // Ajouter les champs supplémentaires du formulaire
        $etatLieux->setNiveauHuile($request->request->get('niveau_huile'));
        $etatLieux->setNiveauEau($request->request->get('niveau_eau'));
        $etatLieux->setNiveauLiquideRefroidissemen($request->request->get('niveau_liquide_refroidissemen'));
        $etatLieux->setNiveauLiquideFrein($request->request->get('niveau_liquide_frein'));
        $etatLieux->setNiveauLavePareBrise($request->request->get('niveau_lave_pare_brise'));
        $etatLieux->setNiveauLiquideDirectionAssistee($request->request->get('niveau_liquide_direction_assistee'));
        $etatLieux->setEtatSiege($request->request->get('etat_siege'));
        $etatLieux->setEtatPneumatiques($request->request->get('etat_pneumatiques'));
        $etatLieux->setSignatureClient($request->request->get('signature_client'));
        $etatLieux->setSignatureAgent($request->request->get('signature_agent'));
        $etatLieux->setStatus($request->request->get('status') ?? 'en_cours');

        $this->entityManager->persist($etatLieux);
        $this->entityManager->flush();

        $this->addFlash('success', 'État des lieux créé avec succès.');
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'etat-lieux']);
    }

    #[Route('/etat-lieux/update', name: 'app_espacepro_update_etat_lieux', methods: ['POST'])]
    public function updateEtatLieux(Request $request): Response
    {
        $etatLieuxId = $request->request->get('etat_lieux_id');
        $etatLieux = $this->entityManager->getRepository(ETATLIEUX::class)->find($etatLieuxId);

        if (!$etatLieux) {
            $this->addFlash('error', 'État des lieux non trouvé.');
            return $this->redirectToRoute('app_espacepro');
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($etatLieux->getReservation()->getVehicule()->getAgence() !== $agence) {
            $this->addFlash('error', 'Accès non autorisé.');
            return $this->redirectToRoute('app_espacepro');
        }

        $etatLieux->setKilometrage((float)$request->request->get('kilometrage'));
        $etatLieux->setNiveauCarburant($request->request->get('niveau_carburant'));
        $etatLieux->setEtatCarrosserie($request->request->get('etat_carrosserie'));
        $etatLieux->setEtatInterieur($request->request->get('etat_interieur'));
        $etatLieux->setEtatPneus($request->request->get('etat_pneus'));
        $etatLieux->setCommentaire($request->request->get('commentaire'));

        // Mettre à jour les champs supplémentaires
        $etatLieux->setNiveauHuile($request->request->get('niveau_huile'));
        $etatLieux->setNiveauEau($request->request->get('niveau_eau'));
        $etatLieux->setNiveauLiquideRefroidissemen($request->request->get('niveau_liquide_refroidissemen'));
        $etatLieux->setNiveauLiquideFrein($request->request->get('niveau_liquide_frein'));
        $etatLieux->setNiveauLavePareBrise($request->request->get('niveau_lave_pare_brise'));
        $etatLieux->setNiveauLiquideDirectionAssistee($request->request->get('niveau_liquide_direction_assistee'));
        $etatLieux->setEtatSiege($request->request->get('etat_siege'));
        $etatLieux->setEtatPneumatiques($request->request->get('etat_pneumatiques'));
        $etatLieux->setSignatureClient($request->request->get('signature_client'));
        $etatLieux->setSignatureAgent($request->request->get('signature_agent'));
        $etatLieux->setStatus($request->request->get('status'));

        $this->entityManager->flush();

        $this->addFlash('success', 'État des lieux modifié avec succès.');
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'etat-lieux']);
    }

    #[Route('/etat-lieux/{id}/edit', name: 'app_espacepro_etat_lieux_edit', methods: ['GET'])]
public function getEtatLieuxForEdit(int $id): JsonResponse
{
    try {
        $etatLieux = $this->entityManager->getRepository(ETATLIEUX::class)->find($id);
        
        if (!$etatLieux) {
            return new JsonResponse(['success' => false, 'message' => 'État des lieux non trouvé'], 404);
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if (!$agence) {
            return new JsonResponse(['success' => false, 'message' => 'Agence non trouvée'], 403);
        }

        $vehiculeAgence = $etatLieux->getReservation()->getVehicule()->getAgence();
        if ($vehiculeAgence->getId() !== $agence->getId()) {
            return new JsonResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
        }

        $data = [
            'id' => $etatLieux->getId(),
            'kilometrage' => $etatLieux->getKilometrage(),
            'niveau_carburant' => $etatLieux->getNiveauCarburant(),
            'etat_carrosserie' => $etatLieux->getEtatCarrosserie(),
            'etat_interieur' => $etatLieux->getEtatInterieur(),
            
            'etat_siege' => $etatLieux->getEtatSiege(),
            'etat_pneumatiques' => $etatLieux->getEtatPneumatiques(),
            'commentaire' => $etatLieux->getCommentaire(),
            'niveau_huile' => $etatLieux->getNiveauHuile(),
            'niveau_eau' => $etatLieux->getNiveauEau(),
            'niveau_liquide_refroidissemen' => $etatLieux->getNiveauLiquideRefroidissemen(),
            'niveau_liquide_frein' => $etatLieux->getNiveauLiquideFrein(),
            'niveau_lave_pare_brise' => $etatLieux->getNiveauLavePareBrise(),
            'niveau_liquide_direction_assistee' => $etatLieux->getNiveauLiquideDirectionAssistee(),
            'signature_client' => $etatLieux->getSignatureClient(),
            'signature_agent' => $etatLieux->getSignatureAgent(),
            'status' => $etatLieux->getStatus(),
        ];

        return new JsonResponse(['success' => true, 'data' => $data]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false, 
            'message' => 'Erreur lors du chargement des données: ' . $e->getMessage()
        ], 500);
    }
}

#[Route('/etat-lieux/{id}/details', name: 'app_espacepro_etat_lieux_details', methods: ['GET'])]
public function getEtatLieuxDetails(int $id): JsonResponse
{
    try {
        $etatLieux = $this->entityManager->getRepository(ETATLIEUX::class)->find($id);
        
        if (!$etatLieux) {
            return new JsonResponse(['success' => false, 'message' => 'État des lieux non trouvé'], 404);
        }

        // Construction sécurisée des données
        $data = [
            'id' => $etatLieux->getId(),
            'type' => $etatLieux->getType() ?? 'Non spécifié',
            'date_etat' => $etatLieux->getDateEtat() ? $etatLieux->getDateEtat()->format('d/m/Y') : 'Non définie',
            'kilometrage' => $etatLieux->getKilometrage() ?? 0,
            'niveau_carburant' => $etatLieux->getNiveauCarburant() ?? 0,
            'status' => $etatLieux->getStatus() ?? 'en_cours',
        ];

        // Champs optionnels avec vérifications
        $optionalFields = [
            'etat_carrosserie' => $etatLieux->getEtatCarrosserie(),
            'etat_interieur' => $etatLieux->getEtatInterieur(),
            
            'commentaire' => $etatLieux->getCommentaire(),
            'niveau_huile' => $etatLieux->getNiveauHuile(),
            'niveau_eau' => $etatLieux->getNiveauEau(),
            'niveau_liquide_refroidissemen' => $etatLieux->getNiveauLiquideRefroidissemen(),
            'niveau_liquide_frein' => $etatLieux->getNiveauLiquideFrein(),
            'niveau_lave_pare_brise' => $etatLieux->getNiveauLavePareBrise(),
            'niveau_liquide_direction_assistee' => $etatLieux->getNiveauLiquideDirectionAssistee(),
            'etat_siege' => $etatLieux->getEtatSiege(),
            'etat_pneumatiques' => $etatLieux->getEtatPneumatiques(),
            'signature_client' => $etatLieux->getSignatureClient(),
            'signature_agent' => $etatLieux->getSignatureAgent(),
        ];

        foreach ($optionalFields as $field => $value) {
            if ($value !== null) {
                $data[$field] = $value;
            }
        }

        // Informations véhicule et client
        $reservation = $etatLieux->getReservation();
        if ($reservation) {
            $vehicule = $reservation->getVehicule();
            if ($vehicule) {
                $data['vehicule'] = $vehicule->getMarque() . ' ' . $vehicule->getModele();
            }
            
            $client = $reservation->getUser();
            if ($client) {
                $data['client'] = $client->getPrenom() . ' ' . $client->getNom();
            }
        }

        return new JsonResponse(['success' => true, 'data' => $data]);

    } catch (\Exception $e) {
        // Log l'erreur complète pour investigation
        error_log("ERREUR ÉTAT LIEUX DETAILS: " . $e->getMessage());
        error_log("TRACE: " . $e->getTraceAsString());
        
        return new JsonResponse([
            'success' => false, 
            'message' => 'Erreur technique lors du chargement des détails'
        ], 500);
    }
}
#[Route('/etat-lieux/{id}/simple', name: 'app_espacepro_etat_lieux_simple', methods: ['GET'])]
public function getEtatLieuxSimple(int $id): JsonResponse
{
    try {
        $etatLieux = $this->entityManager->getRepository(ETATLIEUX::class)->find($id);
        
        if (!$etatLieux) {
            return new JsonResponse(['success' => false, 'message' => 'État des lieux non trouvé'], 404);
        }

        // Données minimales uniquement
        $data = [
            'id' => $etatLieux->getId(),
            'type' => $etatLieux->getType() ?? 'Test',
            'kilometrage' => $etatLieux->getKilometrage() ?? 0,
            'success' => true
        ];

        return new JsonResponse($data);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false, 
            'message' => 'Erreur: ' . $e->getMessage()
        ], 500);
    }
}
#[Route('/etat-lieux/debug/{id}', name: 'app_espacepro_etat_lieux_debug', methods: ['GET'])]
public function debugEtatLieux(int $id): JsonResponse
{
    try {
        $etatLieux = $this->entityManager->getRepository(ETATLIEUX::class)->find($id);
        
        if (!$etatLieux) {
            return new JsonResponse(['success' => false, 'message' => 'État des lieux non trouvé'], 404);
        }

        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);

        $debugInfo = [
            'etat_lieux_id' => $etatLieux->getId(),
            'user_authenticated' => $user ? $user->getEmail() : 'non',
            'agence_trouvee' => $agence ? $agence->getNom() : 'non',
            'reservation_trouvee' => $etatLieux->getReservation() ? 'oui' : 'non',
            'vehicule_trouve' => $etatLieux->getReservation() && $etatLieux->getReservation()->getVehicule() ? 'oui' : 'non',
        ];

        if ($etatLieux->getReservation() && $etatLieux->getReservation()->getVehicule()) {
            $vehicule = $etatLieux->getReservation()->getVehicule();
            $debugInfo['vehicule_agence'] = $vehicule->getAgence() ? $vehicule->getAgence()->getNom() : 'aucune';
            $debugInfo['user_agence'] = $agence ? $agence->getNom() : 'aucune';
            $debugInfo['acces_autorise'] = $agence && $vehicule->getAgence() && $vehicule->getAgence()->getId() === $agence->getId() ? 'oui' : 'non';
        }

        return new JsonResponse(['success' => true, 'debug' => $debugInfo]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false, 
            'message' => 'Erreur debug: ' . $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
}

// Ajoutez cette méthode utilitaire pour le logging
private function log(string $message): void
{
    // Utilisez le logger Symfony
    $this->logger->info($message);
    // Ou error_log pour un débogage simple
    error_log($message);
}

#[Route('/etat-lieux/test/{id}', name: 'app_espacepro_test_etat_lieux', methods: ['GET'])]
public function testEtatLieux(int $id): JsonResponse
{
    try {
        // Test simple sans vérification de droits
        $etatLieux = $this->entityManager->getRepository(ETATLIEUX::class)->find($id);
        
        if (!$etatLieux) {
            return new JsonResponse(['success' => false, 'message' => 'Non trouvé'], 404);
        }

        // Données minimales
        $data = [
            'id' => $etatLieux->getId(),
            'type' => $etatLieux->getType() ?? 'Test',
            'kilometrage' => $etatLieux->getKilometrage() ?? 0,
        ];

        return new JsonResponse(['success' => true, 'data' => $data]);

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false, 
            'message' => 'Erreur TEST: ' . $e->getMessage(),
            'trace' => $e->getTraceAsString() // Seulement en dev
        ], 500);
    }
}


    #[Route('/maintenance/add', name: 'app_espacepro_add_maintenance', methods: ['POST'])]
    public function addMaintenance(Request $request): Response
    {
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);

        $vehicule = $this->entityManager->getRepository(Vehicule::class)->find($request->request->get('vehicule_id'));
        
        if (!$vehicule || $vehicule->getAgence() !== $agence) {
            $this->addFlash('error', 'Véhicule non trouvé ou accès non autorisé.');
            return $this->redirectToRoute('app_espacepro');
        }

        $maintenance = new Maintenance();
        $maintenance->setVehicule($vehicule);
        
        // Utiliser setDescription pour inclure le type et la description
        $type = $request->request->get('type');
        $description = $request->request->get('description');
        $maintenance->setDescription("Type: " . $type . " - " . $description);
        
        $maintenance->setDateDebut(new \DateTime($request->request->get('date_debut')));
        
        if ($request->request->get('date_fin')) {
            $maintenance->setDateFin(new \DateTime($request->request->get('date_fin')));
        }
        
        // Utiliser setKilometrage si disponible, sinon utiliser le kilométrage du véhicule
        $kilometrage = $request->request->get('kilometrage');
        if ($kilometrage) {
            $maintenance->setKilometrage((float)$kilometrage);
        } else {
            $maintenance->setKilometrage((float)$vehicule->getKilometrage());
        }
        
        $maintenance->setCout($request->request->get('cout_estime'));
        $maintenance->setGarage($request->request->get('prestataire'));
        $maintenance->setStatut('planifiee');

        $this->entityManager->persist($maintenance);
        $this->entityManager->flush();

        $this->addFlash('success', 'Maintenance planifiée avec succès.');
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'maintenance']);
    }

    #[Route('/maintenance/update', name: 'app_espacepro_update_maintenance', methods: ['POST'])]
    public function updateMaintenance(Request $request): Response
    {
        $maintenanceId = $request->request->get('maintenance_id');
        $maintenance = $this->entityManager->getRepository(Maintenance::class)->find($maintenanceId);

        if (!$maintenance) {
            $this->addFlash('error', 'Maintenance non trouvée.');
            return $this->redirectToRoute('app_espacepro');
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($maintenance->getVehicule()->getAgence() !== $agence) {
            $this->addFlash('error', 'Accès non autorisé.');
            return $this->redirectToRoute('app_espacepro');
        }

        $maintenance->setStatut($request->request->get('statut'));
        $maintenance->setDateDebut(new \DateTime($request->request->get('date_debut')));
        
        if ($request->request->get('date_fin')) {
            $maintenance->setDateFin(new \DateTime($request->request->get('date_fin')));
        }
        
        $maintenance->setCout($request->request->get('cout_reel'));
        $maintenance->setGarage($request->request->get('prestataire'));
        $maintenance->setDescription($request->request->get('description'));

        $this->entityManager->flush();

        $this->addFlash('success', 'Maintenance modifiée avec succès.');
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'maintenance']);
    }

    #[Route('/maintenance/confirmer/{id}', name: 'app_espacepro_confirmer_maintenance', methods: ['POST'])]
    public function confirmerMaintenance(int $id): JsonResponse
    {
        $maintenance = $this->entityManager->getRepository(Maintenance::class)->find($id);
        
        if (!$maintenance) {
            return new JsonResponse(['success' => false, 'message' => 'Maintenance non trouvée'], 404);
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($maintenance->getVehicule()->getAgence() !== $agence) {
            return new JsonResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
        }

        $maintenance->setStatut('en_cours');

        $this->entityManager->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/maintenance/{id}/edit', name: 'app_espacepro_maintenance_edit', methods: ['GET'])]
    public function getMaintenanceForEdit(int $id): JsonResponse
    {
        $maintenance = $this->entityManager->getRepository(Maintenance::class)->find($id);
        
        if (!$maintenance) {
            return new JsonResponse(['success' => false, 'message' => 'Maintenance non trouvée'], 404);
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($maintenance->getVehicule()->getAgence() !== $agence) {
            return new JsonResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
        }

        $data = [
            'id' => $maintenance->getId(),
            'statut' => $maintenance->getStatut(),
            'date_debut' => $maintenance->getDateDebut() ? $maintenance->getDateDebut()->format('Y-m-d') : null,
            'date_fin' => $maintenance->getDateFin() ? $maintenance->getDateFin()->format('Y-m-d') : null,
            'cout_reel' => $maintenance->getCout(),
            'prestataire' => $maintenance->getGarage(),
            'description' => $maintenance->getDescription(),
        ];

        return new JsonResponse(['success' => true, 'data' => $data]);
    }

    #[Route('/maintenance/{id}/details', name: 'app_espacepro_maintenance_details', methods: ['GET'])]
    public function getMaintenanceDetails(int $id): JsonResponse
    {
        $maintenance = $this->entityManager->getRepository(Maintenance::class)->find($id);
        
        if (!$maintenance) {
            return new JsonResponse(['success' => false, 'message' => 'Maintenance non trouvée'], 404);
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($maintenance->getVehicule()->getAgence() !== $agence) {
            return new JsonResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
        }

        $data = [
            'id' => $maintenance->getId(),
            'vehicule' => $maintenance->getVehicule()->getMarque() . ' ' . $maintenance->getVehicule()->getModele(),
            'description' => $maintenance->getDescription(),
            'statut' => $maintenance->getStatut(),
            'date_debut' => $maintenance->getDateDebut() ? $maintenance->getDateDebut()->format('d/m/Y') : 'Non définie',
            'date_fin' => $maintenance->getDateFin() ? $maintenance->getDateFin()->format('d/m/Y') : 'Non définie',
            'cout' => $maintenance->getCout(),
            'garage' => $maintenance->getGarage(),
        ];

        return new JsonResponse(['success' => true, 'data' => $data]);
    }

    #[Route('/incident/add', name: 'app_espacepro_add_incident', methods: ['POST'])]
    public function addIncident(Request $request): Response
    {
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);

        $reservation = $this->entityManager->getRepository(Reservation::class)->find($request->request->get('reservation_id'));
        
        if (!$reservation || $reservation->getVehicule()->getAgence() !== $agence) {
            $this->addFlash('error', 'Réservation non trouvée ou accès non autorisé.');
            return $this->redirectToRoute('app_espacepro');
        }

        $incident = new Incident();
        $incident->setReservation($reservation);
        // Utiliser setDetail pour la description
        $incident->setDetail($request->request->get('description'));
        $incident->setGravite($request->request->get('gravite'));
        $incident->setDate(new \DateTime($request->request->get('date')));
        $incident->setLieu($request->request->get('lieu'));
        $incident->setKilometrage($request->request->get('kilometrage'));
        $incident->setStatut('declare');

        $this->entityManager->persist($incident);
        $this->entityManager->flush();

        $this->addFlash('success', 'Incident déclaré avec succès.');
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'incidents']);
    }

    #[Route('/incident/traiter', name: 'app_espacepro_traiter_incident', methods: ['POST'])]
    public function traiterIncident(Request $request): Response
    {
        $incidentId = $request->request->get('incident_id');
        $incident = $this->entityManager->getRepository(Incident::class)->find($incidentId);

        if (!$incident) {
            $this->addFlash('error', 'Incident non trouvé.');
            return $this->redirectToRoute('app_espacepro');
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($incident->getReservation()->getVehicule()->getAgence() !== $agence) {
            $this->addFlash('error', 'Accès non autorisé.');
            return $this->redirectToRoute('app_espacepro');
        }

        $incident->setStatut($request->request->get('statut'));
        // Ajouter les actions entreprises au détail existant
        $ancienDetail = $incident->getDetail() ?? '';
        $actions = $request->request->get('actions_entreprises');
        $incident->setDetail($ancienDetail . "\n\nActions entreprises: " . $actions);

        $this->entityManager->flush();

        $this->addFlash('success', 'Incident mis à jour avec succès.');
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'incidents']);
    }

    #[Route('/incident/{id}/details', name: 'app_espacepro_incident_details', methods: ['GET'])]
    public function getIncidentDetails(int $id): JsonResponse
    {
        $incident = $this->entityManager->getRepository(Incident::class)->find($id);
        
        if (!$incident) {
            return new JsonResponse(['success' => false, 'message' => 'Incident non trouvé'], 404);
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($incident->getReservation() && $incident->getReservation()->getVehicule()->getAgence() !== $agence) {
            return new JsonResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
        }

        $data = [
            'id' => $incident->getId(),
            'gravite' => $incident->getGravite(),
            'detail' => $incident->getDetail(),
            'date' => $incident->getDate() ? $incident->getDate()->format('d/m/Y') : 'Non définie',
            'lieu' => $incident->getLieu(),
            'kilometrage' => $incident->getKilometrage(),
            'statut' => $incident->getStatut(),
            'numero_incident' => $incident->getNumeroIncident(),
            'vehicule' => $incident->getVehicule() ? $incident->getVehicule()->getMarque() . ' ' . $incident->getVehicule()->getModele() : 'Non spécifié',
            'client' => $incident->getReservation() && $incident->getReservation()->getUser() ? 
                       $incident->getReservation()->getUser()->getPrenom() . ' ' . $incident->getReservation()->getUser()->getNom() : 
                       'Non spécifié',
        ];

        return new JsonResponse(['success' => true, 'data' => $data]);
    }

    #[Route('/carburant/ajouter', name: 'app_espacepro_ajouter_carburant', methods: ['POST'])]
    public function ajouterCarburant(Request $request): Response
    {
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);

        if (!$agence) {
            $this->addFlash('error', 'Aucune agence trouvée pour votre compte.');
            return $this->redirectToRoute('app_espacepro');
        }

        // Récupérer l'ID du véhicule depuis la requête
        $vehiculeId = $request->request->get('vehicule_id');
        
        if (!$vehiculeId) {
            $this->addFlash('error', 'ID de véhicule manquant.');
            return $this->redirectToRoute('app_espacepro');
        }

        // Récupérer le véhicule
        $vehicule = $this->entityManager->getRepository(Vehicule::class)->find($vehiculeId);
        
        if (!$vehicule) {
            $this->addFlash('error', 'Véhicule non trouvé.');
            return $this->redirectToRoute('app_espacepro');
        }

        // Vérifier que le véhicule appartient à l'agence
        if ($vehicule->getAgence() !== $agence) {
            $this->addFlash('error', 'Accès non autorisé à ce véhicule.');
            return $this->redirectToRoute('app_espacepro');
        }

        try {
            // Créer une réservation interne pour le suivi carburant
            $reservationInterne = new Reservation();
            $reservationInterne->setUser($user);
            $reservationInterne->setVehicule($vehicule);
            $reservationInterne->setDateReservation(new \DateTime());
            $reservationInterne->setDateDebut(new \DateTime());
            $reservationInterne->setDateFin(new \DateTime());
            $reservationInterne->setPrixTotal(0);
            $reservationInterne->setStatut('terminee');
            $reservationInterne->setNumeroReservation('CARB-' . uniqid());

            $this->entityManager->persist($reservationInterne);
            $this->entityManager->flush();

            $carburant = new Carburant();
            $carburant->setReservation($reservationInterne);
            $carburant->setDate(new \DateTime($request->request->get('date')));
            $carburant->setType($request->request->get('type'));
            $carburant->setQuantite((float)$request->request->get('quantite'));
            $carburant->setCoutTotal((float)$request->request->get('cout_total'));
            $carburant->setKilometrage((int)$request->request->get('kilometrage'));
            $carburant->setCommentaire($request->request->get('commentaire'));

            $this->entityManager->persist($carburant);
            $this->entityManager->flush();

            $this->addFlash('success', 'Carburant ajouté avec succès.');
            
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de l\'ajout du carburant: ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'carburant']);
    }

    #[Route('/carburant/faire-le-plein', name: 'app_espacepro_faire_le_plein', methods: ['POST'])]
    public function faireLePlein(Request $request): Response
    {
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);

        if (!$agence) {
            $this->addFlash('error', 'Aucune agence trouvée pour votre compte.');
            return $this->redirectToRoute('app_espacepro');
        }

        // Récupérer l'ID du véhicule depuis la requête
        $vehiculeId = $request->request->get('vehicule_id');
        
        if (!$vehiculeId) {
            $this->addFlash('error', 'ID de véhicule manquant.');
            return $this->redirectToRoute('app_espacepro');
        }

        // Récupérer le véhicule
        $vehicule = $this->entityManager->getRepository(Vehicule::class)->find($vehiculeId);
        
        if (!$vehicule) {
            $this->addFlash('error', 'Véhicule non trouvé.');
            return $this->redirectToRoute('app_espacepro');
        }

        // Vérifier que le véhicule appartient à l'agence
        if ($vehicule->getAgence() !== $agence) {
            $this->addFlash('error', 'Accès non autorisé à ce véhicule.');
            return $this->redirectToRoute('app_espacepro');
        }

        try {
            // Créer une réservation interne pour le plein
            $reservationInterne = new Reservation();
            $reservationInterne->setUser($user);
            $reservationInterne->setVehicule($vehicule);
            $reservationInterne->setDateReservation(new \DateTime());
            $reservationInterne->setDateDebut(new \DateTime());
            $reservationInterne->setDateFin(new \DateTime());
            $reservationInterne->setPrixTotal(0);
            $reservationInterne->setStatut('terminee');
            $reservationInterne->setNumeroReservation('PLEIN-' . uniqid());

            $this->entityManager->persist($reservationInterne);
            $this->entityManager->flush();

            // Enregistrer l'opération de plein
            $carburant = new Carburant();
            $carburant->setReservation($reservationInterne);
            $carburant->setDate(new \DateTime($request->request->get('date')));
            $carburant->setType('plein');
            $carburant->setQuantite((float)$request->request->get('quantite'));
            $carburant->setCoutTotal((float)$request->request->get('cout_total'));
            $carburant->setKilometrage((int)$request->request->get('kilometrage'));
            $carburant->setCommentaire($request->request->get('commentaire'));

            $this->entityManager->persist($carburant);
            $this->entityManager->flush();

            $this->addFlash('success', 'Plein enregistré avec succès.');
            
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de l\'enregistrement du plein: ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'carburant']);
    }

    #[Route('/carburant/{id}/details', name: 'app_espacepro_carburant_details', methods: ['GET'])]
    public function getCarburantDetails(int $id): JsonResponse
    {
        $vehicule = $this->entityManager->getRepository(Vehicule::class)->find($id);
        
        if (!$vehicule) {
            return new JsonResponse(['success' => false, 'message' => 'Véhicule non trouvé'], 404);
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($vehicule->getAgence() !== $agence) {
            return new JsonResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
        }

        // Récupérer les données de carburant (simulées pour l'exemple)
        $data = [
            'vehicule' => $vehicule->getMarque() . ' ' . $vehicule->getModele(),
            'dernier_plein' => '15/01/2024',
            'niveau_actuel' => '65',
            'consommation_moyenne' => '6.2 L/100km',
            'cout_mois' => '245',
            'distance_parcourue' => '1250',
            'nombre_pleins' => '8',
        ];

        return new JsonResponse(['success' => true, 'data' => $data]);
    }

    #[Route('/document/add', name: 'app_espacepro_add_document', methods: ['POST'])]
    public function addDocument(Request $request): Response
    {
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);

        $document = new Document();
        $document->setType($request->request->get('type'));
        // Utiliser setNomFichier pour la description temporairement
        $document->setNomFichier($request->request->get('description'));
        
        if ($request->request->get('date_expiration')) {
            $document->setDateExpiration(new \DateTime($request->request->get('date_expiration')));
        }
        
        $document->setStatut('valide');
        $document->setDateUpload(new \DateTime());

        // Associer le véhicule si spécifié
        if ($request->request->get('vehicule_id')) {
            $vehicule = $this->entityManager->getRepository(Vehicule::class)->find($request->request->get('vehicule_id'));
            if ($vehicule && $vehicule->getAgence() === $agence) {
                $document->setVehicule($vehicule);
            }
        }

        // Gérer l'upload de fichier
        if ($request->files->get('fichier')) {
            $file = $request->files->get('fichier');
            $fileName = uniqid().'.'.$file->guessExtension();
            $file->move($this->getParameter('kernel.project_dir').'/public/uploads/documents/', $fileName);
            $document->setNomFichier($fileName);
            $document->setUrlFichier('/uploads/documents/'.$fileName);
        }

        $this->entityManager->persist($document);
        $this->entityManager->flush();

        $this->addFlash('success', 'Document ajouté avec succès.');
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'documents']);
    }

    #[Route('/document/update', name: 'app_espacepro_update_document', methods: ['POST'])]
    public function updateDocument(Request $request): Response
    {
        $documentId = $request->request->get('document_id');
        $document = $this->entityManager->getRepository(Document::class)->find($documentId);

        if (!$document) {
            $this->addFlash('error', 'Document non trouvé.');
            return $this->redirectToRoute('app_espacepro');
        }

        $document->setType($request->request->get('type'));
        // Utiliser setNomFichier pour la description
        $document->setNomFichier($request->request->get('description'));
        $document->setStatut($request->request->get('statut'));
        
        if ($request->request->get('date_expiration')) {
            $document->setDateExpiration(new \DateTime($request->request->get('date_expiration')));
        }

        $this->entityManager->flush();

        $this->addFlash('success', 'Document modifié avec succès.');
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'documents']);
    }

    #[Route('/document/{id}/telecharger', name: 'app_espacepro_telecharger_document')]
public function telechargerDocument(int $id): Response
{
    $document = $this->entityManager->getRepository(Document::class)->find($id);
    
    if (!$document) {
        throw $this->createNotFoundException('Document non trouvé');
    }

    // Vérifier les droits
    $user = $this->security->getUser();
    $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
    
    if ($document->getVehicule() && $document->getVehicule()->getAgence() !== $agence) {
        throw $this->createAccessDeniedException('Accès non autorisé');
    }

    $filePath = $this->getParameter('kernel.project_dir').'/public'.$document->getUrlFichier();
    
    if (!file_exists($filePath)) {
        throw $this->createNotFoundException('Fichier non trouvé: ' . $filePath);
    }

    // Créer la réponse
    $response = new Response(file_get_contents($filePath));
    
    // Déterminer le type MIME
    $mimeType = mime_content_type($filePath);
    if ($mimeType === false) {
        $mimeType = 'application/octet-stream';
    }
    
    $response->headers->set('Content-Type', $mimeType);
    $response->headers->set('Content-Disposition', 
        'attachment; filename="' . $document->getNomFichier() . '"');
    $response->headers->set('Content-Length', filesize($filePath));
    
    return $response;
}

#[Route('/api/revenus-mensuels', name: 'app_espacepro_revenus_mensuels', methods: ['GET'])]
public function getRevenusMensuels(): JsonResponse
{
    $user = $this->security->getUser();
    $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);

    if (!$agence) {
        return new JsonResponse(['success' => false, 'message' => 'Agence non trouvée'], 404);
    }

    // Récupérer les 12 derniers mois
    $endDate = new \DateTime();
    $startDate = (new \DateTime())->modify('-11 months');
    
    $revenusMensuels = [];
    $current = clone $startDate;
    
    while ($current <= $endDate) {
        $mois = $current->format('Y-m');
        $revenusMensuels[$mois] = [
            'mois' => $current->format('M Y'),
            'revenus' => 0,
            'reservations' => 0
        ];
        $current->modify('+1 month');
    }

    // Récupérer les réservations des 12 derniers mois
    $reservations = $this->entityManager->getRepository(Reservation::class)
        ->createQueryBuilder('r')
        ->join('r.vehicule', 'v')
        ->where('v.agence = :agence')
        ->andWhere('r.dateReservation >= :startDate')
        ->andWhere('r.statut IN (:statuts)')
        ->setParameter('agence', $agence)
        ->setParameter('startDate', $startDate->format('Y-m-01'))
        ->setParameter('statuts', ['confirmee', 'en_cours', 'terminee'])
        ->getQuery()
        ->getResult();

    // Calculer les revenus par mois
    foreach ($reservations as $reservation) {
        $mois = $reservation->getDateReservation()->format('Y-m');
        if (isset($revenusMensuels[$mois])) {
            $revenusMensuels[$mois]['revenus'] += (float) $reservation->getPrixTotal();
            $revenusMensuels[$mois]['reservations']++;
        }
    }

    // Convertir en format pour le graphique
    $data = [
        'labels' => array_column($revenusMensuels, 'mois'),
        'revenus' => array_column($revenusMensuels, 'revenus'),
        'reservations' => array_column($revenusMensuels, 'reservations')
    ];

    return new JsonResponse(['success' => true, 'data' => $data]);
}


    #[Route('/document/visualiser/{id}', name: 'app_espacepro_visualiser_document', methods: ['GET'])]
    public function visualiserDocument(int $id): Response
    {
        $document = $this->entityManager->getRepository(Document::class)->find($id);
        
        if (!$document) {
            throw $this->createNotFoundException('Document non trouvé');
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($document->getVehicule() && $document->getVehicule()->getAgence() !== $agence) {
            throw $this->createAccessDeniedException('Accès non autorisé');
        }

        $filePath = $this->getParameter('kernel.project_dir').'/public'.$document->getUrlFichier();
        
        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('Fichier non trouvé');
        }

        // Pour les PDF, on peut les afficher directement
        if (pathinfo($filePath, PATHINFO_EXTENSION) === 'pdf') {
            $response = new Response(file_get_contents($filePath));
            $response->headers->set('Content-Type', 'application/pdf');
            $response->headers->set('Content-Disposition', 'inline; filename="' . $document->getNomFichier() . '"');
            return $response;
        }

        // Pour les images, on peut aussi les afficher
        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array(strtolower(pathinfo($filePath, PATHINFO_EXTENSION)), $imageExtensions)) {
            $response = new Response(file_get_contents($filePath));
            $response->headers->set('Content-Type', mime_content_type($filePath));
            return $response;
        }

        // Pour les autres types, on télécharge
        return $this->redirectToRoute('app_espacepro_telecharger_document', ['id' => $id]);
    }

    #[Route('/reservation/update', name: 'app_espacepro_update_reservation', methods: ['POST'])]
    public function updateReservation(Request $request): Response
    {
        $reservationId = $request->request->get('reservation_id');
        $reservation = $this->entityManager->getRepository(Reservation::class)->find($reservationId);

        if (!$reservation) {
            $this->addFlash('error', 'Réservation non trouvée.');
            return $this->redirectToRoute('app_espacepro');
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($reservation->getVehicule()->getAgence() !== $agence) {
            $this->addFlash('error', 'Accès non autorisé.');
            return $this->redirectToRoute('app_espacepro');
        }

        $reservation->setStatut($request->request->get('statut'));
        $reservation->setDateDebut(new \DateTime($request->request->get('date_debut')));
        $reservation->setDateFin(new \DateTime($request->request->get('date_fin')));
        $reservation->setLieuDepart($request->request->get('lieu_depart'));
        $reservation->setLieuRetour($request->request->get('lieu_retour'));
        $reservation->setPrixTotal($request->request->get('prix_total'));
        $reservation->setCommentaire($request->request->get('commentaire'));

        $this->entityManager->flush();

        $this->addFlash('success', 'Réservation modifiée avec succès.');
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'reservations']);
    }

    #[Route('/reservation/{id}/details', name: 'app_espacepro_reservation_details', methods: ['GET'])]
    public function getReservationDetails(int $id): JsonResponse
    {
        $reservation = $this->entityManager->getRepository(Reservation::class)->find($id);
        
        if (!$reservation) {
            return new JsonResponse(['success' => false, 'message' => 'Réservation non trouvée'], 404);
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($reservation->getVehicule()->getAgence() !== $agence) {
            return new JsonResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
        }

        $data = [
            'id' => $reservation->getId(),
            'numero_reservation' => $reservation->getNumeroReservation(),
            'client' => $reservation->getUser()->getPrenom() . ' ' . $reservation->getUser()->getNom(),
            'vehicule' => $reservation->getVehicule()->getMarque() . ' ' . $reservation->getVehicule()->getModele(),
            'date_debut' => $reservation->getDateDebut()->format('d/m/Y'),
            'date_fin' => $reservation->getDateFin()->format('d/m/Y'),
            'prix_total' => $reservation->getPrixTotal(),
            'statut' => $reservation->getStatut(),
            'lieu_depart' => $reservation->getLieuDepart(),
            'lieu_retour' => $reservation->getLieuRetour(),
            'commentaire' => $reservation->getCommentaire(),
        ];

        return new JsonResponse(['success' => true, 'data' => $data]);
    }

    #[Route('/client/{id}/details', name: 'app_espacepro_client_details', methods: ['GET'])]
    public function getClientDetails(int $id): JsonResponse
    {
        $client = $this->entityManager->getRepository(User::class)->find($id);
        
        if (!$client) {
            return new JsonResponse(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        $data = [
            'id' => $client->getId(),
            'prenom' => $client->getPrenom(),
            'nom' => $client->getNom(),
            'email' => $client->getEmail(),
            'telephone' => $client->getTelephone(),
            'adresse' => $client->getAdresse(),
            'ville' => $client->getVille(),
            'code_postal' => $client->getCodePostal(),
        ];

        return new JsonResponse(['success' => true, 'data' => $data]);
    }

    #[Route('/client/contacter', name: 'app_espacepro_contacter_client', methods: ['POST'])]
    public function contacterClient(Request $request, MailerInterface $mailer): Response
    {
        $clientId = $request->request->get('client_id');
        $client = $this->entityManager->getRepository(User::class)->find($clientId);

        if (!$client) {
            $this->addFlash('error', 'Client non trouvé.');
            return $this->redirectToRoute('app_espacepro');
        }

        $sujet = $request->request->get('sujet');
        $messageContent = $request->request->get('message');
        
        // Récupérer l'agence de l'utilisateur connecté
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);

        try {
            // Créer l'email
            $email = (new Email())
                ->from('noreply@safarloc.com')
                ->to($client->getEmail())
                ->subject($sujet)
                ->html($this->renderView('emails/contact_client.html.twig', [
                    'client' => $client,
                    'agence' => $agence,
                    'sujet' => $sujet,
                    'message_content' => $messageContent,
                    'expediteur' => $user
                ]));

            // Envoyer l'email
            $mailer->send($email);

            $this->addFlash('success', "Message envoyé avec succès à {$client->getPrenom()} {$client->getNom()}");

        } catch (\Exception $e) {
            $this->addFlash('error', "Erreur lors de l'envoi de l'email : " . $e->getMessage());
        }

        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'clients']);
    }

    #[Route('/profile/update', name: 'app_espacepro_update_profile', methods: ['POST'])]
    public function updateProfile(Request $request, UserPasswordHasherInterface $passwordHasher): Response
    {
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);

  

        // Mettre à jour les informations de l'agence
        if ($agence) {
            $agence->setNom($request->request->get('agence_nom'));
            $agence->setAdresse($request->request->get('adresse'));
            $agence->setVille($request->request->get('ville'));
            $agence->setCodePostal($request->request->get('code_postal'));
            $agence->setTelephone($request->request->get('agence_telephone'));
            $agence->setEmail($request->request->get('agence_email'));
            $agence->setSiret($request->request->get('agence_siret'));
            $agence->setResponsable($request->request->get('agence_responsable'));
        }

        // Gérer le changement de mot de passe
        $currentPassword = $request->request->get('current_password');
        $newPassword = $request->request->get('new_password');
        $confirmPassword = $request->request->get('confirm_password');

        if ($currentPassword && $newPassword && $confirmPassword) {
            if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
                $this->addFlash('error', 'Le mot de passe actuel est incorrect.');
                return $this->redirectToRoute('app_espacepro', ['_fragment' => 'profil']);
            }

            if ($newPassword !== $confirmPassword) {
                $this->addFlash('error', 'Les nouveaux mots de passe ne correspondent pas.');
                return $this->redirectToRoute('app_espacepro', ['_fragment' => 'profil']);
            }

            $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
        }

        $this->entityManager->flush();

        $this->addFlash('success', 'Profil mis à jour avec succès.');
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'profil']);
    }

    #[Route('/finances/retirer', name: 'app_espacepro_retirer_fonds', methods: ['POST'])]
    public function retirerFonds(Request $request): Response
    {
        $montant = $request->request->get('montant');
        $methode = $request->request->get('methode');
        
        $this->addFlash('success', "Demande de retrait de {$montant}€ par {$methode} envoyée avec succès.");
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'finances']);
    }

    #[Route('/finances/deposer', name: 'app_espacepro_deposer_fonds', methods: ['POST'])]
    public function deposerFonds(Request $request): Response
    {
        $montant = $request->request->get('montant');
        $methode = $request->request->get('methode');
        
        $this->addFlash('success', "Dépôt de {$montant}€ par {$methode} effectué avec succès.");
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'finances']);
    }

    #[Route('/contrat/generer/{reservationId}', name: 'app_espacepro_generer_contrat', methods: ['GET'])]
    public function genererContrat(int $reservationId): Response
    {
        $reservation = $this->entityManager->getRepository(Reservation::class)->find($reservationId);
        
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation non trouvée');
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($reservation->getVehicule()->getAgence() !== $agence) {
            throw $this->createAccessDeniedException('Accès non autorisé');
        }

        // Générer le PDF du contrat (vous pouvez utiliser Dompdf ou autre bibliothèque)
        $html = $this->renderView('contrats/contrat_location.html.twig', [
            'reservation' => $reservation,
            'agence' => $agence,
            'date_generation' => new \DateTime(),
        ]);

        $filename = "contrat_location_{$reservation->getNumeroReservation()}.pdf";

        // Pour l'instant, retourner un message
        $this->addFlash('success', "Contrat {$filename} généré avec succès.");
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'documents']);
    }

    #[Route('/contrat/envoyer/{reservationId}', name: 'app_espacepro_envoyer_contrat', methods: ['POST'])]
    public function envoyerContrat(int $reservationId, MailerInterface $mailer): JsonResponse
    {
        $reservation = $this->entityManager->getRepository(Reservation::class)->find($reservationId);
        
        if (!$reservation) {
            return new JsonResponse(['success' => false, 'message' => 'Réservation non trouvée'], 404);
        }

        // Vérifier les droits
        $user = $this->security->getUser();
        $agence = $this->entityManager->getRepository(Agence::class)->findOneBy(['user' => $user]);
        
        if ($reservation->getVehicule()->getAgence() !== $agence) {
            return new JsonResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
        }

        try {
            $client = $reservation->getUser();
            
            $email = (new Email())
                ->from('noreply@safarloc.com')
                ->to($client->getEmail())
                ->subject('Votre contrat de location SafarLoc')
                ->html($this->renderView('emails/envoi_contrat.html.twig', [
                    'client' => $client,
                    'reservation' => $reservation,
                    'agence' => $agence,
                ]));

            $mailer->send($email);

            return new JsonResponse(['success' => true, 'message' => 'Contrat envoyé avec succès']);

        } catch (\Exception $e) {
            return new JsonResponse(['success' => false, 'message' => 'Erreur lors de l\'envoi du contrat: ' . $e->getMessage()], 500);
        }
    }

    #[Route('/contrat/modele/{type}/{langue}', name: 'app_espacepro_modele_contrat', methods: ['GET'])]
    public function modeleContrat(string $type, string $langue): Response
    {
        // Générer un modèle de contrat vide
        $filename = "modele_contrat_{$type}_{$langue}.pdf";

        $this->addFlash('success', "Modèle de contrat {$filename} généré avec succès.");
        return $this->redirectToRoute('app_espacepro', ['_fragment' => 'documents']);
    }

    private function calculateStats(array $vehicules, array $reservations, array $maintenances, array $incidents): array
    {
        $now = new \DateTime();
        $currentMonth = $now->format('m');
        $currentYear = $now->format('Y');

        // Revenus du mois (simplifié)
        $revenusMois = 0;
        foreach ($reservations as $reservation) {
            if ($reservation->getDateReservation() && 
                $reservation->getDateReservation()->format('m') == $currentMonth && 
                $reservation->getDateReservation()->format('Y') == $currentYear) {
                $revenusMois += (float) ($reservation->getPrixTotal() ?? 0);
            }
        }

        // Réservations en cours
        $reservationsEnCours = array_filter($reservations, function($reservation) {
            return $reservation->getStatut() === 'en_cours';
        });

        // Maintenances planifiées
        $maintenancesPlanifiees = array_filter($maintenances, function($maintenance) {
            return $maintenance->getStatut() === 'planifiee';
        });

        // Maintenances en cours
        $maintenancesEnCours = array_filter($maintenances, function($maintenance) {
            return $maintenance->getStatut() === 'en_cours';
        });

        // Incidents non résolus
        $incidentsNonResolus = array_filter($incidents, function($incident) {
            return $incident->getStatut() !== 'resolu';
        });

        // Clients uniques
        $clientsUniques = [];
        foreach ($reservations as $reservation) {
            $clientId = $reservation->getUser()->getId();
            if (!isset($clientsUniques[$clientId])) {
                $clientsUniques[$clientId] = $reservation->getUser();
            }
        }

        return [
            'total_vehicules' => count($vehicules),
            'vehicules_en_location' => count(array_filter($vehicules, fn($v) => $v->getStatut() === 'en_location')),
            'reservations_en_cours' => count($reservationsEnCours),
            'reservations_confirmees' => count(array_filter($reservations, fn($r) => $r->getStatut() === 'confirmee')),
            'reservations_terminees' => count(array_filter($reservations, fn($r) => $r->getStatut() === 'terminee')),
            'revenus_mois' => $revenusMois,
            'note_moyenne' => 4.8,
            'total_clients' => count($clientsUniques),
            'maintenances_planifiees' => count($maintenancesPlanifiees),
            'maintenances_en_cours' => count($maintenancesEnCours),
            'incidents_non_resolus' => count($incidentsNonResolus),
        ];
    }
}