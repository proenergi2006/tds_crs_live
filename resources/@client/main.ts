// import { createApp } from "vue";
// import { createPinia } from "pinia";
// import axios from 'axios'
// import App from "./App.vue";
// import router from "./router";
// import "./assets/css/app.css";
// import { useAuthStore } from './stores/auth'
// import 'sweetalert2/dist/sweetalert2.min.css'
// import Vue3SignaturePad from 'vue3-signature-pad';

// // ganti sesuai URL Laravel Anda
// axios.defaults.baseURL = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000'
// const token = localStorage.getItem('access_token')
// if (token) {
//   axios.defaults.headers.common['Authorization'] = `Bearer ${token}`
// }

// const app = createApp(App);
// app.config.globalProperties.$axios = axios

// app.use(createPinia());
// app.use(router);

// // Install vue-signature-pad plugin
// app.component('Vue3SignaturePad', Vue3SignaturePad);

// app.mount("#app");

// const auth = useAuthStore()

// const idleEvents = ['mousemove', 'keydown', 'click', 'scroll', 'touchstart']

// idleEvents.forEach(event => {
//   window.addEventListener(
//     event,
//     () => {
//       auth.resetIdleTimer()
//     },
//     { passive: true }
//   )
// })

// // setelah mount, fetch user jika ada token
// if (token) {
//     const auth = useAuthStore(pinia)
//     auth.fetchUser()
//   }

// // setelah mount, hook router untuk update title
// router.afterEach(to => {
//   // bungkus nama route atau meta.title dengan prefix "Halaman "
//   const base = to.meta.title || (typeof to.name === 'string' ? to.name : '')
//   document.getElementById('app-title')!.textContent = `Halaman ${base}`
// })

import { createApp } from "vue";
import { createPinia } from "pinia";
import axios from "axios";
import App from "./App.vue";
import router from "./router";
import "@fontsource-variable/sora";
import "@fontsource/jetbrains-mono/400.css";
import "@fontsource/jetbrains-mono/700.css";
import "./assets/css/app.css";
import "sweetalert2/dist/sweetalert2.min.css";
import Vue3SignaturePad from "vue3-signature-pad";
import { installAuthInterceptor } from "./utils/httpAuthInterceptor";
import { installRevealGate } from "./utils/revealGate";
import { useDarkModeClass } from "./composables/useDarkModeClass";

// ganti sesuai URL Laravel Anda
axios.defaults.baseURL =
  import.meta.env.VITE_API_URL || "http://127.0.0.1:8000";
const token = localStorage.getItem("access_token");
if (token) {
  axios.defaults.headers.common["Authorization"] = `Bearer ${token}`;
}

// interceptor 401 di-extract ke sini biar main.ts & resourceApi.ts share logic yang sama
installAuthInterceptor(axios);
installRevealGate(axios);

const app = createApp(App);
app.config.globalProperties.$axios = axios;

const pinia = createPinia();
app.use(pinia);
useDarkModeClass();
//app.use(createPinia());
app.use(router);

// Install vue-signature-pad plugin
app.component("Vue3SignaturePad", Vue3SignaturePad);

app.mount("#app");

// setelah mount, hook router untuk update title
router.afterEach((to) => {
  // bungkus nama route atau meta.title dengan prefix "Halaman "
  const base = to.meta.title || (typeof to.name === "string" ? to.name : "");
  document.getElementById("app-title")!.textContent = `TDS - ${base}`;
});
