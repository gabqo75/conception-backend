<?php

namespace App\Repository;

use App\Entity\Driver;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Driver>
 */
class DriverRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Driver::class);
    }

    /**
     * Pilotes titulaires et non suspendus, avec leur écurie et son moteur.
     * Le JOIN + SELECT récupère l'écurie et le moteur dans la même requête
     * (sinon Doctrine ferait une requête de plus par pilote).
     *
     * @return Driver[]
     */
    public function findActiveStartersWithTeam(): array
    {
        return $this->createQueryBuilder('d')
            ->addSelect('t', 'e')
            ->innerJoin('d.team', 't')
            ->innerJoin('t.engine', 'e')
            ->andWhere('d.isStarter = true')
            ->andWhere('d.status = :status')
            ->setParameter('status', Driver::STATUS_ACTIVE)
            ->orderBy('t.name', 'ASC')
            ->addOrderBy('d.lastName', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
