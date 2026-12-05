<script setup lang="ts">
import { computed, ref } from 'vue';
import 'dayjs/locale/vi';
import axios from 'axios';
import dayjs from 'dayjs';
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query';
import { ClipboardDocumentCheckIcon } from '@heroicons/vue/16/solid';
import AppLayout from '@/Layouts/AppLayout.vue';
import MainContainer from '@/packages/ui/src/MainContainer.vue';
import PageTitle from '@/Components/Common/PageTitle.vue';
import SecondaryButton from '@/packages/ui/src/Buttons/SecondaryButton.vue';
import TodoColumn from '@/Components/Common/Todo/TodoColumn.vue';
import type { Todo, TodoChanges, TodoList, TodoTarget } from '@/Components/Common/Todo/types';
import { todoLanguage, todoText as t } from '@/Components/Common/Todo/i18n';
import { autoCarryOver } from '@/utils/useTodoBackground';
import { getCurrentOrganizationId } from '@/utils/useUser';
import { useCurrentTimeEntryStore } from '@/utils/useCurrentTimeEntry';
import { useNotificationsStore } from '@/utils/notification';

type View = 'day' | 'week' | 'lists';

const view = ref<View>('day');
const date = ref(dayjs().format('YYYY-MM-DD'));
const newList = ref('');
const fileInput = ref<HTMLInputElement | null>(null);
const queryClient = useQueryClient();
const { handleApiRequestNotifications, addNotification } = useNotificationsStore();
const timer = useCurrentTimeEntryStore();

const url = (path = '') => `/api/v1/organizations/${getCurrentOrganizationId()}/todos${path}`;
const listUrl = (path = '') =>
    `/api/v1/organizations/${getCurrentOrganizationId()}/todo-lists${path}`;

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

const { data: listData } = useQuery({
    queryKey: computed(() => ['todos', 'lists', getCurrentOrganizationId()]),
    queryFn: async () => (await axios.get<{ data: TodoList[] }>(listUrl())).data.data,
});

const columns = computed(() => {
    if (view.value === 'lists') {
        return (listData.value ?? []).map((list) => ({
            key: list.id,
            title: list.name,
            list: list as TodoList | null,
            target: { list_name: list.name } as TodoTarget,
            todos: todos.value.filter((todo) => todo.list_name === list.name),
        }));
    }
    return days.value.map((day) => ({
        key: `day:${day}`,
        title: dayjs(day)
            .locale(todoLanguage.value)
            .format(todoLanguage.value === 'vi' ? 'dddd, D/M' : 'ddd, D MMM'),
        list: null as TodoList | null,
        target: { date: day } as TodoTarget,
        todos: todos.value.filter((todo) => todo.date === day),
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

async function addList() {
    const name = newList.value.trim();
    if (!name) return;
    newList.value = '';
    await send(() => axios.post(listUrl(), { name }));
}

const renameList = (list: TodoList, name: string) =>
    send(() => axios.put(listUrl(`/${list.id}`), { name }));

function removeList(list: TodoList) {
    if (window.confirm(`${t('confirmDeleteList')} "${list.name}"`)) {
        send(() => axios.delete(listUrl(`/${list.id}`)));
    }
}

async function importBackup(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    // Cleared right away, so choosing the same file again always triggers a change
    input.value = '';
    await send(async () => {
        const backup = JSON.parse(await file.text());
        const { data: result } = await axios.post(url('/import'), {
            todoLists: backup.todoLists,
            customTodoListIds: backup.customTodoListIds,
            repeating_events: backup.repeating_events,
        });
        addNotification(
            'success',
            `${t('imported')}: ${result.imported}, ${t('skipped')}: ${result.skipped}`,
            result.unsupported_repeats
                ? `${t('unsupportedRepeats')}: ${result.unsupported_repeats}`
                : undefined
        );
    });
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
    <AppLayout :title="t('title')" data-testid="daily_tasks_view">
        <MainContainer
            class="py-5 border-b border-default-background-separator flex flex-wrap gap-3 justify-between items-center">
            <PageTitle :icon="ClipboardDocumentCheckIcon" :title="t('title')"></PageTitle>
            <div class="flex flex-wrap items-center gap-2">
                <select
                    v-model="view"
                    :aria-label="t('view')"
                    class="rounded-lg bg-card-background border-input-border text-text-primary text-sm">
                    <option value="day">{{ t('day') }}</option>
                    <option value="week">{{ t('week') }}</option>
                    <option value="lists">{{ t('myLists') }}</option>
                </select>
                <template v-if="view !== 'lists'">
                    <SecondaryButton @click="date = dayjs().format('YYYY-MM-DD')">{{
                        t('today')
                    }}</SecondaryButton>
                    <input
                        v-model="date"
                        type="date"
                        :aria-label="t('date')"
                        class="rounded-lg bg-card-background border-input-border text-text-primary text-sm" />
                    <SecondaryButton @click="carryOver">{{ t('carryOver') }}</SecondaryButton>
                    <label class="flex items-center space-x-1 text-sm text-text-secondary">
                        <input
                            v-model="autoCarryOver"
                            type="checkbox"
                            class="rounded bg-card-background border-input-border" />
                        <span>{{ t('autoCarryOver') }}</span>
                    </label>
                </template>
                <SecondaryButton @click="fileInput?.click()">{{ t('import') }}</SecondaryButton>
                <select
                    v-model="todoLanguage"
                    aria-label="Language"
                    class="rounded-lg bg-card-background border-input-border text-text-primary text-sm">
                    <option value="en">English</option>
                    <option value="vi">Tiếng Việt</option>
                </select>
                <input
                    ref="fileInput"
                    type="file"
                    accept=".wtdb,application/json"
                    :aria-label="t('backupFile')"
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
                    :aria-label="t('newListName')"
                    :placeholder="t('newListName')"
                    class="flex-1 rounded-lg bg-card-background border-input-border text-text-primary text-sm" />
                <SecondaryButton type="submit">{{ t('addList') }}</SecondaryButton>
            </form>
            <p v-if="isLoading" class="text-sm text-text-tertiary">{{ t('loading') }}</p>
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
                    :editable="column.list !== null"
                    @rename="(name) => column.list && renameList(column.list, name)"
                    @remove-list="column.list && removeList(column.list)"
                    @add="(title) => add(column.target, title)"
                    @reorder="(ids) => reorder(column.target, ids)"
                    @update="update"
                    @remove="remove"
                    @track="track" />
            </div>
        </MainContainer>
    </AppLayout>
</template>
