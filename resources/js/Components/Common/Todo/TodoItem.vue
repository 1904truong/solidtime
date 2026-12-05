<script setup lang="ts">
import { computed, ref } from 'vue';
import MarkdownIt from 'markdown-it';
import { ChevronDownIcon, PlayIcon, TrashIcon, XMarkIcon } from '@heroicons/vue/16/solid';
import { todoColors, type Repeat, type Subtask, type Todo, type TodoChanges } from './types';
import { todoText as t } from './i18n';

const props = defineProps<{ todo: Todo }>();
const emit = defineEmits<{
    update: [changes: TodoChanges];
    remove: [];
    track: [];
}>();

const expanded = ref(false);
const newSubtask = ref('');

// Raw HTML stays disabled (the default), so the rendered notes are safe for v-html
const markdown = new MarkdownIt({ linkify: true, breaks: true });
const renderedNotes = computed(() => markdown.render(props.todo.notes ?? ''));

function setNotes(event: Event) {
    const notes = (event.target as HTMLTextAreaElement).value.trim();
    emit('update', { notes: notes || null });
}

function setTime(event: Event) {
    const time = (event.target as HTMLInputElement).value || null;
    emit('update', time ? { time } : { time, remind: false });
}

async function toggleRemind() {
    if (!props.todo.remind && 'Notification' in window && Notification.permission === 'default') {
        await Notification.requestPermission();
    }
    emit('update', { remind: !props.todo.remind });
}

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
    <li
        class="rounded-lg border border-card-border bg-card-background p-2"
        :style="todo.color ? { borderLeft: `4px solid ${todoColors[todo.color]}` } : undefined">
        <div class="flex items-center space-x-2">
            <input
                type="checkbox"
                :checked="!!todo.completed_at"
                :aria-label="`${t('done')}: ${todo.title}`"
                class="rounded bg-card-background border-input-border"
                @change="emit('update', { completed: !todo.completed_at })" />
            <input
                :value="todo.title"
                maxlength="255"
                :aria-label="t('taskTitle')"
                class="min-w-0 flex-1 bg-transparent border-0 p-1 text-sm"
                :class="todo.completed_at ? 'line-through text-text-tertiary' : 'text-text-primary'"
                @change="rename" />
            <button
                type="button"
                :aria-label="`${t('startTimer')}: ${todo.title}`"
                :title="t('startTimer')"
                class="text-text-tertiary hover:text-text-primary"
                @click="emit('track')">
                <PlayIcon class="w-4 h-4" />
            </button>
            <button
                type="button"
                :aria-label="`${t('details')}: ${todo.title}`"
                :aria-expanded="expanded"
                :title="t('details')"
                class="text-text-tertiary hover:text-text-primary"
                @click="expanded = !expanded">
                <ChevronDownIcon class="w-4 h-4" :class="{ 'rotate-180': expanded }" />
            </button>
        </div>
        <p
            v-if="todo.subtasks.length || todo.repeat || todo.time"
            class="pl-6 text-xs text-text-tertiary space-x-2">
            <span v-if="todo.time">{{ todo.time }}<template v-if="todo.remind"> 🔔</template></span>
            <span v-if="todo.subtasks.length"
                >{{ todo.subtasks.filter((s) => s.done).length }}/{{ todo.subtasks.length }}
            </span>
            <span v-if="todo.repeat">↻ {{ t(todo.repeat) }}</span>
        </p>
        <!-- eslint-disable vue/no-v-html -- raw HTML is disabled in the markdown renderer -->
        <div
            v-if="todo.notes"
            class="pl-6 pt-1 text-xs text-text-secondary break-words [&_a]:underline [&_ul]:list-disc [&_ul]:pl-4 [&_ol]:list-decimal [&_ol]:pl-4"
            v-html="renderedNotes"></div>
        <!-- eslint-enable vue/no-v-html -->
        <div v-if="expanded" class="pl-6 pt-2 space-y-2">
            <textarea
                :value="todo.notes ?? ''"
                maxlength="5000"
                rows="3"
                :aria-label="t('notes')"
                :placeholder="t('notesPlaceholder')"
                class="w-full rounded bg-transparent border-input-border text-text-primary text-sm"
                @change="setNotes"></textarea>
            <div class="flex items-center space-x-2 text-xs text-text-secondary">
                <input
                    type="time"
                    :value="todo.time ?? ''"
                    :aria-label="t('time')"
                    class="rounded bg-card-background border-input-border text-text-primary text-xs py-1"
                    @change="setTime" />
                <label v-if="todo.time && todo.date" class="flex items-center space-x-1">
                    <input
                        type="checkbox"
                        :checked="todo.remind"
                        class="rounded bg-card-background border-input-border"
                        @change="toggleRemind" />
                    <span>{{ t('remind') }}</span>
                </label>
            </div>
            <div class="flex flex-wrap gap-1" role="group" :aria-label="t('color')">
                <button
                    type="button"
                    :aria-label="t('noColor')"
                    class="w-4 h-4 rounded-full border border-input-border"
                    @click="emit('update', { color: null })"></button>
                <button
                    v-for="(hex, name) in todoColors"
                    :key="name"
                    type="button"
                    :aria-label="`${t('color')}: ${name}`"
                    :aria-pressed="todo.color === name"
                    class="w-4 h-4 rounded-full"
                    :class="{ 'ring-2 ring-offset-1': todo.color === name }"
                    :style="{ backgroundColor: hex }"
                    @click="emit('update', { color: name })"></button>
            </div>
            <div
                v-for="(subtask, index) in todo.subtasks"
                :key="index"
                class="flex items-center space-x-2 text-sm text-text-primary">
                <input
                    type="checkbox"
                    :checked="subtask.done"
                    :aria-label="`${t('subtaskDone')}: ${subtask.title}`"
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
                    :aria-label="`${t('removeSubtask')}: ${subtask.title}`"
                    @click="setSubtasks(todo.subtasks.filter((_, i) => i !== index))">
                    <XMarkIcon class="w-4 h-4 text-text-tertiary" />
                </button>
            </div>
            <form @submit.prevent="addSubtask">
                <input
                    v-model="newSubtask"
                    maxlength="255"
                    :aria-label="t('newSubtask')"
                    :placeholder="t('addSubtask')"
                    class="w-full rounded bg-transparent border-input-border text-text-primary text-sm py-1" />
            </form>
            <div class="flex items-center justify-between">
                <select
                    v-if="todo.date"
                    :value="todo.repeat ?? ''"
                    :aria-label="t('repeat')"
                    class="rounded bg-card-background border-input-border text-text-primary text-xs py-1"
                    @change="setRepeat">
                    <option value="">{{ t('noRepeat') }}</option>
                    <option value="daily">{{ t('daily') }}</option>
                    <option value="weekly">{{ t('weekly') }}</option>
                    <option value="monthly">{{ t('monthly') }}</option>
                </select>
                <span v-else></span>
                <button
                    type="button"
                    :aria-label="`${t('delete')}: ${todo.title}`"
                    :title="t('delete')"
                    class="text-text-tertiary hover:text-text-primary"
                    @click="emit('remove')">
                    <TrashIcon class="w-4 h-4" />
                </button>
            </div>
        </div>
    </li>
</template>
