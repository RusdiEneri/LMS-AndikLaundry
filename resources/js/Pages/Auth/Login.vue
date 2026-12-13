<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Eye, EyeOff } from 'lucide-vue-next';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

const formatTime = () => {
    const now = new Date();
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');

    return `${hours}:${minutes}`;
};

const currentTime = ref(formatTime());
let clockTimer: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    currentTime.value = formatTime();
    clockTimer = setInterval(() => {
        currentTime.value = formatTime();
    }, 1000);
});

onBeforeUnmount(() => {
    if (clockTimer !== null) {
        clearInterval(clockTimer);
        clockTimer = null;
    }
});

const fillDemoOwner = () => {
    form.email = 'owner@andiklaundry.test';
    form.password = 'Password123!';
    form.clearErrors();
};

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Masuk - Andik Laundry" />

    <div class="min-h-screen flex flex-col lg:grid lg:grid-cols-2 bg-bg text-text antialiased">
        <!-- Mobile Top Brand Hero (< lg) -->
        <header class="relative overflow-hidden bg-gradient-to-br from-navy-950 via-navy-900 to-navy-800 px-5 pt-5 pb-16 text-white lg:hidden">
            <!-- Subtle Natural Laundry Silhouettes -->
            <div class="pointer-events-none absolute inset-0 overflow-hidden opacity-[0.09]" aria-hidden="true">
                <!-- Natural Washing Machine (Bottom-Left) -->
                <svg class="absolute -left-5 bottom-2 h-32 w-32 -rotate-12" viewBox="0 0 120 130" fill="none">
                    <rect x="16" y="10" width="88" height="110" rx="18" fill="currentColor" />
                    <rect x="28" y="22" width="32" height="10" rx="5" fill="#081050" />
                    <circle cx="84" cy="27" r="6" fill="#081050" />
                    <circle cx="60" cy="76" r="28" fill="#081050" />
                    <circle cx="60" cy="76" r="19" fill="currentColor" fill-opacity="0.45" />
                </svg>
                <!-- Natural Shirt on Hanger (Bottom-Right) -->
                <svg class="absolute -right-5 bottom-1 h-32 w-32 rotate-12" viewBox="0 0 120 120" fill="none">
                    <path d="M56 16C56 12.7 58.7 10 62 10C65.3 10 68 12.7 68 16C68 18.5 66.4 20.5 64 21.5L60 23V27L98 46L89 65L78 58V104H42V58L31 65L22 46L60 27" fill="currentColor" />
                    <path d="M49 28L60 40L71 28" stroke="#081050" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>
            <div
                class="pointer-events-none absolute -right-12 -top-12 h-40 w-40 rounded-full bg-accent-500/20 blur-2xl"
                aria-hidden="true"
            ></div>

            <div class="relative z-10 flex items-center justify-between">
                <Link
                    href="/"
                    class="inline-flex min-h-[44px] items-center gap-2.5 rounded-md focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500"
                    aria-label="Andik Laundry, masuk ke landing page"
                >
                    <img
                        src="/images/logo-a.webp"
                        alt=""
                        class="h-7 w-auto shrink-0 object-contain"
                        width="29"
                        height="28"
                        aria-hidden="true"
                    />
                    <span class="font-heading text-base font-extrabold tracking-tight text-white">
                        Andik Laundry
                    </span>
                </Link>

                <Link
                    href="/"
                    class="inline-flex min-h-[40px] items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3.5 text-xs font-semibold text-white backdrop-blur-xs transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500"
                >
                    <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Landing Page</span>
                </Link>
            </div>

            <div class="relative z-10 mt-8 text-center">
                <h1 class="font-heading text-2xl font-extrabold tracking-tight text-white">
                    Masuk ke Sistem
                </h1>
                <p class="mx-auto mt-1.5 max-w-xs text-xs leading-relaxed text-slate-300">
                    Masuk dengan akun staf atau owner untuk melanjutkan.
                </p>
            </div>
        </header>

        <!-- Left Brand Panel (Desktop >= lg) -->
        <aside class="relative hidden overflow-hidden border-r border-navy-800 bg-gradient-to-br from-navy-950 via-navy-900 to-navy-800 p-10 text-white lg:flex lg:flex-col lg:justify-between xl:p-14">
            <div
                class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-accent-500/20 blur-3xl"
                aria-hidden="true"
            ></div>
            <div
                class="pointer-events-none absolute -bottom-24 -left-24 h-80 w-80 rounded-full bg-primary-500/20 blur-3xl"
                aria-hidden="true"
            ></div>

            <div class="relative z-10">
                <Link
                    href="/"
                    class="inline-flex min-h-[44px] items-center gap-3 rounded-md focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500"
                    aria-label="Andik Laundry, masuk ke landing page"
                >
                    <img
                        src="/images/logo-a.webp"
                        alt=""
                        class="h-9 w-auto shrink-0 object-contain"
                        width="38"
                        height="36"
                        aria-hidden="true"
                    />
                    <span class="font-heading text-xl font-extrabold tracking-tight text-white">
                        Andik Laundry
                    </span>
                </Link>
            </div>

            <!-- Animated Smart Washing Machine Illustration -->
            <div class="relative z-10 my-auto flex flex-col items-center py-6">
                <div class="relative flex items-center justify-center">
                    <!-- Soft Ambient Halo Behind Machine -->
                    <div
                        class="pointer-events-none absolute h-64 w-64 rounded-full bg-accent-500/15 blur-3xl"
                        aria-hidden="true"
                    ></div>

                    <svg
                        viewBox="0 0 340 360"
                        class="washer-shell relative z-10 h-auto w-[285px] drop-shadow-[0_28px_52px_rgba(2,6,23,0.55)] xl:w-[320px]"
                        fill="none"
                        role="img"
                        aria-label="Animasi mesin cuci pintar Andik Laundry"
                    >
                        <defs>
                            <linearGradient id="washer-body-grad" x1="50" y1="24" x2="290" y2="326" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#FFFFFF" />
                                <stop offset="58%" stop-color="#F1F5F9" />
                                <stop offset="100%" stop-color="#DCE6F2" />
                            </linearGradient>
                            <linearGradient id="washer-fascia-grad" x1="54" y1="30" x2="286" y2="104" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#FFFFFF" />
                                <stop offset="100%" stop-color="#E8F0F8" />
                            </linearGradient>
                            <linearGradient id="washer-chrome-ring" x1="90" y1="115" x2="250" y2="295" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#FFFFFF" />
                                <stop offset="35%" stop-color="#CBD5E1" />
                                <stop offset="70%" stop-color="#F8FAFC" />
                                <stop offset="100%" stop-color="#64748B" />
                            </linearGradient>
                            <radialGradient id="washer-drum-bg" cx="50%" cy="42%" r="58%">
                                <stop offset="0%" stop-color="#13237A" />
                                <stop offset="65%" stop-color="#081050" />
                                <stop offset="100%" stop-color="#030724" />
                            </radialGradient>
                            <linearGradient id="washer-glass-sheen" x1="100" y1="138" x2="225" y2="265" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.34" />
                                <stop offset="45%" stop-color="#FFFFFF" stop-opacity="0.06" />
                                <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0" />
                            </linearGradient>
                            <linearGradient id="washer-water-front" x1="170" y1="200" x2="170" y2="292" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#38BDF8" stop-opacity="0.72" />
                                <stop offset="100%" stop-color="#1D4ED8" stop-opacity="0.88" />
                            </linearGradient>
                            <clipPath id="login-drum-clip">
                                <circle cx="170" cy="216" r="67" />
                            </clipPath>
                        </defs>

                        <!-- Floating Accent Sparkles Outside Machine -->
                        <path
                            d="M36 96 Q40 96 40 92 Q40 96 44 96 Q40 96 40 100 Q40 96 36 96 Z"
                            fill="#48D9BB"
                            class="washer-sparkle-1"
                        />
                        <path
                            d="M298 134 Q303 134 303 129 Q303 134 308 134 Q303 134 303 139 Q303 134 298 134 Z"
                            fill="#38BDF8"
                            class="washer-sparkle-2"
                        />
                        <circle cx="306" cy="242" r="3" fill="#48D9BB" fill-opacity="0.65" class="washer-sparkle-1" />

                        <!-- Floor Shadow -->
                        <ellipse cx="170" cy="338" rx="116" ry="10" fill="#020617" fill-opacity="0.48" />

                        <!-- Machine Feet -->
                        <rect x="82" y="319" width="24" height="13" rx="5" fill="#1E293B" />
                        <rect x="234" y="319" width="24" height="13" rx="5" fill="#1E293B" />

                        <!-- Machine Body Base -->
                        <rect
                            x="50"
                            y="26"
                            width="240"
                            height="298"
                            rx="28"
                            fill="url(#washer-body-grad)"
                            stroke="#E2E8F0"
                            stroke-width="2"
                        />
                        <!-- Inner Top Rim Highlight -->
                        <rect
                            x="53"
                            y="29"
                            width="234"
                            height="292"
                            rx="25"
                            stroke="#FFFFFF"
                            stroke-opacity="0.85"
                            stroke-width="1.5"
                        />

                        <!-- Top Fascia Panel -->
                        <path
                            d="M52 54 C52 39 64 28 78 28 H262 C276 28 288 39 288 54 V98 H52 V54 Z"
                            fill="url(#washer-fascia-grad)"
                        />
                        <line x1="52" y1="98" x2="288" y2="98" stroke="#CBD5E1" stroke-width="2" />

                        <!-- Left OLED Display -->
                        <rect x="68" y="40" width="96" height="44" rx="10" fill="#060E3B" stroke="#1E293B" stroke-width="1.5" />
                        <text
                            x="116"
                            y="62"
                            text-anchor="middle"
                            fill="#48D9BB"
                            font-family="monospace, sans-serif"
                            font-size="17"
                            font-weight="700"
                            letter-spacing="1.5"
                        >
                            {{ currentTime }}
                        </text>
                        <text
                            x="116"
                            y="76"
                            text-anchor="middle"
                            fill="#94A3B8"
                            font-family="sans-serif"
                            font-size="6.5"
                            font-weight="700"
                            letter-spacing="1.6"
                        >
                            ACTIVE • WASH
                        </text>

                        <!-- Rotary Program Dial (Right) -->
                        <circle cx="246" cy="62" r="19" fill="#E2E8F0" stroke="#94A3B8" stroke-width="1.5" />
                        <!-- Dial Tick Dots -->
                        <circle cx="246" cy="39" r="1.4" fill="#64748B" />
                        <circle cx="269" cy="62" r="1.4" fill="#64748B" />
                        <circle cx="246" cy="85" r="1.4" fill="#64748B" />
                        <circle cx="223" cy="62" r="1.4" fill="#64748B" />
                        <circle cx="246" cy="62" r="14" fill="#FFFFFF" stroke="#081050" stroke-width="2.5" />
                        <g class="washer-dial">
                            <line x1="246" y1="62" x2="246" y2="50.5" stroke="#081050" stroke-width="2.5" stroke-linecap="round" />
                            <circle cx="246" cy="62" r="3" fill="#081050" />
                        </g>
                        <circle cx="274" cy="40" r="3.5" fill="#48D9BB" class="washer-led" />

                        <!-- Brand Stamp Above Door (with clear breathing room) -->
                        <text
                            x="170"
                            y="116"
                            text-anchor="middle"
                            fill="#081050"
                            font-family="sans-serif"
                            font-size="11.5"
                            font-weight="800"
                            letter-spacing="0.4"
                        >
                            andik <tspan fill="#32BA9D">laundry</tspan>
                        </text>

                        <!-- Chrome Outer Door Bezel -->
                        <circle cx="170" cy="216" r="88" fill="url(#washer-chrome-ring)" stroke="#64748B" stroke-width="2" />
                        <!-- Glowing Mint Accent Ring -->
                        <circle
                            cx="170"
                            cy="216"
                            r="77"
                            stroke="#48D9BB"
                            stroke-opacity="0.55"
                            stroke-width="2.5"
                            class="washer-led"
                        />
                        <!-- Sleek Door Handle (Right) -->
                        <rect x="247" y="196" width="10" height="40" rx="5" fill="#081050" />
                        <rect x="249.5" y="201" width="2.8" height="30" rx="1.4" fill="#334155" />

                        <!-- Inner Drum Well -->
                        <circle cx="170" cy="216" r="67" fill="url(#washer-drum-bg)" stroke="#081050" stroke-width="4" />

                        <!-- Rotating Drum Baffles, Laundry & Dual Water Waves -->
                        <g clip-path="url(#login-drum-clip)">
                            <!-- Subtle Metallic Drum Paddles -->
                            <g class="washer-drum-fins" opacity="0.22">
                                <rect x="167" y="149" width="6" height="17" rx="3" fill="#94A3B8" />
                                <rect x="167" y="266" width="6" height="17" rx="3" fill="#94A3B8" />
                                <rect x="103" y="213" width="17" height="6" rx="3" fill="#94A3B8" />
                                <rect x="220" y="213" width="17" height="6" rx="3" fill="#94A3B8" />
                            </g>

                            <!-- Rotating Laundry Items -->
                            <g class="washer-clothes">
                                <!-- Mint T-Shirt -->
                                <path
                                    d="M148 168 L161 160 L170 166 L179 160 L192 168 L204 185 L190 194 L184 185 L184 216 L156 216 L156 185 L150 194 L136 185 Z"
                                    fill="#32BA9D"
                                />
                                <!-- Amber Folded Towel -->
                                <rect x="184" y="180" width="38" height="26" rx="12" transform="rotate(-22 184 180)" fill="#F59E0B" />
                                <!-- Sky-Blue Garment -->
                                <ellipse cx="144" cy="232" rx="24" ry="20" transform="rotate(14 144 232)" fill="#3B82F6" />
                                <!-- Crisp White Socks / Cloth -->
                                <ellipse cx="196" cy="236" rx="16" ry="11" transform="rotate(-28 196 236)" fill="#E2E8F0" />
                            </g>

                            <!-- Back Water Wave -->
                            <g class="washer-water-back">
                                <path
                                    d="M68 218 Q102 207 136 218 T204 218 T272 218 T340 218 L340 295 L68 295 Z"
                                    fill="#0284C7"
                                    fill-opacity="0.45"
                                />
                            </g>

                            <!-- Front Water Wave -->
                            <g class="washer-water">
                                <path
                                    d="M68 222 Q102 211 136 222 T204 222 T272 222 T340 222 L340 295 L68 295 Z"
                                    fill="url(#washer-water-front)"
                                />
                                <path
                                    d="M68 222 Q102 211 136 222 T204 222 T272 222 T340 222"
                                    stroke="#E0F2FE"
                                    stroke-opacity="0.7"
                                    stroke-width="2"
                                    fill="none"
                                />
                            </g>

                            <!-- Floating Soap Bubbles -->
                            <g class="washer-bubbles">
                                <circle cx="128" cy="224" r="5" fill="#FFFFFF" fill-opacity="0.78" />
                                <circle cx="152" cy="210" r="8.5" fill="#FFFFFF" fill-opacity="0.82" />
                                <circle cx="174" cy="238" r="11" fill="#FFFFFF" fill-opacity="0.42" />
                                <circle cx="206" cy="226" r="6" fill="#FFFFFF" fill-opacity="0.75" />
                                <circle cx="222" cy="214" r="4" fill="#FFFFFF" fill-opacity="0.68" />
                                <circle cx="148" cy="256" r="2.5" fill="#FFFFFF" fill-opacity="0.75" />
                                <circle cx="192" cy="262" r="2.2" fill="#FFFFFF" fill-opacity="0.75" />
                            </g>

                            <!-- Glossy Glass Overlay & Reflection -->
                            <circle cx="170" cy="216" r="67" fill="url(#washer-glass-sheen)" />
                            <path
                                d="M120 173 A57 57 0 0 1 194 157"
                                stroke="#FFFFFF"
                                stroke-opacity="0.42"
                                stroke-width="5"
                                stroke-linecap="round"
                            />
                        </g>

                        <!-- Bottom Service Panel Line -->
                        <rect x="228" y="294" width="38" height="14" rx="4" fill="#E2E8F0" stroke="#CBD5E1" stroke-width="1.2" />
                    </svg>
                </div>

                <div class="mt-6 text-center">
                    <p class="font-heading text-xl font-extrabold tracking-tight text-white xl:text-2xl">
                        Kasir, cucian, dan laporan dalam satu sistem.
                    </p>
                    <p class="mx-auto mt-2 max-w-sm text-xs leading-relaxed text-slate-300">
                        Panel operasional internal untuk pencatatan transaksi, pemantauan produksi, dan rekap harian outlet.
                    </p>
                </div>
            </div>

            <div aria-hidden="true"></div>
        </aside>

        <!-- Right Form Panel -->
        <main class="relative z-20 -mt-6 flex flex-1 flex-col rounded-t-3xl bg-white px-5 pt-7 pb-8 sm:px-8 lg:mt-0 lg:justify-between lg:rounded-none lg:bg-transparent lg:px-12 lg:py-10">
            <div class="hidden lg:flex lg:justify-end">
                <Link
                    href="/"
                    class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full border border-navy-950/15 bg-white px-4 text-xs font-semibold text-navy-950 shadow-2xs transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500"
                >
                    <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Masuk ke Landing Page</span>
                </Link>
            </div>

            <div class="mx-auto w-full max-w-[400px] lg:my-auto lg:max-w-[380px] lg:py-8">
                <div class="mb-7 hidden lg:block">
                    <h1 class="font-heading text-2xl sm:text-[1.75rem] font-extrabold tracking-tight text-navy-950">
                        Masuk ke Sistem
                    </h1>
                    <p class="mt-1.5 text-sm text-text-muted">
                        Masuk dengan akun staf atau owner untuk melanjutkan.
                    </p>
                </div>

                <form class="space-y-4" @submit.prevent="submit">
                    <div>
                        <label
                            for="email"
                            class="mb-1.5 block text-xs font-semibold text-navy-950"
                        >
                            Email
                        </label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="email@andiklaundry.test"
                            class="h-11 w-full rounded-md border bg-surface px-3.5 text-sm font-medium text-text placeholder:text-slate-500 shadow-xs transition-colors focus:border-primary-600 focus:outline-none focus:ring-3 focus:ring-primary-100"
                            :class="form.errors.email ? 'border-danger bg-danger/5' : 'border-slate-400/80'"
                            :aria-invalid="Boolean(form.errors.email)"
                        />
                        <p
                            v-if="form.errors.email"
                            role="alert"
                            aria-live="polite"
                            class="mt-1.5 text-xs font-semibold text-danger"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="password"
                            class="mb-1.5 block text-xs font-semibold text-navy-950"
                        >
                            Password
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan password"
                                class="h-11 w-full rounded-md border bg-surface pl-3.5 pr-11 text-sm font-medium text-text placeholder:text-slate-500 shadow-xs transition-colors focus:border-primary-600 focus:outline-none focus:ring-3 focus:ring-primary-100"
                                :class="form.errors.password ? 'border-danger bg-danger/5' : 'border-slate-400/80'"
                                :aria-invalid="Boolean(form.errors.password)"
                            />
                            <button
                                type="button"
                                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-md text-slate-500 transition-colors hover:text-navy-950 focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500"
                                :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                                :aria-pressed="showPassword"
                                @click="showPassword = !showPassword"
                            >
                                <EyeOff v-if="showPassword" class="h-4 w-4" aria-hidden="true" />
                                <Eye v-else class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                        <p
                            v-if="form.errors.password"
                            role="alert"
                            aria-live="polite"
                            class="mt-1.5 text-xs font-semibold text-danger"
                        >
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between">
                        <label
                            for="remember"
                            class="inline-flex min-h-[44px] cursor-pointer select-none items-center gap-2.5"
                        >
                            <input
                                id="remember"
                                v-model="form.remember"
                                type="checkbox"
                                class="h-4 w-4 cursor-pointer rounded-sm border-slate-400 text-navy-800 focus:ring-primary-500"
                            />
                            <span class="text-xs font-medium text-text-muted">Ingat saya</span>
                        </label>
                    </div>

                    <div class="space-y-3 pt-1">
                        <button
                            type="submit"
                            class="flex min-h-[46px] w-full cursor-pointer items-center justify-center rounded-md bg-navy-800 px-5 font-heading text-sm font-bold text-white shadow-sm transition-colors hover:bg-navy-700 active:bg-navy-900 focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="form.processing"
                        >
                            <span v-if="form.processing">Memproses...</span>
                            <span v-else>Masuk</span>
                        </button>

                        <button
                            type="button"
                            class="flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-md border border-slate-400/80 bg-surface px-4 text-xs font-semibold text-navy-950 transition-colors hover:border-primary-600 hover:bg-primary-100/50 focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary-500"
                            @click="fillDemoOwner"
                        >
                            Isi Kredensial Demo (Owner)
                        </button>
                    </div>
                </form>
            </div>

            <div class="hidden lg:block" aria-hidden="true"></div>
            <p class="mt-6 text-center text-xs text-text-muted lg:hidden">
                &copy; {{ new Date().getFullYear() }} Andik Laundry &bull; Portal Staf
            </p>
        </main>
    </div>
