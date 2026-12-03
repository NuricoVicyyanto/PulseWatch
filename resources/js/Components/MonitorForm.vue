<script setup lang="ts">
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppIcon from '@/Components/AppIcon.vue';

export interface MonitorFormData {
    id?: string;
    name: string;
    type: string;
    url: string;
    method: string;
    headers: Array<{ key: string; value: string }>;
    body: string | null;
    expected_status: number;
    expected_content: string | null;
    timeout_seconds: number;
    interval_minutes: number;
    failure_threshold: number;
    recovery_threshold: number;
    is_enabled: boolean;
    agent_id: string | null;
}

const props = defineProps<{
    monitor?: MonitorFormData | null;
    minInterval: number;
    submitUrl: string;
    cancelUrl: string;
    method: 'post' | 'put';
    agents?: Array<{ id: string; name: string; is_online: boolean }>;
}>();

const form = useForm<MonitorFormData>({
    name: props.monitor?.name ?? '',
    type: props.monitor?.type ?? 'website',
    url: props.monitor?.url ?? '',
    method: props.monitor?.method ?? 'GET',
    headers: props.monitor?.headers?.length ? props.monitor.headers : [],
    body: props.monitor?.body ?? '',
    expected_status: props.monitor?.expected_status ?? 200,
    expected_content: props.monitor?.expected_content ?? '',
    timeout_seconds: props.monitor?.timeout_seconds ?? 30,
    interval_minutes: props.monitor?.interval_minutes ?? Math.max(5, props.minInterval),
    failure_threshold: props.monitor?.failure_threshold ?? 3,
    recovery_threshold: props.monitor?.recovery_threshold ?? 2,
    is_enabled: props.monitor?.is_enabled ?? true,
    agent_id: props.monitor?.agent_id ?? '',
});

const hasBody = computed(() => !['GET', 'HEAD'].includes(form.method));

function addHeader(): void {
    form.headers.push({ key: '', value: '' });
}

function removeHeader(index: number): void {
    form.headers.splice(index, 1);
}

