<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Driver;
use App\Entity\Team;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class TeamController
{
    #[Route('/api/teams/{id}/drivers', name: 'team_update_drivers', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function updateDrivers(
        EntityManagerInterface $entityManager,
        Request $request,
        ValidatorInterface $validator,
        LoggerInterface $logger,
        int $id
    ): Response {
        try {
            $team = $entityManager->getRepository(Team::class)->find($id);

            if (!$team) {
                return new Response(json_encode(['error' => 'No team found for id ' . $id]), 404, ['Content-Type' => 'application/json']);
            }

            $body = json_decode($request->getContent(), true);

            if (!is_array($body) || !isset($body['drivers']) || !is_array($body['drivers'])) {
                return new Response(json_encode(['error' => 'The body must contain a "drivers" array']), 400, ['Content-Type' => 'application/json']);
            }

            $updatedDrivers = [];
            foreach ($body['drivers'] as $data) {
                if (!is_array($data) || !isset($data['id']) || !is_int($data['id'])) {
                    return new Response(json_encode(['error' => 'Each driver must have an integer "id"']), 400, ['Content-Type' => 'application/json']);
                }

                $driver = $entityManager->getRepository(Driver::class)->find($data['id']);

                if (!$driver) {
                    return new Response(json_encode(['error' => 'No driver found for id ' . $data['id']]), 404, ['Content-Type' => 'application/json']);
                }

                if (isset($data['firstName'])) {
                    $driver->setFirstName($data['firstName']);
                }
                if (isset($data['lastName'])) {
                    $driver->setLastName($data['lastName']);
                }
                if (isset($data['isStarter'])) {
                    $driver->setIsStarter($data['isStarter']);
                }
                if (isset($data['startedAt'])) {
                    $startedAt = \DateTime::createFromFormat('!Y-m-d', $data['startedAt']);
                    if (!$startedAt) {
                        return new Response(json_encode(['error' => 'startedAt must use the YYYY-MM-DD format']), 400, ['Content-Type' => 'application/json']);
                    }
                    $driver->setStartedAt($startedAt);
                }

                $team->addDriver($driver);
                $updatedDrivers[] = $driver;
            }

            $errors = $this->formatErrors($validator->validate($team));
            foreach ($updatedDrivers as $driver) {
                $errors = array_merge($errors, $this->formatErrors($validator->validate($driver)));
            }

            if ($errors) {
                return new Response(json_encode(['errors' => $errors]), 422, ['Content-Type' => 'application/json']);
            }

            $entityManager->flush();

            $res = [
                'id' => $team->getId(),
                'name' => $team->getName(),
                'drivers' => [],
            ];
            foreach ($team->getDrivers() as $driver) {
                $res['drivers'][] = [
                    'id' => $driver->getId(),
                    'firstName' => $driver->getFirstName(),
                    'lastName' => $driver->getLastName(),
                    'isStarter' => $driver->isStarter(),
                    'status' => $driver->getStatus(),
                    'licensePoints' => $driver->getLicensePoints(),
                    'startedAt' => $driver->getStartedAt()->format('Y-m-d'),
                ];
            }

            return new Response(json_encode($res), 200, ['Content-Type' => 'application/json']);
        } catch (\TypeError $exception) {
            $logger->warning($exception->getMessage());
            return new Response(json_encode(['error' => 'Invalid data: check the type of the fields']), 400, ['Content-Type' => 'application/json']);
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());
            return new Response(json_encode(['error' => 'Something went wrong']), 500, ['Content-Type' => 'application/json']);
        }
    }

    private function formatErrors(ConstraintViolationListInterface $violations): array
    {
        $errors = [];
        foreach ($violations as $violation) {
            $errors[] = ['field' => $violation->getPropertyPath(), 'message' => $violation->getMessage()];
        }

        return $errors;
    }
}
