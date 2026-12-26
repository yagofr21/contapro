export type KpiViewData = { name: string; headline: string; percent: string | null; bar: number | null; notes: string[]; reason: string | null; source: string };
export type TrailDay = { day: string; date: string; state: 'done' | 'planned' | 'free' | 'off'; today: boolean };
export type Recorder = { id: number; label: string; highlight: boolean; is_sum: boolean; adds_up: boolean; unit: string };
export type Step = { id: number; title: string; done: boolean };
export type Track = { id: number; name: string; color: string; year: number; active: boolean };
export type GoalCard = {
    id: number; title: string; commitment: string; type: string; status: string; status_label: string; paused: boolean;
    starts_on: string; ends_on: string; state: 'complete' | 'measure' | 'milestone' | 'done' | 'idle'; hint: string;
    can_complete: boolean; milestone: { id: number; title: string } | null; trail: TrailDay[]; primary: KpiViewData;
    recorders: Recorder[]; steps: Step[];
};
export type ChartData = {
    kind: 'bars' | 'line' | 'range'; labels: string[]; actual: (string | null)[]; planned: (string | null)[];
    actualLabel: string; plannedLabel: string | null; min: string | null; max: string | null; unit: string; summary: string;
};
export type Choice = { value: string; label: string };
export type KpiOptions = {
    methods: (Choice & { source: string; primary: boolean })[]; roles: Choice[]; units: Choice[]; periods: Choice[];
    distributions: Choice[]; schedules: Choice[]; currencies: string[]; fields: Record<string, string>;
};
export type KpiTemplate = {
    name: string; method: string; role: string; unit: string; unit_label: string; period: string; is_primary: boolean;
    day_aggregation: string; aggregation: string; currency: string | null; distribution: string;
};
export type KpiForm = KpiTemplate & { key: string; target: string; initial: string; range_min: string; range_max: string; financial_goal_id: number | null };
export type GoalType = { id: number; name: string; description: string; fields: string[]; kpi_templates: KpiTemplate[]; is_active?: boolean };
export type FinancialGoalOption = { id: number; name: string; currency: string };
export type Undo = { key: string; message: string; method: 'delete' | 'patch'; url: string; data: Record<string, boolean> };
export type Errors = Record<string, string | undefined>;
