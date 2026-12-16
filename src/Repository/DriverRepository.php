<?php

namespace App\Repository;

use App\Entity\Driver;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DriverRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Driver::class);
    }

    public function getAllActiveStartersWithTeam(): array
    {
        $entityManager = $this->getEntityManager();

        $query = $entityManager->createQuery(
            'SELECT d, t, e
            FROM App\Entity\Driver d
            INNER JOIN d.team t
            INNER JOIN t.engine e
            WHERE d.isStarter = true
            AND d.status = :status
            ORDER BY t.name ASC, d.lastName ASC'
        )
            ->setParameter('status', Driver::STATUS_ACTIVE);

        return $query->getResult();
    }
}
