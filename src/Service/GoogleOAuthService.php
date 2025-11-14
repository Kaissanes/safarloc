<?php

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use League\OAuth2\Client\Provider\Google;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

class GoogleOAuthService
{
    private $entityManager;
    private $urlGenerator;
    private $requestStack;
    private $tokenStorage;
    private $logger;

    public function __construct(
        EntityManagerInterface $entityManager,
        UrlGeneratorInterface $urlGenerator,
        RequestStack $requestStack,
        TokenStorageInterface $tokenStorage,
        LoggerInterface $logger
    ) {
        $this->entityManager = $entityManager;
        $this->urlGenerator = $urlGenerator;
        $this->requestStack = $requestStack;
        $this->tokenStorage = $tokenStorage;
        $this->logger = $logger;
    }

    public function getGoogleProvider(): Google
    {
        // Utilisez les bonnes variables d'environnement
        return new Google([
            'clientId'     => $_ENV['OAUTH_GOOGLE_ID'],
            'clientSecret' => $_ENV['OAUTH_GOOGLE_SECRET'],
            'redirectUri'  => $this->urlGenerator->generate('google_auth_callback', [], UrlGeneratorInterface::ABSOLUTE_URL),
        ]);
    }

    public function getAuthorizationUrl(): string
    {
        try {
            $provider = $this->getGoogleProvider();
            
            // Options d'autorisation
            $options = [
                'scope' => ['email', 'profile'],
                'prompt' => 'select_account consent' // Force la sélection du compte
            ];
            
            $authUrl = $provider->getAuthorizationUrl($options);

            // Sauvegarder le state pour la vérification
            $session = $this->requestStack->getSession();
            $session->set('oauth2state', $provider->getState());
            
            $this->logger->info('Google OAuth: Authorization URL generated successfully');
            
            return $authUrl;
            
        } catch (\Exception $e) {
            $this->logger->error('Google OAuth Error generating auth URL: ' . $e->getMessage());
            throw new \Exception('Error generating Google Auth URL: ' . $e->getMessage());
        }
    }

    public function handleCallback(Request $request): User
    {
        $code = $request->get('code');
        $state = $request->get('state');
        $session = $this->requestStack->getSession();
        $sessionState = $session->get('oauth2state');

        $this->logger->info('Google OAuth Callback: Processing callback with code and state');

        // Vérifier le state
        if (empty($state) || ($sessionState && $state !== $sessionState)) {
            $this->logger->error('Google OAuth: Invalid state parameter');
            throw new \Exception('State invalide. Possible attaque CSRF.');
        }

        // Nettoyer le state de la session
        $session->remove('oauth2state');

        try {
            $provider = $this->getGoogleProvider();
            
            // Obtenir le token d'accès
            $token = $provider->getAccessToken('authorization_code', [
                'code' => $code
            ]);

            // Obtenir les informations utilisateur
            $googleUser = $provider->getResourceOwner($token);

            $this->logger->info('Google OAuth: Successfully retrieved user data for: ' . $googleUser->getEmail());

            return $this->findOrCreateUserFromGoogle($googleUser);
            
        } catch (\Exception $e) {
            $this->logger->error('Google OAuth Error during callback: ' . $e->getMessage());
            throw $e;
        }
    }

    public function findOrCreateUserFromGoogle($googleUser): User
    {
        $email = $googleUser->getEmail();
        
        $this->logger->info('Google OAuth: Finding or creating user for email: ' . $email);
        
        // Vérifier si l'utilisateur existe déjà
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

        if (!$user) {
            $this->logger->info('Google OAuth: Creating new user for: ' . $email);
            
            // Créer un nouvel utilisateur
            $user = new User();
            $user->setEmail($email);
            $user->setPrenom($googleUser->getFirstName() ?? '');  // Utilisez setPrenom au lieu de setFirstName
        $user->setNom($googleUser->getLastName() ?? ''); 
            $user->setGoogleId($googleUser->getId());
            $user->setIsVerified(true);
            $user->setRoles(['ROLE_USER']);
            
            // Générer un mot de passe aléatoire
            $user->setPassword(password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT));

            $this->entityManager->persist($user);
            $this->entityManager->flush();
            
            $this->logger->info('Google OAuth: New user created successfully');
            
        } else {
            $this->logger->info('Google OAuth: User found, updating Google ID if needed');
            
            // Mettre à jour l'ID Google si nécessaire
            if (!$user->getGoogleId()) {
                $user->setGoogleId($googleUser->getId());
                $this->entityManager->flush();
                $this->logger->info('Google OAuth: Google ID updated for existing user');
            }
        }

        return $user;
    }

    public function loginUser(User $user): void
    {
        $this->logger->info('Google OAuth: Logging in user: ' . $user->getEmail());
        
        // Créer le token d'authentification
        $token = new UsernamePasswordToken($user, 'main', $user->getRoles());
        
        // Stocker le token dans le token storage
        $this->tokenStorage->setToken($token);
        
        // Stocker le token dans la session
        $session = $this->requestStack->getSession();
        $session->set('_security_main', serialize($token));
        $session->save();
        
        $this->logger->info('Google OAuth: User logged in successfully');
    }
}