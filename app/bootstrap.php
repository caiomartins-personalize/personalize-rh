<?php

declare(strict_types=1);

session_start();
date_default_timezone_set('America/Sao_Paulo');

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);
define('UPLOAD_PATH', ROOT_PATH . '/storage/uploads');
require_once APP_PATH . '/payroll.php';
require_once APP_PATH . '/schedule_assignments.php';
require_once APP_PATH . '/equipment_checklists.php';
require_once APP_PATH . '/equipment_losses.php';
require_once APP_PATH . '/time_partial_days.php';

$configFile = ROOT_PATH . '/config.php';
if (!file_exists($configFile)) {
    $configFile = ROOT_PATH . '/config.example.php';
}

$config = require $configFile;
$versionFile = APP_PATH . '/version.php';
$appVersion = file_exists($versionFile) ? require $versionFile : ['version' => '0.0.0', 'release_date' => '', 'name' => ''];

function config(string $key, mixed $default = null): mixed
{
    global $config;
    $value = $config;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function app_version(?string $key = null): string|array
{
    global $appVersion;
    if ($key === null) {
        return $appVersion;
    }
    return (string)($appVersion[$key] ?? '');
}

function db(): PDO
{
    static $pdo = null;
    static $migrated = false;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $db = config('db');
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['name'], $db['charset']);
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if (!$migrated) {
        ensure_runtime_schema($pdo);
        $migrated = true;
    }
    return $pdo;
}

function schema_table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $stmt->execute([$table]);
    return (int)$stmt->fetchColumn() > 0;
}

