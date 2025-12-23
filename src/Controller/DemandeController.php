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

#[Route('/demande')]
#[IsGranted('ROLE_PERMISSIONNAIRE')]
class DemandeController extends AbstractController
{
    public function __construct(
        private DemandeRepository $demandeRepository,
        private WorkflowManager $workflowManager
    ) {
    }

    #[Route('/', name: 'app_demande_list')]
    public function list(): Response
    {
        $demandes = $this->demandeRepository->findByPermissionnaire(
            $this->getUser()->getId()
        );

        return $this->render('demande/list.html.twig', [
            'demandes' => $demandes,
        ]);
    }

    #[Route('/new', name: 'app_demande_new')]
    public function new(Request $request): Response
    {
        // This will be implemented with form handling
        return $this->render('demande/new.html.twig');
    }

    #[Route('/{id}', name: 'app_demande_show', requirements: ['id' => '\d+'])]
    public function show(Demande $demande): Response
    {
        $this->denyAccessUnlessGranted('view', $demande);

        return $this->render('demande/show.html.twig', [
            'demande' => $demande,
            'enabledTransitions' => $this->workflowManager->getEnabledTransitions($demande),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_demande_edit', requirements: ['id' => '\d+'])]
    public function edit(Request $request, Demande $demande): Response
    {
        $this->denyAccessUnlessGranted('edit', $demande);

        // Form handling will be added
        return $this->render('demande/edit.html.twig', [
            'demande' => $demande,
        ]);
    }

    #[Route('/{id}/resubmit', name: 'app_demande_resubmit', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function resubmit(Demande $demande): Response
    {
        $this->denyAccessUnlessGranted('edit', $demande);

        if ($demande->getStatus() !== Demande::STATUS_NOT_RECEIVABLE) {
            $this->addFlash('error', 'Cette demande ne peut pas être resoumise.');
            return $this->redirectToRoute('app_demande_show', ['id' => $demande->getId()]);
        }

        $success = $this->workflowManager->transition(
            $demande,
            'resubmit',
            $this->getUser(),
            'Demande resoumise après corrections'
        );

        if ($success) {
            $this->addFlash('success', 'Votre demande a été resoumise avec succès.');
        } else {
            $this->addFlash('error', 'Impossible de resoumettre cette demande.');
        }

        return $this->redirectToRoute('app_demande_show', ['id' => $demande->getId()]);
    }
}
