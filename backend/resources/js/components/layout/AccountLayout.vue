<script setup>
import { usePage } from '@inertiajs/vue3'
import AppHeader from '@/components/layout/AppHeader.vue'
import AppFooter from '@/components/layout/AppFooter.vue'
import CookieBanner from '@/components/layout/CookieBanner.vue'
import Seo from '@/components/common/Seo.vue'
import AccountSidebar from '@/components/account/AccountSidebar.vue'
import AccountTabs from '@/components/account/AccountTabs.vue'
import ConfirmDialog from '@/components/account/ConfirmDialog.vue'

const page = usePage()

defineProps({
  items: { type: Array, required: true },
})
</script>

<template>
  <div class="flex min-h-screen flex-col bg-surface">
    <Seo :seo="page.props.seo || {}" />
    <AppHeader />
    <AccountTabs :items="items" class="lg:hidden" />

    <div class="flex-1 bg-surface-alt">
      <div class="mx-auto flex w-full max-w-[var(--container-content)] gap-8 px-4 py-6 md:px-6 md:py-8">
        <div class="hidden lg:block">
          <AccountSidebar :items="items" />
        </div>
        <main class="min-w-0 flex-1">
          <slot />
        </main>
      </div>
    </div>

    <AppFooter />
    <CookieBanner />
    <ConfirmDialog />
  </div>
</template>
