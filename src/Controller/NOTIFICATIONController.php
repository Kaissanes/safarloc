<?php

namespace App\Controller;

use App\Entity\NOTIFICATION;
use App\Form\NOTIFICATIONType;
use App\Repository\NOTIFICATIONRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/n/o/t/i/f/i/c/a/t/i/o/n')]
class NOTIFICATIONController extends AbstractController
{
    #[Route('/', name: 'app_n_o_t_i_f_i_c_a_t_i_o_n_index', methods: ['GET'])]
    public function index(NOTIFICATIONRepository $nOTIFICATIONRepository): Response
    {
        return $this->render('notification/index.html.twig', [
            'n_o_t_i_f_i_c_a_t_i_o_ns' => $nOTIFICATIONRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_n_o_t_i_f_i_c_a_t_i_o_n_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $nOTIFICATION = new NOTIFICATION();
        $form = $this->createForm(NOTIFICATIONType::class, $nOTIFICATION);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($nOTIFICATION);
            $entityManager->flush();

            return $this->redirectToRoute('app_n_o_t_i_f_i_c_a_t_i_o_n_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('notification/new.html.twig', [
            'n_o_t_i_f_i_c_a_t_i_o_n' => $nOTIFICATION,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_n_o_t_i_f_i_c_a_t_i_o_n_show', methods: ['GET'])]
    public function show(NOTIFICATION $nOTIFICATION): Response
    {
        return $this->render('notification/show.html.twig', [
            'n_o_t_i_f_i_c_a_t_i_o_n' => $nOTIFICATION,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_n_o_t_i_f_i_c_a_t_i_o_n_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, NOTIFICATION $nOTIFICATION, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(NOTIFICATIONType::class, $nOTIFICATION);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_n_o_t_i_f_i_c_a_t_i_o_n_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('notification/edit.html.twig', [
            'n_o_t_i_f_i_c_a_t_i_o_n' => $nOTIFICATION,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_n_o_t_i_f_i_c_a_t_i_o_n_delete', methods: ['POST'])]
    public function delete(Request $request, NOTIFICATION $nOTIFICATION, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$nOTIFICATION->getId(), $request->request->get('_token'))) {
            $entityManager->remove($nOTIFICATION);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_n_o_t_i_f_i_c_a_t_i_o_n_index', [], Response::HTTP_SEE_OTHER);
    }
}
