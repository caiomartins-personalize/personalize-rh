<?php

require_manage();

render('epi/items.php', [
    'title' => 'Itens de fichas',
    'items' => db()->query('SELECT * FROM epi_items ORDER BY active DESC, item_type, name')->fetchAll(),
]);
