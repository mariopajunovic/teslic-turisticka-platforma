<script setup>
import { computed, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'
import AccountLayout from '@/components/layout/AccountLayout.vue'
import { biznisNav } from '@/constants/account'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseAlert from '@/components/base/BaseAlert.vue'
import BaseIcon from '@/components/base/BaseIcon.vue'
import UploadBox from '@/components/account/UploadBox.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import { useLocalePath } from '@/composables/useLocalePath'
import { useAccountConfirm } from '@/composables/useAccountConfirm'

const props = defineProps({
  objava: { type: Object, default: null },
})

const MAX = 18
const { t } = useI18n()
const { localePath } = useLocalePath()
const { confirm } = useAccountConfirm()

const fotografije = ref([...(props.objava?.galerija ?? [])])
watch(() => props.objava?.galerija, (g) => { fotografije.value = [...(g ?? [])] })
const slobodno = computed(() => Math.max(0, MAX - fotografije.value.length))

const form = useForm({ galerija: [] })
function otpremi() {
  form.post(localePath('/nalog/biznis/mediji'), { preserveScroll: true, forceFormData: true, onSuccess: () => form.reset() })
}

async function ukloni(m) {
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
      <div>
        <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ $t('acc.navMedia') }}</h1>
        <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.mediaDesc') }}</p>
      </div>

      <BaseAlert v-if="$page.props.flash?.status" variant="uspjeh" :title="$t('acc.saved')" :text="$page.props.flash.status" />

      <EmptyState v-if="!objava" :title="$t('acc.noProfileTitle')" :text="$t('acc.mediaNeedsProfile')">
        <BaseButton :to="localePath('/nalog/biznis/profil')" variant="primary" icon="pencil">{{ $t('acc.editProfile') }}</BaseButton>
      </EmptyState>

      <template v-else>
        <div v-if="objava.objavljeno" class="flex items-center gap-2.5 rounded-md bg-primary-tint px-4 py-3 text-sm text-primary">
          <BaseIcon name="info" :size="18" class="shrink-0" />
          {{ $t('acc.mediaModerationNote') }}
        </div>

        <div v-if="slobodno" class="space-y-3">
          <UploadBox v-model="form.galerija" :max="slobodno" :error="form.errors.galerija || form.errors['galerija.0']" />
          <div v-if="form.galerija.length" class="flex justify-end">
            <BaseButton variant="primary" icon="upload" :disabled="form.processing" @click="otpremi">
              {{ $t('acc.uploadPhotos', { n: form.galerija.length }) }}
            </BaseButton>
          </div>
        </div>
        <p v-else class="text-sm text-text-muted">{{ $t('acc.uploadMax', { n: MAX }) }}</p>

        <div v-if="fotografije.length" class="space-y-2">
          <p class="text-sm font-semibold text-heading">{{ $t('acc.gallery') }} ({{ fotografije.length }}/{{ MAX }})</p>
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            <div
              v-for="(m, i) in fotografije"
              :key="m.id"
              :draggable="!m.naCekanju"
              class="relative aspect-[4/3] overflow-hidden rounded-md bg-primary-tint"
              :class="m.naCekanju ? '' : 'cursor-move'"
              @dragstart="vuceni = i"
              @dragover.prevent
              @drop.prevent="spusti(i)"
            >
              <img :src="m.src" alt="" class="size-full object-cover" />
              <span v-if="m.naCekanju" class="absolute bottom-2 left-2 rounded-pill bg-warning-tint px-2 py-0.5 text-[11px] font-semibold text-warning">{{ $t('acc.awaitingApproval') }}</span>
              <button type="button" class="absolute right-2 top-2 inline-flex size-8 items-center justify-center rounded-full bg-surface/90 text-error" :aria-label="$t('acc.remove')" @click="ukloni(m)">
                <BaseIcon name="trash-2" :size="15" />
              </button>
            </div>
          </div>
          <p v-if="fotografije.length > 1" class="text-[13px] text-text-muted">{{ $t('acc.dragToReorder') }}</p>
        </div>
      </template>
    </div>
  </AccountLayout>
</template>
