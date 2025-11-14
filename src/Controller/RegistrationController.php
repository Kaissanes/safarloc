<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Service\VerificationCodeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class RegistrationController extends AbstractController
{
    private VerificationCodeService $verificationCodeService;

    public function __construct(VerificationCodeService $verificationCodeService)
    {
        $this->verificationCodeService = $verificationCodeService;
    }

    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): Response
    {
        // Si c'est une requête AJAX pour l'inscription
        if ($request->isXmlHttpRequest() || $request->headers->get('Content-Type') === 'application/json') {
            return $this->handleAjaxRegistration($request, $userPasswordHasher, $entityManager);
        }

        // Affichage normal du formulaire
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            return $this->processRegistration($user, $userPasswordHasher, $entityManager);
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }

    /**
     * Gère l'inscription via AJAX
     */
    private function handleAjaxRegistration(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        if ($data === null) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Données JSON invalides'
            ], Response::HTTP_BAD_REQUEST);
        }
        
        // Validation des données
        $errors = $this->validateRegistrationData($data);
        if (!empty($errors)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $errors
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Vérifier si l'email existe déjà
            $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $data['email']]);
            if ($existingUser) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Un compte avec cet email existe déjà'
                ], Response::HTTP_BAD_REQUEST);
            }

            // Création de l'utilisateur temporaire
            $user = new User();
            $user->setNom($data['nom']);
            $user->setPrenom($data['prenom']);
            $user->setEmail($data['email']);
            $user->setTelephone($data['telephone']);
            $user->setPassword(
                $userPasswordHasher->hashPassword($user, $data['password'])
            );
            $user->setIsVerified(false);

            // Stocker l'utilisateur en session via la request
            $request->getSession()->set('pending_user', [
                'nom' => $user->getNom(),
                'prenom' => $user->getPrenom(),
                'email' => $user->getEmail(),
                'telephone' => $user->getTelephone(),
                'password' => $user->getPassword(),
            ]);

            // Envoyer le code de vérification
            $this->verificationCodeService->sendVerificationCode($user);

            return new JsonResponse([
                'success' => true,
                'message' => 'Un code de vérification a été envoyé à votre email.',
                'email' => $user->getEmail(),
                'step' => 'verification'
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la création du compte : ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Route pour vérifier le code et finaliser l'inscription
     */
   /**
 * Route pour vérifier le code et finaliser l'inscription
 */
#[Route('/verify-code', name: 'app_verify_code', methods: ['POST'])]
public function verifyCode(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): JsonResponse
{
    $data = json_decode($request->getContent(), true);
    $code = $data['code'] ?? '';
    $email = $data['email'] ?? '';

    if (!$code || !$email) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Code et email requis'
        ], Response::HTTP_BAD_REQUEST);
    }

    try {
        // Récupérer l'utilisateur depuis la session via la request
        $session = $request->getSession();
        $pendingUserData = $session->get('pending_user');
        
        if (!$pendingUserData || $pendingUserData['email'] !== $email) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Session d\'inscription non trouvée ou expirée'
            ], Response::HTTP_NOT_FOUND);
        }

        // Créer un utilisateur temporaire pour la vérification
        $user = new User();
        $user->setEmail($email);

        // Vérifier le code
        if ($this->verificationCodeService->verifyCode($user, $code)) {
            // Code valide, créer l'utilisateur définitivement
            $user = new User();
            $user->setNom($pendingUserData['nom']);
            $user->setPrenom($pendingUserData['prenom']);
            $user->setEmail($pendingUserData['email']);
            $user->setTelephone($pendingUserData['telephone']);
            $user->setPassword($pendingUserData['password']);
            $user->setIsVerified(true);
            $user->setRoles(['ROLE_USER']);

            $entityManager->persist($user);
            $entityManager->flush();

            // Nettoyer la session
            $session->remove('pending_user');

            return new JsonResponse([
                'success' => true,
                'message' => 'Compte vérifié et activé avec succès ! Vous pouvez maintenant vous connecter.',
                'redirect' => $this->generateUrl('app_login') // Ajout de la redirection
            ]);
        } else {
            return new JsonResponse([
                'success' => false,
                'message' => 'Code invalide ou expiré'
            ], Response::HTTP_BAD_REQUEST);
        }

    } catch (\Exception $e) {
        return new JsonResponse([
            'success' => false,
            'message' => 'Erreur lors de la vérification : ' . $e->getMessage()
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}

    /**
     * Route pour renvoyer le code
     */
    #[Route('/resend-code', name: 'app_resend_code', methods: ['POST'])]
    public function resendCode(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $email = $data['email'] ?? '';

        if (!$email) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Email requis'
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Récupérer depuis la session via la request
            $session = $request->getSession();
            $pendingUserData = $session->get('pending_user');
            
            if (!$pendingUserData || $pendingUserData['email'] !== $email) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Session d\'inscription non trouvée ou expirée'
                ], Response::HTTP_NOT_FOUND);
            }

            // Créer un utilisateur temporaire pour l'envoi
            $user = new User();
            $user->setEmail($email);
            $user->setNom($pendingUserData['nom']);
            $user->setPrenom($pendingUserData['prenom']);

            $this->verificationCodeService->sendVerificationCode($user);

            return new JsonResponse([
                'success' => true,
                'message' => 'Nouveau code envoyé avec succès'
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de l\'envoi du code : ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Traitement de l'inscription normale (non-AJAX)
     */
    private function processRegistration(User $user, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): Response
    {
        $user->setPassword(
            $userPasswordHasher->hashPassword(
                $user,
                $user->getPlainPassword()
            )
        );

        $user->setIsVerified(false);

        $entityManager->persist($user);
        $entityManager->flush();

        // Envoyer le code de vérification
        $this->verificationCodeService->sendVerificationCode($user);

        $this->addFlash('success', 'Un code de vérification a été envoyé à votre adresse email.');

        return $this->redirectToRoute('app_register');
    }

    /**
     * Validation des données d'inscription
     */
    private function validateRegistrationData(array $data): array
    {
        $errors = [];

        if (empty($data['nom'])) {
            $errors['nom'] = 'Le nom est obligatoire';
        }

        if (empty($data['prenom'])) {
            $errors['prenom'] = 'Le prénom est obligatoire';
        }

        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'L\'email n\'est pas valide';
        }

        if (empty($data['telephone'])) {
            $errors['telephone'] = 'Le téléphone est obligatoire';
        }

        if (empty($data['password']) || strlen($data['password']) < 6) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 6 caractères';
        }

        if ($data['password'] !== $data['confirmPassword']) {
            $errors['confirmPassword'] = 'Les mots de passe ne correspondent pas';
        }

        if (empty($data['agreeTerms'])) {
            $errors['agreeTerms'] = 'Vous devez accepter les conditions d\'utilisation';
        }

        return $errors;
    }
}