<?php

namespace App\DataFixtures;

use App\Entity\Driver;
use App\Entity\Engine;
use App\Entity\Team;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Crée les moteurs, 5 écuries et 3 pilotes par écurie (2 titulaires + 1 réserviste).
 */
class TeamFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $engines = [];
        foreach (['Mercedes', 'Ferrari', 'Honda RBPT', 'Renault'] as $brand) {
            $engine = new Engine();
            $engine->setBrand($brand);
            $manager->persist($engine);
            $engines[$brand] = $engine;
        }

        // nom de l'écurie => [marque du moteur, [prénom, nom, date de début en F1, titulaire ?]]
        $teams = [
            'Mercedes-AMG' => ['Mercedes', [
                ['George', 'Russell', '2019-03-17', true],
                ['Andrea Kimi', 'Antonelli', '2025-03-16', true],
                ['Valtteri', 'Bottas', '2013-03-17', false],
            ]],
            'Scuderia Ferrari' => ['Ferrari', [
                ['Charles', 'Leclerc', '2018-03-25', true],
                ['Lewis', 'Hamilton', '2007-03-18', true],
                ['Antonio', 'Giovinazzi', '2017-03-26', false],
            ]],
            'Red Bull Racing' => ['Honda RBPT', [
                ['Max', 'Verstappen', '2015-03-15', true],
                ['Yuki', 'Tsunoda', '2021-03-28', true],
                ['Isack', 'Hadjar', '2025-03-16', false],
            ]],
            'McLaren' => ['Mercedes', [
                ['Lando', 'Norris', '2019-03-17', true],
                ['Oscar', 'Piastri', '2023-03-05', true],
                ['Pato', "O'Ward", '2024-11-01', false],
            ]],
            'Alpine' => ['Renault', [
                ['Pierre', 'Gasly', '2017-10-01', true],
                ['Franco', 'Colapinto', '2024-09-01', true],
                ['Jack', 'Doohan', '2024-12-08', false],
            ]],
        ];

        foreach ($teams as $teamName => [$brand, $drivers]) {
            $team = new Team();
            $team->setName($teamName);
            $team->setEngine($engines[$brand]);
            $manager->persist($team);

            foreach ($drivers as [$firstName, $lastName, $startedAt, $isStarter]) {
                $driver = new Driver();
                $driver->setFirstName($firstName);
                $driver->setLastName($lastName);
                $driver->setStartedAt(new \DateTimeImmutable($startedAt));
                $driver->setIsStarter($isStarter);
                // addDriver() relie le pilote à l'écurie dans les deux sens
                $team->addDriver($driver);
                $manager->persist($driver);
            }
        }

        $manager->flush();
    }
}
