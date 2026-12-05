<script setup lang="ts">
import { tr } from '../../packages/ui/src/i18n/tr';
import AppLayout from '@/Layouts/AppLayout.vue';
import CreateTeamForm from '@/Pages/Teams/Partials/CreateTeamForm.vue';
</script>

<template>
    <AppLayout :title="tr('Create Organization')">
        <template #header>
            <h2 class="font-semibold text-xl text-text-primary leading-tight">
                {{ tr('Create Organization') }}
            </h2>
        </template>

        <div>
            <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
                <CreateTeamForm />
            </div>
        </div>
    </AppLayout>
</template>
