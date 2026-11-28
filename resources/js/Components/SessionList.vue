<script setup lang="ts">
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { CalendarClock, Plus } from 'lucide-vue-next'
import Button from 'primevue/button'
import { displayDate, type Role, type Session } from '../types'
import ErrorList from './ErrorList.vue'
const props = defineProps<{ id: number; role: Role; sessions: Session[]; editable: boolean }>()
const editing = ref<number | 'new' | null>(null)
const form = useForm({ held_on: '', starts_at: '', ends_at: '', review: '', observations: '' })
function edit(session?: Session) {
    form.reset()
    form.clearErrors()
    if (session) {
        form.held_on = session.held_on
        form.starts_at = session.starts_at
        form.ends_at = session.ends_at
        form.review = session.review
        form.observations = session.observations ?? ''
    }
    editing.value = session?.id ?? 'new'
}

function save() {
    const url = `/expedientes/${props.id}/asesorias/${props.role}`
    const options = { preserveScroll: true, onSuccess: () => { editing.value = null; form.reset() } }
    if (editing.value === 'new') form.post(url, options)
    else form.patch(`${url}/${editing.value}`, options)
}
</script>

<template>
    <section class="card panel">
        <div class="section-head">
            <div class="section-title"><span class="section-icon"><CalendarClock :size="21" /></span><div><h2>Sesiones de asesoría</h2><p>{{ role === 'professional' ? 'REG-GAC-057' : 'REG-GAC-058' }} · {{ sessions.length }} registradas</p></div></div>
            <Button v-if="editable && editing === null" type="button" class="btn primary" @click="edit()"><Plus :size="18" /> Agregar sesión</Button>
        </div>
        <form v-if="editing !== null" class="form-grid session-editor" @submit.prevent="save">
            <h3 class="wide">{{ editing === 'new' ? 'Nueva sesión' : 'Editar sesión' }}</h3>
            <ErrorList class="wide" :errors="form.errors" />
            <label>Fecha<input v-model="form.held_on" type="date" required></label>
            <div class="times"><label>Hora de inicio<input v-model="form.starts_at" type="time" required></label><label>Hora final<input v-model="form.ends_at" type="time" required></label></div>
            <label class="wide">Aspectos revisados<textarea v-model="form.review" maxlength="4000" rows="4" required></textarea></label>
            <label class="wide">Observaciones <span class="optional">Opcional</span><textarea v-model="form.observations" maxlength="4000" rows="3"></textarea></label>
            <div class="actions wide"><Button type="submit" class="btn primary" :disabled="form.processing" label="Guardar sesión" /><Button type="button" class="btn secondary" label="Cancelar" @click="editing = null" /></div>
        </form>
        <p v-if="!sessions.length && editing === null" class="empty subtle">Todavía no hay sesiones registradas para esta asesoría.</p>
        <article v-for="session in sessions" :key="session.id" class="session">
            <div class="section-head">
                <div><h3>{{ displayDate(session.held_on) }}</h3><p>{{ session.starts_at }} a {{ session.ends_at }}</p></div>
                <button v-if="editable && editing === null" type="button" class="btn secondary" @click="edit(session)">Editar sesión</button>
            </div>
            <h4>Aspectos revisados</h4><p class="multiline">{{ session.review }}</p>
            <template v-if="session.observations"><h4>Observaciones</h4><p class="multiline">{{ session.observations }}</p></template>
        </article>
    </section>
</template>
