<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ArrowLeft, ArrowRight, BedDouble, CalendarDays, Compass, FileCheck, Headset, MapPin, MoveUpRight, Plane, Search, ShieldCheck, Users } from 'lucide-vue-next';
import { api, listingImage } from './api';
import SocialContacts from './SocialContacts.vue';
import ListingCard from './ListingCard.vue';

defineProps({
    company: { type: Object, default: null },
    companyFailed: Boolean,
});

const route = useRoute();
const destinations = ref([]);

onMounted(async () => {
    if (route.name !== 'home') return;

    try {
        destinations.value = (await api('destinations')).data;
    } catch {
        // The tour catalog remains available when destination suggestions fail.
    }
});
const router = useRouter();
const entries = ref([]);
const listing = ref(null);
const loading = ref(false);
const loadError = ref('');
const activeSlide = ref(0);
const homeCategory = ref('');
const destination = ref(route.query.q ?? '');
const date = ref(route.query.date ?? '');
const guests = ref(Number(route.query.guests) || (route.params.slug ? 2 : ''));
const name = ref('');
const email = ref('');
const status = ref('');
const reference = ref('');
const failed = ref(false);
const sending = ref(false);
const today = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Dhaka' }).format();
const categories = [
    { value: '', label: 'All trips' },
    { value: 'bangladesh', label: 'Bangladesh' },
    { value: 'international', label: 'International' },
    { value: 'umrah', label: 'Hajj & Umrah' },
];
const slides = [
    { image: 'hero', label: 'BANGLADESH & BEYOND', title: 'Go somewhere worth remembering.', copy: 'Find your next tour, a place to stay, or help planning the trip.', position: 'center 54%' },
    {
        image: 'coxs-bazar',
        label: 'BANGLADESH COAST',
        title: 'Discover Cox’s Bazar.',
        copy: 'Explore beachside stays and coastal tours along the Bay of Bengal.',
        position: 'center 48%',
    },
    { image: 'umrah', label: 'HAJJ & UMRAH', title: 'Plan your pilgrimage.', copy: 'Explore guided journeys and arrange accommodation and transfers.', position: 'center 54%' },
];
const serviceIcons = [FileCheck, Plane, Compass, BedDouble];
const slide = computed(() => slides[activeSlide.value]);
const category = computed(() => route.name === 'home' ? homeCategory.value : route.query.category ?? '');
const tours = computed(() => entries.value.filter(item => item.type === 'tour' && (!category.value || item.category === category.value)));
const hotels = computed(() => entries.value.filter(item => item.type === 'hotel'));
const services = computed(() => entries.value.filter(item => item.type === 'service'));
const detail = computed(() => Boolean(route.params.slug));

watch(() => [route.name, route.params.slug, route.query.category, route.query.q], async (_, __, onCleanup) => {
    if (!route.meta.type && route.name !== 'home' && !detail.value) return;
    const controller = new AbortController();
    onCleanup(() => controller.abort());
    loading.value = true;
    loadError.value = '';
    if (route.meta.type) destination.value = route.query.q ?? '';
    try {
        if (detail.value) {
            const item = (await api('catalog/' + encodeURIComponent(route.params.slug), undefined, controller.signal)).data;
            if ((route.name === 'hotel') !== (item.type === 'hotel')) throw new Error('This listing could not be found.');
            listing.value = item;
        } else {
            const filters = new URLSearchParams();
            if (route.meta.type) filters.set('type', route.meta.type);
            if (route.query.category) filters.set('category', route.query.category);
            if (route.query.q) filters.set('q', route.query.q);
            entries.value = (await api('catalog?' + filters, undefined, controller.signal)).data;
        }
    } catch (error) {
        if (!controller.signal.aborted) loadError.value = error.message;
    } finally {
        if (!controller.signal.aborted) loading.value = false;
    }
}, { immediate: true });

function search() {
    router.push({ name: route.name === 'hotels' ? 'hotels' : 'packages', query: {
        ...route.query,
        q: destination.value.trim() || undefined,
        date: date.value || undefined,
        guests: guests.value || undefined,
    } });
}

function filter(value) {
    if (route.name === 'home') {
        homeCategory.value = value;
        return;
    }
    router.push({ query: { ...route.query, category: value || undefined } });
}

function cycle(direction) {
    activeSlide.value = (activeSlide.value + direction + slides.length) % slides.length;
}

async function submitBooking() {
    status.value = '';
    reference.value = '';
    failed.value = false;
    sending.value = true;
    try {
        const result = await api('bookings', {
            name: name.value,
            email: email.value,
            slug: listing.value.slug,
            date: date.value,
            guests: guests.value,
        });
        status.value = result.message;
        reference.value = result.reference;
        name.value = '';
        email.value = '';
    } catch (error) {
        failed.value = true;
        status.value = error.message;
    } finally {
        sending.value = false;
    }
}
</script>

