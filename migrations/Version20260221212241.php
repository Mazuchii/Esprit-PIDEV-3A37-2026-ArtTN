<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260221212241 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE forum_comment ADD comment_updated_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE forum_vote DROP FOREIGN KEY `FK_99F125B34B89032C`');
        $this->addSql('DROP INDEX idx_post ON forum_vote');
        $this->addSql('CREATE INDEX IDX_99F125B34B89032C ON forum_vote (post_id)');
        $this->addSql('ALTER TABLE forum_vote ADD CONSTRAINT `FK_99F125B34B89032C` FOREIGN KEY (post_id) REFERENCES forum_post (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE forum_comment DROP comment_updated_at');
        $this->addSql('ALTER TABLE forum_vote DROP FOREIGN KEY FK_99F125B34B89032C');
        $this->addSql('DROP INDEX idx_99f125b34b89032c ON forum_vote');
        $this->addSql('CREATE INDEX IDX_POST ON forum_vote (post_id)');
        $this->addSql('ALTER TABLE forum_vote ADD CONSTRAINT FK_99F125B34B89032C FOREIGN KEY (post_id) REFERENCES forum_post (id)');
    }
}
