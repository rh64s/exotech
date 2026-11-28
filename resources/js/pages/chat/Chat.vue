<script setup lang="ts">
import { Head, useHttp } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { chatRetryDelay, useChatPolling } from '@/lib/chatPolling';
import {
    claim,
    index,
    messages as history,
    messageUpdates,
    release,
    store,
} from '@/routes/chats';
import { Button } from '@/shared/ui';
import {
    chatStatusLabels,
    type ChatHistory,
    type ChatMessage,
    type ChatSummary,
} from '@/types/chat';

const props = defineProps<{ chat: ChatSummary }>();

const chat = ref(props.chat);
const historyRequest = useHttp<{}, ChatHistory>();
const composer = useHttp<{ content: string }, ChatMessage>({ content: '' });
const assignmentRequest = useHttp<{}, ChatSummary>();
const messages = ref<ChatMessage[]>([]);
const historyPanel = ref<HTMLElement>();
const hasOlder = ref(false);
const hasNewer = ref(false);
const loaded = ref(false);
const historyError = ref('');
const sendError = ref('');
const assignmentError = ref('');
const sending = ref(false);
const title = computed(() => chat.value.name ?? `Обращение №${chat.value.id}`);
const dateFormat = new Intl.DateTimeFormat('ru-RU', {
    dateStyle: 'short',
    timeStyle: 'short',
});
let active = true;

async function loadMessages(
    direction: 'older' | 'newer' = 'newer',
    background = false,
): Promise<number | void> {
    if (!active || historyRequest.processing) {
        return;
    }
    const first = messages.value[0];
    const last = messages.value.at(-1);
    const cursor =
        direction === 'older' && first
            ? { before: first.id }
            : direction === 'newer' && last
              ? { after: last.id }
              : {};

    const endpoint = background ? messageUpdates : history;
    let retry: number | undefined;
    try {
        const page = await historyRequest.get(
            endpoint.url(props.chat.id, { query: cursor }),
            {
                onHttpException: (response) => {
                    retry = chatRetryDelay(response);
                },
            },
        );
        if (!page) {
            throw new Error('Chat history cursor was rejected.');
        }
        if (!active) {
            return;
        }
        historyError.value = '';
        chat.value = page.chat;
        const panel = historyPanel.value;
        const previousHeight = panel?.scrollHeight ?? 0;
        const shouldScroll =
            !background ||
            !panel ||
            previousHeight - panel.clientHeight - panel.scrollTop < 48;
        if (direction === 'older') {
            messages.value = [...page.messages, ...messages.value];
            hasOlder.value = page.has_more;
        } else {
            messages.value = [...messages.value, ...page.messages];
            if (last) {
                hasNewer.value = page.has_more;
            } else {
                hasOlder.value = page.has_more;
            }
        }
        loaded.value = true;
        await nextTick();
        if (shouldScroll && panel && page.messages.length > 0) {
            panel.scrollTop =
                direction === 'older'
                    ? panel.scrollTop + panel.scrollHeight - previousHeight
                    : panel.scrollHeight;
        }
    } catch {
        if (active && !background) {
            historyError.value =
                'Не удалось загрузить сообщения. Попробуйте обновить чат.';
        }
    }
    return retry;
}

useChatPolling(async () => {
    if (!sending.value && !assignmentRequest.processing) {
        return loadMessages('newer', true);
    }
});

async function sendMessage(): Promise<void> {
    if (
        !chat.value.can_reply ||
        assignmentRequest.processing ||
        sending.value ||
        historyRequest.processing ||
        !composer.content.trim()
    ) {
        return;
    }

    sending.value = true;
    sendError.value = '';
    try {
        const sent = await composer.post(store.url(props.chat.id));
        if (!sent || !active) {
            return;
        }
        composer.defaults('content', '').reset();
        await loadMessages();
    } catch {
        if (active) {
            sendError.value = 'Не удалось отправить сообщение.';
            await loadMessages();
        }
    } finally {
        sending.value = false;
    }
}

async function changeAssignment(take: boolean): Promise<void> {
    if (
        assignmentRequest.processing ||
        sending.value ||
        historyRequest.processing
    ) {
        return;
    }
    assignmentError.value = '';
    try {
        const summary = take
            ? await assignmentRequest.post(claim.url(props.chat.id))
            : await assignmentRequest.delete(release.url(props.chat.id));
        if (active && summary) {
            chat.value = summary;
        }
    } catch {
        if (active) {
            assignmentError.value =
                'Не удалось изменить назначение. Проверьте, кто сейчас отвечает за обращение.';
            await loadMessages();
        }
    }
}

onMounted(() => {
    void loadMessages();
});

onBeforeUnmount(() => {
    active = false;
    historyRequest.cancel();
    composer.cancel();
    assignmentRequest.cancel();
});
</script>

