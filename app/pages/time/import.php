<?php

require_manage();
verify_csrf();

$message = null;

function normalize_cell(?string $value): string
{
    return trim((string)$value);
}

function parse_point_rows(string $path): array
{
    $sample = file_get_contents($path, false, null, 0, 4096) ?: '';
    $delimiterCounts = [
        ';' => substr_count($sample, ';'),
        ',' => substr_count($sample, ','),
        "\t" => substr_count($sample, "\t"),
    ];
    arsort($delimiterCounts);
    $delimiter = array_key_first($delimiterCounts) ?: ';';

    $handle = fopen($path, 'r');
    if (!$handle) {
        return [];
    }

    $rows = [];
    while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
        $rows[] = array_map('normalize_cell', $row);
    }
    fclose($handle);
    return $rows;
}

function export_month_from_rows(array $rows): ?string
{
    foreach ($rows as $row) {
        $line = implode(' ', $row);
        if (preg_match('/(\d{4})-(\d{2})-\d{2}\s*~/', $line, $m)) {
            return "$m[1]-$m[2]";
        }
    }
    return null;
}

function looks_like_day_header(array $row): bool
{
    $numbers = 0;
    for ($i = 0; $i < min(31, count($row)); $i++) {
        if ((string)($i + 1) === trim($row[$i] ?? '')) {
            $numbers++;
        }
    }
    return $numbers >= 1 && trim($row[0] ?? '') === '1';
}

function parse_clock_export(array $rows): array
{
    $month = export_month_from_rows($rows) ?: date('Y-m');
    $records = [];
    $dayColumns = [];
    $current = null;

    foreach ($rows as $row) {
        if (looks_like_day_header($row)) {
            $dayColumns = [];
            foreach ($row as $index => $value) {
                if (preg_match('/^\d{1,2}$/', $value)) {
                    $dayColumns[$index] = (int)$value;
                }
            }
            continue;
        }

        $joined = implode(' ', $row);
        if (preg_match('/ID\s*:\s*(\d+)/i', $joined, $idMatch)) {
            $name = '';
            foreach ($row as $index => $value) {
                if (stripos($value, 'Nome') !== false) {
                    $name = trim($row[$index + 2] ?? $row[$index + 1] ?? '');
                    break;
                }
            }
            if ($name === '' && preg_match('/Nome\s*:\s*(.*?)\s+Dept\./i', $joined, $nameMatch)) {
                $name = trim($nameMatch[1]);
            }
            $current = ['code' => $idMatch[1], 'name' => $name];
            continue;
        }

        if (!$current || !$dayColumns) {
            continue;
        }

        $rowHasTime = false;
        foreach ($dayColumns as $index => $day) {
            $cell = $row[$index] ?? '';
            if (!preg_match_all('/\b(\d{1,2}):(\d{2})\b/', $cell, $matches, PREG_SET_ORDER)) {
                continue;
            }
            $rowHasTime = true;
            $date = sprintf('%s-%02d', $month, $day);
            foreach ($matches as $position => $match) {
                $records[] = [
                    'code' => $current['code'],
                    'name' => $current['name'],
                    'date' => $date,
                    'time' => str_pad($match[1], 2, '0', STR_PAD_LEFT) . ':' . $match[2] . ':00',
                    'direction' => $position % 2 === 0 ? 'entrada' : 'saida',
                    'raw' => $cell,
                ];
            }
        }

        if ($rowHasTime) {
            $current = null;
        }
    }

    return $records;
}

