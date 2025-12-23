<?php

namespace App\Service;

use App\Entity\Demande;
use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

class NotificationService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private NotificationRepository $notificationRepository,
        private UserRepository $userRepository
    ) {
    }

    public function notifyDAVUNewDemande(Demande $demande): void
    {
        $davuUsers = $this->getUsersByRole('ROLE_DAVU');

        foreach ($davuUsers as $user) {
            $notification = new Notification();
            $notification->setDemande($demande);
            $notification->setRecipient($user);
            $notification->setType(Notification::TYPE_STATUS_CHANGE);
            $notification->setTitle('Nouvelle demande à évaluer');
            $notification->setMessage(
                sprintf(
                    'Une nouvelle demande %s (Réf: %s) a été soumise et nécessite votre évaluation.',
                    $demande->getType(),
                    $demande->getReference()
                )
            );

            $this->entityManager->persist($notification);
        }

        $this->entityManager->flush();
    }

    public function notifyPermissionnaireReceivable(Demande $demande): void
    {
        $this->createNotification(
            $demande->getPermissionnaire(),
            $demande,
            Notification::TYPE_STATUS_CHANGE,
            'Demande recevable',
            sprintf(
                'Votre demande (Réf: %s) a été jugée recevable et est maintenant en cours d\'instruction.',
                $demande->getReference()
            )
        );
    }

    public function notifyPermissionnaireNotReceivable(Demande $demande): void
    {
        $this->createNotification(
            $demande->getPermissionnaire(),
            $demande,
            Notification::TYPE_STATUS_CHANGE,
            'Demande non recevable',
            sprintf(
                'Votre demande (Réf: %s) a été jugée non recevable. Veuillez apporter les corrections nécessaires.',
                $demande->getReference()
            )
        );
    }

    public function notifyPermissionnaireComplementRequest(Demande $demande): void
    {
        $this->createNotification(
            $demande->getPermissionnaire(),
            $demande,
            Notification::TYPE_COMPLEMENT_REQUEST,
            'Information complémentaire requise',
            sprintf(
                'Des informations complémentaires sont requises pour votre demande (Réf: %s).',
                $demande->getReference()
            )
        );
    }

    public function notifyDGReview(Demande $demande): void
    {
        $dgUsers = $this->getUsersByRole('ROLE_DG');

        foreach ($dgUsers as $user) {
            $notification = new Notification();
            $notification->setDemande($demande);
            $notification->setRecipient($user);
            $notification->setType(Notification::TYPE_DECISION_REVIEW);
            $notification->setTitle('Décision à examiner');
            $notification->setMessage(
                sprintf(
                    'Une décision concernant la demande (Réf: %s) nécessite votre examen.',
                    $demande->getReference()
                )
            );

            $this->entityManager->persist($notification);
        }

        $this->entityManager->flush();
    }

    public function notifyMinisterSignature(Demande $demande): void
    {
        $ministerUsers = $this->getUsersByRole('ROLE_MINISTER');

        foreach ($ministerUsers as $user) {
            $notification = new Notification();
            $notification->setDemande($demande);
            $notification->setRecipient($user);
            $notification->setType(Notification::TYPE_SIGNATURE_REQUEST);
            $notification->setTitle('Décision en attente de signature');
            $notification->setMessage(
                sprintf(
                    'Une décision concernant la demande (Réf: %s) est en attente de votre signature.',
                    $demande->getReference()
                )
            );

            $this->entityManager->persist($notification);
        }

        $this->entityManager->flush();
    }

    public function notifyDAVUAdjustment(Demande $demande): void
    {
        $davuUsers = $this->getUsersByRole('ROLE_DAVU');

        foreach ($davuUsers as $user) {
            $notification = new Notification();
            $notification->setDemande($demande);
            $notification->setRecipient($user);
            $notification->setType(Notification::TYPE_STATUS_CHANGE);
            $notification->setTitle('Ajustement requis');
            $notification->setMessage(
                sprintf(
                    'Le DG a demandé des ajustements pour la demande (Réf: %s).',
                    $demande->getReference()
                )
            );
            $notification->setMetadata([
                'comments' => $demande->getDgComments()
            ]);

            $this->entityManager->persist($notification);
        }

        $this->entityManager->flush();
    }

    public function notifyPermissionnaireDecisionIssued(Demande $demande): void
    {
        $this->createNotification(
            $demande->getPermissionnaire(),
            $demande,
            Notification::TYPE_STATUS_CHANGE,
            'Décision délivrée',
            sprintf(
                'La décision concernant votre demande (Réf: %s) a été délivrée.',
                $demande->getReference()
            )
        );
    }

    public function notifySLAAlert(Demande $demande, string $alertLevel): void
    {
        $davuUsers = $this->getUsersByRole('ROLE_DAVU');
        $dgUsers = $this->getUsersByRole('ROLE_DG');

        $recipients = $alertLevel === 'critical'
            ? array_merge($davuUsers, $dgUsers)
            : $davuUsers;

        $remainingHours = $demande->getSlaRemainingHours();

        foreach ($recipients as $user) {
            $notification = new Notification();
            $notification->setDemande($demande);
            $notification->setRecipient($user);
            $notification->setType(Notification::TYPE_SLA_ALERT);
            $notification->setTitle("Alerte SLA - Niveau: $alertLevel");
            $notification->setMessage(
                sprintf(
                    'La demande (Réf: %s) approche de son délai SLA. Temps restant: %d heures.',
                    $demande->getReference(),
                    $remainingHours
                )
            );
            $notification->setMetadata([
                'alert_level' => $alertLevel,
                'remaining_hours' => $remainingHours
            ]);

            $this->entityManager->persist($notification);
        }

        $this->entityManager->flush();
    }

    private function createNotification(
        User $recipient,
        Demande $demande,
        string $type,
        string $title,
        string $message
    ): void {
        $notification = new Notification();
        $notification->setRecipient($recipient);
        $notification->setDemande($demande);
        $notification->setType($type);
        $notification->setTitle($title);
        $notification->setMessage($message);

        $this->entityManager->persist($notification);
        $this->entityManager->flush();
    }

    private function getUsersByRole(string $role): array
    {
        return $this->entityManager
            ->createQueryBuilder()
            ->select('u')
            ->from(User::class, 'u')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%"' . $role . '"%')
            ->getQuery()
            ->getResult();
    }

    public function markAsRead(Notification $notification): void
    {
        $notification->setIsRead(true);
        $this->entityManager->flush();
    }

    public function getUnreadNotifications(User $user): array
    {
        return $this->notificationRepository->findUnreadByUser($user);
    }

    public function getUnreadCount(User $user): int
    {
        return $this->notificationRepository->countUnreadByUser($user);
    }
}
