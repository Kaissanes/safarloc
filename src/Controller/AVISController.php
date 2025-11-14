<?php

namespace App\Controller;

use App\Entity\AVIS;
use App\Form\AVISType;
use App\Repository\AVISRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/a/v/i/s')]
class AVISController extends AbstractController
{
    #[Route('/', name: 'app_a_v_i_s_index', methods: ['GET'])]
    public function index(AVISRepository $aVISRepository): Response
    {
        return $this->render('avis/index.html.twig', [
            'a_v_is' => $aVISRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_a_v_i_s_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $aVI = new AVIS();
        $form = $this->createForm(AVISType::class, $aVI);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($aVI);
            $entityManager->flush();

            return $this->redirectToRoute('app_a_v_i_s_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('avis/new.html.twig', [
            'a_v_i' => $aVI,
            'form' => $form,
        ]);
    }
#[Route('/{id}/approve', name: 'app_avis_approve', methods: ['POST'])]
    public function approve(Request $request, AVIS $aVI, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('approve'.$aVI->getId(), $request->request->get('_token'))) {
            $aVI->setStatut(AVIS::STATUT_APPROUVE);
            $aVI->setDateReponse(new \DateTime());
            
            $entityManager->flush();
            
            $this->addFlash('success', 'L\'avis a été approuvé avec succès.');
        }

        return $this->redirectToRoute('app_a_v_i_s_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/reject', name: 'app_avis_reject', methods: ['POST'])]
    public function reject(Request $request, AVIS $aVI, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('reject'.$aVI->getId(), $request->request->get('_token'))) {
            $aVI->setStatut(AVIS::STATUT_REJETE);
            $aVI->setDateReponse(new \DateTime());
            
            $entityManager->flush();
            
            $this->addFlash('warning', 'L\'avis a été rejeté.');
        }

        return $this->redirectToRoute('app_a_v_i_s_index', [], Response::HTTP_SEE_OTHER);
    }




    #[Route('/{id}', name: 'app_a_v_i_s_show', methods: ['GET'])]
    public function show(AVIS $aVI): Response
    {
        return $this->render('avis/show.html.twig', [
            'a_v_i' => $aVI,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_a_v_i_s_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, AVIS $aVI, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AVISType::class, $aVI);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_a_v_i_s_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('avis/edit.html.twig', [
            'a_v_i' => $aVI,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_a_v_i_s_delete', methods: ['POST'])]
    public function delete(Request $request, AVIS $aVI, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$aVI->getId(), $request->request->get('_token'))) {
            $entityManager->remove($aVI);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_a_v_i_s_index', [], Response::HTTP_SEE_OTHER);
    }
}
