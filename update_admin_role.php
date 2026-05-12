<?php

require_once 'vendor/autoload.php';

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Tools\Setup;
use App\Entity\User;

// Bootstrap the Symfony application
$app = require_once 'src/Kernel.php';
$kernel = new App\Kernel('dev', true);
$kernel->boot();

$entityManager = $kernel->getContainer()->get('doctrine')->getManager();

// Add role column if not exists
try {
    $entityManager->getConnection()->executeStatement('ALTER TABLE user ADD COLUMN role VARCHAR(50) DEFAULT NULL');
    echo "Role column added to user table\n";
} catch (\Exception $e) {
    echo "Role column already exists or error: " . $e->getMessage() . "\n";
}

// Find the user
$user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'yesminechourou@gmail.com']);

if ($user) {
    $user->setRoles(['ROLE_ADMIN']);
    $user->setRole('admin');
    $entityManager->flush();
    echo "Role admin assigned to user yesminechourou@gmail.com\n";
} else {
    echo "User not found\n";
}
