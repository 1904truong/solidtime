<script setup lang="ts">
import { LanguageIcon } from '@heroicons/vue/16/solid';
import { Button } from '@/packages/ui/src/Buttons';
import { language } from '@/i18n';
</script>

<template>
    <Button
        variant="ghost"
        size="xs"
        class="h-7 shrink-0 gap-1 text-text-secondary"
        data-testid="language_switcher"
        :title="$t('language.switch')"
        :aria-label="$t('language.switch')"
        @click="language = language === 'en' ? 'vi' : 'en'">
        <LanguageIcon class="h-4 w-4" />
        <span class="text-xs font-semibold uppercase">{{ language }}</span>
    </Button>
</template>
