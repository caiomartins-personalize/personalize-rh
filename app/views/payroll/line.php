<tr>
  <td>
    <select name="item_id[]" onchange="const o=this.options[this.selectedIndex]; this.closest('tr').querySelector('[name=&quot;description[]&quot;]').value=o.dataset.name||''; this.closest('tr').querySelector('[name=&quot;kind[]&quot;]').value=o.dataset.kind||'provento'; this.closest('tr').querySelector('[name=&quot;amount[]&quot;]').value=o.dataset.value||'';">
      <option value="">Item manual</option>
      <?php foreach ($items as $item): ?><option value="<?= $item['id'] ?>" data-name="<?= e($item['name']) ?>" data-kind="<?= e($item['kind']) ?>" data-value="<?= e($item['default_value']) ?>" <?= selected($line['item_id'] ?? '', $item['id']) ?>><?= e($item['name']) ?></option><?php endforeach; ?>
    </select>
    <input name="description[]" placeholder="Descrição" value="<?= e($line['description'] ?? '') ?>" required>
  </td>
  <td><select name="kind[]"><option value="provento" <?= selected($line['kind'] ?? '', 'provento') ?>>Provento</option><option value="desconto" <?= selected($line['kind'] ?? '', 'desconto') ?>>Desconto</option></select></td>
  <td><input name="reference[]" value="<?= e($line['reference'] ?? '') ?>" placeholder="30d, 10h..."></td>
  <td><input name="amount[]" type="number" step="0.01" value="<?= e($line['amount'] ?? '') ?>" required></td>
  <td><button class="icon-button" type="button" data-remove-row>×</button></td>
</tr>
