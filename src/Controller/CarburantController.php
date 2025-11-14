<?php

namespace App\Controller;

use App\Entity\Carburant;
use App\Form\CarburantType;
use App\Repository\CarburantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/carburant')]
#[IsGranted('ROLE_USER')]
class CarburantController extends AbstractController
{
    #[Route('/', name: 'app_carburant_index', methods: ['GET'])]
    public function index(CarburantRepository $carburantRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_GESTIONNAIRE');

        return $this->render('carburant/index.html.twig', [
            'carburants' => $carburantRepository->findBy([], ['date' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_carburant_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_GESTIONNAIRE')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $carburant = new Carburant();
        $form = $this->createForm(CarburantType::class, $carburant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $entityManager->persist($carburant);
                $entityManager->flush();

                $this->addFlash('success', 'L\'enregistrement carburant a été créé avec succès.');

                return $this->redirectToRoute('app_carburant_index', [], Response::HTTP_SEE_OTHER);
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la création : ' . $e->getMessage());
            }
        }

        return $this->render('carburant/new.html.twig', [
            'carburant' => $carburant,
             'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'app_carburant_show', methods: ['GET'])]
    public function show(Carburant $carburant): Response
    {
        $this->denyAccessUnlessGranted('view', $carburant);

        return $this->render('carburant/show.html.twig', [
            'carburant' => $carburant,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_carburant_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Carburant $carburant, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('edit', $carburant);

        $form = $this->createForm(CarburantType::class, $carburant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $entityManager->flush();

                $this->addFlash('success', 'L\'enregistrement carburant a été modifié avec succès.');

                return $this->redirectToRoute('app_carburant_index', [], Response::HTTP_SEE_OTHER);
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la modification : ' . $e->getMessage());
            }
        }

        return $this->render('carburant/edit.html.twig', [
            'carburant' => $carburant,
             'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'app_carburant_delete', methods: ['POST'])]
    public function delete(Request $request, Carburant $carburant, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('delete', $carburant);

        if ($this->isCsrfTokenValid('delete'.$carburant->getId(), $request->request->get('_token'))) {
            try {
                $entityManager->remove($carburant);
                $entityManager->flush();

                $this->addFlash('success', 'L\'enregistrement carburant a été supprimé avec succès.');
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la suppression : ' . $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_carburant_index', [], Response::HTTP_SEE_OTHER);
    }
}