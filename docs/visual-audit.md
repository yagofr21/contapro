# Auditoria visual e funcional do ContaPro

20/12/2026 · referência Git `0765b9e` com alteração prévia em `composer.json` · escopo de diagnóstico.

**Prioridade para a próxima entrega**. Corrigir a leitura do saldo e a colisão na navegação móvel antes de aumentar a densidade do painel. Preservar o acesso à composição do saldo, o contexto de moeda, a separação entre previsão e realizado e os atalhos de criação.

## Cobertura e método

Inventário de `resources/js/Pages` confrontado com `php artisan route:list`. Foram analisadas 51 páginas Vue e 16 parciais. Das 51, **50 abriram via HTTP 200** no Chromium usando Playwright 1.64.1. `Welcome.vue` só teve revisão estática porque `routes/web.php:32` redireciona a raiz para o login. Uma resposta 200 indica abertura, sem atestar todos os comportamentos.

A cópia descartável no WSL usou migrations, SQLite, factories, cadastro, login, registro sintético de cartão e prévia de conciliação com CSV fictício. Nenhum arquivo de ambiente foi copiado. A aplicação de teste serviu apenas em loopback. Usamos os assets compilados existentes, sem fontes externas, com preferência de movimento reduzido. O CSS de reserva pode mudar as métricas de texto. Primeira passagem com conta vazia, segunda com dados sintéticos. Os testes de investimentos exigiram habilitar `operations_enabled` apenas na cópia. A resposta 404 padrão é prevista por `EnsureInvestmentOperationsEnabled`. O detalhe de conta exige um cartão e a conciliação exige o identificador da prévia.

Verificação de DOM, títulos, largura da página e vínculos básicos de rótulos. As 46 telas autenticadas foram abertas em claro móvel e escuro a 1440 px. No móvel foram usados 360 px, com 320 px para os detalhes de cartão e conciliação. Painel, lançamentos, agenda e relatórios tiveram passagem adicional a 320 px. As quatro rotas de visitante foram abertas a 360 px. Inspeção de capturas selecionadas, incluindo painel claro e escuro, lançamentos e relatórios. Não houve rolagem horizontal do documento nas telas medidas. Isso não exclui colisões internas.

Critérios de composição de frontend-design e da skill local, consulta de acessibilidade de ui-ux-pro-max, regras empacotadas de web-design-guidelines e rubrica de impeccable. A nota é julgamento técnico, não certificação de conformidade.

| Dimensão | Nota / 4 | Evidência |
|---|---:|---|
| Acessibilidade | 2 | Atalho de conteúdo, foco devolvido e avisos ao vivo. Títulos ausentes ou invisíveis e equivalência incompleta dos gráficos |
| Desempenho | 2 | Páginas divididas e ECharts modular. CSS global grande e dependência de fonte remota |
| Temas | 3 | Tema aplicado antes da montagem e paleta reativa. Valores literais e escalas concorrentes |
| Responsividade | 2 | Layout adaptável e alternativas móveis. Colisão de rótulos e quebra de centavos |
| Consistência de implementação | 2 | Componentes reutilizáveis com variação de cabeçalhos, confirmação, cores e bordas |
| **Total** | **11/20** | Base aproveitável, com correções importantes antes de novos efeitos |

## Achados por prioridade

Caminhos Vue relativos a `resources/js`. P1 prejudica leitura ou operação, P2 afeta compreensão ou manutenção e P3 é refinamento. Sem evidência de falha nos cálculos. Esta auditoria não os revalidou.

