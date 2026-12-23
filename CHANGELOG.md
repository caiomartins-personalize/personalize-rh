# Historico de Versoes

## 1.11.0 - 2026-12-23

- A folha de ponto mostra o resultado provisório de um dia incompleto. A confirmação de jornada parcial exige duas batidas válidas e motivo, registra o responsável e leva o resultado ao saldo.
- Pares completos em folga semanal, feriado, ponto facultativo ou folga coletiva geram crédito integral. Batidas sem par nesses dias ficam pendentes.
- Folga 12x36 e dias com justificativa pessoal continuam sem crédito automático. Quando houver batidas, o sistema sinaliza o caso para revisão.
- Fechamentos anteriores continuam usando as regras anteriores. Novos fechamentos preservam os resultados calculados por esta versão.

## 1.10.0 - 2026-12-16

- O painel e os alertas de vencimento de EPI, EPC e equipamentos individuais consideram somente funcionários ativos. A lista de funcionários abre com Ativo selecionado.
- Conferência mensal de EPIs e ferramentas individuais com preenchimento online, impressão em branco ou preenchida para assinatura e motivo obrigatório para conferências adicionais no mês.
- O checklist preserva a lista conferida e considera substituições vinculadas, inclusive parciais.
- Marcação de quantidade reposta por perda por item e relatório mensal de EPI, EPC e ferramentas individuais com filtros e exportação CSV. Registros antigos ambíguos ficam fora do total confirmado.

## 1.9.0 - 2026-12-13

- Menu móvel, listagens responsivas e ficha do funcionário com atalhos por módulo.
- Painel com consultas de pendências de ponto, férias próximas e vencimentos de EPI.
- Ajustes na folha de ponto, no calendário de férias, nos relatórios e no resumo impresso do banco de horas.
- Jornada por data de vigência, com prévia da semana e histórico das regras aplicadas.
- Inclui o lançamento manual de 13º salário e o salvamento em transação da versão 1.8.0.

## 1.8.0 - 2026-12-13

- Holerites manuais dos tipos Normal, 13º salário e Complementar.
- Controle do 13º por ano e parcela, com filtro, cópia e impressão.
- Salvamento do holerite e dos lançamentos em uma transação.

## 1.7.0 - 2026-08-11

- Banco de horas agora fecha individualmente por funcionário e competência, com painel de acompanhamento mensal.
- Fechamento passou a validar dias pendentes, consolidar saldo anterior, resultado do mês, ajustes e saldo acumulado.
- Competência fechada bloqueia batidas, abonos, ajustes manuais, importações e alterações que afetam o cálculo de ponto.
- Diretor e Gerente podem reabrir o mês com motivo, preservando histórico de fechamento e reabertura.
- Corrigida a validação das batidas: jornadas com intervalo exigem o mínimo de quatro registros; jornadas sem intervalo exigem o mínimo de dois.
- Folha de ponto exige motivo para inclusões e correções manuais de batidas.
- Férias, ocorrências de ponto e calendário não podem alterar períodos já fechados sem a reabertura necessária.
- Corrigido o gerador de ambiente XAMPP para não criar `config.php` com marcador que impede redirecionamentos.

## 1.6.0 - 2026-07-31

- Adicionada jornada 12x36 com turnos diurno (07:00–19:00) e noturno (19:00–07:00).
- O intervalo descontado de uma hora passou a ser configurado no cadastro da jornada.
- Funcionários em 12x36 agora possuem data do primeiro plantão para alternar automaticamente dias de trabalho e folga.
- Folha de ponto e banco de horas reconhecem batidas que terminam no dia seguinte e preservam 36 horas de descanso.
- Feriados não alteram a previsão padrão da escala 12x36.
- O turno noturno exibe horas com adicional e hora noturna reduzida, incluindo a prorrogação após as 05:00 conforme o entendimento do TST adotado.
- Incluída documentação trabalhista de referência para a regra 12x36 no projeto.

## 1.5.2 - 2026-07-10

- Corrigidos textos com codificação quebrada em telas de advertências, ocorrências, holerites, férias, funcionários, usuários e fichas.
- Ajustadas mensagens internas e rótulos auxiliares para exibir acentuação correta após a publicação.

## 1.5.1 - 2026-07-10

- Corrigido o calendário de período para não fechar ao clicar nas datas de seleção.
- Padronizados os filtros com período em Banco de Horas, Folha de Ponto e Fichas de Controle.
- O seletor de período agora trabalha com calendário inicial à esquerda e calendário final à direita.
- Adicionada a opção Exame Médico (ASO) no módulo de ocorrências.

## 1.4.0 - 2026-07-08

- Adicionado campo de foto no cadastro de funcionarios.
- Criada impressao da ficha cadastral do funcionario em formato A4, com dados organizados por secoes e sem observacoes internas.
- Criada impressao propria do banco de horas em A4, com resumo, dados do funcionario, extrato diario e ajustes manuais.
- Adicionada coluna `photo_path` ao cadastro de funcionarios para armazenar o caminho da foto.

## 1.3.9 - 2026-07-03

- Corrigida importacao de arquivos de ponto exportados com poucos dias no periodo, como 01 a 03 do mes.
- Importador agora detecta automaticamente separador por ponto e virgula, virgula ou tabulacao.
- Quando nenhum registro for reconhecido, o relatorio passa a mostrar um motivo em vez de ficar em branco.
- Revisados textos da tela e do relatorio de importacao de ponto.

