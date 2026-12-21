# ContaPro | Sistema de interface financeira

Proposta para revisão · 20/12/2026 · Nenhuma mudança visual aplicada.

A pergunta que organiza o produto é “Quanto posso usar hoje e o que já está comprometido?”. Na tela inicial, enfatizar o saldo, a data de cálculo e a moeda. Logo depois, mostrar o compromisso mais próximo e o caminho até sua composição. Manter o histórico disponível sem exigir leitura de gráficos para tomar uma decisão.

## Identidade e composição

Preservar o símbolo local `/images/contapro/icon.svg` e usar **ContaPro** no texto. Reservar o azul-marinho para a navegação e para um único indicador principal. Usar um acento menta para localizar a seleção e índigo para ações. As superfícies secundárias têm pouco relevo. A assinatura dos relatórios é o mesmo cabeçalho do painel, com mês, moeda, linha de referência e uma frase factual sobre o período. Evitar ilustrações decorativas junto a valores e comandos.

A base atual está em `resources/css/app.css`. O documento histórico `ui-audit/DESIGN-SYSTEM.md` descreve outra paleta. A tabela abaixo é uma convenção de uso proposta a partir do código atual. Os pares novos precisam de validação nos componentes.

| Papel | Claro | Escuro | Uso |
|---|---|---|---|
| Fundo | #F4F6FA | #0B1220 | Área de trabalho |
| Superfície / elevada | #FFFFFF / #FFFFFF | #111D30 / #1E293B | Cartões e diálogos |
| Texto principal / apoio | #17243D / #526078 | #F1F5F9 / #CBD5E1 | Informação e contexto |
| Botão principal | #465FFF com branco | #465FFF com branco | Uma ação principal por região |
| Link | #3549D1 | #9BAEFF | Sublinhar no corpo de texto |
| Seleção em marinho | #20D5B0 com #101C35 | idem | Destino ativo com ícone e estado acessível |
| Entrada / saída | #047857 / #BE123C | #6EE7B7 / #FDA4AF | Acompanhar com nome e sinal |
| Atenção | #92400E | #FCD34D | Declarar motivo e vencimento |

Branco sobre #465FFF dá aproximadamente 4,84:1. Em cada combinação real, testar contraste de texto comum ≥ 4,5:1, texto grande e limites essenciais ≥ 3:1. Uma borda decorativa clara não basta para identificar um campo. Seguir [WCAG 2.2](https://www.w3.org/TR/WCAG22/). Validar também seleção, foco e erro. Compartilhar a paleta com `resources/js/lib/chartTheme.ts` e o estado de tema do layout. Evitar uma terceira fonte de verdade entre Tailwind e Metronic.

- **Tipografia**. Inter, system-ui e sans-serif. H1 entre 28 e 36 px, H2 entre 18 e 22, corpo de 14 a 16, metadados de 13. Nos campos móveis preferir 16. Usar peso 600 para valores, algarismos tabulares e alinhamento à direita em colunas. Deixar o conteúdo definir a largura mínima antes de criar colunas.
- **Ritmo**. Intervalos de 4, 8, 12, 16, 24 e 32 px. Margens de 16 px no celular, 24 no tablet e 32 no desktop. Controles com raio de 10 px e altura alvo de 44 px. Cartões com raio de 16 px. Grupos de campos separados por 24 px.
- **Adaptação**. Começar com uma coluna. Admitir duas ou quatro quando o maior valor de teste couber. Se faltar espaço, mover a moeda para uma linha identificada e preservar sinal, inteiro e centavos juntos. Não abreviar um total para resolver falta de espaço. Em tabelas largas, usar lista equivalente ou região de rolagem identificada. Garantir foco acima da barra inferior e do teclado virtual.
- **Movimento**. Propor 120–180 ms para foco de seleção e 180–240 ms para painéis. Animar opacidade e deslocamento curto, cancelar transições antigas ao refiltrar. Com movimento reduzido, apresentar diretamente o estado final, inclusive em ECharts e 3D. Anunciar apenas o resultado final.

## Contratos de componentes e conteúdo

