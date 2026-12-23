<?php

require_manage();
verify_csrf();

function save_employee_photo(): ?string
{
    if (empty($_FILES['photo']['tmp_name'])) {
        return null;
    }

    if (($_FILES['photo']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        set_flash('Não foi possível enviar a foto do funcionário. Tente novamente.');
        redirect_to(back_url('employees'));
    }

    $original = basename($_FILES['photo']['name']);
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        set_flash('Formato de foto não permitido. Use JPG, PNG ou WEBP.');
        redirect_to(back_url('employees'));
    }

    $uploadDir = ROOT_PATH . '/assets/uploads/employees';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        set_flash('Não foi possível criar a pasta de fotos dos funcionários.');
        redirect_to(back_url('employees'));
    }

    if (!is_writable($uploadDir)) {
        set_flash('A pasta assets/uploads/employees está sem permissão de escrita.');
        redirect_to(back_url('employees'));
    }

    $stored = 'assets/uploads/employees/employee-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($_FILES['photo']['tmp_name'], ROOT_PATH . '/' . $stored)) {
        set_flash('Não foi possível salvar a foto do funcionário.');
        redirect_to(back_url('employees'));
    }

    return $stored;
}

$fields = ['employee_code','full_name','cpf','rg','birth_date','phone','email','address','schedule_id','schedule_start_date','department_id','job_id','admission_date','contract_type','base_salary','status','pis','ctps','bank_info','emergency_contact','internal_notes'];
$data = [];
foreach ($fields as $field) {
    $data[$field] = trim($_POST[$field] ?? '');
}
$data['department_id'] = $data['department_id'] ?: null;
$data['job_id'] = $data['job_id'] ?: null;
$data['schedule_id'] = $data['schedule_id'] ?: null;
$data['schedule_start_date'] = $data['schedule_start_date'] ?: null;
$data['employee_code'] = $data['employee_code'] ?: null;
$data['birth_date'] = $data['birth_date'] ?: null;
$data['admission_date'] = $data['admission_date'] ?: null;
$data['base_salary'] = $data['base_salary'] ?: 0;

$id = (int)($_POST['id'] ?? 0);

if ($id) {
    unset($data['schedule_id'], $data['schedule_start_date']);
}

if (!$id && $data['schedule_id']) {
    $scheduleStmt = db()->prepare('SELECT schedule_type FROM work_schedules WHERE id = ?');
    $scheduleStmt->execute([$data['schedule_id']]);
    $scheduleType = $scheduleStmt->fetchColumn();
    if ($scheduleType === 'doze_por_trinta_e_seis' && !$data['schedule_start_date']) {
        set_flash('Informe a data do primeiro plantão para a escala 12x36.');
        redirect('employee_form', $id ? ['id' => $id] : []);
    }
    if ($scheduleType !== 'doze_por_trinta_e_seis') {
        $data['schedule_start_date'] = null;
    }
} elseif (!$id) {
    $data['schedule_start_date'] = null;
}

if ($data['employee_code']) {
    $stmt = db()->prepare('SELECT id, full_name FROM employees WHERE employee_code = ? AND id <> ? LIMIT 1');
    $stmt->execute([$data['employee_code'], $id ?: 0]);
    $existing = $stmt->fetch();
    if ($existing) {
        set_flash('O código do relógio "' . $data['employee_code'] . '" já está cadastrado para ' . $existing['full_name'] . '. Use outro código.');
        redirect('employee_form', $id ? ['id' => $id] : []);
    }
}

$stmt = db()->prepare('SELECT id, full_name FROM employees WHERE cpf = ? AND id <> ? LIMIT 1');
$stmt->execute([$data['cpf'], $id ?: 0]);
$existing = $stmt->fetch();
if ($existing) {
    set_flash('Já existe um funcionário cadastrado com este CPF: ' . $existing['full_name'] . '.');
    redirect('employee_form', $id ? ['id' => $id] : []);
}

$photoPath = save_employee_photo();
if ($photoPath) {
    $data['photo_path'] = $photoPath;
}

if ($id) {
    $assignments = [];
    foreach (array_keys($data) as $field) {
        $assignments[] = $field . '=:' . $field;
    }
    $sql = 'UPDATE employees SET ' . implode(', ', $assignments) . ' WHERE id=:id';
    $data['id'] = $id;
    db()->prepare($sql)->execute($data);
} else {
    if (!$photoPath) {
        $data['photo_path'] = null;
    }
    $sql = 'INSERT INTO employees (' . implode(',', array_keys($data)) . ') VALUES (:' . implode(',:', array_keys($data)) . ')';
    db()->prepare($sql)->execute($data);
}

redirect('employees');
