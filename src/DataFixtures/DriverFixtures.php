<?php

namespace App\DataFixtures;

use App\Entity\Driver;
use App\Entity\Team;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class DriverFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $drivers = [
            'Mercedes-AMG' => [
                ['George', 'Russell', '2019-03-17', true],
                ['Andrea Kimi', 'Antonelli', '2025-03-16', true],
                ['Valtteri', 'Bottas', '2013-03-17', false],
            ],
            'Scuderia Ferrari' => [
                ['Charles', 'Leclerc', '2018-03-25', true],
                ['Lewis', 'Hamilton', '2007-03-18', true],
                ['Antonio', 'Giovinazzi', '2017-03-26', false],
            ],
            'Red Bull Racing' => [
                ['Max', 'Verstappen', '2015-03-15', true],
                ['Yuki', 'Tsunoda', '2021-03-28', true],
                ['Isack', 'Hadjar', '2025-03-16', false],
            ],
            'McLaren' => [
                ['Lando', 'Norris', '2019-03-17', true],
                ['Oscar', 'Piastri', '2023-03-05', true],
                ['Pato', "O'Ward", '2024-11-01', false],
            ],
            'Alpine' => [
                ['Pierre', 'Gasly', '2017-10-01', true],
                ['Franco', 'Colapinto', '2024-09-01', true],
                ['Jack', 'Doohan', '2024-12-08', false],
            ],
        ];

        foreach ($drivers as $teamName => $teamDrivers) {
            $team = $manager->getRepository(Team::class)->findOneBy(['name' => $teamName]);

            foreach ($teamDrivers as $data) {
                $driver = new Driver();
                $driver->setFirstName($data[0]);
                $driver->setLastName($data[1]);
                $driver->setStartedAt(new \DateTime($data[2]));
                $driver->setIsStarter($data[3]);
                $driver->setTeam($team);

                $manager->persist($driver);
            }
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            TeamFixtures::class,
        ];
    }
}
