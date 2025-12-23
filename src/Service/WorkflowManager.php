<?php

namespace App\Service;

use App\Entity\Demande;
use App\Entity\StatusHistory;
use App\Entity\User;
use App\Repository\DemandeRepository;
use App\Repository\StatusHistoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Workflow\WorkflowInterface;

class WorkflowManager
{
    public function __construct(
        #[Autowire(service: 'state_machine.demande_autorisation')]
        private WorkflowInterface $demandeAutorisationStateMachine,
        private EntityManagerInterface $entityManager,
        private DemandeRepository $demandeRepository,
        private StatusHistoryRepository $statusHistoryRepository,
        private NotificationService $notificationService,
        private SLAManager $slaManager
    ) {
    }

    public function transition(
        Demande $demande,
        string $transitionName,
        User $user,
        ?string $comment = null,
        ?array $metadata = null
    ): bool {
        if (!$this->demandeAutorisationStateMachine->can($demande, $transitionName)) {
            return false;
        }

        $oldStatus = $demande->getStatus();

        // Apply transition
        $this->demandeAutorisationStateMachine->apply($demande, $transitionName);

        $newStatus = $demande->getStatus();

        // Create history entry
        $history = new StatusHistory();
        $history->setDemande($demande);
        $history->setFromStatus($oldStatus);
        $history->setToStatus($newStatus);
        $history->setChangedBy($user);
        $history->setComment($comment);
        $history->setMetadata($metadata);

        $demande->addStatusHistory($history);

        // Handle SLA based on status
        $this->handleSLAForStatus($demande, $newStatus);

        // Save changes
        $this->entityManager->persist($demande);
        $this->entityManager->flush();

        // Send notifications
        $this->sendNotificationsForTransition($demande, $transitionName, $oldStatus, $newStatus);

        return true;
    }

    public function canTransition(Demande $demande, string $transitionName): bool
    {
        return $this->demandeAutorisationStateMachine->can($demande, $transitionName);
    }

    public function getEnabledTransitions(Demande $demande): array
    {
        return $this->demandeAutorisationStateMachine->getEnabledTransitions($demande);
    }

    private function handleSLAForStatus(Demande $demande, string $status): void
    {
        switch ($status) {
            case Demande::STATUS_SUBMITTED:
                // Initialize SLA
                $this->slaManager->initializeSLA($demande);
                break;

            case Demande::STATUS_AWAIT_COMPLEMENT:
            case Demande::STATUS_NOT_RECEIVABLE:
                // Pause SLA
                $this->slaManager->pauseSLA($demande);
                break;

            case Demande::STATUS_RECV_EVAL:
            case Demande::STATUS_COMPLEMENT_RECEIVED:
                // Resume SLA
                $this->slaManager->resumeSLA($demande);
                break;

            case Demande::STATUS_ISSUED:
            case Demande::STATUS_ARCHIVED:
                // Stop SLA
                $demande->setSlaPaused(true);
                break;
        }
    }

    private function sendNotificationsForTransition(
        Demande $demande,
        string $transitionName,
        string $oldStatus,
        string $newStatus
    ): void {
        // Send notifications based on transition
        match ($transitionName) {
            'submit' => $this->notificationService->notifyDAVUNewDemande($demande),
            'mark_receivable' => $this->notificationService->notifyPermissionnaireReceivable($demande),
            'mark_not_receivable' => $this->notificationService->notifyPermissionnaireNotReceivable($demande),
            'request_complement' => $this->notificationService->notifyPermissionnaireComplementRequest($demande),
            'submit_decision' => $this->notificationService->notifyDGReview($demande),
            'approve_decision' => $this->notificationService->notifyMinisterSignature($demande),
            'request_adjustment' => $this->notificationService->notifyDAVUAdjustment($demande),
            'issue_decision' => $this->notificationService->notifyPermissionnaireDecisionIssued($demande),
            default => null
        };
    }
}
