import 'fork-awesome/css/fork-awesome.min.css';
import '@fontsource-variable/figtree/index.css';
import '@fontsource/cormorant-garamond/latin-600.css';
import '../css/app.css';
import '../css/statistics.css';
import 'bootstrap/js/dist/dropdown';
import { createApp } from 'vue';
import App from './App.vue';
import { router } from './router';

createApp(App).use(router).mount('#app');
