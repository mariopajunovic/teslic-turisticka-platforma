<script setup>
import { computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'
import { useLocalePath } from '@/composables/useLocalePath'
import { useAccountConfirm } from '@/composables/useAccountConfirm'
import BaseIcon from '@/components/base/BaseIcon.vue'
import BaseBadge from '@/components/base/BaseBadge.vue'

const props = defineProps({
  item: { type: Object, required: true },
})

const { t } = useI18n()
const { localePath } = useLocalePath()
const { confirm } = useAccountConfirm()
const meta = computed(() => props.item.tip
  ? `${t('acc.updatedOn', { datum: props.item.datum })} · ${t(props.item.tip)}`
  : props.item.meta)

async function obrisi() {
  if (!props.item.deleteUrl) return
  const ok = await confirm({
    naslov: t('acc.deleteTitle'),
    tekst: t('acc.confirmDelete', { naslov: props.item.naslov }),
    potvrdi: t('ui.delete'),
  })
  if (!ok) return
  router.delete(localePath(props.item.deleteUrl), { preserveScroll: true })
}
</script>

<template>
  <div class="overflow-hidden rounded-md border border-border bg-surface">
    <div class="flex items-center gap-4 p-4">
      <Link :href="localePath(item.editUrl)" class="flex min-w-0 flex-1 items-center gap-4">
        <div class="size-14 shrink-0 overflow-hidden rounded-md bg-primary-tint">
          <img v-if="item.thumb" :src="item.thumb" alt="" class="size-full object-cover" />
        </div>
        <div class="min-w-0 flex-1">
          <p class="truncate font-semibold text-heading">{{ item.naslov }}</p>
          <p class="text-[13px] text-text-muted">{{ meta }}</p>
        </div>
      </Link>
      <div class="flex flex-col items-end gap-1">
        <BaseBadge v-if="item.status" :variant="item.status" />
        <BaseBadge v-if="item.pendingStanje === 'na_cekanju'" variant="na-odobrenju" :label="$t('acc.pendingChangesBadge')" />
        <BaseBadge v-else-if="item.pendingStanje === 'vraceno'" variant="odbijeno" :label="$t('acc.returnedBadge')" />
      </div>
      <div class="flex gap-2">
        <Link
          :href="localePath(item.editUrl)"
          class="grid size-9 place-items-center rounded-md bg-surface-alt text-text-muted hover:text-primary"
          :aria-label="$t('ui.edit')"
        >
          <BaseIcon name="pencil" :size="16" />
        </Link>
        <button
          v-if="item.deleteUrl"
          type="button"
          class="grid size-9 place-items-center rounded-md bg-surface-alt text-text-muted hover:text-error"
          :aria-label="$t('ui.delete')"
          @click="obrisi"
        >
          <BaseIcon name="trash-2" :size="16" />
        </button>
      </div>
    </div>
    <div
      v-if="item.reason"
      class="flex items-start gap-2 border-t border-border bg-error-tint px-4 py-2.5 text-[13px] text-error"
    >
      <BaseIcon name="info" :size="16" class="mt-0.5 shrink-0" />
      <span>{{ item.reasonTip === 'vraceno' ? $t('acc.returnedReason') : $t('acc.rejectionReason') }} {{ item.reason }}</span>
    </div>
    <div
      v-if="item.pendingRazlog"
      class="flex items-start gap-2 border-t border-border bg-error-tint px-4 py-2.5 text-[13px] text-error"
    >
      <BaseIcon name="info" :size="16" class="mt-0.5 shrink-0" />
      <span>{{ $t('acc.changesReturned') }} <span class="font-semibold">{{ item.pendingRazlog }}</span></span>
    </div>
  </div>
</template>
