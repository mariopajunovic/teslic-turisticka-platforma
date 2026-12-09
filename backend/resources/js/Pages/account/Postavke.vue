<script setup>
import { computed } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import AccountLayout from '@/components/layout/AccountLayout.vue'
import { autorNav, biznisNav } from '@/constants/account'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseAlert from '@/components/base/BaseAlert.vue'
import BaseIcon from '@/components/base/BaseIcon.vue'
import FormField from '@/components/forms/FormField.vue'
import ToggleSwitch from '@/components/account/ToggleSwitch.vue'
import { useLocalePath } from '@/composables/useLocalePath'

const props = defineProps({
  postavke: { type: Object, required: true },
})

const page = usePage()
const { localePath } = useLocalePath()
const nav = computed(() => (page.props.auth?.user?.role === 'autor' ? autorNav : biznisNav))

const form = useForm({
  email: props.postavke.email,
  current_password: '',
  password: '',
  password_confirmation: '',
  obavijesti_status: props.postavke.obavijesti_status,
  newsletter: props.postavke.newsletter,
})

const status = computed(() => page.props.flash?.status)
const linkPoslan = computed(() => status.value === 'verification-link-sent')

function sacuvaj() {
  form.put(localePath('/nalog/postavke'), {
    preserveScroll: true,
    onSuccess: () => form.reset('current_password', 'password', 'password_confirmation'),
  })
}

function posaljiLink() {
  router.post('/email/verification-notification', {}, { preserveScroll: true })
}
</script>

<template>
  <AccountLayout :items="nav">
    <div class="space-y-6">
      <div>
        <h1 class="font-heading text-[22px] font-bold text-heading md:text-[28px]">{{ $t('acc.settings') }}</h1>
        <p class="mt-1 text-[15px] text-text-muted">{{ $t('acc.settingsDescNew') }}</p>
      </div>

      <BaseAlert v-if="status && !linkPoslan" variant="uspjeh" :title="$t('acc.saved')" :text="status" />
      <BaseAlert v-if="Object.keys(form.errors).length" variant="greska" :title="$t('auth.regErrorTitle')" :text="$t('acc.checkDataShort')" />

      <section class="space-y-5 rounded-md border border-border bg-surface p-5 md:p-7">
        <h2 class="font-heading text-lg font-bold text-heading">{{ $t('acc.accountCard') }}</h2>
        <FormField v-model="form.email" :label="$t('contact.email')" type="email" :error="form.errors.email" />
        <div v-if="!postavke.emailPotvrden" class="flex flex-col gap-3 rounded-sm bg-warning-tint px-4 py-3 text-sm text-warning sm:flex-row sm:items-center">
          <BaseIcon name="mail-warning" :size="18" class="shrink-0" />
          <span class="flex-1">{{ linkPoslan ? $t('acc.verifyLinkSent') : $t('acc.emailNotVerified') }}</span>
          <BaseButton v-if="!linkPoslan" variant="ghost" size="sm" icon="send" class="!text-warning" @click="posaljiLink">{{ $t('acc.resendLink') }}</BaseButton>
        </div>
        <FormField v-model="form.current_password" :label="$t('acc.currentPassword')" type="password" :helper="$t('acc.currentPasswordHelper')" :error="form.errors.current_password" />
        <div class="grid gap-5 md:grid-cols-2">
          <FormField v-model="form.password" :label="$t('acc.newPassword')" type="password" :error="form.errors.password" />
          <FormField v-model="form.password_confirmation" :label="$t('acc.confirmNewPassword')" type="password" :helper="$t('acc.passwordMin')" />
        </div>
      </section>

      <section class="rounded-md border border-border bg-surface p-5 md:p-7">
        <h2 class="mb-1 font-heading text-lg font-bold text-heading">{{ $t('acc.notifications') }}</h2>
        <div class="flex items-center gap-4 border-t border-border py-4">
          <div class="flex-1">
            <p class="font-semibold text-heading">{{ $t('acc.notifyStatus') }}</p>
            <p class="text-sm text-text-muted">{{ $t('acc.notifyStatusDesc') }}</p>
          </div>
          <ToggleSwitch v-model="form.obavijesti_status" :label="$t('acc.notifyStatus')" />
        </div>
        <div class="flex items-center gap-4 border-t border-border pt-4">
          <div class="flex-1">
            <p class="font-semibold text-heading">Newsletter</p>
            <p class="text-sm text-text-muted">{{ $t('acc.newsletterDesc') }}</p>
          </div>
          <ToggleSwitch v-model="form.newsletter" label="Newsletter" />
        </div>
      </section>

      <div class="flex justify-end">
        <BaseButton variant="primary" icon="check" :disabled="form.processing" @click="sacuvaj">{{ $t('acc.saveChanges') }}</BaseButton>
      </div>
    </div>
  </AccountLayout>
</template>
