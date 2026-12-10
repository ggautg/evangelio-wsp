<script setup>
import { computed, onMounted, ref } from 'vue';
import { api } from './api';
import GospelPanel from './components/GospelPanel.vue';
import FriendsPanel from './components/FriendsPanel.vue';
import HistoryPanel from './components/HistoryPanel.vue';
import WhatsAppModal from './components/WhatsAppModal.vue';

const tabs = [
    { id: 'hoy', label: 'Hoy' },
    { id: 'amigos', label: 'Amigos' },
    { id: 'historial', label: 'Historial' },
];

const activeTab = ref('hoy');
const loading = ref(true);
const overview = ref(null);
const friends = ref([]);
const messages = ref([]);
const sending = ref(false);
const refreshing = ref(false);
const showWhatsApp = ref(false);
const toast = ref(null);
let toastTimer = null;

const gospel = computed(() => overview.value?.gospel ?? null);
const gospelError = computed(() => overview.value?.gospel_error ?? null);
const stats = computed(
    () =>
        overview.value?.stats ?? {
            friends: 0,
            active_friends: 0,
            sent_today: 0,
        },
);
const whatsapp = computed(
    () => overview.value?.whatsapp ?? { driver: 'log', connected: false, label: 'WhatsApp', detail: '' },
);
const whatsappDot = computed(() => {
    if (whatsapp.value.driver === 'log') {
        return 'bg-gold';
    }

    return whatsapp.value.connected ? 'bg-emerald-500' : 'bg-red-500';
});
const toastClass = computed(() =>
    toast.value?.tone === 'error' ? 'bg-brand text-paper' : 'bg-ink text-paper',
);

function notify(message, tone = 'success') {
    toast.value = { message, tone };
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.value = null;
    }, 5000);
}

async function loadOverview() {
    overview.value = await api.overview();
}

async function loadFriends() {
    friends.value = (await api.friends()).data;
}

async function loadMessages() {
    messages.value = (await api.messages()).data;
}

async function loadAll() {
    loading.value = true;

    try {
        await Promise.all([loadOverview(), loadFriends(), loadMessages()]);
    } catch (error) {
        notify(error.message, 'error');
    } finally {
        loading.value = false;
    }
}

async function reloadAfterChange() {
    try {
        await Promise.all([loadOverview(), loadFriends()]);
    } catch (error) {
        notify(error.message, 'error');
    }
}

async function refreshGospel() {
    if (refreshing.value) {
        return;
    }

    refreshing.value = true;

    try {
        await api.refreshGospel(gospel.value?.date ?? null);
        await loadOverview();
        notify('Evangelio actualizado.');
    } catch (error) {
        notify(error.message, 'error');
    } finally {
        refreshing.value = false;
    }
}

async function sendGospel() {
    if (whatsapp.value.driver === 'baileys' && !whatsapp.value.connected) {
        showWhatsApp.value = true;
        notify('Conectá WhatsApp escaneando el QR antes de enviar.', 'error');

        return;
    }

    const alreadySent = stats.value.sent_today > 0;
    const confirmMessage = alreadySent
        ? `Ya se envió el evangelio hoy a ${stats.value.sent_today} amigo(s). ¿Querés reenviarlo a los ${stats.value.active_friends} amigos activos?`
        : `¿Enviar el evangelio a ${stats.value.active_friends} amigos activos?`;

    if (!window.confirm(confirmMessage)) {
        return;
    }

    sending.value = true;

    try {
        const { summary } = await api.send({ date: gospel.value?.date ?? null, force: alreadySent });
        await Promise.all([loadOverview(), loadMessages()]);
        notify(
            `${summary.sent} enviados · ${summary.skipped} omitidos · ${summary.failed} fallidos`,
            summary.failed > 0 ? 'error' : 'success',
        );
    } catch (error) {
        notify(error.message, 'error');
    } finally {
        sending.value = false;
    }
}

