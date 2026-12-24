//The pages for admins, apart from the site's (app.ts): the server decides which one opens, so they need no router
import '@fontsource-variable/figtree/index.css';
import '@fontsource/cormorant-garamond/latin-600.css';
import '../css/app.css';
import '../css/statistics.css';
import '../css/admin.css';
import { createApp } from 'vue';
import AdminLayout from './components/layout/AdminLayout.vue';

createApp(AdminLayout, { 'page': document.getElementById('app')?.dataset.page }).mount('#app');
