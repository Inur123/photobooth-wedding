<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class SeoMeta
{
    public const PRODUCTION_URL = 'https://photobooth.titipmoment.id';

    public const SITE_NAME = 'titip.moment';

    public const DEFAULT_TITLE = 'titip.moment — Photobooth Digital Pernikahan & Event | Scan QR dari HP Tamu';

    public const DEFAULT_DESCRIPTION = 'Photobooth digital untuk pernikahan, ulang tahun, dan acara lainnya. Tamu pindai kode QR di HP, lalu kirim foto dan ucapan ke satu album tanpa memasang aplikasi.';

    public const FAQS = [
        [
            'question' => 'Apa tamu harus punya akun atau aplikasi?',
            'answer' => 'Tidak. Tamu bisa memindai kode QR dengan kamera HP atau membuka tautan acara. Izinkan akses kamera untuk berfoto dan mikrofon untuk merekam suara.',
        ],
        [
            'question' => 'Apakah ada mesin atau cetak foto di lokasi?',
            'answer' => 'Semua foto diambil dari HP tamu dan hasilnya berupa foto digital. Paket tidak mencakup mesin, cetak foto, atau petugas di lokasi.',
        ],
        [
            'question' => 'Siapa yang bisa melihat kiriman tamu?',
            'answer' => 'Di album publik, tamu bisa melihat kiriman publik yang disetujui. Kiriman privat hanya bisa dilihat pemilik acara, admin, dan pemegang tautan pemilik yang masih berlaku. Pemilik acara bisa menyembunyikan atau menghapus kiriman.',
        ],
        [
            'question' => 'Bolehkah tamu berfoto lebih dari sekali?',
            'answer' => 'Boleh, selama acara masih menerima kiriman. Pilihan jumlah pose dalam satu bingkai dan durasi video mengikuti paket acara.',
        ],
        [
            'question' => 'Bagaimana kalau sinyal di lokasi lemah?',
            'answer' => 'Tamu perlu koneksi internet untuk membuka album dan mengirim foto. Tunggu sampai konfirmasi muncul. Jika pengiriman gagal, coba lagi dari halaman yang sama saat koneksi membaik.',
        ],
        [
            'question' => 'Bagaimana cara menyimpan album setelah acara?',
            'answer' => 'Unduh kiriman sebelum masa aktif galeri berakhir. Jika paketmu mendukung unduhan sekaligus, pilih “Siapkan ZIP” di halaman acara. Setelah siap, pilih “Unduh ZIP” dalam 15 menit. Batas setiap arsip adalah 2 GB.',
        ],
    ];

    public const DEFAULT_KEYWORDS = 'photobooth digital, photobooth pernikahan, wedding photobooth online, scan qr photobooth, photobox digital hp, galeri pernikahan live, buku tamu digital pernikahan, titip moment, photobooth tanpa mesin, qr camera wedding indonesia';

    /**
     * Resolve comprehensive server-side SEO, OpenGraph, Twitter Card, and JSON-LD metadata
     * from the Inertia page payload and current request.
     *
     * @param  array<string, mixed>  $page
     * @return array{
     *     title: string,
     *     description: string,
     *     keywords: string,
     *     robots: string,
     *     canonical: string,
     *     og_type: string,
     *     og_site_name: string,
     *     og_locale: string,
     *     og_title: string,
     *     og_description: string,
     *     og_url: string,
     *     og_image: string,
     *     og_image_type: string,
     *     og_image_width: int,
     *     og_image_height: int,
     *     og_image_alt: string,
     *     og_square_image: string,
     *     twitter_card: string,
     *     json_ld: array<int, array<string, mixed>>
     * }
     */
    public static function fromPage(array $page, Request $request): array
    {
        $component = is_string($page['component'] ?? null) ? $page['component'] : '';
        $props = is_array($page['props'] ?? null) ? $page['props'] : [];

        $baseUrl = rtrim($request->getSchemeAndHttpHost() ?: Config::string('app.url', self::PRODUCTION_URL), '/');
        $path = '/'.ltrim($request->getPathInfo(), '/');
        $canonicalPath = $path === '/' ? '' : rtrim($path, '/');
        $canonical = $baseUrl.$canonicalPath;

        $defaultOgImage = $baseUrl.'/images/og-image.jpg';
        $defaultSquareImage = $baseUrl.'/images/og-logo-square.png';
        $logoUrl = $baseUrl.'/icon-512.png';
        $wordmarkUrl = $baseUrl.'/images/titip-momen-logo-web.png';

        $title = self::DEFAULT_TITLE;
        $description = self::DEFAULT_DESCRIPTION;
        $keywords = self::DEFAULT_KEYWORDS;
        $robots = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
        $ogType = 'website';
        $ogImage = $defaultOgImage;
        $ogImageType = 'image/jpeg';
        $ogImageWidth = 1200;
        $ogImageHeight = 630;
        $ogImageAlt = 'titip.moment — Photobooth Digital Pernikahan & Event';
        $jsonLd = [];

        if ($component === 'Welcome') {
            $canonical = $baseUrl.'/';
            $jsonLd = self::welcomeJsonLd($baseUrl, $logoUrl, $wordmarkUrl, $defaultOgImage, $props);
        } elseif ($component === 'event/Show') {
            $event = is_array($props['event'] ?? null) ? $props['event'] : [];
            $isOwnerRoute = ! empty($props['ownerView']) || str_contains($path, '/owner/') || str_contains($path, '/album-pemilik');
            $slug = is_string($event['slug'] ?? null) ? $event['slug'] : '';

            $partyOne = is_string($event['party_one_name'] ?? null) ? trim($event['party_one_name']) : '';
            $partyTwo = is_string($event['party_two_name'] ?? null) ? trim($event['party_two_name']) : '';
            $partyDisplay = $partyOne !== '' && $partyTwo !== ''
                ? "{$partyOne} & {$partyTwo}"
                : ($partyOne !== '' ? $partyOne : 'Acara Spesial');

            $title = "{$partyDisplay} — Photobooth & Album Kenangan Digital | ".self::SITE_NAME;
            $ogImageAlt = "Album Kenangan & Photobooth Digital {$partyDisplay} — ".self::SITE_NAME;

            $details = [];
            if (! empty($event['event_date']) && is_string($event['event_date'])) {
                try {
                    $formattedDate = CarbonImmutable::parse($event['event_date'])
                        ->settings(['locale' => 'id'])
                        ->translatedFormat('j F Y');
                    $details[] = $formattedDate;
                } catch (\Throwable) {
                    // Ignore invalid date format
                }
            }
            if (! empty($event['venue']) && is_string($event['venue'])) {
                $details[] = trim($event['venue']);
            }

            $detailSuffix = count($details) > 0 ? ' ('.implode(' · ', $details).')' : '';
            $welcome = is_string($event['welcome_message'] ?? null) ? trim($event['welcome_message']) : '';

            $description = $welcome !== ''
                ? "{$partyDisplay}{$detailSuffix} — {$welcome} Titipkan foto photobox, video Reels, voice note, dan ucapan terbaikmu di titip.moment."
                : "Titipkan foto photobox, video Reels, voice note, dan ucapan terbaikmu untuk acara {$partyDisplay}{$detailSuffix} langsung dari browser HP di titip.moment.";

            if ($slug !== '') {
                $canonical = "{$baseUrl}/e/{$slug}";
            }

            if ($isOwnerRoute || ! ($event['indexable'] ?? false)) {
                $robots = 'noindex, nofollow';
                $title = 'Album acara | '.self::SITE_NAME;
                $description = 'Halaman acara titip.moment.';
                $ogImageAlt = 'titip.moment';
            } else {
                $jsonLd = self::eventJsonLd($baseUrl, $canonical, $partyDisplay, $description, $defaultOgImage, $logoUrl, $event);
            }
        } elseif ($component === 'event/Gallery') {
            $robots = 'noindex, nofollow';
        } elseif ($component === 'TermsOfService') {
            $title = 'Ketentuan Layanan — '.self::SITE_NAME;
            $description = 'Ketentuan layanan penggunaan platform photobooth digital dan galeri kenangan live titip.moment untuk penyelenggara acara dan tamu.';
            $jsonLd = [self::breadcrumbJsonLd($baseUrl, 'Ketentuan Layanan', $canonical)];
        } elseif ($component === 'PrivacyPolicy') {
            $title = 'Kebijakan Privasi — '.self::SITE_NAME;
            $description = 'Pelajari cara titip.moment menyimpan kiriman tamu, siapa yang dapat melihatnya, dan kapan data acara dihapus.';
            $jsonLd = [self::breadcrumbJsonLd($baseUrl, 'Kebijakan Privasi', $canonical)];
        } elseif ($component === 'auth/Login') {
            $title = 'Masuk Akun Penyelenggara — '.self::SITE_NAME;
            $description = 'Masuk ke dashboard titip.moment untuk mengelola galeri foto live, tema kartu photobooth, moderasi kiriman, dan kode QR acaramu.';
        } elseif ($component === 'auth/Register') {
            $title = 'Daftar Akun Acara — '.self::SITE_NAME;
            $description = 'Buat akun penyelenggara acara di titip.moment dan aktifkan photobooth digital berbasis QR untuk pernikahan atau event spesialmu.';
        } else {
            // Private dashboard, admin, settings, password reset, or error pages
            $robots = 'noindex, nofollow';
        }

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'robots' => $robots,
            'canonical' => $canonical,
            'og_type' => $ogType,
            'og_site_name' => self::SITE_NAME,
            'og_locale' => 'id_ID',
            'og_title' => $title,
            'og_description' => $description,
            'og_url' => $canonical,
            'og_image' => $ogImage,
            'og_image_type' => $ogImageType,
            'og_image_width' => $ogImageWidth,
            'og_image_height' => $ogImageHeight,
            'og_image_alt' => $ogImageAlt,
            'og_square_image' => $defaultSquareImage,
            'twitter_card' => 'summary_large_image',
            'json_ld' => $jsonLd,
        ];
    }

    /**
     * @param  array<string, mixed>  $props
     * @return array<int, array<string, mixed>>
     */
    private static function welcomeJsonLd(
        string $baseUrl,
        string $logoUrl,
        string $wordmarkUrl,
        string $ogImage,
        array $props,
    ): array {
        $packages = is_array($props['packages'] ?? null) ? $props['packages'] : [];
        $prices = [];
        $offers = [];

        foreach ($packages as $pkg) {
            if (! is_array($pkg) || ! is_numeric($pkg['price'] ?? null)) {
                continue;
            }
            $price = (int) $pkg['price'];
            $prices[] = $price;
            $offers[] = [
                '@type' => 'Offer',
                'name' => is_string($pkg['name'] ?? null) ? $pkg['name'] : 'Paket',
                'description' => is_string($pkg['tagline'] ?? null) ? $pkg['tagline'] : '',
                'price' => (string) $price,
                'priceCurrency' => 'IDR',
                'availability' => 'https://schema.org/InStock',
                'url' => $baseUrl.'/#paket',
            ];
        }

        $lowPrice = count($prices) > 0 ? min($prices) : 0;
        $highPrice = count($prices) > 0 ? max($prices) : 0;

        $organization = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $baseUrl.'/#organization',
            'name' => self::SITE_NAME,
            'alternateName' => 'Titip Moment Photobooth Digital',
            'url' => $baseUrl.'/',
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $logoUrl,
                'width' => 512,
                'height' => 512,
            ],
            'image' => [
                $logoUrl,
                $wordmarkUrl,
                $ogImage,
            ],
            'description' => self::DEFAULT_DESCRIPTION,
        ];

        $website = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $baseUrl.'/#website',
            'url' => $baseUrl.'/',
            'name' => self::SITE_NAME,
            'alternateName' => ['Titip Moment', 'Photobooth Digital titip.moment'],
            'inLanguage' => 'id-ID',
            'publisher' => [
                '@id' => $baseUrl.'/#organization',
            ],
        ];

        $softwareApp = [
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => 'titip.moment — Photobooth Digital Pernikahan & Event',
            'applicationCategory' => 'PhotographyApplication',
            'operatingSystem' => 'Web Browser (iOS Safari, Android Chrome, Desktop)',
            'url' => $baseUrl.'/',
            'image' => $ogImage,
            'description' => self::DEFAULT_DESCRIPTION,
            'offers' => [
                '@type' => 'AggregateOffer',
                'lowPrice' => (string) $lowPrice,
                'highPrice' => (string) $highPrice,
                'priceCurrency' => 'IDR',
                'offerCount' => count($offers),
                'offers' => $offers,
            ],
        ];

        if ($offers === []) {
            unset($softwareApp['offers']);
        }

        $faqPage = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn (array $item) => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ], self::FAQS),
        ];

        return [$organization, $website, $softwareApp, $faqPage];
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array<int, array<string, mixed>>
     */
    private static function eventJsonLd(
        string $baseUrl,
        string $canonical,
        string $partyDisplay,
        string $description,
        string $defaultOgImage,
        string $logoUrl,
        array $event,
    ): array {
        $images = [$defaultOgImage, $logoUrl];
        if (! empty($event['cover_url']) && is_string($event['cover_url'])) {
            array_unshift($images, $event['cover_url']);
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => "Photobooth & Album Kenangan {$partyDisplay}",
            'description' => $description,
            'url' => $canonical,
            'image' => $images,
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/MixedEventAttendanceMode',
            'organizer' => [
                '@type' => 'Organization',
                'name' => self::SITE_NAME,
                'url' => $baseUrl.'/',
            ],
        ];

        if (! empty($event['event_date']) && is_string($event['event_date'])) {
            $schema['startDate'] = $event['event_date'];
        }

        $venue = is_string($event['venue'] ?? null) ? trim($event['venue']) : '';
        $schema['location'] = [
            '@type' => 'Place',
            'name' => $venue !== '' ? $venue : 'Lokasi Acara',
            'address' => $venue !== '' ? $venue : 'Indonesia',
        ];

        return [
            $schema,
            self::breadcrumbJsonLd($baseUrl, $partyDisplay, $canonical),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function breadcrumbJsonLd(string $baseUrl, string $pageName, string $pageUrl): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => self::SITE_NAME,
                    'item' => $baseUrl.'/',
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $pageName,
                    'item' => $pageUrl,
                ],
            ],
        ];
    }
}