<template>
    <section class="flex w-full min-w-0 flex-col gap-8">
        <Head :title="title" />

        <header class="island island-gradient-light island-banner">
            <div class="flex min-w-0 flex-col items-start gap-4">
                <Button :href="index.url()" variant="ghost" low-padding>
                    ← Все обращения
                </Button>
                <h1 class="font-semibold wrap-anywhere">{{ title }}</h1>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <span
                        class="text-small rounded-full px-4 py-2 font-semibold"
                        :class="
                            chat.status === 'waiting'
                                ? 'bg-(--color-accent) text-(--color-text-light)'
                                : 'bg-(--color-chip) text-(--color-primary)'
                        "
                    >
                        {{ chatStatusLabels[chat.status] }}
                    </span>
                    <p class="text-small wrap-anywhere text-(--color-second)">
                        {{
                            chat.is_assigned
                                ? `Ответственный: ${chat.assignee_name ?? 'Недоступен'}`
                                : 'Без ответственного'
                        }}
                    </p>
                </div>
            </div>
            <div
                v-if="chat.can_claim || chat.can_release"
                class="flex flex-wrap items-center gap-4"
            >
                <Button
                    :variant="chat.can_claim ? 'primary' : 'secondary'"
                    :disabled="
                        assignmentRequest.processing ||
                        sending ||
                        historyRequest.processing
                    "
                    @click="changeAssignment(chat.can_claim)"
                >
                    {{
                        chat.can_claim ? 'Взять в работу' : 'Вернуть в очередь'
                    }}
                </Button>
            </div>
        </header>

        <p v-if="assignmentError" role="alert" class="text-(--color-error)">
            {{ assignmentError }}
        </p>
        <section
            class="flex min-w-0 flex-col rounded-[24px] border border-(--color-disabled) bg-(--color-surface)"
            aria-labelledby="chat-history-title"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-4 rounded-t-[24px] border-b border-(--color-disabled) bg-(--color-base) px-6 py-5 sm:px-8"
            >
                <h2 id="chat-history-title" class="text-h3 font-semibold">
                    Переписка
                </h2>
                <Button
                    variant="secondary"
                    :disabled="
                        historyRequest.processing ||
                        sending ||
                        assignmentRequest.processing
                    "
                    @click="loadMessages()"
                >
                    {{ hasNewer ? 'Показать ещё новые' : 'Обновить' }}
                </Button>
            </div>
            <p
                v-if="historyError"
                role="alert"
                class="px-6 pt-4 text-(--color-error) sm:px-8"
            >
                {{ historyError }}
            </p>
            <div
                ref="historyPanel"
                class="flex h-[min(55vh,60rem)] min-h-[24rem] flex-col gap-6 overflow-y-auto p-6 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-(--color-accent) sm:p-8"
                role="region"
                aria-label="История сообщений"
                :aria-busy="historyRequest.processing"
                tabindex="0"
            >
                <Button
                    v-if="hasOlder"
                    class="shrink-0 self-center"
                    variant="ghost"
                    :disabled="
                        historyRequest.processing ||
                        sending ||
                        assignmentRequest.processing
                    "
                    @click="loadMessages('older')"
                    >Загрузить предыдущие сообщения</Button
                >

                <p
                    v-if="!loaded && !historyError"
                    role="status"
                    class="m-auto text-center text-(--color-second)"
                >
                    Загружаем сообщения…
                </p>
                <p
                    v-else-if="loaded && !messages.length"
                    class="m-auto text-center text-(--color-second)"
                >
                    Пока нет сообщений.
                </p>
                <ol v-else class="flex flex-col gap-4">
                    <li
                        v-for="message in messages"
                        :key="message.id"
                        class="flex max-w-[90%] flex-col gap-2 rounded-[18px] border border-(--color-disabled) px-5 py-4 sm:max-w-[75%]"
                        :class="
                            message.is_mine
                                ? 'self-end rounded-br-[6px] bg-(--color-mid)'
                                : 'self-start rounded-bl-[6px] bg-(--color-base)'
                        "
                    >
                        <div class="flex flex-wrap items-center gap-3">
                            <strong class="text-small wrap-anywhere">{{
                                message.is_mine
                                    ? 'Вы'
                                    : (message.author ?? 'Система')
                            }}</strong>
                            <time
                                v-if="message.created_at"
                                :datetime="message.created_at"
                                class="text-small text-(--color-second)"
                                >{{
                                    dateFormat.format(
                                        new Date(message.created_at),
                                    )
                                }}</time
                            >
                        </div>
                        <p class="wrap-anywhere whitespace-pre-wrap">
                            {{ message.content }}
                        </p>
                    </li>
                </ol>
            </div>

            <div
                class="rounded-b-[24px] border-t border-(--color-disabled) bg-(--color-base) p-6 sm:p-8"
            >
                <p
                    v-if="sendError"
                    role="alert"
                    class="mb-4 text-(--color-error)"
                >
                    {{ sendError }}
                </p>
                <form
                    v-if="chat.can_reply"
                    class="flex flex-col gap-3"
                    @submit.prevent="sendMessage"
                >
                    <label for="chat-message" class="text-p font-semibold"
                        >Сообщение</label
                    >
                    <textarea
                        id="chat-message"
                        v-model="composer.content"
                        rows="3"
                        maxlength="4000"
                        required
                        :readonly="sending"
                        class="text-p w-full resize-y rounded-[12px] border border-(--color-stroke-soft) bg-(--color-surface) px-4 py-3 focus-visible:outline-2 focus-visible:outline-(--color-accent)"
                        placeholder="Напишите сообщение"
                    />
                    <p
                        v-if="composer.errors.content"
                        role="alert"
                        class="text-(--color-error)"
                    >
                        {{ composer.errors.content }}
                    </p>
                    <Button
                        type="submit"
                        class="self-end"
                        :disabled="
                            sending ||
                            historyRequest.processing ||
                            assignmentRequest.processing ||
                            !composer.content.trim()
                        "
                        >{{ sending ? 'Отправляем…' : 'Отправить' }}</Button
                    >
                </form>
                <p v-else class="text-(--color-second)">
                    {{
                        chat.status !== 'closed'
                            ? 'Чтобы ответить, нужно быть ответственным за обращение.'
                            : 'Обращение закрыто, отправка сообщений недоступна.'
                    }}
                </p>
            </div>
        </section>
    </section>
</template>
