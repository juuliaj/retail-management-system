<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261125000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create transaction placement, PostgreSQL payload, and replication job tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE transaction_placements (transaction_id VARCHAR(64) NOT NULL, storage_group VARCHAR(20) NOT NULL, version INT NOT NULL, replication_status VARCHAR(20) NOT NULL, last_error TEXT DEFAULT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(transaction_id))");
        $this->addSql("CREATE TABLE retail_transactions (transaction_id VARCHAR(64) NOT NULL, payload JSONB NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(transaction_id))");
        $this->addSql("CREATE TABLE replication_jobs (id SERIAL NOT NULL, transaction_id VARCHAR(64) NOT NULL, target_version INT NOT NULL, status VARCHAR(20) NOT NULL, attempts INT NOT NULL, last_error TEXT DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))");
        $this->addSql('CREATE INDEX IDX_REPLICATION_STATUS ON replication_jobs (status)');
        $this->addSql('CREATE INDEX IDX_REPLICATION_TRANSACTION ON replication_jobs (transaction_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE replication_jobs');
        $this->addSql('DROP TABLE retail_transactions');
        $this->addSql('DROP TABLE transaction_placements');
    }
}
