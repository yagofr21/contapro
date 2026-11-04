import { test } from 'node:test';
import assert from 'node:assert/strict';
import { calendarDays, filterAgenda, summarizeAgenda, shiftMonth } from '../resources/js/lib/agenda.ts';
import type { AgendaEvent } from '../resources/js/lib/agenda.ts';
const event = (values: Partial<AgendaEvent>): AgendaEvent => ({ date: '2026-10-26', kind: 'transaction', type: 'expense', amount: '10.0000', account_id: 1, account_name: 'Conta', currency: 'BRL', category_name: null, description: null, frequency: null, ...values });
test('agenda filters month, currency, account and financial direction independently', () => {
    const rows = [event({}), event({ date: '2026-11-01' }), event({ currency: 'USD' }), event({ account_id: 2 }), event({ type: 'transfer_out' }), event({ type: 'income' })];
    assert.deepEqual(filterAgenda(rows, { month: '2026-10', currency: 'BRL', account: '1', type: 'expense' }), [rows[0]]);
    assert.equal(filterAgenda(rows, { month: '2026-10', currency: '', account: '', type: 'transfer' }).length, 1);
    assert.equal(filterAgenda([event({currency: null})], {month: '2026-10', currency: 'unknown', account: '', type: ''}).length, 1);
});
test('agenda totals preserve precision, separate currencies and exclude both transfer legs', () => {
    const result = summarizeAgenda([event({ type: 'income', amount: '999999999999999.9999' }), event({ type: 'income', amount: '0.0001' }), event({ amount: '0.1000' }), event({ type: 'transfer_in', amount: '500' }), event({ type: 'transfer_out', amount: '500' }), event({ currency: 'USD', type: 'income', amount: '20' }), event({ currency: null, amount: '3' })]);
    assert.deepEqual(result, [
        { currency: 'BRL', income: '1000000000000000.0000', expenses: '0.1000', count: 5, transfers: 2 },
        { currency: 'USD', income: '20.0000', expenses: '0.0000', count: 1, transfers: 0 },
        { currency: null, income: '0.0000', expenses: '3.0000', count: 1, transfers: 0 },
    ]);
});
test('calendar uses Monday first, leap days and a real availability window', () => {
    const october = calendarDays('2026-10', '2026-10-26', '2026-12-25');
    assert.equal(october.length, 35);
    assert.equal(october[3]?.date, '2026-10-01');
    assert.equal(october[3]?.available, false);
    assert.equal(october[28]?.date, '2026-10-26');
    assert.equal(october[28]?.available, true);
    assert.equal(calendarDays('2028-02', '2028-02-01', '2028-02-29').filter(day => day?.available).length, 29);
    assert.equal(shiftMonth('2026-12', 1), '2027-01');
    assert.equal(shiftMonth('2026-01', -1), '2025-12');
});
