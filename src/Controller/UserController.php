<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/user')]
class UserController extends AbstractController
{
    #[Route('/', name: 'app_user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('user/index.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_user_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = new User();
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('user/new.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_user_show', methods: ['GET'])]
    public function show(User $user): Response
    {
        return $this->render('user/show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_user_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('user/edit.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }

  #[Route('/{id}/change-role', name: 'app_user_change_role', methods: ['POST'])]
public function changeRole(Request $request, User $user, EntityManagerInterface $entityManager): Response
{
    // Vérification du token CSRF
    if (!$this->isCsrfTokenValid('change-role'.$user->getId(), $request->request->get('_token'))) {
        if ($request->isXmlHttpRequest()) {
            return $this->json(['error' => 'Token CSRF invalide.'], 400);
        }
        $this->addFlash('error', 'Token CSRF invalide.');
        return $this->redirectToRoute('app_user_index');
    }

    $newRole = $request->request->get('role');
    $availableRoles = ['ROLE_USER', 'ROLE_ADMIN', 'ROLE_MODERATOR', 'ROLE_AGENCE'];

    if (!in_array($newRole, $availableRoles)) {
        if ($request->isXmlHttpRequest()) {
            return $this->json(['error' => 'Rôle invalide.'], 400);
        }
        $this->addFlash('error', 'Rôle invalide.');
        return $this->redirectToRoute('app_user_index');
    }

    try {
        // Si le nouveau rôle est ROLE_USER, on garde seulement ROLE_USER
        if ($newRole === 'ROLE_USER') {
            $user->setRoles(['ROLE_USER']);
        } else {
            // Sinon, on garde ROLE_USER et on ajoute le nouveau rôle
            $user->setRoles([$newRole, 'ROLE_USER']);
        }
        
        $entityManager->flush();

        // Fonction pour obtenir le label du rôle
        $getRoleLabel = function($role) {
            $roles = [
                'ROLE_USER' => 'Utilisateur',
                'ROLE_ADMIN' => 'Administrateur',
                'ROLE_MODERATOR' => 'Modérateur',
                'ROLE_AGENCE' => 'Agence'
            ];
            return $roles[$role] ?? $role;
        };

        if ($request->isXmlHttpRequest()) {
            return $this->json([
                'success' => true,
                'message' => sprintf('Rôle de %s %s changé en %s avec succès.', 
                    $user->getPrenom(), 
                    $user->getNom(), 
                    $getRoleLabel($newRole)
                ),
                'newRole' => $newRole,
                'roleLabel' => $getRoleLabel($newRole)
            ]);
        }

        $this->addFlash('success', sprintf('Rôle de %s %s changé en %s avec succès.', 
            $user->getPrenom(), 
            $user->getNom(), 
            $getRoleLabel($newRole)
        ));

    } catch (\Exception $e) {
        if ($request->isXmlHttpRequest()) {
            return $this->json(['error' => 'Erreur lors du changement de rôle: ' . $e->getMessage()], 500);
        }
        $this->addFlash('error', 'Erreur lors du changement de rôle: ' . $e->getMessage());
    }

    return $this->redirectToRoute('app_user_index');
}

    private function getRoleLabel(string $role): string
    {
        $roles = [
            'ROLE_USER' => 'Utilisateur',
            'ROLE_ADMIN' => 'Administrateur',
            'ROLE_MODERATOR' => 'Modérateur',
            'ROLE_AGENCE' => 'Agence'
        ];

        return $roles[$role] ?? $role;
    }

    #[Route('/{id}', name: 'app_user_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$user->getId(), $request->request->get('_token'))) {
            try {
                $entityManager->remove($user);
                $entityManager->flush();
                
                $this->addFlash('success', 'Utilisateur supprimé avec succès.');
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la suppression : ' . $e->getMessage());
                error_log('Erreur suppression user: ' . $e->getMessage());
            }
        } else {
            $this->addFlash('error', 'Token CSRF invalide.');
        }

        return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
    }
}