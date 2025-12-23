<?php

namespace App\Controller;

use App\Entity\Demande;
use App\Repository\DemandeRepository;
use App\Service\WorkflowManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/minister')]
#[IsGranted('ROLE_MINISTER')]
class MinisterController extends AbstractController
{
    public function __construct(
        private DemandeRepository $demandeRepository,
        private WorkflowManager $workflowManager
    ) {
    }

    #[Route('/dashboard', name: 'app_minister_dashboard')]
    public function dashboard(): Response
    {
        $pendingSignature = $this->demandeRepository->findByStatus(Demande::STATUS_AWAIT_SIGNATURE_MIN);

        return $this->render('minister/dashboard.html.twig', [
            'pendingSignature' => $pendingSignature,
        ]);
    }

    #[Route('/sign/{id}', name: 'app_minister_sign', requirements: ['id' => '\d+'])]
    public function sign(Demande $demande): Response
    {
        if ($demande->getStatus() !== Demande::STATUS_AWAIT_SIGNATURE_MIN) {
            $this->addFlash('error', 'Cette demande ne peut pas être signée dans son état actuel.');
            return $this->redirectToRoute('app_minister_dashboard');
        }

        return $this->render('minister/sign.html.twig', [
            'demande' => $demande,
        ]);
    }

    #[Route('/sign/{id}/confirm', name: 'app_minister_sign_confirm', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function confirmSignature(Demande $demande): Response
    {
        $success = $this->workflowManager->transition(
            $demande,
            'issue_decision',
            $this->getUser(),
            'Décision signée par le Ministre'
        );

        if ($success) {
            $this->addFlash('success', 'La décision a été signée et délivrée.');
        } else {
            $this->addFlash('error', 'Impossible de signer cette décision.');
        }

        return $this->redirectToRoute('app_minister_dashboard');
    }
}
