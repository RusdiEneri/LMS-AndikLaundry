<!DOCTYPE html>
<html lang="{{ request()->is('/') ? 'id' : str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#081050">

        @php
            $isLanding = request()->is('/');
            $canonicalUrl = url('/');
            $seoTitle = 'Andik Laundry | Laundry Kiloan & Karpet Modern di Hendrosari, Menganti, Gresik';
            $seoDescription = 'Andik Laundry Hendrosari, Menganti, Gresik | Layanan laundry kiloan, cuci setrika uap, cuci kering lipat, cuci basah, dan cuci karpet. 1 mesin 1 pelanggan, nota digital WhatsApp, cek status online, dan antar jemput gratis hingga 3 km.';
            $ogImageUrl = asset('images/og-hero-preview.jpg') . '?v=2';
        @endphp

        <title inertia>{{ $seoTitle }}</title>

        @if ($isLanding)
            <meta name="description" content="{{ $seoDescription }}">
            <meta name="keywords" content="andik laundry, laundry hendrosari, laundry menganti gresik, laundry kiloan gresik, cuci karpet menganti, laundry antar jemput gresik, cuci setrika uap, laundry terdekat hendrosari">
            <meta name="author" content="Andik Laundry">
            <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
            <meta name="googlebot" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
            <meta name="bingbot" content="index, follow">
            <meta name="geo.region" content="ID-JI">
            <meta name="geo.placename" content="Hendrosari, Menganti, Kabupaten Gresik, Jawa Timur">
            <meta name="geo.position" content="-7.239213;112.5817581">
            <meta name="ICBM" content="-7.239213, 112.5817581">

            <link rel="canonical" href="{{ $canonicalUrl }}">
            <link rel="alternate" hreflang="id-ID" href="{{ $canonicalUrl }}">
            <link rel="alternate" hreflang="x-default" href="{{ $canonicalUrl }}">

            <meta property="og:type" content="website">
            <meta property="og:locale" content="id_ID">
            <meta property="og:site_name" content="Andik Laundry">
            <meta property="og:url" content="{{ $canonicalUrl }}">
            <meta property="og:title" content="{{ $seoTitle }}">
            <meta property="og:description" content="{{ $seoDescription }}">
            <meta property="og:image" content="{{ $ogImageUrl }}">
            <meta property="og:image:secure_url" content="{{ secure_asset('images/og-hero-preview.jpg') }}?v=2">
            <meta property="og:image:type" content="image/jpeg">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta property="og:image:alt" content="Andik Laundry | Datang Kotor Pulang Kinclong, Hendrosari, Menganti, Gresik">

            <meta name="twitter:card" content="summary_large_image">
            <meta name="twitter:title" content="{{ $seoTitle }}">
            <meta name="twitter:description" content="{{ $seoDescription }}">
            <meta name="twitter:image" content="{{ $ogImageUrl }}">
            <meta name="twitter:image:alt" content="Andik Laundry | Datang Kotor Pulang Kinclong">

            @php
                $storePhoneRaw = '6281234567890';
                $storeNameVal = 'Andik Laundry';
                $storeAddressVal = 'Hendrosari, RT.06/RW.03, Hendrosari, Kec. Menganti, Kabupaten Gresik, Jawa Timur 61174';
                try {
                    $storeNameVal = \App\Models\BusinessSetting::get('store.name', $storeNameVal);
                    $storePhoneRaw = \App\Models\BusinessSetting::get('store.phone', $storePhoneRaw);
                    $storeAddressVal = \App\Models\BusinessSetting::get('store.address', $storeAddressVal);
                } catch (\Throwable) {
                    // Fallback aman jika tabel settings belum siap.
                }
                $storePhoneIntl = '+' . preg_replace('/[^0-9]/', '', (string) $storePhoneRaw);
                $structuredData = [
                    '@context' => 'https://schema.org',
                    '@graph' => [
                        [
                            '@type' => ['DryCleaningOrLaundry', 'LocalBusiness'],
                            '@id' => $canonicalUrl . '#business',
                            'name' => $storeNameVal,
                            'alternateName' => ['Andik Laundry Hendrosari', 'Andik Laundry Menganti', 'Andik Laundry Gresik'],
                            'slogan' => 'Datang Kotor Pulang Kinclong',
                            'description' => $seoDescription,
                            'url' => $canonicalUrl,
                            'image' => $ogImageUrl,
                            'logo' => asset('images/logo-a.png') . '?v=2.0',
                            'telephone' => $storePhoneIntl,
                            'priceRange' => 'Rp 5.000 - Rp 15.000',
                            'hasMap' => 'https://www.google.com/maps/place/Andik+Laundry/@-7.2392419,112.581764,21z',
                            'currenciesAccepted' => 'IDR',
                            'paymentAccepted' => 'Cash, QRIS',
                            'address' => [
                                '@type' => 'PostalAddress',
                                'streetAddress' => $storeAddressVal,
                                'addressLocality' => 'Menganti',
                                'addressRegion' => 'Jawa Timur',
                                'postalCode' => '61174',
                                'addressCountry' => 'ID',
                            ],
                            'geo' => [
                                '@type' => 'GeoCoordinates',
                                'latitude' => -7.239213,
                                'longitude' => 112.5817581,
                            ],
                            'areaServed' => [
                                '@type' => 'Place',
                                'name' => 'Hendrosari, Menganti, Kabupaten Gresik',
                            ],
                            'openingHoursSpecification' => [
                                [
                                    '@type' => 'OpeningHoursSpecification',
                                    'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                                    'opens' => '07:00',
                                    'closes' => '20:00',
                                ],
                            ],
                            'hasOfferCatalog' => [
                                '@type' => 'OfferCatalog',
                                'name' => 'Layanan Andik Laundry',
                                'itemListElement' => [
                                    [
                                        '@type' => 'Offer',
                                        'itemOffered' => ['@type' => 'Service', 'name' => 'Cuci Setrika Kiloan'],
                                        'price' => '8000',
                                        'priceCurrency' => 'IDR',
                                    ],
                                    [
                                        '@type' => 'Offer',
                                        'itemOffered' => ['@type' => 'Service', 'name' => 'Cuci Kering Lipat Kiloan'],
                                        'price' => '6000',
                                        'priceCurrency' => 'IDR',
                                    ],
                                    [
                                        '@type' => 'Offer',
                                        'itemOffered' => ['@type' => 'Service', 'name' => 'Cuci Basah Kiloan'],
                                        'price' => '5000',
                                        'priceCurrency' => 'IDR',
                                    ],
                                    [
                                        '@type' => 'Offer',
                                        'itemOffered' => ['@type' => 'Service', 'name' => 'Cuci Karpet'],
                                        'price' => '15000',
                                        'priceCurrency' => 'IDR',
                                    ],
                                ],
                            ],
                            'sameAs' => [
                                'https://www.google.com/maps/place/Andik+Laundry/@-7.2392419,112.581764,21z',
                            ],
                        ],
                        [
                            '@type' => 'WebSite',
                            '@id' => rtrim($canonicalUrl, '/') . '/#website',
                            'url' => rtrim($canonicalUrl, '/') . '/',
                            'name' => $storeNameVal,
                            'alternateName' => ['andiklaundry.web.id', 'Andik Laundry Hendrosari'],
                            'inLanguage' => 'id-ID',
                            'potentialAction' => [
                                '@type' => 'SearchAction',
                                'target' => url('/nota') . '?q={search_term_string}',
                                'query-input' => 'required name=search_term_string',
                            ],
                        ],
                        [
                            '@type' => 'FAQPage',
                            '@id' => $canonicalUrl . '#faq',
                            'mainEntity' => [
                                [
                                    '@type' => 'Question',
                                    'name' => 'Berapa minimal berat cucian kiloan di Andik Laundry?',
                                    'acceptedAnswer' => [
                                        '@type' => 'Answer',
                                        'text' => 'Batas minimal layanan kiloan adalah 2 kg. Jika berat timbangan di bawah 2 kg, biaya tetap dihitung setara minimal 2 kg.',
                                    ],
                                ],
                                [
                                    '@type' => 'Question',
                                    'name' => 'Apakah pakaian dicampur dengan pelanggan lain?',
                                    'acceptedAnswer' => [
                                        '@type' => 'Answer',
                                        'text' => 'Tidak. Kami menerapkan prinsip 1 mesin 1 pelanggan dengan nomor nota unik dan label identifikasi tersendiri.',
                                    ],
                                ],
                                [
                                    '@type' => 'Question',
                                    'name' => 'Berapa lama waktu pengerjaan laundry?',
                                    'acceptedAnswer' => [
                                        '@type' => 'Answer',
                                        'text' => 'Layanan reguler selesai dalam 2–3 hari kerja. Tersedia layanan kilat/ekspres selesai di hari yang sama dengan tambahan biaya Rp 2.000 per kg.',
                                    ],
                                ],
                                [
                                    '@type' => 'Question',
                                    'name' => 'Bagaimana ketentuan antar-jemput gratis?',
                                    'acceptedAnswer' => [
                                        '@type' => 'Answer',
                                        'text' => 'Layanan antar-jemput gratis berlaku untuk radius hingga 3 km dari outlet Andik Laundry di Hendrosari, Menganti, Gresik.',
                                    ],
                                ],
                                [
                                    '@type' => 'Question',
                                    'name' => 'Bagaimana cara melacak progres cucian?',
                                    'acceptedAnswer' => [
                                        '@type' => 'Answer',
                                        'text' => 'Masukkan nomor nota atau nomor HP di kolom Cek Nota pada halaman utama atau buka tautan nota digital yang dikirim via WhatsApp tanpa perlu login.',
                                    ],
                                ],
                                [
                                    '@type' => 'Question',
                                    'name' => 'Metode pembayaran apa saja yang diterima?',
                                    'acceptedAnswer' => [
                                        '@type' => 'Answer',
                                        'text' => 'Kami menerima uang tunai di kasir serta QRIS dari seluruh aplikasi mobile banking dan dompet digital (GoPay, OVO, Dana, ShopeePay).',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ];
            @endphp
            <script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
                {!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
            </script>
        @else
            <meta name="robots" content="noindex, nofollow">
        @endif

        <!-- Favicon / Brand & Manifest -->
        <link rel="manifest" href="{{ asset('site.webmanifest') }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}?v=2.0" sizes="any">
        <link rel="icon" type="image/webp" href="{{ asset('images/logo-a.webp') }}?v=2.0">
        <link rel="icon" type="image/png" href="{{ asset('images/logo-a.png') }}?v=2.0">
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2.0">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2.0">

        <!-- Fonts: Surgena (Local Heading), Poppins (Body & Numbers) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts and Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="font-body antialiased bg-bg text-text h-full overflow-x-hidden">
        @inertia
    </body>
</html>
