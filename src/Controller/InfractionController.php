<?php

// strict_types : un mauvais type dans le JSON lève une TypeError (renvoyée en 400)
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
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/infractions', format: 'json')]
class InfractionController extends AbstractController
{
    /**
     * Liste les infractions. Filtres facultatifs dans l'URL :
     * ?team=1 (écurie et ses pilotes), ?driver=2, ?date=2026-05-01
     */
    #[Route('', name: 'infraction_list', methods: ['GET'])]
    public function list(Request $request, InfractionRepository $infractionRepository, LoggerInterface $logger): JsonResponse
    {
        try {
            // On vérifie le type des filtres : un entier pour team/driver, une date pour date
            $teamId = $this->intFilter($request->query->get('team'));
            $driverId = $this->intFilter($request->query->get('driver'));
            if ($teamId === false || $driverId === false) {
                return $this->json(['error' => 'Les filtres team et driver doivent être des entiers'], Response::HTTP_BAD_REQUEST);
            }

            $date = null;
            if ($request->query->has('date')) {
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $request->query->get('date'));
                if (!$date) {
                    return $this->json(['error' => 'Le filtre date doit être au format AAAA-MM-JJ'], Response::HTTP_BAD_REQUEST);
                }
            }

            $infractions = $infractionRepository->findByFilters($teamId, $driverId, $date);

            return $this->json(array_map(fn (Infraction $infraction) => $this->toArray($infraction), $infractions));
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());

            return $this->json(['error' => 'Une erreur est survenue'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Inflige une amende et/ou une pénalité à un pilote OU à une écurie. Réservé aux administrateurs.
     * Corps : {"driverId": 1 | "teamId": 1, "raceName": "...", "description": "...",
     *          "occurredAt": "2026-05-01", "fineAmount": 5000, "penaltyPoints": 3}
     */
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
                // Stocké en DECIMAL : Doctrine le manipule sous forme de chaîne
                $infraction->setFineAmount((string) $body['fineAmount']);
            }
            if (isset($body['penaltyPoints'])) {
                $infraction->setPenaltyPoints($body['penaltyPoints']);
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

            $violations = $validator->validate($infraction);
            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[] = ['field' => $violation->getPropertyPath(), 'message' => $violation->getMessage()];
                }

                return $this->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            // persist() déclenche InfractionListener (retrait des points, suspension éventuelle)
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

    /**
     * null si le filtre est absent, false s'il n'est pas un entier, sinon l'entier.
     */
    private function intFilter(mixed $value): int|false|null
    {
        if ($value === null) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_INT);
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
