<?php

require_once 'vendor/autoload.php';

use App\Kernel;
use App\Entity\ForumCommunity;
use Doctrine\ORM\EntityManagerInterface;

$kernel = new Kernel('dev', true);
$kernel->boot();

$container = $kernel->getContainer();
$entityManager = $container->get(EntityManagerInterface::class);

// Check if communities already exist
$existingCommunities = $entityManager->getRepository(ForumCommunity::class)->findAll();
$existingNames = array_map(fn($c) => $c->getCommunityName(), $existingCommunities);

// Communities to add
$newCommunities = [
    ['name' => 'Photo Tunisie', 'slug' => 'photo-tunisie', 'memberCount' => 150],
    ['name' => 'Art Digital TN', 'slug' => 'art-digital-tn', 'memberCount' => 200],
];

foreach ($newCommunities as $data) {
    if (!in_array($data['name'], $existingNames)) {
        $community = new ForumCommunity();
        $community->setCommunityName($data['name']);
        $community->setCommunitySlug($data['slug']);
        $community->setCommunityCreatedAt(new \DateTimeImmutable());
        $community->setCommunityMemberCount($data['memberCount']);
        $entityManager->persist($community);
        echo "Added community: " . $data['name'] . "\n";
    } else {
        echo "Community already exists: " . $data['name'] . "\n";
    }
}

$entityManager->flush();
echo "Communities added successfully.\n";