## 1.3.8 - 2026-06-25

- Adicionada protecao geral para evitar erro 500 quando um cadastro duplicado for salvo.
- Funcionarios agora validam CPF e codigo do relogio antes de salvar.
- Usuarios agora validam e-mail duplicado antes de salvar.
- Cadastros de cargos, setores, tipos de abono, jornadas, calendario, itens de holerite, itens de fichas e modelos de advertencia agora exibem aviso de duplicidade.
- Holerites agora avisam quando ja existe lancamento para o mesmo funcionario e competencia.
- Adicionada mensagem amigavel para registros vinculados que nao podem ser apagados.

## 1.3.7 - 2026-06-25

- Logo da tela de login centralizada e ampliada.
- Removido o nome da empresa abaixo da logo no login.
- Removida a frase de apoio abaixo do titulo RH Online.

## 1.3.6 - 2026-06-25

- A tela de login agora exibe a logo cadastrada em Logo para tela.
- Quando nao houver logo cadastrada, o login mantem a inicial da empresa como fallback.

## 1.3.5 - 2026-06-25

- Corrigido upload de logos e favicon para validar permissao da pasta antes de salvar.
- O sistema agora so grava o caminho da imagem quando o upload for concluido com sucesso.
- Adicionadas mensagens de sucesso ou erro na tela Logo e Impressao.
- Ajustado pacote BugVet para usar RewriteBase correto em /rh-bugvet/.

## 1.3.4 - 2026-06-25

- Adicionado campo Nome da empresa na tela Logo e Impressao.
- Nome da empresa agora aparece no topo do menu lateral e na tela de login.
- Adicionados campos para escolher cor principal e cor de destaque do sistema.
- Cores cadastradas passam a controlar menu, botoes e detalhes visuais.

## 1.3.3 - 2026-06-25

- Reduzida a renderizacao de PDFs anexados para caber na area de impressao sem criar novas paginas.
- Ajustado o anexo em PDF para abrir em modo de encaixe da pagina.
- Layout dos anexos foi compactado novamente para preservar assinatura na mesma folha.

## 1.3.2 - 2026-06-25

- Ajustado o layout de anexos da impressao de ocorrencias para manter a assinatura na mesma pagina.
- PDFs anexados voltam a ser renderizados na pagina de anexo usando iframe protegido para nao bloquear o botao imprimir.
- Layout de impressao dos anexos foi compactado especificamente para papel A4.

## 1.3.1 - 2026-06-25

- Corrigido o botao imprimir da tela de ocorrencias quando existem anexos.
- Anexos em PDF deixam de ser embutidos na pagina para evitar bloqueio do comando de impressao pelo visualizador do navegador.
- PDFs anexados agora aparecem como pagina identificada do anexo, com link para abrir o PDF original quando necessario.

## 1.3.0 - 2026-06-25

- Criada impressao individual de ocorrencias.
- Adicionado pop-up para escolher quais anexos da ocorrencia serao impressos, com todos marcados por padrao.
- Cada pagina de anexo agora mostra nome do arquivo, funcionario, cargo e area de assinatura.
- Impressao de ocorrencia ganhou cabecalho grande, caixa de descricao e rodape com data final.

## 1.2.1 - 2026-06-05

- Holerite impresso agora mostra o cargo abaixo do nome do funcionario.
- Holerite impresso agora inclui data e declaracao de recebimento na area de assinatura.
- Impressoes e relatorios com funcionario agora incluem o cargo junto ao nome.

## 1.2.0 - 2026-06-05

- Adicionada tela "Relatorios" no grupo "Fichas de Controle".
- Relatorio de fichas permite filtrar por funcionario, tipo do equipamento e periodo.
- Relatorio de fichas permite imprimir/PDF pelo navegador e exportar CSV.

## 1.1.0 - 2026-06-05

- Criado grupo de menu "Fichas de Controle".
- Separadas as telas de lancamento em EPI, EPC e Equip. Individuais.
- Cadastro "Itens de EPI" alterado para "Itens de Fichas".
- Cadastro de itens agora possui tipo: EPI, EPC ou Equipamento Individual.
- Telas de lancamento agora mostram somente os itens do tipo correspondente.
- Banco atualizado com os campos `item_type` em itens e `sheet_type` nas entregas.

## 1.0.2 - 2026-06-05

- Menu lateral reorganizado em grupos recolhiveis.
- Grupos do menu agora lembram se ficaram abertos ou fechados.
- Item ativo do menu ganhou destaque visual com detalhe amarelo.
- Mantido o recolhimento geral da barra lateral.

## 1.0.1 - 2026-06-05

- Importacao de ponto agora preserva dias com lancamentos manuais ou corrigidos.
- Registros ignorados por essa protecao aparecem no relatorio da importacao como duplicados, com motivo especifico.
- Edicao individual de registro de ponto agora marca a batida como corrigida.

## 1.0.0 - 2026-06-05

- Criada a base de versionamento do sistema.
- Adicionada versao visivel no menu lateral.
- Adicionado arquivo `app/version.php` para identificar a versao instalada.
- Adicionado este historico para registrar mudancas futuras antes de gerar novos pacotes.
