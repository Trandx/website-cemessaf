/**
 * CEMESSAF — scripts du site public.
 * Amélioration progressive : chaque page reste utilisable sans JavaScript.
 */
import { initNavigation } from './modules/navigation';
import { initCarousels } from './modules/carousel';
import { initYouTube } from './modules/youtube';
import { initLightbox } from './modules/lightbox';
import { initShare } from './modules/share';
import { initSplash } from './modules/splash';
import { initContactWidget } from './modules/contact-widget';
import { initAppointments } from './modules/appointments';
import { initThemePreview } from './modules/theme-preview';

document.documentElement.classList.add('js');
initSplash();

const ready = (fn) => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn());

ready(() => {
    initNavigation();
    initCarousels();
    initYouTube();
    initLightbox();
    initShare();
    initContactWidget();
    initAppointments();
    initThemePreview();
});
