<script setup>
import AppHeader from '@/Components/AppHeader.vue'
import AppFooter from '@/Components/AppFooter.vue'
import { Toaster } from 'vue-sonner';

</script>

<template>

    <div class="app-shell">
        <Toaster position="top-right" theme="light" richColors :close-button="true" :visible-toasts="4" :offset="24" />


        <AppHeader />

        <main class="main-content">
            <slot />
        </main>

        <AppFooter />
    </div>
</template>
