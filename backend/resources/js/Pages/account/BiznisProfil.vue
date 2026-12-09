<script setup>
import { computed, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'
import AccountLayout from '@/components/layout/AccountLayout.vue'
import { biznisNav } from '@/constants/account'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseBadge from '@/components/base/BaseBadge.vue'
import BaseAlert from '@/components/base/BaseAlert.vue'
import BaseIcon from '@/components/base/BaseIcon.vue'
import FormField from '@/components/forms/FormField.vue'
import FormSelect from '@/components/forms/FormSelect.vue'
import FormTextarea from '@/components/forms/FormTextarea.vue'
import FormCheckbox from '@/components/forms/FormCheckbox.vue'
import AvatarUpload from '@/components/account/AvatarUpload.vue'
import UploadBox from '@/components/account/UploadBox.vue'
import BusinessCard from '@/components/cards/BusinessCard.vue'
import RichTextField from '@/administracija/components/RichTextField.vue'
import LocationMap from '@/administracija/components/LocationMap.vue'
import { useLocalePath } from '@/composables/useLocalePath'
import { useAccountConfirm } from '@/composables/useAccountConfirm'

const props = defineProps({
  objava: { type: Object, default: null },
  kategorije: { type: Array, default: () => [] },
})

const { t, tm } = useI18n()
const { localePath } = useLocalePath()
const { confirm } = useAccountConfirm()

const GALERIJA_MAX = 18
const dani = computed(() => tm('cal.daysFull'))
const vremena = Array.from({ length: 48 }, (_, i) => `${String(Math.floor(i / 2)).padStart(2, '0')}:${i % 2 ? '30' : '00'}`)

const pocetnoVrijeme = () => Array.from({ length: 7 }, (_, i) => {
  const d = props.objava?.radno_vrijeme?.[i]
  return { zatvoreno: d?.zatvoreno ?? i === 6, od: d?.od ?? (i < 6 ? '08:00' : ''), do: d?.do ?? (i < 6 ? '16:00' : '') }
})

const o = props.objava ?? {}
const form = useForm({
  naslov: o.naslov ?? '',
  category_id: o.category_id ?? null,
  godina_osnivanja: o.godina_osnivanja ?? '',
  jib: o.jib ?? '',
  opis: o.opis ?? '',
  opis_dug: o.opis_dug ?? '',
  lokacija: o.lokacija ?? '',
  kontakt: {
    telefon: o.kontakt?.telefon ?? '',
    email: o.kontakt?.email ?? '',
    web: o.kontakt?.web ?? '',
    viber: o.kontakt?.viber ?? '',
    whatsapp: o.kontakt?.whatsapp ?? '',
  },
  drustvene: {
    facebook: o.drustvene?.facebook ?? '',
    instagram: o.drustvene?.instagram ?? '',
    youtube: o.drustvene?.youtube ?? '',
    tiktok: o.drustvene?.tiktok ?? '',
  },
  usluge: o.usluge ?? '',
  cijena_raspon: o.cijena_raspon ?? '',
  nacin_placanja: {
    gotovina: !!o.nacin_placanja?.gotovina,
    kartica: !!o.nacin_placanja?.kartica,
    virman: !!o.nacin_placanja?.virman,
  },
  radno_vrijeme: pocetnoVrijeme(),
  lat: o.lat ?? '',
  lng: o.lng ?? '',
  logo: null,
  naslovna: [],
  galerija: [],
  action: 'nacrt',
})

const cijene = [
  { value: '€', label: t('acc.priceLow') },
  { value: '€€', label: t('acc.priceMid') },
  { value: '€€€', label: t('acc.priceHigh') },
]

const fotografije = ref([...(o.galerija ?? [])])
watch(() => props.objava?.galerija, (g) => { fotografije.value = [...(g ?? [])] })
const slobodnoMjesta = computed(() => Math.max(0, GALERIJA_MAX - fotografije.value.length))

const kategorija = computed(() => props.kategorije.find((k) => k.value === form.category_id))
const pregledKartice = computed(() => ({
  naslov: form.naslov || t('acc.businessName'),
  opis: form.opis,
  lokacija: form.lokacija,
  slika: o.naslovna,
  kategorija: kategorija.value ? { label: kategorija.value.label, icon: kategorija.value.icon } : null,
}))

const stavke = computed(() => [
  { label: t('acc.checkNameCategory'), ok: !!form.naslov && !!form.category_id },
  { label: t('acc.checkLogoCover'), ok: (!!o.logo || !!form.logo) && (!!o.naslovna || form.naslovna.length > 0) },
  { label: t('acc.checkContact'), ok: !!form.kontakt.telefon || !!form.kontakt.email },
  { label: t('acc.checkMap'), ok: form.lat !== '' && form.lng !== '' && form.lat !== null },
  { label: t('acc.checkHours'), ok: form.radno_vrijeme.some((d) => !d.zatvoreno && d.od && d.do) },
  { label: t('acc.checkGallery'), ok: fotografije.value.length + form.galerija.length >= 4 },
  { label: t('acc.checkLongDesc'), ok: (form.opis_dug || '').replace(/<[^>]*>/g, '').trim().length > 50 },
])
const procenat = computed(() => Math.round((stavke.value.filter((s) => s.ok).length / stavke.value.length) * 100))

const greske = computed(() => Object.keys(form.errors).length)

function submit(action) {
  form.action = action
  form
    .transform((d) => ({ ...d, naslovna: d.naslovna[0] ?? null }))
    .post(localePath('/nalog/biznis/profil'), {
      preserveScroll: true,
      forceFormData: true,
      onSuccess: () => form.reset('logo', 'naslovna', 'galerija'),
    })
}

async function ukloniFoto(m) {
  const ok = await confirm({ naslov: t('acc.deletePhotoTitle'), tekst: t('acc.deletePhotoText'), potvrdi: t('ui.delete') })
  if (ok) router.delete(localePath(`/nalog/biznis/objave/medij/${m.id}`), { preserveScroll: true })
}

const vuceni = ref(null)
function spusti(cilj) {
  const od = vuceni.value
  vuceni.value = null
  if (od === null || od === cilj || fotografije.value[cilj]?.naCekanju) return
  const niz = [...fotografije.value]
  const [m] = niz.splice(od, 1)
  niz.splice(cilj, 0, m)
  fotografije.value = niz
  router.post(localePath('/nalog/biznis/profil/galerija/redoslijed'), {
    redoslijed: niz.filter((f) => !f.naCekanju).map((f) => f.id),
  }, { preserveScroll: true, preserveState: true })
}
</script>

<template>
  <AccountLayout :items="biznisNav">
    <div class="space-y-6">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-3">
            <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ $t('acc.myProfile') }}</h1>
            <BaseBadge v-if="objava?.status" :variant="objava.status" />
          </div>
          <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.businessProfileDesc') }}</p>
        </div>
        <BaseButton v-if="objava?.javniUrl" :href="objava.javniUrl" variant="secondary" icon="external-link" target="_blank">
          {{ $t('acc.viewPublic') }}
        </BaseButton>
      </div>

      <BaseAlert v-if="$page.props.flash?.status" variant="uspjeh" :title="$t('acc.saved')" :text="$page.props.flash.status" />
      <BaseAlert v-if="greske" variant="greska" :title="$t('auth.regErrorTitle')" :text="$t('acc.checkDataShort')" />
      <BaseAlert v-if="objava?.vraceno" variant="greska" :title="$t('acc.returnedBadge')">
        <span class="font-semibold text-text">{{ objava.vraceno }}</span>
      </BaseAlert>
      <BaseAlert v-else-if="objava?.razlogOdbijanja" variant="greska" :title="objava.razlogTip === 'vraceno' ? $t('acc.returnedReason') : $t('acc.rejectionReason')" :text="objava.razlogOdbijanja" />
      <BaseAlert v-else-if="objava?.imaPending" variant="info" :title="$t('acc.pendingChangesTitle')" :text="$t('acc.pendingChangesText')" />
      <div v-else-if="objava?.objavljeno" class="flex items-center gap-2.5 rounded-md bg-primary-tint px-4 py-3 text-sm text-primary">
        <BaseIcon name="info" :size="18" class="shrink-0" />
        {{ $t('acc.editLiveText') }}
      </div>

      <div class="flex flex-col gap-6 xl:flex-row xl:items-start">
        <div class="min-w-0 flex-1 space-y-5">
          <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
            <header>
              <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.sectionBasic') }}</h2>
              <p class="text-sm text-text-muted">{{ $t('acc.sectionBasicDesc') }}</p>
            </header>
            <AvatarUpload v-model="form.logo" :src="objava?.logo" icon="store" :label="$t('acc.changeLogo')" :error="form.errors.logo" />
            <div class="grid gap-5 md:grid-cols-2">
              <FormField v-model="form.naslov" :label="$t('acc.businessName')" :error="form.errors.naslov" required />
              <FormSelect v-model="form.category_id" :label="$t('acc.category')" :placeholder="$t('acc.selectCategory')" :options="kategorije" :error="form.errors.category_id" required />
            </div>
            <div class="grid gap-5 md:grid-cols-2">
              <FormField v-model="form.godina_osnivanja" :label="$t('detail.since')" type="number" :error="form.errors.godina_osnivanja" />
              <FormField v-model="form.jib" :label="$t('detail.jib')" :helper="$t('acc.jibHelper')" :error="form.errors.jib" />
            </div>
            <FormTextarea v-model="form.opis" :label="$t('acc.shortDesc')" :rows="3" :maxlength="500" :helper="$t('acc.shortDescHelper')" :error="form.errors.opis" />
          </section>

          <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
            <header>
              <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.detailedDesc') }}</h2>
              <p class="text-sm text-text-muted">{{ $t('acc.detailedDescHelper') }}</p>
            </header>
            <RichTextField :model-value="{ sr: form.opis_dug }" lang="sr" upload-url="/nalog/medij" @update:model-value="form.opis_dug = $event.sr ?? ''" />
          </section>

          <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
            <header>
              <h2 class="font-heading text-lg font-bold text-heading">{{ $t('detail.contact') }}</h2>
              <p class="text-sm text-text-muted">{{ $t('acc.contactDesc') }}</p>
            </header>
            <div class="grid gap-5 md:grid-cols-2">
              <FormField v-model="form.kontakt.telefon" :label="$t('detail.phone')" :error="form.errors['kontakt.telefon']" />
              <FormField v-model="form.kontakt.email" :label="$t('contact.email')" type="email" :error="form.errors['kontakt.email']" />
              <FormField v-model="form.kontakt.web" :label="$t('detail.website')" :error="form.errors['kontakt.web']" />
              <FormField v-model="form.kontakt.viber" label="Viber" :error="form.errors['kontakt.viber']" />
              <FormField v-model="form.kontakt.whatsapp" label="WhatsApp" :error="form.errors['kontakt.whatsapp']" />
              <FormField v-model="form.drustvene.facebook" label="Facebook" :error="form.errors['drustvene.facebook']" />
              <FormField v-model="form.drustvene.instagram" label="Instagram" :error="form.errors['drustvene.instagram']" />
              <FormField v-model="form.drustvene.youtube" label="YouTube" :error="form.errors['drustvene.youtube']" />
              <FormField v-model="form.drustvene.tiktok" label="TikTok" :error="form.errors['drustvene.tiktok']" />
            </div>
          </section>

          <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
            <header>
              <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.mapLocation') }}</h2>
              <p class="text-sm text-text-muted">{{ $t('acc.locationDesc') }}</p>
            </header>
            <FormField v-model="form.lokacija" :label="$t('contact.address')" :error="form.errors.lokacija" />
            <div class="overflow-hidden rounded-md border border-border">
              <LocationMap :lat="form.lat" :lng="form.lng" @update:lat="form.lat = $event" @update:lng="form.lng = $event" />
            </div>
            <p class="text-[13px] text-text-muted">
              {{ form.lat !== '' && form.lat !== null ? $t('acc.coordinates', { lat: form.lat, lng: form.lng }) : $t('acc.mapHint') }}
            </p>
          </section>

          <section class="space-y-4 rounded-md border border-border bg-surface p-5 md:p-7">
            <header>
              <h2 class="font-heading text-lg font-bold text-heading">{{ $t('detail.hours') }}</h2>
              <p class="text-sm text-text-muted">{{ $t('acc.hoursDesc') }}</p>
            </header>
            <div class="divide-y divide-border">
              <div v-for="(d, i) in form.radno_vrijeme" :key="i" class="flex flex-wrap items-center gap-3 py-2.5">
                <span class="w-28 text-sm font-semibold text-heading">{{ dani[i] }}</span>
                <template v-if="!d.zatvoreno">
                  <FormSelect v-model="d.od" :options="vremena" placeholder="--:--" class="w-28" />
                  <span class="text-text-muted">-</span>
                  <FormSelect v-model="d.do" :options="vremena" placeholder="--:--" class="w-28" />
                </template>
                <span v-else class="text-sm text-text-muted">{{ $t('acc.closed') }}</span>
                <span class="flex-1" />
                <FormCheckbox v-model="d.zatvoreno" :label="$t('acc.closed')" />
              </div>
            </div>
          </section>

          <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
            <header>
              <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.offer') }}</h2>
              <p class="text-sm text-text-muted">{{ $t('acc.offerDesc') }}</p>
            </header>
            <FormTextarea v-model="form.usluge" :label="$t('detail.services')" :rows="4" :helper="$t('acc.servicesHint')" :error="form.errors.usluge" />
            <div class="grid gap-5 md:grid-cols-2">
              <FormSelect v-model="form.cijena_raspon" :label="$t('acc.priceRange')" :options="cijene" :placeholder="$t('acc.notSpecified')" />
              <div class="flex flex-col gap-3">
                <span class="text-sm font-semibold text-heading">{{ $t('detail.payment') }}</span>
                <div class="flex flex-wrap gap-5">
                  <FormCheckbox v-model="form.nacin_placanja.gotovina" :label="$t('acc.cash')" />
                  <FormCheckbox v-model="form.nacin_placanja.kartica" :label="$t('acc.card')" />
                  <FormCheckbox v-model="form.nacin_placanja.virman" :label="$t('acc.transfer')" />
                </div>
              </div>
            </div>
          </section>

          <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
            <header>
              <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.photos') }}</h2>
              <p class="text-sm text-text-muted">{{ $t('acc.uploadHint', { mb: 5 }) }}</p>
            </header>
            <div class="space-y-3">
              <p class="text-sm font-semibold text-heading">{{ $t('acc.cover') }}</p>
              <div v-if="objava?.naslovna" class="h-40 w-full max-w-xs overflow-hidden rounded-md bg-primary-tint">
                <img :src="objava.naslovna" alt="" class="size-full object-cover" />
              </div>
              <UploadBox v-model="form.naslovna" :multiple="false" icon="image" :title="objava?.naslovna ? $t('acc.replaceCover') : ''" :error="form.errors.naslovna" />
            </div>
            <div class="space-y-3">
              <p class="text-sm font-semibold text-heading">{{ $t('acc.gallery') }} ({{ fotografije.length }}/{{ GALERIJA_MAX }})</p>
              <div v-if="fotografije.length" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div
                  v-for="(m, i) in fotografije"
                  :key="m.id"
                  :draggable="!m.naCekanju"
                  class="relative h-28 overflow-hidden rounded-sm bg-primary-tint"
                  :class="m.naCekanju ? '' : 'cursor-move'"
                  @dragstart="vuceni = i"
                  @dragover.prevent
                  @drop.prevent="spusti(i)"
                >
                  <img :src="m.src" alt="" class="size-full object-cover" />
                  <span v-if="m.naCekanju" class="absolute bottom-1 left-1 rounded-pill bg-warning-tint px-2 py-0.5 text-[11px] font-semibold text-warning">{{ $t('acc.awaitingApproval') }}</span>
                  <button type="button" class="absolute right-1.5 top-1.5 inline-flex size-7 items-center justify-center rounded-full bg-surface/90 text-error" :aria-label="$t('acc.remove')" @click="ukloniFoto(m)">
                    <BaseIcon name="trash-2" :size="14" />
                  </button>
                </div>
              </div>
              <p v-if="fotografije.length > 1" class="text-[13px] text-text-muted">{{ $t('acc.dragToReorder') }}</p>
              <UploadBox v-if="slobodnoMjesta" v-model="form.galerija" :max="slobodnoMjesta" :error="form.errors.galerija || form.errors['galerija.0']" />
            </div>
          </section>
        </div>

        <aside class="w-full shrink-0 space-y-5 xl:sticky xl:top-6 xl:w-[300px]">
          <div class="space-y-3.5 rounded-md border border-border bg-surface p-5">
            <div class="flex items-center">
              <h3 class="flex-1 font-heading font-bold text-heading">{{ $t('acc.completeness') }}</h3>
              <span class="font-bold text-primary">{{ procenat }}%</span>
            </div>
            <div class="h-2 rounded-pill bg-primary-tint">
              <div class="h-2 rounded-pill bg-primary transition-all" :style="{ width: `${procenat}%` }" />
            </div>
            <ul class="space-y-2.5">
              <li v-for="s in stavke" :key="s.label" class="flex items-center gap-2.5 text-sm" :class="s.ok ? 'text-text' : 'text-text-muted'">
                <BaseIcon :name="s.ok ? 'circle-check' : 'circle'" :size="18" :class="s.ok ? 'text-success' : 'text-text-muted'" />
                {{ s.label }}
              </li>
            </ul>
          </div>
          <div class="space-y-3.5 rounded-md border border-border bg-surface p-5">
            <h3 class="font-heading font-bold text-heading">{{ $t('acc.cardPreview') }}</h3>
            <div class="pointer-events-none">
              <BusinessCard :item="pregledKartice" to="#" />
            </div>
          </div>
          <div v-if="objava" class="space-y-2.5 rounded-md border border-border bg-surface p-5 text-sm">
            <h3 class="font-heading font-bold text-heading">{{ $t('acc.publishStatus') }}</h3>
            <div class="flex"><span class="flex-1 text-text-muted">{{ $t('acc.statusLabel') }}</span><span class="font-semibold text-heading">{{ objava.statusLabel }}</span></div>
            <div v-if="objava.objavljenoDatum" class="flex"><span class="flex-1 text-text-muted">{{ $t('acc.publishedOn') }}</span><span class="font-semibold text-heading">{{ objava.objavljenoDatum }}</span></div>
            <div v-if="objava.izmijenjeno" class="flex"><span class="flex-1 text-text-muted">{{ $t('acc.lastChange') }}</span><span class="font-semibold text-heading">{{ objava.izmijenjeno }}</span></div>
          </div>
        </aside>
      </div>

      <div class="sticky bottom-0 z-10 flex flex-col gap-3 rounded-md border border-border bg-surface p-4 sm:flex-row sm:items-center">
        <span class="flex-1 text-sm text-text-muted">{{ form.isDirty ? $t('acc.unsavedChanges') : '' }}</span>
        <template v-if="objava?.objavljeno">
          <BaseButton variant="primary" icon="send" :disabled="form.processing" @click="submit('posalji')">{{ $t('acc.submitChanges') }}</BaseButton>
        </template>
        <template v-else>
          <BaseButton variant="secondary" icon="save" :disabled="form.processing" @click="submit('nacrt')">{{ $t('acc.saveDraft') }}</BaseButton>
          <BaseButton variant="primary" icon="send" :disabled="form.processing" @click="submit('posalji')">{{ $t('acc.submitApproval') }}</BaseButton>
        </template>
      </div>
    </div>
  </AccountLayout>
</template>
