<?php

namespace App\Service;

use App\Entity\Demande;
use App\Repository\DemandeRepository;
use Doctrine\ORM\EntityManagerInterface;

class SLAManager
{
    private const SLA_AUTORISATION_HOURS = 360; // 15 days * 24 hours
    private const SLA_REGULARISATION_HOURS = 24; // 24 hours

    private const ALERT_5_DAYS = 120; // 5 days in hours
    private const ALERT_2_DAYS = 48;  // 2 days in hours
    private const ALERT_4_HOURS = 4;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private DemandeRepository $demandeRepository
    ) {
    }

    public function initializeSLA(Demande $demande): void
    {
        $hours = $demande->getType() === Demande::TYPE_REGULARISATION
            ? self::SLA_REGULARISATION_HOURS
            : self::SLA_AUTORISATION_HOURS;

        $deadline = (new \DateTimeImmutable())->modify("+{$hours} hours");
        $demande->setSlaDeadline($deadline);
        $demande->setSlaPaused(false);
        $demande->setSlaHoursPaused(0);

        if ($demande->getType() === Demande::TYPE_REGULARISATION) {
            $demande->setIsUrgent(true);
        }

        $this->entityManager->persist($demande);
    }

    public function pauseSLA(Demande $demande): void
    {
        if (!$demande->isSlaPaused() && $demande->getSlaDeadline()) {
            $demande->setSlaPaused(true);
            $this->entityManager->persist($demande);
        }
    }

    public function resumeSLA(Demande $demande): void
    {
        if ($demande->isSlaPaused() && $demande->getSlaDeadline()) {
            $now = new \DateTimeImmutable();
            $demande->setSlaPaused(false);

            // Calculate paused duration and extend deadline
            // Note: In production, you'd track when pause started
            $this->entityManager->persist($demande);
        }
    }

    public function checkSLAStatus(Demande $demande): array
    {
        if (!$demande->getSlaDeadline()) {
            return [
                'status' => 'no_deadline',
                'alert_level' => null,
                'remaining_hours' => null,
            ];
        }

        $remainingHours = $demande->getSlaRemainingHours();

        if ($remainingHours === null) {
            return [
                'status' => 'unknown',
                'alert_level' => null,
                'remaining_hours' => null,
            ];
        }

        if ($remainingHours <= 0) {
            return [
                'status' => 'expired',
                'alert_level' => 'critical',
                'remaining_hours' => $remainingHours,
            ];
        }

        $alertLevel = $this->getAlertLevel($demande, $remainingHours);

        return [
            'status' => $demande->isSlaPaused() ? 'paused' : 'active',
            'alert_level' => $alertLevel,
            'remaining_hours' => $remainingHours,
        ];
    }

    private function getAlertLevel(Demande $demande, int $remainingHours): ?string
    {
        if ($demande->getType() === Demande::TYPE_REGULARISATION) {
            if ($remainingHours <= self::ALERT_4_HOURS) {
                return 'critical';
            }
            return 'warning';
        }

        // For AUTORISATION
        if ($remainingHours <= self::ALERT_2_DAYS) {
            return 'critical';
        }

        if ($remainingHours <= self::ALERT_5_DAYS) {
            return 'warning';
        }

        return null;
    }

    public function getDemandesNearingSLA(): array
    {
        // Get demandes within 5 days of deadline
        return $this->demandeRepository->findDemandesNearingSLA(self::ALERT_5_DAYS);
    }

    public function getExpiredDemandes(): array
    {
        $now = new \DateTimeImmutable();

        return $this->entityManager
            ->createQueryBuilder()
            ->select('d')
            ->from(Demande::class, 'd')
            ->where('d.slaDeadline < :now')
            ->andWhere('d.slaPaused = :paused')
            ->andWhere('d.status NOT IN (:completedStatuses)')
            ->setParameter('now', $now)
            ->setParameter('paused', false)
            ->setParameter('completedStatuses', [Demande::STATUS_ISSUED, Demande::STATUS_ARCHIVED])
            ->orderBy('d.slaDeadline', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
