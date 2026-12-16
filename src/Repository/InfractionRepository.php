<?php

namespace App\Repository;

use App\Entity\Infraction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InfractionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Infraction::class);
    }

    public function findByFilters(?int $teamId, ?int $driverId, ?\DateTimeImmutable $date): array
    {
        $qb = $this->createQueryBuilder('i')
            ->addSelect('d', 't', 'dt')
            ->leftJoin('i.driver', 'd')
            ->leftJoin('i.team', 't')
            ->leftJoin('d.team', 'dt')
            ->orderBy('i.occurredAt', 'DESC');

        if ($teamId !== null) {
            $qb->andWhere('t.id = :teamId OR dt.id = :teamId')
                ->setParameter('teamId', $teamId);
        }

        if ($driverId !== null) {
            $qb->andWhere('d.id = :driverId')
                ->setParameter('driverId', $driverId);
        }

        if ($date !== null) {
            $qb->andWhere('i.occurredAt = :date')
                ->setParameter('date', $date, 'date_immutable');
        }

        return $qb->getQuery()->getResult();
    }
}
