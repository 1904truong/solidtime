import { ref, watch } from 'vue';
import vi from './vi.json';

export type Language = 'en' | 'vi';

const STORAGE_KEY = 'solidtime/language';
const storage = typeof localStorage === 'undefined' ? null : localStorage;

export const language = ref<Language>(storage?.getItem(STORAGE_KEY) === 'vi' ? 'vi' : 'en');
watch(language, (value) => storage?.setItem(STORAGE_KEY, value), { flush: 'sync' });

const dictionary: Record<string, string> = vi;

/**
 * Translates an English text of the interface. Texts without a translation are returned unchanged.
 * Reading the language inside a template makes it re-render when the language changes.
 */
export function tr(text: string, values: Record<string, string | number> = {}): string {
    const translated = language.value === 'vi' ? (dictionary[text] ?? text) : text;
    return Object.entries(values).reduce(
        (result, [name, value]) => result.replace(`{${name}}`, String(value)),
        translated
    );
}
