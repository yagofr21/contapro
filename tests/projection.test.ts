import { test } from 'node:test';
import assert from 'node:assert/strict';
import { decimalMoney, estimateGoal, simulateForecast, type FinancialForecast, type ForecastMonth } from '../resources/js/lib/projections.ts';

const month = (partial: boolean, balance: string) => ({
    partial, balance, income: partial ? '0' : '3000', income_estimate: partial ? '0' : '2500',
    variable: partial ? '0' : '1500', expenses: partial ? '0' : '2500',
}) as ForecastMonth;

test('scenarios preserve the baseline and apply monthly savings across all requested horizons', () => {
    const forecast = {
        opening_balance: '2000.0000', average_income: '3000.0000', average_expenses: '2500.0000',
        months: Array.from({ length: 13 }, (_, index) => month(index === 0, String(2000 + 500 * index))),
    } as FinancialForecast;
    const original = structuredClone(forecast);
    for (const horizon of [3, 6, 9, 12]) {
        const simulated = simulateForecast(forecast, horizon, '3000', '2500', '200');
        assert.equal(simulated.length, horizon + 1);
        assert.equal(simulated[horizon].month.balance, String(2000 + 500 * horizon));
        assert.equal(decimalMoney(simulated[horizon].balance), `${2000 + 700 * horizon}.0000`);
    }
    assert.deepEqual(forecast, original);
});

test('a spending reduction stops at variable expenses and leaves commitments intact', () => {
    const forecast = {
        opening_balance: '-200.0000', average_income: '3000.0000', average_expenses: '2500.0000',
        months: [month(true, '-200'), month(false, '300')],
    } as FinancialForecast;
    const [partial, full] = simulateForecast(forecast, 1, '3200', '2500', '5000');
    assert.equal(decimalMoney(partial.balance), '-200.0000');
    assert.equal(decimalMoney(full.expenses), '1000.0000');
    assert.equal(decimalMoney(full.balance), '2000.0000');
});
test('goals round up months and reject zero or negative contributions', () => {
    assert.equal(estimateGoal(8000, 500), 16);
    assert.equal(estimateGoal(8000, 700), 12);
    assert.equal(estimateGoal(8000, 0), null);
    assert.equal(estimateGoal(8000, -50), null);
    assert.equal(estimateGoal(0, 0), 0);
});
