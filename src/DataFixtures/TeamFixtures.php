<?php

namespace App\DataFixtures;

use App\Entity\Engine;
use App\Entity\Team;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class TeamFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $teams = [
            'Mercedes-AMG' => 'Mercedes',
            'Scuderia Ferrari' => 'Ferrari',
            'Red Bull Racing' => 'Honda RBPT',
            'McLaren' => 'Mercedes',
            'Alpine' => 'Renault',
        ];

        foreach ($teams as $name => $brand) {
            $team = new Team();
            $team->setName($name);
            $team->setEngine($manager->getRepository(Engine::class)->findOneBy(['brand' => $brand]));

            $manager->persist($team);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            EngineFixtures::class,
        ];
    }
}
