<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Driver;
use App\Entity\Infraction;
use App\Entity\Team;
use App\Repository\InfractionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/infractions')]
class InfractionController extends AbstractController
{
    #[Route('', name: 'infraction_list', methods: ['GET'])]
    public function list(
        InfractionRepository $infractionRepository,
        LoggerInterface $logger,
        #[MapQueryParameter(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] ?int $team = null,
        #[MapQueryParameter(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] ?int $driver = null,
        #[MapQueryParameter(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] ?string $date = null,
    ): JsonResponse {
        try {
            $occurredAt = null;
            if ($date !== null) {
                $occurredAt = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if (!$occurredAt) {
                    return $this->json(['error' => 'Le filtre date doit être au format AAAA-MM-JJ'], Response::HTTP_BAD_REQUEST);
                }
            }

            $infractions = $infractionRepository->findByFilters($team, $driver, $occurredAt);

            return $this->json(array_map(fn (Infraction $infraction) => $this->toArray($infraction), $infractions));
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());

            return $this->json(['error' => 'Une erreur est survenue'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('', name: 'infraction_create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        LoggerInterface $logger,
    ): JsonResponse {
        try {
            $body = json_decode($request->getContent(), true);
            if (!is_array($body)) {
                return $this->json(['error' => 'Le corps de la requête doit être un objet JSON'], Response::HTTP_BAD_REQUEST);
            }

            $infraction = new Infraction();
            $infraction->setRaceName($body['raceName'] ?? '');
            $infraction->setDescription($body['description'] ?? '');

            $occurredAt = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($body['occurredAt'] ?? ''));
            if (!$occurredAt) {
                return $this->json(['error' => 'occurredAt doit être au format AAAA-MM-JJ'], Response::HTTP_BAD_REQUEST);
            }
            $infraction->setOccurredAt($occurredAt);

            if (isset($body['fineAmount'])) {
                if (!is_int($body['fineAmount']) && !is_float($body['fineAmount'])) {
                    return $this->json(['error' => 'fineAmount doit être un nombre'], Response::HTTP_BAD_REQUEST);
                }
                $infraction->setFineAmount((string) $body['fineAmount']);
            }
            if (isset($body['penaltyPoints'])) {
                $infraction->setPenaltyPoints($body['penaltyPoints']);
            }

            if ((isset($body['driverId']) && !is_int($body['driverId'])) || (isset($body['teamId']) && !is_int($body['teamId']))) {
                return $this->json(['error' => 'driverId et teamId doivent être des entiers'], Response::HTTP_BAD_REQUEST);
            }

            if (isset($body['driverId'])) {
                $driver = $entityManager->getRepository(Driver::class)->find($body['driverId']);
                if (!$driver) {
                    return $this->json(['error' => 'Pilote introuvable'], Response::HTTP_NOT_FOUND);
                }
                $infraction->setDriver($driver);
            }
            if (isset($body['teamId'])) {
                $team = $entityManager->getRepository(Team::class)->find($body['teamId']);
                if (!$team) {
                    return $this->json(['error' => 'Écurie introuvable'], Response::HTTP_NOT_FOUND);
                }
                $infraction->setTeam($team);
            }

            $errors = $this->formatErrors($validator->validate($infraction));
            if ($errors) {
                return $this->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $entityManager->persist($infraction);
            $entityManager->flush();

            return $this->json($this->toArray($infraction), Response::HTTP_CREATED);
        } catch (\TypeError $exception) {
            $logger->warning($exception->getMessage());

            return $this->json(['error' => 'Données invalides : vérifiez le type des champs'], Response::HTTP_BAD_REQUEST);
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());

            return $this->json(['error' => 'Une erreur est survenue'], Response::HTTP_INTERNAL_SERVER_ERROR);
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
            'fineAmount' => $infraction->getFineAmount() !== null ? (float) $infraction->getFineAmount() : null,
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
