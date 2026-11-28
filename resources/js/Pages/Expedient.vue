<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { ArrowLeft, CloudUpload, Download, Eye, FileSpreadsheet, FileText, Pencil } from 'lucide-vue-next'
import Button from 'primevue/button'
import AppShell from '../Components/AppShell.vue'
import ErrorList from '../Components/ErrorList.vue'
import EvaluationForm from '../Components/EvaluationForm.vue'
import HeaderForm from '../Components/HeaderForm.vue'
import SessionList from '../Components/SessionList.vue'
import { displayDate, roleLabels, type Evaluation, type RecordDetails, type Role, type Rubric, type Session, type Teacher, type User } from '../types'

const props = defineProps<{
    record: RecordDetails
    roles: Role[]
    assignedRoles: Role[]
    rubrics: Record<Role, Rubric>
    evaluations: Partial<Record<Role, Evaluation>>
    advisorTotals: Partial<Record<Role, number>>
    sessions: Session[]
    teachers: Teacher[]
    sharepoint: boolean
    documents: { type: string; filename: string; web_url: string }[]
}>()
const page = usePage<{ auth: { user: User } }>()
const admin = computed(() => page.props.auth.user.role === 'admin')
const role = ref<Role>(props.assignedRoles[0] ?? props.roles[0]!)
const tab = ref<'sessions' | 'evaluation' | 'documents'>(role.value === 'jury' ? 'evaluation' : 'sessions')
const editing = ref(false)
const sessionsInRole = computed(() => props.sessions.filter(item => item.role === role.value))
const advisor = computed(() => props.record[role.value]?.name ?? 'Por asignar')
const canRecord = computed(() => props.assignedRoles.includes(role.value))
const form = useForm({})
const previewDialog = ref<HTMLDialogElement | null>(null)
const previewFormat = ref('')

