# Reorganização do dashboard — plano de execução

Organização aprovada pelo usuário: resumo compacto de saldo, receitas, despesas e faturas; evolução mensal ao lado dos próximos lançamentos; pendências acionáveis; detalhes de movimentações, contas e categorias. Reservas e posição financeira em resumo complementar. Explicações longas acessíveis por expansão, mantendo ressalvas essenciais.

Arquitetura: reorganizar os blocos Vue existentes e acrescentar variante compacta a StatCard. Sem alterar backend, cálculos, moeda, precisão ou regras de pagamento. Manter alterações visuais locais anteriores e branch master conforme preferência existente. Sem commit/push nesta solicitação.

- [x] Dashboard.vue: quatro indicadores compactos com links/ações existentes, seguidos do gráfico mensal e próximos eventos.
- [x] Dashboard.vue: alertas somente quando existem pendências; detalhes secundários abaixo e explicações expansíveis.
- [x] StatCard.vue: propriedade compact opcional, padrão false, sem alterar consumidores existentes.
- [x] Validar lint/tipos/build, regressões Dashboard/Agenda/Reports, revisão e screenshots reais claro/escuro/mobile em base demo isolada.

Atenção: próximos eventos são lançamentos previstos, não prova de contas ainda não pagas. Histórico de seis meses deve permanecer explicitamente identificado. Saldo previsto não representa dinheiro livre e não desconta pagamentos de cartão não agendados.

## Evidências

ESLint, vue-tsc, Vite build e git diff --check aprovados. Regressões PHP: 20 testes/419 asserções (Dashboard/Agenda/Reports). JavaScript: 5 testes aprovados. Permanece aviso de chunk >500kB no build.

Revisão independente sem achados acionáveis. Cálculos e contratos preservados. Prévia central limitada a cinco lançamentos com acesso à agenda completa, evitando altura excessiva. Histórico do gráfico permanece identificado como seis meses (três no celular), sem criar uma série diária incompleta.

Capturas reais via navegador Chrome isolado e banco SQLite demo: desktop 1600x1200, móvel 390x1000 e tema escuro. No móvel, innerWidth e scrollWidth iguais a 390, sem overflow horizontal. Tema escuro, modal de composição e expansão do resumo complementar verificados. A limitação anterior de captura visual foi contornada com navegador headless instalado.

Capturas disponíveis no diretório de artefatos da conversa: contapro-dashboard-organizado-desktop.png, contapro-dashboard-organizado-mobile.png, contapro-dashboard-organizado-escuro.png. Nenhum dado financeiro pessoal utilizado.
