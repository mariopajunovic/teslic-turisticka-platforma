<script setup>
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AccountLayout from '@/components/layout/AccountLayout.vue'
import { autorNav } from '@/constants/account'
import BaseBadge from '@/components/base/BaseBadge.vue'
import FormField from '@/components/forms/FormField.vue'
import FormSelect from '@/components/forms/FormSelect.vue'
import FormTextarea from '@/components/forms/FormTextarea.vue'
import MediaSection from '@/components/account/MediaSection.vue'
import StatusAlerts from '@/components/account/StatusAlerts.vue'
import FormActions from '@/components/account/FormActions.vue'
import RichTextField from '@/administracija/components/RichTextField.vue'
import { useLocalePath } from '@/composables/useLocalePath'

const props = defineProps({
  story: { type: Object, default: null },
  kategorije: { type: Array, default: () => [] },
  opcije: { type: Object, default: () => ({ biznisi: [], lokacije: [], dogadjaji: [] }) },
})

const { localePath } = useLocalePath()
const s = props.story ?? {}

const form = useForm({
  naslov: s.naslov ?? '',
  category_id: s.category_id ?? null,
  izvod: s.izvod ?? '',
  sadrzaj: s.sadrzaj ?? '',
  veze: {
    biznis: s.veze?.biznis ?? '',
    lokacija: s.veze?.lokacija ?? '',
    dogadjaj: s.veze?.dogadjaj ?? '',
  },
  naslovna: [],
  galerija: [],
  action: 'nacrt',
})

const greske = computed(() => Object.keys(form.errors).length > 0)

function submit(action) {
  form.action = action
  const url = props.story ? `/nalog/autor/price/${props.story.id}` : '/nalog/autor/price'
  form
    .transform((d) => ({ ...d, naslovna: d.naslovna[0] ?? null, ...(props.story ? { _method: 'put' } : {}) }))
    .post(localePath(url), { preserveScroll: true, forceFormData: true })
}
</script>

<template>
  <AccountLayout :items="autorNav">
    <div class="space-y-6">
      <div>
        <div class="flex flex-wrap items-center gap-3">
          <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ story ? $t('acc.editStory') : $t('acc.newStory') }}</h1>
          <BaseBadge v-if="story?.status" :variant="story.status" />
        </div>
        <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.storyFormDesc') }}</p>
      </div>

      <StatusAlerts :stavka="story" :greske="greske" />

      <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
        <div class="grid gap-5 md:grid-cols-2">
          <FormField v-model="form.naslov" :label="$t('acc.title')" :placeholder="$t('acc.storyTitlePlaceholder')" :error="form.errors.naslov" required />
          <FormSelect v-model="form.category_id" :label="$t('acc.category')" :placeholder="$t('acc.selectCategory')" :options="kategorije" :error="form.errors.category_id" required />
        </div>
        <FormTextarea v-model="form.izvod" :label="$t('acc.excerpt')" :rows="2" :maxlength="300" :helper="$t('acc.excerptHelper')" :error="form.errors.izvod" />
        <div class="flex flex-col gap-1.5">
          <span class="text-sm font-semibold text-heading">{{ $t('acc.storyContent') }} <span class="text-error">*</span></span>
          <RichTextField :model-value="{ sr: form.sadrzaj }" lang="sr" upload-url="/nalog/medij" @update:model-value="form.sadrzaj = $event.sr ?? ''" />
          <p v-if="form.errors.sadrzaj" class="text-[13px] text-error">{{ form.errors.sadrzaj }}</p>
        </div>
      </section>

      <MediaSection
        v-model:naslovna="form.naslovna"
        v-model:galerija="form.galerija"
        :postojeca-naslovna="story?.naslovna"
        :postojeca-galerija="story?.galerija ?? []"
        obrisi-url="/nalog/autor/price/medij"
        :errors="form.errors"
      />

      <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
        <header>
          <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.linkWith') }}</h2>
          <p class="text-sm text-text-muted">{{ $t('acc.linkWithDesc') }}</p>
        </header>
        <div class="grid gap-5 md:grid-cols-3">
          <FormSelect v-model="form.veze.biznis" :label="$t('acc.typeProfile')" :options="opcije.biznisi" :placeholder="$t('acc.noLink')" :error="form.errors['veze.biznis']" />
          <FormSelect v-model="form.veze.lokacija" :label="$t('detail.location')" :options="opcije.lokacije" :placeholder="$t('acc.noLink')" :error="form.errors['veze.lokacija']" />
          <FormSelect v-model="form.veze.dogadjaj" :label="$t('acc.typeEvent')" :options="opcije.dogadjaji" :placeholder="$t('acc.noLink')" :error="form.errors['veze.dogadjaj']" />
        </div>
      </section>

      <FormActions :objavljeno="!!story?.objavljeno" :processing="form.processing" :dirty="form.isDirty" @submit="submit" />
    </div>
  </AccountLayout>
</template>
