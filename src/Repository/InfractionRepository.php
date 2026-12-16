<?php

namespace App\Repository;

use App\Entity\Infraction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

class InfractionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Infraction::class);
    }

    public function getAllInfractionsByFilters(?int $teamId, ?int $driverId, ?\DateTime $date): array
    {
        $entityManager = $this->getEntityManager();

        $query = $entityManager->createQuery(
            'SELECT i, d, t, dt
            FROM App\Entity\Infraction i
            LEFT JOIN i.driver d
            LEFT JOIN i.team t
            LEFT JOIN d.team dt
            WHERE (:teamId IS NULL OR t.id = :teamId OR dt.id = :teamId)
            AND (:driverId IS NULL OR d.id = :driverId)
            AND (:date IS NULL OR i.occurredAt = :date)
            ORDER BY i.occurredAt DESC'
        )
            ->setParameter('teamId', $teamId)
            ->setParameter('driverId', $driverId)
            ->setParameter('date', $date, Types::DATE_MUTABLE);

        return $query->getResult();
    }
}
