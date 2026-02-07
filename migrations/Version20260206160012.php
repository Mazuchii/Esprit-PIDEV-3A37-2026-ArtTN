<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260206160012 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE forum_community CHANGE community_name community_name VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE forum_post ADD post_community_id INT DEFAULT NULL, CHANGE post_image_url post_image_url VARCHAR(255) DEFAULT NULL, CHANGE post_updated_at post_updated_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE forum_post ADD CONSTRAINT FK_996BCC5A569ACD6C FOREIGN KEY (post_community_id) REFERENCES forum_community (id)');
        $this->addSql('CREATE INDEX IDX_996BCC5A569ACD6C ON forum_post (post_community_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE forum_community CHANGE community_name community_name VARCHAR(100) DEFAULT \'NULL\'');
        $this->addSql('ALTER TABLE forum_post DROP FOREIGN KEY FK_996BCC5A569ACD6C');
        $this->addSql('DROP INDEX IDX_996BCC5A569ACD6C ON forum_post');
        $this->addSql('ALTER TABLE forum_post DROP post_community_id, CHANGE post_image_url post_image_url VARCHAR(255) DEFAULT \'NULL\', CHANGE post_updated_at post_updated_at DATETIME DEFAULT \'NULL\'');
    }
}
