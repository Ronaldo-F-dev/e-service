<?php

namespace App\Controller;

use App\Entity\Demande;
use App\Repository\DemandeRepository;
use App\Service\WorkflowManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/dg')]
#[IsGranted('ROLE_DG')]
class DgController extends AbstractController
{
    public function __construct(
        private DemandeRepository $demandeRepository,
        private WorkflowManager $workflowManager
    ) {
    }

    #[Route('/dashboard', name: 'app_dg_dashboard')]
    public function dashboard(): Response
    {
        $pendingReview = $this->demandeRepository->findByStatus(Demande::STATUS_DG_REVIEW);

        return $this->render('dg/dashboard.html.twig', [
            'pendingReview' => $pendingReview,
        ]);
    }

    #[Route('/review/{id}', name: 'app_dg_review', requirements: ['id' => '\d+'])]
    public function review(Demande $demande): Response
    {
        if ($demande->getStatus() !== Demande::STATUS_DG_REVIEW) {
            $this->addFlash('error', 'Cette demande ne peut pas être examinée dans son état actuel.');
            return $this->redirectToRoute('app_dg_dashboard');
        }

        return $this->render('dg/review.html.twig', [
            'demande' => $demande,
        ]);
    }

    #[Route('/review/{id}/approve', name: 'app_dg_approve', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function approve(Demande $demande): Response
    {
        $success = $this->workflowManager->transition(
            $demande,
            'approve_decision',
            $this->getUser(),
            'Décision approuvée par le DG'
        );

        if ($success) {
            $this->addFlash('success', 'La décision a été approuvée et envoyée pour signature.');
        } else {
            $this->addFlash('error', 'Impossible d\'approuver cette décision.');
        }

        return $this->redirectToRoute('app_dg_dashboard');
    }

    #[Route('/review/{id}/request-adjustment', name: 'app_dg_request_adjustment', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function requestAdjustment(Request $request, Demande $demande): Response
    {
        $comments = $request->request->get('comments', '');

        if (empty($comments)) {
            $this->addFlash('error', 'Des commentaires sont requis pour demander un ajustement.');
            return $this->redirectToRoute('app_dg_review', ['id' => $demande->getId()]);
        }

        $demande->setDgComments($comments);

        $success = $this->workflowManager->transition(
            $demande,
            'request_adjustment',
            $this->getUser(),
            'Ajustement demandé par le DG'
        );

        if ($success) {
            $this->addFlash('success', 'Un ajustement a été demandé au DAVU.');
        } else {
            $this->addFlash('error', 'Impossible de demander un ajustement.');
        }

        return $this->redirectToRoute('app_dg_dashboard');
    }
}
