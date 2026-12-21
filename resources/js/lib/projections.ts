export type ForecastDetail = { description: string | null; category: string; amount: string; kind: string; date: string | null };
export type ForecastMonth = {
    month: string; partial: boolean; income: string; trend_income: string; refunds: string; income_estimate: string; expenses: string; net: string; balance: string;
    invoice: string; recurring: string; installments: string; committed: string; scheduled: string; variable: string;
    trend_expenses: string; margin: string; commitment_percentage: string | null; details: ForecastDetail[];
};
export type FinancialForecast = {
    currency: string; as_of: string; history_window: number; history_count: number; history_start: string | null; history_end: string;
    average_income: string; average_expenses: string; extraordinary_income: string; extraordinary_expenses: string;
    expense_history: { recurring: string; installments: string; variable: string; extraordinary: string };
    opening_balance: string; months: ForecastMonth[];
    reliefs: { id: number; description: string | null; amount: string; total: number; paid: number; remaining: number; card: boolean; next_date: string; ends_on: string; month: string; outstanding: string }[];
    history: Record<string, { income: string; expenses: string; expense_percentage: string | null }>;
};

export const moneyUnits = (value: string): bigint => {
    const [integer, fraction = ''] = value.replace(/^-/, '').split('.');
    const magnitude = BigInt(integer || '0') * 10000n + BigInt(fraction.padEnd(4, '0').slice(0, 4));
    return value.startsWith('-') ? -magnitude : magnitude;
};

export const decimalMoney = (units: bigint): string => {
    const magnitude = units < 0n ? -units : units;
    return `${units < 0n ? '-' : ''}${magnitude / 10000n}.${String(magnitude % 10000n).padStart(4, '0')}`;
};

export const validMoney = (value: string): boolean => /^\d{1,15}(?:\.\d{1,4})?$/.test(value);
const nonnegative = (value: bigint) => value < 0n ? 0n : value;

export function simulateForecast(forecast: FinancialForecast, horizon: number, income: string, expenses: string, reduction: string) {
    const incomeDelta = validMoney(income) ? moneyUnits(income) - moneyUnits(forecast.average_income) : 0n;
    const expenseDelta = validMoney(expenses) ? moneyUnits(expenses) - moneyUnits(forecast.average_expenses) : 0n;
    const cut = validMoney(reduction) ? moneyUnits(reduction) : 0n;
    let balance = moneyUnits(forecast.opening_balance);
    return forecast.months.slice(0, horizon + 1).map(month => {
        const baselineVariable = moneyUnits(month.variable);
        const variable = month.partial ? baselineVariable : nonnegative(baselineVariable + expenseDelta - cut);
        const savings = baselineVariable - variable;
        const projectedIncome = month.partial ? moneyUnits(month.income) : moneyUnits(month.income) - moneyUnits(month.income_estimate)
            + nonnegative(moneyUnits(month.income_estimate) + incomeDelta);
        const projectedExpenses = moneyUnits(month.expenses) - savings;
        balance += projectedIncome - projectedExpenses;
        return { month, balance, savings, income: projectedIncome, expenses: projectedExpenses };
    });
}

export const estimateGoal = (remaining: number, contribution: number): number | null => remaining <= 0 ? 0 : contribution > 0 ? Math.ceil(remaining / contribution) : null;

/** Annual samples in fixed-point units. Round monthly interest to four decimal places. */
export function projectWealth(position: string, deposit: string, monthlyBasisPoints: number, years: number) {
    let balance = moneyUnits(position);
    const contribution = moneyUnits(deposit);
    const yearly = [balance];
    for (let month = 1; month <= years * 12; month++) {
        const interest = (nonnegative(balance) * BigInt(monthlyBasisPoints) + 5000n) / 10000n;
        balance += contribution + interest;
        if (month % 12 === 0) yearly.push(balance);
    }
    return yearly;
}

export function reportFlows(income: string, expenses: string, net: string) {
    const incoming = moneyUnits(income);
    const outgoing = moneyUnits(expenses);
    const difference = moneyUnits(net);
    if (incoming < 0n || outgoing < 0n || incoming - outgoing !== difference) return [];
    return [
        { source: 'Receitas', target: 'Fluxo', units: incoming },
        { source: 'Déficit', target: 'Fluxo', units: -difference },
        { source: 'Fluxo', target: 'Despesas', units: outgoing },
        { source: 'Fluxo', target: 'Sobra', units: difference },
    ].filter(item => item.units > 0n);
}
