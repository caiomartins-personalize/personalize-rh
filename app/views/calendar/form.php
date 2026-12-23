<section class="panel">
  <div class="panel-head">
    <h2><?= (int)$event['id'] > 0 ? 'Editar data do calendário' : 'Nova data do calendário' ?></h2>
  </div>

  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$event['id'] ?>">

    <label>Data
      <input type="date" name="event_date" value="<?= e($event['event_date']) ?>" required>
    </label>

    <label>Tipo
      <select name="type">
        <option value="feriado" <?= selected($event['type'], 'feriado') ?>>Feriado</option>
        <option value="ponto_facultativo" <?= selected($event['type'], 'ponto_facultativo') ?>>Ponto Facultativo</option>
        <option value="folga_coletiva" <?= selected($event['type'], 'folga_coletiva') ?>>Folga Coletiva</option>
      </select>
    </label>

    <label class="span-2">Título
      <input name="title" value="<?= e($event['title']) ?>" required>
    </label>

    <label class="span-2">Observações
      <textarea name="notes"><?= e($event['notes']) ?></textarea>
    </label>

    <div class="form-actions span-2">
      <a class="button" href="<?= url('calendar') ?>">Voltar</a>
      <button class="button primary"><?= (int)$event['id'] > 0 ? 'Salvar data' : 'Cadastrar data' ?></button>
    </div>
  </form>
</section>
