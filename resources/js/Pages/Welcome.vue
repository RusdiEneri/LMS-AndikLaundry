<script setup lang="ts">
import 'lenis/dist/lenis.css';
import { Head, Link, router } from '@inertiajs/vue3';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import {
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    CreditCard,
    Droplets,
    ExternalLink,
    Flame,
    Layers,
    MapPin,
    Menu,
    Phone,
    ReceiptText,
    Scale,
    Send,
    ShieldCheck,
    Shirt,
    Sparkles,
    Thermometer,
    Truck,
    Users,
    Wind,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import WhatsAppIcon from '@/Components/WhatsAppIcon.vue';

if (typeof window !== 'undefined') {
    gsap.registerPlugin(ScrollTrigger);
}

const props = defineProps<{
    canLogin?: boolean;
    stats?: { customers: number; orders: number; laundry_kg: number };
    store?: { name: string; phone: string; address: string };
}>();

const storeName = computed(() => props.store?.name || 'Andik Laundry');
const storePhone = computed(() => props.store?.phone || '6281234567890');
const storeAddress = computed(
    () =>
        props.store?.address ||
        'Hendrosari, RT.06/RW.03, Hendrosari, Kec. Menganti, Kabupaten Gresik, Jawa Timur 61174',
);

const whatsappUrl = computed(() => {
    const phone = storePhone.value.replace(/[^0-9]/g, '');
    const text = encodeURIComponent(
        `Halo ${storeName.value}, saya ingin bertanya tentang layanan laundry dan antar jemput.`,
    );

    return `https://wa.me/${phone}?text=${text}`;
});

const phoneUrl = computed(() => `tel:${storePhone.value.replace(/[^0-9+]/g, '')}`);

const storePhoneLabel = computed(() => {
    const digits = storePhone.value.replace(/[^0-9]/g, '');
    const local = digits.startsWith('62') ? `0${digits.slice(2)}` : digits;

    return local.replace(/^(\d{4})(\d{4})(\d+)$/, '$1-$2-$3');
});

const navLinks = [
    { href: '#lacak', label: 'Cek Nota' },
    { href: '#kenapa', label: 'Keunggulan' },
    { href: '#layanan', label: 'Layanan & Tarif' },
    { href: '#proses', label: 'Alur Kerja' },
    { href: '#faq', label: 'FAQ' },
    { href: '#lokasi', label: 'Lokasi' },
];

// Keunggulan Layanan
const advantages = [
    {
        prompt: 'Takut pakaian tertukar dengan pelanggan lain?',
        title: '1 Mesin 1 Pelanggan',
        shortDesc: 'Dicuci terpisah dalam satu drum khusus.',
        desc: 'Pakaian dicuci terpisah dalam satu drum tersendiri tanpa dicampur cucian pelanggan lain.',
        icon: Shirt,
    },
    {
        prompt: 'Khawatir bahan halus dan sablon rusak?',
        title: 'Setrika Uap',
        shortDesc: 'Suhu stabil, aman untuk kain sensitif.',
        desc: 'Uap bertekanan lembut bersuhu stabil menjaga warna, sablon kaos, dan kain sensitif tetap rapi.',
        icon: Thermometer,
    },
    {
        prompt: 'Sibuk dan tidak sempat antar ke outlet?',
        title: 'Gratis Jemput-Antar 3 KM',
        shortDesc: 'Kurir jemput & antar langsung ke rumah.',
        desc: 'Kirim lokasi via WhatsApp, kurir kami jemput dan antar cucian langsung ke depan rumah Anda.',
        icon: Truck,
    },
    {
        prompt: 'Butuh pakaian kerja atau dinas lebih cepat?',
        title: 'Tersedia Layanan Ekspres',
        shortDesc: 'Selesai hari yang sama (+Rp 2.000/kg).',
        desc: 'Opsi selesai di hari yang sama (+Rp 2.000/kg) dengan standar kerapian yang tetap terjaga.',
        icon: Clock,
    },
];

// Kalkulator Estimasi Biaya Laundry
const estimatorWeight = ref(3);
const estimatorServiceId = ref('cuci-setrika');

const estimatorSelectedService = computed(
    () => services.find((s) => s.id === estimatorServiceId.value) || services[0],
);

const estimatorPricePerKg = computed(() => {
    if (estimatorServiceId.value === 'cuci-setrika') return 8000;
    if (estimatorServiceId.value === 'cuci-kering') return 6000;
    if (estimatorServiceId.value === 'cuci-basah') return 5000;
    return 8000;
});

const estimatorTotal = computed(() => {
    const weight = Math.max(2, Number(estimatorWeight.value) || 2);
    return weight * estimatorPricePerKg.value;
});

const estimatorTotalLabel = computed(() => {
    return `Rp ${estimatorTotal.value.toLocaleString('id-ID')}`;
});

function getEstimatorWhatsappUrl() {
    const phone = storePhone.value.replace(/[^0-9]/g, '');
    const serviceName = estimatorSelectedService.value.name;
    const weight = Math.max(2, Number(estimatorWeight.value) || 2);
    const total = estimatorTotalLabel.value;
    const text = encodeURIComponent(
        `Halo ${storeName.value}, saya ingin pesan ${serviceName} perkiraan ${weight} kg (estimasi ${total}). Mohon info penjemputan ke alamat saya.`,
    );

    return `https://wa.me/${phone}?text=${text}`;
}

// Metode Pembayaran
const paymentMethods = [
    {
        title: 'QRIS Semua Bank & E-Wallet',
        desc: 'Scan langsung lewat BCA, Mandiri, BRI, BNI, Bank Jatim, Jago, GoPay, OVO, DANA, atau ShopeePay tanpa biaya admin tambahan.',
        icon: CreditCard,
    },
    {
        title: 'Tunai di Kasir atau saat Antar',
        desc: 'Bayar tunai langsung ketika menyerahkan cucian di outlet atau saat kurir mengantarkan pakaian selesai ke rumah.',
        icon: ReceiptText,
    },
];

// Cek nota
const orderQuery = ref('');
const orderQueryError = ref('');
const isCheckingOrder = ref(false);

function submitOrderCheck() {
    const query = orderQuery.value.trim();
    const digits = query.replace(/[^0-9]/g, '');
    const looksLikePhone = digits.length >= 8 && digits.length <= 15;
    const looksLikeInvoice = /^[A-Za-z0-9-]{4,}$/.test(query);

    if (query === '') {
        orderQueryError.value = 'Masukkan nomor nota atau nomor HP Anda.';

        return;
    }

    if (!looksLikePhone && !looksLikeInvoice) {
        orderQueryError.value = 'Format belum dikenali. Contoh: AL-20261115-001 atau 08123456789.';

        return;
    }

    orderQueryError.value = '';
    isCheckingOrder.value = true;

    router.get(
        '/nota',
        { q: query },
        {
            onFinish: () => {
                isCheckingOrder.value = false;
            },
        },
    );
}

// Layanan
const services = [
    {
        id: 'cuci-setrika',
        name: 'Cuci Setrika',
        unit: 'kg',
        price: 'Rp 8.000',
        minWeight: 'Min. 2 kg',
        icon: Shirt,
        featured: true,
        desc: 'Paket all-in-one: dicuci higienis, dikeringkan mesin, disetrika uap, lalu dikemas wangi dan terlindung debu.',
        features: [
            'Dicuci higienis (1 mesin 1 pelanggan)',
            'Setrika uap suhu stabil, aman untuk segala kain',
            'Pewangi premium tahan lama',
            'Kemasan plastik rapi kedap debu',
        ],
    },
    {
        id: 'cuci-kering',
        name: 'Cuci Kering Lipat',
        unit: 'kg',
        price: 'Rp 6.000',
        minWeight: 'Min. 2 kg',
        icon: Wind,
        desc: 'Dicuci higienis, dikeringkan mesin, dan dilipat rapi siap masuk lemari.',
        features: [],
    },
    {
        id: 'cuci-basah',
        name: 'Cuci Basah',
        unit: 'kg',
        price: 'Rp 5.000',
        minWeight: 'Min. 2 kg',
        icon: Droplets,
        desc: 'Dicuci bersih dan diperas mesin, siap dijemur sendiri di rumah.',
        features: [],
    },
    {
        id: 'cuci-karpet',
        name: 'Cuci Karpet',
        unit: 'm²',
        price: 'Rp 15.000',
        minWeight: 'Hitung P × L',
        icon: Layers,
        desc: 'Pembersihan mendalam karpet rumah atau masjid dari debu dan bau apek.',
        features: [],
    },
];

const featuredService = computed(() => services.find((service) => service.featured)!);
const otherServices = computed(() => services.filter((service) => !service.featured));

// Proses
const processSteps = [
    {
        step: '1',
        label: 'Drop / Jemput',
        desc: 'Bawa cucian ke outlet atau pesan penjemputan gratis via WhatsApp.',
    },
    {
        step: '2',
        label: 'Timbang & Nota',
        desc: 'Ditimbang transparan di depan Anda, tautan nota langsung masuk ke WhatsApp.',
    },
    {
        step: '3',
        label: 'Cuci Higienis',
        desc: 'Deterjen ramah serat, 1 mesin 1 pelanggan tanpa pernah dicampur.',
    },
    {
        step: '4',
        label: 'Kering & Setrika',
        desc: 'Pengeringan suhu terkontrol dilanjut setrika uap agar pakaian licin, lembut, dan siap pakai.',
    },
    {
        step: '5',
        label: 'Kemas & Siap',
        desc: 'Dikemas rapi kedap debu, siap diambil atau kami antar kembali ke rumah.',
    },
];

// FAQ
const faqs = [
    {
        q: 'Berapa minimal berat cucian kiloan?',
        a: 'Batas minimal layanan kiloan adalah 2 kg. Jika berat timbangan di bawah 2 kg, biaya tetap dihitung setara minimal 2 kg.',
    },
    {
        q: 'Apakah pakaian saya aman dan tidak tertukar?',
        a: 'Sangat aman. Kami menerapkan prinsip 1 mesin 1 pelanggan (tidak pernah dicampur). Setiap pesanan memiliki nomor nota unik dan label identifikasi tersendiri.',
    },
    {
        q: 'Berapa lama waktu pengerjaan?',
        a: 'Layanan reguler selesai dalam 2–3 hari kerja. Tersedia juga layanan kilat / ekspres yang selesai di hari yang sama dengan tambahan biaya Rp 2.000 per kg.',
    },
    {
        q: 'Bagaimana ketentuan antar-jemput gratis?',
        a: 'Layanan antar-jemput gratis berlaku untuk radius hingga 3 km dari outlet kami di Hendrosari, Menganti. Cukup kirim alamat atau bagikan lokasi via WhatsApp.',
    },
    {
        q: 'Bagaimana cara melacak progres cucian?',
        a: 'Setelah pesanan diproses, nomor nota dan tautan pelacakan langsung dikirim ke WhatsApp Anda. Anda juga bisa memasukkan nomor nota atau nomor HP di kolom cek nota pada halaman ini tanpa perlu login.',
    },
    {
        q: 'Metode pembayaran apa saja yang diterima?',
        a: 'Kami menerima uang tunai di kasir serta QRIS dari seluruh aplikasi mobile banking dan dompet digital (GoPay, OVO, Dana, ShopeePay). Pembayaran dapat dilakukan di awal atau saat cucian diserahkan.',
    },
];

const activeFaqIndex = ref<number | null>(0);

function toggleFaq(index: number) {
    activeFaqIndex.value = activeFaqIndex.value === index ? null : index;
}

// Statistik nyata dari database
const stats = computed(() => props.stats ?? { customers: 0, orders: 0, laundry_kg: 0 });
const hasStats = computed(
    () => stats.value.customers > 0 || stats.value.orders > 0 || stats.value.laundry_kg > 0,
);

const animatedCustomers = ref(0);
const animatedOrders = ref(0);
const animatedLaundryKg = ref(0);
const statsSection = ref<HTMLElement | null>(null);
const statsPopped = ref(false);
const statsFinished = ref(false);

const customersLabel = computed(() =>
    Math.round(animatedCustomers.value).toLocaleString('id-ID'),
);
const ordersLabel = computed(() => Math.round(animatedOrders.value).toLocaleString('id-ID'));
const laundryKgLabel = computed(() =>
    Math.round(animatedLaundryKg.value).toLocaleString('id-ID'),
);

let countersStarted = false;
let statsObserver: IntersectionObserver | null = null;
let statsRafId: number | null = null;

function setFinalCounters() {
    animatedCustomers.value = stats.value.customers;
    animatedOrders.value = stats.value.orders;
    animatedLaundryKg.value = stats.value.laundry_kg;
    statsPopped.value = true;
    statsFinished.value = true;
}

function startCounterAnimation() {
    if (countersStarted) {
        return;
    }
    countersStarted = true;
    statsPopped.value = true;

    const targets = stats.value;
    const duration = 1600;
    const startTime = performance.now();

    function step(now: number) {
        const elapsed = now - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 4);

        animatedCustomers.value = Math.round(targets.customers * eased);
        animatedOrders.value = Math.round(targets.orders * eased);
        animatedLaundryKg.value = Math.round(targets.laundry_kg * eased);

        if (progress < 1) {
            statsRafId = window.requestAnimationFrame(step);
        } else {
            setFinalCounters();
            statsRafId = null;
        }
    }

    statsRafId = window.requestAnimationFrame(step);
}

function setupStatsObserver() {
    if (!hasStats.value || !statsSection.value || typeof window === 'undefined') {
        return;
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        setFinalCounters();

        return;
    }

    statsObserver?.disconnect();
    statsObserver = new IntersectionObserver(
        (entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                startCounterAnimation();
                statsObserver?.disconnect();
            }
        },
        { threshold: 0.25 },
    );
    statsObserver.observe(statsSection.value);
}

// Lenis (Smooth Scroll) & GSAP (ScrollTrigger & Motion)
let lenisInstance: Lenis | null = null;
let tickerHandler: ((time: number) => void) | null = null;
let revealObserver: IntersectionObserver | null = null;

function revealVisibleElements(root: Document | Element = document) {
    root.querySelectorAll<HTMLElement>(
        '.landing-reveal, .landing-reveal-left, .landing-reveal-right, .landing-reveal-scale',
    ).forEach((el) => {
        el.classList.add('is-visible');
    });
}

