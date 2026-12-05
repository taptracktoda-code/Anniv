import '@fontsource-variable/playfair-display';
import '@fontsource-variable/cormorant-garamond';
import '@fontsource-variable/cormorant-garamond/wght-italic.css';
import '@fontsource-variable/dancing-script';
import '@fontsource-variable/caveat';
import '@fontsource/poppins/latin-400.css';
import '@fontsource/poppins/latin-500.css';
import '@fontsource/poppins/latin-600.css';
import Alpine from 'alpinejs';
import gsap from 'gsap';
import { startExperience } from '../../public/assets/app.js';

window.Alpine = Alpine;
Alpine.data('featureEditor', () => ({ changed: false }));
Alpine.start();
startExperience(gsap);