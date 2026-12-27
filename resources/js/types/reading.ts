export type BookCard = {
    id: number; title: string; cover: string | null; shelf: string; shelf_label: string; percent: number | null; approximate: boolean;
    ms: number; highlights: number; last_read: number; finished: { year: number; date: string | null; estimated: boolean } | null;
};
export type BookDetail = BookCard & { full_title: string; page: number; total_pages: number | null };
export type ReadingGoal = { year: number; minutes: number | null; books: number | null; finished: number; estimated: number; hits: number; measured: number };
export type HistoryBook = { key: number | string; id: number | null; title: string; ms: number; highlights: number; notes: number };
export type HistoryDay = { date: string; ms: number; books: (HistoryBook & { kindle_ms: number; manual_ms: number })[] };
