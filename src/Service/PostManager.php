<?php
namespace App\Service;

use App\Entity\ForumPost;

class PostManager
{
    public function validate(ForumPost $post): bool
    {
        // 1. Le titre est obligatoire [cite: 35, 116]
        $postTitle = $post->getPostTitle();
        if (empty($postTitle)) {
            throw new \InvalidArgumentException('Le titre est obligatoire');
        }

        // 2. Le titre ne doit pas être trop court (min 5 caractères)
        if (strlen((string) $postTitle) < 5) {
            throw new \InvalidArgumentException('Le titre est trop court');
        }

        // 3. Le contenu doit faire au moins 10 caractères [cite: 121]
        $postContent = $post->getPostContent() ?? '';
        if (strlen($postContent) < 10) {
            throw new \InvalidArgumentException('Le contenu doit faire au moins 10 caractères');
        }

        // 4. Anti-spam : Le contenu ne doit pas contenir "sql_injection" ou "malware"
        $forbiddenWords = ['sql_injection', 'malware'];
        foreach ($forbiddenWords as $word) {
            if (stripos($postContent, $word) !== false) {
                throw new \InvalidArgumentException('Contenu interdit détecté');
            }
        }

        // 5. La date de création ne peut pas être dans le futur
        $postCreatedAt = $post->getPostCreatedAt();
        if ($postCreatedAt !== null && $postCreatedAt > new \DateTime()) {
            throw new \InvalidArgumentException('La date ne peut pas être dans le futur');
        }

        return true;
    }
}
