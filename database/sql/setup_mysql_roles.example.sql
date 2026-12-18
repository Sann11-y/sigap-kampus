-- =============================================================================
-- SIGAP Kampus — Optional Hardened 3-Role MySQL Least-Privilege Setup Template
-- Target RDBMS : MySQL 8.0+ / MySQL 9.x (InnoDB)
-- Author       : Said Hasan Nasrallah (@Sann11-y)
-- =============================================================================
-- IMPORTANT:
--   1. Replace every `CHANGE_ME_*` password placeholder before executing.
--   2. Execute PHASE 1 first as `root` (or a DBA user with GRANT OPTION).
--   3. Run Laravel migrations using the `mysql_migration` connection:
--        php artisan migrate --database=mysql_migration --seed
--   4. Execute PHASE 2 as `root` AFTER migrations complete (MySQL requires
--      tables and views to exist before granting table-level privileges).
--   5. Update `.env` so `DB_USERNAME=sigap_app` and `DB_MIGRATION_USERNAME=sigap_admin`.
-- =============================================================================


-- =============================================================================
-- PHASE 1: RUN BEFORE `php artisan migrate --database=mysql_migration --seed`
-- =============================================================================

-- 1.1 Create database with full Unicode support
CREATE DATABASE IF NOT EXISTS `db_sigap_kampus`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- 1.2 Allow non-SUPER migration account (`sigap_admin`) to create triggers when
--     binary logging is enabled (MySQL 8.0+ / 9.x).
--     Note: On MariaDB or setups without PERSIST, use:
--       SET GLOBAL log_bin_trust_function_creators = 1;
SET PERSIST log_bin_trust_function_creators = 1;

-- 1.3 Account #1: `sigap_admin` (DDL, migrations, views, triggers, backups)
CREATE USER IF NOT EXISTS 'sigap_admin'@'localhost'
  IDENTIFIED BY 'CHANGE_ME_STRONG_ADMIN_PASSWORD';

GRANT
  SELECT, INSERT, UPDATE, DELETE,
  CREATE, DROP, ALTER, INDEX, REFERENCES,
  CREATE VIEW, SHOW VIEW, TRIGGER, LOCK TABLES
ON `db_sigap_kampus`.*
TO 'sigap_admin'@'localhost';

FLUSH PRIVILEGES;

-- >>> STOP HERE, update `.env` with `DB_MIGRATION_USERNAME=sigap_admin` and
-- >>> `DB_MIGRATION_PASSWORD`, then run:
-- >>>   php artisan migrate --database=mysql_migration --seed
-- >>> After all 8 tables, 1 view, and 4 triggers exist, continue with PHASE 2.


-- =============================================================================
-- PHASE 2: RUN AFTER `php artisan migrate --database=mysql_migration --seed`
-- =============================================================================

-- 2.1 Account #2: `sigap_app` (Application Runtime — Strict ZERO-DELETE Policy)
--     - Operational tables (7 tables): SELECT, INSERT, UPDATE only (NO DELETE/DROP/ALTER)
--     - Audit trail (`audit_logs`):    SELECT, INSERT only (Append-Only; NO UPDATE/DELETE)
--     - Statistics view:               SELECT only
CREATE USER IF NOT EXISTS 'sigap_app'@'localhost'
  IDENTIFIED BY 'CHANGE_ME_STRONG_APP_PASSWORD';

GRANT SELECT, INSERT, UPDATE ON `db_sigap_kampus`.`users`            TO 'sigap_app'@'localhost';
GRANT SELECT, INSERT, UPDATE ON `db_sigap_kampus`.`locations`        TO 'sigap_app'@'localhost';
GRANT SELECT, INSERT, UPDATE ON `db_sigap_kampus`.`categories`       TO 'sigap_app'@'localhost';
GRANT SELECT, INSERT, UPDATE ON `db_sigap_kampus`.`facility_reports` TO 'sigap_app'@'localhost';
GRANT SELECT, INSERT, UPDATE ON `db_sigap_kampus`.`lost_found_items` TO 'sigap_app'@'localhost';
GRANT SELECT, INSERT, UPDATE ON `db_sigap_kampus`.`item_claims`      TO 'sigap_app'@'localhost';
GRANT SELECT, INSERT, UPDATE ON `db_sigap_kampus`.`notifications`    TO 'sigap_app'@'localhost';

-- Append-only audit log table
GRANT SELECT, INSERT ON `db_sigap_kampus`.`audit_logs` TO 'sigap_app'@'localhost';

-- Read-only aggregate statistics view (created with SQL SECURITY DEFINER)
GRANT SELECT ON `db_sigap_kampus`.`v_rekap_statistik_sigap` TO 'sigap_app'@'localhost';

-- 2.2 Account #3: `sigap_readonly` (Reporting / BI — View-Only Access)
--     Direct queries against physical tables are rejected with ERROR 1142.
CREATE USER IF NOT EXISTS 'sigap_readonly'@'localhost'
  IDENTIFIED BY 'CHANGE_ME_STRONG_READONLY_PASSWORD';

GRANT SELECT ON `db_sigap_kampus`.`v_rekap_statistik_sigap` TO 'sigap_readonly'@'localhost';

FLUSH PRIVILEGES;


-- =============================================================================
-- OPTIONAL VERIFICATION QUERIES (Run manually to verify least privilege)
-- =============================================================================
-- SHOW GRANTS FOR 'sigap_admin'@'localhost';
-- SHOW GRANTS FOR 'sigap_app'@'localhost';
-- SHOW GRANTS FOR 'sigap_readonly'@'localhost';
--
-- As `sigap_app@localhost`:
--   DELETE FROM db_sigap_kampus.facility_reports WHERE id = 1;
--   -> Expected: ERROR 1142 (42000): DELETE command denied
--
--   UPDATE db_sigap_kampus.audit_logs SET action = 'TAMPERED' WHERE id = 1;
--   -> Expected: ERROR 1142 (42000): UPDATE command denied
--
-- As `sigap_readonly@localhost`:
--   SELECT * FROM db_sigap_kampus.v_rekap_statistik_sigap;
--   -> Expected: 1 summary row returned
--
--   SELECT * FROM db_sigap_kampus.users;
--   -> Expected: ERROR 1142 (42000): SELECT command denied
