<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { api } from '../api';

const props = defineProps({
    status: { type: Object, required: true },
});

const emit = defineEmits(['close', 'connected']);

const qr = ref(null);
const detail = ref('');
const loading = ref(true);
const connected = ref(false);
const refreshing = ref(false);
const restarting = ref(false);
const isSimulation = computed(() => props.status.driver === 'log');
let timer = null;

async function refresh() {
    if (refreshing.value) {
        return;
    }

    refreshing.value = true;

    try {
        const data = await api.whatsappQr();
        qr.value = data.qr;
        detail.value = data.detail;
        connected.value = data.connected;

        if (data.connected) {
            clearInterval(timer);
            timer = null;
            emit('connected');
        }
    } catch (error) {
        detail.value = error.message;
    } finally {
        loading.value = false;
        refreshing.value = false;
    }
}

async function restart() {
    if (restarting.value) {
        return;
    }

    const confirmed = window.confirm(
        'Esto va a cerrar la sesión actual de WhatsApp y generar un QR nuevo. ¿Querés continuar?',
    );

    if (!confirmed) {
        return;
    }

    restarting.value = true;
    detail.value = 'Reiniciando la conexión y borrando la sesión anterior…';
    qr.value = null;
    connected.value = false;
    loading.value = true;

    try {
        const data = await api.whatsappRestart();
        detail.value = data.detail || 'Reiniciando la conexión…';
        emit('connected');
        setTimeout(refresh, 1500);
    } catch (error) {
        detail.value = error.message;
        loading.value = false;
    } finally {
        restarting.value = false;
    }
}

onMounted(() => {
    if (isSimulation.value) {
        loading.value = false;

        return;
    }

    refresh();
    timer = setInterval(refresh, 4000);
});

onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <div class="fixed inset-0 z-50 grid place-items-center bg-ink/50 p-4 backdrop-blur-sm" @click.self="$emit('close')">
        <div class="card w-full max-w-md overflow-hidden">
            <div class="flex items-center justify-between border-b border-black/5 px-5 py-4">
                <div>
                    <p class="eyebrow">Conexión</p>
                    <h2 class="font-serif text-xl font-semibold">WhatsApp</h2>
                </div>
                <button
                    type="button"
                    class="grid h-9 w-9 place-items-center rounded-full text-lg text-ink-soft transition hover:bg-paper-deep hover:text-ink"
                    aria-label="Cerrar"
                    @click="$emit('close')"
                >
                    ×
                </button>
            </div>

            <div class="p-5">
                <template v-if="isSimulation">
                    <p class="text-sm leading-relaxed text-ink-soft">
                        Ahora mismo estás en <strong class="font-semibold text-ink">modo simulación</strong>: los envíos
                        se guardan en la base pero no llegan a WhatsApp. Para conectar tu teléfono:
                    </p>
                    <ol class="mt-4 space-y-3 text-sm leading-relaxed">
                        <li class="flex gap-3">
                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand text-[11px] font-semibold text-paper">1</span>
                            <span>
                                Iniciá el puente:
                                <code class="rounded bg-paper-deep px-1.5 py-0.5 font-mono text-[11px]">cd whatsapp-bridge</code>
                                y después
                                <code class="rounded bg-paper-deep px-1.5 py-0.5 font-mono text-[11px]">npm start</code>.
                            </span>
                        </li>
                        <li class="flex gap-3">
                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand text-[11px] font-semibold text-paper">2</span>
                            <span>
                                En el <code class="rounded bg-paper-deep px-1.5 py-0.5 font-mono text-[11px]">.env</code> de Laravel
                                poné <code class="rounded bg-paper-deep px-1.5 py-0.5 font-mono text-[11px]">WHATSAPP_DRIVER=baileys</code>.
                            </span>
                        </li>
                        <li class="flex gap-3">
                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand text-[11px] font-semibold text-paper">3</span>
                            <span>Reiniciá Laravel, abrí este panel y escaneá el código QR.</span>
                        </li>
                    </ol>
                    <p class="mt-4 text-xs leading-relaxed text-ink-soft">
                        Los tokens del puente ya están configurados para uso local.
                    </p>
                </template>

                <template v-else-if="connected">
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 text-center">
                        <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-emerald-500 text-2xl text-white">✓</div>
                        <p class="mt-3 font-serif text-xl font-semibold text-emerald-900">WhatsApp conectado</p>
                        <p class="mt-1 text-sm text-emerald-800">{{ props.status.phone ? `+${props.status.phone}` : 'Teléfono vinculado' }}</p>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button type="button" class="btn-ghost w-full" :disabled="restarting" @click="restart">
                            {{ restarting ? 'Reiniciando…' : 'Reiniciar conexión' }}
                        </button>
                        <button type="button" class="btn-primary w-full" @click="$emit('close')">Listo</button>
                    </div>
                </template>

                <template v-else>
                    <div v-if="qr" class="mx-auto w-64 rounded-2xl bg-white p-3 shadow-sm">
                        <img :src="qr" alt="Código QR para vincular WhatsApp" class="h-auto w-full" />
                    </div>
                    <div
                        v-else
                        class="grid h-64 place-items-center rounded-2xl border border-dashed border-black/10 bg-paper-deep/40 px-6 text-center text-sm text-ink-soft"
                    >
                        {{ loading ? 'Generando el código QR…' : detail || 'Esperando el código QR…' }}
                    </div>

                    <p class="mt-4 text-center text-sm leading-relaxed text-ink-soft">
                        {{ detail }}
                    </p>
                    <p class="mt-2 text-center text-xs text-ink-soft">
                        WhatsApp → Dispositivos vinculados → Vincular dispositivo
                    </p>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button type="button" class="btn-ghost w-full" :disabled="restarting" @click="restart">
                            {{ restarting ? 'Reiniciando…' : 'Reiniciar conexión' }}
                        </button>
                        <button type="button" class="btn-primary w-full" :disabled="refreshing" @click="refresh">
                            {{ refreshing ? 'Actualizando…' : 'Actualizar código' }}
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
