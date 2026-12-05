import { onMounted, onUnmounted } from 'vue';
import axios from 'axios';
import dayjs from 'dayjs';
import { useLocalStorage } from '@vueuse/core';
import { useQueryClient } from '@tanstack/vue-query';
import { getCurrentOrganizationId } from '@/utils/useUser';
import { useNotificationsStore } from '@/utils/notification';
import { todoText } from '@/Components/Common/Todo/i18n';
import type { Todo } from '@/Components/Common/Todo/types';

export const autoCarryOver = useLocalStorage('solidtime/todo-auto-carry-over', false);
const lastCarryOver = useLocalStorage<Record<string, string>>('solidtime/todo-carried-on', {});
const reminded = useLocalStorage<Record<string, string>>('solidtime/todo-reminded', {});

/**
 * Reminders and the daily carry over. Both only work while the app is open in a browser tab.
 */
export function useTodoBackground() {
    const queryClient = useQueryClient();
    const { addNotification } = useNotificationsStore();
    let interval: ReturnType<typeof setInterval> | undefined;

    async function tick() {
        const organization = getCurrentOrganizationId();
        if (!organization) return;
        const url = `/api/v1/organizations/${organization}/todos`;
        const today = dayjs().format('YYYY-MM-DD');

        if (autoCarryOver.value && lastCarryOver.value[organization] !== today) {
            await axios.post(`${url}/carry-over`, { date: today });
            lastCarryOver.value = { ...lastCarryOver.value, [organization]: today };
            queryClient.invalidateQueries({ queryKey: ['todos'] });
        }

        const response = await axios.get<{ data: Todo[] }>(url, {
            params: { start: today, end: today },
        });
        const now = dayjs().format('HH:mm');
        for (const todo of response.data.data) {
            const key = `${today} ${todo.time}`;
            if (!todo.remind || !todo.time || todo.completed_at || todo.time > now) continue;
            if (reminded.value[todo.id] === key) continue;
            reminded.value = { ...reminded.value, [todo.id]: key };
            addNotification('success', todoText('reminder'), `${todo.time} ${todo.title}`);
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification(todoText('reminder'), { body: `${todo.time} ${todo.title}` });
            }
        }
    }

    // Errors are ignored, the next tick tries again
    const run = () => void tick().catch(() => {});

    onMounted(() => {
        run();
        interval = setInterval(run, 30_000);
    });
    onUnmounted(() => clearInterval(interval));
}
