<?php

function time_partial_days_schema_sql(): string
{
    return "CREATE TABLE IF NOT EXISTS time_partial_day_confirmations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        work_date DATE NOT NULL,
        punches TEXT NOT NULL,
        reason TEXT NOT NULL,
        confirmed_by INT NULL,
        confirmed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY time_partial_day_lookup (employee_id, work_date, id),
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
        FOREIGN KEY (confirmed_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
}

function time_partial_day_punches(array $entries): string
{
    return json_encode(array_map(static fn(array $entry): array => [
        (int)$entry['id'], $entry['entry_date'], $entry['entry_time'], $entry['direction'],
    ], $entries), JSON_THROW_ON_ERROR);
}

function time_bank_result_label(array $day): string
{
    $minutes = $day['balance'] ?? $day['provisional_balance'] ?? null;
    return ($minutes > 0 ? '+' : '') . minutes_to_time($minutes);
}
