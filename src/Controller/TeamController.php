<?php

// strict_types : si le JSON envoie "abc" là où on attend un entier ou un booléen,
// PHP lève une TypeError au lieu de convertir la valeur en silence.
declare(strict_types=1);

namespace App\Controller;

use App\Entity\Driver;
use App\Entity\Team;
use App\Repository\DriverRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/teams', format: 'json')]
class TeamController extends AbstractController
{
    /**
     * Modifie les pilotes d'une écurie.
     * Corps attendu : {"drivers": [{"id": 1, "isStarter": false, "firstName": "...", ...}]}
     * Seul "id" est obligatoire. Un pilote d'une autre écurie est transféré dans celle-ci.
     */
    #[Route('/{id}/drivers', name: 'team_update_drivers', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function updateDrivers(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager,
        DriverRepository $driverRepository,
        ValidatorInterface $validator,
        LoggerInterface $logger,
    ): JsonResponse {
        try {
            $team = $entityManager->getRepository(Team::class)->find($id);
            if (!$team) {
                return $this->json(['error' => 'Écurie introuvable'], Response::HTTP_NOT_FOUND);
            }

            $body = json_decode($request->getContent(), true);
            if (!is_array($body) || !isset($body['drivers']) || !is_array($body['drivers'])) {
                return $this->json(['error' => 'Le corps doit contenir un tableau "drivers"'], Response::HTTP_BAD_REQUEST);
            }

            $updatedDrivers = [];
            foreach ($body['drivers'] as $data) {
                if (!is_array($data) || !isset($data['id']) || !is_int($data['id'])) {
                    return $this->json(['error' => 'Chaque pilote doit avoir un "id" entier'], Response::HTTP_BAD_REQUEST);
                }

                $driver = $driverRepository->find($data['id']);
                if (!$driver) {
                    return $this->json(['error' => 'Pilote introuvable : ' . $data['id']], Response::HTTP_NOT_FOUND);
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
                    $startedAt = \DateTimeImmutable::createFromFormat('!Y-m-d', $data['startedAt']);
                    if (!$startedAt) {
                        return $this->json(['error' => 'startedAt doit être au format AAAA-MM-JJ'], Response::HTTP_BAD_REQUEST);
                    }
                    $driver->setStartedAt($startedAt);
                }

                // Transfert : addDriver() relie le pilote à cette écurie
                $team->addDriver($driver);
                $updatedDrivers[] = $driver;
            }

            // On valide l'écurie (3 pilotes max, 2 titulaires max) et chaque pilote modifié
            $errors = $this->formatErrors($validator->validate($team));
            foreach ($updatedDrivers as $driver) {
                $errors = array_merge($errors, $this->formatErrors($validator->validate($driver)));
            }
            if ($errors) {
                return $this->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            // Rien n'est enregistré en base avant ce flush : en cas d'erreur, aucune modification partielle
            $entityManager->flush();

            return $this->json([
                'id' => $team->getId(),
                'name' => $team->getName(),
                'drivers' => array_map(fn (Driver $driver) => [
                    'id' => $driver->getId(),
                    'firstName' => $driver->getFirstName(),
                    'lastName' => $driver->getLastName(),
                    'isStarter' => $driver->isStarter(),
                    'status' => $driver->getStatus(),
                    'licensePoints' => $driver->getLicensePoints(),
                    'startedAt' => $driver->getStartedAt()->format('Y-m-d'),
                ], $team->getDrivers()->getValues()),
            ]);
        } catch (\TypeError $exception) {
            // Une valeur du JSON n'a pas le bon type (ex. "isStarter": "oui")
            $logger->warning($exception->getMessage());

            return $this->json(['error' => 'Données invalides : vérifiez le type des champs'], Response::HTTP_BAD_REQUEST);
        } catch (\Throwable $exception) {
            $logger->error($exception->getMessage());

            return $this->json(['error' => 'Une erreur est survenue'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Transforme les erreurs du validateur en tableau JSON : [{"field": ..., "message": ...}]
     */
    private function formatErrors(ConstraintViolationListInterface $violations): array
    {
        $errors = [];
        foreach ($violations as $violation) {
            $errors[] = ['field' => $violation->getPropertyPath(), 'message' => $violation->getMessage()];
        }

        return $errors;
    }
}
