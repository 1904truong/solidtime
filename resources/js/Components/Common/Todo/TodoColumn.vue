<script setup lang="ts">
import { ref, watch } from 'vue';
import { VueDraggable } from 'vue-draggable-plus';
import TodoItem from './TodoItem.vue';
import type { Todo, TodoChanges } from './types';
import { todoText as t } from './i18n';

const props = defineProps<{ title: string; todos: Todo[]; editable?: boolean }>();
const emit = defineEmits<{
    add: [title: string];
    reorder: [ids: string[]];
    update: [todo: Todo, changes: TodoChanges];
    remove: [todo: Todo];
    track: [todo: Todo];
    rename: [name: string];
    removeList: [];
}>();

function rename(event: Event) {
    const input = event.target as HTMLInputElement;
    const name = input.value.trim();
    if (name && name !== props.title) emit('rename', name);
    input.value = props.title;
}

const items = ref<Todo[]>([]);
watch(
    () => props.todos,
    (todos) => (items.value = [...todos]),
    { immediate: true }
);

const newTitle = ref('');
function add() {
    const title = newTitle.value.trim();
    if (!title) return;
    newTitle.value = '';
    emit('add', title);
}

// Fires on the column that received or reordered a task
function onDrop() {
    emit(
        'reorder',
        items.value.map((todo) => todo.id)
    );
}
</script>

<template>
    <section class="flex flex-col min-w-0" :aria-label="title">
        <div v-if="editable" class="flex items-center pb-2">
            <input
                :value="title"
                maxlength="100"
                :aria-label="`${t('listName')}: ${title}`"
                class="min-w-0 flex-1 bg-transparent border-0 p-0 text-sm font-semibold text-text-primary"
                @change="rename" />
            <button
                type="button"
                :aria-label="`${t('deleteList')}: ${title}`"
                class="text-xs text-text-tertiary hover:text-text-primary"
                @click="emit('removeList')">
                {{ t('deleteList') }}
            </button>
        </div>
        <h2 v-else class="pb-2 text-sm font-semibold text-text-primary">{{ title }}</h2>
        <form @submit.prevent="add">
            <input
                v-model="newTitle"
                maxlength="255"
                :aria-label="`${t('newTask')}: ${title}`"
                :placeholder="t('addTask')"
                class="w-full rounded-lg bg-card-background border-input-border text-text-primary text-sm" />
        </form>
        <VueDraggable
            v-model="items"
            tag="ul"
            group="todos"
            :animation="150"
            filter="input, button, select, textarea, a, label"
            :prevent-on-filter="false"
            class="flex-1 min-h-24 space-y-2 pt-2"
            @add="onDrop"
            @update="onDrop">
            <TodoItem
                v-for="todo in items"
                :key="todo.id"
                :todo="todo"
                class="cursor-grab"
                @update="(changes) => emit('update', todo, changes)"
                @remove="emit('remove', todo)"
                @track="emit('track', todo)" />
        </VueDraggable>
    </section>
</template>