function schema_column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function ensure_runtime_schema(PDO $pdo): void
{
    $changes = [
        ['work_schedules', 'schedule_type', "ALTER TABLE work_schedules ADD schedule_type VARCHAR(24) NOT NULL DEFAULT 'semanal' AFTER name"],
        ['work_schedules', 'shift_code', 'ALTER TABLE work_schedules ADD shift_code VARCHAR(24) NULL AFTER schedule_type'],
        ['work_schedules', 'shift_start_time', 'ALTER TABLE work_schedules ADD shift_start_time TIME NULL AFTER shift_code'],
        ['work_schedules', 'shift_break_start', 'ALTER TABLE work_schedules ADD shift_break_start TIME NULL AFTER shift_start_time'],
        ['work_schedules', 'shift_break_end', 'ALTER TABLE work_schedules ADD shift_break_end TIME NULL AFTER shift_break_start'],
        ['work_schedules', 'shift_end_time', 'ALTER TABLE work_schedules ADD shift_end_time TIME NULL AFTER shift_break_end'],
        ['employees', 'schedule_start_date', 'ALTER TABLE employees ADD schedule_start_date DATE NULL AFTER schedule_id'],
        ['departments', 'description', 'ALTER TABLE departments ADD description TEXT NULL AFTER name'],
        ['jobs', 'description', 'ALTER TABLE jobs ADD description TEXT NULL AFTER name'],
        ['absence_types', 'description', 'ALTER TABLE absence_types ADD description TEXT NULL AFTER active'],
        ['payroll_items', 'description', 'ALTER TABLE payroll_items ADD description TEXT NULL AFTER default_value'],
        ['epi_deliveries', 'generated_warning_id', 'ALTER TABLE epi_deliveries ADD generated_warning_id INT NULL AFTER notes'],
        ['epi_deliveries', 'generated_discount_occurrence_id', 'ALTER TABLE epi_deliveries ADD generated_discount_occurrence_id INT NULL AFTER generated_warning_id'],
        ['time_bank_closings', 'status', "ALTER TABLE time_bank_closings ADD status VARCHAR(16) NOT NULL DEFAULT 'fechado' AFTER final_balance_minutes"],
        ['time_bank_closings', 'reopened_by', 'ALTER TABLE time_bank_closings ADD reopened_by INT NULL AFTER closed_at'],
        ['time_bank_closings', 'reopened_at', 'ALTER TABLE time_bank_closings ADD reopened_at TIMESTAMP NULL DEFAULT NULL AFTER reopened_by'],
        ['time_bank_closings', 'reopen_reason', 'ALTER TABLE time_bank_closings ADD reopen_reason TEXT NULL AFTER reopened_at'],
        ['time_bank_closings', 'day_rules_version', 'ALTER TABLE time_bank_closings ADD day_rules_version TINYINT UNSIGNED NOT NULL DEFAULT 0'],
    ];

    foreach ($changes as [$table, $column, $sql]) {
        if (schema_table_exists($pdo, $table) && !schema_column_exists($pdo, $table, $column)) {
            $pdo->exec($sql);
        }
    }

    if (schema_table_exists($pdo, 'payslips')) {
        payroll_schema($pdo);
    }
    if (!schema_table_exists($pdo, 'employee_schedule_assignments')) {
        $pdo->exec(employee_schedule_schema_sql());
    }
    if (schema_table_exists($pdo, 'epi_delivery_lines') && schema_table_exists($pdo, 'users')) {
        equipment_checklist_schema($pdo);
    }
    if (!schema_table_exists($pdo, 'time_partial_day_confirmations')) {
        $pdo->exec(time_partial_days_schema_sql());
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS time_bank_closing_events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        closing_id INT NULL,
        employee_id INT NOT NULL,
        competence CHAR(7) NOT NULL,
        action ENUM('fechado','reaberto') NOT NULL,
        reason TEXT NULL,
        previous_balance_minutes INT NOT NULL DEFAULT 0,
        period_balance_minutes INT NOT NULL DEFAULT 0,
        adjustment_minutes INT NOT NULL DEFAULT 0,
        final_balance_minutes INT NOT NULL DEFAULT 0,
        performed_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY time_bank_closing_event_lookup (employee_id, competence, created_at),
        FOREIGN KEY (closing_id) REFERENCES time_bank_closings(id) ON DELETE SET NULL,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
        FOREIGN KEY (performed_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function display_text(?string $value): string
{
    $text = trim(str_replace('_', ' ', (string)$value));
    if ($text === '') {
        return '';
    }
    return strtoupper(substr($text, 0, 1)) . substr($text, 1);
}

function epi_delivery_type_label(?string $value): string
{
    $labels = [
        'inicial' => 'Primeira Entrega',
        'troca' => 'Periódico ou Troca',
        'admissao' => 'Admissão',
        'periodico_troca' => 'Periódico ou Troca',
        'mudanca_funcao' => 'Mudança de Função',
        'primeira_entrega' => 'Primeira Entrega',
        'perda' => 'Perda',
        'reforco_seguranca' => 'Reforço de Segurança',
        'atualizacao_normas' => 'Atualização de Normas',
    ];
    return $labels[$value] ?? display_text($value);
}

function ficha_type_label(?string $value): string
{
    $labels = [
        'epi' => 'EPI',
        'epc' => 'EPC',
        'equipamento_individual' => 'Equipamento Individual',
    ];
    return $labels[$value] ?? 'EPI';
}

function ficha_type_short_label(?string $value): string
{
    $labels = [
        'epi' => 'EPI',
        'epc' => 'EPC',
        'equipamento_individual' => 'Equip. Individuais',
    ];
    return $labels[$value] ?? 'EPI';
}

function epi_return_reason_label(?string $value): string
{
    $labels = [
        'desgaste_natural' => 'Desgaste Natural',
        'perda' => 'Perda',
        'mal_uso' => 'Mal Uso',
        'validade' => 'Validade',
    ];
    return $labels[$value] ?? display_text($value);
}

function epi_exchange_reason_label(?string $value): string
{
    $labels = [
        'validade' => 'Validade do Item',
        'solicitacao_funcionario' => 'Solicitação do Funcionário',
        'analise_responsavel' => 'Análise pelo Responsável',
    ];
    return $labels[$value] ?? display_text($value);
}

function occurrence_type_label(?string $value): string
{
    $labels = [
        'ferias' => 'Férias',
        'atestado' => 'Atestado',
        'afastamento' => 'Afastamento',
        'falta' => 'Falta',
        'advertencia' => 'Advertência',
        'desconto' => 'Desconto',
        'treinamento' => 'Treinamento',
        'exame_medico_aso' => 'Exame Médico (ASO)',
    ];
    return $labels[$value] ?? display_text($value);
}

function url(string $page, array $params = []): string
{
    $params = array_merge(['page' => $page], $params);
    return rtrim(config('base_path', ''), '/') . '/index.php?' . http_build_query($params);
}

function redirect(string $page, array $params = []): never
{
    header('Location: ' . url($page, $params));
    exit;
}

function redirect_to(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function back_url(string $fallbackPage = 'dashboard'): string
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer !== '') {
        return $referer;
    }
    return url($fallbackPage);
}

function set_flash(string $message, string $type = 'danger'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function consume_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function set_action_prompt(array $prompt): void
{
    $_SESSION['action_prompt'] = $prompt;
}

function consume_action_prompt(): ?array
{
    $prompt = $_SESSION['action_prompt'] ?? null;
    unset($_SESSION['action_prompt']);
    return is_array($prompt) ? $prompt : null;
}

function is_duplicate_database_error(Throwable $error): bool
{
    if ($error instanceof PDOException) {
        $driverCode = (int)($error->errorInfo[1] ?? 0);
        if ($driverCode === 1062 || str_contains($error->getMessage(), 'Duplicate entry')) {
            return true;
        }
    }

    return $error->getPrevious() ? is_duplicate_database_error($error->getPrevious()) : false;
}

function is_constraint_database_error(Throwable $error): bool
{
    if ($error instanceof PDOException) {
        $sqlState = (string)($error->errorInfo[0] ?? $error->getCode());
        return $sqlState === '23000';
    }

    return $error->getPrevious() ? is_constraint_database_error($error->getPrevious()) : false;
}

function duplicate_item_message(): string
{
    return 'Já existe um cadastro com essas informações. Verifique os dados e tente novamente.';
}

function linked_item_message(): string
{
    return 'Não foi possível concluir porque este registro está vinculado a outras informações do sistema.';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            http_response_code(419);
            exit('Sessão expirada. Volte e tente novamente.');
        }
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        redirect('login');
    }
}

function can_manage(): bool
{
    return in_array(current_user()['role'] ?? '', ['diretor', 'gerente', 'tecnico_administrativo'], true);
}

function require_manage(): void
{
    if (!can_manage()) {
        http_response_code(403);
        render('errors/403.php');
        exit;
    }
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $viewFile = APP_PATH . '/views/' . $view;
    require APP_PATH . '/views/layout.php';
}

function partial(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP_PATH . '/views/' . $view;
}

function money_br(float|string|null $value): string
{
    return 'R$ ' . number_format((float)$value, 2, ',', '.');
}

function date_br(?string $date): string
{
    if (!$date) {
        return '-';
    }
    return date('d/m/Y', strtotime($date));
}

function month_br(string $competence): string
{
    [$year, $month] = explode('-', $competence);
    return $month . '/' . $year;
}

function selected(mixed $a, mixed $b): string
{
    return (string)$a === (string)$b ? 'selected' : '';
}

function setting(string $key, ?string $default = null): ?string
{
    try {
        $stmt = db()->prepare('SELECT setting_value FROM app_settings WHERE setting_key = ?');
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        return $value !== false ? (string)$value : $default;
    } catch (Throwable) {
        return $default;
    }
}

function save_setting(string $key, ?string $value): void
{
    $stmt = db()->prepare('INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $stmt->execute([$key, $value]);
}

function setting_color(string $key, string $default): string
{
    $value = setting($key, $default) ?? $default;
    return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $default;
}

function darker_hex(string $hex, int $percent = 18): string
{
    $hex = ltrim($hex, '#');
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return '#003c7d';
    }
    $factor = max(0, min(100, 100 - $percent)) / 100;
    $parts = str_split($hex, 2);
    $rgb = array_map(fn($part) => max(0, min(255, (int)round(hexdec($part) * $factor))), $parts);
    return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
}

function asset_url(?string $path): ?string
{
    if (!$path) {
        return null;
    }
    return rtrim(config('base_path', ''), '/') . '/' . ltrim($path, '/');
}

function minutes_to_time(?int $minutes): string
{
    if ($minutes === null) {
        return '-';
    }
    $sign = $minutes < 0 ? '-' : '';
    $minutes = abs($minutes);
    return $sign . str_pad((string)intdiv($minutes, 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string)($minutes % 60), 2, '0', STR_PAD_LEFT);
}

function parse_time_amount(string $value, string $kind = 'credit'): int
{
    $value = trim(str_replace(',', '.', $value));
    if (str_contains($value, ':')) {
        [$hours, $minutes] = array_pad(explode(':', $value, 2), 2, 0);
        $total = ((int)$hours * 60) + (int)$minutes;
    } else {
        $total = (int)round(((float)$value) * 60);
    }
    return $kind === 'debit' ? -abs($total) : abs($total);
}

function is_time_bank_manager(): bool
{
    return in_array(current_user()['role'] ?? '', ['diretor', 'gerente'], true);
}

function time_bank_competence_bounds(string $competence): array
{
    $base = DateTimeImmutable::createFromFormat('!Y-m-d', $competence . '-01');
    if (!$base || $base->format('Y-m') !== $competence) {
        $base = new DateTimeImmutable(date('Y-m-01'));
    }

    return [$base->format('Y-m'), $base->format('Y-m-01'), $base->format('Y-m-t')];
}

function time_bank_previous_competence(string $competence): string
{
    [, $start] = time_bank_competence_bounds($competence);
    return (new DateTimeImmutable($start))->modify('-1 month')->format('Y-m');
}

function time_bank_closing(int $employeeId, string $competence): ?array
{
    $stmt = db()->prepare('SELECT * FROM time_bank_closings WHERE employee_id = ? AND competence = ? LIMIT 1');
    $stmt->execute([$employeeId, $competence]);
    return $stmt->fetch() ?: null;
}

function time_bank_is_closed(int $employeeId, string $competence): bool
{
    $closing = time_bank_closing($employeeId, $competence);
    return $closing && ($closing['status'] ?? 'fechado') === 'fechado';
}

function time_bank_date_is_closed(int $employeeId, string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    return time_bank_is_closed($employeeId, substr($date, 0, 7));
}

function time_bank_closed_competence_in_range(int $employeeId, string $startDate, ?string $endDate = null): ?string
{
    $endDate = $endDate ?: $startDate;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
        return null;
    }

    $cursor = new DateTimeImmutable(substr($startDate, 0, 7) . '-01');
    $last = new DateTimeImmutable(substr($endDate, 0, 7) . '-01');
    while ($cursor <= $last) {
        $competence = $cursor->format('Y-m');
        if (time_bank_is_closed($employeeId, $competence)) {
            return $competence;
        }
        $cursor = $cursor->modify('+1 month');
    }

    return null;
}

