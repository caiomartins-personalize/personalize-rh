<tr>
  <td><select name="epi_item_id[]" data-epi-select><option value="">Item manual</option><?php foreach ($items as $item): ?><option value="<?= $item['id'] ?>" data-name="<?= e($item['name']) ?>" data-ca="<?= e($item['ca'] ?? '') ?>" data-validity="<?= e($item['validity_months'] ?? '') ?>" data-size="<?= e($item['size_option'] ?? '') ?>" <?= selected($line['epi_item_id'] ?? '', $item['id']) ?>><?= e($item['name']) ?></option><?php endforeach; ?></select></td>
  <td><input name="item_name[]" value="<?= e($line['item_name'] ?? '') ?>" placeholder="Nome"></td>
  <td><input name="ca[]" value="<?= e($line['ca'] ?? '') ?>"></td>
  <td>
    <input type="number" name="validity_months[]" value="<?= e($line['validity_months'] ?? '') ?>" placeholder="Meses">
    <label class="mini-check"><input type="checkbox" name="indefinite_validity[]" value="__INDEX__" data-indefinite-validity <?= empty($line['validity_months']) ? 'checked' : '' ?>> Indeterminada</label>
  </td>
  <td><input name="size_option[]" value="<?= e($line['size_option'] ?? '') ?>"></td>
  <td><input type="number" min="1" name="quantity[]" value="<?= e($line['quantity'] ?? 1) ?>"></td>
  <td class="equipment-loss-cell"><input type="number" name="lost_quantity[]" min="0" max="<?= (int)($line['quantity'] ?? 1) ?>" step="1"
    aria-label="Quantidade reposta por perda" placeholder="—" value="<?= e($line ? $line['lost_quantity'] : 0) ?>"></td>
  <?php if ($sheetType !== 'epc'): ?>
    <td class="equipment-replacement-cell">
      <select name="replacement[]" aria-label="Item substituído" data-replacement-options="<?= e(url('equipment_replacement_options')) ?>">
        <option value="auto">Identificar mesma troca</option>
        <option value="nova" <?= !empty($line['replacement_recorded']) && empty($line['replaces_line_id']) ? 'selected' : '' ?>>Entrega adicional, sem substituição</option>
        <?php if (!empty($line['replaces_line_id'])): ?><option value="<?= (int)$line['replaces_line_id'] ?>" selected>Substituição registrada</option><?php endif; ?>
      </select>
      <input type="number" name="replaced_quantity[]" min="1" value="<?= e($line['replaced_quantity'] ?? '') ?>" placeholder="Unidades substituídas" aria-label="Unidades substituídas">
    </td>
  <?php endif; ?>
  <td><button class="icon-button" type="button" data-remove-row>×</button></td>
</tr>