async function smoothScrollTo(target: string) {
    if (menuOpen.value) {
        menuOpen.value = false;
        if (typeof document !== 'undefined') {
            document.body.style.overflow = '';
        }
        lenisInstance?.start();
        await nextTick();
    }

    if (typeof document !== 'undefined') {
        const el = document.querySelector<HTMLElement>(target);
        if (el) {
            revealVisibleElements(el);
        }
    }

    if (lenisInstance) {
        lenisInstance.scrollTo(target, { offset: 0, duration: 1.0, force: true });
    } else if (typeof document !== 'undefined') {
        const el = document.querySelector<HTMLElement>(target);
        if (el) {
            const scrollOffset = target === '#tarif' ? -92 : -44;
            const top = el.getBoundingClientRect().top + window.scrollY + scrollOffset;
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
        }
    }
}

function initSmoothScrollAndAnimations() {
    if (typeof window === 'undefined') {
        return;
    }

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const revealTargets = document.querySelectorAll<HTMLElement>(
        '.landing-reveal, .landing-reveal-left, .landing-reveal-right, .landing-reveal-scale',
    );

    if (!prefersReducedMotion) {
        if ('IntersectionObserver' in window) {
            revealObserver = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            revealObserver?.unobserve(entry.target);
                        }
                    });
                },
                { rootMargin: '0px 0px -10% 0px', threshold: 0.08 },
            );

            revealTargets.forEach((el) => {
                if (el.getBoundingClientRect().top < window.innerHeight * 0.85) {
                    el.classList.add('is-visible');
                } else {
                    revealObserver?.observe(el);
                }
            });
        } else {
            revealVisibleElements();
        }

        lenisInstance = new Lenis({
            duration: 1.1,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            smoothWheel: true,
            touchMultiplier: 1.2,
        });

        lenisInstance.on('scroll', ScrollTrigger.update);

        tickerHandler = (time: number) => {
            lenisInstance?.raf(time * 1000);
        };
        gsap.ticker.add(tickerHandler);
        gsap.ticker.lagSmoothing(0);

        // Subtle parallax on hero background video inside clipped layer (desktop & mobile)
        const heroVideoEl = document.querySelector('.hero-bg-video');
        if (heroVideoEl) {
            gsap.fromTo(
                heroVideoEl,
                { yPercent: -1, scale: 1.02 },
                {
                    yPercent: 1,
                    scale: 1.02,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: '#beranda',
                        start: 'top top',
                        end: 'bottom top',
                        scrub: 1,
                    },
                },
            );
        }

        [heroVideoRef.value, ctaVideoRef.value].forEach((video) => {
            if (video) {
                video.muted = true;
                void video.play().catch(() => {});
            }
        });
    } else {
        heroVideoRef.value?.pause();
        ctaVideoRef.value?.pause();
        revealVisibleElements();
    }
}

const heroVideoRef = ref<HTMLVideoElement | null>(null);
const bodyBgRef = ref<HTMLElement | null>(null);
const bodyPatternCanvasRef = ref<HTMLCanvasElement | null>(null);

interface TrailParticle {
    x: number;
    y: number;
    vx: number;
    vy: number;
    size: number;
    rot: number;
    vrot: number;
    life: number;
    maxLife: number;
    kind: 0 | 1 | 2;
    color: [number, number, number];
}

const patternState = {
    isHovered: false,
    targetX: -999,
    targetY: -999,
    smoothX: -999,
    smoothY: -999,
    lastSpawnX: -999,
    lastSpawnY: -999,
    activeCells: new Map<string, number>(),
    particles: [] as TrailParticle[],
    rafId: null as number | null,
};

const TRAIL_COLORS: [number, number, number][] = [
    [8, 16, 80],    // navy-950
    [31, 60, 136],  // navy-800
    [50, 186, 157], // accent-600
    [72, 217, 187], // accent-500
];

function spawnTrailParticles(viewportX: number, viewportY: number, moveDx: number, moveDy: number) {
    const count = Math.min(2, Math.max(1, Math.floor(Math.hypot(moveDx, moveDy) / 14)));
    for (let i = 0; i < count; i++) {
        if (patternState.particles.length >= 65) {
            patternState.particles.shift();
        }
        const jitterX = (Math.random() - 0.5) * 14;
        const jitterY = (Math.random() - 0.5) * 14;
        const speedScale = 0.04;
        const color = TRAIL_COLORS[Math.floor(Math.random() * TRAIL_COLORS.length)];
        const kind = (Math.floor(Math.random() * 3) as 0 | 1 | 2);
        const maxLife = 36 + Math.random() * 20;
        patternState.particles.push({
            x: viewportX + jitterX,
            y: viewportY + jitterY,
            vx: moveDx * speedScale + (Math.random() - 0.5) * 0.55,
            vy: moveDy * speedScale + (Math.random() - 0.5) * 0.55 - 0.12,
            size: kind === 2 ? 1.5 + Math.random() * 1.4 : 2.3 + Math.random() * 2.1,
            rot: Math.random() * Math.PI,
            vrot: (Math.random() - 0.5) * 0.07,
            life: maxLife,
            maxLife,
            kind,
            color,
        });
    }
}

function drawTrailParticle(ctx: CanvasRenderingContext2D, p: TrailParticle) {
    const progress = p.life / p.maxLife;
    const alpha = Math.pow(progress, 1.35) * 0.85;
    const scale = 0.45 + progress * 0.65;
    const [r, g, b] = p.color;

    ctx.save();
    ctx.translate(p.x, p.y);
    ctx.rotate(p.rot);
    ctx.scale(scale, scale);

    if (p.kind === 0) {
        // Tiny 4-point sparkle
        const s = p.size;
        const c = s * 0.28;
        ctx.fillStyle = `rgba(${r}, ${g}, ${b}, ${alpha.toFixed(3)})`;
        ctx.beginPath();
        ctx.moveTo(0, -s);
        ctx.quadraticCurveTo(c, -c, s, 0);
        ctx.quadraticCurveTo(c, c, 0, s);
        ctx.quadraticCurveTo(-c, c, -s, 0);
        ctx.quadraticCurveTo(-c, -c, 0, -s);
        ctx.fill();
    } else if (p.kind === 1) {
        // Tiny soap bubble ring
        ctx.strokeStyle = `rgba(${r}, ${g}, ${b}, ${alpha.toFixed(3)})`;
        ctx.lineWidth = 1.15;
        ctx.beginPath();
        ctx.arc(0, 0, p.size * 0.8, 0, Math.PI * 2);
        ctx.stroke();
    } else {
        // Tiny dot
        ctx.fillStyle = `rgba(${r}, ${g}, ${b}, ${alpha.toFixed(3)})`;
        ctx.beginPath();
        ctx.arc(0, 0, p.size, 0, Math.PI * 2);
        ctx.fill();
    }

    ctx.restore();
}

function drawLaundrySymbol(
    ctx: CanvasRenderingContext2D,
    kind: number,
    x: number,
    y: number,
    scale: number,
    rotation: number,
    strokeColor: string | CanvasGradient,
    lineWidth: number,
) {
    ctx.save();
    ctx.translate(x, y);
    if (rotation !== 0) {
        ctx.rotate(rotation);
    }
    if (scale !== 1) {
        ctx.scale(scale, scale);
    }
    ctx.strokeStyle = strokeColor;
    ctx.lineWidth = lineWidth;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';

    ctx.beginPath();
    if (kind === 0) {
        // 4-point laundry sparkle (bersih kinclong)
        const r = 5.4;
        const c = 1.25;
        ctx.moveTo(0, -r);
        ctx.quadraticCurveTo(c, -c, r, 0);
        ctx.quadraticCurveTo(c, c, 0, r);
        ctx.quadraticCurveTo(-c, c, -r, 0);
        ctx.quadraticCurveTo(-c, -c, 0, -r);
    } else if (kind === 1) {
        // Minimalist T-shirt (pakaian bersih)
        ctx.moveTo(-2.1, -4.6);
        ctx.quadraticCurveTo(0, -3.1, 2.1, -4.6);
        ctx.lineTo(4.6, -3.4);
        ctx.lineTo(6.0, -0.6);
        ctx.lineTo(4.1, 0.5);
        ctx.lineTo(3.4, -0.8);
        ctx.lineTo(3.4, 4.7);
        ctx.lineTo(-3.4, 4.7);
        ctx.lineTo(-3.4, -0.8);
        ctx.lineTo(-4.1, 0.5);
        ctx.lineTo(-6.0, -0.6);
        ctx.lineTo(-4.6, -3.4);
        ctx.closePath();
    } else if (kind === 2) {
        // Washing machine drum & water wave (tabung cuci)
        ctx.arc(0, 0, 5.0, 0, Math.PI * 2);
        ctx.moveTo(-3.3, 0.4);
        ctx.quadraticCurveTo(-1.6, -1.5, 0, 0.4);
        ctx.quadraticCurveTo(1.6, 2.3, 3.3, 0.4);
    } else {
        // Soap bubbles trio (busa sabun)
        ctx.arc(-1.2, 1.1, 3.5, 0, Math.PI * 2);
        ctx.moveTo(5.2, -2.5);
        ctx.arc(3.3, -2.5, 1.9, 0, Math.PI * 2);
        ctx.moveTo(-2.9, -3.4);
        ctx.arc(-3.8, -3.4, 0.9, 0, Math.PI * 2);
    }
    ctx.stroke();
    ctx.restore();
}

function renderBodyPatternFrame() {
    patternState.rafId = null;
    const canvas = bodyPatternCanvasRef.value;
    const container = bodyBgRef.value;
    if (!canvas || !container || typeof window === 'undefined') {
        return;
    }
    if (window.innerWidth < 1024 || window.matchMedia('(hover: none)').matches) {
        const ctx = canvas.getContext('2d');
        if (ctx) {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        }
        return;
    }

    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const width = canvas.clientWidth;
    const height = canvas.clientHeight;
    if (width === 0 || height === 0) {
        return;
    }

    const targetW = Math.round(width * dpr);
    const targetH = Math.round(height * dpr);
    if (canvas.width !== targetW || canvas.height !== targetH) {
        canvas.width = targetW;
        canvas.height = targetH;
    }

    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return;
    }

    if (patternState.isHovered) {
        if (patternState.smoothX < -500) {
            patternState.smoothX = patternState.targetX;
            patternState.smoothY = patternState.targetY;
        } else {
            patternState.smoothX += (patternState.targetX - patternState.smoothX) * 0.25;
            patternState.smoothY += (patternState.targetY - patternState.smoothY) * 0.25;
        }
    }

    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, width, height);

    const containerRect = container.getBoundingClientRect();
    const canvasRect = canvas.getBoundingClientRect();
    const offsetY = canvasRect.top - containerRect.top;

    const spacing = 50;
    const radius = 155;
    const startCol = 0;
    const endCol = Math.ceil(width / spacing) + 1;
    const startRow = Math.max(0, Math.floor(offsetY / spacing) - 1);
    const endRow = Math.ceil((offsetY + height) / spacing) + 1;

    const cursorX = patternState.smoothX - canvasRect.left;
    const cursorY = patternState.smoothY - canvasRect.top;

    for (let row = startRow; row <= endRow; row++) {
        const y = row * spacing - offsetY + spacing * 0.5;
        for (let col = startCol; col <= endCol; col++) {
            const x = col * spacing + spacing * 0.5;
            const kind = (row + col * 2) % 4;
            const key = `${row}:${col}`;

            let targetEnergy = 0;
            let dx = 0;
            let dy = 0;
            let dist = radius;

            if (patternState.isHovered && patternState.smoothX > -500) {
                dx = x - cursorX;
                dy = y - cursorY;
                dist = Math.hypot(dx, dy);
                if (dist < radius) {
                    const norm = 1 - dist / radius;
                    targetEnergy = norm * norm;
                }
            }

            const prevEnergy = patternState.activeCells.get(key) ?? 0;
            let energy = 0;
            if (targetEnergy > prevEnergy) {
                energy = prevEnergy + (targetEnergy - prevEnergy) * 0.3;
            } else if (prevEnergy > 0.005) {
                energy = prevEnergy * 0.91;
            }

            if (energy > 0.005) {
                patternState.activeCells.set(key, energy);
                const push = dist > 0.001 && dist < radius ? (energy * 4) / dist : 0;
                const drawX = x + dx * push;
                const drawY = y + dy * push;
                const scale = 1 + energy * 0.42;
                const rotation = energy * (kind % 2 === 0 ? 0.785 : -0.65);

                const alpha = Math.min(1, energy * 0.95);
                const hoverGradient = ctx.createRadialGradient(0, 0, 0.4, 0, 0, 6.5);
                hoverGradient.addColorStop(0, `rgba(72, 217, 187, ${alpha.toFixed(3)})`);
                hoverGradient.addColorStop(0.5, `rgba(50, 186, 157, ${alpha.toFixed(3)})`);
                hoverGradient.addColorStop(1, `rgba(8, 16, 80, ${alpha.toFixed(3)})`);

                drawLaundrySymbol(
                    ctx,
                    kind,
                    drawX,
                    drawY,
                    scale,
                    rotation,
                    hoverGradient,
                    1.45 + energy * 0.7,
                );
            } else if (prevEnergy > 0) {
                patternState.activeCells.delete(key);
            }
        }
    }

    // Update & render fading cursor trail particles
    for (let i = patternState.particles.length - 1; i >= 0; i--) {
        const p = patternState.particles[i];
        p.x += p.vx;
        p.y += p.vy;
        p.vx *= 0.96;
        p.vy *= 0.96;
        p.rot += p.vrot;
        p.life -= 1;

        if (p.life <= 0) {
            patternState.particles.splice(i, 1);
            continue;
        }
        drawTrailParticle(ctx, p);
    }

    // Decay any offscreen active cells so the map stays clean
    if (!patternState.isHovered && patternState.activeCells.size > 0) {
        for (const [key, val] of patternState.activeCells.entries()) {
            const nextVal = val * 0.91;
            if (nextVal <= 0.005) {
                patternState.activeCells.delete(key);
            } else {
                patternState.activeCells.set(key, nextVal);
            }
        }
    }

    const dxMove = Math.abs(patternState.targetX - patternState.smoothX);
    const dyMove = Math.abs(patternState.targetY - patternState.smoothY);
    const hasActiveTrail = patternState.particles.length > 0 || patternState.activeCells.size > 0;
    const cursorSettled = !patternState.isHovered || (dxMove < 0.4 && dyMove < 0.4);

    if (hasActiveTrail || !cursorSettled) {
        scheduleBodyPatternDraw();
    } else if (!patternState.isHovered) {
        patternState.smoothX = -999;
        patternState.smoothY = -999;
        patternState.lastSpawnX = -999;
        patternState.lastSpawnY = -999;
    }
}

