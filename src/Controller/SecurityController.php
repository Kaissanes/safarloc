<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\GoogleOAuthService;
use App\Service\PasswordResetService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    private $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

   #[Route(path: '/login', name: 'app_login')]
public function login(AuthenticationUtils $authenticationUtils, Request $request): Response
{
    // Si l'utilisateur est déjà connecté, rediriger directement vers le site
    if ($this->getUser()) {
        return $this->redirectToRoute('app_profile');
    }

    // get the login error if there is one
    $error = $authenticationUtils->getLastAuthenticationError();
    
    // Vérifier si la session a expiré
    $sessionExpired = $request->query->get('session_expired');
    if ($sessionExpired) {
        $error = new AuthenticationExpiredException('Votre session a expiré. Veuillez vous reconnecter.');
    }
    
    // last username entered by the user
    $lastUsername = $authenticationUtils->getLastUsername();

    return $this->render('security/login.html.twig', [
        'last_username' => $lastUsername, 
        'error' => $error,
        'session_expired' => $sessionExpired
    ]);
}
    
    /**
     * Route optionnelle pour la redirection après connexion
     * Protégée pour éviter les accès directs
     */
    #[Route('/after-login', name: 'app_after_login')]
    public function afterLogin(): Response
    {
        // Vérifier si l'utilisateur est connecté
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }
        // Redirection basée sur le rôle
        if ($this->isGranted('ROLE_AGENCE')) {
            $this->addFlash('success', 'Bienvenue Agence  !');
            return $this->redirectToRoute('app_espacepro');
        }
        

        // Redirection basée sur le rôle
        if ($this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('success', 'Bienvenue Administrateur !');
            return $this->redirectToRoute('app_dashboard');
        }

        // Pour les utilisateurs normaux
        return $this->redirectToRoute('app_profile');
    }
   
    
    /**
     * Démarre l'authentification Google
     */
    #[Route('/auth/google', name: 'google_auth')]
    public function googleAuth(GoogleOAuthService $googleOAuthService): RedirectResponse
    {
        // Debug: Vérifier si l'utilisateur est connecté
        if ($this->getUser()) {
            $this->logger->info('Google Auth: User is already logged in as ' . $this->getUser()->getEmail());
            $this->addFlash('info', 'Vous êtes déjà connecté.');
            return $this->redirectToRoute('app_site');
        }

        try {
            $this->logger->info('Google Auth: Starting OAuth process');
            $authUrl = $googleOAuthService->getAuthorizationUrl();
            $this->logger->info('Google Auth: Redirecting to Google: ' . $authUrl);
            
            // Redirection directe vers Google
            return new RedirectResponse($authUrl);
            
        } catch (\Exception $e) {
            $this->logger->error('Google Auth Error: ' . $e->getMessage());
            $this->addFlash('error', 'Erreur lors de la connexion Google: ' . $e->getMessage());
            return $this->redirectToRoute('app_login');
        }
    }

    /**
     * Callback après l'authentification Google
     */
    #[Route('/auth/google/callback', name: 'google_auth_callback')]
    public function googleAuthCallback(Request $request, GoogleOAuthService $googleOAuthService): Response
    {
        try {
            if ($request->get('error')) {
                throw new \Exception('Accès refusé par l\'utilisateur');
            }

            if (!$request->get('code')) {
                throw new \Exception('Code d\'autorisation manquant');
            }

            $user = $googleOAuthService->handleCallback($request);
            $googleOAuthService->loginUser($user);

            $this->addFlash('success', 'Connexion réussie avec Google !');

            // Rediriger vers la page d'accueil
            return $this->redirectToRoute('app_profile');

        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la connexion avec Google: ' . $e->getMessage());
            return $this->redirectToRoute('app_login');
        }
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    #[Route('/reset-password/{token}', name: 'app_reset_password')]
    public function resetPassword(
        string $token,
        Request $request,
        PasswordResetService $passwordResetService,
        EntityManagerInterface $entityManager
    ): Response {
        // Valider le token
        $user = $passwordResetService->validateToken($token);
        
        if (!$user) {
            $this->addFlash('error', 'Lien de réinitialisation invalide ou expiré.');
            return $this->redirectToRoute('app_login');
        }

        if ($request->isMethod('POST')) {
            $newPassword = $request->request->get('password');
            $confirmPassword = $request->request->get('confirm_password');
            
            if ($newPassword !== $confirmPassword) {
                $this->addFlash('error', 'Les mots de passe ne correspondent pas.');
            } elseif (strlen($newPassword) < 6) {
                $this->addFlash('error', 'Le mot de passe doit contenir au moins 6 caractères.');
            } else {
                // Réinitialiser le mot de passe
                $passwordResetService->resetPassword($user, $newPassword);
                
                $this->addFlash('success', 'Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.');
                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('security/reset_password.html.twig', [
            'token' => $token,
        ]);
    }

    #[Route('/forgot-password', name: 'app_forgot_password')]
public function forgotPassword(
    Request $request,
    PasswordResetService $passwordResetService,
    EntityManagerInterface $entityManager
): Response {
    if ($request->isMethod('POST')) {
        $email = $request->request->get('email');
        
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        
        if ($user) {
            $emailSent = $passwordResetService->sendPasswordResetEmail($user);
            
            if ($emailSent) {
                $this->addFlash('success', 'Un lien de réinitialisation a été envoyé à votre adresse email.');
            } else {
                $this->addFlash('error', 'Erreur lors de l\'envoi de l\'email. Veuillez réessayer.');
            }
        } else {
            // Pour des raisons de sécurité, on ne révèle pas si l'email existe
            $this->addFlash('success', 'Si votre email existe dans notre système, vous recevrez un lien de réinitialisation.');
        }
        
        // Rediriger vers la même page pour afficher les messages flash
        return $this->redirectToRoute('app_forgot_password');
    }

    return $this->render('security/forgot_password.html.twig');
}

    /**
     * Page de debug pour tester la configuration Google OAuth
     */
    #[Route('/debug/google-config', name: 'debug_google_config')]
    public function debugGoogleConfig(GoogleOAuthService $googleOAuthService): Response
    {
        try {
            $authUrl = $googleOAuthService->getAuthorizationUrl();
            
            $debugInfo = [
                'OAUTH_GOOGLE_ID' => $_ENV['OAUTH_GOOGLE_ID'] ? '✅ Set' : '❌ Missing',
                'OAUTH_GOOGLE_SECRET' => $_ENV['OAUTH_GOOGLE_SECRET'] ? '✅ Set' : '❌ Missing',
                'Redirect URI' => $this->generateUrl('google_auth_callback', [], UrlGeneratorInterface::ABSOLUTE_URL),
                'Auth URL' => $authUrl,
                'User logged in' => $this->getUser() ? 'Yes' : 'No',
            ];
            
            return $this->render('security/debug_google.html.twig', [
                'debugInfo' => $debugInfo,
                'authUrl' => $authUrl,
            ]);
            
        } catch (\Exception $e) {
            return new Response('Error: ' . $e->getMessage());
        }
    }
}