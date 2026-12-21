# ContaPro | Roteiro de redesign para decisão

A fase atual entrega ferramentas e diagnóstico. As fases seguintes são propostas. Nenhuma delas autoriza implementação, contratação, nova dependência ou mudança nas fórmulas.

## 1. Tornar os valores legíveis em qualquer largura

**Primeira entrega sugerida**. Limitar o piloto a Dashboard, StatCard, navegação móvel e títulos de autenticação e conciliação. Começar com comparações usando dados sintéticos idênticos. Fazer a grade responder ao conteúdo e garantir foco visível acima da barra fixa. Revisar a passagem entre modo claro e **dark mode**, incluindo gráficos, entradas nativas e contrastes.

**Aceite**. Saldo, sinal e centavos permanecem juntos mesmo com fonte indisponível. Testar 320, 360, 390, 768 e 1440 px, zoom de 200%, nomes extensos e saldos com até nove dígitos inteiros. Nenhuma colisão na barra. Um H1 visível por tarefa. Mesmos dados e ações antes e depois. Submeter as comparações para revisão antes de expandir.

## 2. Consolidar o sistema e a privacidade

Mapear tokens de Metronic e Tailwind, cabeçalhos, formulários, notificações e estados vazios. Aplicar primeiro em contas, lançamentos e relatórios. Depois cobrir cadastros, metas, orçamento e movimentações recorrentes. Revisar contrato dos adaptadores Inertia e licença dos ativos existentes antes de qualquer atualização.

- **Modo de privacidade**. Definir um estado compartilhado e a preferência por usuário. Testar ocultação desde o primeiro quadro, em valores, gráficos, dicas, títulos, leitor de tela e impressão. Antes de exportar, informar que o arquivo pode conter valores. Evitar guardar quantias para lembrar o modo.
- **Experiência móvel**. Garantir resposta imediata ao toque, preservação dos filtros ao voltar, diálogo com foco e áreas seguras. Validar teclado virtual e rolagem no Safari iOS e Chrome Android.
- **Atalhos de teclado**. Catalogar navegação e criação em uma lista acessível. Evitar comandos de uma tecla durante digitação, conflitos com o sistema, pagamentos e exclusões por atalho direto.

**Aceite**. Completar criar, corrigir erro, cancelar e reencontrar um lançamento com toque e teclado. Conferir que nenhuma quantia fica exposta na interface privada e que alternar o tema não altera filtros.

## 3. Painel e agenda

- **Dashboard personalizável**. Separar consulta de edição. Persistir apenas identificadores, ordem, visibilidade e versão do layout. Oferecer arrastar, mover por botões, anúncio de posição, desfazer e restaurar. Prototipar sem dependência e avaliar SortableJS se necessário.
- **Calendário financeiro inteligente**. Evoluir AgendaCalendar. Agrupar vencidos, hoje e próximos, oferecer lista diária, preservar data ao retornar e explicar a origem da previsão. Qualquer nova regra de alerta requer especificação de domínio.

**Aceite**. Mesma sequência lógica após recarregar, alternar tema e mudar de largura. Um bloco removido ou recém-criado não invalida preferências. Vencimento não autoriza baixa automática.

## 4. Dados e relatórios

| Recurso | Pré-condição | Demonstração de aceite |
|---|---|---|
| Gráficos financeiros animados | Paleta e política de movimento comuns no ECharts | Transições breves canceláveis, estado final direto com movimento reduzido e alternativa textual equivalente |
| Evolução patrimonial interativa | Existência de posições históricas e critérios aprovados para preço, dívida e moeda | Selecionar intervalo, identificar lacunas e conferir pontos com a fonte. Não substituir patrimônio por fluxo acumulado |
| Fluxo de caixa Sankey | Definir entradas, destinos, saldo, estornos, transferências e dupla contagem entre fatura e compra | Conciliar nós com o relatório de referência por moeda e período. Disponibilizar tabela equivalente |
| Relatórios mensais próprios | Contrato de filtros, dados e privacidade | Conferir período, moeda, totais, referência temporal e legibilidade em tela e impressão. Comparar CSV e demais formatos já suportados |

**Dependência de domínio**. Se faltar histórico ou houver divergência de conciliação, manter o gráfico indisponível e registrar a lacuna. Não sintetizar dados no cliente.

## 5. Experimentos independentes

**Simulador de crescimento patrimonial**. Definir com o responsável financeiro aportes, periodicidade, inflação, taxas, regime e arredondamento. Separar cenários dos registros reais. Exigir exemplos de referência, testes de limites e revisão das premissas antes de expor projeções. Sem escrita no livro de lançamentos.

**Cartões 3D interativos**. Testar inclinação CSS opcional e comparar com Three.js carregado sob demanda. Oferecer representação plana em dispositivos limitados ou com movimento reduzido. Dados fictícios, identificação mascarada, botões de fatura fora da cena. Descartar 3D se consumir recursos em repouso, atrasar a tarefa ou exigir gestos exclusivos.

## Controle de cada entrega

1. Reaplicar [a skill do ContaPro](../.agents/skills/contapro-design-system/SKILL.md). Registrar páginas afetadas e referências de [auditoria](visual-audit.md). Comparar capturas com fonte carregada e indisponível, dados vazios e extensos, lentidão, falha e recuperação.
2. Medir CSS e JS por rota, desempenho de rolagem e tempo de resposta no mesmo dispositivo. Como metas propostas, LCP até 2,5 s, INP até 200 ms e CLS até 0,1 no percentil 75 quando houver dados suficientes. Não confundir uma execução local com métricas de campo.
3. Em alterações futuras, executar type-check, lint e build do projeto. Cobrir mudanças comportamentais com testes relevantes. Conferir centavos, moedas, autorização, filtros e totais contra as mesmas entradas antes e depois. Preservar a configuração de investimentos.
4. Separar mudanças visuais de contratos de dados e dependências para permitir reversão por componente. Solicitar aprovação específica para serviços pagos, contas, ativos com termos pendentes ou bibliotecas novas.

**Decisão imediata recomendada**. Revisar primeiro a etapa 1 usando o [sistema visual](design-system.md). As demais dependem dos resultados de leitura, acessibilidade e desempenho do piloto.
