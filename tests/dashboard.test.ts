import { test } from 'node:test';
import assert from 'node:assert/strict';
import { defaultOrder, readLayout, reorder } from '../resources/js/lib/dashboard.ts';
import { projectWealth, reportFlows } from '../resources/js/lib/projections.ts';

test('a saved dashboard preserves valid choices and restores new widgets', () => {
    const layout = readLayout('{"order":["details","invalid","details"],"hidden":["accounts","old"]}');
    assert.deepEqual(layout.hidden, ['accounts']);
    assert.equal(layout.order[0], 'details');
    assert.deepEqual([...layout.order].sort(), [...defaultOrder].sort());
    assert.deepEqual(readLayout('{').order, defaultOrder);
    assert.deepEqual(reorder(layout.order, 'details', 1), defaultOrder);
    assert.deepEqual(reorder(defaultOrder, 'activity', -1), defaultOrder);
});

test('scenario adds deposits after interest and never charges interest on debt', () => {
    assert.deepEqual(projectWealth('-100', '5', 100, 1), [-1000000n, -400000n]);
    assert.deepEqual(projectWealth('10', '1.25', 0, 2), [100000n, 250000n, 400000n]);
    assert.deepEqual(projectWealth('100', '0', 100, 1), [1000000n, 1126825n]);
    assert.deepEqual(projectWealth('0', '100', 100, 1), [0n, 12682502n]);
});

test('cash flow reconciles surplus, deficit and fractional amounts, skipping inconsistent series', () => {
    const flows = reportFlows('100.0001', '60', '40.0001');
    assert.equal(flows.find(item => item.target === 'Sobra')?.units, 400001n);
    assert.equal(reportFlows('0', '1', '-1')[0].source, 'Déficit');
    assert.equal(reportFlows('1', '1', '0').length, 2);
    assert.deepEqual(reportFlows('1', '2', '2'), []);
    assert.deepEqual(reportFlows('0', '0', '0'), []);
    assert.deepEqual(reportFlows('-1', '1', '-2'), []);
});
