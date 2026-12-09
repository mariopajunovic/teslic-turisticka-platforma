import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { useLocalePath } from '@/composables/useLocalePath'

export function useAccountNav(items) {
  const page = usePage()
  const { localePath, localePrefix } = useLocalePath()

  const putanja = computed(() => {
    let p = page.url.split('?')[0]
    if (localePrefix.value && p.startsWith(`/${localePrefix.value}/`)) {
      p = p.slice(localePrefix.value.length + 1)
    }
    return p
  })

  const aktivna = computed(() => {
    const kandidati = items().filter((it) => putanja.value === it.to || putanja.value.startsWith(`${it.to}/`))
    return kandidati.sort((a, b) => b.to.length - a.to.length)[0]?.to ?? null
  })

  return { aktivna, localePath }
}
