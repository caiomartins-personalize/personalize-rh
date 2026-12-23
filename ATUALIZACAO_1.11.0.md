# Atualização Personalize RH 1.11.0

Pacote para a instalação Personalize em `/rh`. Faça backup da pasta e do banco antes de extrair o ZIP sobre a instalação atual. Preserve o `config.php` e as pastas de anexos.

No primeiro acesso com conexão ao banco, o sistema cria a tabela de confirmações de jornada parcial e adiciona a versão de cálculo aos fechamentos do banco de horas. O usuário do banco precisa de permissão para criar e alterar tabelas. A migração preserva batidas, ajustes e saldos dos meses já fechados. A nova regra é usada em períodos abertos e nos que forem reabertos.

Confira a versão 1.11.0 no menu. Na Folha de Ponto, confira o resultado provisório de um dia com duas de quatro batidas. Se o par representar toda a jornada efetivamente trabalhada, marque Confirmar jornada parcial, informe o motivo e salve. Confira também um dia com batidas completas em folga ou feriado e um mês previamente fechado.

Para voltar, suspenda o acesso, salve uma cópia do banco atualizado e restaure juntos os arquivos e o banco anteriores à atualização. Revise os lançamentos feitos após o backup antes de relançá-los.
