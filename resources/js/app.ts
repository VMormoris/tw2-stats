import 'bootstrap/dist/css/bootstrap.min.css';
import 'fork-awesome/css/fork-awesome.min.css';
import 'bootstrap';
import { createApp } from 'vue';
import App from './App.vue';
import { router } from './router';

createApp(App).use(router).mount('#app');
