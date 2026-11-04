# ContaPro — Metronic e foco em finanças pessoais

Data: 04/11/2026. Proposta para revisão; implementação ainda não iniciada.

## Objetivo e referência

Usar o Metronic já presente em /home/yagojunior/projects/indiana/painel-beneficios e concentrar o ContaPro em controle financeiro pessoal. A referência contém public/assets/css/style.bundle.css baseado em Bootstrap 5.3.2, plugins globais e componentes de tema KT. O ContaPro usa Vue 3, Inertia e Tailwind 4.

A abordagem recomendada é integrar os assets reais desta edição e adaptar o layout/componentes Vue existentes. Adotar a edição Tailwind mais nova seria outra migração e não reproduziria exatamente o tema indicado pelo usuário. Não migrar Laravel/Vue/Inertia nem copiar regras ou identidade corporativa da Indiana.

## Direção visual concreta

Cabeçalho azul, menu lateral claro com item ativo azul suave, fundo cinza claro, cartões brancos discretos, tabelas e formulários no padrão Metronic, títulos/toolbar consistentes, temas claro/escuro e adaptação para celular. Manter marca ContaPro, filtros, nomes financeiros claros, modal com foco contido e valores completos. A agenda mantém calendário, filtros e lista sincronizada já aprovados, inclusive as mudanças locais ainda não commitadas.

Menu final: Visão geral; Lançamentos; Contas e cartões; Agenda; Receitas futuras; Recorrências; Parcelas; Orçamentos; Metas; Relatórios; Importações; Conciliação; Categorias; Bancos; Perfil.

Integração: copiar somente os assets necessários para o ContaPro; isolar a precedência CSS para evitar conflitos Bootstrap/Tailwind durante a adaptação. Vue continua controlando menus, modais e formulários; carregar scripts de plugins somente quando houver necessidade demonstrada. Sincronizar data-bs-theme e o tema atual do aplicativo. Nenhum pacote pago novo ou serviço contratado.

## Retirada das carteiras

Retirar funcionalidades de carteiras, ativos, corretoras, operações de investimento, cotações, atualizações automáticas e importação/exportação de investimentos. Remover menus, telas e rotas operacionais correspondentes. Desacoplar dashboard, relatórios, alertas e importações das consultas de carteira. Desativar agendamentos e impedir chamadas de cotações por jobs remanescentes. Requisições diretas às rotas antigas e envio de kind=investment não poderão continuar operando por fora da interface.

Preservar contas financeiras, cartões/faturas, receitas, despesas, transferências, categorias, bancos, agenda, recorrências, parcelas, orçamentos, metas, relatórios financeiros, importações financeiras, conciliação, autenticação e isolamento por usuário.

Contas financeiras simples do tipo aplicação/reserva e rendimentos registrados como receitas são distintos do módulo de carteira e permanecem. Seus saldos e lançamentos não serão convertidos, apagados ou reinterpretados. Indicadores devem declarar o novo escopo financeiro; não converter posições de ativos em saldo disponível nem manter rótulo de patrimônio completo quando não inclui carteiras.

Não apagar tabelas nem dados históricos de investimentos. Não executar migrações destrutivas. Manter compatibilidade mínima para históricos e registros técnicos que ainda dependam dessas referências, sem disponibilizar novamente funcionalidades removidas.

## Arquivos e entregas

1. Base visual: assets do tema, app.css/entrada JS, layouts autenticado/visitante, tema e componentes compartilhados.
2. Finanças: adaptar dashboard, contas/cartões, agenda e lançamentos; preservar as regras monetárias existentes.
3. Retirada operacional: routes/web.php e console.php, providers, consultas do Dashboard, fluxos ImportExport e respectivas interfaces; conferir outros pontos de entrada e jobs de MarketData.
4. Consistência: adaptar demais telas financeiras, autenticação e estados de vazio/erro/sucesso; documentação e verificação.

## Verificação

Regressões: rotas de investimentos indisponíveis; tentativas de importar/confirmar investimentos recusadas; scheduler sem cotação ativa; dashboard/relatórios sem operações de carteira; moedas separadas; transferências fora de receitas/despesas; finanças e históricos preservados; usuário sem acesso a dados de outro.

Revisar testes existentes sem removê-los indiscriminadamente; atualizar contratos afetados e manter cobertura das finanças. Executar testes pertinentes, tipos, lint, build, PHPStan e Pint. Conferir desktop/mobile, temas, teclado/modais, conflitos de CSS, calendário e formulários. Capturar antes/depois. Testes somente em base isolada; nenhum dado de produção alterado. Commit, push e deploy dependem de solicitação.

## Complementos da revisão técnica

- market-data:sync manual também deve deixar de operar. SyncQuote e SyncQuoteHistory já enfileirados ou em retry devem encerrar sem consultas externas, preservando compatibilidade de desserialização.
- Lotes kind=investment permanecem no banco, mas não aparecem no fluxo financeiro regular e não podem ser confirmados ou excluídos pelas rotas operacionais. Acesso técnico a históricos não reativa carteiras nem cria nova tela de investimentos.
- Testar explicitamente /imports/template/investment, /portfolios/{portfolio}/operations.csv, CRUDs/operações de carteiras/ativos/corretoras, refresh e auto-update. Remover apenas links não atende à retirada funcional.
- Builder check independente concluído; complementos incorporados. A implementação aguarda aprovação deste escopo.
