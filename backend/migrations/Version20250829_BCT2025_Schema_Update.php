<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour mettre à jour le schéma selon les règles BCT 2025
 */
final class Version20250829_BCT2025_Schema_Update extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Update Operation entity schema for BCT 2025 compliance';
    }

    public function up(Schema $schema): void
    {
        // Modifier la longueur du champ operation_nature_code_av (2 caractères au lieu de 4)
        $this->addSql('ALTER TABLE operations MODIFY operation_nature_code_av VARCHAR(2)');
        
        // Ajouter les nouveaux champs pour BCT 2025
        $this->addSql('ALTER TABLE operations ADD COLUMN emission_voucher_number VARCHAR(20) NULL');
        $this->addSql('ALTER TABLE operations ADD COLUMN transaction_reference VARCHAR(20) NULL');
        
        // Mettre à jour les commentaires des colonnes pour clarifier leur usage
        $this->addSql('ALTER TABLE operations MODIFY operation_type VARCHAR(2) COMMENT "A0/A1/A2/V0/V1/V2/V3 selon BCT 2025"');
        $this->addSql('ALTER TABLE operations MODIFY currency_code VARCHAR(3) COMMENT "Code ISO numérique (978=EUR, 840=USD, etc.)"');
        $this->addSql('ALTER TABLE operations MODIFY operation_nature_code_av VARCHAR(2) COMMENT "1-7 pour achats, 8-11 pour ventes"');
        $this->addSql('ALTER TABLE operations MODIFY currency_denominations VARCHAR(255) COMMENT "Format: 100*5+50*2+20*1"');
        $this->addSql('ALTER TABLE operations MODIFY client_identifier_type VARCHAR(1) COMMENT "E=Passeport, C=CIN, S=Carte séjour"');
    }

    public function down(Schema $schema): void
    {
        // Revenir à l'ancien format
        $this->addSql('ALTER TABLE operations MODIFY operation_nature_code_av VARCHAR(4)');
        $this->addSql('ALTER TABLE operations DROP COLUMN emission_voucher_number');
        $this->addSql('ALTER TABLE operations DROP COLUMN transaction_reference');
        
        // Supprimer les commentaires
        $this->addSql('ALTER TABLE operations MODIFY operation_type VARCHAR(2) COMMENT ""');
        $this->addSql('ALTER TABLE operations MODIFY currency_code VARCHAR(3) COMMENT ""');
        $this->addSql('ALTER TABLE operations MODIFY operation_nature_code_av VARCHAR(4) COMMENT ""');
        $this->addSql('ALTER TABLE operations MODIFY currency_denominations VARCHAR(255) COMMENT ""');
        $this->addSql('ALTER TABLE operations MODIFY client_identifier_type VARCHAR(1) COMMENT ""');
    }
}