| Prioridade e evidência | Impacto | Critério para encerrar |
|---|---|---|
| P1 observado · `Pages/Dashboard.vue:213`, `Components/StatCard.vue:34`, `resources/css/app.css:90–94` | A grade passa a duas colunas em 360 px. Com fonte de reserva e saldo de cinco dígitos inteiros, o último centavo foi para outra linha. Em 320 px o mesmo valor coube em uma coluna. | Empilhar conforme a largura necessária. Validar negativos e valores longos sem truncar ou separar centavos, com Inter e fallback. |
| P1 observado · `Layouts/AuthenticatedLayout.vue:183–184` | Em 320 px, “Movimentos” invade “Agenda”. Um link excedeu em 10 px sua caixa. Em 360 px os rótulos quase se tocam. | Rever largura e nomes. Verificar cinco alvos independentes, áreas seguras, foco e 200% de zoom. |
| P2 observado · `Pages/Reconciliations/Show.vue:81` e `Layouts/GuestLayout.vue:8–11` | A prévia não contém H1. Nas cinco telas de autenticação, o H1 promocional fica oculto no celular e a tarefa usa H2. | Um H1 visível por tarefa em ambos os temas. Anunciar período e estado da conciliação. |
| P2 código · `Pages/Dashboard.vue:242,261,291`, `Pages/Reports/Index.vue:87,98` e `Pages/Trends/Index.vue:107–114` | Fluxo e tendências têm equivalentes textuais. O gráfico de categorias do painel não recebe o mesmo nome acessível. O CSS em `app.css:123` não controla animação de canvas. | Nomear regiões, associar listas de valores, testar toque e leitor de tela. Desativar animação no próprio ECharts quando solicitado. |
| P2 código · `Pages/Trends/Index.vue:21–25` | O teto por usuário e moeda fica em localStorage. Ocultar o saldo no cartão ainda deixaria quantias em outros pontos da interface. | Definir retenção e limpeza em dispositivo compartilhado. Testar a máscara em gráficos, texto acessível, dicas, exportação e impressão. |
| P2 código · `Pages/Dashboard.vue:52–60` e `Pages/Trends/Index.vue:27–29` | A troca de filtros inicia navegação parcial. A barra global não indica quais totais estão em atualização. Risco de ler dado antigo como atual. | Simular lentidão, falha e trocas rápidas. Vincular período e moeda ao resultado exibido, usar estado ocupado local e opção de repetir. |
| P2 código · `Pages/Transactions/Index.vue:98`, `Pages/Goals/Index.vue:46` e `Components/Modal.vue:34–56` | Confirmações nativas coexistem com diálogo próprio. Contexto, texto da ação e recuperação de foco variam. | Padronizar confirmação acessível. Identificar objeto, consequência, cancelar e estado de envio. |
| P2 medição · `resources/css/app.css:1–3` e `resources/views/app.blade.php` | O CSS compilado tem 1.202.508 bytes, cerca de 130 kB gzip local. O maior JS de distribuição ocupa cerca de 516 KiB em disco. Metronic e Tailwind coexistem. A fonte Inter depende de Bunny. | Medir cobertura por rota, distribuição de chunks e fonte indisponível. Não remover estilos sem comparar páginas. Tamanho de arquivo não mede latência. |
| P3 código · `Components/PageHeader.vue:10–18`, `app.ts` e `Pages/Dashboard.vue:199` | Kicker por vezes repete contexto, o progresso global usa outro azul e há cabeçalhos locais. “Conta Pro” e “ContaPro” coexistem. | Definir um nome e uma escala, mantendo cabeçalhos especiais apenas quando a tarefa exigir. |

**Detector Impeccable**. O comando `detect resources/js --json` produziu cinco sinais, quatro locais únicos. `Accounts/Index.vue:169` usa a cor da conta e `Accounts/Show.vue:86` destaca um resumo. A borda tem função possível nesses casos. Em `Reports/Index.vue:106` o filete no filtro concorre com o botão. Em `Goals/Index.vue:69` houve duas sinalizações da mesma paleta índigo. Não há base para reprovar o uso de índigo por si só. Centralizar esses papéis nos tokens e validar contraste.

## Revisão por página

Cada nome na coluna esquerda corresponde a um arquivo `.vue`. Create e Edit aparecem juntos quando usam o mesmo parcial. A última coluna contém propostas ou cenários a testar, sem afirmar que todos falharam.

