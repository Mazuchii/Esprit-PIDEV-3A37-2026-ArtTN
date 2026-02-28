<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260222011022 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE siege DROP FOREIGN KEY `FK_6706B4F7B83297E7`');
        $this->addSql('ALTER TABLE siege ADD CONSTRAINT FK_6706B4F7B83297E7 FOREIGN KEY (reservation_id) REFERENCES reservation (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE siege DROP FOREIGN KEY FK_6706B4F7B83297E7');
        $this->addSql('ALTER TABLE siege ADD CONSTRAINT `FK_6706B4F7B83297E7` FOREIGN KEY (reservation_id) REFERENCES reservation (id)');
    }
}
