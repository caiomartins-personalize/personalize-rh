<div class="table-wrap">
  <table>
    <thead><tr><th>Data</th><th>Funcionário</th><th>Tipo</th><th>Item</th><th>Entregues</th><th>Por perda</th><th>Origem</th><th>Entrega</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e(date_br($row['delivery_date'])) ?></td>
          <td><?= e($row['full_name']) ?><br><small><?= e(display_text($row['employee_status'])) ?></small></td>
          <td><?= e($types[$row['sheet_type']]) ?></td>
          <td><?= e($row['item_name']) ?></td>
          <td><?= (int)$row['quantity'] ?></td>
          <td><?= $row['confirmed_quantity'] ?: '—' ?></td>
          <td><?= e($row['loss_source']) ?></td>
          <td><a class="button small" href="<?= e(url('epi_delivery_form', ['id' => $row['delivery_id'], 'sheet_type' => $row['sheet_type'], 'view' => 'losses'])) ?>">Nº <?= (int)$row['delivery_id'] ?></a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
