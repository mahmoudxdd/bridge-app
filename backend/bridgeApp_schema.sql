
-- Bridge entity schema only; select the target database in phpMyAdmin before importing.
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bureaux` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `name` varchar(255) NOT NULL,
  `license_number` varchar(50) NOT NULL,
  `address` varchar(255) NOT NULL,
  `city` varchar(100) NOT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `fax` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `manager_name` varchar(255) DEFAULT NULL,
  `manager_phone` varchar(20) DEFAULT NULL,
  `extra_attribute` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL,
  `created_at` datetime NOT NULL,
  `license_expiry_date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_10C37FF477153098` (`code`),
  UNIQUE KEY `UNIQ_10C37FF4EC7E7152` (`license_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `declaration_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `file_type` varchar(50) NOT NULL,
  `file_size` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `validation_status` varchar(50) NOT NULL,
  `validation_errors` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`validation_errors`)),
  `validation_warnings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`validation_warnings`)),
  `extracted_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`extracted_data`)),
  `uploaded_at` datetime NOT NULL,
  `validated_at` datetime DEFAULT NULL,
  `declaration_period` varchar(6) NOT NULL,
  `operations_count` int(11) DEFAULT NULL,
  `total_amount` decimal(15,3) DEFAULT NULL,
  `bureau_id` int(11) NOT NULL,
  `uploaded_by_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_15D02FEF32516FE2` (`bureau_id`),
  KEY `IDX_15D02FEFA2B28FE8` (`uploaded_by_id`),
  CONSTRAINT `FK_15D02FEF32516FE2` FOREIGN KEY (`bureau_id`) REFERENCES `bureaux` (`id`),
  CONSTRAINT `FK_15D02FEFA2B28FE8` FOREIGN KEY (`uploaded_by_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `monthly_declarations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `declaration_period` varchar(7) NOT NULL,
  `bureau_code` varchar(4) NOT NULL,
  `month` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `status` varchar(20) NOT NULL,
  `total_operations` int(11) DEFAULT NULL,
  `total_achats` int(11) DEFAULT NULL,
  `total_ventes` int(11) DEFAULT NULL,
  `total_amount_achats` decimal(18,3) DEFAULT NULL,
  `total_amount_ventes` decimal(18,3) DEFAULT NULL,
  `date_creation` datetime NOT NULL,
  `date_submission` datetime DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  `bct_validation_result` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`bct_validation_result`)),
  `bct_validation_message` longtext DEFAULT NULL,
  `extra_attribute` varchar(255) DEFAULT NULL,
  `bureau_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_65580B0632516FE2` (`bureau_id`),
  CONSTRAINT `FK_65580B0632516FE2` FOREIGN KEY (`bureau_id`) REFERENCES `bureaux` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `operations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `operation_type` varchar(2) NOT NULL,
  `currency_code` varchar(3) NOT NULL,
  `currency_amount` decimal(18,3) NOT NULL,
  `exchange_rate` decimal(10,6) NOT NULL,
  `dinar_counter_value` decimal(18,3) NOT NULL,
  `operation_date` datetime NOT NULL,
  `cashier_id` varchar(20) NOT NULL,
  `client_identifier_type` varchar(1) NOT NULL,
  `client_identifier_code` varchar(20) NOT NULL,
  `client_last_name` varchar(100) NOT NULL,
  `client_first_name` varchar(100) DEFAULT NULL,
  `client_nationality` varchar(2) NOT NULL,
  `country_of_origin_code` varchar(3) NOT NULL,
  `operation_nature_code_av` varchar(2) DEFAULT NULL,
  `operation_nature_code_bp` varchar(4) DEFAULT NULL,
  `currency_denominations` varchar(255) DEFAULT NULL,
  `authorized_intermediary_for_sale` varchar(50) DEFAULT NULL,
  `authorized_intermediary_for_domiciliation` varchar(50) DEFAULT NULL,
  `sale_voucher_ia` varchar(50) DEFAULT NULL,
  `deposit_voucher_ia` varchar(50) DEFAULT NULL,
  `account_withdrawal_voucher` varchar(50) DEFAULT NULL,
  `bct_authorization_number` varchar(20) DEFAULT NULL,
  `bct_authorization_date` varchar(8) DEFAULT NULL,
  `mission_order_number` varchar(20) DEFAULT NULL,
  `mission_order_date` varchar(8) DEFAULT NULL,
  `purchase_voucher_number` varchar(20) DEFAULT NULL,
  `customs_declaration_number` varchar(20) DEFAULT NULL,
  `customs_declaration_date` varchar(8) DEFAULT NULL,
  `export_authorization_number` varchar(20) DEFAULT NULL,
  `initial_sale_voucher` varchar(20) DEFAULT NULL,
  `initial_sale_intermediary` varchar(20) DEFAULT NULL,
  `initial_purchase_voucher_nr` varchar(20) DEFAULT NULL,
  `initial_purchase_intermediary_nr` varchar(20) DEFAULT NULL,
  `emission_voucher_number` varchar(20) DEFAULT NULL,
  `transaction_reference` varchar(20) DEFAULT NULL,
  `header_record_type` varchar(1) DEFAULT NULL,
  `header_office_id` varchar(4) DEFAULT NULL,
  `header_declaration_period` varchar(7) DEFAULT NULL,
  `header_counter_value_dinars` decimal(15,2) DEFAULT NULL,
  `header_number_of_entries` int(11) DEFAULT NULL,
  `detail_record_type` varchar(1) DEFAULT NULL,
  `account_deposit_voucher` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  `bureau_id` int(11) NOT NULL,
  `monthly_declaration_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_2814534832516FE2` (`bureau_id`),
  KEY `IDX_281453484FE6C382` (`monthly_declaration_id`),
  CONSTRAINT `FK_2814534832516FE2` FOREIGN KEY (`bureau_id`) REFERENCES `bureaux` (`id`),
  CONSTRAINT `FK_281453484FE6C382` FOREIGN KEY (`monthly_declaration_id`) REFERENCES `monthly_declarations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scratch_articles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `article_titre` varchar(255) NOT NULL,
  `bureau_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_CA6C798732516FE2` (`bureau_id`),
  CONSTRAINT `FK_CA6C798732516FE2` FOREIGN KEY (`bureau_id`) REFERENCES `bureaux` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(180) NOT NULL,
  `email` varchar(255) NOT NULL,
  `roles` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`roles`)),
  `password` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL,
  `created_at` datetime NOT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `bureau_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_1483A5E9F85E0677` (`username`),
  UNIQUE KEY `UNIQ_1483A5E9E7927C74` (`email`),
  KEY `IDX_1483A5E932516FE2` (`bureau_id`),
  CONSTRAINT `FK_1483A5E932516FE2` FOREIGN KEY (`bureau_id`) REFERENCES `bureaux` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
