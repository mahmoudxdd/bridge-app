<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration for BCT Monthly Declarations - Creates monthly_declarations table and updates operations table
 */
final class Version20250130000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create monthly_declarations table and update operations table for BCT 2025 hierarchical structure';
    }

    public function up(Schema $schema): void
    {
        // Create monthly_declarations table
        $this->addSql('CREATE TABLE monthly_declarations (
            id INT AUTO_INCREMENT NOT NULL,
            bureau_id INT NOT NULL,
            declaration_period VARCHAR(7) NOT NULL,
            bureau_code VARCHAR(4) NOT NULL,
            month INT NOT NULL,
            year INT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT \'BROUILLON\',
            total_operations INT DEFAULT NULL,
            total_achats INT DEFAULT NULL,
            total_ventes INT DEFAULT NULL,
            total_amount_achats NUMERIC(18, 3) DEFAULT NULL,
            total_amount_ventes NUMERIC(18, 3) DEFAULT NULL,
            date_creation DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            date_submission DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            date_validation DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_monthly_declarations_bureau_id (bureau_id),
            INDEX IDX_monthly_declarations_declaration_period (declaration_period),
            INDEX IDX_monthly_declarations_status (status),
            INDEX IDX_monthly_declarations_year_month (year, month),
            UNIQUE INDEX UNIQ_monthly_declarations_bureau_period (bureau_id, declaration_period),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Add foreign key constraint for monthly_declarations
        $this->addSql('ALTER TABLE monthly_declarations 
            ADD CONSTRAINT FK_monthly_declarations_bureau_id 
            FOREIGN KEY (bureau_id) REFERENCES bureaux (id) ON DELETE CASCADE');

        // Add new columns to operations table for BCT 2025 hierarchical structure
        $this->addSql('ALTER TABLE operations 
            ADD monthly_declaration_id INT DEFAULT NULL,
            ADD header_record_type VARCHAR(1) DEFAULT NULL,
            ADD header_office_id VARCHAR(4) DEFAULT NULL,
            ADD header_declaration_period VARCHAR(7) DEFAULT NULL,
            ADD header_counter_value_dinars NUMERIC(15, 2) DEFAULT NULL,
            ADD header_number_of_entries INT DEFAULT NULL,
            ADD detail_record_type VARCHAR(1) DEFAULT NULL,
            ADD account_deposit_voucher VARCHAR(50) DEFAULT NULL');

        // Add indexes for new columns
        $this->addSql('CREATE INDEX IDX_operations_monthly_declaration_id ON operations (monthly_declaration_id)');
        $this->addSql('CREATE INDEX IDX_operations_header_declaration_period ON operations (header_declaration_period)');
        $this->addSql('CREATE INDEX IDX_operations_header_office_id ON operations (header_office_id)');

        // Add foreign key constraint for operations -> monthly_declarations
        $this->addSql('ALTER TABLE operations 
            ADD CONSTRAINT FK_operations_monthly_declaration_id 
            FOREIGN KEY (monthly_declaration_id) REFERENCES monthly_declarations (id) ON DELETE SET NULL');

        // Update existing nullable constraints for client fields (based on our validation fix)
        $this->addSql('ALTER TABLE operations 
            MODIFY client_identifier_type VARCHAR(1) DEFAULT NULL,
            MODIFY client_identifier_code VARCHAR(20) DEFAULT NULL,
            MODIFY client_last_name VARCHAR(100) DEFAULT NULL,
            MODIFY client_nationality VARCHAR(2) DEFAULT NULL,
            MODIFY country_of_origin_code VARCHAR(3) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // Remove foreign key constraints
        $this->addSql('ALTER TABLE operations DROP FOREIGN KEY FK_operations_monthly_declaration_id');
        $this->addSql('ALTER TABLE monthly_declarations DROP FOREIGN KEY FK_monthly_declarations_bureau_id');

        // Remove indexes from operations table
        $this->addSql('DROP INDEX IDX_operations_monthly_declaration_id ON operations');
        $this->addSql('DROP INDEX IDX_operations_header_declaration_period ON operations');
        $this->addSql('DROP INDEX IDX_operations_header_office_id ON operations');

        // Remove new columns from operations table
        $this->addSql('ALTER TABLE operations 
            DROP monthly_declaration_id,
            DROP header_record_type,
            DROP header_office_id,
            DROP header_declaration_period,
            DROP header_counter_value_dinars,
            DROP header_number_of_entries,
            DROP detail_record_type,
            DROP account_deposit_voucher');

        // Restore original constraints for client fields
        $this->addSql('ALTER TABLE operations 
            MODIFY client_identifier_type VARCHAR(1) NOT NULL,
            MODIFY client_identifier_code VARCHAR(20) NOT NULL,
            MODIFY client_last_name VARCHAR(100) NOT NULL,
            MODIFY client_nationality VARCHAR(2) NOT NULL,
            MODIFY country_of_origin_code VARCHAR(3) NOT NULL');

        // Drop monthly_declarations table
        $this->addSql('DROP TABLE monthly_declarations');
    }
}
