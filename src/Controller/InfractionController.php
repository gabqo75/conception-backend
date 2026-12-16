<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Driver;
use App\Entity\Infraction;
use App\Entity\Team;
use App\Service\HandleLicense;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class InfractionController
{
    #[Route('/api/infractions', name: 'infraction_list', methods: ['GET'])]
    public function list(
        EntityManagerInterface $entityManager,
        LoggerInterface $logger,
        #[MapQueryParameter(validationFailedStatusCode: 400)] ?int $team = null,
        #[MapQueryParameter(validationFailedStatusCode: 400)] ?int $driver = null,
        #[MapQueryParameter(validationFailedStatusCode: 400)] ?string $date = null
    ): Response {
        try {
            $occurredAt = null;
            if ($date !== null) {
                $occurredAt = \DateTime::createFromFormat('!Y-m-d', $date);
                if (!$occurredAt) {
                    return new Response(json_encode(['error' => 'The date filter must use the YYYY-MM-DD format']), 400, ['Content-Type' => 'application/json']);
                }
            }

            $infractions = $entityManager->getRepository(Infraction::class)->getAllInfractionsByFilters($team, $driver, $occurredAt);

            $res = [];
            foreach ($infractions as $infraction) {
                $res[] = $this->toArray($infraction);
            }

            return new Response(json_encode($res), 200, ['Content-Type' => 'application/json']);
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());
            return new Response(json_encode(['error' => 'Something went wrong']), 500, ['Content-Type' => 'application/json']);
        }
    }

    #[Route('/api/infractions', name: 'infraction_create', methods: ['POST'])]
    public function create(
        EntityManagerInterface $entityManager,
        Request $request,
        ValidatorInterface $validator,
        HandleLicense $handleLicense,
        LoggerInterface $logger
    ): Response {
        try {
            $body = json_decode($request->getContent(), true);

            if (!is_array($body)) {
                return new Response(json_encode(['error' => 'The body must be a JSON object']), 400, ['Content-Type' => 'application/json']);
            }

            $occurredAt = \DateTime::createFromFormat('!Y-m-d', (string) ($body['occurredAt'] ?? ''));
            if (!$occurredAt) {
                return new Response(json_encode(['error' => 'occurredAt must use the YYYY-MM-DD format']), 400, ['Content-Type' => 'application/json']);
            }

            if ((isset($body['driverId']) && !is_int($body['driverId'])) || (isset($body['teamId']) && !is_int($body['teamId']))) {
                return new Response(json_encode(['error' => 'driverId and teamId must be integers']), 400, ['Content-Type' => 'application/json']);
            }

            $infraction = new Infraction();
            $infraction->setRaceName($body['raceName'] ?? '');
            $infraction->setDescription($body['description'] ?? '');
            $infraction->setOccurredAt($occurredAt);

            if (isset($body['fineAmount'])) {
                $infraction->setFineAmount($body['fineAmount']);
            }
            if (isset($body['penaltyPoints'])) {
                $infraction->setPenaltyPoints($body['penaltyPoints']);
            }

            if (isset($body['driverId'])) {
                $driver = $entityManager->getRepository(Driver::class)->find($body['driverId']);

                if (!$driver) {
                    return new Response(json_encode(['error' => 'No driver found for id ' . $body['driverId']]), 404, ['Content-Type' => 'application/json']);
                }

                $infraction->setDriver($driver);
            }
            if (isset($body['teamId'])) {
                $team = $entityManager->getRepository(Team::class)->find($body['teamId']);

                if (!$team) {
                    return new Response(json_encode(['error' => 'No team found for id ' . $body['teamId']]), 404, ['Content-Type' => 'application/json']);
                }

                $infraction->setTeam($team);
            }

            $errors = $this->formatErrors($validator->validate($infraction));
            if ($errors) {
                return new Response(json_encode(['errors' => $errors]), 422, ['Content-Type' => 'application/json']);
            }

            $handleLicense->applyInfraction($infraction);

            $entityManager->persist($infraction);
            $entityManager->flush();

            return new Response(json_encode($this->toArray($infraction)), 201, ['Content-Type' => 'application/json']);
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

    private function toArray(Infraction $infraction): array
    {
        $driver = $infraction->getDriver();
        $team = $infraction->getTeam();

        return [
            'id' => $infraction->getId(),
            'raceName' => $infraction->getRaceName(),
            'description' => $infraction->getDescription(),
            'occurredAt' => $infraction->getOccurredAt()->format('Y-m-d'),
            'fineAmount' => $infraction->getFineAmount(),
            'penaltyPoints' => $infraction->getPenaltyPoints(),
            'driver' => $driver ? [
                'id' => $driver->getId(),
                'name' => $driver->getFirstName() . ' ' . $driver->getLastName(),
                'licensePoints' => $driver->getLicensePoints(),
                'status' => $driver->getStatus(),
                'team' => $driver->getTeam()->getName(),
            ] : null,
            'team' => $team ? ['id' => $team->getId(), 'name' => $team->getName()] : null,
        ];
    }
}
