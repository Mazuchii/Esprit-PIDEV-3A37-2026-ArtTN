<?php

require __DIR__ . '/vendor/autoload.php';

use App\Service\FraudDetectionService;
use App\Entity\User;

// --- TEST 1 : UTILISATEUR FRAUDULEUX ---
echo "🔴 TEST 1 : Compte suspect (fraude)\n";
echo "------------------------------------\n";

$user1 = new User();
$user1->setEmail('test@10minutemail.com');
$user1->setNom('aaaaa');
$user1->setPrenom('a');
$user1->setTelephone('00000000');
$user1->setDateNaissance(new \DateTime('2018-01-01')); // 8 ans
$user1->setAdresse('');

$service = new FraudDetectionService();
$result1 = $service->predict($user1);

echo "📧 Email : " . $user1->getEmail() . "\n";
echo "🔍 Score de risque : " . $result1['score'] . "%\n";
echo "📊 Niveau : " . $result1['level'] . "\n";
echo "🚨 Fraude ? " . ($result1['is_fraud'] ? "OUI ❌" : "NON ✅") . "\n";
echo "------------------------------------\n\n";

// --- TEST 2 : UTILISATEUR LÉGITIME ---
echo "🟢 TEST 2 : Compte légitime\n";
echo "------------------------------------\n";

$user2 = new User();
$user2->setEmail('jean.dupont@gmail.com');
$user2->setNom('Dupont');
$user2->setPrenom('Jean');
$user2->setTelephone('50123456');
$user2->setDateNaissance(new \DateTime('1995-06-15')); // 30 ans
$user2->setAdresse('Tunis');

$result2 = $service->predict($user2);

echo "📧 Email : " . $user2->getEmail() . "\n";
echo "🔍 Score de risque : " . $result2['score'] . "%\n";
echo "📊 Niveau : " . $result2['level'] . "\n";
echo "🚨 Fraude ? " . ($result2['is_fraud'] ? "OUI ❌" : "NON ✅") . "\n";
echo "------------------------------------\n";