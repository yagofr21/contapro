export const panels = {
    activity: 'Fluxo e próximos lançamentos',
    details: 'Movimentações e categorias',
    accounts: 'Contas',
    commitments: 'Cartões e receitas futuras',
    forecast: 'Projeção de despesas',
    wealth: 'Evolução patrimonial simulada',
};

export type Panel = keyof typeof panels;
export const defaultOrder = Object.keys(panels) as Panel[];

export function readLayout(raw: string | null) {
    const defaults = { order: [...defaultOrder], hidden: [] as Panel[] };
    if (!raw) return defaults;
    try {
        const saved = JSON.parse(raw);
        const valid = (value: unknown): Panel[] => Array.isArray(value)
            ? [...new Set(value.filter(key => defaultOrder.includes(key)))] : [];
        return {
            order: [...new Set([...valid(saved.order), ...defaultOrder])],
            hidden: valid(saved.hidden),
        };
    } catch {
        return defaults;
    }
}

export function reorder(order: Panel[], key: Panel, index: number) {
    if (!order.includes(key) || index < 0 || index >= order.length) return order;
    const next = order.filter(item => item !== key);
    next.splice(index, 0, key);
    return next;
}
