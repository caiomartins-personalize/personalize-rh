<?php

function payroll_schema(PDO $pdo): void
{
    if (schema_column_exists($pdo, 'payslips', 'payslip_type')) {
        return;
    }

    try {
        $pdo->exec("ALTER TABLE payslips
            ADD payslip_type VARCHAR(16) NOT NULL DEFAULT 'normal',
            ADD reference_year SMALLINT UNSIGNED NULL,
            ADD installment TINYINT UNSIGNED NOT NULL DEFAULT 0,
            ADD reference_period CHAR(7) GENERATED ALWAYS AS (COALESCE(CAST(reference_year AS CHAR), competence)) STORED,
            ADD UNIQUE KEY payslip_reference (employee_id, payslip_type, reference_period, installment),
            DROP INDEX employee_competence");
    } catch (PDOException $exception) {
        if ((int)($exception->errorInfo[1] ?? 0) !== 1060 || !schema_column_exists($pdo, 'payslips', 'payslip_type')) {
            throw $exception;
        }
    }
}

function payroll_types(): array
{
    return ['normal' => 'Normal', 'decimo_terceiro' => '13º salário', 'complementar' => 'Complementar'];
}

function payroll_installments(): array
{
    return [1 => 'Primeira parcela', 2 => 'Segunda parcela', 3 => 'Parcela única'];
}

function payroll_label(array $payslip): string
{
    $type = $payslip['payslip_type'];
    $label = payroll_types()[$type];
    if ($type === 'decimo_terceiro') {
        $label .= ' ' . $payslip['reference_year'] . ' — ' . payroll_installments()[$payslip['installment']];
    }
    return $label;
}

function payroll_save(PDO $pdo, array $payslip, array $lines, int $userId): void
{
    $pdo->beginTransaction();
    try {
        $employee = $pdo->prepare("SELECT id FROM employees WHERE id = ? AND status <> 'desligado' FOR UPDATE");
        $employee->execute([$payslip['employee_id']]);
        if (!$employee->fetchColumn()) {
            throw new DomainException('Selecione um funcionário disponível na lista.');
        }

        $id = (int)$payslip['id'];
        if ($id) {
            $existing = $pdo->prepare('SELECT id FROM payslips WHERE id = ? FOR UPDATE');
            $existing->execute([$id]);
            if (!$existing->fetchColumn()) {
                throw new DomainException('Este holerite não está mais disponível para edição.');
            }
        }

        $conflicts = $pdo->prepare('SELECT installment FROM payslips
            WHERE employee_id = ? AND payslip_type = ? AND reference_period = ? AND id <> ? FOR UPDATE');
        $conflicts->execute([
            $payslip['employee_id'], $payslip['payslip_type'],
            $payslip['reference_year'] ?? $payslip['competence'], $id,
        ]);
        foreach ($conflicts->fetchAll(PDO::FETCH_COLUMN) as $existingInstallment) {
            $existingInstallment = (int)$existingInstallment;
            if ($existingInstallment === $payslip['installment']) {
                throw new DomainException($payslip['reference_year'] === null
                    ? 'Já existe um holerite deste tipo para este funcionário nesta competência.'
                    : 'Já existe um holerite de 13º com esta parcela para este funcionário no ano informado.');
            }
            if ($existingInstallment === 3 || $payslip['installment'] === 3) {
                throw new DomainException('A parcela única não pode ser combinada com a primeira ou segunda parcela no mesmo ano.');
            }
        }

        $values = [
            $payslip['employee_id'], $payslip['competence'], $payslip['payslip_type'],
            $payslip['reference_year'], $payslip['installment'], $payslip['notes'],
        ];
        if ($id) {
            $pdo->prepare('UPDATE payslips SET employee_id = ?, competence = ?, payslip_type = ?, reference_year = ?, installment = ?, notes = ? WHERE id = ?')
                ->execute([...$values, $id]);
            $pdo->prepare('DELETE FROM payslip_lines WHERE payslip_id = ?')->execute([$id]);
        } else {
            $pdo->prepare('INSERT INTO payslips (employee_id, competence, payslip_type, reference_year, installment, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([...$values, $userId]);
            $id = (int)$pdo->lastInsertId();
        }

        $insert = $pdo->prepare('INSERT INTO payslip_lines (payslip_id, item_id, description, kind, reference, amount, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($lines as $position => $line) {
            if ($line['description'] !== '') {
                $insert->execute([$id, $line['item_id'] ?: null, $line['description'], $line['kind'], $line['reference'], $line['amount'], $position]);
            }
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
