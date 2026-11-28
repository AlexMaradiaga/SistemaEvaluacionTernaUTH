<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { ArrowUpRight, FolderOpen, Plus, Search } from 'lucide-vue-next'
import Button from 'primevue/button'
import AppShell from '../Components/AppShell.vue'
import HeaderForm from '../Components/HeaderForm.vue'
import { displayDate, roleLabels, type Role, type Teacher, type User } from '../types'

interface Summary { id: number; student: string; account: string; career: string; topic: string; defense_date: string | null; roles: Role[]; finalized: number }
const props = defineProps<{ search: string; teachers: Teacher[]; records: { data: Summary[]; total: number; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null } }>()
const page = usePage<{ auth: { user: User } }>()
const admin = computed(() => page.props.auth.user.role === 'admin')
const title = computed(() => admin.value ? 'Expedientes de graduación' : 'Mis expedientes')
const search = ref(props.search)
const editing = ref(false)
function applySearch() {
    router.get('/', search.value.trim() ? { q: search.value.trim() } : {}, { preserveState: true, replace: true })
}
</script>

<template>
    <Head :title="title" />
    <AppShell>
        <div class="page-heading">
            <div><h1>{{ title }}</h1><p>{{ admin ? 'Organiza los trabajos de graduación y sus evaluadores.' : 'Registra las asesorías y evaluaciones de tus asignaciones.' }}</p></div>
            <Button v-if="admin && !editing" class="btn primary" @click="editing = true"><Plus :size="18" /> Nuevo expediente</Button>
        </div>
        <HeaderForm v-if="editing" :teachers="teachers" @close="editing = false" />
        <section class="card directory">
            <div class="directory-head">
                <h2>{{ records.total }} {{ records.total === 1 ? 'expediente' : 'expedientes' }}</h2>
                <form class="search" @submit.prevent="applySearch">
                    <label class="lookup"><Search :size="17" /><input v-model="search" type="search" aria-label="Buscar expedientes" placeholder="Nombre, cuenta o tema"></label>
                    <Button type="submit" class="btn secondary" label="Buscar" />
                </form>
            </div>
            <div v-if="records.data.length" class="table-scroll">
                <table class="listing">
                    <thead><tr><th>Egresado</th><th>{{ admin ? 'Carrera' : 'Asignación' }}</th><th>Defensa</th><th>Evaluaciones</th><th><span class="sr-only">Abrir</span></th></tr></thead>
                    <tbody>
                        <tr v-for="record in records.data" :key="record.id">
                            <td><strong>{{ record.student }}</strong><small>{{ record.account }}</small></td>
                            <td>{{ admin ? record.career : record.roles.map(role => roleLabels[role]).join(', ') }}</td>
                            <td>{{ displayDate(record.defense_date) }}</td>
                            <td><span class="status" :class="{ complete: record.finalized === record.roles.length }">{{ record.finalized }} de {{ record.roles.length }} finalizadas</span></td>
                            <td><Link class="row-link" :href="`/expedientes/${record.id}`" :aria-label="'Abrir expediente de ' + record.student">Abrir <ArrowUpRight :size="16" /></Link></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="empty"><span class="empty-icon"><FolderOpen :size="27" /></span><h3>{{ search ? 'No encontramos expedientes' : 'Aún no hay expedientes' }}</h3><p>{{ search ? 'Prueba con otro nombre, número de cuenta o tema.' : (admin ? 'Crea un expediente para registrar el encabezado y asignar a sus docentes.' : 'Aquí aparecerán las asignaciones de administración.') }}</p></div>
            <div v-if="records.last_page > 1" class="pagination">
                <Link v-if="records.prev_page_url" :href="records.prev_page_url" class="btn secondary">Anterior</Link>
                <span>Página {{ records.current_page }} de {{ records.last_page }}</span>
                <Link v-if="records.next_page_url" :href="records.next_page_url" class="btn secondary">Siguiente</Link>
            </div>
        </section>
    </AppShell>
</template>
