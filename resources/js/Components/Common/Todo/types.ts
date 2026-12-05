export type Subtask = { title: string; done: boolean };
export type Repeat = 'daily' | 'weekly' | 'monthly';
export const todoColors = {
    red: '#ed544b',
    orange: '#f97316',
    yellow: '#f9d54a',
    green: '#22c55e',
    blue: '#3b82f6',
    purple: '#8b5cf6',
    pink: '#ed56a1',
    gray: '#6b7280',
} as const;
export type TodoColor = keyof typeof todoColors;
export type TodoList = { id: string; name: string };
export type Todo = {
    id: string;
    title: string;
    date: string | null;
    list_name: string | null;
    position: number;
    subtasks: Subtask[];
    repeat: Repeat | null;
    notes: string | null;
    time: string | null;
    remind: boolean;
    color: TodoColor | null;
    completed_at: string | null;
};
export type TodoTarget = { date: string } | { list_name: string };
export type TodoChanges = Partial<
    Pick<Todo, 'title' | 'subtasks' | 'repeat' | 'notes' | 'time' | 'remind' | 'color'>
> & {
    completed?: boolean;
};
