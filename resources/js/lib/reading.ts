/** Duração curta em horas e minutos. Zero vira um travessão, porque significa ausência de medição. */
export const formatDuration = (ms: number) => {
    if (ms <= 0) return '—';
    if (ms < 60000) return '< 1 min';
    const minutes = Math.floor(ms / 60000);
    const hours = Math.floor(minutes / 60);
    if (!hours) return `${minutes} min`;
    return minutes % 60 ? `${hours} h ${minutes % 60} min` : `${hours} h`;
};

export const plural = (count: number, one: string, many: string) => `${count.toLocaleString('pt-BR')} ${count === 1 ? one : many}`;

export const longDate = (value: string, options: Intl.DateTimeFormatOptions = { weekday: 'long', day: 'numeric', month: 'long' }) => {
    const text = new Intl.DateTimeFormat('pt-BR', { ...options, timeZone: 'UTC' }).format(new Date(`${value}T00:00:00Z`));
    return text.charAt(0).toUpperCase() + text.slice(1);
};
