<?php

require __DIR__ . '/app/bootstrap.php';

$page = $_GET['page'] ?? 'dashboard';
$publicPages = ['login'];

if (!in_array($page, $publicPages, true)) {
    require_login();
}

$routes = [
    'login' => 'auth/login.php',
    'logout' => 'auth/logout.php',
    'dashboard' => 'dashboard.php',
    'employees' => 'employees/index.php',
    'employee_profile' => 'employees/profile.php',
    'employee_form' => 'employees/form.php',
    'employee_print' => 'employees/print.php',
    'employee_save' => 'employees/save.php',
    'employee_schedule' => 'employees/schedule.php',
    'employee_delete' => 'employees/delete.php',
    'branding' => 'branding/index.php',
    'settings' => 'settings/index.php',
    'setting_delete' => 'settings/delete.php',
    'schedules' => 'schedules/index.php',
    'schedule_form' => 'schedules/form.php',
    'schedule_delete' => 'schedules/delete.php',
    'documents' => 'documents/index.php',
    'document_upload' => 'documents/upload.php',
    'document_download' => 'documents/download.php',
    'document_form' => 'documents/form.php',
    'document_edit' => 'documents/form.php',
    'document_delete' => 'documents/delete.php',
    'time_import' => 'time/import.php',
    'time_import_report' => 'time/import_report.php',
    'time_entries' => 'time/entries.php',
    'time_delete_import' => 'time/delete_import.php',
    'time_delete_entry' => 'time/delete_entry.php',
    'time_entry_edit' => 'time/edit_entry.php',
    'time_report' => 'time/report.php',
    'time_day_save' => 'time/day_save.php',
    'time_day_absence_save' => 'time/day_absence_save.php',
    'time_day_absence_delete' => 'time/day_absence_delete.php',
    'time_bank' => 'time/bank.php',
    'time_bank_print' => 'time/bank_print.php',
    'time_adjustment_delete' => 'time/delete_adjustment.php',
    'time_close_month' => 'time/close_month.php',
    'time_reopen_month' => 'time/reopen_month.php',
    'payroll_items' => 'payroll/items.php',
    'payroll_item_form' => 'payroll/item_form.php',
    'payroll_item_delete' => 'payroll/delete_item.php',
    'payslips' => 'payroll/payslips.php',
    'payslip_form' => 'payroll/form.php',
    'payslip_delete' => 'payroll/delete.php',
    'payslip_print' => 'payroll/print.php',
    'occurrences' => 'occurrences/index.php',
    'occurrence_form' => 'occurrences/form.php',
    'occurrence_print' => 'occurrences/print.php',
    'occurrence_attachment_view' => 'occurrences/view_attachment.php',
    'occurrence_attachment_download' => 'occurrences/download_attachment.php',
    'occurrence_attachment_delete' => 'occurrences/delete_attachment.php',
    'occurrence_delete' => 'occurrences/delete.php',
    'vacations' => 'vacations/index.php',
    'vacation_form' => 'vacations/form.php',
    'vacation_delete' => 'vacations/delete.php',
    'epi_items' => 'epi/items.php',
    'epi_item_delete' => 'epi/delete_item.php',
    'epi_deliveries' => 'epi/deliveries.php',
    'epi_delivery_form' => 'epi/delivery_form.php',
    'epi_delivery_print' => 'epi/print.php',
    'epi_delivery_delete' => 'epi/delete_delivery.php',
    'ficha_reports' => 'epi/reports.php',
    'equipment_losses' => 'epi/losses.php',
    'equipment_checklists' => 'epi/checklists.php',
    'equipment_checklist' => 'epi/checklist.php',
    'equipment_checklist_print' => 'epi/checklist_print.php',
    'equipment_replacement_options' => 'epi/replacement_options.php',
    'warning_templates' => 'warnings/templates.php',
    'warning_template_form' => 'warnings/template_form.php',
    'warning_template_delete' => 'warnings/delete_template.php',
    'warnings' => 'warnings/index.php',
    'warning_form' => 'warnings/form.php',
    'warning_print' => 'warnings/print.php',
    'warning_delete' => 'warnings/delete.php',
    'reports' => 'reports/index.php',
    'users' => 'users/index.php',
    'user_form' => 'users/form.php',
    'user_delete' => 'users/delete.php',
    'calendar' => 'calendar/index.php',
    'calendar_form' => 'calendar/form.php',
    'calendar_delete' => 'calendar/delete.php',
    'absence_types' => 'absence_types/index.php',
    'absence_type_form' => 'absence_types/form.php',
    'absence_type_delete' => 'absence_types/delete.php',
    'setting_form' => 'settings/form.php',
    'epi_item_form' => 'epi/item_form.php',
];

if (!isset($routes[$page])) {
    http_response_code(404);
    render('errors/404.php');
    exit;
}

try {
    require APP_PATH . '/pages/' . $routes[$page];
} catch (Throwable $error) {
    if (is_duplicate_database_error($error)) {
        set_flash(duplicate_item_message());
        redirect_to(back_url());
    }

    if (is_constraint_database_error($error)) {
        set_flash(linked_item_message());
        redirect_to(back_url());
    }

    throw $error;
}
