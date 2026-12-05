export type Subtask = { title: string; done: boolean };
export type Repeat = 'daily' | 'weekly' | 'monthly';
export type Todo = {
    id: string;
    title: string;
    date: string | null;
    list_name: string | null;
    position: number;
    subtasks: Subtask[];
    repeat: Repeat | null;
    completed_at: string | null;
};
export type TodoTarget = { date: string } | { list_name: string };
export type TodoChanges = Partial<Pick<Todo, 'title' | 'subtasks' | 'repeat'>> & {
    completed?: boolean;
};
