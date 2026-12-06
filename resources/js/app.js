import { createApp } from 'vue';
import axios from 'axios';
import App from './App.vue';

axios.defaults.withCredentials = true;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

createApp(App).mount('#app');
