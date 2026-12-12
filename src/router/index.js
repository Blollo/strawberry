import { createRouter, createWebHashHistory } from 'vue-router';
import { routes } from './routes.js';

export default createRouter({
  history: createWebHashHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior(_to, _from, savedPosition) {
    return savedPosition || { top: 0, left: 0 };
  },
});
