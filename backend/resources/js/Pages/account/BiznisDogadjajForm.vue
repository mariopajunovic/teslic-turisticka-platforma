<script setup>
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AccountLayout from '@/components/layout/AccountLayout.vue'
import { biznisNav } from '@/constants/account'
import BaseBadge from '@/components/base/BaseBadge.vue'
import FormField from '@/components/forms/FormField.vue'
import FormSelect from '@/components/forms/FormSelect.vue'
import FormDate from '@/components/forms/FormDate.vue'
import MediaSection from '@/components/account/MediaSection.vue'
import StatusAlerts from '@/components/account/StatusAlerts.vue'
import FormActions from '@/components/account/FormActions.vue'
import RichTextField from '@/administracija/components/RichTextField.vue'
import LocationMap from '@/administracija/components/LocationMap.vue'
import { useLocalePath } from '@/composables/useLocalePath'

const props = defineProps({
  dogadjaj: { type: Object, default: null },
  predlozi: { type: Object, default: () => ({}) },
  vrste: { type: Array, default: () => [] },
})

const { localePath } = useLocalePath()
const d = props.dogadjaj ?? {}
const p = props.predlozi ?? {}
const vremena = Array.from({ length: 96 }, (_, i) => `${String(Math.floor(i / 4)).padStart(2, '0')}:${String((i % 4) * 15).padStart(2, '0')}`)

const form = useForm({
  naslov: d.naslov ?? '',
  category_id: d.category_id ?? null,
  datum: d.datum ?? '',
  vrijeme: d.vrijeme ?? '',
  lokacija: d.lokacija ?? p.lokacija ?? '',
  organizator: d.organizator ?? p.organizator ?? '',
  opis_dug: d.opis_dug ?? '',
  lat: d.lat ?? p.lat ?? '',
  lng: d.lng ?? p.lng ?? '',
  naslovna: [],
  galerija: [],
  action: 'nacrt',
})

const greske = computed(() => Object.keys(form.errors).length > 0)

function submit(action) {
  form.action = action
  const url = props.dogadjaj ? `/nalog/biznis/dogadjaji/${props.dogadjaj.id}` : '/nalog/biznis/dogadjaji'
  form
    .transform((x) => ({ ...x, naslovna: x.naslovna[0] ?? null, ...(props.dogadjaj ? { _method: 'put' } : {}) }))
    .post(localePath(url), { preserveScroll: true, forceFormData: true })
}
</script>

<template>
  <AccountLayout :items="biznisNav">
    <div class="space-y-6">
      <div>
        <div class="flex flex-wrap items-center gap-3">
          <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ dogadjaj ? $t('acc.editEvent') : $t('acc.newEvent') }}</h1>
          <BaseBadge v-if="dogadjaj?.status" :variant="dogadjaj.status" />
        </div>
        <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.eventFormDesc') }}</p>
      </div>

      <StatusAlerts :stavka="dogadjaj" :greske="greske" />

      <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
        <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.sectionBasic') }}</h2>
        <div class="grid gap-5 md:grid-cols-2">
          <FormField v-model="form.naslov" :label="$t('acc.title')" :placeholder="$t('acc.eventTitlePlaceholder')" :error="form.errors.naslov" required />
          <FormSelect v-model="form.category_id" :label="$t('acc.type')" :placeholder="$t('acc.selectType')" :options="vrste" :error="form.errors.category_id" required />
          <FormDate v-model="form.datum" :label="$t('acc.eventDate')" :error="form.errors.datum" required />
          <FormSelect v-model="form.vrijeme" :label="$t('acc.eventTime')" :options="vremena" placeholder="--:--" :error="form.errors.vrijeme" />
          <FormField v-model="form.organizator" :label="$t('detail.organizer')" :error="form.errors.organizator" />
        </div>
        <div class="flex flex-col gap-1.5">
          <span class="text-sm font-semibold text-heading">{{ $t('acc.eventDescription') }}</span>
          <RichTextField :model-value="{ sr: form.opis_dug }" lang="sr" upload-url="/nalog/medij" @update:model-value="form.opis_dug = $event.sr ?? ''" />
        </div>
      </section>

      <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
        <header>
          <h2 class="font-heading text-lg font-bold text-heading">{{ $t('detail.location') }}</h2>
          <p class="text-sm text-text-muted">{{ $t('acc.eventLocationDesc') }}</p>
        </header>
        <FormField v-model="form.lokacija" :label="$t('acc.venue')" :error="form.errors.lokacija" />
        <div class="overflow-hidden rounded-md border border-border">
          <LocationMap :lat="form.lat" :lng="form.lng" @update:lat="form.lat = $event" @update:lng="form.lng = $event" />
        </div>
        <p class="text-[13px] text-text-muted">
          {{ form.lat !== '' && form.lat !== null ? $t('acc.coordinates', { lat: form.lat, lng: form.lng }) : $t('acc.mapHint') }}
        </p>
      </section>

      <MediaSection
        v-model:naslovna="form.naslovna"
        v-model:galerija="form.galerija"
        :postojeca-naslovna="dogadjaj?.naslovna"
        :postojeca-galerija="dogadjaj?.galerija ?? []"
        obrisi-url="/nalog/biznis/dogadjaji/medij"
        :naslovna-label="$t('acc.coverPoster')"
        :errors="form.errors"
      />

      <FormActions :objavljeno="!!dogadjaj?.objavljeno" :processing="form.processing" :dirty="form.isDirty" @submit="submit" />
    </div>
  </AccountLayout>
</template>
