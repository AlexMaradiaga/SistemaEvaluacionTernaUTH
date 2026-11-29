<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { Download, FolderOpen, GraduationCap, LogOut, Menu, UsersRound, X } from 'lucide-vue-next'
import type { User } from '../types'

const page = usePage<{ auth: { user: User }; notice?: string }>()
const open = ref(false)
const installable = ref(Boolean(window.uthInstall))
const offline = ref(!navigator.onLine)
const user = computed(() => page.props.auth.user)
const initials = computed(() => user.value.name.trim().split(/\s+/).slice(0, 2).map(word => word[0]).join('').toUpperCase())
const refreshInstall = () => { installable.value = Boolean(window.uthInstall) }
const refreshNetwork = () => { offline.value = !navigator.onLine }
onMounted(() => {
    window.addEventListener('uth-install-ready', refreshInstall)
    window.addEventListener('online', refreshNetwork)
    window.addEventListener('offline', refreshNetwork)
})
onUnmounted(() => {
    window.removeEventListener('uth-install-ready', refreshInstall)
    window.removeEventListener('online', refreshNetwork)
    window.removeEventListener('offline', refreshNetwork)
})
async function install() {
    const prompt = window.uthInstall
    if (!prompt) return
    await prompt.prompt()
    await prompt.userChoice
    delete window.uthInstall
    refreshInstall()
}
</script>

<template>
    <div class="shell">
        <button v-if="open" type="button" class="nav-backdrop" aria-label="Cerrar menú" @click="open = false"></button>
        <aside class="sidebar" :class="{ 'is-open': open }">
            <Link href="/" class="brand" @click="open = false">
                <span class="brand-mark"><GraduationCap :size="24" /></span>
                <span><strong>Evaluación UTH</strong><small>Trabajos de graduación</small></span>
            </Link>
            <nav class="navigation" aria-label="Navegación principal">
                <Link href="/" :class="{ current: !page.url.startsWith('/docentes') }" @click="open = false">
                    <FolderOpen :size="19" /> {{ user.role === 'admin' ? 'Expedientes' : 'Mis expedientes' }}
                </Link>
                <Link v-if="user.role === 'admin'" href="/docentes" :class="{ current: page.url.startsWith('/docentes') }" @click="open = false">
                    <UsersRound :size="19" /> Docentes
                </Link>
            </nav>
            <div class="sidebar-foot">
                <button v-if="installable" class="nav-action" type="button" @click="install"><Download :size="18" /> Instalar aplicación</button>
                <div class="identity">
                    <span class="avatar">{{ initials }}</span>
                    <div><strong>{{ user.name }}</strong><small>{{ user.role === 'admin' ? 'Administración' : 'Docente' }}</small></div>
                </div>
                <Link href="/salir" method="post" as="button" class="nav-action logout">
                    <LogOut :size="18" aria-hidden="true" /> Salir
                </Link>
            </div>
        </aside>
        <div class="main">
            <header class="topbar">
                <button type="button" class="mobile-toggle btn ghost" :aria-expanded="open" aria-label="Menú" @click="open = !open">
                    <X v-if="open" :size="20" /><Menu v-else :size="20" />
                </button>
                <span>Gestión de graduación</span>
                <span class="top-role">{{ user.role === 'admin' ? 'Administración' : 'Portal docente' }}</span>
            </header>
            <main class="content">
                <p v-if="offline" class="alert warning" role="status">Sin conexión. Reconéctate para consultar o guardar cambios.</p>
                <p v-if="page.props.notice" class="alert success" role="status">{{ page.props.notice }}</p>
                <slot />
            </main>
        </div>
    </div>
</template>
