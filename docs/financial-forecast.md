# Tendências e projeção de caixa

Tendências e Olhe para a frente leem o mesmo calendário mensal. O primeiro mês mostra
somente o saldo e os eventos restantes na data local do usuário. O horizonte começa no
próximo mês completo. O saldo inicial soma caixa, contas correntes e poupanças com saldo
apurado até a data de referência, na moeda selecionada.

## Histórico e estimativas

- A janela de 3, 6 ou 12 meses termina no último dia do mês anterior. A cobertura inicia
  no primeiro mês completo disponível e conserva os meses sem movimentos no divisor.
- Compras e parcelas de cartão compõem as despesas históricas. Pagamentos de fatura e
  transferências próprias ficam fora da receita e da despesa. Entradas no cartão são
  tratadas como estornos pela consulta de cartões. Estornos identificados nas contas de
  caixa ficam fora da média de receita e entram como crédito no fluxo de caixa quando agendados.
- A classificação no formulário permite identificar lançamentos recorrentes, extraordinários
  e estornos. O agendador marca as novas ocorrências recorrentes. Lançamentos legados
  sem marcação entram nas estimativas quando não têm vínculo com um parcelamento.
  Duas linhas iguais podem representar movimentos distintos. A projeção mantém as duas.
  O cancelamento segue o modelo existente de remoção do lançamento ou da agenda.
- O calendário inclui recorrências, parcelas, lançamentos futuros e receitas a receber
  da Agenda. Receitas e despesas avulsas confirmadas substituem a parcela equivalente
  da estimativa da mesma categoria e mês. No mês em andamento, a estimativa é proporcional
  aos dias restantes e limitada à diferença entre a média e o já realizado na categoria.
- Recorrências e parcelas identificadas são projetadas pelas datas contratadas. Valores
  extraordinários cadastrados entram em seu mês específico e ficam fora das estimativas
  recorrentes por histórico.

## Indicadores e cenários

- Em Tendências, o comprometido é a soma de recorrências e parcelas. A margem da renda
  desconta também despesas avulsas agendadas e variáveis estimadas. Os percentuais de
  comprometimento dividem a mesma soma de compromissos pela receita prevista ou pelo teto
  informado. O teto fica no navegador, por usuário e moeda.
- Em Olhe para a frente, o saldo mensal soma as entradas e subtrai as saídas ao saldo
  anterior. O caixa usa o vencimento das faturas abertas e a data dos pagamentos registrados
  no futuro. Valores já pagos são abatidos. Quando há pagamento futuro cadastrado as
  despesas de cartão entram pelo pagamento e pelo saldo remanescente da fatura.
- Para próximos alívios, um parcelamento de conta comum segue as datas de materialização.
  Em cartões, são consideradas as parcelas com valor em aberto e os respectivos vencimentos
  de fatura. O alívio indica a redução dos compromissos mensais após o último vencimento.
- Receita e despesa editadas geram diferenças sobre as médias apresentadas e ajustam
  as estimativas dos meses completos. A redução incide sobre a despesa variável estimada
  e fica limitada ao valor disponível nessa parcela. Os dois cenários compartilham o saldo
  inicial e os compromissos confirmados. As alterações da simulação ficam no navegador e
  não são gravadas nos lançamentos.
- O backend acumula valores com BCMath. Parcelas seguem a regra do último pagamento
  absorver a diferença de centavos. A simulação acumula em unidades inteiras de quatro
  casas decimais.

O caso de seis meses com saldo inicial de R$ 3.255,19, receita de R$ 2.049,11,
despesa de R$ 2.776,64 e redução zero resulta em −R$ 1.109,99. O valor resulta da soma
do saldo inicial com seis resultados de −R$ 727,53.
