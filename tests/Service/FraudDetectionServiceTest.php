<?php

namespace App\Tests\Service;

use App\Entity\User;
use App\Service\FraudDetectionService;
use PHPUnit\Framework\TestCase;

class FraudDetectionServiceTest extends TestCase
{
    public function testExtractFeaturesMatchesJavaPythonContract(): void
    {
        $service = new FraudDetectionService(sys_get_temp_dir(), 'python');

        $features = $service->extractFeatures([
            'email' => 'test@10minutemail.com',
            'username' => '123456',
            'full_name' => 'test',
            'password' => '123456',
            'created_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            'has_profile_picture' => 0,
        ]);

        self::assertSame([
            'email_disposable',
            'email_suspicious_format',
            'name_suspect',
            'username_suspect',
            'password_weak',
            'account_recent',
            'account_today',
            'no_profile_picture',
            'account_age_normalized',
        ], array_keys($features));

        self::assertSame(1, $features['email_disposable']);
        self::assertSame(1, $features['name_suspect']);
        self::assertSame(1, $features['username_suspect']);
        self::assertSame(1, $features['password_weak']);
        self::assertSame(1, $features['account_recent']);
        self::assertSame(1, $features['account_today']);
        self::assertSame(1, $features['no_profile_picture']);
    }

    public function testPredictUsesProfilePictureAndHybridScore(): void
    {
        $service = new FraudDetectionService(sys_get_temp_dir(), 'python');
        $user = (new User())
            ->setEmail('test@10minutemail.com')
            ->setNom('test')
            ->setPrenom('user123')
            ->setCreatedAt(new \DateTimeImmutable())
            ->setProfilePicture(null);

        $result = $service->predict($user, '123456');

        self::assertSame('CRITIQUE', $result['level']);
        self::assertTrue($result['is_fraud']);
        self::assertSame(1, $result['features']['no_profile_picture']);
        self::assertSame(100, $result['heuristic_score']);
        self::assertSame(100.0, $result['score']);
    }

    public function testLegitimateProfileStaysLowRisk(): void
    {
        $service = new FraudDetectionService(sys_get_temp_dir(), 'python');
        $user = (new User())
            ->setEmail('john@gmail.com')
            ->setNom('John Doe')
            ->setPrenom('john')
            ->setCreatedAt(new \DateTimeImmutable('-2 years'))
            ->setProfilePicture('john.jpg');

        $result = $service->predict($user, 'StrongPass123');

        self::assertSame('LEGITIME', $result['level']);
        self::assertFalse($result['is_fraud']);
        self::assertSame(0, $result['features']['no_profile_picture']);
        self::assertSame(0, $result['heuristic_score']);
        self::assertSame(0.0, $result['score']);
    }
}