function time_bank_any_employee_closed(string $competence): bool
{
    $stmt = db()->prepare("SELECT id FROM time_bank_closings WHERE competence = ? AND status = 'fechado' LIMIT 1");
    $stmt->execute([$competence]);
    return (bool)$stmt->fetchColumn();
}

function occurrence_affects_time_bank(?string $type, ?string $status): bool
{
    return in_array($type, ['ferias', 'atestado', 'afastamento', 'falta'], true)
        && in_array($status, ['aprovado', 'concluido'], true);
}

function time_bank_closing_prerequisite(int $employeeId, string $competence): array
{
    $previousCompetence = time_bank_previous_competence($competence);
    $previous = time_bank_closing($employeeId, $previousCompetence);
    if ($previous && ($previous['status'] ?? 'fechado') === 'fechado') {
        return [
            'previous_balance' => (int)$previous['final_balance_minutes'],
            'message' => null,
            'is_baseline' => false,
        ];
    }

    $stmt = db()->prepare("SELECT competence FROM time_bank_closings WHERE employee_id = ? AND competence < ? AND status = 'fechado' ORDER BY competence DESC LIMIT 1");
    $stmt->execute([$employeeId, $competence]);
    $lastClosed = $stmt->fetchColumn();
    if ($lastClosed) {
        return [
            'previous_balance' => 0,
            'message' => 'Feche primeiro a competÃªncia ' . month_br($previousCompetence) . ' para manter a sequÃªncia do saldo acumulado.',
            'is_baseline' => false,
        ];
    }

    return [
        'previous_balance' => 0,
        'message' => null,
        'is_baseline' => true,
    ];
}

