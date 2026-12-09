<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import AccountLayout from '@/components/layout/AccountLayout.vue'
import { autorNav } from '@/constants/account'
import BaseBadge from '@/components/base/BaseBadge.vue'
import FormActions from '@/components/account/FormActions.vue'
import BaseAlert from '@/components/base/BaseAlert.vue'
import FormField from '@/components/forms/FormField.vue'
import FormTextarea from '@/components/forms/FormTextarea.vue'
import AvatarUpload from '@/components/account/AvatarUpload.vue'
import AuthorBlock from '@/components/common/AuthorBlock.vue'
import { useLocalePath } from '@/composables/useLocalePath'

const props = defineProps({
  profil: { type: Object, default: () => ({}) },
})

const page = usePage()
const { localePath } = useLocalePath()

const form = useForm({
  name: props.profil.name ?? '',
  bio: props.profil.bio ?? '',
  avatar: null,
  action: 'nacrt',
})

const bedz = computed(() => ({ nacrt: 'nacrt', poslano: 'na-odobrenju', vraceno: 'odbijeno', objavljeno: 'objavljeno' })[props.profil.stanje] ?? null)

const lokalni = ref(null)
watch(() => form.avatar, (f) => {
  if (lokalni.value) URL.revokeObjectURL(lokalni.value)
  lokalni.value = f ? URL.createObjectURL(f) : null
})
onBeforeUnmount(() => lokalni.value && URL.revokeObjectURL(lokalni.value))

const inicijali = computed(() => (form.name || '').split(/\s+/).filter(Boolean).slice(0, 2).map((p) => p[0]).join('').toUpperCase())
const pregled = computed(() => ({ ime: form.name, bio: form.bio, avatar: lokalni.value || props.profil.avatar || null }))

function submit(action) {
  form.action = action
  form.post(localePath('/nalog/autor/profil'), { preserveScroll: true, forceFormData: true, onSuccess: () => form.reset('avatar') })
}
</script>

<template>
  <AccountLayout :items="autorNav">
    <div class="space-y-6">
      <div>
        <div class="flex flex-wrap items-center gap-3">
          <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ $t('acc.authorProfile') }}</h1>
          <BaseBadge v-if="bedz" :variant="bedz" />
        </div>
        <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.authorProfileDesc') }}</p>
      </div>

      <BaseAlert v-if="page.props.flash?.status" variant="uspjeh" :title="$t('acc.saved')" :text="page.props.flash.status" />
      <BaseAlert v-if="profil.stanje === 'vraceno'" variant="greska" :title="$t('acc.returnedBadge')">
        <span class="font-semibold text-text">{{ profil.razlog }}</span>
      </BaseAlert>
      <BaseAlert v-else-if="profil.stanje === 'poslano'" variant="info" :title="$t('acc.pendingChangesTitle')" :text="$t('acc.profilePendingText')" />
      <BaseAlert v-if="Object.keys(form.errors).length" variant="greska" :title="$t('auth.regErrorTitle')" :text="$t('acc.checkDataShort')" />

      <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
        <AvatarUpload v-model="form.avatar" :src="profil.avatar" :initials="inicijali" :error="form.errors.avatar" />
        <FormField v-model="form.name" :label="$t('acc.fullName')" :error="form.errors.name" required />
        <FormTextarea v-model="form.bio" :label="$t('acc.biography')" :rows="5" :maxlength="500" :error="form.errors.bio" />
      </section>

      <section class="space-y-3 rounded-md border border-border bg-surface p-5 md:p-7">
        <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.authorPreview') }}</h2>
        <AuthorBlock :author="pregled" />
      </section>

      <FormActions :processing="form.processing" :dirty="form.isDirty" @submit="submit" />
    </div>
  </AccountLayout>
</template>
