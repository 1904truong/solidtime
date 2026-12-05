<script setup lang="ts">
import { computed, ref } from 'vue';
import axios from 'axios';
import dayjs from 'dayjs';
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query';
import { ClipboardDocumentCheckIcon } from '@heroicons/vue/16/solid';
import AppLayout from '@/Layouts/AppLayout.vue';
import MainContainer from '@/packages/ui/src/MainContainer.vue';
import PageTitle from '@/Components/Common/PageTitle.vue';
import SecondaryButton from '@/packages/ui/src/Buttons/SecondaryButton.vue';
import TodoColumn from '@/Components/Common/Todo/TodoColumn.vue';
import type { Todo, TodoChanges, TodoTarget } from '@/Components/Common/Todo/types';
import { getCurrentOrganizationId } from '@/utils/useUser';
import { useCurrentTimeEntryStore } from '@/utils/useCurrentTimeEntry';
import { useNotificationsStore } from '@/utils/notification';

type View = 'day' | 'week' | 'lists';

const view = ref<View>('day');
const date = ref(dayjs().format('YYYY-MM-DD'));
const newList = ref('');
const draftLists = ref<string[]>([]);
const fileInput = ref<HTMLInputElement | null>(null);
const queryClient = useQueryClient();
const { handleApiRequestNotifications } = useNotificationsStore();
const timer = useCurrentTimeEntryStore();

const url = (path = '') => `/api/v1/organizations/${getCurrentOrganizationId()}/todos${path}`;

// Monday to Sunday of the selected date
const days = computed(() => {
    const selected = dayjs(date.value || undefined);
    if (view.value === 'day') return [selected.format('YYYY-MM-DD')];
    const monday = selected.subtract((selected.day() + 6) % 7, 'day');
    return Array.from({ length: 7 }, (_, i) => monday.add(i, 'day').format('YYYY-MM-DD'));
});

const range = computed(() =>
    view.value === 'lists' ? {} : { start: days.value[0], end: days.value.at(-1) }
);

const { data, isLoading } = useQuery({
    queryKey: computed(() => ['todos', getCurrentOrganizationId(), range.value]),
    queryFn: async () =>
        (await axios.get<{ data: Todo[] }>(url(), { params: range.value })).data.data,
});
const todos = computed(() => data.value ?? []);

const columns = computed(() => {
    if (view.value === 'lists') {
        const names = new Set([...todos.value.map((t) => t.list_name ?? ''), ...draftLists.value]);
        return [...names].map((name) => ({
            key: `list:${name}`,
            title: name,
            target: { list_name: name } as TodoTarget,
            todos: todos.value.filter((t) => t.list_name === name),
        }));
    }
    return days.value.map((day) => ({
        key: `day:${day}`,
        title: dayjs(day).format('ddd, D MMM'),
        target: { date: day } as TodoTarget,
        todos: todos.value.filter((t) => t.date === day),
    }));
});

const { mutateAsync: send } = useMutation({
    mutationFn: (request: () => Promise<unknown>) =>
        handleApiRequestNotifications(request, undefined, 'Failed to save task'),
    onSettled: () => queryClient.invalidateQueries({ queryKey: ['todos'] }),
});

const add = (target: TodoTarget, title: string) =>
    send(() => axios.post(url(), { title, ...target }));
const reorder = (target: TodoTarget, ids: string[]) =>
    send(() => axios.put(url('/reorder'), { ids, ...target }));
const update = (todo: Todo, changes: TodoChanges) =>
    send(() => axios.put(url(`/${todo.id}`), changes));
const remove = (todo: Todo) => send(() => axios.delete(url(`/${todo.id}`)));
const carryOver = () =>
    send(() => axios.post(url('/carry-over'), { date: dayjs().format('YYYY-MM-DD') }));

function addList() {
    const name = newList.value.trim();
    if (name && !draftLists.value.includes(name)) draftLists.value.push(name);
    newList.value = '';
}

async function importBackup(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    await send(async () => {
        const backup = JSON.parse(await file.text());
        await axios.post(url('/import'), {
            todoLists: backup.todoLists,
            customTodoListIds: backup.customTodoListIds,
        });
    });
    input.value = '';
}

// Stops a running timer first, then tracks time with the task title as description
async function track(todo: Todo) {
    if (timer.isActive) {
        await timer.setActiveState(false);
    }
    timer.$reset();
    timer.currentTimeEntry.description = todo.title;
    await timer.setActiveState(true);
}
</script>

<template>
    <AppLayout title="Daily Tasks" data-testid="daily_tasks_view">
        <MainContainer
            class="py-5 border-b border-default-background-separator flex flex-wrap gap-3 justify-between items-center">
            <PageTitle :icon="ClipboardDocumentCheckIcon" title="Daily Tasks"></PageTitle>
            <div class="flex flex-wrap items-center gap-2">
                <select
                    v-model="view"
                    aria-label="View"
                    class="rounded-lg bg-card-background border-input-border text-text-primary text-sm">
                    <option value="day">Day</option>
                    <option value="week">Week</option>
                    <option value="lists">My lists</option>
                </select>
                <template v-if="view !== 'lists'">
                    <SecondaryButton @click="date = dayjs().format('YYYY-MM-DD')"
                        >Today</SecondaryButton
                    >
                    <input
                        v-model="date"
                        type="date"
                        aria-label="Date"
                        class="rounded-lg bg-card-background border-input-border text-text-primary text-sm" />
                    <SecondaryButton @click="carryOver">Move unfinished to today</SecondaryButton>
                </template>
                <SecondaryButton @click="fileInput?.click()">Import WeekToDo</SecondaryButton>
                <input
                    ref="fileInput"
                    type="file"
                    accept=".wtdb,application/json"
                    aria-label="WeekToDo backup file"
                    class="hidden"
                    @change="importBackup" />
            </div>
        </MainContainer>
        <MainContainer class="py-5">
            <form
                v-if="view === 'lists'"
                class="flex gap-2 pb-4 max-w-md"
                @submit.prevent="addList">
                <input
                    v-model="newList"
                    maxlength="100"
                    aria-label="New list name"
                    placeholder="New list name"
                    class="flex-1 rounded-lg bg-card-background border-input-border text-text-primary text-sm" />
                <SecondaryButton type="submit">Add list</SecondaryButton>
            </form>
            <p v-if="isLoading" class="text-sm text-text-tertiary">Loading…</p>
            <div
                v-else
                class="grid gap-4"
                :class="{
                    'max-w-3xl': view === 'day',
                    'grid-cols-1 md:grid-cols-2 xl:grid-cols-4 2xl:grid-cols-7': view === 'week',
                    'grid-cols-1 md:grid-cols-2 xl:grid-cols-4': view === 'lists',
                }">
                <TodoColumn
                    v-for="column in columns"
                    :key="column.key"
                    :title="column.title"
                    :todos="column.todos"
                    @add="(title) => add(column.target, title)"
                    @reorder="(ids) => reorder(column.target, ids)"
                    @update="update"
                    @remove="remove"
                    @track="track" />
            </div>
        </MainContainer>
    </AppLayout>
</template>
