<?php

namespace App\Service;

use App\Entity\User;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

class VerificationCodeService
{
    private MailerInterface $mailer;
    private FilesystemAdapter $cache;

    public function __construct(MailerInterface $mailer)
    {
        $this->mailer = $mailer;
        $this->cache = new FilesystemAdapter();
    }

    public function sendVerificationCode(User $user): void
    {
        // Générer un code à 6 chiffres
        $code = sprintf('%06d', random_int(0, 999999));
        
        // Stocker le code dans le cache avec une expiration de 15 minutes
        $cacheKey = $this->getCacheKey($user->getEmail());
        $cacheItem = $this->cache->getItem($cacheKey);
        $cacheItem->set([
            'code' => $code,
            'attempts' => 0,
            'user_data' => [
                'nom' => $user->getNom(),
                'prenom' => $user->getPrenom(),
            ]
        ]);
        $cacheItem->expiresAfter(900); // 15 minutes
        $this->cache->save($cacheItem);

        // Envoyer l'email
        $this->sendVerificationEmail($user, $code);
    }

    public function verifyCode(User $user, string $code): bool
    {
        $cacheKey = $this->getCacheKey($user->getEmail());
        $cacheItem = $this->cache->getItem($cacheKey);

        if (!$cacheItem->isHit()) {
            return false;
        }

        $data = $cacheItem->get();

        // Vérifier le code
        if ($data['code'] === $code) {
            // Code valide, supprimer du cache
            $this->cache->delete($cacheKey);
            return true;
        }

        // Incrémenter le nombre de tentatives
        $data['attempts']++;
        $cacheItem->set($data);
        $this->cache->save($cacheItem);

        // Si trop de tentatives, supprimer le code
        if ($data['attempts'] >= 5) {
            $this->cache->delete($cacheKey);
        }

        return false;
    }

    private function sendVerificationEmail(User $user, string $code): void
    {
        $email = (new TemplatedEmail())
            ->from('noreply@safarloc.com')
            ->to($user->getEmail())
            ->subject('Votre code de vérification SAFARLOC')
            ->htmlTemplate('registration/verification_code_email.html.twig')
            ->context([
                'user' => $user,
                'code' => $code,
                'expires_at' => new \DateTime('+15 minutes'),
            ]);

        $this->mailer->send($email);
    }

    private function getCacheKey(string $email): string
    {
        return 'verification_code_' . md5($email);
    }
}