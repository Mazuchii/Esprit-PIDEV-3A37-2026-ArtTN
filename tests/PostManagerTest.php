<?php
namespace App\Tests\Service;

use App\Entity\ForumPost;
use App\Service\PostManager;
use PHPUnit\Framework\TestCase;

class PostManagerTest extends TestCase
{
    private $manager;

    protected function setUp(): void
    {
        // Initialisation du service avant chaque test [cite: 77]
        $this->manager = new PostManager();
    }

    // TEST 1 : Succès (Post valide) [cite: 70, 100]
    public function testValidPost()
    {
        $post = new ForumPost();
        $post->setPostTitle('Titre Valide');
        $post->setPostContent('Ceci est un contenu de test suffisant.');
        // Correction : Utilisation de setPostCreatedAt avec un objet DateTime
        $post->setPostCreatedAt(new \DateTimeImmutable('-1 hour')); 

        $this->assertTrue($this->manager->validate($post));
    }

    // TEST 2 : Erreur - Titre vide [cite: 79, 116]
    public function testPostWithoutTitle()
    {
        $this->expectException(\InvalidArgumentException::class);
        $post = new ForumPost();
        $post->setPostContent('Contenu valide');
        $this->manager->validate($post);
    }

    // TEST 3 : Erreur - Titre trop court
    public function testPostWithShortTitle()
    {
        $this->expectException(\InvalidArgumentException::class);
        $post = new ForumPost();
        $post->setPostTitle('Abc'); // < 5 caractères
        $post->setPostContent('Contenu valide');
        $this->manager->validate($post);
    }

    // TEST 4 : Erreur - Contenu trop court [cite: 121]
    public function testPostWithShortContent()
    {
        $this->expectException(\InvalidArgumentException::class);
        $post = new ForumPost();
        $post->setPostTitle('Un bon titre');
        $post->setPostContent('Court'); // < 10 caractères
        $this->manager->validate($post);
    }

    // TEST 5 : Erreur - Mot interdit (Anti-spam)
    public function testPostWithForbiddenWord()
    {
        $this->expectException(\InvalidArgumentException::class);
        $post = new ForumPost();
        $post->setPostTitle('Un bon titre');
        $post->setPostContent('Voici un malware dangereux');
        $this->manager->validate($post);
    }

    // TEST 6 : Erreur - Date dans le futur 
    public function testPostWithFutureDate()
    {
        $this->expectException(\InvalidArgumentException::class);
        $post = new ForumPost();
        $post->setPostTitle('Un bon titre');
        $post->setPostContent('Contenu valide');
        // Correction : On passe un objet DateTime au futur
        $post->setPostCreatedAt(new \DateTimeImmutable('+1 day'));

        $this->manager->validate($post);
    }
}