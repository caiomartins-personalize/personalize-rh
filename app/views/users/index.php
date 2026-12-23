<section class="panel">
  <div class="panel-head panel-head-spacious">
    <div>
      <h2>Contas cadastradas</h2>
    </div>
    <a class="button primary" href="<?= url('user_form') ?>">Novo usuário</a>
  </div>
</section>

<section class="panel table-wrap">
  <table class="directory-table">
    <thead>
      <tr>
        <th>Nome</th>
        <th>E-mail</th>
        <th>Perfil</th>
        <th>Status</th>
        <th>Funcionário vinculado</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $user): ?>
        <tr>
          <td><?= e($user['name']) ?></td>
          <td><?= e($user['email']) ?></td>
          <td><?= e(display_text($user['role'])) ?></td>
          <td><?= (int)$user['active'] ? 'Ativo' : 'Inativo' ?></td>
          <td><?= e($user['full_name'] ?? '-') ?></td>
          <td class="actions">
            <a class="button small info" href="<?= url('user_form', ['id' => $user['id']]) ?>">Editar</a>
            <?php if ((int)$user['id'] !== (int)current_user()['id']): ?>
              <form method="post" action="<?= url('user_delete') ?>" onsubmit="return confirm('Apagar este usuário?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                <button class="link-button">Apagar</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
