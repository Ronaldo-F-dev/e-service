<?php

namespace App\Repository;

use App\Entity\StatusHistory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class StatusHistoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StatusHistory::class);
    }

    public function save(StatusHistory $statusHistory, bool $flush = false): void
    {
        $this->getEntityManager()->persist($statusHistory);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