async function onWhatsAppChanged() {
    await loadOverview();
}

function tabCount(id) {
    if (id === 'amigos') {
        return friends.value.length;
    }

    return 0;
}

onMounted(loadAll);
</script>

<template>
    <div class="min-h-screen">
        <header class="sticky top-0 z-30 border-b border-black/5 bg-paper/85 backdrop-blur-md">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="grid h-11 w-11 place-items-center rounded-2xl bg-brand text-paper shadow-sm">
                        <span class="font-serif text-2xl leading-none">✝</span>
                    </div>
                    <div>
                        <p class="font-serif text-lg font-semibold leading-tight">Evangelio del día</p>
                        <p class="text-[10px] uppercase tracking-[0.2em] text-ink-soft">Compartido por WhatsApp</p>
                    </div>
                </div>

                <nav
                    class="order-last -mx-1 flex w-full items-center gap-1 overflow-x-auto pb-0.5 sm:order-none sm:mx-0 sm:w-auto sm:flex-1 sm:justify-center sm:overflow-visible"
                >
                    <button
                        v-for="tab in tabs"
                        :key="tab.id"
                        type="button"
                        class="tab shrink-0"
                        :class="{ 'tab-active': activeTab === tab.id }"
                        @click="activeTab = tab.id"
                    >
                        {{ tab.label }}
                        <span
                            v-if="tabCount(tab.id) > 0"
                            class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px] font-semibold leading-none"
                            :class="{ 'bg-paper/20': activeTab === tab.id }"
                        >
                            {{ tabCount(tab.id) }}
                        </span>
                    </button>
                </nav>

                <button
                    type="button"
                    class="ml-auto inline-flex items-center gap-2 rounded-full border border-black/10 bg-card px-3 py-1.5 text-xs font-medium text-ink-soft transition hover:border-brand/30 hover:text-brand"
                    @click="showWhatsApp = true"
                >
                    <span class="h-2 w-2 rounded-full" :class="whatsappDot"></span>
                    {{ whatsapp.label }}
                </button>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
            <GospelPanel
                v-if="activeTab === 'hoy'"
                :gospel="gospel"
                :stats="stats"
                :error="gospelError"
                :loading="loading"
                :sending="sending"
                :refreshing="refreshing"
                @refresh="refreshGospel"
                @send="sendGospel"
                @go-friends="activeTab = 'amigos'"
            />

            <FriendsPanel
                v-else-if="activeTab === 'amigos'"
                :friends="friends"
                @changed="reloadAfterChange"
            />

            <HistoryPanel v-else-if="activeTab === 'historial'" :messages="messages" :loading="loading" />
        </main>

        <footer class="mx-auto max-w-6xl px-4 pb-10 pt-2 text-center text-xs leading-relaxed text-ink-soft sm:px-6">
            Texto: evangelizo.org · Envío manual por WhatsApp · Hecho para compartir la Palabra.
            <span class="block pt-1 text-[10px] text-ink-soft/70">
                Fondo:
                <a
                    href="https://commons.wikimedia.org/wiki/File:A_person_is_gently_flipping_through_the_pages_of_a_book_while_standing_by_a_window.jpg"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="underline decoration-black/20 underline-offset-2 hover:text-brand"
                    >Shixart1985 / Wikimedia Commons</a
                >
                (CC BY 2.0)
            </span>
        </footer>

        <WhatsAppModal
            v-if="showWhatsApp"
            :status="whatsapp"
            @close="showWhatsApp = false"
            @connected="onWhatsAppChanged"
        />

        <Transition
            enter-active-class="transition duration-200"
            enter-from-class="translate-y-2 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="toast"
                class="fixed bottom-5 left-1/2 z-50 max-w-[calc(100vw-2rem)] -translate-x-1/2 rounded-full px-5 py-2.5 text-center text-sm font-medium shadow-lg"
                :class="toastClass"
            >
                {{ toast.message }}
            </div>
        </Transition>
    </div>
</template>
