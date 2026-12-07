import { createPinia } from 'pinia'
import { createApp } from 'vue'
import App from './App.vue'
import { createAppRouter } from './router.js'

const app = createApp(App)
app.use(createPinia())
app.use(createAppRouter())
app.mount('#household_account_book')
