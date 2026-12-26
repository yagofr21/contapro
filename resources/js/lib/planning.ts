import type { KpiForm, KpiTemplate } from '@/types/planning';

/** `crypto.randomUUID` só existe em contexto seguro; o app também roda em http na rede local. */
export function uuid(): string {
    if (typeof crypto.randomUUID === 'function') return crypto.randomUUID();
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = [...bytes].map(byte => byte.toString(16).padStart(2, '0')).join('');
    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

export const editableKpi = (template: KpiTemplate): KpiForm => ({
    ...template, key: uuid(), target: '', initial: '', range_min: '', range_max: '', financial_goal_id: null,
});

export const blankKpi = (): KpiForm => editableKpi({
    name: '', method: 'sum', role: 'result', unit: 'count', unit_label: 'itens', period: 'goal', is_primary: false,
    day_aggregation: 'last', aggregation: 'average', currency: null, distribution: 'none',
});

export const shortDate = (value: string) => `${value.slice(8, 10)}/${value.slice(5, 7)}`;
