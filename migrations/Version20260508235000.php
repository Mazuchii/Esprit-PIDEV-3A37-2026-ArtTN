<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260508235000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Complete forum engagement tables with report status/details, unique reactions/views/reports, and comment creation dates.';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();

        if ($schemaManager->tablesExist(['post_reports'])) {
            $reportsTable = $schemaManager->introspectTable('post_reports');
            if (!$reportsTable->hasColumn('details')) {
                $this->addSql('ALTER TABLE post_reports ADD details LONGTEXT DEFAULT NULL');
            }
            if (!$reportsTable->hasColumn('status')) {
                $this->addSql("ALTER TABLE post_reports ADD status VARCHAR(20) DEFAULT 'PENDING'");
            }
            if (!$reportsTable->hasIndex('unique_report')) {
                $this->addSql('CREATE UNIQUE INDEX unique_report ON post_reports (post_id, user_id)');
            }
            if (!$reportsTable->hasIndex('idx_post_report_status')) {
                $this->addSql('CREATE INDEX idx_post_report_status ON post_reports (status)');
            }
        }

        if ($schemaManager->tablesExist(['post_reactions'])) {
            $reactionsTable = $schemaManager->introspectTable('post_reactions');
            if (!$reactionsTable->hasIndex('unique_reaction')) {
                $this->addSql('CREATE UNIQUE INDEX unique_reaction ON post_reactions (post_id, user_id)');
            }
            if (!$reactionsTable->hasIndex('idx_post_reaction_type')) {
                $this->addSql('CREATE INDEX idx_post_reaction_type ON post_reactions (reaction_type)');
            }
        }

        if ($schemaManager->tablesExist(['post_views'])) {
            $viewsTable = $schemaManager->introspectTable('post_views');
            if (!$viewsTable->hasIndex('unique_view')) {
                $this->addSql('CREATE UNIQUE INDEX unique_view ON post_views (post_id, user_id)');
            }
        }

        if ($schemaManager->tablesExist(['commentaire'])) {
            $commentsTable = $schemaManager->introspectTable('commentaire');
            if (!$commentsTable->hasColumn('date_creation')) {
                $this->addSql('ALTER TABLE commentaire ADD date_creation DATETIME DEFAULT CURRENT_TIMESTAMP');
            }
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();

        if ($schemaManager->tablesExist(['post_reports'])) {
            $reportsTable = $schemaManager->introspectTable('post_reports');
            if ($reportsTable->hasIndex('idx_post_report_status')) {
                $this->addSql('DROP INDEX idx_post_report_status ON post_reports');
            }
            if ($reportsTable->hasIndex('unique_report')) {
                $this->addSql('DROP INDEX unique_report ON post_reports');
            }
            if ($reportsTable->hasColumn('status')) {
                $this->addSql('ALTER TABLE post_reports DROP status');
            }
            if ($reportsTable->hasColumn('details')) {
                $this->addSql('ALTER TABLE post_reports DROP details');
            }
        }

        if ($schemaManager->tablesExist(['post_reactions'])) {
            $reactionsTable = $schemaManager->introspectTable('post_reactions');
            if ($reactionsTable->hasIndex('idx_post_reaction_type')) {
                $this->addSql('DROP INDEX idx_post_reaction_type ON post_reactions');
            }
            if ($reactionsTable->hasIndex('unique_reaction')) {
                $this->addSql('DROP INDEX unique_reaction ON post_reactions');
            }
        }

        if ($schemaManager->tablesExist(['post_views'])) {
            $viewsTable = $schemaManager->introspectTable('post_views');
            if ($viewsTable->hasIndex('unique_view')) {
                $this->addSql('DROP INDEX unique_view ON post_views');
            }
        }

        if ($schemaManager->tablesExist(['commentaire'])) {
            $commentsTable = $schemaManager->introspectTable('commentaire');
            if ($commentsTable->hasColumn('date_creation')) {
                $this->addSql('ALTER TABLE commentaire DROP date_creation');
            }
        }
    }
}