| Páginas | Leitura atual | Próxima verificação ou ajuste |
|---|---|---|
| Welcome | Marca e mensagem de entrada em duas áreas. Sem rota de entrada ativa | Decidir o papel da página antes de investir em animação |
| Auth/Login | Alternância de senha rotulada e envio ocupado. Ação de demonstração próxima ao acesso | Hierarquia da tarefa e separação do acesso demo |
| Auth/Register | Campos sequenciais e validação inline | Antecipar requisitos e focar primeiro erro |
| Auth/ForgotPassword, Auth/ResetPassword | Recuperação e troca em passos próprios | Distinguir solicitação recebida, token vencido e reenvio |
| Auth/ConfirmPassword | Confirmação em layout de visitante | Explicar retorno à ação interrompida |
| Dashboard | Quatro indicadores, moeda, referência, pendências, gráficos e detalhes. No desktop escuro, saldo e faturas têm peso próximo | Priorizar disponível e vencimento, compactar metadados e corrigir P1 |
| Accounts/Index | Cadastro em modal, vazio orientado, limite e arquivo | Distinguir conta de cartão antes das ações e preservar foco ao arquivar |
| Accounts/Create, Accounts/Edit | AccountForm compartilhado e campos condicionais | Conferir dias de corte, vencimento e limite ausente nos dois fluxos |
| Accounts/Show | Detalhe exclusivo do cartão, compras, faturas e pagamento | Preservar ciclo e parcelas futuras com descrições extensas. Ação financeira fora de efeitos 3D |
| Agenda/Index | Calendário com seleção, navegação mensal, lista e anúncio | Diferenciar hoje, selecionado e vencido sem depender de cor. Testar muitos eventos no dia |
| Assets/Index, Assets/Create | Catálogo, busca, atualização individual e cadastro | Comunicar cotação indisponível, atraso e símbolo inválido |
| Banks/Index, Banks/Create, Banks/Edit | Identidade por iniciais e cor, formulário com prévia | Verificar contraste de cores escolhidas e explicar restrições de edição |
| Brokers/Index, Brokers/Create, Brokers/Edit | Lista compacta, vazio e formulário comum | Conferir nomes extensos e distinguir corretoras inativas |
| Budgets/Index, Budgets/Create, Budgets/Edit | Limites por categoria e edição compartilhada | Exibir excedente textual e período junto ao limite. Testar categoria indisponível |
| Categories/Index, Categories/Create, Categories/Edit | Lista e cadastro em modal ou rota | Evitar ambiguidade ao truncar hierarquias e verificar retorno de foco |
| Categories/Show | Resumo e navegação entre períodos | Tornar explícitos mês sem registros e retorno ao filtro |
| ExpectedIncomes/Index | Modal, recebimento com bloqueio por item e remoção | Separar previsão e efetivação. Anunciar a linha alterada |
| Goals/Index, Goals/Create, Goals/Edit | Progresso, restante, prazo e formulário compartilhado | Testar vencida, atingida, excedida e ausência de prazo. Identificar estimativa mensal |
| Imports/Index | Modelo, arquivo, prévia, histórico e confirmação | Destacar erros por linha e totais antes de confirmar. Revisar tabela móvel |
| Installments/Index, Installments/Create | Séries, descrição reduzida e cadastro | Mostrar parcela atual, total e fim da série sem depender de descrição truncada |
| InvestmentTransactions/Create, InvestmentTransactions/Edit | Campos variam por operação, cálculo auxiliar e bloqueio sem ativos | Oferecer caminho ao primeiro ativo e identificar bruto, líquido e taxas |
| Portfolios/Index, Portfolios/Create, Portfolios/Edit | Cartões de carteira e formulário curto | Aproximar moeda, instituição e referência temporal |
| Portfolios/Show | Posições, operações, exportação e apresentação por largura | Conferir equivalência entre tabela e celular, distinguir rendimento e aporte |
| Profile/Edit | Três parciais para identidade, senha e exclusão, com confirmação própria | Separar feedback por seção e testar cancelamento com teclado |
| Reconciliations/Index | Entrada de período, saldo declarado, arquivo e histórico | Explicar formato e divergência antes da prévia |
| Reconciliations/Show | Resumo escuro, tabelas largas e ações de confirmar ou descartar | Corrigir H1 e tornar diferenças navegáveis em tela pequena |
| Recurring/Index, Recurring/Create, Recurring/Edit | Lista, tabela e recorrência configurável | Declarar alcance da edição e distinguir evento futuro de realizado |
| Reports/Index | Exportações acima dos filtros, série mensal, categorias e alternativa textual | Em mobile aproximar exportação do período efetivo e conferir paridade com CSV |
| Transactions/Index | Atalhos, totais e filtros antecedem a lista. Na captura móvel a primeira dobra terminou nos totais | Recolher orientação de atalhos após uso. Manter busca e filtros recuperáveis |
| Transactions/Create, Transactions/Edit | Formulário comum, aviso sem conta, proteção contra envio e parcelas condicionais | Na criação sem conta, dar prioridade ao cadastro. Validar troca de tipo sem perda silenciosa |
| Trends/Index | Horizonte, teto, gráficos, tabela e marcação de mês parcial | Explicar premissas junto da projeção e revisar persistência local |

## Limites e preservação

O menu móvel devolveu foco a “Abrir menu” após Escape. Manter esse comportamento, o link de salto e o aviso `role=status` do layout. A verificação simples dos controles visíveis não detectou entradas sem associação básica de rótulo. Isso não comprova que os nomes sejam úteis.

Faltam Safari e Firefox, aparelhos reais, zoom, leitor de tela, rede lenta, contraste de todos os estados, grandes volumes, fontes carregadas e aferição das métricas de campo. Não foram executados pagamentos, exclusões, sincronização de mercado ou validação integral dos cálculos. As capturas foram temporárias. O [roteiro](redesign-roadmap.md) ordena os próximos testes.
