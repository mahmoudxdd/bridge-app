<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Add BCT validation fields to monthly_declarations table
 */
final class Version20250831000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add BCT validation result and message fields to monthly_declarations table';
    }

    public function up(Schema $schema): void
    {
        // Add BCT validation fields to monthly_declarations table
        $this->addSql('ALTER TABLE monthly_declarations ADD bct_validation_result JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE monthly_declarations ADD bct_validation_message LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // Remove BCT validation fields
        $this->addSql('ALTER TABLE monthly_declarations DROP bct_validation_result');
        $this->addSql('ALTER TABLE monthly_declarations DROP bct_validation_message');
    }
}
