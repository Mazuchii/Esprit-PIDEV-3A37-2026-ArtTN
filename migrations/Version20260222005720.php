<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260222005720 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE siege ADD is_occupied TINYINT NOT NULL, DROP rangee, DROP categorie, CHANGE numero reference VARCHAR(10) NOT NULL, CHANGE est_reserve is_vip TINYINT NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6706B4F7AEA34913 ON siege (reference)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_6706B4F7AEA34913 ON siege');
        $this->addSql('ALTER TABLE siege ADD rangee VARCHAR(10) DEFAULT NULL, ADD categorie VARCHAR(50) NOT NULL, ADD est_reserve TINYINT NOT NULL, DROP is_vip, DROP is_occupied, CHANGE reference numero VARCHAR(10) NOT NULL');
    }
}
