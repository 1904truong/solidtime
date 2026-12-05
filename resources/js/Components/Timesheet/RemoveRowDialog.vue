<script setup lang="ts">
import { tr } from '../../packages/ui/src/i18n/tr';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/Components/ui/alert-dialog';

defineProps<{
    open: boolean;
    entryCount: number;
    projectName: string;
}>();

defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'confirm'): void;
}>();
</script>

<template>
    <AlertDialog :open="open" @update:open="$emit('update:open', $event)">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ tr('Remove timesheet row?') }}</AlertDialogTitle>
                <AlertDialogDescription>
                    {{ tr('This will delete') }} {{ entryCount }} {{ tr('time') }}
                    {{ entryCount === 1 ? 'entry' : 'entries' }}
                    {{ tr('for &quot;') }}{{ projectName
                    }}{{ tr('&quot;. This action cannot be undone.') }}
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>{{ tr('Cancel') }}</AlertDialogCancel>
                <AlertDialogAction
                    class="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                    @click="$emit('confirm')">
                    {{ tr('Delete') }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
