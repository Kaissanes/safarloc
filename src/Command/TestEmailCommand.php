<?php

namespace App\Command;

use App\Entity\User;
use App\Service\PasswordResetService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class TestEmailCommand extends Command
{
    protected static $defaultName = 'app:test-email';
    protected static $defaultDescription = 'Test email sending functionality';

    public function __construct(
        private PasswordResetService $passwordResetService,
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Test email sending functionality')
            ->setHelp('This command tests the email sending functionality for password reset');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Test Email Sending');

        // Récupérer un utilisateur
        $user = $this->entityManager->getRepository(User::class)->findOneBy([]);
        
        if (!$user) {
            $io->error('Aucun utilisateur trouvé dans la base de données');
            return Command::FAILURE;
        }

        $io->note('Utilisateur trouvé: ' . $user->getEmail());

        try {
            $io->section('Envoi de l\'email...');
            
            $result = $this->passwordResetService->sendPasswordResetEmail($user);
            
            if ($result) {
                $io->success('✅ Email envoyé avec succès à: ' . $user->getEmail());
                $io->note('Vérifiez votre boîte de réception et les spams');
            } else {
                $io->error('❌ Erreur lors de l\'envoi de l\'email');
            }

            return $result ? Command::SUCCESS : Command::FAILURE;

        } catch (\Exception $e) {
            $io->error('❌ Exception: ' . $e->getMessage());
            $io->note('Stack trace: ' . $e->getTraceAsString());
            return Command::FAILURE;
        }
    }
}