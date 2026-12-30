import { createApp } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import App from './App.vue';
import TravelPage from './TravelPage.vue';
import '../css/app.css';

const routes = [
    { path: '/', name: 'home' },
    { path: '/packages', name: 'packages', meta: { type: 'tour', title: 'Tour packages' } },
    { path: '/hotels', name: 'hotels', meta: { type: 'hotel', title: 'Hotels & resorts' } },
    { path: '/service/:slug', name: 'service' },
    { path: '/hotels/:slug', name: 'hotel' },
    { path: '/about', name: 'about' },
    { path: '/contact', name: 'contact' },
    { path: '/:pathMatch(.*)*', name: 'missing' },
].map(route => ({ ...route, component: TravelPage }));

const appRoot = document.getElementById('app');
if (appRoot) {
    const router = createRouter({
        history: createWebHistory(),
        routes,
        scrollBehavior(to, from, savedPosition) {
            if (savedPosition) return savedPosition;
            if (to.hash) return { el: to.hash, top: 85 };
            return to.path !== from.path ? { top: 0 } : false;
        },
    });

    createApp(App).use(router).mount(appRoot);
}

const upload = document.querySelector('[data-image-upload]');

if (upload) {
    const input = upload.querySelector('input[type="file"]');
    const preview = upload.querySelector('[data-photo-preview]');
    const placeholder = upload.querySelector('[data-photo-placeholder]');
    const status = upload.closest('section').querySelector('[data-photo-status]');
    const maxSize = Number(upload.dataset.imageUpload);
    const currentPhoto = preview.getAttribute('src');
    let previewUrl;

    input.addEventListener('change', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = undefined;
        input.setCustomValidity('');

        const photo = input.files[0];
        const tooLarge = photo && photo.size > maxSize * 1024 * 1024;
        if (tooLarge) {
            input.setCustomValidity('Choose an image that is ' + maxSize + ' MB or smaller.');
        } else if (photo) {
            previewUrl = URL.createObjectURL(photo);
        }

        const source = previewUrl || currentPhoto;
        if (source) preview.src = source;
        else preview.removeAttribute('src');

        preview.hidden = !source;
        placeholder.hidden = Boolean(source);
        status.textContent = tooLarge ? input.validationMessage : photo?.name ?? '';
        status.classList.toggle('error', Boolean(tooLarge));
    });
}

const destinationSelect = document.getElementById('listing-destination');

if (destinationSelect) {
    import('./destination-select')
        .then(({ enhanceDestinationSelect }) => enhanceDestinationSelect(destinationSelect))
        .catch(error => console.warn('Destination search could not load.', error));
}
