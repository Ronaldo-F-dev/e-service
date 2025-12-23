<?php

namespace App\Repository;

use App\Entity\Demande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DemandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Demande::class);
    }

    public function save(Demande $demande, bool $flush = false): void
    {
        $this->getEntityManager()->persist($demande);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findByPermissionnaire(int $userId): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.permissionnaire = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('d.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByStatus(string $status): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.status = :status')
            ->setParameter('status', $status)
            ->orderBy('d.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findUrgentDemandes(): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.isUrgent = :urgent')
            ->andWhere('d.status NOT IN (:completedStatuses)')
            ->setParameter('urgent', true)
            ->setParameter('completedStatuses', [Demande::STATUS_ISSUED, Demande::STATUS_ARCHIVED])
            ->orderBy('d.slaDeadline', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findDemandesNearingSLA(int $hoursThreshold): array
    {
        $now = new \DateTimeImmutable();
        $threshold = $now->modify("+{$hoursThreshold} hours");

        return $this->createQueryBuilder('d')
            ->andWhere('d.slaDeadline IS NOT NULL')
            ->andWhere('d.slaDeadline <= :threshold')
            ->andWhere('d.slaDeadline > :now')
            ->andWhere('d.slaPaused = :paused')
            ->andWhere('d.status NOT IN (:completedStatuses)')
            ->setParameter('threshold', $threshold)
            ->setParameter('now', $now)
            ->setParameter('paused', false)
            ->setParameter('completedStatuses', [Demande::STATUS_ISSUED, Demande::STATUS_ARCHIVED])
            ->orderBy('d.slaDeadline', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