</template>

<style scoped>
@keyframes washerSpin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

@keyframes washerHum {
    0%, 100% {
        transform: translateY(0px);
    }
    50% {
        transform: translateY(-1px);
    }
}

@keyframes washerSlosh {
    0%, 100% {
        transform: translateX(-22px) translateY(0px);
    }
    50% {
        transform: translateX(0px) translateY(2.5px);
    }
}

@keyframes washerSloshBack {
    0%, 100% {
        transform: translateX(0px) translateY(1.5px);
    }
    50% {
        transform: translateX(-20px) translateY(-1px);
    }
}

@keyframes washerBubbleFloat {
    0%, 100% {
        transform: translateY(0px);
    }
    50% {
        transform: translateY(-4px);
    }
}

@keyframes washerLedPulse {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: 0.45;
    }
}

.washer-shell {
    animation: washerHum 0.35s ease-in-out infinite;
}

.washer-clothes,
.washer-drum-fins {
    transform-box: view-box;
    transform-origin: 170px 216px;
    animation: washerSpin 3.8s linear infinite;
}

.washer-dial {
    transform-box: view-box;
    transform-origin: 246px 62px;
    animation: washerSpin 14s linear infinite;
}

.washer-water {
    animation: washerSlosh 2.6s ease-in-out infinite;
}

.washer-water-back {
    animation: washerSloshBack 3.2s ease-in-out infinite;
}

.washer-bubbles {
    animation: washerBubbleFloat 2.4s ease-in-out infinite;
}

.washer-led,
.washer-sparkle-1 {
    animation: washerLedPulse 1.8s ease-in-out infinite;
}

.washer-sparkle-2 {
    animation: washerLedPulse 2.3s ease-in-out 0.6s infinite;
}

@media (prefers-reduced-motion: reduce) {
    .washer-shell,
    .washer-clothes,
    .washer-drum-fins,
    .washer-dial,
    .washer-water,
    .washer-water-back,
    .washer-bubbles,
    .washer-led,
    .washer-sparkle-1,
    .washer-sparkle-2 {
        animation: none !important;
    }
}
</style>