function scheduleBodyPatternDraw() {
    if (patternState.rafId !== null || typeof window === 'undefined') {
        return;
    }
    patternState.rafId = window.requestAnimationFrame(renderBodyPatternFrame);
}

function handleBodyBgMove(event: MouseEvent) {
    if (typeof window === 'undefined' || window.innerWidth < 1024 || window.matchMedia('(hover: none)').matches) {
        return;
    }
    const canvas = bodyPatternCanvasRef.value;
    if (canvas) {
        const canvasRect = canvas.getBoundingClientRect();
        const vx = event.clientX - canvasRect.left;
        const vy = event.clientY - canvasRect.top;
        if (patternState.lastSpawnX > -500) {
            const moveDx = vx - patternState.lastSpawnX;
            const moveDy = vy - patternState.lastSpawnY;
            if (Math.hypot(moveDx, moveDy) >= 8) {
                spawnTrailParticles(vx, vy, moveDx, moveDy);
                patternState.lastSpawnX = vx;
                patternState.lastSpawnY = vy;
            }
        } else {
            patternState.lastSpawnX = vx;
            patternState.lastSpawnY = vy;
        }
    }

    patternState.targetX = event.clientX;
    patternState.targetY = event.clientY;
    patternState.isHovered = true;
    scheduleBodyPatternDraw();
}

function resetBodyBgMove() {
    patternState.isHovered = false;
    patternState.lastSpawnX = -999;
    patternState.lastSpawnY = -999;
    scheduleBodyPatternDraw();
}
const ctaVideoRef = ref<HTMLVideoElement | null>(null);

// Navigasi, scroll, dan reveal
const menuOpen = ref(false);
const menuButtonRef = ref<HTMLButtonElement | null>(null);
const menuPanelRef = ref<HTMLElement | null>(null);
const isScrolled = ref(false);
const mapResetKey = ref(0);
const isFocusingMap = ref(false);

function focusOutletOnMap() {
    isFocusingMap.value = true;
    mapResetKey.value += 1;
    if (typeof window !== 'undefined') {
        window.setTimeout(() => {
            isFocusingMap.value = false;
        }, 850);
    }
}

watch(menuOpen, async (open) => {
    if (typeof document === 'undefined') {
        return;
    }

    document.body.style.overflow = open ? 'hidden' : '';

    if (open) {
        lenisInstance?.stop();
        await nextTick();
        menuPanelRef.value?.focus();
    } else {
        lenisInstance?.start();
    }
});

function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape' && menuOpen.value) {
        menuOpen.value = false;
        menuButtonRef.value?.focus();
    } else if (event.key === 'Escape' && aiChatOpen.value) {
        aiChatOpen.value = false;
    }
}

interface AiChatMessage {
    id: number;
    role: 'user' | 'model';
    text: string;
    receiptUrl?: string | null;
    whatsappPrefill?: string | null;
}

const aiChatOpen = ref(false);
const aiInput = ref('');
const aiSending = ref(false);
const aiMessagesRef = ref<HTMLElement | null>(null);
const aiInputRef = ref<HTMLInputElement | null>(null);
let aiMsgCounter = 1;

const aiMessages = ref<AiChatMessage[]>([
    {
        id: aiMsgCounter++,
        role: 'model',
        text: 'Halo! Saya Rubi, asisten virtual Andik Laundry. Mau tanya tarif, hitung perkiraan biaya cucian, aturan antar-jemput ≤3 km, atau cek status nota?',
    },
]);

const aiQuickPrompts = [
    'Estimasi 4 kg cuci setrika',
    'Syarat antar-jemput gratis',
    'Jam buka & metode bayar',
    'Tarif cuci karpet',
];

const aiQuickPromptsRef = ref<HTMLElement | null>(null);
const canScrollPromptsLeft = ref(false);
const canScrollPromptsRight = ref(false);
let promptMouseDown = false;
let promptDragStartX = 0;
let promptStartScrollLeft = 0;
let promptDragged = false;

function updatePromptScrollState() {
    const el = aiQuickPromptsRef.value;
    if (!el) {
        canScrollPromptsLeft.value = false;
        canScrollPromptsRight.value = false;
        return;
    }

    const maxScroll = Math.max(0, el.scrollWidth - el.clientWidth);
    canScrollPromptsLeft.value = el.scrollLeft > 2;
    canScrollPromptsRight.value = maxScroll > 2 && el.scrollLeft < maxScroll - 2;
}

function scrollQuickPromptsBy(offset: number) {
    aiQuickPromptsRef.value?.scrollBy({ left: offset, behavior: 'smooth' });
}

function handleQuickPromptWheel(event: WheelEvent) {
    const el = aiQuickPromptsRef.value;
    if (!el || el.scrollWidth <= el.clientWidth) {
        return;
    }

    const delta = Math.abs(event.deltaX) > Math.abs(event.deltaY) ? event.deltaX : event.deltaY;
    if (delta !== 0) {
        event.preventDefault();
        el.scrollLeft += delta;
        updatePromptScrollState();
    }
}

function onQuickPromptMouseDown(event: MouseEvent) {
    const el = aiQuickPromptsRef.value;
    if (!el || event.button !== 0) {
        return;
    }

    promptMouseDown = true;
    promptDragged = false;
    promptDragStartX = event.clientX;
    promptStartScrollLeft = el.scrollLeft;
}

function onQuickPromptMouseMove(event: MouseEvent) {
    const el = aiQuickPromptsRef.value;
    if (!promptMouseDown || !el) {
        return;
    }

    const dx = event.clientX - promptDragStartX;
    if (Math.abs(dx) > 4) {
        promptDragged = true;
    }

    if (promptDragged) {
        el.scrollLeft = promptStartScrollLeft - dx;
        updatePromptScrollState();
    }
}

function onQuickPromptMouseUp() {
    promptMouseDown = false;
}

function handleQuickPromptClick(prompt: string) {
    if (promptDragged) {
        promptDragged = false;
        return;
    }

    sendAiMessage(prompt);
}

function getCsrfToken(): string {
    if (typeof document === 'undefined') {
        return '';
    }

    const meta = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
    if (meta) {
        return meta;
    }

    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function buildCustomWhatsappUrl(prefill: string): string {
    const phone = storePhone.value.replace(/[^0-9]/g, '');

    return `https://wa.me/${phone}?text=${encodeURIComponent(prefill)}`;
}

async function scrollAiToBottom() {
    await nextTick();
    if (aiMessagesRef.value) {
        aiMessagesRef.value.scrollTop = aiMessagesRef.value.scrollHeight;
    }
}

async function openAiChat(prefill?: string) {
    aiChatOpen.value = true;
    await nextTick();
    updatePromptScrollState();
    aiInputRef.value?.focus();
    await scrollAiToBottom();

    if (prefill) {
        await sendAiMessage(prefill);
    }
}

async function sendAiMessage(customText?: string) {
    const text = (customText ?? aiInput.value).trim();
    if (!text || aiSending.value) {
        return;
    }

    if (!customText) {
        aiInput.value = '';
    }

    const historyPayload = aiMessages.value
        .slice(-8)
        .map((m) => ({ role: m.role, text: m.text }));

    aiMessages.value.push({
        id: aiMsgCounter++,
        role: 'user',
        text,
    });
    aiSending.value = true;
    await scrollAiToBottom();

    try {
        const csrfToken = getCsrfToken();
        const response = await fetch('/api/assistant/chat', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                ...(csrfToken ? { 'X-XSRF-TOKEN': csrfToken, 'X-CSRF-TOKEN': csrfToken } : {}),
            },
            body: JSON.stringify({
                message: text,
                history: historyPayload,
            }),
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const data = (await response.json()) as {
            reply?: string;
            receipt_url?: string | null;
            whatsapp_prefill?: string | null;
        };

        aiMessages.value.push({
            id: aiMsgCounter++,
            role: 'model',
            text: data.reply || 'Maaf, silakan coba tanyakan kembali atau hubungi kami via WhatsApp.',
            receiptUrl: data.receipt_url ?? null,
            whatsappPrefill: data.whatsapp_prefill ?? null,
        });
    } catch {
        aiMessages.value.push({
            id: aiMsgCounter++,
            role: 'model',
            text: 'Maaf, asisten sedang sibuk. Anda tetap bisa langsung chat WhatsApp kami untuk respon cepat.',
            whatsappPrefill: `Halo ${storeName.value}, saya ingin bertanya tentang:\n"${text}"`,
        });
    } finally {
        aiSending.value = false;
        await scrollAiToBottom();
    }
}

let scrollFrame: number | null = null;

function handleScroll() {
    if (typeof window === 'undefined' || scrollFrame !== null) {
        return;
    }

    scrollFrame = requestAnimationFrame(() => {
        scrollFrame = null;

        isScrolled.value = window.scrollY > 12;
    });
}

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll, { passive: true });
    window.addEventListener('scroll', scheduleBodyPatternDraw, { passive: true });
    window.addEventListener('resize', scheduleBodyPatternDraw, { passive: true });
    window.addEventListener('keydown', handleKeydown);

    nextTick(() => {
        initSmoothScrollAndAnimations();
        setupStatsObserver();
        scheduleBodyPatternDraw();
    });
});

onBeforeUnmount(() => {
    if (revealObserver) {
        revealObserver.disconnect();
        revealObserver = null;
    }
    if (statsObserver) {
        statsObserver.disconnect();
        statsObserver = null;
    }
    if (statsRafId !== null) {
        cancelAnimationFrame(statsRafId);
        statsRafId = null;
    }
    if (lenisInstance) {
        lenisInstance.destroy();
        lenisInstance = null;
    }
    if (tickerHandler) {
        gsap.ticker.remove(tickerHandler);
        tickerHandler = null;
    }
    ScrollTrigger.getAll().forEach((trigger) => trigger.kill());

    if (scrollFrame !== null) {
        cancelAnimationFrame(scrollFrame);
        scrollFrame = null;
    }

    if (patternState.rafId !== null) {
        cancelAnimationFrame(patternState.rafId);
        patternState.rafId = null;
    }

    window.removeEventListener('scroll', handleScroll);
    window.removeEventListener('scroll', scheduleBodyPatternDraw);
    window.removeEventListener('resize', scheduleBodyPatternDraw);
    window.removeEventListener('keydown', handleKeydown);

    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
    }
});
</script>

