<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260302162420 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE forum_comment DROP FOREIGN KEY `FK_65B81F1DB8FA613C`');
        $this->addSql('ALTER TABLE forum_comment ADD CONSTRAINT FK_65B81F1DB8FA613C FOREIGN KEY (comment_post_id) REFERENCES forum_post (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE forum_vote DROP FOREIGN KEY `FK_99F125B34B89032C`');
        $this->addSql('ALTER TABLE forum_vote ADD CONSTRAINT FK_99F125B34B89032C FOREIGN KEY (post_id) REFERENCES forum_post (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE moderation_log DROP FOREIGN KEY `FK_7AE8684DF8697D13`');
        $this->addSql('ALTER TABLE moderation_log ADD CONSTRAINT FK_7AE8684DF8697D13 FOREIGN KEY (comment_id) REFERENCES forum_comment (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE forum_comment DROP FOREIGN KEY FK_65B81F1DB8FA613C');
        $this->addSql('ALTER TABLE forum_comment ADD CONSTRAINT `FK_65B81F1DB8FA613C` FOREIGN KEY (comment_post_id) REFERENCES forum_post (id)');
        $this->addSql('ALTER TABLE forum_vote DROP FOREIGN KEY FK_99F125B34B89032C');
        $this->addSql('ALTER TABLE forum_vote ADD CONSTRAINT `FK_99F125B34B89032C` FOREIGN KEY (post_id) REFERENCES forum_post (id)');
        $this->addSql('ALTER TABLE moderation_log DROP FOREIGN KEY FK_7AE8684DF8697D13');
        $this->addSql('ALTER TABLE moderation_log ADD CONSTRAINT `FK_7AE8684DF8697D13` FOREIGN KEY (comment_id) REFERENCES forum_comment (id)');
    }
}
