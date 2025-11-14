<?php

namespace App\Controller;

use App\Entity\ETATLIEUX;
use App\Form\ETATLIEUXType;
use App\Repository\ETATLIEUXRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('admin/e/t/a/t/l/i/e/u/x')]
class ETATLIEUXController extends AbstractController
{
    #[Route('/', name: 'app_e_t_a_t_l_i_e_u_x_index', methods: ['GET'])]
    public function index(ETATLIEUXRepository $eTATLIEUXRepository): Response
    {
        return $this->render('etatlieux/index.html.twig', [
            'e_t_a_t_l_i_e_u_xes' => $eTATLIEUXRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_e_t_a_t_l_i_e_u_x_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $eTATLIEUX = new ETATLIEUX();
        $form = $this->createForm(ETATLIEUXType::class, $eTATLIEUX);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($eTATLIEUX);
            $entityManager->flush();

            return $this->redirectToRoute('app_e_t_a_t_l_i_e_u_x_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('etatlieux/new.html.twig', [
            'e_t_a_t_l_i_e_u_x' => $eTATLIEUX,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_e_t_a_t_l_i_e_u_x_show', methods: ['GET'])]
    public function show(ETATLIEUX $eTATLIEUX): Response
    {
        return $this->render('etatlieux/show.html.twig', [
            'e_t_a_t_l_i_e_u_x' => $eTATLIEUX,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_e_t_a_t_l_i_e_u_x_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ETATLIEUX $eTATLIEUX, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ETATLIEUXType::class, $eTATLIEUX);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_e_t_a_t_l_i_e_u_x_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('etatlieux/edit.html.twig', [
            'e_t_a_t_l_i_e_u_x' => $eTATLIEUX,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_e_t_a_t_l_i_e_u_x_delete', methods: ['POST'])]
    public function delete(Request $request, ETATLIEUX $eTATLIEUX, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$eTATLIEUX->getId(), $request->request->get('_token'))) {
            $entityManager->remove($eTATLIEUX);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_e_t_a_t_l_i_e_u_x_index', [], Response::HTTP_SEE_OTHER);
    }
}