function time_bank_closing_issues(array $result): array
{
    $issues = [];
    foreach ($result['days'] ?? [] as $day) {
        if (($day['status'] ?? '') !== 'pendente') {
            continue;
        }
        $issues[] = [
            'date' => $day['date'],
            'message' => $day['issue'] ?? 'Batidas pendentes para conferÃªncia.',
        ];
    }
    return $issues;
}

function calculate_expected_minutes(?string $start, ?string $breakStart, ?string $breakEnd, ?string $end, bool $hasBreak = true): int
{
    if (!$start || !$end) {
        return 0;
    }

    $toMinutes = static function (string $time): int {
        [$hours, $minutes] = array_pad(array_map('intval', explode(':', substr($time, 0, 5))), 2, 0);
        return ($hours * 60) + $minutes;
    };

    $startMinutes = $toMinutes($start);
    $endMinutes = $toMinutes($end);
    if ($endMinutes <= $startMinutes) {
        $endMinutes += 1440;
    }

    $break = 0;
    if ($hasBreak && $breakStart && $breakEnd) {
        $breakStartMinutes = $toMinutes($breakStart);
        $breakEndMinutes = $toMinutes($breakEnd);
        if ($breakStartMinutes < $startMinutes) {
            $breakStartMinutes += 1440;
        }
        if ($breakEndMinutes < $startMinutes) {
            $breakEndMinutes += 1440;
        }
        if ($breakEndMinutes <= $breakStartMinutes) {
            $breakEndMinutes += 1440;
        }
        if ($breakStartMinutes >= $startMinutes && $breakEndMinutes <= $endMinutes) {
            $break = $breakEndMinutes - $breakStartMinutes;
        }
    }

    return max(0, $endMinutes - $startMinutes - $break);
}

function is_twelve_by_thirty_six_schedule(array $schedule): bool
{
    return ($schedule['schedule_type'] ?? 'semanal') === 'doze_por_trinta_e_seis';
}

function is_twelve_by_thirty_six_workday(?string $cycleStartDate, string $date): bool
{
    if (!$cycleStartDate || $date < $cycleStartDate) {
        return false;
    }

    $start = new DateTimeImmutable($cycleStartDate);
    $current = new DateTimeImmutable($date);
    $days = (int)$start->diff($current)->format('%a');
    return $days % 2 === 0;
}

