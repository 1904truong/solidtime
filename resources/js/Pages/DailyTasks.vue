<script setup lang="ts">
import { computed, ref } from 'vue';
import axios from 'axios';
import dayjs from 'dayjs';
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query';
import { ClipboardDocumentCheckIcon, PlayIcon, TrashIcon } from '@heroicons/vue/16/solid';
import AppLayout from '@/Layouts/AppLayout.vue';
import MainContainer from '@/packages/ui/src/MainContainer.vue';
import PageTitle from '@/Components/Common/PageTitle.vue';
import SecondaryButton from '@/packages/ui/src/Buttons/SecondaryButton.vue';
import { getCurrentOrganizationId } from '@/utils/useUser';
import { useCurrentTimeEntryStore } from '@/utils/useCurrentTimeEntry';
import { useNotificationsStore } from '@/utils/notification';

type Todo = { id: string; title: string; date: string; completed_at: string | null };

const date = ref(dayjs().format('YYYY-MM-DD'));
const newTitle = ref('');
const queryClient = useQueryClient();
const { handleApiRequestNotifications } = useNotificationsStore();
const timer = useCurrentTimeEntryStore();

const url = (id?: string) =>
    `/api/v1/organizations/${getCurrentOrganizationId()}/todos${id ? `/${id}` : ''}`;

const { data, isLoading } = useQuery({
    queryKey: computed(() => ['todos', getCurrentOrganizationId(), date.value]),
    queryFn: async () =>
        (await axios.get<{ data: Todo[] }>(url(), { params: { date: date.value } })).data.data,
});
const todos = computed(() => data.value ?? []);
const doneCount = computed(() => todos.value.filter((todo) => todo.completed_at).length);

const { mutateAsync: send } = useMutation({
    mutationFn: (request: () => Promise<unknown>) =>
        handleApiRequestNotifications(request, undefined, 'Failed to save task'),
    onSettled: () => queryClient.invalidateQueries({ queryKey: ['todos'] }),
});

async function addTodo() {
    const title = newTitle.value.trim();
    if (!title || !date.value) return;
    newTitle.value = '';
    await send(() => axios.post(url(), { title, date: date.value }));
}

function renameTodo(todo: Todo, event: Event) {
    const input = event.target as HTMLInputElement;
    const title = input.value.trim();
    if (!title) {
        input.value = todo.title;
    } else if (title !== todo.title) {
        send(() => axios.put(url(todo.id), { title }));
    }
}

function toggleTodo(todo: Todo) {
    send(() => axios.put(url(todo.id), { completed: !todo.completed_at }));
}

function deleteTodo(todo: Todo) {
    send(() => axios.delete(url(todo.id)));
}

// Stops a running timer first, then tracks time with the task title as description
async function trackTodo(todo: Todo) {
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
            class="py-5 border-b border-default-background-separator flex justify-between items-center">
            <PageTitle :icon="ClipboardDocumentCheckIcon" title="Daily Tasks"></PageTitle>
            <div class="flex items-center space-x-2">
                <SecondaryButton @click="date = dayjs().format('YYYY-MM-DD')"
                    >Today</SecondaryButton
                >
                <input
                    v-model="date"
                    type="date"
                    aria-label="Date"
                    class="rounded-lg bg-card-background border-input-border text-text-primary text-sm" />
            </div>
        </MainContainer>
        <MainContainer class="py-5 max-w-3xl">
            <form class="flex space-x-2" @submit.prevent="addTodo">
                <input
                    v-model="newTitle"
                    maxlength="255"
                    aria-label="New task"
                    placeholder="What needs to be done?"
                    class="flex-1 rounded-lg bg-card-background border-input-border text-text-primary text-sm" />
                <SecondaryButton type="submit">Add task</SecondaryButton>
            </form>
            <p class="py-3 text-sm text-text-tertiary">
                <template v-if="isLoading">Loading…</template>
                <template v-else-if="todos.length === 0">No tasks for this day.</template>
                <template v-else>{{ doneCount }} of {{ todos.length }} done</template>
            </p>
            <ul class="divide-y divide-default-background-separator">
                <li v-for="todo in todos" :key="todo.id" class="flex items-center space-x-3 py-2">
                    <input
                        type="checkbox"
                        :checked="!!todo.completed_at"
                        :aria-label="`Done: ${todo.title}`"
                        class="rounded bg-card-background border-input-border"
                        @change="toggleTodo(todo)" />
                    <input
                        :value="todo.title"
                        maxlength="255"
                        aria-label="Task title"
                        class="flex-1 bg-transparent border-0 text-sm"
                        :class="
                            todo.completed_at
                                ? 'line-through text-text-tertiary'
                                : 'text-text-primary'
                        "
                        @change="renameTodo(todo, $event)" />
                    <button
                        type="button"
                        :aria-label="`Start timer: ${todo.title}`"
                        title="Start timer"
                        class="text-text-tertiary hover:text-text-primary"
                        @click="trackTodo(todo)">
                        <PlayIcon class="w-4 h-4" />
                    </button>
                    <button
                        type="button"
                        :aria-label="`Delete: ${todo.title}`"
                        title="Delete"
                        class="text-text-tertiary hover:text-text-primary"
                        @click="deleteTodo(todo)">
                        <TrashIcon class="w-4 h-4" />
                    </button>
                </li>
            </ul>
        </MainContainer>
    </AppLayout>
</template>
