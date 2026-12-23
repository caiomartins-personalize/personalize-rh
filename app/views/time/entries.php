<section class="panel table-wrap">
  <table><thead><tr><th>Funcionário</th><th>Data</th><th>Hora</th><th>Tipo</th><th>Linha original</th><th></th></tr></thead><tbody>
    <?php foreach ($entries as $entry): ?><tr><td><?= e($entry['full_name'] ?? $entry['employee_name']) ?></td><td><?= date_br($entry['entry_date']) ?></td><td><?= e($entry['entry_time']) ?></td><td><?= e(display_text($entry['direction'])) ?></td><td><?= e($entry['raw_line']) ?></td><td class="actions"><?php if (can_manage()): ?><a class="button small info" href="<?= url('time_entry_edit', ['id'=>$entry['id']]) ?>">Editar</a><form method="post" action="<?= url('time_delete_entry') ?>" onsubmit="return confirm('Apagar este registro de ponto?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $entry['id'] ?>"><button class="link-button">Apagar</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$entries): ?><tr><td colspan="6">Nenhum registro encontrado.</td></tr><?php endif; ?>
  </tbody></table>
</section>