function submit(): void {
    const options = { preserveScroll: true };

    if (props.method === 'put') {
        form.put(props.submitUrl, options);
    } else {
        form.post(props.submitUrl, options);
    }
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <section class="pw-card p-5">
            <h2 class="text-[14px] font-semibold text-slate-900">Monitor basics</h2>
            <p class="mt-0.5 text-[12px] text-slate-500">Target and type.</p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="pw-label" for="name">Monitor name</label>
                    <input id="name" v-model="form.name" type="text" required class="pw-input" :class="{ 'pw-input-error': form.errors.name }" placeholder="Marketing website" />
                    <p v-if="form.errors.name" class="pw-error">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label class="pw-label" for="type">Type</label>
                    <select id="type" v-model="form.type" class="pw-select">
                        <option value="website">Website</option>
                        <option value="api">REST API</option>
                    </select>
                    <p v-if="form.errors.type" class="pw-error">{{ form.errors.type }}</p>
                </div>

                <div>
                    <label class="pw-label" for="method">HTTP method</label>
                    <select id="method" v-model="form.method" class="pw-select">
                        <option v-for="verb in ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD']" :key="verb" :value="verb">{{ verb }}</option>
                    </select>
                    <p v-if="form.errors.method" class="pw-error">{{ form.errors.method }}</p>
                </div>

                <div class="sm:col-span-2">
                    <label class="pw-label" for="url">Target URL</label>
                    <input id="url" v-model="form.url" type="url" required class="pw-input font-mono text-[12.5px]" :class="{ 'pw-input-error': form.errors.url }" placeholder="https://api.example.com/health" />
                    <p v-if="form.errors.url" class="pw-error">{{ form.errors.url }}</p>
                    <p class="mt-1.5 text-[11.5px] text-slate-500">
                        Private and metadata addresses are blocked for cloud checks.
                    </p>
                </div>

                <div>
                    <label class="pw-label" for="agent">Checker</label>
                    <select id="agent" v-model="form.agent_id" class="pw-select">
                        <option value="">PulseWatch cloud</option>
                        <option v-for="agent in agents" :key="agent.id" :value="agent.id">
                            {{ agent.name }}{{ agent.is_online ? '' : ' (offline)' }}
                        </option>
                    </select>
                    <p v-if="form.errors.agent_id" class="pw-error">{{ form.errors.agent_id }}</p>
                    <p class="mt-1.5 text-[11.5px] text-slate-500">Agents can reach private URLs.</p>
                </div>
            </div>
        </section>

        <section class="pw-card p-5">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-[14px] font-semibold text-slate-900">Request</h2>
                    <p class="mt-0.5 text-[12px] text-slate-500">Headers and body. Encrypted at rest.</p>
                </div>
                <button type="button" class="pw-btn-secondary !px-2.5 !py-1.5 text-[12px]" @click="addHeader">
                    <AppIcon name="plus" class="h-3.5 w-3.5" />
                    Header
                </button>
            </div>

            <div v-if="form.headers.length" class="mt-4 space-y-2">
                <div v-for="(header, index) in form.headers" :key="index" class="flex items-start gap-2">
                    <input v-model="header.key" type="text" class="pw-input flex-1" placeholder="Authorization" />
                    <input v-model="header.value" type="text" class="pw-input flex-[2]" placeholder="Bearer …" />
                    <button type="button" class="pw-btn-ghost !px-2" @click="removeHeader(index)" aria-label="Remove header">
                        <AppIcon name="x" class="h-4 w-4 text-slate-400" />
                    </button>
                </div>
                <p v-if="form.errors.headers" class="pw-error">{{ form.errors.headers }}</p>
            </div>

            <p v-else class="mt-4 rounded-lg border border-dashed border-slate-200 bg-slate-50 px-3 py-4 text-center text-[12px] text-slate-500">
                No headers.
            </p>

            <div v-if="hasBody" class="mt-4">
                <label class="pw-label" for="body">Request body</label>
                <textarea id="body" v-model="form.body" rows="4" class="pw-input font-mono text-[12px]" placeholder='{"ping": true}' />
                <p v-if="form.errors.body" class="pw-error">{{ form.errors.body }}</p>
            </div>
        </section>

        <section class="pw-card p-5">
            <h2 class="text-[14px] font-semibold text-slate-900">Assertions</h2>
            <p class="mt-0.5 text-[12px] text-slate-500">Success criteria.</p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="pw-label" for="expected_status">Expected HTTP status</label>
                    <input id="expected_status" v-model.number="form.expected_status" type="number" min="100" max="599" required class="pw-input" :class="{ 'pw-input-error': form.errors.expected_status }" />
                    <p v-if="form.errors.expected_status" class="pw-error">{{ form.errors.expected_status }}</p>
                </div>

                <div>
                    <label class="pw-label" for="expected_content">Expected response content</label>
                    <input id="expected_content" v-model="form.expected_content" type="text" class="pw-input" placeholder="Optional substring" />
                    <p v-if="form.errors.expected_content" class="pw-error">{{ form.errors.expected_content }}</p>
                </div>
            </div>
        </section>

        <section class="pw-card p-5">
            <h2 class="text-[14px] font-semibold text-slate-900">Schedule &amp; reliability</h2>
            <p class="mt-0.5 text-[12px] text-slate-500">Minimum interval: {{ minInterval }} minute(s).</p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="pw-label" for="interval">Interval (minutes)</label>
                    <input id="interval" v-model.number="form.interval_minutes" type="number" :min="minInterval" max="1440" required class="pw-input" :class="{ 'pw-input-error': form.errors.interval_minutes }" />
                    <p v-if="form.errors.interval_minutes" class="pw-error">{{ form.errors.interval_minutes }}</p>
                </div>

                <div>
                    <label class="pw-label" for="timeout">Timeout (seconds)</label>
                    <input id="timeout" v-model.number="form.timeout_seconds" type="number" min="1" max="60" required class="pw-input" :class="{ 'pw-input-error': form.errors.timeout_seconds }" />
                    <p v-if="form.errors.timeout_seconds" class="pw-error">{{ form.errors.timeout_seconds }}</p>
                </div>

                <div>
                    <label class="pw-label" for="failure">Failure threshold</label>
                    <input id="failure" v-model.number="form.failure_threshold" type="number" min="1" max="10" required class="pw-input" :class="{ 'pw-input-error': form.errors.failure_threshold }" />
                    <p v-if="form.errors.failure_threshold" class="pw-error">{{ form.errors.failure_threshold }}</p>
                </div>

                <div>
                    <label class="pw-label" for="recovery">Recovery threshold</label>
                    <input id="recovery" v-model.number="form.recovery_threshold" type="number" min="1" max="10" required class="pw-input" :class="{ 'pw-input-error': form.errors.recovery_threshold }" />
                    <p v-if="form.errors.recovery_threshold" class="pw-error">{{ form.errors.recovery_threshold }}</p>
                </div>
            </div>

            <label class="mt-5 flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                <input v-model="form.is_enabled" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                <span>
                    <span class="block text-[12.5px] font-medium text-slate-900">Monitoring enabled</span>
                    <span class="block text-[11.5px] text-slate-500">Paused monitors keep their configuration and history.</span>
                </span>
            </label>
        </section>

        <div class="flex items-center justify-end gap-2">
            <Link :href="cancelUrl" class="pw-btn-secondary">Cancel</Link>
            <button type="submit" class="pw-btn-primary" :disabled="form.processing">
                {{ form.processing ? 'Saving…' : props.monitor ? 'Save changes' : 'Create monitor' }}
            </button>
        </div>
    </form>
</template>
