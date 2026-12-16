<?php

namespace App\Controller;

use App\Repository\DriverRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/drivers', format: 'json')]
class DriverController extends AbstractController
{
    /**
     * Liste les pilotes titulaires de la saison (hors suspendus) avec leur écurie.
     */
    #[Route('/starters', name: 'driver_starters', methods: ['GET'])]
    public function starters(DriverRepository $driverRepository, LoggerInterface $logger): JsonResponse
    {
        try {
            $res = [];
            foreach ($driverRepository->findActiveStartersWithTeam() as $driver) {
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

            return $this->json($res);
        } catch (\Throwable $exception) {
            // Le détail de l'erreur va dans les logs, jamais dans la réponse
            $logger->error($exception->getMessage());

            return $this->json(['error' => 'Une erreur est survenue'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
