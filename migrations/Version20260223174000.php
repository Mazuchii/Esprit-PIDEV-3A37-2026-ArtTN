<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260223174000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Lie les packs aux evenements et remplace l unicite globale du nom';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE pack ADD evenement_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE pack DROP INDEX UNIQ_4B98C0A36C6E55B5');
        $this->addSql('ALTER TABLE pack ADD CONSTRAINT FK_4B98C0A3FD02F13 FOREIGN KEY (evenement_id) REFERENCES evenement (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_4B98C0A3FD02F13 ON pack (evenement_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_PACK_EVENT_NOM ON pack (evenement_id, nom)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_PACK_EVENT_NOM ON pack');
        $this->addSql('DROP INDEX IDX_4B98C0A3FD02F13 ON pack');
        $this->addSql('ALTER TABLE pack DROP FOREIGN KEY FK_4B98C0A3FD02F13');
        $this->addSql('ALTER TABLE pack ADD UNIQUE INDEX UNIQ_4B98C0A36C6E55B5 (nom)');
        $this->addSql('ALTER TABLE pack DROP evenement_id');
    }
}
