<?php

namespace App\EventListener;

use App\Entity\Driver;
use App\Entity\Infraction;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

/**
 * Service déclenché automatiquement par Doctrine à chaque ajout d'une infraction
 * (événement prePersist = juste avant l'enregistrement en base).
 * Il retire les points de pénalité de la licence du pilote,
 * puis le passe en statut "suspendu" s'il lui reste moins de 1 point.
 */
#[AsEntityListener(event: Events::prePersist, method: 'prePersist', entity: Infraction::class)]
class InfractionListener
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function prePersist(Infraction $infraction): void
    {
        $driver = $infraction->getDriver();
        $penaltyPoints = $infraction->getPenaltyPoints();

        // Les points ne concernent que les pilotes
        if ($driver === null || $penaltyPoints === null) {
            return;
        }

        // max(0, ...) : la licence ne descend jamais sous 0 point
        $driver->setLicensePoints(max(0, $driver->getLicensePoints() - $penaltyPoints));

        if ($driver->getLicensePoints() < 1) {
            $driver->setStatus(Driver::STATUS_SUSPENDED);
            $this->logger->info('Pilote suspendu', ['driverId' => $driver->getId()]);
        }
    }
}
