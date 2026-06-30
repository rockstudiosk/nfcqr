<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260629000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initial Demo schema (devices, ownership, redirects, tracking, commerce).';
    }

    public function up(Schema $schema): void
    {
        $isMysql = str_contains($this->connection->getDatabasePlatform()::class, 'MySQL')
            || str_contains($this->connection->getDatabasePlatform()::class, 'MariaDB');

        $this->addSql(<<<'SQL'
            CREATE TABLE users (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL,
                locale VARCHAR(5) NULL,
                email_verified_at DATETIME NULL,
                password VARCHAR(255) NOT NULL,
                remember_token VARCHAR(100) NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                UNIQUE KEY users_email_unique (email)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE customers (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                shopify_customer_id BIGINT UNSIGNED NOT NULL,
                email VARCHAR(255) NOT NULL,
                name VARCHAR(255) NULL,
                locale VARCHAR(5) NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                deleted_at DATETIME NULL,
                UNIQUE KEY customers_shopify_customer_id_unique (shopify_customer_id),
                KEY customers_email_index (email)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE orders (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                shopify_order_id BIGINT UNSIGNED NOT NULL,
                customer_id BIGINT UNSIGNED NOT NULL,
                status ENUM('pending','paid','fulfilled','refunded','cancelled') NOT NULL,
                fulfilled_at DATETIME NULL,
                synced_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY orders_shopify_order_id_unique (shopify_order_id),
                KEY orders_customer_id_index (customer_id),
                CONSTRAINT orders_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES customers (id)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE activation_tokens (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                customer_id BIGINT UNSIGNED NOT NULL,
                token_hash CHAR(64) NOT NULL,
                expires_at DATETIME NULL,
                used_at DATETIME NULL,
                revoked_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY activation_tokens_token_hash_unique (token_hash),
                KEY activation_tokens_customer_id_index (customer_id),
                CONSTRAINT activation_tokens_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES customers (id)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE order_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id BIGINT UNSIGNED NOT NULL,
                shopify_line_item_id BIGINT UNSIGNED NULL,
                device_type ENUM('FB','GR','IG','TA','TT','WEB') NOT NULL,
                product_form ENUM('stand','sticker','tag') NOT NULL,
                quantity INT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY order_items_shopify_line_item_id_unique (shopify_line_item_id),
                KEY idx_quota (order_id, device_type, product_form),
                CONSTRAINT order_items_order_id_foreign FOREIGN KEY (order_id) REFERENCES orders (id)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE production_batches (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                label VARCHAR(100) NOT NULL,
                manufactured_at DATE NULL,
                received_at DATETIME NULL,
                notes TEXT NULL,
                created_at DATETIME NOT NULL
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE devices (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id VARCHAR(20) NOT NULL,
                device_type ENUM('FB','GR','IG','TA','TT','WEB') NOT NULL,
                product_form ENUM('stand','sticker','tag') NOT NULL,
                country CHAR(2) NOT NULL,
                batch_id BIGINT UNSIGNED NOT NULL,
                status ENUM('generated','registered','live','blocked','retired') NOT NULL DEFAULT 'generated',
                created_at DATETIME NOT NULL,
                UNIQUE KEY devices_public_id_unique (public_id),
                KEY devices_status_index (status),
                KEY devices_country_index (country),
                KEY devices_batch_id_index (batch_id),
                CONSTRAINT devices_batch_id_foreign FOREIGN KEY (batch_id) REFERENCES production_batches (id)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE activations (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                device_id BIGINT UNSIGNED NOT NULL,
                customer_id BIGINT UNSIGNED NOT NULL,
                order_item_id BIGINT UNSIGNED NULL,
                label VARCHAR(100) NULL,
                registered_at DATETIME NOT NULL,
                deactivated_at DATETIME NULL,
                deactivated_by BIGINT UNSIGNED NULL,
                deactivation_reason VARCHAR(255) NULL,
                KEY activations_device_id_deactivated_at_index (device_id, deactivated_at),
                KEY activations_customer_id_deactivated_at_index (customer_id, deactivated_at),
                KEY activations_order_item_id_index (order_item_id),
                CONSTRAINT activations_device_id_foreign FOREIGN KEY (device_id) REFERENCES devices (id),
                CONSTRAINT activations_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES customers (id),
                CONSTRAINT activations_order_item_id_foreign FOREIGN KEY (order_item_id) REFERENCES order_items (id),
                CONSTRAINT activations_deactivated_by_foreign FOREIGN KEY (deactivated_by) REFERENCES users (id)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE redirects (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                device_id BIGINT UNSIGNED NOT NULL,
                target_url VARCHAR(2048) NOT NULL,
                target_domain VARCHAR(255) NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                deactivated_at DATETIME NULL,
                KEY redirects_device_id_is_active_index (device_id, is_active),
                CONSTRAINT redirects_device_id_foreign FOREIGN KEY (device_id) REFERENCES devices (id)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE allowed_targets (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                device_type ENUM('FB','GR','IG','TA','TT','WEB') NOT NULL,
                domain_pattern VARCHAR(255) NOT NULL,
                UNIQUE KEY allowed_targets_device_type_domain_pattern_unique (device_type, domain_pattern)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE kv_outbox (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id VARCHAR(20) NOT NULL,
                version BIGINT UNSIGNED NOT NULL,
                payload JSON NOT NULL,
                status ENUM('pending','delivered','failed') NOT NULL DEFAULT 'pending',
                attempts INT UNSIGNED NOT NULL DEFAULT 0,
                delivered_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                KEY kv_outbox_status_created_at_index (status, created_at),
                KEY kv_outbox_public_id_version_index (public_id, version)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE messages (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                customer_id BIGINT UNSIGNED NOT NULL,
                body TEXT NOT NULL,
                status ENUM('open','read','closed') NOT NULL DEFAULT 'open',
                created_at DATETIME NOT NULL,
                KEY messages_customer_id_index (customer_id),
                CONSTRAINT messages_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES customers (id)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE scan_stats_daily (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                device_id BIGINT UNSIGNED NOT NULL,
                stat_date DATE NOT NULL,
                source ENUM('qr','nfc','unknown') NOT NULL,
                human_scans INT UNSIGNED NOT NULL DEFAULT 0,
                bot_scans INT UNSIGNED NOT NULL DEFAULT 0,
                UNIQUE KEY scan_stats_daily_device_id_stat_date_source_unique (device_id, stat_date, source)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE device_logs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                device_id BIGINT UNSIGNED NOT NULL,
                activation_id BIGINT UNSIGNED NULL,
                type ENUM('generated','registered','redirect_set','redirect_changed','blocked','unblocked','retired','deactivated','note') NOT NULL,
                description VARCHAR(500) NULL,
                meta JSON NULL,
                occurred_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                KEY device_logs_device_id_occurred_at_index (device_id, occurred_at),
                KEY device_logs_activation_id_index (activation_id),
                CONSTRAINT device_logs_device_id_foreign FOREIGN KEY (device_id) REFERENCES devices (id),
                CONSTRAINT device_logs_activation_id_foreign FOREIGN KEY (activation_id) REFERENCES activations (id)
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE milestone_rules (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                threshold INT UNSIGNED NOT NULL,
                title VARCHAR(255) NOT NULL,
                body TEXT NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE milestone_achievements (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                milestone_rule_id BIGINT UNSIGNED NOT NULL,
                device_id BIGINT UNSIGNED NOT NULL,
                customer_id BIGINT UNSIGNED NOT NULL,
                achieved_at DATETIME NOT NULL,
                UNIQUE KEY milestone_achievements_rule_device_unique (milestone_rule_id, device_id),
                KEY milestone_achievements_device_id_index (device_id),
                KEY milestone_achievements_customer_id_index (customer_id),
                CONSTRAINT milestone_achievements_rule_foreign FOREIGN KEY (milestone_rule_id) REFERENCES milestone_rules (id) ON DELETE CASCADE,
                CONSTRAINT milestone_achievements_device_foreign FOREIGN KEY (device_id) REFERENCES devices (id) ON DELETE CASCADE,
                CONSTRAINT milestone_achievements_customer_foreign FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE push_tokens (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                customer_id BIGINT UNSIGNED NOT NULL,
                token VARCHAR(255) NOT NULL,
                platform ENUM('ios','android') NOT NULL,
                last_used_at DATETIME NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                UNIQUE KEY push_tokens_token_unique (token),
                KEY push_tokens_customer_id_index (customer_id),
                CONSTRAINT push_tokens_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE personal_access_tokens (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                customer_id BIGINT UNSIGNED NOT NULL,
                name TEXT NOT NULL,
                token VARCHAR(64) NOT NULL,
                last_used_at DATETIME NULL,
                expires_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY personal_access_tokens_token_unique (token),
                KEY personal_access_tokens_customer_id_index (customer_id),
                CONSTRAINT personal_access_tokens_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
            ) DEFAULT CHARSET=utf8mb4
        SQL);

        if ($isMysql) {
            $month = new \DateTimeImmutable('first day of this month 00:00:00');
            $partitions = [];
            for ($i = 0; $i < 4; $i++) {
                $lower = $month->modify("+{$i} months");
                $upper = $month->modify('+'.($i + 1).' months');
                $partitions[] = sprintf(
                    "PARTITION p%s VALUES LESS THAN (TO_DAYS('%s'))",
                    $lower->format('Ym'),
                    $upper->format('Y-m-d'),
                );
            }
            $partitions[] = 'PARTITION pmax VALUES LESS THAN MAXVALUE';

            $this->addSql(sprintf(
                <<<'SQL'
                CREATE TABLE scan_events (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    device_id BIGINT UNSIGNED NOT NULL,
                    scanned_at DATETIME NOT NULL,
                    source ENUM('qr','nfc','unknown') NOT NULL DEFAULT 'unknown',
                    is_bot TINYINT(1) NOT NULL DEFAULT 0,
                    ua_family VARCHAR(64) NULL,
                    country_code CHAR(2) NULL,
                    PRIMARY KEY (id, scanned_at),
                    KEY idx_device (device_id, scanned_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                PARTITION BY RANGE (TO_DAYS(scanned_at)) (
                    %s
                )
                SQL,
                implode(",\n    ", $partitions),
            ));
        } else {
            $this->addSql(<<<'SQL'
                CREATE TABLE scan_events (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    device_id BIGINT UNSIGNED NOT NULL,
                    scanned_at DATETIME NOT NULL,
                    source VARCHAR(16) NOT NULL DEFAULT 'unknown',
                    is_bot TINYINT(1) NOT NULL DEFAULT 0,
                    ua_family VARCHAR(64) NULL,
                    country_code CHAR(2) NULL,
                    KEY idx_device (device_id, scanned_at)
                ) DEFAULT CHARSET=utf8mb4
            SQL);
        }
    }

    public function down(Schema $schema): void
    {
        foreach ([
            'scan_events', 'personal_access_tokens', 'push_tokens', 'milestone_achievements',
            'milestone_rules', 'device_logs', 'scan_stats_daily', 'messages', 'kv_outbox',
            'allowed_targets', 'redirects', 'activations', 'devices', 'production_batches',
            'order_items', 'activation_tokens', 'orders', 'customers', 'users',
        ] as $table) {
            $this->addSql('DROP TABLE IF EXISTS '.$table);
        }
    }
}
