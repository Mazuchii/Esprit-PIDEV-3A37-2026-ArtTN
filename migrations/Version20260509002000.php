<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260509002000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Align forum category metadata and post title length with the migrated forum specification.';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();

        if ($schemaManager->tablesExist(['categories'])) {
            $categoriesTable = $schemaManager->introspectTable('categories');
            if (!$categoriesTable->hasColumn('created_at')) {
                $this->addSql('ALTER TABLE categories ADD created_at DATETIME DEFAULT CURRENT_TIMESTAMP');
            }
            if (!$categoriesTable->hasIndex('uniq_forum_category_name')) {
                $this->addSql('CREATE UNIQUE INDEX uniq_forum_category_name ON categories (name)');
            }
        }

        if ($schemaManager->tablesExist(['post'])) {
            $this->addSql('ALTER TABLE post CHANGE post_titre post_titre VARCHAR(100) NOT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();

        if ($schemaManager->tablesExist(['categories'])) {
            $categoriesTable = $schemaManager->introspectTable('categories');
            if ($categoriesTable->hasIndex('uniq_forum_category_name')) {
                $this->addSql('DROP INDEX uniq_forum_category_name ON categories');
            }
            if ($categoriesTable->hasColumn('created_at')) {
                $this->addSql('ALTER TABLE categories DROP created_at');
            }
        }

        if ($schemaManager->tablesExist(['post'])) {
            $this->addSql('ALTER TABLE post CHANGE post_titre post_titre VARCHAR(255) NOT NULL');
        }
    }
}
