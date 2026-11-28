import { createInertiaApp } from '@inertiajs/vue3'
import { createApp, h, type DefineComponent } from 'vue'
import PrimeVue from 'primevue/config'
import '../css/app.css'

export interface InstallEvent extends Event {
    prompt(): Promise<void>
    userChoice: Promise<{ outcome: string }>
}

declare global {
    interface Window { uthInstall?: InstallEvent }
}

window.addEventListener('beforeinstallprompt', event => {
    event.preventDefault()
    window.uthInstall = event as InstallEvent
    window.dispatchEvent(new Event('uth-install-ready'))
})
window.addEventListener('appinstalled', () => {
    delete window.uthInstall
    window.dispatchEvent(new Event('uth-install-ready'))
})

if (import.meta.env.PROD && 'serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(error => console.error('No se pudo iniciar la PWA.', error))
}

const pages = import.meta.glob<{ default: DefineComponent }>('./Pages/*.vue')

void createInertiaApp({
    title: title => title + ' · Evaluación UTH',
    resolve: async name => {
        const load = pages[`./Pages/${name}.vue`]
        if (!load) throw new Error(`Página desconocida: ${name}`)
        return (await load()).default
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).use(PrimeVue, { unstyled: true }).mount(el)
    },
})
