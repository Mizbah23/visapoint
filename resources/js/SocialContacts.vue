<script setup>
import { Facebook } from 'lucide-vue-next';

defineProps({
    company: { type: Object, default: null },
});
</script>

<template>
    <div v-if="company?.facebook_url || company?.whatsapp_url" class="social-contacts">
        <a v-if="company.facebook_url" :href="company.facebook_url" target="_blank" rel="noopener noreferrer">
            <Facebook :size="18" aria-hidden="true" />
            <span>Facebook</span>
        </a>
        <a v-if="company.whatsapp_url" :href="company.whatsapp_url" target="_blank" rel="noopener noreferrer">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true">
                <path d="M17.5 14.4c-.3-.2-1.8-.9-2.1-1s-.5-.1-.7.2-.8 1-.9 1.2-.3.2-.6.1c-.3-.2-1.3-.5-2.4-1.5-.9-.8-1.5-1.7-1.7-2-.1-.3 0-.4.1-.6l.5-.5c.2-.2.2-.3.3-.5s.1-.4 0-.5l-.9-2.1c-.2-.5-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4s-1 1-1 2.4 1 2.8 1.2 3c.1.2 2 3.2 5 4.5 1.8.8 2.5.9 3.4.8.5-.1 1.8-.7 2-1.4.3-.7.3-1.3.2-1.4s-.3-.2-.6-.4Z"/>
                <path d="M12 1a11 11 0 0 0-9.5 16.5L1 23l5.7-1.5A11 11 0 1 0 12 1Zm0 20a9 9 0 0 1-4.7-1.3l-.4-.2-3.1.8.8-3-.2-.4A9 9 0 1 1 12 21Z"/>
            </svg>
            <span>WhatsApp <span class="social-contacts-number">{{ company.whatsapp_number }}</span></span>
        </a>
    </div>
</template>
