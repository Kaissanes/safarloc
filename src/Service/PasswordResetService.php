<?php

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\TokenGenerator\TokenGeneratorInterface;

class PasswordResetService
{
    public function __construct(
        private MailerInterface $mailer,
        private EntityManagerInterface $entityManager,
        private TokenGeneratorInterface $tokenGenerator,
        private UrlGeneratorInterface $urlGenerator
    ) {}

  public function sendPasswordResetEmail(User $user): bool
    {
        try {
            // Générer un token de réinitialisation
            $token = $this->tokenGenerator->generateToken();
            
            // Stocker le token et sa date d'expiration (1 heure)
            $user->setResetToken($token);
            $user->setResetTokenExpiresAt(new \DateTimeImmutable('+1 hour'));
            
            $this->entityManager->flush();

            // Créer l'URL de réinitialisation
            $resetUrl = $this->urlGenerator->generate('app_reset_password', [
                'token' => $token
            ], UrlGeneratorInterface::ABSOLUTE_URL);

            // Créer l'email
            $email = (new TemplatedEmail())
                ->from(new Address('safaringenieering@gmail.com', 'Safarloc'))
                ->to($user->getEmail())
                ->subject('Réinitialisation de votre mot de passe - Safarloc')
                ->htmlTemplate('emails/password_reset.html.twig')
                ->context([
                    'user' => $user,
                    'resetUrl' => $resetUrl, // CORRECTION : Ajouter resetUrl
                    'token' => $token,       // Garder token aussi pour compatibilité
                    'expiration_date' => new \DateTimeImmutable('+1 hour'),
                ]);

            $this->mailer->send($email);
            
            error_log("✅ Email de réinitialisation envoyé à: " . $user->getEmail());
            return true;
            
        } catch (\Exception $e) {
            error_log("❌ Erreur envoi email réinitialisation: " . $e->getMessage());
            return false;
        }
    }

    public function validateToken(string $token): ?User
    {
        $user = $this->entityManager->getRepository(User::class)
            ->findOneBy(['resetToken' => $token]);

        if (!$user) {
            return null;
        }

        // Vérifier l'expiration du token
        if ($user->getResetTokenExpiresAt() < new \DateTimeImmutable()) {
            return null;
        }

        return $user;
    }

    public function resetPassword(User $user, string $newPassword): void
    {
        // Hasher le nouveau mot de passe
        $user->setPassword(password_hash($newPassword, PASSWORD_DEFAULT));
        
        // Invalider le token
        $user->setResetToken(null);
        $user->setResetTokenExpiresAt(null);
        
        $this->entityManager->flush();
    }
}