<template>
    <Head title="Andik Laundry | Laundry Kiloan & Karpet Modern di Hendrosari, Menganti, Gresik" />

    <div class="min-h-screen overflow-x-clip bg-bg font-sans text-navy-950 antialiased">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-pill focus:bg-accent-500 focus:px-4 focus:py-2 focus:font-bold focus:text-navy-950 focus:shadow-lg focus:outline-none"
            @click.prevent="smoothScrollTo('#main-content')"
        >
            Lewati ke konten utama
        </a>

        <!-- Floating Navbar (Desktop Pill / Mobile Left Hamburger) -->
        <header
            class="fixed left-3 top-3 z-40 transition-all duration-300 lg:inset-x-6 lg:top-4 lg:mx-auto lg:w-fit lg:max-w-5xl"
        >
            <!-- Mobile Simple Hamburger Button (Left) -->
            <button
                ref="menuButtonRef"
                type="button"
                class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/55 bg-white/45 text-navy-950 shadow-[0_6px_24px_rgba(8,16,80,0.12),inset_0_1px_0_rgba(255,255,255,0.65)] backdrop-blur-xl backdrop-saturate-150 transition-all hover:bg-white/65 active:scale-95 focus-visible:outline-none lg:hidden"
                :aria-expanded="menuOpen"
                aria-controls="mobile-menu"
                :aria-label="menuOpen ? 'Tutup menu' : 'Buka menu navigasi'"
                @click="menuOpen = !menuOpen"
            >
                <X v-if="menuOpen" class="h-5 w-5" aria-hidden="true" />
                <Menu v-else class="h-5 w-5" aria-hidden="true" />
            </button>

            <!-- Desktop Floating Pill Navbar -->
            <div
                class="hidden h-14 items-center justify-between gap-6 rounded-full border py-2 pl-5 pr-2.5 backdrop-blur-xl backdrop-saturate-150 transition-all duration-300 lg:flex xl:gap-8"
                :class="
                    isScrolled
                        ? 'border-white/65 bg-white/65 shadow-[0_12px_36px_rgba(8,16,80,0.14),inset_0_1px_0_rgba(255,255,255,0.75)]'
                        : 'border-white/55 bg-white/40 shadow-[0_8px_32px_rgba(8,16,80,0.12),inset_0_1px_0_rgba(255,255,255,0.65)]'
                "
            >
                <!-- Logo didalam navbar -->
                <Link
                    href="/"
                    class="flex shrink-0 items-center gap-2.5 rounded-full px-1.5 py-1 transition-all duration-200 ease-out hover:opacity-75 active:scale-[0.98] focus-visible:outline-none"
                    aria-label="Andik Laundry, kembali ke beranda"
                >
                    <img
                        src="/images/logo-a.webp"
                        alt="Logo"
                        class="h-8 w-auto object-contain"
                        width="36"
                        height="34"
                    />
                    <span class="font-heading text-sm font-extrabold tracking-tight text-navy-950">
                        {{ storeName }}
                    </span>
                </Link>

                <!-- Nav Links Desktop (single line, no wrapping) -->
                <nav class="group/nav flex items-center gap-0.5 lg:gap-1 xl:gap-1.5" aria-label="Navigasi utama">
                    <a
                        v-for="link in navLinks"
                        :key="link.href"
                        :href="link.href"
                        class="relative whitespace-nowrap rounded-full px-3.5 py-1.5 text-[13px] font-semibold text-navy-950/80 transition-all duration-200 ease-out group-hover/nav:text-navy-950/45 hover:bg-white/55 hover:text-navy-950! active:scale-[0.97] focus-visible:outline-none after:pointer-events-none after:absolute after:bottom-1 after:left-1/2 after:h-[2px] after:w-0 after:-translate-x-1/2 after:rounded-full after:bg-accent-600 after:transition-all after:duration-200 after:ease-out hover:after:w-5"
                        @click.prevent="smoothScrollTo(link.href)"
                    >
                        {{ link.label }}
                    </a>
                </nav>

                <!-- Action Button didalam navbar (CTA Pesan Sekarang) -->
                <div class="flex shrink-0 items-center gap-2">
                    <a
                        :href="whatsappUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-10 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-full bg-accent-500 px-4 text-sm font-bold text-navy-950 ring-1 ring-inset ring-white/35 shadow-xs transition-all duration-200 ease-out hover:bg-accent-600 hover:shadow-[0_6px_18px_rgba(50,186,157,0.32)] active:scale-[0.97] focus-visible:outline-none"
                        aria-label="Pesan antar jemput laundry via WhatsApp"
                        title="Pesan Sekarang via WhatsApp"
                    >
                        <WhatsAppIcon class="h-4 w-4" />
                        <span>Pesan Sekarang</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- Menu seluler (Side Drawer Kiri) -->
        <Teleport to="body">
            <!-- Backdrop -->
            <Transition
                enter-active-class="transition-opacity duration-300 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-opacity duration-200 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="menuOpen"
                    class="fixed inset-0 z-50 bg-navy-950/45 backdrop-blur-xs lg:hidden"
                    aria-hidden="true"
                    @click="menuOpen = false"
                ></div>
            </Transition>

            <!-- Drawer Panel dari Sisi Kiri -->
            <Transition
                enter-active-class="transition-transform duration-300 ease-out"
                enter-from-class="-translate-x-full"
                enter-to-class="translate-x-0"
                leave-active-class="transition-transform duration-200 ease-in"
                leave-from-class="translate-x-0"
                leave-to-class="-translate-x-full"
            >
                <div
                    v-if="menuOpen"
                    id="mobile-menu"
                    ref="menuPanelRef"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Menu navigasi samping"
                    tabindex="-1"
                    class="fixed inset-y-0 left-0 z-50 flex h-full w-[290px] sm:w-[320px] max-w-[85vw] flex-col justify-between overflow-y-auto overscroll-contain bg-white p-5 text-navy-950 shadow-2xl focus:outline-none lg:hidden"
                >
                    <!-- Header Drawer -->
                    <div>
                        <div class="flex items-center justify-between pb-4 border-b border-border/70">
                            <Link
                                href="/"
                                class="inline-flex min-h-[44px] items-center gap-2.5 rounded-lg focus-visible:outline-none"
                                aria-label="Andik Laundry, kembali ke beranda"
                                @click="menuOpen = false"
                            >
                                <img
                                    src="/images/logo-a.webp"
                                    alt=""
                                    class="h-8 w-auto shrink-0 object-contain"
                                    width="33"
                                    height="32"
                                    aria-hidden="true"
                                />
                                <span class="font-heading text-base font-extrabold tracking-tight text-navy-950">
                                    {{ storeName }}
                                </span>
                            </Link>
                            <button
                                type="button"
                                class="inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-full text-slate-500 hover:bg-slate-100 hover:text-navy-950 transition-colors focus-visible:outline-none active:scale-95"
                                aria-label="Tutup menu navigasi"
                                @click="menuOpen = false"
                            >
                                <X class="h-5 w-5" aria-hidden="true" />
                            </button>
                        </div>

                        <!-- Nav links list -->
                        <nav class="mt-4 flex flex-col gap-1" aria-label="Navigasi seluler samping">
                            <a
                                v-for="link in navLinks"
                                :key="link.href"
                                :href="link.href"
                                class="flex min-h-[46px] items-center justify-between rounded-xl px-3.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-accent-50 hover:text-navy-950 active:bg-accent-100"
                                @click.prevent="smoothScrollTo(link.href)"
                            >
                                <span>{{ link.label }}</span>
                                <ChevronRight class="h-4 w-4 text-slate-400 opacity-60" aria-hidden="true" />
                            </a>
                        </nav>
                    </div>

                    <!-- Footer Drawer -->
                    <div class="pt-4 border-t border-border/70 space-y-3">
                        <div class="rounded-xl bg-slate-50 p-3 border border-border/60 text-xs">
                            <div class="flex items-center gap-2 font-bold text-navy-950">
                                <Clock class="h-3.5 w-3.5 text-accent-600" aria-hidden="true" />
                                Buka Setiap Hari (07.00 - 20.00)
                            </div>
                            <p class="mt-0.5 text-[11px] text-slate-600">Hendrosari, Menganti, Gresik</p>
                        </div>

                        <a
                            :href="whatsappUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="flex min-h-[46px] items-center justify-center gap-2 rounded-full bg-accent-500 px-4 text-sm font-bold text-navy-950 shadow-xs transition-colors hover:bg-accent-600 active:scale-98"
                            @click="menuOpen = false"
                        >
                            <WhatsAppIcon class="h-4 w-4" />
                            Chat WhatsApp
                        </a>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <main id="main-content">
            <!-- Hero -->
            <section
                id="beranda"
                class="relative overflow-hidden bg-bg pb-10 pt-[clamp(190px,46vw,340px)] sm:pb-12 lg:flex lg:min-h-[min(100svh,760px)] lg:items-center lg:pt-28 lg:pb-20"
            >
                <!-- Background Video & Contrast Scrims -->
                <div
                    class="hero-video-shell pointer-events-none absolute inset-x-0 top-0 h-[clamp(240px,54vw,410px)] overflow-hidden lg:inset-0 lg:bottom-3 lg:h-auto"
                    aria-hidden="true"
                >
                    <video
                        ref="heroVideoRef"
                        class="hero-bg-video h-full w-full object-cover object-[64%_28%] sm:object-[64%_26%] lg:object-[72%_42%] xl:object-center will-change-transform"
                        autoplay
                        muted
                        loop
                        playsinline
                        preload="auto"
                        disablepictureinpicture
                        poster="/images/bg-hero-poster.webp"
                    >
                        <source src="/videos/bg-hero.mp4" type="video/mp4" />
                    </video>

                    <div class="hero-scrim-mobile absolute inset-0 lg:hidden"></div>
                    <div class="hero-scrim-desktop absolute inset-0 hidden lg:block"></div>
                </div>

                <!-- Seamless Bottom Cover Overlay -->
                <div
                    class="pointer-events-none absolute inset-x-0 bottom-0 z-[5] hidden h-24 bg-gradient-to-t from-bg via-bg/85 to-transparent lg:block"
                    aria-hidden="true"
                ></div>
                <div
                    class="pointer-events-none absolute inset-x-0 bottom-0 z-[5] hidden h-4 bg-bg lg:block"
                    aria-hidden="true"
                ></div>

                <div
                    class="relative z-10 mx-auto grid w-full max-w-7xl grid-cols-1 items-center gap-6 px-4 sm:px-6 lg:grid-cols-12 lg:gap-10 lg:px-8"
                >
                    <div class="min-w-0 lg:col-span-6">
                        <div
                            class="landing-enter"
                            style="--enter-delay: 80ms"
                        >
                            <p
                                class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-[0.14em] text-navy-950"
                            >
                                <MapPin class="h-3.5 w-3.5 shrink-0 text-accent-600" aria-hidden="true" />
                                <span>Hendrosari, Menganti, Gresik</span>
                            </p>

                            <div class="w-full lg:w-fit lg:max-w-full">
                                <h1
                                    class="mt-3.5 font-heading text-[clamp(1.85rem,7.2vw,3.35rem)] font-extrabold uppercase leading-[1.08] tracking-tight text-navy-950 [-webkit-text-stroke:0.03em_currentColor] [paint-order:stroke_fill] lg:mt-4 lg:text-[clamp(2.85rem,3.6vw,3.85rem)]"
                                >
                                    Datang Kotor<br />
                                    <span class="whitespace-nowrap text-accent-600">Pulang Kinclong</span>
                                </h1>

                                <p
                                    class="mt-3.5 w-full text-justify text-[clamp(0.875rem,2.1vw,1.0625rem)] leading-[1.68] text-navy-950/90 md:max-w-2xl md:text-left lg:mt-5 lg:w-0 lg:min-w-full lg:text-[16px]"
                                >
                                    Cucian kotor langsung beres tanpa repot. Dicuci terpisah antar pelanggan,
                                    timbangan transparan, nota digital WhatsApp, dan gratis antar-jemput hingga 3 km.
                                </p>
                            </div>

                            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:gap-3.5 lg:mt-7">
                                <a
                                    :href="whatsappUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-[46px] w-full items-center justify-center gap-2 rounded-pill bg-accent-500 px-6 text-sm font-bold text-navy-950 shadow-xs transition-colors hover:bg-accent-600 focus-visible:outline-none sm:w-auto"
                                >
                                    <WhatsAppIcon class="h-4 w-4" />
                                    Pesan antar jemput
                                </a>
                                <a
                                    href="#tarif"
                                    class="inline-flex min-h-[46px] w-full items-center justify-center rounded-pill border border-navy-900/15 bg-white px-6 text-sm font-bold text-navy-950 shadow-xs transition-colors hover:bg-slate-50 focus-visible:outline-none sm:w-auto"
                                    @click.prevent="smoothScrollTo('#tarif')"
                                >
                                    Lihat tarif & estimasi
                                </a>
                            </div>

                            <dl
                                class="mt-6 grid w-full max-w-md grid-cols-1 gap-x-3 gap-y-2.5 border-t border-navy-950/10 pt-5 text-[10.5px] font-semibold leading-snug text-navy-950 min-[350px]:grid-cols-2 min-[380px]:text-[11px] sm:gap-x-8 sm:gap-y-3 sm:text-xs lg:mt-7 lg:pt-6"
                            >
                                <div class="flex min-w-0 items-center gap-1.5">
                                    <Clock class="h-3.5 w-3.5 shrink-0 text-accent-600" aria-hidden="true" />
                                    <dd class="min-w-0">07.00–20.00 WIB</dd>
                                </div>
                                <div class="flex min-w-0 items-center gap-1.5">
                                    <Truck class="h-3.5 w-3.5 shrink-0 text-accent-600" aria-hidden="true" />
                                    <dd class="min-w-0">Antar Jemput Gratis ≤3 km</dd>
                                </div>
                                <div class="flex min-w-0 items-center gap-1.5">
                                    <ShieldCheck class="h-3.5 w-3.5 shrink-0 text-accent-600" aria-hidden="true" />
                                    <dd class="min-w-0">1 Mesin 1 Pelanggan</dd>
                                </div>
                                <div class="flex min-w-0 items-center gap-1.5">
                                    <ReceiptText class="h-3.5 w-3.5 shrink-0 text-accent-600" aria-hidden="true" />
                                    <dd class="min-w-0">Nota Digital WhatsApp</dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <div class="hidden min-w-0 lg:block lg:col-span-6 lg:min-h-[420px]" aria-hidden="true"></div>
                </div>
            </section>

            <div
                ref="bodyBgRef"
                class="relative bg-bg"
                @mousemove="handleBodyBgMove"
                @mouseleave="resetBodyBgMove"
            >
                <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
                    <canvas
                        ref="bodyPatternCanvasRef"
                        class="sticky top-0 block h-screen w-full"
                    ></canvas>
                </div>
            <!-- Cek nota -->
            <section id="lacak" class="relative z-10 scroll-mt-20 py-12 md:py-16">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div
                        class="relative overflow-hidden rounded-[24px] border border-navy-800 bg-gradient-to-br from-navy-950 via-navy-900 to-navy-800 p-5 text-white shadow-[0_16px_40px_rgba(8,16,80,0.16)] md:p-7"
                    >
                        <div
                            class="pointer-events-none -top-14 -right-14 absolute h-44 w-44 rounded-full bg-accent-500/20 blur-3xl"
                            aria-hidden="true"
                        ></div>
                        <div
                            class="pointer-events-none -bottom-14 -left-14 absolute h-40 w-40 rounded-full bg-primary-500/20 blur-3xl"
                            aria-hidden="true"
                        ></div>
                        <div class="relative z-10 grid grid-cols-1 items-center gap-5 md:grid-cols-12 md:gap-8">
                            <div class="md:col-span-5">
                                <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-accent-400">
                                    Lacak Pesanan
                                </p>
                                <h2 class="mt-1 font-heading text-xl font-bold text-white md:text-2xl">
                                    Sudah punya nota cucian?
                                </h2>
                                <p class="mt-1.5 text-left text-sm leading-relaxed text-slate-300">
                                    Masukkan nomor nota atau nomor HP Anda. Status pencucian terbuka
                                    secara transparan tanpa perlu login.
                                </p>
                            </div>

                            <div class="min-w-0 md:col-span-7">
                                <form
                                    class="flex flex-col gap-2 rounded-[20px] bg-white p-2 sm:flex-row sm:items-center sm:rounded-pill"
                                    @submit.prevent="submitOrderCheck"
                                >
                                    <div class="flex min-w-0 flex-1 items-center gap-3 px-3 py-1.5">
                                        <ReceiptText class="h-5 w-5 shrink-0 text-accent-600" aria-hidden="true" />
                                        <label for="order-query" class="sr-only">
                                            Nomor nota atau nomor HP
                                        </label>
                                        <input
                                            id="order-query"
                                            v-model="orderQuery"
                                            type="text"
                                            inputmode="text"
                                            autocomplete="off"
                                            placeholder="Nomor nota (AL-...) atau nomor HP"
                                            class="h-10 w-full min-w-0 bg-transparent text-[13px] font-semibold text-navy-950 placeholder-slate-400 focus:outline-none focus:ring-0 focus-visible:shadow-none sm:text-sm"
                                            @input="orderQueryError = ''"
                                        />
                                    </div>
                                    <button
                                        type="submit"
                                        :disabled="isCheckingOrder"
                                        class="inline-flex min-h-[46px] w-full items-center justify-center gap-2 rounded-pill bg-accent-500 px-6 text-sm font-bold text-navy-950 transition-colors hover:bg-accent-600 disabled:opacity-60 sm:w-auto"
                                    >
                                        {{ isCheckingOrder ? 'Memeriksa…' : 'Cek status' }}
                                    </button>
                                </form>

                                <p
                                    v-if="orderQueryError"
                                    class="mt-2 rounded-xl bg-danger/20 border border-danger/30 px-3 py-2 text-xs font-semibold text-white"
                                    role="alert"
                                >
                                    {{ orderQueryError }}
                                </p>
                                <p v-else class="mt-2 px-1 text-xs text-slate-300">
                                    Contoh format: AL-20261115-001 atau 08123456789
                                </p>
                            </div>
                        </div>
                    </div>

                </div>
            </section>

            <!-- Keunggulan Layanan -->
            <section id="kenapa" class="relative z-10 scroll-mt-20 py-12 md:py-16">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="landing-reveal mx-auto max-w-5xl text-center">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-accent-600">
                            Keunggulan Layanan
                        </p>
                        <h2
                            class="mt-1.5 text-balance font-heading text-2xl font-extrabold uppercase leading-tight tracking-tight text-navy-950 sm:text-3xl md:text-[2rem]"
                        >
                            Mengapa Memilih Andik Laundry?
                        </h2>
                        <p class="mx-auto mt-2.5 max-w-4xl text-sm leading-relaxed text-slate-700">
                            Sejak 2009 melayani keluarga di Hendrosari & Menganti dengan standar higienis yang konsisten untuk setiap cucian.
                        </p>
                    </div>

                    <div class="mt-6 grid grid-cols-2 gap-3 sm:mt-7 md:gap-4">
                        <div
                            v-for="(adv, index) in advantages"
                            :key="adv.title"
                            class="landing-reveal h-full"
                            :style="{ transitionDelay: `${index * 60}ms` }"
                        >
                            <article
                                class="group h-full rounded-[18px] border border-white bg-white/50 p-3.5 text-navy-950 ring-1 ring-navy-950/[0.06] shadow-[0_8px_28px_rgba(8,16,80,0.06),inset_0_1px_0_rgba(255,255,255,0.9)] backdrop-blur-[3px] transition-all duration-200 hover:-translate-y-0.5 hover:border-accent-500/80 hover:bg-white/80 hover:ring-accent-500/40 hover:shadow-[0_14px_34px_rgba(8,16,80,0.11)] active:-translate-y-0.5 active:border-accent-500/80 active:bg-white/80 active:ring-accent-500/40 sm:rounded-[20px] sm:p-5"
                            >
                                <div class="flex flex-col items-start gap-2.5 md:flex-row md:gap-4">
                                    <div
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-accent-100/70 text-accent-600 transition-colors group-hover:bg-accent-500 group-hover:text-navy-950 group-active:bg-accent-500 group-active:text-navy-950 md:h-10 md:w-10"
                                    >
                                        <component :is="adv.icon" class="h-4.5 w-4.5 md:h-5 md:w-5" aria-hidden="true" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="hidden text-xs font-semibold text-accent-600 md:block">
                                            {{ adv.prompt }}
                                        </p>
                                        <h3 class="font-heading text-[15px] font-bold leading-snug text-navy-950 md:mt-0.5 md:text-lg">
                                            {{ adv.title }}
                                        </h3>
                                        <p class="mt-1 text-left text-xs leading-snug text-slate-600 md:hidden">
                                            {{ adv.shortDesc }}
                                        </p>
                                        <p class="mt-1.5 hidden text-left text-sm leading-relaxed text-slate-600 md:block">
                                            {{ adv.desc }}
                                        </p>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Tarif & Layanan -->
            <section id="layanan" class="relative z-10 scroll-mt-20 py-12 md:py-16">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="landing-reveal mx-auto max-w-5xl text-center">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-accent-600">
                            Pilihan Layanan & Tarif
                        </p>
                        <h2
                            class="mt-1.5 text-balance font-heading text-2xl font-extrabold uppercase leading-tight tracking-tight text-navy-950 sm:text-3xl md:text-[2rem]"
                        >
                            Harganya jelas, <span class="text-accent-600">pelanggan puas</span>
                        </h2>
                        <p class="mx-auto mt-2 max-w-4xl text-sm leading-relaxed text-slate-700">
                            Minimal 2 kg untuk cucian kiloan. Reguler 2–3 hari kerja, atau kilat hari yang sama (+Rp 2.000/kg).
                        </p>
                    </div>

                    <div id="tarif" class="mt-5 grid scroll-mt-[92px] grid-cols-2 gap-3 md:grid-cols-12 md:gap-4">
                        <!-- Featured Card: Cuci Setrika -->
                        <div class="landing-reveal min-w-0 md:col-span-5">
                            <article
                                class="group flex h-full flex-col justify-between rounded-[18px] border border-accent-500/40 bg-white/55 p-3.5 text-navy-950 ring-1 ring-accent-500/20 shadow-[0_8px_28px_rgba(8,16,80,0.07),inset_0_1px_0_rgba(255,255,255,0.9)] backdrop-blur-[3px] transition-all duration-200 hover:-translate-y-0.5 hover:border-accent-500/80 hover:bg-white/85 hover:ring-accent-500/40 hover:shadow-[0_14px_34px_rgba(8,16,80,0.12)] active:-translate-y-0.5 active:border-accent-500/80 active:bg-white/85 active:ring-accent-500/40 md:justify-start md:rounded-[22px] md:p-5"
                            >
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-accent-100/80 text-accent-600 transition-colors group-hover:bg-accent-500 group-hover:text-navy-950 group-active:bg-accent-500 group-active:text-navy-950 md:h-10 md:w-10">
                                            <component :is="featuredService.icon" class="h-4.5 w-4.5 md:h-5 md:w-5" aria-hidden="true" />
                                        </div>
                                        <span
                                            class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-warning/15 text-warning md:h-7 md:w-7"
                                            title="Paling Diminati"
                                            aria-label="Paling Diminati"
                                        >
                                            <Flame class="h-3.5 w-3.5 fill-current md:h-4 md:w-4" aria-hidden="true" />
                                        </span>
                                    </div>

                                    <h3
                                        class="mt-2.5 font-heading text-base font-extrabold leading-tight text-navy-950 md:mt-3 md:text-2xl"
                                    >
                                        {{ featuredService.name }}
                                    </h3>
                                </div>

                                <div class="mt-2.5 md:mt-1.5">
                                    <div class="flex items-baseline gap-1">
                                        <span class="font-heading text-lg font-extrabold text-navy-950 md:text-2xl">
                                            {{ featuredService.price }}
                                        </span>
                                        <span class="text-xs font-semibold text-slate-600 md:text-sm">
                                            / {{ featuredService.unit }}
                                        </span>
                                    </div>

                                    <p class="mt-1 text-[11px] font-semibold text-slate-600 md:text-xs">
                                        {{ featuredService.minWeight }}
                                    </p>
                                </div>

                                <p
                                    class="mt-2.5 hidden text-left text-sm leading-snug text-slate-700 md:block"
                                >
                                    {{ featuredService.desc }}
                                </p>

                                <ul
                                    class="mt-3 hidden space-y-1.5 text-sm text-slate-700 md:block"
                                >
                                    <li
                                        v-for="feature in featuredService.features"
                                        :key="feature"
                                        class="flex items-start gap-2"
                                    >
                                        <Check
                                            class="mt-0.5 h-4 w-4 shrink-0 text-success"
                                            aria-hidden="true"
                                        />
                                        <span>{{ feature }}</span>
                                    </li>
                                </ul>
                            </article>
                        </div>

                        <!-- Other Services -->
                        <div class="contents min-w-0 md:block md:col-span-7">
                            <div class="contents h-full gap-2.5 md:grid md:grid-rows-3">
                                <div
                                    v-for="(service, index) in otherServices"
                                    :key="service.id"
                                    class="landing-reveal h-full min-w-0"
                                    :style="{ transitionDelay: `${index * 70}ms` }"
                                >
                                    <article
                                        class="group flex h-full flex-col justify-between rounded-[18px] border border-white bg-white/50 p-3.5 text-navy-950 ring-1 ring-navy-950/[0.06] shadow-[0_8px_28px_rgba(8,16,80,0.06),inset_0_1px_0_rgba(255,255,255,0.9)] backdrop-blur-[3px] transition-all duration-200 hover:-translate-y-0.5 hover:border-accent-500/80 hover:bg-white/80 hover:ring-accent-500/40 hover:shadow-[0_14px_34px_rgba(8,16,80,0.11)] active:-translate-y-0.5 active:border-accent-500/80 active:bg-white/80 active:ring-accent-500/40 md:px-4 md:py-3.5"
                                    >
                                        <div class="flex flex-col justify-between gap-2.5 md:flex-row md:items-center md:gap-4">
                                            <div class="flex min-w-0 flex-col gap-2.5 md:flex-row md:items-center md:gap-3">
                                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-accent-100/80 text-accent-600 transition-colors group-hover:bg-accent-500 group-hover:text-navy-950 group-active:bg-accent-500 group-active:text-navy-950">
                                                    <component :is="service.icon" class="h-4.5 w-4.5" aria-hidden="true" />
                                                </div>
                                                <div class="min-w-0">
                                                    <h3
                                                        class="font-heading text-base font-bold leading-tight md:text-lg"
                                                    >
                                                        {{ service.name }}
                                                    </h3>
                                                    <p
                                                        class="mt-0.5 hidden text-xs font-semibold text-slate-600 md:block"
                                                    >
                                                        {{ service.minWeight }}
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="shrink-0 leading-tight md:text-right">
                                                <div class="flex items-baseline gap-1 md:justify-end">
                                                    <span class="font-heading text-lg font-extrabold md:text-lg">
                                                        {{ service.price }}
                                                    </span>
                                                    <span
                                                        class="text-xs font-semibold text-slate-600"
                                                    >
                                                        / {{ service.unit }}
                                                    </span>
                                                </div>
                                                <p
                                                    class="mt-1 text-[11px] font-semibold text-slate-600 md:hidden"
                                                >
                                                    {{ service.minWeight }}
                                                </p>
                                            </div>
                                        </div>

                                        <p
                                            class="mt-2 hidden text-[13px] leading-snug text-slate-600 md:block"
                                        >
                                            {{ service.desc }}
                                        </p>
                                    </article>
                                </div>
                            </div>
                        </div>
                    </div>


                    <!-- Kalkulator Estimasi Biaya Laundry -->
                    <div id="estimasi" class="mt-12 scroll-mt-24 md:mt-16">
                        <div class="landing-reveal rounded-[24px] border border-white bg-white/50 p-4 text-navy-950 ring-1 ring-navy-950/[0.06] shadow-[0_8px_28px_rgba(8,16,80,0.06),inset_0_1px_0_rgba(255,255,255,0.9)] backdrop-blur-[3px] sm:p-6 md:p-7">
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-12 md:items-center md:gap-6">
                            <div class="md:col-span-5">
                                <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-accent-600">
                                    Kalkulator Biaya
                                </p>
                                <h2 class="mt-1.5 font-heading text-xl font-extrabold text-navy-950 sm:text-2xl md:text-[1.75rem]">
                                    Hitung Perkiraan Cucian Anda
                                </h2>
                                <p class="mt-2 text-left text-sm leading-relaxed text-slate-600">
                                    Pilih jenis layanan dan masukkan perkiraan berat pakaian. Berat pasti ditimbang terbuka saat kurir menjemput atau di kasir outlet.
                                </p>
                            </div>

                            <div class="md:col-span-7 rounded-2xl border border-border/70 bg-white/70 p-4 backdrop-blur-xs sm:p-5">
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="estimator-service" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                                            Pilih Layanan
                                        </label>
                                        <select
                                            id="estimator-service"
                                            name="estimator_service"
                                            v-model="estimatorServiceId"
                                            class="h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm font-semibold text-navy-950 focus:border-accent-500 focus:outline-none"
                                        >
                                            <option value="cuci-setrika">Cuci Setrika (Rp 8.000/kg)</option>
                                            <option value="cuci-kering">Cuci Kering Lipat (Rp 6.000/kg)</option>
                                            <option value="cuci-basah">Cuci Basah (Rp 5.000/kg)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="estimator-weight-range" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                                            Perkiraan Berat: <span class="font-extrabold text-accent-600">{{ estimatorWeight }} kg</span>
                                        </label>
                                        <div class="flex items-center gap-2">
                                            <input
                                                id="estimator-weight-range"
                                                name="estimator_weight_range"
                                                aria-label="Geser untuk memilih perkiraan berat cucian dalam kilogram"
                                                v-model.number="estimatorWeight"
                                                type="range"
                                                min="2"
                                                max="20"
                                                step="1"
                                                class="w-full cursor-pointer accent-accent-500"
                                            />
                                            <input
                                                id="estimator-weight-number"
                                                name="estimator_weight_number"
                                                aria-label="Ketik angka perkiraan berat cucian dalam kilogram"
                                                v-model.number="estimatorWeight"
                                                type="number"
                                                min="2"
                                                max="50"
                                                class="h-11 w-16 rounded-xl border border-slate-300 bg-white px-0 text-center text-sm font-bold text-navy-950 tabular-nums [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none focus:border-accent-500 focus:outline-none focus:ring-0 focus-visible:shadow-none"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-4 flex flex-col gap-4 border-t border-slate-200/80 pt-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <div class="text-xs font-medium text-slate-600">Estimasi Biaya Cucian:</div>
                                        <div class="font-heading text-2xl font-extrabold tabular-nums text-navy-950 sm:text-3xl">
                                            {{ estimatorTotalLabel }}
                                        </div>
                                        <div class="text-xs font-medium tabular-nums text-slate-600">
                                            {{ estimatorWeight }} kg × Rp {{ estimatorPricePerKg.toLocaleString('id-ID') }}/kg
                                        </div>
                                    </div>

                                    <a
                                        :href="getEstimatorWhatsappUrl()"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-accent-500 px-6 text-sm font-bold text-navy-950 shadow-xs transition-colors hover:bg-accent-600 focus-visible:outline-none sm:w-auto"
                                    >
                                        <WhatsAppIcon class="h-4 w-4" />
                                        Pesan Sesuai Estimasi
                                    </a>
                                </div>
                            </div>
                        </div>
                        </div>
                    </div>

                    <!-- Metode Pembayaran -->
                    <div id="pembayaran" class="mt-12 scroll-mt-24 md:mt-16">
                        <div class="landing-reveal mx-auto max-w-5xl text-center">
                            <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-accent-600">
                                Metode Pembayaran
                            </p>
                            <h3
                                class="mt-1.5 text-balance font-heading text-2xl font-extrabold uppercase leading-tight tracking-tight text-navy-950 sm:text-3xl md:text-[2rem]"
                            >
                                Bayar Praktis, Cashless & Tunai
                            </h3>
                            <p class="mx-auto mt-2.5 max-w-4xl text-sm leading-relaxed text-slate-700">
                                Pilih pembayaran nontunai via QRIS tanpa biaya tambahan atau bayar tunai saat cucian diantar.
                            </p>
                        </div>

                        <div class="mx-auto mt-7 grid max-w-5xl grid-cols-2 gap-4 sm:mt-9 sm:gap-8 md:gap-12">
                            <div
                                v-for="(pay, idx) in paymentMethods"
                                :key="pay.title"
                                class="landing-reveal"
                                :style="{ transitionDelay: `${idx * 70}ms` }"
                            >
                                <div
                                    class="group flex flex-col items-center gap-3 text-center sm:gap-5 md:flex-row md:items-center md:gap-6 md:text-left"
                                >
                                    <!-- Animated Illustration (Scaled for 2-col mobile, full size on desktop) -->
                                    <div
                                        v-if="idx === 0"
                                        class="relative flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden p-1.5 transition-transform duration-200 group-hover:scale-105 group-active:scale-105 sm:h-28 sm:w-28 sm:p-2 md:h-36 md:w-36"
                                        aria-hidden="true"
                                    >
                                        <svg viewBox="0 0 36 36" class="h-full w-full text-navy-950" fill="none">
                                            <rect x="3" y="3" width="11" height="11" rx="2" stroke="currentColor" stroke-width="2" />
                                            <rect x="6.5" y="6.5" width="4" height="4" rx="0.8" fill="currentColor" />
                                            <rect x="22" y="3" width="11" height="11" rx="2" stroke="currentColor" stroke-width="2" />
                                            <rect x="25.5" y="6.5" width="4" height="4" rx="0.8" fill="currentColor" />
                                            <rect x="3" y="22" width="11" height="11" rx="2" stroke="currentColor" stroke-width="2" />
                                            <rect x="6.5" y="25.5" width="4" height="4" rx="0.8" fill="currentColor" />
                                            <rect x="17" y="17" width="4" height="4" rx="0.8" fill="#2BA68C" />
                                            <rect x="23" y="17" width="4" height="4" rx="0.8" fill="currentColor" />
                                            <rect x="29" y="17" width="4" height="4" rx="0.8" fill="currentColor" />
                                            <rect x="17" y="23" width="4" height="4" rx="0.8" fill="currentColor" />
                                            <rect x="24" y="24" width="9" height="4" rx="1" fill="#2BA68C" />
                                            <rect x="17" y="29" width="6" height="4" rx="1" fill="currentColor" />
                                            <rect x="27" y="29" width="6" height="4" rx="1" fill="currentColor" />
                                        </svg>
                                        <div class="qris-scan-line pointer-events-none absolute inset-x-1.5 h-0.5 rounded-full bg-accent-500 shadow-[0_0_10px_#39C5A8] sm:inset-x-2"></div>
                                    </div>

                                    <div
                                        v-else
                                        class="relative flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden p-1 transition-transform duration-200 group-hover:scale-105 group-active:scale-105 sm:h-28 sm:w-28 md:h-36 md:w-36"
                                        aria-hidden="true"
                                    >
                                        <svg viewBox="0 0 40 40" class="h-full w-full" fill="none">
                                            <rect x="3" y="12" width="30" height="20" rx="4" fill="#FFFFFF" stroke="#081050" stroke-width="2" />
                                            <rect x="7.5" y="16.5" width="21" height="11" rx="2" fill="#C9F0E6" />
                                            <circle cx="18" cy="22" r="3.2" fill="#2BA68C" />
                                            <g class="cash-float-coin">
                                                <circle cx="31" cy="11" r="6.5" fill="#39C5A8" stroke="#081050" stroke-width="1.8" />
                                                <path d="M28.6 11.2l1.7 1.7 3.3-3.4" stroke="#081050" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                            </g>
                                        </svg>
                                    </div>

                                    <!-- Text Content -->
                                    <div class="min-w-0 flex-1">
                                        <span class="inline-block rounded-full bg-accent-100/80 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.12em] text-accent-600 sm:tracking-[0.14em]">
                                            {{ idx === 0 ? 'Non-Tunai • 0% Admin' : 'Tunai • Outlet / Kurir' }}
                                        </span>

                                        <h4 class="mt-2 font-heading text-base font-extrabold text-navy-950 sm:mt-2.5 sm:text-xl">
                                            <span class="sm:hidden">{{ idx === 0 ? 'QRIS & E-Wallet' : 'Bayar Tunai' }}</span>
                                            <span class="hidden sm:inline">{{ pay.title }}</span>
                                        </h4>
                                        <p class="mt-2 hidden text-center text-sm leading-relaxed text-slate-600 sm:block md:text-left">
                                            {{ pay.desc }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </section>

            <!-- Database Statistics / Operational Banner -->
            <section v-if="hasStats" class="py-12 md:py-16">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="landing-reveal mx-auto max-w-5xl text-center">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-accent-600">
                            Rekam Jejak Outlet
                        </p>
                        <h2
                            class="mt-1.5 text-balance font-heading text-2xl font-extrabold uppercase leading-tight tracking-tight text-navy-950 sm:text-3xl md:text-[2rem]"
                        >
                            Dipercaya Masyarakat Sejak 2009
                        </h2>
                        <p class="mx-auto mt-2.5 max-w-4xl text-sm leading-relaxed text-slate-700">
                            Data transaksi dan berat cucian tercatat langsung di sistem kasir kami.
                        </p>
                    </div>

                    <div
                        ref="statsSection"
                        class="mt-7 grid grid-cols-3 gap-2.5 sm:mt-8 sm:gap-4 md:gap-5"
                    >
                        <div class="landing-reveal-scale h-full">
                            <article
                                class="group flex h-full flex-col justify-between rounded-2xl border border-white bg-white/50 p-3 text-navy-950 ring-1 ring-navy-950/[0.06] shadow-[0_8px_28px_rgba(8,16,80,0.06),inset_0_1px_0_rgba(255,255,255,0.9)] backdrop-blur-[3px] transition-all duration-200 hover:-translate-y-0.5 hover:border-accent-500/80 hover:bg-white/80 hover:ring-accent-500/40 hover:shadow-[0_14px_34px_rgba(8,16,80,0.11)] active:-translate-y-0.5 active:border-accent-500/80 active:bg-white/80 active:ring-accent-500/40 sm:rounded-[22px] sm:p-5 md:p-6"
                            >
                                <div class="flex flex-col-reverse items-start gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                                    <span class="text-[10px] font-bold uppercase leading-tight tracking-[0.06em] text-slate-600 sm:text-xs sm:tracking-[0.12em]">
                                        Pelanggan Terdaftar
                                    </span>
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-accent-100/80 text-accent-600 transition-colors group-hover:bg-accent-500 group-hover:text-navy-950 group-active:bg-accent-500 group-active:text-navy-950 sm:h-10 sm:w-10 sm:rounded-xl">
                                        <Users class="h-4 w-4 sm:h-5 sm:w-5" aria-hidden="true" />
                                    </div>
                                </div>
                                <div
                                    class="mt-3 flex items-baseline gap-0.5 font-heading text-2xl font-extrabold tabular-nums text-navy-950 transition-all duration-500 sm:mt-5 sm:gap-1 sm:text-4xl md:text-[2.75rem]"
                                    :class="[statsPopped ? 'translate-y-0 opacity-100' : 'translate-y-2 opacity-0', statsFinished ? 'stat-pop' : '']"
                                >
                                    <span>{{ customersLabel }}</span>
                                    <span class="text-base text-accent-600 sm:text-2xl">+</span>
                                </div>
                            </article>
                        </div>

                        <div class="landing-reveal-scale h-full" style="transition-delay: 110ms">
                            <article
                                class="group flex h-full flex-col justify-between rounded-2xl border border-white bg-white/50 p-3 text-navy-950 ring-1 ring-navy-950/[0.06] shadow-[0_8px_28px_rgba(8,16,80,0.06),inset_0_1px_0_rgba(255,255,255,0.9)] backdrop-blur-[3px] transition-all duration-200 hover:-translate-y-0.5 hover:border-accent-500/80 hover:bg-white/80 hover:ring-accent-500/40 hover:shadow-[0_14px_34px_rgba(8,16,80,0.11)] active:-translate-y-0.5 active:border-accent-500/80 active:bg-white/80 active:ring-accent-500/40 sm:rounded-[22px] sm:p-5 md:p-6"
                            >
                                <div class="flex flex-col-reverse items-start gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                                    <span class="text-[10px] font-bold uppercase leading-tight tracking-[0.06em] text-slate-600 sm:text-xs sm:tracking-[0.12em]">
                                        Nota Diselesaikan
                                    </span>
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-accent-100/80 text-accent-600 transition-colors group-hover:bg-accent-500 group-hover:text-navy-950 group-active:bg-accent-500 group-active:text-navy-950 sm:h-10 sm:w-10 sm:rounded-xl">
                                        <ReceiptText class="h-4 w-4 sm:h-5 sm:w-5" aria-hidden="true" />
                                    </div>
                                </div>
                                <div
                                    class="mt-3 flex items-baseline gap-0.5 font-heading text-2xl font-extrabold tabular-nums text-navy-950 transition-all duration-500 sm:mt-5 sm:gap-1 sm:text-4xl md:text-[2.75rem]"
                                    :class="[statsPopped ? 'translate-y-0 opacity-100' : 'translate-y-2 opacity-0', statsFinished ? 'stat-pop' : '']"
                                >
                                    <span>{{ ordersLabel }}</span>
                                    <span class="text-base text-accent-600 sm:text-2xl">+</span>
                                </div>
                            </article>
                        </div>

                        <div class="landing-reveal-scale h-full" style="transition-delay: 220ms">
                            <article
                                class="group flex h-full flex-col justify-between rounded-2xl border border-white bg-white/50 p-3 text-navy-950 ring-1 ring-navy-950/[0.06] shadow-[0_8px_28px_rgba(8,16,80,0.06),inset_0_1px_0_rgba(255,255,255,0.9)] backdrop-blur-[3px] transition-all duration-200 hover:-translate-y-0.5 hover:border-accent-500/80 hover:bg-white/80 hover:ring-accent-500/40 hover:shadow-[0_14px_34px_rgba(8,16,80,0.11)] active:-translate-y-0.5 active:border-accent-500/80 active:bg-white/80 active:ring-accent-500/40 sm:rounded-[22px] sm:p-5 md:p-6"
                            >
                                <div class="flex flex-col-reverse items-start gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                                    <span class="text-[10px] font-bold uppercase leading-tight tracking-[0.06em] text-slate-600 sm:text-xs sm:tracking-[0.12em]">
                                        Cucian Diproses
                                    </span>
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-accent-100/80 text-accent-600 transition-colors group-hover:bg-accent-500 group-hover:text-navy-950 group-active:bg-accent-500 group-active:text-navy-950 sm:h-10 sm:w-10 sm:rounded-xl">
                                        <Scale class="h-4 w-4 sm:h-5 sm:w-5" aria-hidden="true" />
                                    </div>
                                </div>
                                <div
                                    class="mt-3 flex items-baseline gap-1 font-heading text-2xl font-extrabold tabular-nums text-navy-950 transition-all duration-500 sm:mt-5 sm:gap-1.5 sm:text-4xl md:text-[2.75rem]"
                                    :class="[statsPopped ? 'translate-y-0 opacity-100' : 'translate-y-2 opacity-0', statsFinished ? 'stat-pop' : '']"
                                >
                                    <span>{{ laundryKgLabel }}</span>
                                    <span class="text-xs font-bold text-accent-600 sm:text-xl">kg</span>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Alur Pengerjaan -->
            <section id="proses" class="relative z-10 scroll-mt-20 py-12 md:py-16">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="landing-reveal mx-auto max-w-5xl text-center">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-accent-600">
                            Alur Pengerjaan
                        </p>
                        <h2
                            class="mt-1.5 text-balance font-heading text-2xl font-extrabold uppercase leading-tight tracking-tight text-navy-950 sm:text-3xl md:text-[2rem]"
                        >
                            5 Langkah Mudah Cucian Beres
                        </h2>
                        <p class="mx-auto mt-2.5 max-w-4xl text-sm leading-relaxed text-slate-700">
                            Setiap tahap memiliki status yang dapat Anda pantau langsung melalui nota digital WhatsApp.
                        </p>
                    </div>

                    <div class="relative mt-8">
                        <!-- Connector Line (Desktop) -->
                        <div
                            class="pointer-events-none absolute top-5 right-[10%] left-[10%] hidden h-0.5 bg-gradient-to-r from-accent-500/30 via-primary-500/40 to-accent-500/70 md:block"
                            aria-hidden="true"
                        ></div>

                        <div
                            class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-5 md:gap-3.5"
                        >
                            <div
                                v-for="(step, index) in processSteps"
                                :key="step.label"
                                class="landing-reveal h-full"
                                :style="{ transitionDelay: `${index * 60}ms` }"
                            >
                                <div class="group relative flex h-full flex-row items-center gap-3.5 sm:flex-col sm:items-start sm:gap-0 md:items-center md:text-center">
                                    <!-- Connector Line (Mobile Vertical) -->
                                    <div
                                        class="pointer-events-none absolute left-[19px] z-0 w-0.5 bg-slate-200 sm:hidden"
                                        :class="[
                                            index === 0 ? 'top-1/2 -bottom-4' : '',
                                            index > 0 && index < processSteps.length - 1 ? 'top-0 -bottom-4' : '',
                                            index === processSteps.length - 1 ? 'top-0 bottom-1/2' : '',
                                        ]"
                                        aria-hidden="true"
                                    ></div>

                                    <div
                                        class="relative z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full border-4 border-bg bg-navy-950 font-mono text-xs font-extrabold text-white shadow-sm transition-colors duration-200 group-hover:bg-accent-500 group-hover:text-navy-950 group-active:bg-accent-500 group-active:text-navy-950"
                                    >
                                        0{{ step.step }}
                                    </div>

                                    <div
                                        class="flex h-full w-full flex-col rounded-[18px] border border-white bg-white/50 p-4 ring-1 ring-navy-950/[0.06] shadow-[0_8px_28px_rgba(8,16,80,0.05),inset_0_1px_0_rgba(255,255,255,0.9)] backdrop-blur-[3px] transition-all duration-200 group-hover:-translate-y-0.5 group-hover:border-accent-500/80 group-hover:bg-white/80 group-hover:shadow-[0_12px_28px_rgba(8,16,80,0.10)] group-active:-translate-y-0.5 group-active:border-accent-500/80 group-active:bg-white/80 group-active:shadow-[0_12px_28px_rgba(8,16,80,0.10)] sm:mt-3"
                                    >
                                        <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-accent-600">
                                            Tahap 0{{ step.step }}
                                        </span>
                                        <h3 class="mt-1 font-heading text-base font-bold text-navy-950">
                                            {{ step.label }}
                                        </h3>
                                        <p class="mt-1.5 text-[13px] leading-relaxed text-slate-600">
                                            {{ step.desc }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </section>

            <!-- FAQ & Layanan Antar-Jemput -->
            <section id="faq" class="scroll-mt-20 py-12 md:py-16">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="landing-reveal mx-auto max-w-5xl text-center">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-accent-600">
                            Tanya Jawab
                        </p>
                        <h2
                            class="mt-1.5 text-balance font-heading text-2xl font-extrabold uppercase leading-tight tracking-tight text-navy-950 sm:text-3xl md:text-[2rem]"
                        >
                            Pertanyaan Umum
                        </h2>
                        <p class="mx-auto mt-2.5 max-w-4xl text-sm leading-relaxed text-slate-700">
                            Jawaban ringkas seputar pengerjaan, timbangan transparan, dan jadwal antar jemput.
                        </p>
                    </div>

                    <div class="mx-auto mt-7 max-w-5xl">
                        <div class="border-y border-slate-200/80">
                            <div
                                v-for="(faq, index) in faqs"
                                :key="faq.q"
                                class="landing-reveal border-b border-slate-200/80 last:border-b-0"
                                :style="{ transitionDelay: `${index * 40}ms` }"
                            >
                                <h3>
                                    <button
                                        :id="`faq-question-${index}`"
                                        type="button"
                                        class="flex min-h-[44px] w-full items-center justify-between gap-4 py-3 text-left font-heading text-sm font-bold text-navy-950 transition-colors hover:text-accent-600 focus-visible:outline-none sm:text-base"
                                        :aria-expanded="activeFaqIndex === index"
                                        :aria-controls="`faq-answer-${index}`"
                                        @click="toggleFaq(index)"
                                    >
                                        <span>{{ faq.q }}</span>
                                        <ChevronDown
                                            class="h-4 w-4 shrink-0 text-accent-600 transition-transform duration-300"
                                            :class="{ 'rotate-180': activeFaqIndex === index }"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </h3>
                                <div
                                    v-show="activeFaqIndex === index"
                                    :id="`faq-answer-${index}`"
                                    role="region"
                                    :aria-labelledby="`faq-question-${index}`"
                                    class="pb-3.5 pr-2 text-left text-sm leading-relaxed text-slate-700 sm:pr-10"
                                >
                                    {{ faq.a }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Layanan Antar-Jemput Gratis (Mobile: Sleek Dark Navy Card) -->
                    <div
                        class="landing-reveal relative mt-10 overflow-hidden rounded-[22px] border border-navy-800 bg-gradient-to-br from-navy-950 via-navy-900 to-navy-800 p-5 text-white shadow-[0_16px_40px_rgba(8,16,80,0.16)] md:hidden"
                    >
                        <div
                            class="pointer-events-none -top-14 -right-14 absolute h-44 w-44 rounded-full bg-accent-500/20 blur-3xl"
                            aria-hidden="true"
                        ></div>
                        <div
                            class="pointer-events-none -bottom-14 -left-14 absolute h-40 w-40 rounded-full bg-primary-500/20 blur-3xl"
                            aria-hidden="true"
                        ></div>

                        <div class="relative z-10 flex flex-col items-start text-left">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border border-accent-500/30 bg-accent-500/15 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-accent-300"
                            >
                                <Truck class="h-3.5 w-3.5 shrink-0 text-accent-400" aria-hidden="true" />
                                Layanan Antar-Jemput Gratis
                            </span>

                            <h2
                                class="mt-3 font-heading text-2xl font-extrabold uppercase leading-[1.1] tracking-tight text-white"
                            >
                                Cucian Menumpuk?<br />
                                <span class="text-accent-400">Biar Kami yang Bereskan</span>
                            </h2>

                            <p class="mt-2 text-[13px] leading-relaxed text-slate-300">
                                Chat WhatsApp, kurir kami siap jemput &amp; antar cucian bersih rapi ke rumah Anda (gratis ≤3 km).
                            </p>

                            <div class="mt-5 grid w-full grid-cols-2 gap-2.5">
                                <a
                                    :href="whatsappUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-[42px] items-center justify-center gap-1.5 whitespace-nowrap rounded-pill bg-accent-500 px-3 text-xs font-bold text-navy-950 shadow-xs transition-all duration-200 active:scale-95 focus-visible:outline-none"
                                >
                                    <WhatsAppIcon class="h-3.5 w-3.5 shrink-0" />
                                    <span>Pesan WhatsApp</span>
                                </a>
                                <a
                                    :href="phoneUrl"
                                    class="inline-flex min-h-[42px] items-center justify-center gap-1.5 whitespace-nowrap rounded-pill border border-white/20 bg-white/10 px-3 text-xs font-bold text-white backdrop-blur-xs transition-all duration-200 active:scale-95 focus-visible:outline-none"
                                >
                                    <Phone class="h-3.5 w-3.5 shrink-0 text-accent-400" aria-hidden="true" />
                                    <span>{{ storePhoneLabel }}</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Layanan Antar-Jemput Gratis (Desktop: Unchanged Basket Illustration + Right Copy) -->
                    <div
                        class="landing-reveal mt-16 hidden items-center md:grid md:grid-cols-12 md:gap-12"
                    >
                        <!-- Left: Floating Laundry Basket Animation with Spaced Ground Shadow -->
                        <div class="flex justify-center md:col-span-4 lg:col-span-5">
                            <div class="relative w-full max-w-[116px] pb-3 sm:max-w-[160px] sm:pb-5 md:max-w-[260px] md:pb-6 lg:max-w-[305px] lg:pb-7">
                                <!-- Ground shadow spaced below the floating basket -->
                                <div
                                    class="pointer-events-none absolute bottom-0 left-1/2 h-3.5 w-[66%] -translate-x-1/2 rounded-full bg-[radial-gradient(ellipse_at_center,rgba(8,16,80,0.24)_0%,rgba(8,16,80,0.09)_52%,transparent_78%)] sm:h-6 md:h-7"
                                    aria-hidden="true"
                                ></div>
                                <video
                                    ref="ctaVideoRef"
                                    class="relative z-10 aspect-square h-auto w-full mix-blend-multiply [filter:brightness(1.04)_contrast(1.08)] [mask-image:radial-gradient(closest-side,#000_82%,transparent_100%)]"
                                    autoplay
                                    muted
                                    loop
                                    playsinline
                                    preload="auto"
                                    disablepictureinpicture
                                    aria-hidden="true"
                                >
                                    <source src="/videos/laundry-cta.mp4" type="video/mp4" />
                                </video>
                            </div>
                        </div>

                        <!-- Right: Clean Headline, Concise Copy & CTA -->
                        <div class="min-w-0 flex flex-col items-center text-center md:col-span-8 md:items-start md:text-left lg:col-span-7">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-accent-100 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.12em] text-accent-700 sm:px-3.5 sm:text-[11px] sm:tracking-[0.14em]"
                            >
                                <Truck class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                Layanan Antar-Jemput Gratis
                            </span>

                            <h2
                                class="mt-2.5 font-heading text-xl font-extrabold uppercase leading-[1.1] tracking-tight text-navy-950 sm:mt-3 sm:text-3xl lg:text-[2.6rem]"
                            >
                                Cucian Menumpuk?<br />
                                <span class="text-accent-600">Biar Kami yang Bereskan</span>
                            </h2>

                            <p class="mt-2.5 max-w-md text-center text-[13px] leading-relaxed text-slate-600 sm:mt-3.5 sm:max-w-xl sm:text-base md:text-left lg:text-[17px]">
                                Chat WhatsApp, kurir kami siap jemput &amp; antar cucian bersih rapi ke rumah Anda.
                            </p>

                            <div class="mt-5 grid w-full max-w-sm grid-cols-2 gap-2.5 sm:flex sm:w-auto sm:max-w-none sm:flex-row sm:gap-4 md:mt-7">
                                <a
                                    :href="whatsappUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-[42px] items-center justify-center gap-1.5 whitespace-nowrap rounded-pill bg-accent-500 px-3 text-xs font-bold text-navy-950 shadow-xs transition-all duration-200 hover:scale-[1.02] hover:bg-accent-600 focus-visible:outline-none sm:min-h-[48px] sm:gap-2 sm:px-7 sm:text-sm"
                                >
                                    <WhatsAppIcon class="h-3.5 w-3.5 shrink-0 sm:h-4 sm:w-4" />
                                    <span>Pesan WhatsApp</span>
                                </a>
                                <a
                                    :href="phoneUrl"
                                    class="inline-flex min-h-[42px] items-center justify-center gap-1.5 whitespace-nowrap rounded-pill border border-navy-900/15 bg-white px-3 text-xs font-bold text-navy-950 shadow-xs transition-all duration-200 hover:bg-slate-50 focus-visible:outline-none sm:min-h-[48px] sm:gap-2 sm:px-7 sm:text-sm"
                                >
                                    <Phone class="h-3.5 w-3.5 shrink-0 text-accent-600 sm:h-4 sm:w-4" aria-hidden="true" />
                                    <span>{{ storePhoneLabel }}</span>
                                </a>
                            </div>
                        </div>
                    </div>

                </div>
            </section>

            <!-- Lokasi Outlet -->
            <section id="lokasi" class="relative z-10 scroll-mt-20 pt-6 pb-16 md:pt-8 md:pb-24">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="landing-reveal mx-auto max-w-5xl text-center">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-accent-600">
                            Lokasi Outlet
                        </p>
                        <h2
                            class="mt-1.5 text-balance font-heading text-2xl font-extrabold uppercase leading-tight tracking-tight text-navy-950 sm:text-3xl md:text-[2rem]"
                        >
                            Kunjungi Outlet Kami
                        </h2>
                        <p class="mx-auto mt-2.5 max-w-4xl text-sm leading-relaxed text-slate-700">
                            Bisa mampir langsung untuk drop cucian, atau chat kami untuk penjemputan gratis hingga 3 km.
                        </p>
                    </div>

                    <div
                        class="landing-reveal mt-6 grid grid-cols-1 items-center gap-6 rounded-[24px] border border-white bg-white/50 p-5 text-navy-950 ring-1 ring-navy-950/[0.06] shadow-[0_8px_28px_rgba(8,16,80,0.06),inset_0_1px_0_rgba(255,255,255,0.9)] backdrop-blur-[3px] md:grid-cols-12 md:p-6"
                    >
                        <div class="min-w-0 md:col-span-5">
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.16em] text-accent-600"
                            >
                                Outlet Resmi
                            </p>
                            <h3 class="mt-1 font-heading text-2xl font-extrabold">
                                {{ storeName }}
                            </h3>

                            <div class="mt-4 space-y-3 text-sm">
                                <div class="flex items-start gap-3">
                                    <div class="relative mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center">
                                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-accent-500/40"></span>
                                        <MapPin
                                            class="relative h-5 w-5 text-accent-600"
                                            aria-hidden="true"
                                        />
                                    </div>
                                    <div>
                                        <div class="font-bold">Alamat</div>
                                        <p class="mt-0.5 leading-snug text-slate-600">
                                             {{ storeAddress }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-start gap-3">
                                    <Clock
                                        class="mt-0.5 h-5 w-5 shrink-0 text-accent-600"
                                        aria-hidden="true"
                                    />
                                    <div>
                                        <div class="font-bold">Jam Operasional</div>
                                        <p class="mt-0.5 text-slate-600">
                                            Buka setiap hari, 07.00–20.00 WIB
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-start gap-3">
                                    <Truck
                                        class="mt-0.5 h-5 w-5 shrink-0 text-accent-600"
                                        aria-hidden="true"
                                    />
                                    <div>
                                        <div class="font-bold">Antar Jemput</div>
                                        <p class="mt-0.5 text-slate-600">
                                            Gratis untuk jarak maksimal 3 km di sekitar Hendrosari & Menganti.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:gap-2">
                                <a
                                    :href="whatsappUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 whitespace-nowrap rounded-pill bg-accent-500 px-4 text-sm font-bold text-navy-950 transition-colors hover:bg-accent-600 focus-visible:outline-none sm:w-auto"
                                >
                                    <WhatsAppIcon class="h-4 w-4" />
                                    Hubungi WhatsApp
                                </a>
                                <a
                                    href="https://www.google.com/maps/place/Andik+Laundry/@-7.2392419,112.581764,21z/data=!4m12!1m5!3m4!2zN8KwMTQnMjEuMyJTIDExMsKwMzQnNTQuMyJF!8m2!3d-7.2392469!4d112.5817531!3m5!1s0x2e7800f99a230c6b:0xb287a654290078e9!8m2!3d-7.239213!4d112.5817581!16s%2Fg%2F11gdlxnlmk?hl=id-ID"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 whitespace-nowrap rounded-pill border border-navy-900/20 px-4 text-sm font-bold text-navy-950 transition-colors hover:bg-accent-100 focus-visible:outline-none sm:w-auto"
                                >
                                    <ExternalLink class="h-4 w-4" aria-hidden="true" />
                                    Buka di Google Maps
                                </a>
                            </div>
                        </div>

                        <div class="min-w-0 md:col-span-7">
                            <div
                                class="relative h-[240px] overflow-hidden rounded-[18px] border border-border transition-all duration-300 hover:border-accent-500 hover:shadow-[0_12px_28px_rgba(8,16,80,0.12)] active:border-accent-500 md:h-[290px]"
                            >
                                <iframe
                                    :key="mapResetKey"
                                    title="Peta lokasi Andik Laundry di Hendrosari, Menganti, Gresik"
                                    class="h-full w-full border-0 transition-all duration-700 ease-out"
                                    :class="isFocusingMap ? 'scale-[1.08] opacity-80' : 'scale-100 opacity-100'"
                                    loading="lazy"
                                    allowfullscreen
                                    referrerpolicy="no-referrer-when-downgrade"
                                    src="https://maps.google.com/maps?q=Andik+Laundry,+Hendrosari,+Menganti,+Gresik&t=&z=18&ie=UTF8&iwloc=&output=embed"
                                ></iframe>

                                <!-- Brief Focus Radar Pulse when clicking pill -->
                                <div
                                    v-if="isFocusingMap"
                                    class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center"
                                    aria-hidden="true"
                                >
                                    <span class="h-16 w-16 animate-ping rounded-full border-2 border-accent-500 bg-accent-500/20"></span>
                                </div>

                                <!-- Clickable Live Status Pill (Top-Right: clicks back to outlet) -->
                                <button
                                    type="button"
                                    class="absolute top-3 right-3 z-20 inline-flex cursor-pointer items-center gap-2 rounded-full border border-border/80 bg-white/95 px-3 py-1.5 text-[11px] font-bold text-navy-950 shadow-md backdrop-blur-xs transition-all hover:scale-105 hover:border-accent-500 hover:bg-white active:scale-95 focus-visible:outline-none"
                                    aria-label="Arahkan ulang peta ke lokasi Andik Laundry"
                                    title="Klik untuk fokus kembali ke Andik Laundry"
                                    @click="focusOutletOnMap"
                                >
                                    <span class="relative flex h-2.5 w-2.5">
                                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-accent-500 opacity-75"></span>
                                        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-accent-600"></span>
                                    </span>
                                    <span>Hendrosari · Gratis Jemput ≤3 km</span>
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </section>
            </div>
        </main>

        <!-- Footer -->
        <footer class="border-t border-white/10 bg-navy-950 pb-10 pt-12 text-slate-300">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-2 gap-x-6 gap-y-8 border-b border-white/10 pb-10 md:grid-cols-12 md:gap-8">
                    <div class="col-span-2 md:col-span-5">
                        <Link
                            href="/"
                            class="inline-flex min-h-[44px] items-center gap-3 rounded-lg focus-visible:outline-none"
                            aria-label="Andik Laundry, kembali ke beranda"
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
                                {{ storeName }}
                            </span>
                        </Link>
                        <p class="mt-4 max-w-sm text-sm leading-relaxed text-slate-300">
                            Binatu harian di Hendrosari, Menganti. Bersih, wangi, dan rapi sejak 2009.
                        </p>
                        <p class="mt-4 inline-flex items-center gap-2 text-xs font-semibold text-accent-400">
                            <Clock class="h-4 w-4" aria-hidden="true" />
                            Buka setiap hari, 07.00–20.00 WIB
                        </p>
                    </div>

                    <div class="col-span-1 md:col-span-3">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-slate-400">
                            Layanan
                        </p>
                        <ul class="mt-2 space-y-0 text-sm">
                            <li>
                                <a
                                    href="#tarif"
                                    class="flex min-h-[44px] items-center transition-colors hover:text-white"
                                    @click.prevent="smoothScrollTo('#tarif')"
                                >
                                    Cuci setrika
                                </a>
                            </li>
                            <li>
                                <a
                                    href="#tarif"
                                    class="flex min-h-[44px] items-center transition-colors hover:text-white"
                                    @click.prevent="smoothScrollTo('#tarif')"
                                >
                                    Cuci kering lipat
                                </a>
                            </li>
                            <li>
                                <a
                                    href="#tarif"
                                    class="flex min-h-[44px] items-center transition-colors hover:text-white"
                                    @click.prevent="smoothScrollTo('#tarif')"
                                >
                                    Cuci basah
                                </a>
                            </li>
                            <li>
                                <a
                                    href="#tarif"
                                    class="flex min-h-[44px] items-center transition-colors hover:text-white"
                                    @click.prevent="smoothScrollTo('#tarif')"
                                >
                                    Cuci karpet
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div class="col-span-1 md:col-span-4">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-slate-400">
                            Akses Cepat
                        </p>
                        <ul class="mt-2 space-y-0 text-sm">
                            <li>
                                <a
                                    href="#lacak"
                                    class="flex min-h-[44px] items-center transition-colors hover:text-white"
                                    @click.prevent="smoothScrollTo('#lacak')"
                                >
                                    Cek status nota
                                </a>
                            </li>
                            <li>
                                <a
                                    href="#lokasi"
                                    class="flex min-h-[44px] items-center transition-colors hover:text-white"
                                    @click.prevent="smoothScrollTo('#lokasi')"
                                >
                                    Lokasi dan peta
                                </a>
                            </li>
                            <li>
                                <a
                                    :href="whatsappUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="flex min-h-[44px] items-center transition-colors hover:text-white"
                                >
                                    Chat WhatsApp
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div
                    class="flex flex-col gap-2 pt-6 text-center text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between sm:text-left"
                >
                    <p>
                        © {{ new Date().getFullYear() }} {{ storeName }}. Hendrosari, Menganti, Gresik.
                    </p>
                    <p>Bersih · Wangi · Rapi</p>
                </div>
            </div>
        </footer>

        <!-- Floating AI Assistant Button & Chat Panel -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition-all duration-200 ease-out"
                enter-from-class="opacity-0 translate-y-3 scale-95"
                enter-to-class="opacity-100 translate-y-0 scale-100"
                leave-active-class="transition-all duration-150 ease-in"
                leave-from-class="opacity-100 translate-y-0 scale-100"
                leave-to-class="opacity-0 translate-y-3 scale-95"
            >
                <div
                    v-if="aiChatOpen"
                    data-lenis-prevent
                    role="dialog"
                    aria-modal="false"
                    aria-label="Asisten AI Andik Laundry"
                    class="fixed right-3 bottom-3 left-3 z-50 flex h-[500px] max-h-[82svh] flex-col overflow-hidden rounded-[22px] border border-border bg-white text-navy-950 shadow-[0_20px_50px_rgba(8,16,80,0.22)] sm:right-6 sm:bottom-6 sm:left-auto sm:w-[380px]"
                >
                    <!-- Header -->
                    <div class="flex items-center justify-between gap-3 bg-navy-950 px-4 py-3.5 text-white">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <img
                                src="/images/mascot-avatar.webp"
                                alt="Maskot Rubi"
                                class="h-10 w-10 shrink-0 rounded-full object-cover ring-2 ring-accent-400/70"
                                width="40"
                                height="40"
                            />
                            <div class="min-w-0">
                                <div class="truncate font-heading text-sm font-extrabold">
                                    Rubi · Asisten {{ storeName }}
                                </div>
                                <div class="flex items-center gap-1.5 text-[11px] font-medium text-emerald-300">
                                    <span class="relative flex h-2 w-2">
                                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                                    </span>
                                    <span>Online</span>
                                </div>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-slate-300 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-none"
                            aria-label="Tutup chat Rubi"
                            @click="aiChatOpen = false"
                        >
                            <X class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </div>

                    <!-- Messages -->
                    <div
                        ref="aiMessagesRef"
                        class="flex-1 space-y-3 overflow-y-auto overscroll-contain bg-bg/50 px-3.5 py-3"
                    >
                        <div
                            v-for="msg in aiMessages"
                            :key="msg.id"
                            class="flex flex-col"
                            :class="msg.role === 'user' ? 'items-end' : 'items-start'"
                        >
                            <div
                                class="max-w-[85%] whitespace-pre-line rounded-2xl px-3.5 py-2.5 text-[13px] leading-relaxed shadow-2xs"
                                :class="
                                    msg.role === 'user'
                                        ? 'rounded-br-xs bg-navy-950 text-white'
                                        : 'rounded-bl-xs border border-border/80 bg-white text-navy-950'
                                "
                            >
                                {{ msg.text }}
                            </div>

                            <!-- Action Buttons when relevant -->
                            <div
                                v-if="msg.role === 'model' && (msg.receiptUrl || msg.whatsappPrefill)"
                                class="mt-1.5 flex flex-wrap gap-1.5"
                            >
                                <Link
                                    v-if="msg.receiptUrl"
                                    :href="msg.receiptUrl"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-navy-900/15 bg-white px-3 py-1 text-[11px] font-bold text-navy-950 shadow-2xs transition-colors hover:bg-slate-50"
                                >
                                    <ReceiptText class="h-3.5 w-3.5 text-accent-600" aria-hidden="true" />
                                    Buka Nota Digital
                                </Link>
                                <a
                                    v-if="msg.whatsappPrefill"
                                    :href="buildCustomWhatsappUrl(msg.whatsappPrefill)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-accent-500 px-3 py-1 text-[11px] font-bold text-navy-950 shadow-2xs transition-colors hover:bg-accent-600"
                                >
                                    <WhatsAppIcon class="h-3.5 w-3.5" />
                                    Pesan via WhatsApp
                                </a>
                            </div>
                        </div>

                        <div v-if="aiSending" class="flex items-start">
                            <div class="rounded-2xl rounded-bl-xs border border-border/80 bg-white px-3.5 py-2.5 text-xs font-medium text-slate-500 shadow-2xs">
                                Mengetik jawaban…
                            </div>
                        </div>
                    </div>

                    <!-- Quick Prompts (Bottom, above input) -->
                    <div class="relative flex items-center border-t border-border/60 bg-slate-50/80">
                        <button
                            v-if="canScrollPromptsLeft"
                            type="button"
                            class="flex h-full shrink-0 cursor-pointer items-center justify-center bg-gradient-to-r from-slate-50 via-slate-50/95 to-transparent pl-1.5 pr-2 py-2 text-slate-600 transition-colors hover:text-navy-950 focus-visible:outline-none"
                            aria-label="Geser menu chat cepat ke kiri"
                            @click="scrollQuickPromptsBy(-150)"
                        >
                            <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                        </button>
                        <div
                            ref="aiQuickPromptsRef"
                            class="flex min-w-0 flex-1 touch-pan-x select-none gap-1.5 overflow-x-auto px-3 py-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                            @scroll="updatePromptScrollState"
                            @wheel="handleQuickPromptWheel"
                            @mousedown="onQuickPromptMouseDown"
                            @mousemove="onQuickPromptMouseMove"
                            @mouseup="onQuickPromptMouseUp"
                            @mouseleave="onQuickPromptMouseUp"
                        >
                            <button
                                v-for="prompt in aiQuickPrompts"
                                :key="prompt"
                                type="button"
                                :disabled="aiSending"
                                class="shrink-0 cursor-pointer rounded-full border border-border bg-white px-2.5 py-1 text-[11px] font-semibold text-navy-950 transition-colors hover:border-accent-500 hover:bg-accent-50 disabled:opacity-50"
                                @click="handleQuickPromptClick(prompt)"
                            >
                                {{ prompt }}
                            </button>
                        </div>
                        <button
                            v-if="canScrollPromptsRight"
                            type="button"
                            class="flex h-full shrink-0 cursor-pointer items-center justify-center bg-gradient-to-l from-slate-50 via-slate-50/95 to-transparent pl-2 pr-1.5 py-2 text-slate-600 transition-colors hover:text-navy-950 focus-visible:outline-none"
                            aria-label="Geser menu chat cepat ke kanan"
                            @click="scrollQuickPromptsBy(150)"
                        >
                            <ChevronRight class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </div>

                    <!-- Input -->
                    <form
                        class="flex items-center gap-2 border-t border-border/60 bg-white p-2.5"
                        @submit.prevent="sendAiMessage()"
                    >
                        <input
                            ref="aiInputRef"
                            v-model="aiInput"
                            type="text"
                            maxlength="500"
                            placeholder="Tanya Rubi tentang tarif, estimasi, atau AL-..."
                            class="h-10 min-w-0 flex-1 rounded-full border border-slate-200 bg-slate-50 px-3.5 text-xs font-medium text-navy-950 placeholder-slate-400 transition-colors focus:border-accent-500 focus:bg-white focus:ring-2 focus:ring-accent-500/25 focus:outline-none"
                        />
                        <button
                            type="submit"
                            :disabled="aiSending || !aiInput.trim()"
                            class="inline-flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-full bg-accent-500 text-navy-950 transition-all hover:bg-accent-600 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                            aria-label="Kirim pertanyaan"
                        >
                            <Send class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </form>
                </div>
            </Transition>

            <button
                v-if="!aiChatOpen"
                type="button"
                class="fixed right-4 bottom-4 z-40 inline-flex h-12 cursor-pointer items-center gap-2.5 rounded-full border border-white/15 bg-navy-950 py-1.5 pl-2 pr-4 text-xs font-bold text-white shadow-[0_10px_28px_rgba(8,16,80,0.25)] transition-all hover:scale-105 hover:bg-navy-900 active:scale-95 focus-visible:outline-none sm:right-6 sm:bottom-6 sm:text-sm"
                aria-label="Tanya Rubi, Asisten AI Andik Laundry"
                @click="openAiChat()"
            >
                <img
                    src="/images/mascot-avatar.webp"
                    alt=""
                    class="h-8 w-8 shrink-0 rounded-full object-cover ring-2 ring-accent-400/80"
                    width="32"
                    height="32"
                    aria-hidden="true"
                />
                <span>Tanya Rubi</span>
            </button>
        </Teleport>
    </div>
</template>

<style scoped>
@keyframes qrisScan {
    0%, 100% {
        top: 6px;
        opacity: 0.85;
    }
    50% {
        top: calc(100% - 8px);
        opacity: 1;
    }
}

@keyframes cashFloat {
    0%, 100% {
        transform: translateY(0px);
    }
    50% {
        transform: translateY(-2.5px);
    }
}

.qris-scan-line {
    animation: qrisScan 2.2s ease-in-out infinite;
}

.cash-float-coin {
    animation: cashFloat 2.4s ease-in-out infinite;
}

.hero-video-shell {
    -webkit-mask-image: linear-gradient(180deg, #000 0%, #000 70%, transparent 96%);
    mask-image: linear-gradient(180deg, #000 0%, #000 70%, transparent 96%);
}

@media (min-width: 1024px) {
    .hero-video-shell {
        -webkit-mask-image: linear-gradient(180deg, #000 0%, #000 78%, transparent 94%);
        mask-image: linear-gradient(180deg, #000 0%, #000 78%, transparent 94%);
    }
}

.hero-scrim-mobile {
    background: linear-gradient(
        180deg,
        rgba(244, 248, 251, 0.08) 0%,
        rgba(244, 248, 251, 0) 20%,
        rgba(244, 248, 251, 0) 56%,
        rgba(244, 248, 251, 0.24) 68%,
        rgba(244, 248, 251, 0.62) 80%,
        rgba(244, 248, 251, 0.90) 90%,
        var(--color-bg) 98%
    );
}

.hero-scrim-desktop {
    background: linear-gradient(
        90deg,
        var(--color-bg) 0%,
        rgba(244, 248, 251, 0.98) 36%,
        rgba(244, 248, 251, 0.88) 45%,
        rgba(244, 248, 251, 0.70) 52%,
        rgba(244, 248, 251, 0.46) 59%,
        rgba(244, 248, 251, 0.24) 66%,
        rgba(244, 248, 251, 0.08) 73%,
        rgba(244, 248, 251, 0) 80%
    );
}

@media (min-width: 1024px) {
    .hero-scrim-desktop {
        background: linear-gradient(
            90deg,
            var(--color-bg) 0%,
            rgba(244, 248, 251, 0.98) 30%,
            rgba(244, 248, 251, 0.90) 38%,
            rgba(244, 248, 251, 0.74) 44%,
            rgba(244, 248, 251, 0.52) 50%,
            rgba(244, 248, 251, 0.30) 56%,
            rgba(244, 248, 251, 0.14) 62%,
            rgba(244, 248, 251, 0.04) 68%,
            rgba(244, 248, 251, 0) 74%
        );
    }
}

@media (prefers-reduced-motion: reduce) {
    .qris-scan-line,
    .cash-float-coin {
        animation: none !important;
    }
}
</style>
