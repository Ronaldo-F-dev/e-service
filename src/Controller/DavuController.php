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

#[Route('/davu')]
#[IsGranted('ROLE_DAVU')]
class DavuController extends AbstractController
{
    public function __construct(
        private DemandeRepository $demandeRepository,
        private WorkflowManager $workflowManager
    ) {
    }

    #[Route('/dashboard', name: 'app_davu_dashboard')]
    public function dashboard(): Response
    {
        $pendingEvaluation = $this->demandeRepository->findByStatus(Demande::STATUS_RECV_EVAL);
        $inInstruction = $this->demandeRepository->findByStatus(Demande::STATUS_IN_INSTRUCTION);
        $complementReceived = $this->demandeRepository->findByStatus(Demande::STATUS_COMPLEMENT_RECEIVED);

        return $this->render('davu/dashboard.html.twig', [
            'pendingEvaluation' => $pendingEvaluation,
            'inInstruction' => $inInstruction,
            'complementReceived' => $complementReceived,
        ]);
    }

    #[Route('/instruction', name: 'app_davu_instruction')]
    public function instruction(): Response
    {
        $demandes = $this->demandeRepository->findByStatus(Demande::STATUS_IN_INSTRUCTION);

        return $this->render('davu/instruction.html.twig', [
            'demandes' => $demandes,
        ]);
    }

    #[Route('/evaluate/{id}', name: 'app_davu_evaluate', requirements: ['id' => '\d+'])]
    public function evaluate(Demande $demande): Response
    {
        if ($demande->getStatus() !== Demande::STATUS_RECV_EVAL) {
            $this->addFlash('error', 'Cette demande ne peut pas être évaluée dans son état actuel.');
            return $this->redirectToRoute('app_davu_dashboard');
        }

        return $this->render('davu/evaluate.html.twig', [
            'demande' => $demande,
        ]);
    }

    #[Route('/evaluate/{id}/receivable', name: 'app_davu_mark_receivable', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function markReceivable(Request $request, Demande $demande): Response
    {
        $comment = $request->request->get('comment', '');

        $success = $this->workflowManager->transition(
            $demande,
            'mark_receivable',
            $this->getUser(),
            $comment
        );

        if ($success) {
            $this->addFlash('success', 'La demande a été marquée comme recevable.');
        } else {
            $this->addFlash('error', 'Impossible de marquer cette demande comme recevable.');
        }

        return $this->redirectToRoute('app_davu_dashboard');
    }

    #[Route('/evaluate/{id}/not-receivable', name: 'app_davu_mark_not_receivable', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function markNotReceivable(Request $request, Demande $demande): Response
    {
        $comment = $request->request->get('comment', '');

        if (empty($comment)) {
            $this->addFlash('error', 'Un motif est requis pour marquer la demande comme non recevable.');
            return $this->redirectToRoute('app_davu_evaluate', ['id' => $demande->getId()]);
        }

        $success = $this->workflowManager->transition(
            $demande,
            'mark_not_receivable',
            $this->getUser(),
            $comment
        );

        if ($success) {
            $this->addFlash('success', 'La demande a été marquée comme non recevable.');
        } else {
            $this->addFlash('error', 'Impossible de marquer cette demande comme non recevable.');
        }

        return $this->redirectToRoute('app_davu_dashboard');
    }

    #[Route('/instruct/{id}', name: 'app_davu_instruct', requirements: ['id' => '\d+'])]
    public function instruct(Demande $demande): Response
    {
        if (!in_array($demande->getStatus(), [
            Demande::STATUS_IN_INSTRUCTION,
            Demande::STATUS_COMPLEMENT_RECEIVED,
            Demande::STATUS_AWAIT_ADJUSTMENT_DAVU
        ])) {
            $this->addFlash('error', 'Cette demande ne peut pas être instruite dans son état actuel.');
            return $this->redirectToRoute('app_davu_dashboard');
        }

        return $this->render('davu/instruct.html.twig', [
            'demande' => $demande,
            'enabledTransitions' => $this->workflowManager->getEnabledTransitions($demande),
        ]);
    }

    #[Route('/instruct/{id}/request-complement', name: 'app_davu_request_complement', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function requestComplement(Request $request, Demande $demande): Response
    {
        $comment = $request->request->get('comment', '');

        if (empty($comment)) {
            $this->addFlash('error', 'Un motif est requis pour demander un complément.');
            return $this->redirectToRoute('app_davu_instruct', ['id' => $demande->getId()]);
        }

        $success = $this->workflowManager->transition(
            $demande,
            'request_complement',
            $this->getUser(),
            $comment
        );

        if ($success) {
            $this->addFlash('success', 'Une demande de complément a été envoyée.');
        } else {
            $this->addFlash('error', 'Impossible de demander un complément.');
        }

        return $this->redirectToRoute('app_davu_dashboard');
    }

    #[Route('/instruct/{id}/submit-decision', name: 'app_davu_submit_decision', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function submitDecision(Request $request, Demande $demande): Response
    {
        $decisionType = $request->request->get('decision_type');
        $decisionContent = $request->request->get('decision_content');

        if (empty($decisionType) || empty($decisionContent)) {
            $this->addFlash('error', 'Le type de décision et le contenu sont requis.');
            return $this->redirectToRoute('app_davu_instruct', ['id' => $demande->getId()]);
        }

        $demande->setDecisionType($decisionType);
        $demande->setDecisionContent($decisionContent);

        $success = $this->workflowManager->transition(
            $demande,
            'submit_decision',
            $this->getUser(),
            'Décision soumise pour examen'
        );

        if ($success) {
            $this->addFlash('success', 'La décision a été soumise pour examen.');
        } else {
            $this->addFlash('error', 'Impossible de soumettre la décision.');
        }

        return $this->redirectToRoute('app_davu_dashboard');
    }
}
