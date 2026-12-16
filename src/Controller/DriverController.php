<?php

namespace App\Controller;

use App\Entity\Driver;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DriverController
{
    #[Route('/api/drivers/starters', name: 'driver_starters', methods: ['GET'])]
    public function starters(
        EntityManagerInterface $entityManager,
        LoggerInterface $logger
    ): Response {
        try {
            $drivers = $entityManager->getRepository(Driver::class)->getAllActiveStartersWithTeam();

            $res = [];
            foreach ($drivers as $driver) {
                $res[] = [
                    'id' => $driver->getId(),
                    'firstName' => $driver->getFirstName(),
                    'lastName' => $driver->getLastName(),
                    'licensePoints' => $driver->getLicensePoints(),
                    'startedAt' => $driver->getStartedAt()->format('Y-m-d'),
                    'team' => [
                        'id' => $driver->getTeam()->getId(),
                        'name' => $driver->getTeam()->getName(),
                        'engine' => $driver->getTeam()->getEngine()->getBrand(),
                    ],
                ];
            }

            return new Response(json_encode($res), 200, ['Content-Type' => 'application/json']);
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());
            return new Response(json_encode(['error' => 'Something went wrong']), 500, ['Content-Type' => 'application/json']);
        }
    }
}
