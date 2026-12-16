<?php

namespace App\Service;

use App\Entity\Driver;
use App\Entity\Infraction;
use Psr\Log\LoggerInterface;

class HandleLicense
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function applyInfraction(Infraction $infraction): void
    {
        $driver = $infraction->getDriver();
        $penaltyPoints = $infraction->getPenaltyPoints();

        if ($driver === null || $penaltyPoints === null) {
            return;
        }

        $driver->setLicensePoints(max(0, $driver->getLicensePoints() - $penaltyPoints));

        if ($driver->getLicensePoints() < 1) {
            $driver->setStatus(Driver::STATUS_SUSPENDED);
            $this->logger->info('Pilote suspendu', ['driverId' => $driver->getId()]);
        }
    }
}
