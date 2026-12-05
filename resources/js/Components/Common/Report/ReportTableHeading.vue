<script setup lang="ts">
import { tr } from '../../../packages/ui/src/i18n/tr';
import TableHeading from '@/Components/Common/TableHeading.vue';
</script>

<template>
    <TableHeading>
        <div class="py-1.5 pr-3 text-left text-text-tertiary pl-4 sm:pl-6 lg:pl-8 3xl:pl-12">
            {{ tr('Name') }}
        </div>
        <div class="px-3 py-1.5 text-left text-text-tertiary">{{ tr('Description') }}</div>
        <div class="px-3 py-1.5 text-left text-text-tertiary">{{ tr('Created At') }}</div>
        <div class="px-3 py-1.5 text-left text-text-tertiary">{{ tr('Visibility') }}</div>
        <div class="px-3 py-1.5 text-left text-text-tertiary">{{ tr('Expires At') }}</div>
        <div class="px-3 py-1.5 text-left text-text-tertiary">{{ tr('Public URL') }}</div>
        <div class="relative py-1.5 pl-3 pr-4 sm:pr-6 lg:pr-8 3xl:pr-12">
            <span class="sr-only">{{ tr('Edit') }}</span>
        </div>
    </TableHeading>
</template>

<style scoped></style>
