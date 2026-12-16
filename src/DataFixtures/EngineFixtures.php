<?php

namespace App\DataFixtures;

use App\Entity\Engine;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class EngineFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        foreach (['Mercedes', 'Ferrari', 'Honda RBPT', 'Renault'] as $brand) {
            $engine = new Engine();
            $engine->setBrand($brand);

            $manager->persist($engine);
        }

        $manager->flush();
    }
}
