<?php

require_manage();
verify_csrf();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$sourceId = (int)($_GET['source_id'] ?? $_GET['copy_id'] ?? 0);
$payslip = [
    'id' => $id, 'employee_id' => '', 'competence' => date('Y-m'), 'notes' => '',
    'payslip_type' => 'normal', 'reference_year' => null, 'installment' => 0,
];
$lines = [];
$saveError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payslip['employee_id'] = (int)($_POST['employee_id'] ?? 0);
    $payslip['competence'] = trim($_POST['competence'] ?? '');
    $payslip['notes'] = trim($_POST['notes'] ?? '');
    $payslip['payslip_type'] = $_POST['payslip_type'] ?? 'normal';
    if ($payslip['payslip_type'] === 'decimo_terceiro') {
        $payslip['reference_year'] = filter_var($_POST['reference_year'] ?? '', FILTER_VALIDATE_INT);
        $payslip['installment'] = (int)($_POST['installment'] ?? 0);
    }
    foreach ($_POST['description'] ?? [] as $position => $description) {
        $lines[] = [
            'description' => trim($description),
            'kind' => $_POST['kind'][$position] ?? '',
            'reference' => trim($_POST['reference'][$position] ?? ''),
            'amount' => trim($_POST['amount'][$position] ?? ''),
            'item_id' => (int)($_POST['item_id'][$position] ?? 0),
        ];
    }
    try {
        if (!isset(payroll_types()[$payslip['payslip_type']]) || !preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $payslip['competence'])) {
            throw new DomainException('Informe um tipo de holerite e uma competência válidos.');
        }
        if ($payslip['payslip_type'] === 'decimo_terceiro'
            && ($payslip['reference_year'] < 1900 || $payslip['reference_year'] > 9999 || !isset(payroll_installments()[$payslip['installment']]))) {
            throw new DomainException('Informe o ano de referência e selecione a parcela do 13º salário.');
        }
        foreach ($lines as $line) {
            if ($line['description'] !== '' && (!in_array($line['kind'], ['provento', 'desconto'], true)
                || !preg_match('/^-?[0-9]{1,10}(\.[0-9]{1,2})?$/D', $line['amount']))) {
                throw new DomainException('Confira o tipo e o valor de cada lançamento do holerite.');
            }
        }
        payroll_save(db(), $payslip, $lines, (int)current_user()['id']);
        set_flash('Holerite salvo com sucesso.', 'success');
        redirect('payslips');
    } catch (DomainException $exception) {
        $saveError = $exception->getMessage();
    } catch (PDOException $exception) {
        if ((int)($exception->errorInfo[1] ?? 0) === 1062) {
            $saveError = 'Já existe um holerite igual para este funcionário. Confira o tipo, a competência e a parcela.';
        } else {
            error_log('Falha ao salvar holerite. Código do banco: ' . $exception->getCode());
            $saveError = 'Não foi possível salvar o holerite. Os dados digitados continuam no formulário.';
        }
    }
} elseif ($id) {
    $stmt = db()->prepare('SELECT * FROM payslips WHERE id = ?');
    $stmt->execute([$id]);
    $payslip = $stmt->fetch();
    if (!$payslip) {
        set_flash('Holerite não encontrado.');
        redirect('payslips');
    }
    $stmt = db()->prepare('SELECT * FROM payslip_lines WHERE payslip_id = ? ORDER BY sort_order, id');
    $stmt->execute([$id]);
    $lines = $stmt->fetchAll();
} elseif ($sourceId) {
    $stmt = db()->prepare('SELECT * FROM payslips WHERE id = ?');
    $stmt->execute([$sourceId]);
    $source = $stmt->fetch();
    if ($source) {
        $payslip['employee_id'] = $source['employee_id'];
        $next = DateTime::createFromFormat('Y-m-d', $source['competence'] . '-01');
        $payslip['payslip_type'] = $source['payslip_type'];
        $payslip['reference_year'] = $source['reference_year'];
        $payslip['installment'] = $source['installment'];
        $payslip['competence'] = $source['payslip_type'] === 'decimo_terceiro'
            ? $source['competence']
            : ($next ? $next->modify('+1 month')->format('Y-m') : date('Y-m'));
        $payslip['notes'] = $source['notes'];
        $stmt = db()->prepare('SELECT * FROM payslip_lines WHERE payslip_id = ? ORDER BY sort_order, id');
        $stmt->execute([$sourceId]);
        $lines = $stmt->fetchAll();
    }
}

render('payroll/form.php', [
    'title' => $id ? 'Editar holerite' : 'Novo holerite',
    'employees' => db()->query('SELECT id, full_name, cpf, employee_code FROM employees WHERE status <> "desligado" ORDER BY full_name')->fetchAll(),
    'items' => db()->query('SELECT * FROM payroll_items WHERE active = 1 ORDER BY kind DESC, name')->fetchAll(),
    'payslip' => $payslip,
    'lines' => $lines,
    'saveError' => $saveError,
]);
