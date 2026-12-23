<?php

function equipment_checklist_schema(PDO $pdo): void
{
    if (!schema_column_exists($pdo, 'epi_delivery_lines', 'replaces_line_id')) {
        $pdo->exec("ALTER TABLE epi_delivery_lines
            ADD replacement_recorded TINYINT(1) NOT NULL DEFAULT 0,
            ADD replaces_line_id INT NULL,
            ADD replaced_quantity INT NULL,
            ADD CONSTRAINT epi_line_replacement_fk FOREIGN KEY (replaces_line_id) REFERENCES epi_delivery_lines(id) ON DELETE SET NULL");
    }
    if (!schema_column_exists($pdo, 'epi_delivery_lines', 'lost_quantity')) {
        $pdo->exec('ALTER TABLE epi_delivery_lines ADD lost_quantity INT UNSIGNED NULL');
    }
    if (!schema_table_exists($pdo, 'equipment_checklists')) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS equipment_checklists (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NULL,
            employee_name VARCHAR(180) NOT NULL,
            job_name VARCHAR(160) NULL,
            inspection_date DATE NOT NULL,
            responsible_id INT NULL,
            responsible_name VARCHAR(160) NOT NULL,
            reason VARCHAR(255) NULL,
            notes TEXT NULL,
            items MEDIUMTEXT NOT NULL,
            status ENUM('pendente','concluido') NOT NULL DEFAULT 'pendente',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            completed_at DATETIME NULL,
            completed_by INT NULL,
            KEY checklist_employee_date (employee_id, inspection_date),
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL,
            FOREIGN KEY (responsible_id) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (completed_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}

function equipment_inventory(PDO $pdo, int $employeeId, string $date, int $beforeDelivery = 0): array
{
    $query = $pdo->prepare("SELECT l.*, d.sheet_type, d.delivery_date, d.delivery_type, d.exchange_reason, d.return_reason,
        (SELECT COUNT(*) FROM epi_delivery_lines other WHERE other.delivery_id = d.id) AS delivery_lines
        FROM epi_delivery_lines l JOIN epi_deliveries d ON d.id = l.delivery_id
        WHERE d.employee_id = ? AND d.delivery_date <= ? AND d.sheet_type IN ('epi','equipamento_individual')
        AND (? = 0 OR d.delivery_date < ? OR d.id < ?)
        ORDER BY d.delivery_date, d.id, l.id");
    $query->execute([$employeeId, $date, $beforeDelivery, $date, $beforeDelivery]);
    $inventory = [];
    foreach ($query as $line) {
        $id = (int)$line['id'];
        $line['quantity'] = (int)$line['quantity'];
        $line['review'] = false;
        $source = (int)$line['replaces_line_id'];
        if ($source) {
            if (isset($inventory[$source])) {
                $inventory[$source]['quantity'] -= (int)$line['replaced_quantity'];
                if ($inventory[$source]['quantity'] <= 0) {
                    unset($inventory[$source]);
                }
            } else {
                $line['review'] = true;
            }
        } elseif ($line['replaced_quantity'] !== null) {
            $line['review'] = true;
        } elseif (!$line['replacement_recorded']) {
            $possible = [];
            $sameName = mb_strtolower(trim($line['item_name']));
            foreach ($inventory as $key => $previous) {
                if ($previous['sheet_type'] !== $line['sheet_type']) {
                    continue;
                }
                $sameCatalog = $line['epi_item_id'] && $line['epi_item_id'] === $previous['epi_item_id'];
                $sameManual = (!$line['epi_item_id'] || !$previous['epi_item_id'])
                    && mb_strtolower(trim($previous['item_name'])) === $sameName;
                if ($sameCatalog || $sameManual) {
                    $possible[$key] = $sameCatalog;
                }
            }
            $isExchange = in_array($line['delivery_type'], ['troca', 'periodico_troca', 'perda'], true)
                || $line['exchange_reason'] || $line['return_reason'] || (int)$line['lost_quantity'] > 0;
            $candidate = count($possible) === 1 ? array_key_first($possible) : null;
            if ($isExchange && (int)$line['delivery_lines'] === 1 && $candidate !== null && $possible[$candidate]
                && !$inventory[$candidate]['review'] && $inventory[$candidate]['quantity'] === $line['quantity']) {
                unset($inventory[$candidate]);
            } elseif ($possible || $isExchange) {
                $line['review'] = true;
                foreach ($possible as $key => $_) {
                    $inventory[$key]['review'] = true;
                }
            }
        }
        if ($line['quantity'] > 0) {
            $inventory[$id] = $line;
        }
    }
    return $inventory;
}

function equipment_replacement(array &$inventory, array $line, string $selection, int $quantity, bool $isExchange, bool $allowAuto): array
{
    if ($selection === 'nova' || ($selection === 'auto' && !$isExchange)) {
        return [null, null, 1];
    }
    if ($selection === 'auto') {
        $matches = array_filter($inventory, static fn(array $previous): bool =>
            $previous['sheet_type'] === $line['sheet_type'] && $line['epi_item_id'] !== null
            && (int)$previous['epi_item_id'] === $line['epi_item_id']);
        if (!$allowAuto || count($matches) !== 1) {
            return [null, null, 0];
        }
        $source = array_key_first($matches);
        if ($matches[$source]['review'] || $matches[$source]['quantity'] !== $line['quantity']) {
            return [null, null, 0];
        }
        $quantity = $line['quantity'];
    } elseif (ctype_digit($selection) && (int)$selection > 0) {
        $source = (int)$selection;
    } else {
        throw new DomainException('Selecione uma opção válida para a substituição.');
    }
    if (!isset($inventory[$source]) || $inventory[$source]['sheet_type'] !== $line['sheet_type']
        || $quantity < 1 || $quantity > $inventory[$source]['quantity'] || $quantity > $line['quantity']) {
        throw new DomainException('Confira o item anterior e a quantidade substituída. A quantidade deve estar disponível e caber na nova entrega.');
    }
    $inventory[$source]['quantity'] -= $quantity;
    if ($inventory[$source]['quantity'] === 0) {
        unset($inventory[$source]);
    }
    return [$source, $quantity, 1];
}

function equipment_checklist_items(array $inventory): array
{
    $items = [];
    $catalogByName = [];
    foreach ($inventory as $line) {
        if ($line['epi_item_id']) {
            $name = $line['sheet_type'] . ':' . mb_strtolower(trim($line['item_name']));
            $catalogByName[$name][(int)$line['epi_item_id']] = true;
        }
    }
    foreach ($inventory as $line) {
        $name = $line['sheet_type'] . ':' . mb_strtolower(trim($line['item_name']));
        $catalogId = $line['epi_item_id'];
        if (!$catalogId && count($catalogByName[$name] ?? []) === 1 && $line['review']) {
            $catalogId = array_key_first($catalogByName[$name]);
        }
        $key = $catalogId ? $line['sheet_type'] . ':catalog:' . $catalogId : 'manual:' . $name;
        if (isset($items[$key])) {
            $items[$key]['quantity'] = ($items[$key]['review'] || $line['review'])
                ? max($items[$key]['quantity'], $line['quantity'])
                : $items[$key]['quantity'] + $line['quantity'];
            $items[$key]['review'] = $items[$key]['review'] || $line['review'];
            continue;
        }
        $items[$key] = [
            'name' => $line['item_name'], 'type' => $line['sheet_type'],
            'quantity' => $line['quantity'], 'review' => $line['review'],
        ];
    }
    usort($items, static fn(array $a, array $b): int => [$a['type'] !== 'epi', $a['name']] <=> [$b['type'] !== 'epi', $b['name']]);
    return $items;
}

function equipment_date_valid(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value && $value >= '1000-01-01';
}

function equipment_delivery_has_links(PDO $pdo, int $id): bool
{
    $query = $pdo->prepare('SELECT 1 FROM epi_delivery_lines l
        LEFT JOIN epi_delivery_lines source ON source.id = l.replaces_line_id
        WHERE (l.delivery_id = ? AND l.replaces_line_id IS NOT NULL) OR source.delivery_id = ? LIMIT 1');
    $query->execute([$id, $id]);
    return (bool)$query->fetchColumn();
}