| Situação | Composição e critério de aceite |
|---|---|
| Cabeçalho | `PageHeader` com H1 da tarefa, subtítulo que esclareça o escopo e ação principal. Omitir a linha de categoria quando repetir o menu. |
| Resumo | `StatCard` com rótulo, valor completo, período e origem. `BalanceComposition` explica o disponível. Exibir a previsão em segundo plano e com horizonte. |
| Contas e cartões | Nome, instituição e moeda antes das ações. Limite disponível separado de saldo. `CreditCardLimit` distingue ausência de limite e excesso. `CardPaymentForm` mostra origem, destino, valor e situação. Oferecer versão plana do cartão e ocultar dados identificadores. |
| Movimentações | `MoneyInput` e apresentação via `lib/format.ts`. Distinguir realizado, previsto, vencido, cancelado e transferência somente se o domínio fornecer esse estado. Nome e sinal acompanham a cor. |
| Metas e calendário | Mostrar realizado, restante, data e ritmo quando conhecido. Barra com texto equivalente. Disponibilizar lista de eventos do dia, destaque de hoje e seleção distinta. Nunca presumir pagamento por vencimento. |
| Investimentos | Exibir posição, moeda e data da última cotação. Diferenciar aporte de rendimento. Mostrar lacunas da série. Simulação em espaço separado, com premissas visíveis e sem gravar lançamentos. |
| Gráficos | Linha para estoque ao longo do tempo, barras para fluxo por período, lista ordenada para categorias. Sankey só com origens e destinos reconciliados na mesma moeda. Exibir resumo e dados equivalentes em tabela, legenda textual, unidade e intervalo. Dicas por foco e toque. |
| Relatório mensal | Identidade, intervalo, moeda, data de geração, síntese, composição, detalhamento e metodologia. Conferir totais e filtros contra exportação. Evitar dividir uma linha entre páginas impressas. |
| Edição | Reutilizar os mesmos formulários em rota e modal. Associar rótulo, dica e erro. Levar o foco ao primeiro campo inválido. Explicar consequências antes de excluir e devolver foco ao acionador. |

**Exemplo de leitura fictícia.** Em vez de dois saldos sem contexto, apresentar “Disponível hoje · BRL”, “R$ 1.234,56”, “Previsto em 30 dias · R$ 980,00” e a ação “Entenda este valor”. Com privacidade ativa, manter as datas e substituir ambos os valores por “Valor oculto”. Uma série indisponível recebe “Sem histórico para este período”. Zero continua sendo um valor.

**Estados compartilhados.** No primeiro acesso, orientar a ação inicial com `EmptyState`. Com filtro vazio, oferecer limpar filtros. Em atualização, indicar a região ocupada, preservar a altura e identificar dados anteriores. Em falha, explicar como repetir sem perder edição. Em sucesso, usar o aviso do layout e atualizar a região relevante. Para operação sensível, confirmar o resultado também no conteúdo persistente. Não revelar quantias por dica, texto alternativo, gráfico, anúncio ou impressão em modo privado. A máscara visual não altera autorização ou armazenamento do servidor.

## Referências estudadas

Leitura de materiais públicos dos produtos. As decisões abaixo são interpretações próprias para o ContaPro. Nenhum ativo, texto de marca ou tela foi incorporado.

| Referência | Prática observada | Tradução para o ContaPro |
|---|---|---|
| [Nubank](https://nubank.com.br/nu/caixinhas) | Organização por finalidade | Dar nome e prazo às metas, com progresso compreensível |
| [Inter](https://blog.inter.co/super-extrato-inter) | Exploração do extrato | Conectar resumo e lançamentos preservando filtros |
| [Revolut](https://www.revolut.com/en-PL/ways-to-bank/mobile-banking/) | Personalização da tela inicial | Permitir escolher blocos e restaurar a organização |
| [Wise](https://wise.com/help/articles/2978074/what-are-jars-and-how-can-i-keep-money-in-them) | Separação de reservas e moedas | Manter a moeda visível e explicar disponibilidade |
| [Monarch Money](https://help.monarch.com/hc/en-us/articles/360058127551-Customizing-Your-Dashboard) | Reordenação de widgets | Separar edição do painel da consulta diária |
| [Copilot Money](https://help.copilot.money/en/articles/6045480-dashboard-tab-overview) | Gastos em contexto e revisão | Priorizar pendências acionáveis acima do histórico |
| [YNAB](https://support.ynab.com/how-to-use-targets-rk5kkI9ks) | Metas ligadas ao tempo | Mostrar o que falta e até quando |
| [Stripe Dashboard](https://docs.stripe.com/dashboard/search) | Busca com filtros | Tornar período, tipo e situação recuperáveis |
| [Linear](https://linear.app/changelog/2019-05-09-first-time-user-experience) | Descoberta de comandos | Oferecer atalhos pesquisáveis e caminho de toque equivalente |

Antes de aprovar componentes, aplicar a [skill local](../.agents/skills/contapro-design-system/SKILL.md) e os critérios do [roteiro](redesign-roadmap.md).