function parse_generic_point_export(array $rows): array
{
    $records = [];
    foreach ($rows as $row) {
        $joined = implode(' ', $row);
        if (!preg_match('/(\d{2})[\/\-](\d{2})[\/\-](\d{4})|(\d{4})[\/\-](\d{2})[\/\-](\d{2})/', $joined, $dateMatch)) {
            continue;
        }
        $date = isset($dateMatch[4]) && $dateMatch[4] ? "$dateMatch[4]-$dateMatch[5]-$dateMatch[6]" : "$dateMatch[3]-$dateMatch[2]-$dateMatch[1]";
        if (!preg_match('/\b(\d{1,2}):(\d{2})(?::\d{2})?\b/', $joined, $timeMatch)) {
            continue;
        }
        $code = null;
        foreach ($row as $cell) {
            if (preg_match('/^\d+$/', trim($cell))) {
                $code = trim($cell);
                break;
            }
        }
        $records[] = [
            'code' => $code,
            'name' => substr($joined, 0, 180),
            'date' => $date,
            'time' => str_pad($timeMatch[1], 2, '0', STR_PAD_LEFT) . ':' . $timeMatch[2] . ':00',
            'direction' => preg_match('/\b(saida|saída|out)\b/i', $joined) ? 'saida' : 'entrada',
            'raw' => $joined,
        ];
    }
    return $records;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['csv']['tmp_name'])) {
    $rows = parse_point_rows($_FILES['csv']['tmp_name']);
    $records = parse_clock_export($rows);
    if (!$records) {
        $records = parse_generic_point_export($rows);
    }

    $import = db()->prepare('INSERT INTO point_imports (imported_by, original_file, rows_total, notes) VALUES (?, ?, ?, ?)');
    $import->execute([current_user()['id'], $_FILES['csv']['name'], count($rows), trim($_POST['notes'] ?? '')]);
    $importId = (int)db()->lastInsertId();

    $insert = db()->prepare('INSERT INTO point_entries (import_id, employee_id, employee_ref, employee_name, entry_date, entry_time, direction, raw_line) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $log = db()->prepare('INSERT INTO point_import_logs (import_id, employee_code, employee_name, employee_id, entry_date, entry_time, direction, status, reason, raw_line) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $imported = 0;
    $duplicates = 0;
    $discarded = 0;

    if (!$records) {
        $discarded++;
        $log->execute([$importId, null, 'Arquivo', null, null, null, null, 'descartado', 'Nenhum registro de ponto foi reconhecido no arquivo. Verifique se o arquivo exportado possui ID, nome, dias e horários.', '']);
    }

    foreach ($records as $record) {
        $employee = null;
        if ($record['code']) {
            $stmt = db()->prepare('SELECT id, full_name FROM employees WHERE employee_code = ? LIMIT 1');
            $stmt->execute([$record['code']]);
            $employee = $stmt->fetch() ?: null;
        }

        if (!$employee) {
            $discarded++;
            $log->execute([$importId, $record['code'], $record['name'], null, $record['date'], $record['time'], $record['direction'], 'descartado', 'Funcionário não cadastrado para este código do relógio', $record['raw']]);
            continue;
        }

        if (time_bank_date_is_closed((int)$employee['id'], $record['date'])) {
            $discarded++;
            $log->execute([$importId, $record['code'], $employee['full_name'], $employee['id'], $record['date'], $record['time'], $record['direction'], 'descartado', 'CompetÃªncia fechada para o funcionÃ¡rio; registro nÃ£o importado', $record['raw']]);
            continue;
        }

        $manualDay = db()->prepare("SELECT id FROM point_entries WHERE employee_id = ? AND entry_date = ? AND source IN ('manual','corrigido') LIMIT 1");
        $manualDay->execute([$employee['id'], $record['date']]);
        if ($manualDay->fetchColumn()) {
            $duplicates++;
            $log->execute([$importId, $record['code'], $employee['full_name'], $employee['id'], $record['date'], $record['time'], $record['direction'], 'duplicado', 'Dia possui lançamento manual/corrigido; importação preservada', $record['raw']]);
            continue;
        }

        $dup = db()->prepare('SELECT id FROM point_entries WHERE employee_ref = ? AND entry_date = ? AND entry_time = ? LIMIT 1');
        $dup->execute([$record['code'], $record['date'], $record['time']]);
        if ($dup->fetchColumn()) {
            $duplicates++;
            $log->execute([$importId, $record['code'], $employee['full_name'], $employee['id'], $record['date'], $record['time'], $record['direction'], 'duplicado', 'Registro já importado anteriormente', $record['raw']]);
            continue;
        }

        $insert->execute([
            $importId,
            $employee['id'],
            $record['code'],
            $employee['full_name'],
            $record['date'],
            $record['time'],
            $record['direction'],
            $record['raw'],
        ]);
        $log->execute([$importId, $record['code'], $employee['full_name'], $employee['id'], $record['date'], $record['time'], $record['direction'], 'importado', 'Importado com sucesso', $record['raw']]);
        $imported++;
    }

    db()->prepare('UPDATE point_imports SET rows_imported = ? WHERE id = ?')->execute([$imported, $importId]);
    $message = "Importação concluída: $imported importados, $duplicates duplicados ignorados e $discarded descartados.";
}

$imports = db()->query('SELECT * FROM point_imports ORDER BY created_at DESC LIMIT 20')->fetchAll();

render('time/import.php', [
    'title' => 'Importação de ponto',
    'message' => $message,
    'imports' => $imports,
]);
