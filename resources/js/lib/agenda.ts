export type AgendaEvent = {
    date: string;
    kind: 'schedule' | 'installment' | 'expected_income' | 'transaction';
    type: string;
    amount: string;
    account_id: number;
    account_name: string | null;
    currency: string | null;
    category_name: string | null;
    description: string | null;
    frequency: string | null;
};
export type AgendaFilters = { month: string; currency: string; account: string; type: string };
export const isTransfer = (event: AgendaEvent) => ['transfer_in', 'transfer_out'].includes(event.type);
export const filterAgenda = (events: AgendaEvent[], filters: AgendaFilters) => events.filter(event =>
    event.date.startsWith(filters.month)
    && (!filters.currency || (filters.currency === 'unknown' ? event.currency === null : event.currency === filters.currency))
    && (!filters.account || String(event.account_id) === filters.account)
    && (!filters.type || (filters.type === 'transfer' ? isTransfer(event) : event.type === filters.type)),
);
const units = (value: string) => {
    const [integer, fraction = ''] = value.replace(/^[+-]/, '').split('.');
    return (BigInt(integer) * 10000n + BigInt(fraction.padEnd(4, '0').slice(0, 4))) * (value.startsWith('-') ? -1n : 1n);
};
const decimal = (value: bigint) => {
    const absolute = value < 0n ? -value : value;
    return `${value < 0n ? '-' : ''}${absolute / 10000n}.${String(absolute % 10000n).padStart(4, '0')}`;
};
export const summarizeAgenda = (events: AgendaEvent[]) => {
    const totals = new Map<string | null, { income: bigint; expenses: bigint; count: number; transfers: number }>();
    for (const event of events) {
        const total = totals.get(event.currency) ?? { income: 0n, expenses: 0n, count: 0, transfers: 0 };
        total.count++;
        if (isTransfer(event)) total.transfers++;
        else if (event.type === 'income') total.income += units(event.amount);
        else if (event.type === 'expense') total.expenses += units(event.amount);
        totals.set(event.currency, total);
    }
    return [...totals].sort(([a], [b]) => a === null ? 1 : b === null ? -1 : a.localeCompare(b)).map(([currency, total]) => ({ currency, income: decimal(total.income), expenses: decimal(total.expenses), count: total.count, transfers: total.transfers }));
};
export const shiftMonth = (month: string, offset: number) => {
    const [year, number] = month.split('-').map(Number);
    return new Date(Date.UTC(year, number - 1 + offset, 1)).toISOString().slice(0, 7);
};
export type CalendarDay = { date: string; number: number; available: boolean };
export const calendarDays = (month: string, from: string, to: string): (CalendarDay | null)[] => {
    const [year, number] = month.split('-').map(Number);
    const offset = (new Date(Date.UTC(year, number - 1, 1)).getUTCDay() + 6) % 7;
    const length = new Date(Date.UTC(year, number, 0)).getUTCDate();
    return Array.from({ length: Math.ceil((offset + length) / 7) * 7 }, (_, index) => {
        const day = index - offset + 1;
        if (day < 1 || day > length) return null;
        const date = `${month}-${String(day).padStart(2, '0')}`;
        return { date, number: day, available: date >= from && date <= to };
    });
};