function preview(format: string) {
    previewFormat.value = format
    previewDialog.value?.showModal()
}
const documents = computed(() => props.documents.filter(document => document.type.startsWith(role.value + '-')))
const available = computed(() => [
    ...(role.value !== 'jury' ? [{ format: 'docx', title: 'Registro de asesorías', ready: sessionsInRole.value.length > 0, pending: 'Registra al menos una sesión.', icon: FileText }] : []),
    { format: 'xlsx', title: 'Formato de evaluación', ready: Boolean(props.evaluations[role.value]?.finalized_at), pending: 'Finaliza la evaluación para descargar el formato.', icon: FileSpreadsheet },
])
function chooseRole(value: Role) {
    role.value = value
    if (value === 'jury' && tab.value === 'sessions') tab.value = 'evaluation'
}
function fileUrl(format: string) {
    return `/expedientes/${props.record.id}/documentos/${role.value}/${format}`
}
</script>
<template>
    <Head :title="record.student" />
    <AppShell>
        <Link href="/" class="back"><ArrowLeft :size="16" /> {{ admin ? 'Expedientes' : 'Mis expedientes' }}</Link>
        <div class="page-heading">
            <div><h1>{{ record.student }}</h1><p>{{ record.topic }}</p></div>
            <Button v-if="admin" type="button" class="btn secondary" @click="editing = !editing"><Pencil :size="17" /> Editar encabezado</Button>
        </div>
        <HeaderForm v-if="editing" :id="record.id" :initial="record" :teachers="teachers" @close="editing = false" />
        <section class="card dossier" aria-label="Encabezado del expediente">
            <dl>
                <div><dt>Número de cuenta</dt><dd>{{ record.account }}</dd></div>
                <div><dt>Carrera</dt><dd>{{ record.career }}</dd></div>
                <div><dt>{{ role === 'jury' ? 'Tercer evaluador' : roleLabels[role] }}</dt><dd>{{ advisor }}</dd></div>
                <div><dt>Fecha de defensa</dt><dd>{{ displayDate(record.defense_date) }}</dd></div>
            </dl>
        </section>
        <nav v-if="roles.length > 1" class="role-select" aria-label="Tipo de evaluación">
            <button v-for="item in roles" :key="item" class="btn" :class="item === role ? 'selected' : 'secondary'" type="button" :aria-pressed="item === role" @click="chooseRole(item)">{{ roleLabels[item] }}</button>
        </nav>
        <nav class="tabs" aria-label="Apartados del expediente">
            <button v-if="role !== 'jury'" type="button" :aria-pressed="tab === 'sessions'" @click="tab = 'sessions'">Asesorías</button>
            <button type="button" :aria-pressed="tab === 'evaluation'" @click="tab = 'evaluation'">Evaluación</button>
            <button type="button" :aria-pressed="tab === 'documents'" @click="tab = 'documents'">Documentos</button>
        </nav>
        <SessionList v-if="role !== 'jury'" v-show="tab === 'sessions'" :key="'sessions-' + role" :id="record.id" :role="role" :sessions="sessionsInRole" :editable="canRecord" />
        <EvaluationForm v-show="tab === 'evaluation'" :key="'evaluation-' + role" :id="record.id" :role="role" :rubric="rubrics[role]" :evaluation="evaluations[role]" :editable="canRecord" :advisor-totals="advisorTotals" :defense-date="record.defense_date" />
        <section v-if="tab === 'documents'" class="card panel">
            <div class="section-head"><div><h2>Documentos institucionales</h2><p>Descarga los archivos editables del expediente.</p></div></div>
            <ErrorList :errors="form.errors" />
            <div v-for="item in available" :key="item.format" class="file-row">
                <div class="section-title"><span class="section-icon"><component :is="item.icon" :size="21" /></span><div><h3>{{ item.title }}</h3><p>{{ item.ready ? (item.format === 'docx' ? 'Word · DOCX' : 'Excel · XLSX') : item.pending }}</p></div></div>
                <div v-if="item.ready" class="actions">
                    <Button class="btn secondary" type="button" @click="preview(item.format)"><Eye :size="16" /> Vista previa</Button>
                    <a class="btn secondary" :href="fileUrl(item.format)"><Download :size="16" /> Descargar</a>
                    <Button v-if="admin && sharepoint" class="btn primary" type="button" :disabled="form.processing" @click="form.post(fileUrl(item.format), { preserveScroll: true })"><CloudUpload :size="17" /> Guardar en SharePoint</Button>
                </div>
            </div>
            <template v-if="documents.length"><h3 class="archive-title">Documentos guardados en SharePoint</h3><ul class="archive"><li v-for="document in documents" :key="document.filename"><a :href="document.web_url" target="_blank" rel="noopener noreferrer">{{ document.filename }}</a></li></ul></template>
        </section>
        <dialog ref="previewDialog" class="preview-dialog" aria-labelledby="preview-title">
            <header class="section-head">
                <div><h2 id="preview-title">{{ previewFormat === 'docx' ? 'Registro de asesorías' : 'Formato de evaluación' }}</h2><p>Vista previa del contenido</p></div>
                <form method="dialog"><button class="btn secondary">Cerrar</button></form>
            </header>
            <dl class="preview-header">
                <div><dt>Egresado</dt><dd>{{ record.student }}</dd></div>
                <div v-if="previewFormat === 'docx' || role !== 'jury'"><dt>Carrera y número de cuenta</dt><dd>{{ record.career }} · {{ record.account }}</dd></div>
                <div v-if="role !== 'jury'"><dt>{{ roleLabels[role] }}</dt><dd>{{ advisor }}</dd></div>
                <template v-else>
                    <div><dt>Evaluador 1</dt><dd>{{ record.professional.name }}</dd></div>
                    <div><dt>Evaluador 2</dt><dd>{{ record.technical.name }}</dd></div>
                    <div><dt>Evaluador 3</dt><dd>{{ advisor }}</dd></div>
                </template>
                <div v-if="previewFormat === 'docx'"><dt>Tema</dt><dd>{{ record.topic }}</dd></div>
            </dl>
            <template v-if="previewFormat === 'docx'">
                <article v-for="session in sessionsInRole" :key="session.id" class="session">
                    <h3>{{ displayDate(session.held_on) }} · {{ session.starts_at }} a {{ session.ends_at }}</h3>
                    <p class="multiline">{{ session.review }}</p>
                    <template v-if="session.observations"><h4>Observaciones</h4><p class="multiline">{{ session.observations }}</p></template>
                </article>
            </template>
            <template v-else>
                <div v-for="(criterion, index) in rubrics[role].criteria" :key="criterion.cell" class="preview-score"><span>{{ criterion.label }}</span><strong>{{ evaluations[role]?.scores[index] }} / {{ criterion.max }}</strong></div>
                <div v-if="role === 'jury'" class="preview-score"><span>Asesor profesional / asesor técnico</span><strong>{{ advisorTotals.professional }} / {{ advisorTotals.technical }}</strong></div>
                <div class="preview-score"><span>Total</span><strong>{{ (evaluations[role]?.subtotal ?? 0) + (role === 'jury' ? (advisorTotals.professional ?? 0) + (advisorTotals.technical ?? 0) : 0) }}</strong></div>
            </template>
        </dialog>
    </AppShell>
</template>
