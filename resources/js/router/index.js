import { createRouter, createWebHistory } from 'vue-router'
import Dashboard from '../Pages/private/Dashboard.vue'
import Components from '../Pages/private/Components.vue'

const routes = [
    { path: '/', component: Dashboard },
    { path: '/components', component: Components },
]

export default createRouter({
    history: createWebHistory(),
    routes,
})

