<script setup lang="ts">
import { ref } from 'vue';
import { ChevronDownIcon, PlayIcon, TrashIcon, XMarkIcon } from '@heroicons/vue/16/solid';
import type { Repeat, Subtask, Todo, TodoChanges } from './types';

const props = defineProps<{ todo: Todo }>();
const emit = defineEmits<{
    update: [changes: TodoChanges];
    remove: [];
    track: [];
}>();

const expanded = ref(false);
const newSubtask = ref('');

function rename(event: Event) {
    const input = event.target as HTMLInputElement;
    const title = input.value.trim();
    if (!title) {
        input.value = props.todo.title;
    } else if (title !== props.todo.title) {
        emit('update', { title });
    }
}

function setSubtasks(subtasks: Subtask[]) {
    emit('update', { subtasks });
}

function addSubtask() {
    const title = newSubtask.value.trim();
    if (!title) return;
    newSubtask.value = '';
    setSubtasks([...props.todo.subtasks, { title, done: false }]);
}

function setRepeat(event: Event) {
    const value = (event.target as HTMLSelectElement).value;
    emit('update', { repeat: value === '' ? null : (value as Repeat) });
}
</script>

<template>
    <li class="rounded-lg border border-card-border bg-card-background p-2">
        <div class="flex items-center space-x-2">
            <input
                type="checkbox"
                :checked="!!todo.completed_at"
                :aria-label="`Done: ${todo.title}`"
                class="rounded bg-card-background border-input-border"
                @change="emit('update', { completed: !todo.completed_at })" />
            <input
                :value="todo.title"
                maxlength="255"
                aria-label="Task title"
                class="min-w-0 flex-1 bg-transparent border-0 p-1 text-sm"
                :class="todo.completed_at ? 'line-through text-text-tertiary' : 'text-text-primary'"
                @change="rename" />
            <button
                type="button"
                :aria-label="`Start timer: ${todo.title}`"
                title="Start timer"
                class="text-text-tertiary hover:text-text-primary"
                @click="emit('track')">
                <PlayIcon class="w-4 h-4" />
            </button>
            <button
                type="button"
                :aria-label="`Details: ${todo.title}`"
                :aria-expanded="expanded"
                title="Subtasks and repeat"
                class="text-text-tertiary hover:text-text-primary"
                @click="expanded = !expanded">
                <ChevronDownIcon class="w-4 h-4" :class="{ 'rotate-180': expanded }" />
            </button>
        </div>
        <p v-if="todo.subtasks.length || todo.repeat" class="pl-6 text-xs text-text-tertiary">
            <span v-if="todo.subtasks.length"
                >{{ todo.subtasks.filter((s) => s.done).length }}/{{ todo.subtasks.length }}
            </span>
            <span v-if="todo.repeat">↻ {{ todo.repeat }}</span>
        </p>
        <div v-if="expanded" class="pl-6 pt-2 space-y-2">
            <div
                v-for="(subtask, index) in todo.subtasks"
                :key="index"
                class="flex items-center space-x-2 text-sm text-text-primary">
                <input
                    type="checkbox"
                    :checked="subtask.done"
                    :aria-label="`Subtask done: ${subtask.title}`"
                    class="rounded bg-card-background border-input-border"
                    @change="
                        setSubtasks(
                            todo.subtasks.map((s, i) => (i === index ? { ...s, done: !s.done } : s))
                        )
                    " />
                <span class="flex-1" :class="{ 'line-through text-text-tertiary': subtask.done }">{{
                    subtask.title
                }}</span>
                <button
                    type="button"
                    :aria-label="`Remove subtask: ${subtask.title}`"
                    @click="setSubtasks(todo.subtasks.filter((_, i) => i !== index))">
                    <XMarkIcon class="w-4 h-4 text-text-tertiary" />
                </button>
            </div>
            <form @submit.prevent="addSubtask">
                <input
                    v-model="newSubtask"
                    maxlength="255"
                    aria-label="New subtask"
                    placeholder="Add subtask"
                    class="w-full rounded bg-transparent border-input-border text-text-primary text-sm py-1" />
            </form>
            <div class="flex items-center justify-between">
                <select
                    v-if="todo.date"
                    :value="todo.repeat ?? ''"
                    aria-label="Repeat"
                    class="rounded bg-card-background border-input-border text-text-primary text-xs py-1"
                    @change="setRepeat">
                    <option value="">No repeat</option>
                    <option value="daily">Daily</option>
                    <option value="weekly">Weekly</option>
                    <option value="monthly">Monthly</option>
                </select>
                <span v-else></span>
                <button
                    type="button"
                    :aria-label="`Delete: ${todo.title}`"
                    title="Delete"
                    class="text-text-tertiary hover:text-text-primary"
                    @click="emit('remove')">
                    <TrashIcon class="w-4 h-4" />
                </button>
            </div>
        </div>
    </li>
</template>