function scheduled_shift_window(string $date, array $schedule): ?array
{
    if (!is_twelve_by_thirty_six_schedule($schedule) || empty($schedule['shift_start_time']) || empty($schedule['shift_end_time'])) {
        return null;
    }

    $start = new DateTimeImmutable($date . ' ' . $schedule['shift_start_time']);
    $end = new DateTimeImmutable($date . ' ' . $schedule['shift_end_time']);
    if ($end <= $start) {
        $end = $end->modify('+1 day');
    }

    $breakStart = null;
    $breakEnd = null;
    if (!empty($schedule['shift_break_start']) && !empty($schedule['shift_break_end'])) {
        $breakStart = new DateTimeImmutable($date . ' ' . $schedule['shift_break_start']);
        $breakEnd = new DateTimeImmutable($date . ' ' . $schedule['shift_break_end']);
        if ($breakStart < $start) {
            $breakStart = $breakStart->modify('+1 day');
        }
        if ($breakEnd < $start) {
            $breakEnd = $breakEnd->modify('+1 day');
        }
        if ($breakEnd <= $breakStart) {
            $breakEnd = $breakEnd->modify('+1 day');
        }
    }

    return [
        'start' => $start,
        'end' => $end,
        'break_start' => $breakStart,
        'break_end' => $breakEnd,
    ];
}

