<script setup>
import { CalendarDays, MapPin, MoveUpRight } from 'lucide-vue-next';
import { listingImage } from './api';

defineProps({ item: { type: Object, required: true } });
</script>

<template>
    <RouterLink class="listing-card" :to="{ name: item.type === 'hotel' ? 'hotel' : 'service', params: { slug: item.slug }, query: { date: $route.query.date, guests: $route.query.guests } }">
        <div class="card-image">
            <img :src="listingImage(item.image)" alt="" loading="lazy" width="440" height="265">
            <span v-if="item.type === 'tour'" class="duration"><CalendarDays :size="14" /> {{ item.duration }}</span>
        </div>
        <div class="card-copy">
            <p class="location"><MapPin :size="14" /> {{ item.location }}</p>
            <h3>{{ item.name }}</h3>
            <p>{{ item.description }}</p>
            <div class="card-bottom">
                <span v-if="item.price"><strong>৳{{ item.price.toLocaleString('en-BD') }}</strong><small v-if="item.type === 'hotel'"> / night</small></span>
                <strong v-else>View service</strong>
                <span class="card-arrow"><MoveUpRight :size="17" /></span>
            </div>
        </div>
    </RouterLink>
</template>
