<?php

require_manage();
verify_csrf();

function epi_generated_link_exists(string $table, ?int $id): bool
{
    if (!$id) {
        return false;
    }

    $allowedTables = ['warnings', 'occurrences'];
    if (!in_array($table, $allowedTables, true)) {
        return false;
    }

    $stmt = db()->prepare("SELECT id FROM {$table} WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    return (bool)$stmt->fetchColumn();
}

function epi_delivery_summary(array $delivery, array $lines, string $sheetType): array
{
    $items = [];
    foreach ($lines as $line) {
        $name = trim((string)($line['item_name'] ?? ''));
        if ($name === '') {
            continue;
        }

        $quantity = max(1, (int)($line['quantity'] ?? 1));
        $items[] = $quantity . 'x ' . $name;
    }

    $itemText = $items ? implode(', ', $items) : 'Itens nao informados';
    $deliveryType = epi_delivery_type_label($delivery['delivery_type'] ?? '');
    $exchangeReason = $delivery['exchange_reason'] ? epi_exchange_reason_label($delivery['exchange_reason']) : 'Nao se aplica';
    $returnReason = $delivery['return_reason'] ? epi_return_reason_label($delivery['return_reason']) : 'Nao informado';
    $returnedText = !empty($delivery['old_returned']) ? 'Sim' : 'Nao';
    $sheetLabel = ficha_type_short_label($sheetType);

    $reason = trim($sheetLabel . ' - ' . $deliveryType);
    if (!empty($delivery['return_reason'])) {
        $reason .= ' - ' . epi_return_reason_label($delivery['return_reason']);
    }

    $description = implode("\n", [
        'Lancamento automatico gerado a partir da ficha de ' . $sheetLabel . '.',
        'Data: ' . date_br($delivery['delivery_date'] ?? date('Y-m-d')),
        'Tipo: ' . $deliveryType,
        'Itens: ' . $itemText,
        'Motivo da troca: ' . $exchangeReason,
        'Item antigo devolvido: ' . $returnedText,
        'Motivo da devolucao: ' . $returnReason,
        'Responsavel: ' . trim((string)($delivery['responsible'] ?? '')),
    ]);

    return [
        'reason' => $reason,
        'description' => $description,
    ];
}

function create_generated_warning(int $employeeId, array $delivery, array $lines, string $sheetType): int
{
    $summary = epi_delivery_summary($delivery, $lines, $sheetType);

    db()->prepare('INSERT INTO occurrences (employee_id, type, start_date, title, description, status) VALUES (?, "advertencia", ?, ?, ?, "aberto")')
        ->execute([
            $employeeId,
            $delivery['delivery_date'],
            $summary['reason'],
            $summary['description'],
        ]);

    $occurrenceId = (int)db()->lastInsertId();

    db()->prepare('INSERT INTO warnings (employee_id, template_id, occurrence_id, warning_date, reason, details, witness_1, witness_2, responsible, final_text, status, created_by) VALUES (?, NULL, ?, ?, ?, ?, "", "", ?, ?, "rascunho", ?)')
        ->execute([
            $employeeId,
            $occurrenceId,
            $delivery['delivery_date'],
            $summary['reason'],
            $summary['description'],
            trim((string)($delivery['responsible'] ?? '')),
            $summary['description'],
            current_user()['id'],
        ]);

    return (int)db()->lastInsertId();
}

function create_generated_discount_occurrence(int $employeeId, array $delivery, array $lines, string $sheetType): int
{
    $summary = epi_delivery_summary($delivery, $lines, $sheetType);

    db()->prepare('INSERT INTO occurrences (employee_id, type, start_date, title, description, status) VALUES (?, "desconto", ?, ?, ?, "aberto")')
        ->execute([
            $employeeId,
            $delivery['delivery_date'],
            'Desconto - ' . $summary['reason'],
            $summary['description'],
        ]);

    return (int)db()->lastInsertId();
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$sheetType = in_array($_GET['sheet_type'] ?? $_POST['sheet_type'] ?? 'epi', ['epi', 'epc', 'equipamento_individual'], true) ? ($_GET['sheet_type'] ?? $_POST['sheet_type'] ?? 'epi') : 'epi';
$existingDelivery = null;
$linkedDelivery = false;
$lossReview = ($_GET['view'] ?? '') === 'losses';

if ($id) {
    $stmt = db()->prepare('SELECT * FROM epi_deliveries WHERE id=?');
    $stmt->execute([$id]);
    $existingDelivery = $stmt->fetch() ?: null;
    if ($existingDelivery) {
        $sheetType = $existingDelivery['sheet_type'] ?? $sheetType;
        $linkedDelivery = equipment_delivery_has_links(db(), $id);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'save_loss_quantities') {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $deliveryCheck = $pdo->prepare('SELECT id FROM epi_deliveries WHERE id = ? FOR UPDATE');
            $deliveryCheck->execute([$id]);
            if (!$deliveryCheck->fetchColumn()) {
                throw new DomainException('Entrega não encontrada.');
            }
            $lineQuery = $pdo->prepare('SELECT id, quantity FROM epi_delivery_lines WHERE delivery_id = ? FOR UPDATE');
            $lineQuery->execute([$id]);
            $linesToReview = $lineQuery->fetchAll();
            $quantities = $_POST['line_loss'] ?? [];
            if (!$linesToReview || !is_array($quantities) || count($quantities) !== count($linesToReview)) {
                throw new DomainException('A lista de itens mudou. Abra a entrega novamente para conferir.');
            }
            $updateLoss = $pdo->prepare('UPDATE epi_delivery_lines SET lost_quantity = ? WHERE id = ?');
            foreach ($linesToReview as $line) {
                if (!array_key_exists($line['id'], $quantities)) {
                    throw new DomainException('A lista de itens mudou. Abra a entrega novamente para conferir.');
                }
                $quantity = equipment_loss_quantity($quantities[$line['id']], (int)$line['quantity']);
                $updateLoss->execute([$quantity, $line['id']]);
            }
            $pdo->commit();
            set_flash('Quantidades por perda salvas.', 'success');
        } catch (DomainException $exception) {
            $pdo->rollBack();
            set_flash($exception->getMessage());
        }
        redirect('epi_delivery_form', ['id' => $id, 'sheet_type' => $sheetType, 'view' => 'losses']);
    }
    $employeeId = (int)$_POST['employee_id'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $employeeLock = $pdo->prepare('SELECT id FROM employees WHERE id = ? FOR UPDATE');
        $employeeLock->execute([$employeeId]);
        if (!$employeeLock->fetchColumn() || !equipment_date_valid((string)$_POST['delivery_date'])) {
            throw new DomainException('Confira o funcionário e a data da entrega.');
        }
        if ($id && equipment_delivery_has_links($pdo, $id)) {
            throw new DomainException('Esta entrega faz parte de uma substituição vinculada e precisa ser preservada no histórico.');
        }
        $deliveryData = [
            $employeeId,
            $sheetType,
            $_POST['delivery_date'],
            $_POST['delivery_type'],
            $_POST['exchange_reason'] ?: null,
            isset($_POST['old_returned']) ? 1 : 0,
            $_POST['return_reason'] ?: null,
            isset($_POST['generate_warning']) ? 1 : 0,
            isset($_POST['generate_discount']) ? 1 : 0,
            trim($_POST['responsible']),
            trim($_POST['notes'] ?? ''),
            current_user()['id'],
        ];

        $tracksReplacements = $sheetType !== 'epc';
        $inventory = $tracksReplacements
            ? equipment_inventory($pdo, $employeeId, $_POST['delivery_date'], $id) : [];
        $futureUse = $pdo->prepare('SELECT replaces_line_id, SUM(replaced_quantity) AS reserved
            FROM epi_delivery_lines l JOIN epi_deliveries d ON d.id = l.delivery_id
            WHERE d.employee_id = ? AND d.delivery_date > ? AND l.replaces_line_id IS NOT NULL GROUP BY replaces_line_id');
        $futureUse->execute([$employeeId, $_POST['delivery_date']]);
        foreach ($futureUse->fetchAll() as $reserve) {
            $source = (int)$reserve['replaces_line_id'];
            if (isset($inventory[$source])) {
                $inventory[$source]['quantity'] -= (int)$reserve['reserved'];
                if ($inventory[$source]['quantity'] <= 0) {
                    unset($inventory[$source]);
                }
            }
        }
        $isExchange = in_array($_POST['delivery_type'], ['troca', 'periodico_troca', 'perda'], true)
            || !empty($_POST['exchange_reason']) || !empty($_POST['return_reason']);
        if ($id) {
            db()->prepare('UPDATE epi_deliveries SET employee_id=?, sheet_type=?, delivery_date=?, delivery_type=?, exchange_reason=?, old_returned=?, return_reason=?, generate_warning=?, generate_discount=?, responsible=?, notes=? WHERE id=?')
                ->execute(array_merge(array_slice($deliveryData, 0, 11), [$id]));
            db()->prepare('DELETE FROM epi_delivery_lines WHERE delivery_id=?')->execute([$id]);
        } else {
            db()->prepare('INSERT INTO epi_deliveries (employee_id, sheet_type, delivery_date, delivery_type, exchange_reason, old_returned, return_reason, generate_warning, generate_discount, responsible, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute($deliveryData);
            $id = (int)db()->lastInsertId();
        }

        $savedLines = [];
        $confirmedLosses = 0;
        $items = $_POST['epi_item_id'] ?? [];
        $lineCount = count(array_filter(array_keys($items), static fn($index): bool =>
            !empty($items[$index]) || trim($_POST['item_name'][$index] ?? '') !== ''));
        foreach ($items as $index => $itemId) {
            if (!$itemId && trim($_POST['item_name'][$index] ?? '') === '') {
                continue;
            }

            $item = null;
            if ($itemId) {
                $stmt = db()->prepare('SELECT * FROM epi_items WHERE id=?');
                $stmt->execute([(int)$itemId]);
                $item = $stmt->fetch();
            }

            $name = $item['name'] ?? trim($_POST['item_name'][$index]);
            $ca = $item['ca'] ?? trim($_POST['ca'][$index] ?? '');
            $isIndefinite = in_array((string)$index, $_POST['indefinite_validity'] ?? [], true);
            $validity = $isIndefinite ? null : ($item['validity_months'] ?? ($_POST['validity_months'][$index] ?: null));
            $size = $item['size_option'] ?? trim($_POST['size_option'][$index] ?? '');
            $quantity = (int)($_POST['quantity'][$index] ?? 1);
            if ($quantity < 1) {
                throw new DomainException('Informe uma quantidade entregue maior que zero para cada item.');
            }
            $lostQuantity = equipment_loss_quantity($_POST['lost_quantity'][$index] ?? null, $quantity);
            if (!$existingDelivery && $lostQuantity === null) {
                $lostQuantity = 0;
            }
            $confirmedLosses += $lostQuantity ?? 0;
            $expires = $validity ? date('Y-m-d', strtotime($_POST['delivery_date'] . ' +' . (int)$validity . ' months')) : null;

            $selection = (string)($_POST['replacement'][$index] ?? 'auto');
            [$source, $replacedQuantity, $recorded] = $tracksReplacements
                ? equipment_replacement($inventory, ['sheet_type' => $sheetType, 'epi_item_id' => $itemId ? (int)$itemId : null, 'quantity' => $quantity],
                    $selection, (int)($_POST['replaced_quantity'][$index] ?? 0), $isExchange || $lostQuantity > 0, $lineCount === 1)
                : [null, null, 0];
            db()->prepare('INSERT INTO epi_delivery_lines (delivery_id, epi_item_id, item_name, ca, validity_months, size_option, quantity, expires_at,
                replaces_line_id, replaced_quantity, replacement_recorded, lost_quantity) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$id, $itemId ?: null, $name, $ca, $validity, $size, $quantity, $expires, $source, $replacedQuantity, $recorded, $lostQuantity]);

            $savedLines[] = [
                'item_name' => $name,
                'quantity' => $quantity,
            ];
        }
        $isLoss = $_POST['delivery_type'] === 'perda' || ($_POST['return_reason'] ?? '') === 'perda';
        $wasLoss = $existingDelivery && ($existingDelivery['delivery_type'] === 'perda' || $existingDelivery['return_reason'] === 'perda');
        if ($isLoss && !$wasLoss && !$confirmedLosses) {
            throw new DomainException('Informe a quantidade reposta por perda em pelo menos um item.');
        }

        $storedDelivery = [
            'delivery_date' => $_POST['delivery_date'],
            'delivery_type' => $_POST['delivery_type'],
            'exchange_reason' => $_POST['exchange_reason'] ?: null,
            'old_returned' => isset($_POST['old_returned']) ? 1 : 0,
            'return_reason' => $_POST['return_reason'] ?: null,
            'responsible' => trim($_POST['responsible']),
            'notes' => trim($_POST['notes'] ?? ''),
        ];

        $promptItems = [];
        $generatedWarningId = $existingDelivery ? (int)($existingDelivery['generated_warning_id'] ?? 0) : 0;
        if (!epi_generated_link_exists('warnings', $generatedWarningId)) {
            $generatedWarningId = 0;
        }

        if (isset($_POST['generate_warning']) && !$generatedWarningId) {
            $generatedWarningId = create_generated_warning($employeeId, $storedDelivery, $savedLines, $sheetType);
            db()->prepare('UPDATE epi_deliveries SET generated_warning_id=? WHERE id=?')->execute([$generatedWarningId, $id]);
            $promptItems[] = [
                'title' => 'Advertencia gerada automaticamente',
                'message' => 'A ficha criou uma advertencia em rascunho para este funcionario.',
                'action_label' => 'Editar advertencia agora',
                'action_url' => url('warning_form', ['id' => $generatedWarningId]),
            ];
        }

        $generatedDiscountId = $existingDelivery ? (int)($existingDelivery['generated_discount_occurrence_id'] ?? 0) : 0;
        if (!epi_generated_link_exists('occurrences', $generatedDiscountId)) {
            $generatedDiscountId = 0;
        }

        if (isset($_POST['generate_discount']) && !$generatedDiscountId) {
            $generatedDiscountId = create_generated_discount_occurrence($employeeId, $storedDelivery, $savedLines, $sheetType);
            db()->prepare('UPDATE epi_deliveries SET generated_discount_occurrence_id=? WHERE id=?')->execute([$generatedDiscountId, $id]);
            $promptItems[] = [
                'title' => 'Ocorrencia de desconto gerada automaticamente',
                'message' => 'A ficha criou uma ocorrencia do tipo desconto pronta para complemento.',
                'action_label' => 'Preencher ocorrencia agora',
                'action_url' => url('occurrence_form', ['id' => $generatedDiscountId]),
            ];
        }

        if ($promptItems) {
            set_action_prompt([
                'sheet_type' => $sheetType,
                'items' => $promptItems,
            ]);
        }
        $pdo->commit();
    } catch (DomainException $exception) {
        $pdo->rollBack();
        set_flash($exception->getMessage());
        redirect('epi_delivery_form', ['id' => $existingDelivery['id'] ?? 0, 'sheet_type' => $sheetType]);
    }

    redirect('epi_deliveries', ['sheet_type' => $sheetType]);
}

$delivery = ['id'=>0,'employee_id'=>'','sheet_type'=>$sheetType,'delivery_date'=>date('Y-m-d'),'delivery_type'=>'admissao','exchange_reason'=>'','old_returned'=>0,'return_reason'=>'','generate_warning'=>0,'generate_discount'=>0,'responsible'=>current_user()['name'],'notes'=>''];
$lines = [];
if ($existingDelivery) {
    $delivery = $existingDelivery;
    $sheetType = $delivery['sheet_type'] ?? 'epi';
    $stmt = db()->prepare('SELECT * FROM epi_delivery_lines WHERE delivery_id=?');
    $stmt->execute([$id]);
    $lines = $stmt->fetchAll();
}

$itemsStmt = db()->prepare('SELECT * FROM epi_items WHERE item_type = ? ORDER BY name');
$itemsStmt->execute([$sheetType]);

render('epi/delivery_form.php', [
    'title' => ($id ? 'Editar ' : 'Nova entrega/troca de ') . ficha_type_short_label($sheetType),
    'delivery' => $delivery,
    'lines' => $lines,
    'sheetType' => $sheetType,
    'sheetLabel' => ficha_type_label($sheetType),
    'sheetShortLabel' => ficha_type_short_label($sheetType),
    'employees' => db()->query('SELECT id, full_name, cpf, employee_code FROM employees WHERE status <> "desligado" ORDER BY full_name')->fetchAll(),
    'items' => $itemsStmt->fetchAll(),
    'linkedDelivery' => $linkedDelivery,
    'lossReview' => $existingDelivery && $lossReview,
]);
