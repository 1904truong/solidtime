import { watch } from 'vue';
import { createI18n } from 'vue-i18n';
import { useLocalStorage } from '@vueuse/core';
import en from '@/locales/en.json';
import vi from '@/locales/vi.json';

export type Language = 'en' | 'vi';

export const language = useLocalStorage<Language>('solidtime/language', 'en');

export const i18n = createI18n({
    legacy: false,
    locale: language.value,
    fallbackLocale: 'en',
    messages: { en, vi },
});

watch(
    language,
    (value) => {
        i18n.global.locale.value = value;
        document.documentElement.lang = value;
    },
    { immediate: true }
);
