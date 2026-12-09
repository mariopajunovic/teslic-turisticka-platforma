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
import { useLocalePath } from '@/composables/useLocalePath'

const props = defineProps({
  oglas: { type: Object, default: null },
  predlozi: { type: Object, default: () => ({}) },
  vrste: { type: Array, default: () => [] },
})

const { localePath } = useLocalePath()
const o = props.oglas ?? {}
const p = props.predlozi ?? {}
const danas = new Date().toISOString().slice(0, 10)

const form = useForm({
  naslov: o.naslov ?? '',
  category_id: o.category_id ?? null,
  izdavac: o.izdavac ?? p.izdavac ?? '',
  lokacija: o.lokacija ?? p.lokacija ?? '',
  rok: o.rok ?? '',
  opis_dug: o.opis_dug ?? '',
  kontakt: {
    telefon: o.kontakt?.telefon ?? p.kontakt?.telefon ?? '',
    email: o.kontakt?.email ?? p.kontakt?.email ?? '',
  },
  naslovna: [],
  galerija: [],
  action: 'nacrt',
})

const greske = computed(() => Object.keys(form.errors).length > 0)

function submit(action) {
  form.action = action
  const url = props.oglas ? `/nalog/biznis/oglasi/${props.oglas.id}` : '/nalog/biznis/oglasi'
  form
    .transform((d) => ({ ...d, naslovna: d.naslovna[0] ?? null, ...(props.oglas ? { _method: 'put' } : {}) }))
    .post(localePath(url), { preserveScroll: true, forceFormData: true })
}
</script>

<template>
  <AccountLayout :items="biznisNav">
    <div class="space-y-6">
      <div>
        <div class="flex flex-wrap items-center gap-3">
          <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ oglas ? $t('acc.editAd') : $t('acc.newAd') }}</h1>
          <BaseBadge v-if="oglas?.status" :variant="oglas.status" />
        </div>
        <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.adFormDesc') }}</p>
      </div>

      <StatusAlerts :stavka="oglas" :greske="greske" />

      <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
        <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.sectionBasic') }}</h2>
        <div class="grid gap-5 md:grid-cols-2">
          <FormField v-model="form.naslov" :label="$t('acc.adTitle')" :placeholder="$t('acc.adTitlePlaceholder')" :error="form.errors.naslov" required />
          <FormSelect v-model="form.category_id" :label="$t('acc.adType')" :placeholder="$t('acc.selectType')" :options="vrste" :error="form.errors.category_id" required />
          <FormField v-model="form.izdavac" :label="$t('acc.publisher')" :error="form.errors.izdavac" />
          <FormField v-model="form.lokacija" :label="$t('detail.location')" :error="form.errors.lokacija" />
          <FormDate v-model="form.rok" :label="$t('acc.validUntil')" :min="danas" :helper="$t('acc.validUntilHelper')" :error="form.errors.rok" required />
        </div>
        <div class="flex flex-col gap-1.5">
          <span class="text-sm font-semibold text-heading">{{ $t('acc.adDescription') }}</span>
          <RichTextField :model-value="{ sr: form.opis_dug }" lang="sr" upload-url="/nalog/medij" @update:model-value="form.opis_dug = $event.sr ?? ''" />
        </div>
      </section>

      <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
        <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.adContact') }}</h2>
        <div class="grid gap-5 md:grid-cols-2">
          <FormField v-model="form.kontakt.telefon" :label="$t('detail.phone')" :error="form.errors['kontakt.telefon']" />
          <FormField v-model="form.kontakt.email" :label="$t('contact.email')" type="email" :error="form.errors['kontakt.email']" />
        </div>
      </section>

      <MediaSection
        v-model:naslovna="form.naslovna"
        v-model:galerija="form.galerija"
        :postojeca-naslovna="oglas?.naslovna"
        :postojeca-galerija="oglas?.galerija ?? []"
        obrisi-url="/nalog/biznis/oglasi/medij"
        :errors="form.errors"
      />

      <FormActions :objavljeno="!!oglas?.objavljeno" :processing="form.processing" :dirty="form.isDirty" @submit="submit" />
    </div>
  </AccountLayout>
</template>
