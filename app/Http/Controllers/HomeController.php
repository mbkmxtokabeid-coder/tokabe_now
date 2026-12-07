<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pesan;
class HomeController extends Controller
{
    /**
     * Resolve a multilingual field (array with 'id'/'en' keys, or plain string) to a single string.
     */
    private function resolveText(mixed $value, string $fallback = ''): string
    {
        if ($value === null || $value === '') return $fallback;
        if (is_string($value)) return $value;
        if (is_array($value)) {
            return ($value[app()->getLocale()] ?? '')
                ?: ($value['id'] ?? '')
                ?: ($value['en'] ?? '')
                ?: (collect($value)->first() ?? $fallback);
        }
        return $fallback;
    }

    /**
     * Cocokkan layanan atau tab kategori layanan ke kategori portofolio terkait.
     */
    private function resolvePortfolioTarget($service, $cat = null, $portfolioCategories = null): array
    {
        $portfolioCategories = $portfolioCategories ?? \App\Models\PortofolioCategory::all();

        $extractNames = function ($raw): array {
            if (is_string($raw) && str_starts_with(trim($raw), '{')) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $raw = $decoded;
                }
            }
            if (is_array($raw)) {
                return [
                    'id' => trim((string) ($raw['id'] ?? '')),
                    'en' => trim((string) ($raw['en'] ?? '')),
                    'local' => trim((string) (($raw[app()->getLocale()] ?? '') ?: ($raw['id'] ?? '') ?: ($raw['en'] ?? '') ?: (collect($raw)->first() ?? ''))),
                ];
            }
            $str = trim((string) $raw);
            return ['id' => $str, 'en' => $str, 'local' => $str];
        };

        $matchCategory = function (array $candidates) use ($portfolioCategories, $extractNames) {
            $slugs = [];
            foreach ($candidates as $c) {
                $s = \Illuminate\Support\Str::slug((string) $c);
                if ($s !== '') {
                    $slugs[] = $s;
                }
            }
            $slugs = array_values(array_unique($slugs));
            if (empty($slugs)) {
                return null;
            }

            // 1. Cocokkan langsung dengan endpoint atau slug nama_kategori di database
            foreach ($portfolioCategories as $pc) {
                $pcEndpoint = \Illuminate\Support\Str::slug((string) ($pc->endpoint ?? ''));
                $pcNames = $extractNames($pc->nama_kategori ?: ($pc->getRawOriginal ? $pc->getRawOriginal('nama_kategori') : ''));
                $pcSlugId = \Illuminate\Support\Str::slug($pcNames['id']);
                $pcSlugEn = \Illuminate\Support\Str::slug($pcNames['en']);

                foreach ($slugs as $slug) {
                    if ($slug === $pcEndpoint || $slug === $pcSlugId || $slug === $pcSlugEn) {
                        return $pc;
                    }
                }
            }

            // 2. Pemetaan alias kata kunci layanan ke endpoint kategori portofolio
            $aliasRules = [
                'booth-activity'         => ['booth-activity', 'booth'],
                'it-event-solution'      => ['it-event-solution', 'it-event', 'it-solution'],
                'outdoor-activity'       => ['outdoor-activity', 'outdoor'],
                'event-organizer'        => ['event-organizer', 'event-activity', 'kegiatan-acara', 'penyelenggara-acara', 'brand-activity', 'organizer', 'event', 'acara'],
                'videography-fotography' => ['videografi-fotografi', 'videography-fotography', 'videografi', 'fotografi', 'videography', 'photography', 'fotography'],
                'digital-printing'       => ['digital-printing', 'printing', 'percetakan'],
                'k3-spesialis'           => ['simbol-k3-spesialis', 'k3-spesialis', 'simbol-k3', 'k3'],
                'dooh'                   => ['periklanan-videotron-dooh', 'advertising-dooh', 'videotron', 'dooh'],
                'ooh'                    => ['advertising-ooh', 'billboard', 'baliho', 'ooh'],
            ];

            foreach ($slugs as $slug) {
                foreach ($aliasRules as $targetEndpoint => $keywords) {
                    foreach ($keywords as $kw) {
                        if ($slug === $kw || str_contains($slug, $kw)) {
                            // Jangan salah mencocokkan 'dooh' atau 'booth' ke 'ooh'
                            if ($targetEndpoint === 'ooh' && (str_contains($slug, 'dooh') || str_contains($slug, 'booth'))) {
                                continue;
                            }
                            $found = $portfolioCategories->first(function ($pc) use ($targetEndpoint, $extractNames) {
                                $ep = strtolower((string) $pc->endpoint);
                                if ($ep === $targetEndpoint) {
                                    return true;
                                }
                                $names = $extractNames($pc->nama_kategori ?: ($pc->getRawOriginal ? $pc->getRawOriginal('nama_kategori') : ''));
                                return $targetEndpoint === 'event-organizer'
                                    && (str_contains(strtolower($names['id']), 'penyelenggara acara')
                                        || str_contains(strtolower($names['en']), 'event organizer'));
                            });
                            if ($found) {
                                return $found;
                            }
                        }
                    }
                }
            }

            return null;
        };

        $catNames = $cat ? $extractNames($cat->nama ?? '') : ['id' => '', 'en' => '', 'local' => ''];
        $svcNames = $extractNames($service->judul ?? '');
        $svcEndpoint = trim((string) ($service->endpoint ?? ''));

        // Prioritas 1: Cocokkan berdasarkan Tab / Kategori Layanan yang sedang aktif
        $matched = null;
        if ($cat) {
            $matched = $matchCategory([$catNames['id'], $catNames['en'], $catNames['local']]);
        }

        // Prioritas 2: Cocokkan berdasarkan Layanan Induk (Service)
        if (!$matched) {
            $matched = $matchCategory([$svcEndpoint, $svcNames['id'], $svcNames['en'], $svcNames['local']]);
        }

        $displayName = $catNames['local'] ?: $svcNames['local'];

        if ($matched && !empty($matched->endpoint)) {
            $matchedNames = $extractNames($matched->nama_kategori ?: ($matched->getRawOriginal ? $matched->getRawOriginal('nama_kategori') : ''));
            return [
                'url'  => route('portofolio.list', $matched->endpoint),
                'name' => $matchedNames['local'] ?: $displayName,
            ];
        }

        return [
            'url'  => route('portofolio'),
            'name' => $displayName,
        ];
    }
    public function servicesIndex()
    {
        $services = \App\Models\Service::all();
        return view('pages.service.index', compact('services'));
    }

    public function periklananLokasi(Request $request, $endpoint)
    {
        if ($endpoint === 'advertising-dooh') {
            $service = \App\Models\Service::where('endpoint', 'periklanan-videotron-dooh')->orWhere('endpoint', 'advertising-dooh')->firstOrFail();
        } elseif ($endpoint === 'advertising-ooh') {
            $service = \App\Models\Service::where('endpoint', 'advertising-ooh')->firstOrFail();
        } else {
            $service = \App\Models\Service::where('endpoint', $endpoint)->firstOrFail();
        }
        $search = $request->query('search');
        $province = $request->query('provinsi');
        $availability = $request->query('availability');
        $userAgent = $request->userAgent() ?? '';
        $isMobile = preg_match("/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino/i", $userAgent);
        $limit = 12;
        
        $items = collect([]);
        $allProvinces = collect();

        if ($endpoint == 'advertising-dooh' || $endpoint == 'periklanan-videotron-dooh') { // DOOH
            $allProvinces = \App\Models\Lokasi::pluck('provinsi')->filter()->map(function($p) { return str_replace('Sumatra', 'Sumatera', $p); })->unique()->sort()->values();
            
            $query = \App\Models\Lokasi::query();
            
            if ($province) {
                $provinceMap = [
                    'North Sumatra' => 'Sumatera Utara',
                    'West Sumatra' => 'Sumatera Barat',
                    'South Sumatra' => 'Sumatera Selatan',
                    'Riau Islands' => 'Kepulauan Riau',
                    'Bangka-Belitung' => 'Bangka Belitung',
                ];
                $trimmedProv = trim($province);
                $normProv = $provinceMap[$trimmedProv] ?? $trimmedProv;
                $provinceCandidates = array_values(array_unique(array_filter([
                    $trimmedProv,
                    $normProv,
                    str_replace('Sumatera', 'Sumatra', $normProv),
                    str_replace('Sumatra', 'Sumatera', $normProv),
                    str_replace('-', ' ', $normProv),
                ])));
                $query->whereIn('provinsi', $provinceCandidates);
            }
            
            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('nama', 'LIKE', "%{$search}%")
                      ->orWhere('provinsi', 'LIKE', "%{$search}%")
                      ->orWhere('deskripsi_lokasi', 'LIKE', "%{$search}%")
                      ->orWhere('tagline', 'LIKE', "%{$search}%");
                });
            }

            if ($availability) {
                if ($availability === 'Available' || $availability === 'Tersedia') {
                    $query->where(function($q) {
                        $q->whereNull('availability')
                          ->orWhere('availability', '')
                          ->orWhere('availability', 'Available')
                          ->orWhere('availability', 'Tersedia');
                    });
                } else if ($availability === 'Not Available' || $availability === 'Tidak Tersedia') {
                    $query->where(function($q) {
                        $q->where('availability', 'Not Available')
                          ->orWhere('availability', 'Tidak Tersedia');
                    });
                }
            }
            $items = $query->paginate($limit);
            
            $items->getCollection()->transform(function($i) {
                $title = $this->resolveText($i->nama, $i->provinsi . ' - ' . $i->media);
                $desc  = $this->resolveText($i->deskripsi_lokasi) ?: $this->resolveText($i->tagline);
                return (object)[
                    'id'         => $i->id,
                    'title'      => $title,
                    'description'=> $desc,
                    'image'      => $i->gambar ? asset('storage/image_lokasi/' . $i->gambar) : 'https://images.unsplash.com/photo-1542204165-65bf26472b9b?q=80&w=600&auto=format&fit=crop',
                    'detail_url' => route('dooh.detail', [\Illuminate\Support\Str::slug($i->provinsi), $i->slug]),
                    'kota'       => $i->kota,
                    'media'      => $i->media,
                    'size'       => $i->size,
                    'availability' => $i->availability ?? 'Available',
                ];
            });
        } elseif ($endpoint == 'advertising-ooh') { // OOH
            $allProvinces = \App\Models\Lokasiooh::pluck('provinsi')->filter()->map(function($p) { return str_replace('Sumatra', 'Sumatera', $p); })->unique()->sort()->values();
            
            $query = \App\Models\Lokasiooh::query();
            
            if ($province) {
                $provinceMap = [
                    'North Sumatra' => 'Sumatera Utara',
                    'West Sumatra' => 'Sumatera Barat',
                    'South Sumatra' => 'Sumatera Selatan',
                    'Riau Islands' => 'Kepulauan Riau',
                    'Bangka-Belitung' => 'Bangka Belitung',
                ];
                $trimmedProv = trim($province);
                $normProv = $provinceMap[$trimmedProv] ?? $trimmedProv;
                $provinceCandidates = array_values(array_unique(array_filter([
                    $trimmedProv,
                    $normProv,
                    str_replace('Sumatera', 'Sumatra', $normProv),
                    str_replace('Sumatra', 'Sumatera', $normProv),
                    str_replace('-', ' ', $normProv),
                ])));
                $query->whereIn('provinsi', $provinceCandidates);
            }
            
            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('nama', 'LIKE', "%{$search}%")
                      ->orWhere('wilayah', 'LIKE', "%{$search}%")
                      ->orWhere('provinsi', 'LIKE', "%{$search}%")
                      ->orWhere('deskripsi_lokasi', 'LIKE', "%{$search}%");
                });
            }

            if ($availability) {
                if ($availability === 'Available' || $availability === 'Tersedia') {
                    $query->where(function($q) {
                        $q->whereNull('availability')
                          ->orWhere('availability', '')
                          ->orWhere('availability', 'Available')
                          ->orWhere('availability', 'Tersedia');
                    });
                } else if ($availability === 'Not Available' || $availability === 'Tidak Tersedia') {
                    $query->where(function($q) {
                        $q->where('availability', 'Not Available')
                          ->orWhere('availability', 'Tidak Tersedia');
                    });
                }
            }
            $items = $query->paginate($limit);
            
            $items->getCollection()->transform(function($i) {
                $title = $this->resolveText($i->nama, $i->wilayah ?? '');
                $desc  = $this->resolveText($i->deskripsi_lokasi) ?: $this->resolveText($i->tagline);
                $imgFile = $i->getRawOriginal('gambar') ?? '';
                return (object)[
                    'id'         => $i->id,
                    'title'      => $title,
                    'description'=> $desc,
                    'image'      => (!empty($imgFile)) ? asset('storage/image_lokasiooh/' . $imgFile) : 'https://images.unsplash.com/photo-1556761175-b413da4baf72?q=80&w=600&auto=format&fit=crop',
                    'detail_url' => route('ooh.detail', [\Illuminate\Support\Str::slug($i->wilayah), $i->slug]),
                    'kota'       => $i->wilayah ?? $i->kota,
                    'media'      => $i->tipe ?? $i->type,
                    'size'       => $i->ukuran ?? $i->size,
                    'availability' => $i->availability ?? 'Available',
                ];
            });
        }

        return view('services.show', compact('service', 'items', 'search', 'province', 'allProvinces', 'availability'));
    }

    public function showService(Request $request, $endpoint)
    {
        $service = \App\Models\Service::where('endpoint', $endpoint)->firstorFail();
        $idServices = $service->id;

        if ($service->endpoint === 'advertising-ooh') {
            $provinceOrder = \App\Http\Controllers\Admin\LokasioohController::PROVINCE_ORDER;
            $maxPriority = \App\Http\Controllers\Admin\LokasioohController::MAX_PRIORITY_PER_PROVINCE;

            $dbProvinces = \App\Models\Lokasiooh::select('provinsi')
                ->whereNotNull('provinsi')
                ->where('provinsi', '!=', '')
                ->get()
                ->map(fn ($row) => trim((string) $row->provinsi))
                ->unique(fn ($p) => strtolower($p))
                ->values();

            $orderLookup = array_flip(array_map('strtolower', $provinceOrder));
            $orderedProvinces = $dbProvinces->sortBy(function ($prov) use ($orderLookup) {
                $key = strtolower($prov);
                return isset($orderLookup[$key]) ? sprintf('%03d', $orderLookup[$key]) : '999_' . $key;
            })->values();

            if ($orderedProvinces->isEmpty()) {
                $orderedProvinces = collect($provinceOrder);
            }

            $priorityOohByProv = \App\Models\Lokasiooh::where('is_priority', true)
                ->orderByRaw('CASE WHEN priority_order IS NULL THEN 999 ELSE priority_order END ASC')
                ->orderBy('id', 'asc')
                ->get()
                ->groupBy(fn ($item) => strtolower(trim((string) $item->provinsi)));

            $brands = $orderedProvinces->map(function ($prov, $index) use ($priorityOohByProv, $maxPriority) {
                $items = $priorityOohByProv->get(strtolower($prov), collect())->take($maxPriority);

                return (object) [
                    'id' => $index + 1,
                    'tab_title' => [
                        'id' => $prov,
                        'en' => __($prov, [], 'en'),
                    ],
                    'has_main' => false,
                    'nama_brand' => $prov,
                    'judul' => '',
                    'deskripsi' => '',
                    'gambar' => '',
                    'is_ooh_priority' => true,
                    'empty_url' => route('periklanan.show', ['endpoint' => 'advertising-ooh', 'provinsi' => $prov]),
                    'detail' => $items->map(function ($ooh) {
                        $imgFile = $ooh->getRawOriginal('gambar') ?? '';
                        return [
                            'title' => $ooh->nama,
                            'description' => $ooh->deskripsi_lokasi,
                            'image_url' => !empty($imgFile)
                                ? (\Illuminate\Support\Str::startsWith($imgFile, 'http')
                                    ? $imgFile
                                    : asset('storage/image_lokasiooh/' . $imgFile))
                                : 'https://images.unsplash.com/photo-1556761175-b413da4baf72?q=80&w=600&auto=format&fit=crop',
                            'image_fit' => 'cover',
                        ];
                    })->values()->toArray(),
                ];
            });

            $activeTab = (int) $request->query('tab', 0);
            if ($activeTab < 0 || $activeTab >= $brands->count()) {
                $activeTab = 0;
            }

            return view('services.detail', compact('service', 'brands', 'activeTab'));
        }

        $categories = \App\Models\ServiceCategory::with('serviceDetails')->where('service_id', $idServices)->get();
        $portfolioCategories = \App\Models\PortofolioCategory::all();
        $servicePortfolio = $this->resolvePortfolioTarget($service, null, $portfolioCategories);

        $brands = $categories->map(function($cat) use ($service, $portfolioCategories) {
            $firstDetail = $cat->serviceDetails->where('tipe_card', 'main')->first();
            $otherDetails = $cat->serviceDetails->where('tipe_card', 'sub');
            $portfolioTarget = $this->resolvePortfolioTarget($service, $cat, $portfolioCategories);
            
            return (object)[
                'id' => $cat->id,
                'tab_title' => $cat->nama,
                'has_main' => $firstDetail ? true : false,
                'nama_brand' => is_array($cat->nama) ? ($cat->nama['id'] ?? '') : $cat->nama,
                'judul' => $firstDetail ? $firstDetail->judul : '',
                'deskripsi' => $firstDetail ? $firstDetail->deskripsi : '',
                'gambar' => $firstDetail ? ($firstDetail->gambar ? asset('storage/service_details/' . $firstDetail->gambar) : 'https://images.unsplash.com/photo-1542204165-65bf26472b9b?q=80&w=1200&auto=format&fit=crop') : '',
                'portfolio_url' => $portfolioTarget['url'],
                'portfolio_name' => $portfolioTarget['name'],
                'detail' => $otherDetails->map(function($d) {
                    return [
                        'title' => $d->judul,
                        'description' => $d->deskripsi,
                        'image_url' => $d->gambar ? asset('storage/service_details/' . $d->gambar) : 'https://images.unsplash.com/photo-1542204165-65bf26472b9b?q=80&w=400&auto=format&fit=crop'
                    ];
                })->toArray()
            ];
        });
        $activeTab = (int) $request->query('tab', 0);

        return view('services.detail', compact('service', 'brands', 'activeTab', 'servicePortfolio'));
        // $service = \App\Models\Service::where('endpoint', $endpoint)->first();
        // if (!$service) {
        //     $service = (object)[
        //         'id' => $id,
        //         'endpoint' => $endpoint,
        //         'judul' => $id == 1 ? 'DOOH / Videotron' : ($id == 2 ? 'OOH / Billboard / Baliho' : 'Services'),
        //         'deskripsi' => '',
        //     ];
        // }
        // $search = $request->query('search');
        
        // // Detect if user is on a mobile device (excluding tablets if possible) to set pagination limit
        // $userAgent = $request->userAgent() ?? '';
        // $isMobile = preg_match("/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino/i", $userAgent);
        // $limit = 12;
        
        // $items = collect([]);

        // // Handle each service data
        // if ($id == 3) { // Photography
        //     $query = \App\Models\Photography::query();
        //     if ($search) {
        //         $query->where('title', 'LIKE', "%{$search}%");
        //     }
        //     $items = $query->get();
            
        //     if ($items->isEmpty() && !$search) {
        //         $items = collect([
        //             (object)[
        //                 'id' => 1,
        //                 'title' => 'Professional Product Photography',
        //                 'description' => 'High-end studio photography tailored for modern product catalogs and advertisements.',
        //                 'image' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?q=80&w=600&auto=format&fit=crop',
        //             ]
        //         ]);
        //     } else {
        //         $items = $items->map(function($i) {
        //             $title = $this->resolveText($i->title, 'Photography Session');
        //             $desc  = $this->resolveText($i->description, 'Professional photography services by Tokabe.');
        //             return (object)[
        //                 'id'         => $i->id,
        //                 'title'      => $title,
        //                 'description'=> $desc,
        //                 'image'      => $i->image_url ? asset('storage/image_photography/' . $i->image_url) : 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?q=80&w=600&auto=format&fit=crop',
        //             ];
        //         });
        //     }
        // } elseif ($id == 4) { // Event & Brand Activity
        //     $query = \App\Models\Brand::query();
        //     if ($search) {
        //         $query->where('nama', 'LIKE', "%{$search}%");
        //     }
        //     $items = $query->get();
            
        //     if ($items->isEmpty() && !$search) {
        //         $items = collect([
        //             (object)[
        //                 'id' => 1,
        //                 'title' => 'Participant Arrangement for Marathons',
        //                 'description' => 'Comprehensive crowd control, participant tagging, and event synchronization for large-scale outdoor events.',
        //                 'image' => 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?q=80&w=600&auto=format&fit=crop',
        //             ]
        //         ]);
        //     } else {
        //         $items = $items->map(function($i) {
        //             return (object)[
        //                 'id'         => $i->id,
        //                 'title'      => $this->resolveText($i->judul),
        //                 'description'=> $this->resolveText($i->deskripsi),
        //                 'image'      => $i->gambar ? asset('storage/image_brand/' . $i->gambar) : 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?q=80&w=600&auto=format&fit=crop',
        //             ];
        //         });
        //     }
        // } else {
            
        //     $categories = \App\Models\ServiceCategory::with('serviceDetails')->where('service_id', $service->id)->get();
            
        //     $brands = $categories->map(function($cat) {
        //         $firstDetail = $cat->serviceDetails->where('tipe_card', 'main')->first();
        //         $otherDetails = $cat->serviceDetails->where('tipe_card', 'sub');
                
        //         return (object)[
        //             'id' => $cat->id,
        //             'tab_title' => $cat->nama,
        //             'has_main' => $firstDetail ? true : false,
        //             'nama_brand' => is_array($cat->nama) ? ($cat->nama['id'] ?? '') : $cat->nama,
        //             'judul' => $firstDetail ? $firstDetail->judul : '',
        //             'deskripsi' => $firstDetail ? $firstDetail->deskripsi : '',
        //             'gambar' => $firstDetail ? ($firstDetail->gambar ? asset('storage/service_details/' . $firstDetail->gambar) : 'https://images.unsplash.com/photo-1542204165-65bf26472b9b?q=80&w=1200&auto=format&fit=crop') : '',
        //             'detail' => $otherDetails->map(function($d) {
        //                 return [
        //                     'title' => $d->judul,
        //                     'description' => $d->deskripsi,
        //                     'image_url' => $d->gambar ? asset('storage/service_details/' . $d->gambar) : 'https://images.unsplash.com/photo-1542204165-65bf26472b9b?q=80&w=400&auto=format&fit=crop'
        //                 ];
        //             })->toArray()
        //         ];
        //     });
        //     $activeTab = (int) $request->query('tab', 0);

        //     // Get Portfolio Data
        //     $portofolioCategories = \App\Models\PortofolioCategory::all();
        //     $portofolios = \App\Models\Portofolio::with('firstImage')->latest()->get();

        //     return view('services.detail', compact('service', 'brands', 'activeTab', 'portofolioCategories', 'portofolios'));
        // }

        // return view('services.show', compact('service', 'items', 'search'));
    }

    public function showOohDetail($wilayah,$slug)
    {
        $lokasiooh = \App\Models\Lokasiooh::where('slug', $slug)->firstOrFail();
    // Handling translasi bahasa
        $lokasiooh->nama = is_array($lokasiooh->nama) ? ($lokasiooh->nama[app()->getLocale()] ?? $lokasiooh->nama['id'] ?? '') : $lokasiooh->nama;
        $lokasiooh->deskripsi_lokasi = is_array($lokasiooh->deskripsi_lokasi) ? ($lokasiooh->deskripsi_lokasi[app()->getLocale()] ?? $lokasiooh->deskripsi_lokasi['id'] ?? '') : $lokasiooh->deskripsi_lokasi;
        return view('services.ooh-detail', compact('lokasiooh'));
    }
        // $lokasiooh = \App\Models\Lokasiooh::find($slug);
        
        // if (!$lokasiooh) {
        //     abort(404);
        // }

        // // Ensure translations are handled if needed, though view can also handle it
        // $lokasiooh->nama = is_array($lokasiooh->nama) ? ($lokasiooh->nama[app()->getLocale()] ?? $lokasiooh->nama['id'] ?? '') : $lokasiooh->nama;
        // $lokasiooh->deskripsi_lokasi = is_array($lokasiooh->deskripsi_lokasi) ? ($lokasiooh->deskripsi_lokasi[app()->getLocale()] ?? $lokasiooh->deskripsi_lokasi['id'] ?? '') : $lokasiooh->deskripsi_lokasi;

        // return view('services.ooh-detail', compact('lokasiooh'));
    

    public function showDoohDetail($wilayah,$slug)
    {
        $lokasi = \App\Models\Lokasi::where('slug', $slug)->firstOrFail();
        
        if (!$lokasi) {
            abort(404);
        }

        // Ensure translations are handled if needed, though view can also handle it
        $lokasi->nama = is_array($lokasi->nama) ? ($lokasi->nama[app()->getLocale()] ?? $lokasi->nama['id'] ?? '') : $lokasi->nama;
        $lokasi->deskripsi_lokasi = is_array($lokasi->deskripsi_lokasi) ? ($lokasi->deskripsi_lokasi[app()->getLocale()] ?? $lokasi->deskripsi_lokasi['id'] ?? '') : $lokasi->deskripsi_lokasi;

        return view('services.dooh-detail', compact('lokasi'));
    }

    public function showBrand(Request $request)
    {
        $brands = \App\Models\Brand::all();
        
        // Add dummy data if table is empty
        if ($brands->isEmpty()) {
            $brands = collect([
                (object)[
                    'id' => 1,
                    'tab_title' => 'Marathons',
                    'nama_brand' => 'Marathon Event',
                    'judul' => 'Participant Arrangement for Marathons',
                    'deskripsi' => '<p>Comprehensive crowd control, participant tagging, and event synchronization for large-scale outdoor events. We ensure your participants have a safe and well-organized experience.</p>',
                    'gambar' => 'dummy_marathon.jpg',
                    'detail' => [
                        [
                            'title' => 'Crowd Control',
                            'description' => 'Professional crowd management.',
                            'image_url' => 'dummy_crowd.jpg'
                        ],
                        [
                            'title' => 'Synchronization',
                            'description' => 'Perfect timing for all runners.',
                            'image_url' => 'dummy_sync.jpg'
                        ]
                    ]
                ],
                (object)[
                    'id' => 2,
                    'tab_title' => 'Exhibitions',
                    'nama_brand' => 'Tech Expo',
                    'judul' => 'Tech Exhibition Management',
                    'deskripsi' => '<p>End-to-end management for tech expos and brand showcases. Maximize your brand visibility with our strategic placement and engagement activities.</p>',
                    'gambar' => 'dummy_expo.jpg',
                    'detail' => []
                ]
            ]);
            
            // Temporary fix for asset URLs since these dummy images don't exist in storage
            foreach ($brands as $brand) {
                $brand->gambar = 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?q=80&w=600&auto=format&fit=crop';
                if (!empty($brand->detail)) {
                    foreach ($brand->detail as &$d) {
                        $d['image_url'] = 'https://images.unsplash.com/photo-1542204165-65bf26472b9b?q=80&w=400&auto=format&fit=crop';
                    }
                }
            }
        }
        
        $activeTab = (int) $request->query('tab', 0); // default 0 kalau nggak ada query
        
        return view('pages.service.brand-activity', compact('brands','activeTab'));
    }

    public function showPhotography()
    {
        $photography = \App\Models\Photography::all();
        return view('pages.PhotoVideo.photovideolist', compact('photography'));
    }

    public function legality()
    {
        $legalities = \App\Models\Legality::where('is_active', true)->orderBy('sort_order')->get();
        return view('pages.legality', compact('legalities'));
    }

    public function portofolio()
    {
        $categories = \App\Models\PortofolioCategory::latest()->get();
        return view('pages.portofolio.index', compact('categories'));
    }

     public function portofolioList(Request $request, $endpoint)
    {
        // 1. Langsung cari berdasarkan kolom endpoint di tabel portofolio_categories
        // Jika tidak ada di database, otomatis langsung 404!
        $category = \App\Models\PortofolioCategory::where('endpoint', $endpoint)->firstOrFail();
        
        $portfolios = \App\Models\Portofolio::where('kategori', $category->id)
            ->with('firstImage')
            ->latest('created_at')
            ->paginate(9);
        $allCategories = \App\Models\PortofolioCategory::all();
        return view('pages.portofolio.list', compact('category', 'portfolios', 'allCategories'));
    }

    
    public function portofolioDetail($endpoint,$slug)
    {
        $event = \App\Models\Portofolio::with(['images', 'category', 'videos'])
        ->where('slug', $slug)
        ->firstOrFail();
        $gallery = $event->images;
        $mainImage = $event->images->first();
        return view('pages.portofolio.detail', compact('event', 'gallery', 'mainImage'));
    }

    public function contact()
    {
        $faqs = \App\Models\Faq::where('is_active', true)->orderBy('sort_order')->get();
        return view('pages.contact', compact('faqs'));
    }

    public function storeContact(Request $request)
    {
        $request->validate([
            'name' => 'required|min:3',
            'phone' => 'required|numeric',
            'email' => 'required|email',
            'subject' => 'nullable|string',
            'message' => 'required',
            'g-recaptcha-response' => 'required|captcha',
        ], [
            'name.required' => 'Kolom nama wajib diisi.',
            'name.min' => 'Kolom nama minimal 3 inputan karakter.',
            'phone.required' => 'Kolom nomor telepon wajib diisi.',
            'phone.numeric' => 'Kolom nomor telepon wajib diisi dengan angka tanpa spasi atau karakter lain.',
            'email.required' => 'Kolom email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'message.required' => 'Kolom pesan wajib diisi.',
            'g-recaptcha-response.required' => 'Harap selesaikan reCAPTCHA.',
            'g-recaptcha-response.captcha' => 'reCAPTCHA tidak valid, harap coba lagi.',
        ]);

        $pesan = new Pesan();
        $pesan->nama = $request->name;
        $pesan->nomor_telepon = $request->phone;
        $pesan->email = $request->email;
        $pesan->subject = $request->subject;
        $pesan->pesan = $request->message;
        $pesan->save();

        return redirect()->route('contact')->with('success', 'Kamu berhasil mengirimkan pesan!');
    }
}