function time_bank_day_status(int $employeeId, string $date, bool $ignoreCalendar = false): ?string
{
    if (!$ignoreCalendar) {
        $stmt = db()->prepare('SELECT title, type FROM calendar_events WHERE event_date = ? LIMIT 1');
        $stmt->execute([$date]);
        $calendar = $stmt->fetch();
        if ($calendar) {
            return 'calendario: ' . str_replace('_', ' ', $calendar['type']);
        }
    }

    $stmt = db()->prepare('SELECT at.name FROM time_day_absences a JOIN absence_types at ON at.id = a.absence_type_id WHERE a.employee_id = ? AND a.absence_date = ? LIMIT 1');
    $stmt->execute([$employeeId, $date]);
    $absence = $stmt->fetchColumn();
    if ($absence) {
        return 'justificado: ' . $absence;
    }

    $stmt = db()->prepare("SELECT id FROM vacations
        WHERE employee_id = ? AND status IN ('aprovada','em_andamento','concluida')
        AND start_date <= ? AND end_date >= ? LIMIT 1");
    $stmt->execute([$employeeId, $date, $date]);
    if ($stmt->fetchColumn()) {
        return 'justificado: férias';
    }

    $stmt = db()->prepare("SELECT type FROM occurrences
        WHERE employee_id = ? AND status IN ('aprovado','concluido')
        AND start_date <= ? AND COALESCE(end_date, start_date) >= ?
        ORDER BY id DESC LIMIT 1");
    $stmt->execute([$employeeId, $date, $date]);
    $type = $stmt->fetchColumn();

    if (in_array($type, ['ferias', 'atestado', 'afastamento'], true)) {
        return 'justificado: ' . $type;
    }
    if ($type === 'falta') {
        return 'falta';
    }
    return null;
}

function point_entry_datetime(array $entry): ?DateTimeImmutable
{
    if (empty($entry['entry_date']) || empty($entry['entry_time'])) {
        return null;
    }

    try {
        return new DateTimeImmutable($entry['entry_date'] . ' ' . $entry['entry_time']);
    } catch (Throwable) {
        return null;
    }
}

function point_work_intervals(array $entries): array
{
    usort($entries, static function (array $a, array $b): int {
        return (point_entry_datetime($a)?->getTimestamp() ?? 0) <=> (point_entry_datetime($b)?->getTimestamp() ?? 0);
    });

    $intervals = [];
    for ($index = 0; $index + 1 < count($entries); $index += 2) {
        $in = point_entry_datetime($entries[$index]);
        $out = point_entry_datetime($entries[$index + 1]);
        if ($in && $out && $out > $in) {
            $intervals[] = ['start' => $in, 'end' => $out];
        }
    }
    return $intervals;
}

function point_intervals_minutes(array $intervals): int
{
    $minutes = 0;
    foreach ($intervals as $interval) {
        $minutes += (int)(($interval['end']->getTimestamp() - $interval['start']->getTimestamp()) / 60);
    }
    return $minutes;
}

function interval_overlap_minutes(DateTimeImmutable $start, DateTimeImmutable $end, DateTimeImmutable $rangeStart, DateTimeImmutable $rangeEnd): int
{
    $from = max($start->getTimestamp(), $rangeStart->getTimestamp());
    $to = min($end->getTimestamp(), $rangeEnd->getTimestamp());
    return $to > $from ? (int)(($to - $from) / 60) : 0;
}

function twelve_by_thirty_six_night_minutes(array $intervals, array $shiftWindow): array
{
    $nightStart = new DateTimeImmutable($shiftWindow['start']->format('Y-m-d') . ' 22:00:00');
    $nightEnd = $nightStart->modify('+1 day')->setTime(7, 0);
    $actualMinutes = 0;
    foreach ($intervals as $interval) {
        $actualMinutes += interval_overlap_minutes($interval['start'], $interval['end'], $nightStart, $nightEnd);
    }

    return [
        'night_minutes' => $actualMinutes,
        // Art. 73, §1º e entendimento do TST: 52min30s também na prorrogação após as 05:00.
        'night_reduced_minutes' => (int)round($actualMinutes * 8 / 7),
    ];
}

function expiring_equipment_sql(): string
{
    return "FROM epi_delivery_lines l
        JOIN epi_deliveries d ON d.id = l.delivery_id
        JOIN employees e ON e.id = d.employee_id
        WHERE d.sheet_type = ? AND e.status = 'ativo' AND l.expires_at IS NOT NULL
          AND l.expires_at <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
          AND (l.epi_item_id IS NULL OR NOT EXISTS (
            SELECT 1 FROM epi_delivery_lines l2 JOIN epi_deliveries d2 ON d2.id = l2.delivery_id
            WHERE d2.employee_id = d.employee_id AND d2.sheet_type = d.sheet_type
              AND l2.epi_item_id = l.epi_item_id
              AND (d2.delivery_date > d.delivery_date
                OR (d2.delivery_date = d.delivery_date AND d2.id > d.id)
                OR (d2.delivery_date = d.delivery_date AND d2.id = d.id AND l2.id > l.id))
          ))";
}

function calculate_time_bank(int $employeeId, string $start, string $end): array
{
    $stmt = db()->prepare('SELECT * FROM employees WHERE id = ?');
    $stmt->execute([$employeeId]);
    $employee = $stmt->fetch();
    if (!$employee) {
        return ['days' => [], 'period_balance' => 0, 'period_night_minutes' => 0, 'period_night_reduced_minutes' => 0, 'adjustments' => [], 'adjustment_total' => 0, 'final_balance' => 0, 'pending' => 0];
    }

    $history = employee_schedule_history(db(), $employee);

    $entryStart = (new DateTimeImmutable($start))->modify('-1 day')->format('Y-m-d');
    $entryEnd = (new DateTimeImmutable($end))->modify('+1 day')->format('Y-m-d');
    $stmt = db()->prepare('SELECT * FROM point_entries WHERE employee_id = ? AND entry_date BETWEEN ? AND ? ORDER BY entry_date, entry_time, id');
    $stmt->execute([$employeeId, $entryStart, $entryEnd]);
    $entriesByDate = [];
    foreach ($stmt->fetchAll() as $entry) {
        $entriesByDate[$entry['entry_date']][] = $entry;
    }

    $period = new DatePeriod(new DateTime($start), new DateInterval('P1D'), (new DateTime($end))->modify('+1 day'));
    $stmt = db()->prepare("SELECT competence, day_rules_version FROM time_bank_closings
        WHERE employee_id = ? AND status = 'fechado' AND competence BETWEEN ? AND ?");
    $stmt->execute([$employeeId, substr($start, 0, 7), substr($end, 0, 7)]);
    $closedMonths = array_column($stmt->fetchAll(), 'day_rules_version', 'competence');
    $stmt = db()->prepare('SELECT c.work_date, c.punches, c.reason, c.confirmed_at, u.name AS author
        FROM time_partial_day_confirmations c LEFT JOIN users u ON u.id = c.confirmed_by
        WHERE c.employee_id = ? AND c.work_date BETWEEN ? AND ? ORDER BY c.id');
    $stmt->execute([$employeeId, $start, $end]);
    $confirmations = array_column($stmt->fetchAll(), null, 'work_date');
    $days = [];
    $periodBalance = 0;
    $periodNightMinutes = 0;
    $periodNightReducedMinutes = 0;
    $pending = 0;
    $consumedEntryIds = [];

    $previousAssignment = employee_schedule_on($history, $entryStart);
    if (is_twelve_by_thirty_six_schedule($previousAssignment['schedule'])) {
        if (is_twelve_by_thirty_six_workday($previousAssignment['cycle_start'], $entryStart)) {
            $previousWindow = scheduled_shift_window($entryStart, $previousAssignment['schedule']);
            if ($previousWindow) {
                $entryLimit = schedule_shift_entry_end($history, $previousAssignment, $previousWindow);
                foreach ($entriesByDate[$start] ?? [] as $entry) {
                    $entryTime = point_entry_datetime($entry);
                    if ($entryTime && $entryTime >= $previousWindow['start'] && $entryTime <= $entryLimit) {
                        $consumedEntryIds[(int)$entry['id']] = true;
                    }
                }
            }
        }
    }

    foreach ($period as $dateObj) {
        $date = $dateObj->format('Y-m-d');
        $assignment = employee_schedule_on($history, $date);
        $schedule = $assignment['schedule'];
        $isTwelveByThirtySix = is_twelve_by_thirty_six_schedule($schedule);
        $weekday = (int)$dateObj->format('w');
        $rule = $schedule['days'][$weekday] ?? null;
        $shiftWindow = null;
        $isScheduledDay = false;
        if ($isTwelveByThirtySix) {
            $isScheduledDay = is_twelve_by_thirty_six_workday($assignment['cycle_start'], $date);
            $shiftWindow = $isScheduledDay ? scheduled_shift_window($date, $schedule) : null;
            $expected = $isScheduledDay ? calculate_expected_minutes($schedule['shift_start_time'] ?? null, $schedule['shift_break_start'] ?? null, $schedule['shift_break_end'] ?? null, $schedule['shift_end_time'] ?? null, true) : 0;
            $expectedPunches = $isScheduledDay ? 4 : 0;
            $entries = [];
            if ($shiftWindow) {
                $entryLimit = schedule_shift_entry_end($history, $assignment, $shiftWindow);
                $candidateDates = array_unique([$date, $shiftWindow['end']->format('Y-m-d')]);
                foreach ($candidateDates as $candidateDate) {
                    foreach ($entriesByDate[$candidateDate] ?? [] as $entry) {
                        $entryTime = point_entry_datetime($entry);
                        if (!$entryTime || isset($consumedEntryIds[(int)$entry['id']])) {
                            continue;
                        }
                        if ($entryTime >= $shiftWindow['start']->modify('-4 hours') && $entryTime <= $entryLimit) {
                            $entries[] = $entry;
                            $consumedEntryIds[(int)$entry['id']] = true;
                        }
                    }
                }
            } else {
                $entries = array_values(array_filter($entriesByDate[$date] ?? [], static fn(array $entry): bool => !isset($consumedEntryIds[(int)$entry['id']])));
            }
        } else {
            $isScheduledDay = $rule && (int)$rule['is_workday'] === 1;
            $expected = $isScheduledDay ? (int)$rule['expected_minutes'] : 0;
            $expectedPunches = $expected > 0 ? (((int)($rule['has_break'] ?? 1) === 1) ? 4 : 2) : 0;
            $entries = array_values(array_filter($entriesByDate[$date] ?? [], static fn(array $entry): bool => !isset($consumedEntryIds[(int)$entry['id']])));
            foreach ($entries as $entry) {
                $consumedEntryIds[(int)$entry['id']] = true;
            }
        }

        usort($entries, static function (array $a, array $b): int {
            return (point_entry_datetime($a)?->getTimestamp() ?? 0) <=> (point_entry_datetime($b)?->getTimestamp() ?? 0);
        });
        $times = array_values(array_filter(array_map(static fn(array $row): ?string => $row['entry_time'] ?? null, $entries)));
        $intervals = point_work_intervals($entries);
        $worked = point_intervals_minutes($intervals);

        $status = 'ok';
        $balance = 0;
        $issue = null;
        $provisional = null;
        $month = substr($date, 0, 7);
        $legacyRules = isset($closedMonths[$month]) && (int)$closedMonths[$month] === 0;
        $dayStatus = time_bank_day_status($employeeId, $date, $isTwelveByThirtySix);
        $calendarDay = $dayStatus !== null && str_starts_with($dayStatus, 'calendario: ');
        if ($calendarDay && !$legacyRules && $entries) {
            $personalStatus = time_bank_day_status($employeeId, $date, true);
            if ($personalStatus !== null && str_starts_with($personalStatus, 'justificado:')) {
                $dayStatus = $personalStatus;
                $calendarDay = false;
            }
        }
        $canConfirmPartial = !$legacyRules && $dayStatus === null && $expected > 0 && $expectedPunches === 4;
        $hasUnpaired = count($entries) !== 2 * count($intervals);
        $confirmation = $confirmations[$date] ?? null;
        $partialConfirmed = $canConfirmPartial && count($entries) === 2 && !$hasUnpaired && $confirmation
            && $confirmation['punches'] === time_partial_day_punches($entries);
        $nightData = ['night_minutes' => 0, 'night_reduced_minutes' => 0];
        if ($isTwelveByThirtySix && ($schedule['shift_code'] ?? '') === 'noturno' && $shiftWindow) {
            $nightData = twelve_by_thirty_six_night_minutes($intervals, $shiftWindow);
            $periodNightMinutes += $nightData['night_minutes'];
            $periodNightReducedMinutes += $nightData['night_reduced_minutes'];
        }

        if ($calendarDay || ($dayStatus !== null && str_starts_with($dayStatus, 'justificado:'))) {
            $expected = 0;
            $status = $calendarDay ? 'justificado: ' . substr($dayStatus, strlen('calendario: ')) : $dayStatus;
            if (!$legacyRules && $entries) {
                if ($calendarDay && $hasUnpaired) {
                    $status = 'pendente';
                    $balance = null;
                    $provisional = $intervals ? $worked : null;
                    $issue = 'Batidas sem par no dia de calendário. Confira antes de fechar.';
                } elseif ($calendarDay) {
                    $balance = $worked;
                } else {
                    $issue = 'Há horas registradas neste dia justificado, sem crédito automático. Confira no RH.';
                }
            }
        } elseif ($isTwelveByThirtySix && !$isScheduledDay) {
            $status = $entries ? 'registro fora da escala' : 'folga 12x36';
            if (!$legacyRules && $entries) {
                $issue = 'Há horas registradas na folga 12x36, sem crédito automático. Confira no RH.';
            }
        } elseif ($dayStatus === 'falta') {
            $balance = $worked - $expected;
            $status = 'falta';
        } elseif (!$legacyRules && !$isScheduledDay && $entries) {
            if ($hasUnpaired) {
                $status = 'pendente';
                $balance = null;
                $provisional = $intervals ? $worked : null;
                $issue = 'Batidas sem par na folga semanal. Confira antes de fechar.';
            } else {
                $balance = $worked;
                $status = 'trabalho em folga';
            }
        } elseif (!$entries && $expected > 0) {
            $status = 'pendente';
            $balance = null;
            $issue = 'Nenhuma batida foi registrada para este dia de trabalho.';
        } else {
            $missingPunches = max(0, $expectedPunches - count($times));
            if (!$partialConfirmed && $expected > 0
                && ($missingPunches > 0 || ($legacyRules ? count($times) % 2 !== 0 : $hasUnpaired))) {
                $status = 'pendente';
                $balance = null;
                $provisional = !$legacyRules && $intervals ? $worked - $expected : null;
                $issue = $missingPunches > 0
                    ? sprintf('Foram registradas %d de %d batidas previstas.', count($times), $expectedPunches)
                    : 'Há batidas sem par válido. Confira os horários.';
            } else {
                $balance = $worked - $expected;
                if ($partialConfirmed) {
                    $status = 'jornada parcial confirmada';
                    if (can_manage()) {
                        $issue = ($confirmation['author'] ? $confirmation['author'] . ': ' : '') . $confirmation['reason'];
                    }
                } elseif ($balance < 0 && abs($balance) <= (int)($schedule['late_tolerance_minutes'] ?? 5)) {
                    $balance = 0;
                } elseif ($balance > 0 && $balance <= (int)($schedule['extra_tolerance_minutes'] ?? 10)) {
                    $balance = 0;
                }
            }
        }
        $periodBalance += $balance ?? 0;
        $pending += (int)($status === 'pendente');

        $days[] = [
            'date' => $date,
            'entries' => $entries,
            'expected' => $expected,
            'expected_punches' => $expectedPunches,
            'worked' => $worked,
            'balance' => $balance,
            'provisional_balance' => $provisional,
            'closed' => isset($closedMonths[$month]),
            'can_confirm_partial' => $canConfirmPartial,
            'partial_confirmed' => (bool)$partialConfirmed,
            'status' => $status,
            'issue' => $issue,
            'night_minutes' => $nightData['night_minutes'],
            'night_reduced_minutes' => $nightData['night_reduced_minutes'],
            'schedule_type' => $schedule['schedule_type'] ?? 'semanal',
            'shift_code' => $schedule['shift_code'] ?? null,
        ];
    }

    $stmt = db()->prepare('SELECT * FROM time_bank_adjustments WHERE employee_id = ? AND adjustment_date BETWEEN ? AND ? ORDER BY adjustment_date, id');
    $stmt->execute([$employeeId, $start, $end]);
    $adjustments = $stmt->fetchAll();
    $adjustmentTotal = array_sum(array_map(fn($row) => (int)$row['minutes'], $adjustments));

    return [
        'employee' => $employee,
        'days' => $days,
        'period_balance' => $periodBalance,
        'period_night_minutes' => $periodNightMinutes,
        'period_night_reduced_minutes' => $periodNightReducedMinutes,
        'adjustments' => $adjustments,
        'adjustment_total' => $adjustmentTotal,
        'final_balance' => $periodBalance + $adjustmentTotal,
        'pending' => $pending,
    ];
}
