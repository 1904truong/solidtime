import { watch } from 'vue';
import { createI18n } from 'vue-i18n';
import { language } from '@/packages/ui/src/i18n/tr';
import en from '@/locales/en.json';
import vi from '@/locales/vi.json';

export { language };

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
