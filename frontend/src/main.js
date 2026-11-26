import "./assets/main.css";

import { createApp } from "vue";
import { createPinia } from "pinia";

import App from "./App.vue";
import routeur from "./router";

const application = createApp(App);

// Pinia AVANT le routeur : le routeur utilise le store de l'utilisateur.
application.use(createPinia());
application.use(routeur);

application.mount("#app");