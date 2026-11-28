<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Check, ClipboardCheck } from 'lucide-vue-next'
import Button from 'primevue/button'
import type { Evaluation, Role, Rubric } from '../types'
import ErrorList from './ErrorList.vue'
const props = defineProps<{ id: number; role: Role; rubric: Rubric; evaluation?: Evaluation; editable: boolean; advisorTotals: Partial<Record<Role, number>>; defenseDate: string | null }>()
const form = useForm({
    scores: props.rubric.criteria.map((_, index) => props.evaluation?.scores[index] ?? null) as (number | string | null)[],
    revision: props.evaluation?.revision ?? 0,
    finalize: false,
})
const confirm = ref(false)
const finalized = computed(() => Boolean(props.evaluation?.finalized_at))
const subtotal = computed<number>(() => form.scores.reduce<number>((sum, score) => sum + (Number(score) || 0), 0))
const max = computed(() => props.rubric.criteria.reduce((sum, criterion) => sum + criterion.max, 0))
const captured = computed(() => form.scores.filter((score) => score !== '' && score !== null).length)
const jury = computed(() => props.role === 'jury')
const canFinalize = computed(() => captured.value === props.rubric.criteria.length && (!jury.value || (
    props.advisorTotals.professional != null && props.advisorTotals.technical != null && !!props.defenseDate
)))

function save(finalize: boolean) {
    form.transform(data => ({
        ...data, finalize, scores: data.scores.map(score => score === '' ? null : score),
    })).put(`/expedientes/${props.id}/evaluaciones/${props.role}`, {
        preserveScroll: true,
        onSuccess: page => {
            const evaluations = page.props.evaluations as Partial<Record<Role, Evaluation>>
            form.revision = evaluations[props.role]?.revision ?? form.revision
            confirm.value = false
        },
    })
}
</script>
<template>
    <section class="card panel">
        <div class="section-head">
            <div class="section-title"><span class="section-icon"><ClipboardCheck :size="21" /></span><div><h2>Rúbrica de evaluación</h2><p>{{ rubric.code }} · {{ captured }} de {{ rubric.criteria.length }} criterios registrados</p></div></div>
            <span v-if="finalized" class="status complete"><Check :size="14" /> Finalizada</span>
            <span v-else class="status">{{ evaluation ? 'Borrador' : 'Pendiente' }}</span>
        </div>
        <ErrorList :errors="form.errors" />
        <div v-if="jury" class="advisor-summary">
            <span>Profesional <strong>{{ advisorTotals.professional ?? 'Pendiente' }}</strong></span>
            <span>Técnico <strong>{{ advisorTotals.technical ?? 'Pendiente' }}</strong></span>
        </div>
        <form @submit.prevent="save(false)">
            <div class="rubric-label" aria-hidden="true"><span>Criterio</span><span>Rango</span><span>Puntos</span></div>
            <div v-for="(criterion, index) in rubric.criteria" :key="criterion.cell" class="criterion">
                <label :for="criterion.cell">{{ criterion.label }}</label>
                <span class="range">{{ criterion.min }}–{{ criterion.max }}</span>
                <input :id="criterion.cell" v-model.number="form.scores[index]" type="number" :min="criterion.min" :max="criterion.max"
                    step="1" inputmode="numeric" :readonly="finalized || !editable" :aria-invalid="Boolean(form.errors[`scores.${index}` as keyof typeof form.errors])">
            </div>
            <div class="totals">
                <span>{{ jury ? 'Presentación' : 'Subtotal' }} <strong>{{ subtotal }} / {{ max }}</strong></span>
                <span v-if="jury && advisorTotals.professional != null && advisorTotals.technical != null">Nota consolidada <strong>{{ subtotal + advisorTotals.professional + advisorTotals.technical }} / 100</strong></span>
            </div>
            <div v-if="editable && !finalized" class="actions">
                <Button type="submit" class="btn secondary" :disabled="form.processing" label="Guardar borrador" />
                <Button type="button" class="btn primary" :disabled="form.processing || !canFinalize" label="Finalizar evaluación" @click="confirm = true" />
            </div>
            <div v-if="confirm && !finalized" class="alert warning confirm">
                <p>Al confirmar, los puntos quedarán registrados como definitivos.</p>
                <div class="actions"><Button type="button" class="btn primary" :disabled="form.processing" label="Confirmar" @click="save(true)" /><Button type="button" class="btn secondary" label="Volver a revisar" @click="confirm = false" /></div>
            </div>
            <p v-if="editable && !finalized && jury && (advisorTotals.professional == null || advisorTotals.technical == null || !defenseDate)" class="subtle">Para finalizar, deben estar registradas la fecha de defensa y las dos evaluaciones de asesoría.</p>
        </form>
    </section>
</template>
