<script setup>
import { onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { Compass, Menu, X, MoveUpRight, Send } from 'lucide-vue-next';
import { api } from './api';
import SocialContacts from './SocialContacts.vue';

const route = useRoute();
const menuOpen = ref(false);
const company = ref(null);
const companyFailed = ref(false);

onMounted(async () => {
    try {
        company.value = (await api('company')).data;
    } catch {
        companyFailed.value = true;
    }
});
const email = ref('');
const status = ref('');
const failed = ref(false);
const busy = ref(false);

watch(() => route.fullPath, () => { menuOpen.value = false; });

async function subscribe() {
    busy.value = true;
    status.value = '';
    failed.value = false;
    try {
        status.value = (await api('newsletter', { email: email.value })).message;
        email.value = '';
    } catch (error) {
        failed.value = true;
        status.value = error.message;
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <a class="skip" href="#main-content">Skip to content</a>
    <header class="header">
        <div class="shell header-inner">
            <RouterLink class="brand" to="/"><img v-if="company?.logo" class="company-logo" :src="company.logo" alt="AirVisaMate"><template v-else><span class="brand-icon"><Compass :size="23" /></span> AirVisaMate<span class="brand-dot">.</span></template></RouterLink>
            <button class="menu-toggle" type="button" :aria-expanded="menuOpen" aria-controls="primary-nav" :aria-label="menuOpen ? 'Close menu' : 'Open menu'" @click="menuOpen = !menuOpen">
                <X v-if="menuOpen" /><Menu v-else />
            </button>
            <nav id="primary-nav" :class="{ open: menuOpen }" aria-label="Main navigation">
                <RouterLink to="/" exact-active-class="active">Home</RouterLink>
                <RouterLink to="/packages" :class="{ active: route.name === 'packages' && route.query.category !== 'umrah' }">Tours</RouterLink>
                <RouterLink to="/hotels" exact-active-class="active">Hotels & resorts</RouterLink>
                <RouterLink :to="{ name: 'packages', query: { category: 'umrah' } }" :class="{ active: route.query.category === 'umrah' }">Hajj & Umrah</RouterLink>
                <RouterLink to="/about" exact-active-class="active">About</RouterLink>
                <RouterLink to="/contact" exact-active-class="active">Contact</RouterLink>
            </nav>
            <RouterLink class="button header-cta" to="/packages">Plan a trip <MoveUpRight :size="15" /></RouterLink>
        </div>
    </header>
    <main id="main-content"><RouterView :key="route.path" :company="company" :company-failed="companyFailed" /></main>
    <footer class="footer">
        <div class="shell footer-grid">
            <div>
                <RouterLink class="brand" to="/"><img v-if="company?.logo" class="company-logo" :src="company.logo" alt="AirVisaMate"><template v-else><span class="brand-icon"><Compass :size="23" /></span> AirVisaMate<span class="brand-dot">.</span></template></RouterLink>
                <p>Tours, stays, and travel support in Bangladesh and beyond.</p>
                <SocialContacts :company="company" />
            </div>
            <div class="footer-links">
                <h2>Explore</h2>
                <RouterLink to="/packages">Tour packages</RouterLink>
                <RouterLink to="/hotels">Hotels & resorts</RouterLink>
                <RouterLink :to="{ path: '/', hash: '#services' }">Travel services</RouterLink>
                <RouterLink to="/contact">Contact</RouterLink>
            </div>
            <div>
                <h2>Travel updates</h2>
                <form class="newsletter" @submit.prevent="subscribe">
                    <input v-model="email" type="email" required maxlength="254" placeholder="Email address" aria-label="Newsletter email address">
                    <button type="submit" :disabled="busy" aria-label="Subscribe"><Send :size="19" /></button>
                </form>
                <p v-if="status" :class="{ error: failed }" role="status">{{ status }}</p>
            </div>
        </div>
        <div class="shell footer-bottom">© {{ new Date().getFullYear() }} AirVisaMate · Prototype with sample listings and prices</div>
    </footer>
</template>
