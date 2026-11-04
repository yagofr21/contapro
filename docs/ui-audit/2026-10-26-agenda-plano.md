# Agenda — calendário e lista aprovados

Objetivo: localizar compromissos por dia e ler seus detalhes sem cards de saldo ocupando o início.
Direção aprovada: calendário mensal e lista sincronizada; filtros conta/moeda/tipo; resumo monetário por moeda; projeção em detalhes recolhidos. Manter Laravel/Vue/Inertia e correção de contas removidas. Não alterar pagamentos nem materializar eventos.

- [x] RED: regressões de filtros, precisão, transferências, calendário e fuso da janela.
- [x] Backend: adicionar asOf/horizonEnd à resposta já calculada na query.
- [x] Frontend: lib/agenda.ts (operações puras), Components/AgendaCalendar.vue (seleção por teclado), Pages/Agenda/Index.vue (filtros/resumo/lista/projeção).
- [x] GREEN: testes pertinentes, tipos/lint/build, PHPStan/Pint, navegador desktop/mobile e revisão independente.

Decisões: resumo acompanha mês/conta/moeda/tipo, mas seleção de dia restringe somente a lista. Projeção mantém horizonte completo e declara isso. Transferências são movimentos separados e não receita/despesa. Moeda ausente nunca vira BRL. Datas fora da janela ficam desativadas; pendências anteriores existentes continuam acessíveis. Nenhuma nova dependência.


## Verificação da implementação

- RED observado: módulo frontend ainda ausente e resposta sem asOf/horizonEnd; regressões passaram após implementação.
- 18 testes PHP / 396 assertions (AgendaProjectionTest e DashboardTest) aprovados, SQLite em memória.
- 5 testes JS aprovados (3 de agenda e 2 projeções existentes), via Node 22 do compose e node:test, sem novas dependências.
- Tipos, lint e build aprovados; PHPStan sem erros; Pint aplicado; git diff --check aprovado.
- Revisão independente do diff, incluindo arquivos novos: sem achados materiais.
- Browser: seleção de 31/10 mostrou somente salário; setas e Enter selecionaram 27/10 e estado vazio; navegação para novembro e filtro de transferências mostraram 2 movimentos e entradas/saídas zero; filtro Poupança mostrou 1 movimento e totais zero.
- Projeção recolhida abre com Enter; desktop 1440×1000, mobile 390×844 e 360×800 sem overflow de página nas amostras. Sem novos erros no console na conferência.
- Temas claro/escuro conferidos; preferências e viewport restaurados. Dados de demonstração em SQLite separado; nenhum dado de produção alterado.
- Default BRL quando existente, senão primeira moeda disponível. Seleção de todas as moedas mantém totais separados, sem conversão.
- Evidências em agenda/: antes e depois desktop 1440×1000; tema claro, mobile e detalhe da projeção. Não se trata de auditoria WCAG integral.
- Mantido aviso existente de bundle >500 kB. Suíte completa não foi reexecutada; testes pertinentes acima foram executados.
- Arquivos: AgendaProjectionQuery (apenas metadados da janela), AgendaCalendar.vue, lib/agenda.ts, Agenda/Index.vue e regressões. Regras de saldo, recorrência, parcelas, pagamentos e correção de contas removidas preservadas.
- Nenhum novo commit, push ou deploy nesta implementação.
