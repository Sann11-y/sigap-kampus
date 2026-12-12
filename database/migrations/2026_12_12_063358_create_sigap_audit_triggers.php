<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $this->dropTriggers();

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_facility_reports_after_update
AFTER UPDATE ON facility_reports
FOR EACH ROW
BEGIN
    IF NOT (OLD.status <=> NEW.status)
        OR NOT (OLD.priority <=> NEW.priority)
        OR NOT (OLD.assigned_to <=> NEW.assigned_to) THEN
        INSERT INTO audit_logs (
            source,
            action,
            user_id,
            db_user,
            table_name,
            record_id,
            old_values,
            new_values,
            ip_address,
            created_at
        ) VALUES (
            'MYSQL_TRIGGER',
            IF(NOT (OLD.status <=> NEW.status), 'FACILITY_REPORT_STATUS_UPDATED', 'FACILITY_REPORT_ASSIGNMENT_UPDATED'),
            NULL,
            USER(),
            'facility_reports',
            NEW.id,
            JSON_OBJECT(
                'ticket_code', OLD.ticket_code,
                'status', OLD.status,
                'priority', OLD.priority,
                'assigned_to', OLD.assigned_to,
                'admin_note', OLD.admin_note,
                'technician_note', OLD.technician_note,
                'completed_at', OLD.completed_at
            ),
            JSON_OBJECT(
                'ticket_code', NEW.ticket_code,
                'status', NEW.status,
                'priority', NEW.priority,
                'assigned_to', NEW.assigned_to,
                'admin_note', NEW.admin_note,
                'technician_note', NEW.technician_note,
                'completed_at', NEW.completed_at
            ),
            NULL,
            NOW()
        );
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_facility_reports_before_delete
BEFORE DELETE ON facility_reports
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (
        source,
        action,
        user_id,
        db_user,
        table_name,
        record_id,
        old_values,
        new_values,
        ip_address,
        created_at
    ) VALUES (
        'MYSQL_TRIGGER',
        'FACILITY_REPORT_DELETED',
        NULL,
        USER(),
        'facility_reports',
        OLD.id,
        JSON_OBJECT(
            'ticket_code', OLD.ticket_code,
            'reporter_id', OLD.reporter_id,
            'location_id', OLD.location_id,
            'category_id', OLD.category_id,
            'assigned_to', OLD.assigned_to,
            'title', OLD.title,
            'priority', OLD.priority,
            'status', OLD.status,
            'completed_at', OLD.completed_at
        ),
        NULL,
        NULL,
        NOW()
    );
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_item_claims_after_update
AFTER UPDATE ON item_claims
FOR EACH ROW
BEGIN
    IF NOT (OLD.status <=> NEW.status)
        OR NOT (OLD.verified_by <=> NEW.verified_by)
        OR NOT (OLD.handed_over_at <=> NEW.handed_over_at) THEN
        INSERT INTO audit_logs (
            source,
            action,
            user_id,
            db_user,
            table_name,
            record_id,
            old_values,
            new_values,
            ip_address,
            created_at
        ) VALUES (
            'MYSQL_TRIGGER',
            'ITEM_CLAIM_VERIFICATION_UPDATED',
            NEW.verified_by,
            USER(),
            'item_claims',
            NEW.id,
            JSON_OBJECT(
                'item_id', OLD.item_id,
                'claimant_id', OLD.claimant_id,
                'verified_by', OLD.verified_by,
                'status', OLD.status,
                'admin_verification_note', OLD.admin_verification_note,
                'handed_over_at', OLD.handed_over_at
            ),
            JSON_OBJECT(
                'item_id', NEW.item_id,
                'claimant_id', NEW.claimant_id,
                'verified_by', NEW.verified_by,
                'status', NEW.status,
                'admin_verification_note', NEW.admin_verification_note,
                'handed_over_at', NEW.handed_over_at
            ),
            NULL,
            NOW()
        );
    END IF;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_users_after_update
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    IF NOT (OLD.role <=> NEW.role)
        OR NOT (OLD.is_active <=> NEW.is_active) THEN
        INSERT INTO audit_logs (
            source,
            action,
            user_id,
            db_user,
            table_name,
            record_id,
            old_values,
            new_values,
            ip_address,
            created_at
        ) VALUES (
            'MYSQL_TRIGGER',
            CASE
                WHEN NOT (OLD.role <=> NEW.role) AND NOT (OLD.is_active <=> NEW.is_active) THEN 'USER_ROLE_AND_STATUS_UPDATED'
                WHEN NOT (OLD.role <=> NEW.role) THEN 'USER_ROLE_UPDATED'
                ELSE 'USER_ACTIVE_STATUS_UPDATED'
            END,
            NULL,
            USER(),
            'users',
            NEW.id,
            JSON_OBJECT(
                'identity_number', OLD.identity_number,
                'email', OLD.email,
                'role', OLD.role,
                'reporter_type', OLD.reporter_type,
                'is_active', IF(OLD.is_active = 1, CAST('true' AS JSON), CAST('false' AS JSON))
            ),
            JSON_OBJECT(
                'identity_number', NEW.identity_number,
                'email', NEW.email,
                'role', NEW.role,
                'reporter_type', NEW.reporter_type,
                'is_active', IF(NEW.is_active = 1, CAST('true' AS JSON), CAST('false' AS JSON))
            ),
            NULL,
            NOW()
        );
    END IF;
END
SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $this->dropTriggers();
    }

    private function dropTriggers(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_facility_reports_after_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_facility_reports_before_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_item_claims_after_update');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_users_after_update');
    }
};
