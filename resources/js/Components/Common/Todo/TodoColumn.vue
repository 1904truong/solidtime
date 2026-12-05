<script setup lang="ts">
import { ref, watch } from 'vue';
import { VueDraggable } from 'vue-draggable-plus';
import TodoItem from './TodoItem.vue';
import type { Todo, TodoChanges } from './types';

const props = defineProps<{ title: string; todos: Todo[] }>();
const emit = defineEmits<{
    add: [title: string];
    reorder: [ids: string[]];
    update: [todo: Todo, changes: TodoChanges];
    remove: [todo: Todo];
    track: [todo: Todo];
}>();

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
        <h2 class="pb-2 text-sm font-semibold text-text-primary">{{ title }}</h2>
        <form @submit.prevent="add">
            <input
                v-model="newTitle"
                maxlength="255"
                :aria-label="`New task: ${title}`"
                placeholder="Add task"
                class="w-full rounded-lg bg-card-background border-input-border text-text-primary text-sm" />
        </form>
        <VueDraggable
            v-model="items"
            tag="ul"
            group="todos"
            :animation="150"
            filter="input, button, select"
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