<template>
    <template v-if="route.name === 'home'">
        <section class="hero" aria-label="Featured travel" :style="{ '--hero-image': 'url(/images/' + slide.image + '.jpg)', '--hero-position': slide.position }">
            <div class="shell hero-inner">
                <div class="hero-copy" aria-live="polite">
                    <p class="eyebrow"><span></span>{{ slide.label }}</p>
                    <h1>{{ slide.title }}</h1>
                    <p class="hero-description">{{ slide.copy }}</p>
                </div>
                <div class="slides">
                    <button type="button" aria-label="Previous slide" @click="cycle(-1)"><ArrowLeft :size="18" /></button>
                    <button type="button" aria-label="Next slide" @click="cycle(1)"><ArrowRight :size="18" /></button>
                </div>
            </div>
        </section>
        <div class="shell search-wrap">
            <form class="search-panel" role="search" aria-label="Find trips" @submit.prevent="search">
                <label><MapPin /><span>Destination<input v-model="destination" maxlength="120" placeholder="Enter a destination" list="destination-options"></span></label>
                <label><CalendarDays /><span>Travel date<input v-model="date" type="date" :min="today"></span></label>
                <label><Users /><span>Travelers<input v-model.number="guests" type="number" min="1" max="30" placeholder="e.g. 2"></span></label>
                <button class="button" type="submit"><Search :size="18" /> Find trips</button>
            </form>
        </div>
        <datalist id="destination-options">
            <option v-for="place in destinations" :key="place.id" :value="place.name" />
        </datalist>
        <ul class="shell travel-stats" aria-label="AirVisaMate at a glance">
            <li><Users aria-hidden="true" /><span><strong>10,000+</strong> Happy Travelers</span></li>
            <li><CalendarDays aria-hidden="true" /><span><strong>500+</strong> Tour Packages</span></li>
            <li><Headset aria-hidden="true" /><span><strong>24/7</strong> Customer Support</span></li>
            <li><ShieldCheck aria-hidden="true" /><span><strong>100%</strong> Trusted Service</span></li>
        </ul>
        <section v-if="destinations.length" class="shell section" aria-labelledby="destinations-heading">
            <div class="section-heading"><h2 id="destinations-heading">Explore destinations</h2></div>
            <div class="service-grid">
                <RouterLink v-for="place in destinations" :key="place.id" class="service-card" :to="{ name: 'packages', query: { q: place.name } }">
                    <h3>{{ place.name }}</h3>
                    <p v-if="place.description">{{ place.description }}</p>
                </RouterLink>
            </div>
        </section>
        <section id="services" class="shell section">
            <div class="section-heading"><div><p class="eyebrow">TRAVEL SERVICES</p><h2>Help with the details.</h2></div></div>
            <p v-if="loadError" class="error" role="alert">{{ loadError }}</p>
            <p v-else-if="loading" role="status">Loading travel services…</p>
            <div v-else class="service-grid">
                <RouterLink v-for="(item, index) in services" :key="item.slug" class="service-card" :to="{ name: 'service', params: { slug: item.slug } }">
                    <span class="service-icon"><component :is="serviceIcons[index]" :size="22" /></span>
                    <MoveUpRight class="service-arrow" :size="16" />
                    <h3>{{ item.name }}</h3><p>{{ item.description }}</p>
                </RouterLink>
            </div>
        </section>
    </template>

    <section v-if="route.meta.type" class="page-intro">
        <div class="shell">
            <p class="eyebrow">EXPLORE AirVisaMate</p>
            <h1>{{ category === 'umrah' ? 'Hajj & Umrah' : route.meta.title }}</h1>
            <p v-if="route.query.date">Travel request for {{ route.query.date }}<template v-if="route.query.guests"> · {{ route.query.guests }} {{ Number(route.query.guests) === 1 ? 'traveler' : 'travelers' }}</template></p>
            <form class="catalog-search" role="search" @submit.prevent="search">
                <input v-model="destination" aria-label="Search destinations" placeholder="Search destinations" maxlength="120">
                <button class="button" type="submit"><Search :size="18" /> Search</button>
            </form>
        </div>
    </section>

    <section v-if="route.name === 'home' || route.meta.type === 'tour'" id="tour-packages" class="section catalog-section">
        <div class="shell">
            <div v-if="route.name === 'home'" class="section-heading">
                <div><p class="eyebrow">TOUR PACKAGES</p><h2>Find your next trip.</h2></div>
                <RouterLink class="outline" to="/packages">Explore all tours <MoveUpRight :size="16" /></RouterLink>
            </div>
            <div class="filters" aria-label="Filter tour packages">
                <button v-for="option in categories" :key="option.value" type="button" :aria-pressed="category === option.value" @click="filter(option.value)">{{ option.label }}</button>
            </div>
            <p v-if="loading" role="status">Loading trips…</p>
            <p v-else-if="loadError && route.meta.type" class="error" role="alert">{{ loadError }}</p>
            <p v-else-if="!loadError && !tours.length" role="status">No trips match your search.</p>
            <div v-else class="listing-grid">
                <ListingCard v-for="item in (route.name === 'home' ? tours.slice(0, 3) : tours)" :key="item.slug" :item="item" />
            </div>
        </div>
    </section>

    <section v-if="route.name === 'home' || route.meta.type === 'hotel'" id="featured-hotels" class="shell section">
        <div v-if="route.name === 'home'" class="section-heading">
            <div><p class="eyebrow">HOTELS & RESORTS</p><h2>Find a place to stay.</h2></div>
            <RouterLink class="outline" to="/hotels">Explore stays <MoveUpRight :size="16" /></RouterLink>
        </div>
        <p v-if="loading" role="status">Loading stays…</p>
        <p v-else-if="loadError && route.meta.type" class="error" role="alert">{{ loadError }}</p>
        <p v-else-if="!loadError && !hotels.length" role="status">No stays match your search.</p>
        <div v-else class="listing-grid"><ListingCard v-for="item in hotels" :key="item.slug" :item="item" /></div>
    </section>

    <template v-if="detail">
        <div v-if="loading" class="shell section" role="status">Loading listing…</div>
        <div v-else-if="loadError" class="shell section" role="alert"><h1>Listing unavailable</h1><p>{{ loadError }}</p><RouterLink to="/">Return home</RouterLink></div>
        <template v-else-if="listing">
            <section class="page-intro"><div class="shell"><p class="eyebrow">{{ listing.location }}</p><h1>{{ listing.name }}</h1><p>{{ listing.duration }}</p></div></section>
            <section class="shell section detail-grid">
                <div class="detail-copy">
                    <img :src="listingImage(listing.image)" alt="" width="720" height="420">
                    <h2>Overview</h2><p>{{ listing.description }}</p>
                    <p v-if="listing.price">From <strong>৳{{ listing.price.toLocaleString('en-BD') }}</strong><span v-if="listing.type === 'hotel'"> per night</span></p>
                </div>
                <form class="request-form" @submit.prevent="submitBooking">
                    <h2>{{ listing.type === 'hotel' ? 'Request a room' : listing.type === 'service' ? 'Request a consultation' : 'Request a booking' }}</h2>
                    <p>Send your preferred date and group size for manual confirmation.</p>
                    <label>Full name<input v-model="name" autocomplete="name" required maxlength="100"></label>
                    <label>Email address<input v-model="email" autocomplete="email" type="email" required maxlength="254"></label>
                    <label>Preferred date<input v-model="date" type="date" :min="today" required></label>
                    <label>Travelers<input v-model.number="guests" type="number" min="1" max="30" required></label>
                    <button class="button" :disabled="sending" type="submit">Send request</button>
                    <p v-if="status" :class="{ error: failed }" role="status">{{ status }} <span v-if="reference">Reference {{ reference }}</span></p>
                </form>
            </section>
        </template>
    </template>

    <template v-if="route.name === 'about' || route.name === 'contact'">
        <section class="page-intro"><div class="shell"><p class="eyebrow">AirVisaMate</p><h1>{{ route.name === 'about' ? 'About AirVisaMate' : 'Contact us' }}</h1></div></section>
        <section v-if="route.name === 'about'" class="shell section detail-grid">
            <div>
                <h2>Travel in Bangladesh and beyond</h2>
                <p>Browse tours, find a place to stay, and get help with flights, visas, and pilgrimage planning.</p>
                <RouterLink class="button" to="/packages">Browse tours</RouterLink>
            </div>
        </section>
        <section v-else class="shell section" aria-labelledby="contact-details">
            <h2 id="contact-details">Contact details</h2>
            <address v-if="company?.address || company?.phones.length || company?.email || company?.facebook_url || company?.whatsapp_url" class="company-contact">
                <p v-if="company.address">{{ company.address }}</p>
                <ul v-if="company.phones.length">
                    <li v-for="phone in company.phones" :key="phone"><a :href="'tel:' + phone.replace(/[^+\d]/g, '')">{{ phone }}</a></li>
                </ul>
                <a v-if="company.email" :href="'mailto:' + company.email">{{ company.email }}</a>
                <SocialContacts :company="company" />
            </address>
            <p v-else-if="companyFailed" role="alert">Contact details are temporarily unavailable.</p>
            <p v-else-if="company">Contact details will be available here soon.</p>
            <p v-else role="status">Loading contact details…</p>
        </section>
    </template>

    <section v-if="route.name === 'missing'" class="shell section"><h1>Page unavailable</h1><RouterLink to="/">Return home</RouterLink></section>
</template>
