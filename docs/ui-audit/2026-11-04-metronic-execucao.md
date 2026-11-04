# Execução — Metronic e finanças pessoais

Spec aprovada: docs/ui-audit/2026-11-04-metronic-financas-proposta.md.
Sem commits/push/deploy. Manter alterações locais da agenda e históricos no banco.

- [x] Backend: retirar acesso operacional a investimentos/cotações/importações, impedir jobs externos, desacoplar dashboard e relatórios. Testar entradas diretas e preservar contratos financeiros.
- [x] Telas financeiras: limpar Dashboard, Reports/Index e Imports/Index das carteiras. Contratos: financialSummaries.reserves = contas financeiras tipo investment (não carteiras); financial_position = disponível + reservas - dívida cartões. Sem prop investments; Attention sem posições sem preço. Relatórios só income/expenses/net/transaction_count. Imports sem portfolios/portfolio_name.
- [x] Tema: copiar CSS Metronic real do Painel de Benefícios, aplicar em camada isolada, adaptar navegação/cabeçalho, componentes compartilhados e claro/escuro. Vue mantém interações. Identidade ContaPro.
- [ ] Integração e revisão: regressões pertinentes, tipos/lint/build, PHPStan/Pint, navegador desktop/mobile e comparação visual.

Limites: reservas financeiras não são carteiras; não converter posições em caixa. Preservar precisão, moedas, transferências e isolamento. Não apagar tabelas ou dados nem enfraquecer testes de finanças. Testes legados de investimentos poderão declarar explicitamente compatibilidade técnica desativada em produção, sem esconder falhas ou apagar testes. Ajustes de contrato serão registrados.

## Verificação da implementação

- PHPUnit completo: 210 testes, 2457 asserções, SQLite em memória; sem banco de produção.
- PHPStan: sem erros; Pint: 27 arquivos aprovados; git diff --check sem problemas.
- ESLint e vue-tsc aprovados; build Vite concluído. Permanece aviso de chunk JS maior que 500 kB.
- Agenda/projeções: 5 testes JavaScript aprovados.
- CSS Metronic real integrado em camada anterior às regras do aplicativo, sem dependências externas de imagens/fontes no bundle. Declaração charset redundante removida para importação em layer; copyright preservado.
- Tema inicializado antes da pintura com data-bs-theme e classe dark; rem mantido em 16px para preservar medidas da aplicação.
- Conferência visual desktop/mobile pendente: ferramenta de navegador não iniciou por falha MXC/CreateProcessSecurityEnvironment (HRESULT 0x80070001). Não houve validação visual nesta etapa.
- Dados históricos preservados. Compatibilidade legada em configuração PHP fixa desativada, ativada explicitamente apenas nos testes correspondentes.
- Sem commit, push ou deploy nesta etapa.

Revisão independente identificou utilitários Bootstrap com !important ultrapassando a prioridade das camadas. Flags normalizadas na cópia integrada e procedimento documentado: Tailwind pode controlar espaçamento responsivo, bordas, dark e foco.

## Correção visual após retorno do usuário

O usuário informou que a adaptação inicial produziu pouca mudança perceptível. Corrigido dentro do escopo visual aprovado:

- Dashboard: painel principal azul para saldo atual, com reservas e faturas em blocos secundários; preservados valores, moedas, explicações e ações de composição.
- Indicadores: números maiores, ícones em blocos com cores semânticas e hierarquia de texto.
- Layout: menu de 280px, cabeçalho de 72px e área de conteúdo de até 1440px; espaçamento e posição das notificações ajustados.
- Componentes: cabeçalhos, cards, tabelas e campos com tratamento consistente inspirado no Metronic de referência.
- Validação: ESLint, vue-tsc e build aprovados; 20 testes PHP/419 asserções de Dashboard/Agenda/Reports e 5 testes JS aprovados. Sem alterações de regras financeiras.
- Navegador continua indisponível por falha MXC; resultado renderizado ainda não conferido visualmente. Alterações desta correção permanecem locais, sem commit/push.

Atualização: validação visual desktop/móvel/claro/escuro concluída durante a reorganização do dashboard. Evidências em 2026-11-04-dashboard-organizacao.md. A falha anterior da ferramenta de navegador foi contornada usando Chrome headless isolado com dados demo.
