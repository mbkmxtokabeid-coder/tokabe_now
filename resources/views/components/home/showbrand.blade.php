@props(['brands' => collect([]), 'activeTab' => 0, 'service' => null])

<style>
    .hide-scrollbar::-webkit-scrollbar {
        display: none;
    }
    .hide-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
    .showbrand-card {
        transition: transform 0.3s ease-out, box-shadow 0.3s ease-out;
    }
    .showbrand-card .showbrand-card-img {
        transition: transform 0.7s ease;
    }
    .showbrand-card .showbrand-card-title-clamped {
        min-height: 3.5rem;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .showbrand-card .showbrand-card-desc {
        min-height: 4.5rem;
        max-height: 4.5rem;
        overflow: hidden;
        transition: max-height 0.55s ease-in-out;
        -webkit-mask-image: linear-gradient(to bottom, black 50%, transparent 100%);
        mask-image: linear-gradient(to bottom, black 50%, transparent 100%);
    }
    @media (any-hover: hover) {
        .showbrand-card:hover {
            transform: translateY(-0.5rem);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        .showbrand-card:hover .showbrand-card-img {
            transform: scale(1.1);
        }
        .showbrand-card:hover .showbrand-card-title-clamped {
            display: block;
            -webkit-line-clamp: unset;
            overflow: visible;
        }
        .showbrand-card:hover .showbrand-card-desc {
            max-height: 450px;
            -webkit-mask-image: none;
            mask-image: none;
        }
    }
    .showbrand-card.is-expanded {
        transform: translateY(-0.5rem);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    }
    .showbrand-card.is-expanded .showbrand-card-img {
        transform: scale(1.1);
    }
    .showbrand-card.is-expanded .showbrand-card-title-clamped {
        display: block;
        -webkit-line-clamp: unset;
        overflow: visible;
    }
    .showbrand-card.is-expanded .showbrand-card-desc {
        max-height: 450px;
        -webkit-mask-image: none;
        mask-image: none;
    }
</style>

<!-- Tabs -->
<div class="flex flex-nowrap md:flex-wrap overflow-x-auto md:justify-center gap-3 md:gap-4 mb-8 md:mb-12 pb-4 md:pb-0 px-4 md:px-0 snap-x hide-scrollbar">
    @foreach ($brands as $brand)
    @php
        $rawTabTitle = $brand->tab_title ?? '';
        $tabTitle = is_array($rawTabTitle)
            ? (($rawTabTitle[app()->getLocale()] ?? '') ?: ($rawTabTitle['en'] ?? '') ?: ($rawTabTitle['id'] ?? '') ?: collect($rawTabTitle)->first() ?? '')
            : ($rawTabTitle ?: (method_exists($brand, 'getRawOriginal') ? $brand->getRawOriginal('tab_title') : 'Brand'));
    @endphp
        <button type="button" 
            class="btn-tab shrink-0 snap-center whitespace-nowrap px-5 md:px-6 py-2.5 md:py-3 rounded-full font-bold text-xs md:text-sm tracking-widest uppercase transition-all duration-300 {{ $activeTab == $loop->index ? 'bg-gradient-to-r from-[#8B5E3C] to-[#A0522D] text-white shadow-lg' : 'bg-white text-gray-500 shadow hover:bg-gray-50' }}"
            data-tab="{{ $loop->index }}" 
            onclick="switchTab({{ $loop->index }})">
            {{ $tabTitle }}
        </button>
    @endforeach
</div>

<!-- Content -->
<div class="service-contents">
    @foreach ($brands as $brand)    
    @php
        $rawJudul = $brand->judul ?? '';
        $judul = is_array($rawJudul)
            ? (($rawJudul[app()->getLocale()] ?? '') ?: ($rawJudul['en'] ?? '') ?: ($rawJudul['id'] ?? '') ?: collect($rawJudul)->first() ?? '')
            : ($rawJudul ?: (method_exists($brand, 'getRawOriginal') ? $brand->getRawOriginal('judul') : ''));

        $rawDeskripsi = $brand->deskripsi ?? '';
        $deskripsi = is_array($rawDeskripsi)
            ? (($rawDeskripsi[app()->getLocale()] ?? '') ?: ($rawDeskripsi['en'] ?? '') ?: ($rawDeskripsi['id'] ?? '') ?: collect($rawDeskripsi)->first() ?? '')
            : ($rawDeskripsi ?: (method_exists($brand, 'getRawOriginal') ? $brand->getRawOriginal('deskripsi') : ''));

        $hasMain = isset($brand->has_main) ? $brand->has_main : (!empty($judul) || !empty($deskripsi) || !empty($brand->gambar));
    @endphp
    <div class="service-content {{ $activeTab == $loop->index ? '' : 'hidden' }}" data-content="{{ $loop->index }}">
        @if ($hasMain)
        <div class="bg-gradient-to-br from-[#2C1A0E] via-[#3D2514] to-[#2C1A0E] rounded-3xl shadow-2xl overflow-hidden border border-white/10 max-w-5xl mx-auto">
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-0 items-center">
                <!-- Image (Gambarnya dulu di atas pada tablet & mobile) -->
                <div class="relative w-full xl:h-full flex items-center justify-center p-4 sm:p-6 md:p-8">
                    <!-- Clean Frame matching calendar image aspect ratio (never cropped) -->
                    <div class="w-full max-w-[480px] sm:max-w-[540px] md:max-w-[600px] xl:max-w-[460px] rounded-2xl overflow-hidden bg-[#F0F4F7] flex items-center justify-center border border-white/10" style="aspect-ratio: 655/481;">
                        <img src="{{ Str::startsWith($brand->gambar, 'http') ? $brand->gambar : asset('storage/image_brand/' . $brand->gambar) }}" 
                            alt="{{ \App\Helpers\SeoHelper::getImageAlt('brand', $brand->judul ?? $brand->nama_brand ?? 'Brand Activity') }}"
                            class="w-full h-full object-cover transition-transform duration-700 hover:scale-105" 
                            loading="lazy">
                    </div>
                </div>
                <!-- Text (Teksnya di bawah pada tablet & mobile) -->
                <div class="p-6 sm:p-8 md:p-10 xl:p-12 flex flex-col justify-center">
                    <h2 class="text-2xl sm:text-3xl font-black text-white mb-4 sm:mb-6 uppercase tracking-tight">
                        {{ $judul }}
                    </h2>
                    <div class="prose prose-base md:prose-lg prose-invert text-gray-300 font-light leading-relaxed mb-6 md:mb-8">
                        {!! $deskripsi !!}
                    </div>
                    <div>
                        <a href="https://wa.me/6281122334455?text=Hello,%20I%20am%20interested%20in%20Brand%20Activity:%20{{ urlencode($judul) }}" class="inline-flex items-center justify-center px-6 sm:px-8 py-3.5 sm:py-4 bg-gradient-to-r from-[#C8902A] via-[#F0C97A] to-[#C8902A] hover:from-[#F0C97A] hover:to-[#C8902A] text-[#1F1611] border-0 text-sm sm:text-base font-bold rounded-full shadow-[0_0_20px_rgba(212,165,105,0.4)] hover:shadow-[0_0_35px_rgba(240,201,122,0.6)] transform hover:-translate-y-1 transition-all duration-300">
                            {{ __('Get Now') }} <i class="fa-solid fa-arrow-right ml-2 mt-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Additional Details -->
        @if (isset($brand->detail) && !empty($brand->detail))
        <div class="{{ $hasMain ? 'mt-16' : 'mt-4' }} flex flex-col md:flex-row gap-8 max-w-4xl mx-auto items-start">
            <!-- Left Column -->
            <div class="w-full md:w-1/2 flex flex-col gap-8">
                @foreach ($brand->detail as $d)
                @if($loop->odd)
                @php
                    $dTitle = is_array($d['title'] ?? '') ? (($d['title'][app()->getLocale()] ?? '') ?: ($d['title']['en'] ?? '') ?: ($d['title']['id'] ?? '')) : ($d['title'] ?? '');
                    $dDesc = is_array($d['description'] ?? '') ? (($d['description'][app()->getLocale()] ?? '') ?: ($d['description']['en'] ?? '') ?: ($d['description']['id'] ?? '')) : ($d['description'] ?? '');
                    $isCover = ($d['image_fit'] ?? 'contain') === 'cover';
                @endphp
                <div class="w-full">
                    <!-- Actual interactive card -->
                    <div onclick="if (!window.matchMedia('(any-hover: hover)').matches) this.classList.toggle('is-expanded')"
                         class="showbrand-card relative w-full bg-gradient-to-br from-[#2C1A0E] via-[#3D2514] to-[#2C1A0E] rounded-3xl shadow-xl overflow-hidden border border-white/10 cursor-pointer flex flex-col">
                        <div class="aspect-[2.3/1] overflow-hidden relative shrink-0 {{ $isCover ? 'bg-[#2C1A0E]' : 'bg-white' }}">
                            <!-- Premium Skeleton Loader -->
                            <div class="absolute inset-0 bg-gradient-to-br from-[#3E2718] to-[#2C1A0E] flex items-center justify-center skeleton-loader" style="z-index: 1;">
                                <div class="absolute inset-0 bg-black/20 animate-pulse"></div>
                                <div class="relative flex flex-col items-center gap-3 animate-pulse">
                                    <i class="fas fa-image text-[#D4A574]/30 text-3xl"></i>
                                    <div class="h-1.5 w-16 bg-[#D4A574]/20 rounded-full"></div>
                                </div>
                            </div>
                            <img src="{{ Str::startsWith($d['image_url'], 'http') ? $d['image_url'] : asset('storage/image_brand_details/' . $d['image_url']) }}"
                                class="showbrand-card-img w-full h-full {{ $isCover ? 'object-cover' : 'object-contain' }} relative" style="z-index: 2;"
                                onload="this.previousElementSibling.style.opacity='0'" loading="lazy"
                                alt="{{ \App\Helpers\SeoHelper::getImageAlt('brand', $dTitle ?: 'Brand Activity Detail') }}">
                        </div>
                        <div class="p-6 text-center flex flex-col flex-1">
                            @if($hasMain)
                                <h3 class="{{ $isCover ? 'showbrand-card-title-clamped' : '' }} text-xl font-bold text-white mb-2 uppercase tracking-tight leading-snug">{{ $dTitle }}</h3>
                            @else
                                <h2 class="{{ $isCover ? 'showbrand-card-title-clamped' : '' }} text-xl font-bold text-white mb-2 uppercase tracking-tight leading-snug">{{ $dTitle }}</h2>
                            @endif
                            <div class="showbrand-card-desc relative">
                                <p class="text-gray-300 font-light pb-2">{{ $dDesc }}</p>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
                @endforeach
            </div>
            
            <!-- Right Column -->
            <div class="w-full md:w-1/2 flex flex-col gap-8">
                @foreach ($brand->detail as $d)
                @if($loop->even)
                @php
                    $dTitle = is_array($d['title'] ?? '') ? (($d['title'][app()->getLocale()] ?? '') ?: ($d['title']['en'] ?? '') ?: ($d['title']['id'] ?? '')) : ($d['title'] ?? '');
                    $dDesc = is_array($d['description'] ?? '') ? (($d['description'][app()->getLocale()] ?? '') ?: ($d['description']['en'] ?? '') ?: ($d['description']['id'] ?? '')) : ($d['description'] ?? '');
                    $isCover = ($d['image_fit'] ?? 'contain') === 'cover';
                @endphp
                <div class="w-full">
                    <!-- Actual interactive card -->
                    <div onclick="if (!window.matchMedia('(any-hover: hover)').matches) this.classList.toggle('is-expanded')"
                         class="showbrand-card relative w-full bg-gradient-to-br from-[#2C1A0E] via-[#3D2514] to-[#2C1A0E] rounded-3xl shadow-xl overflow-hidden border border-white/10 cursor-pointer flex flex-col">
                        <div class="aspect-[2.3/1] overflow-hidden relative shrink-0 {{ $isCover ? 'bg-[#2C1A0E]' : 'bg-white' }}">
                            <!-- Premium Skeleton Loader -->
                            <div class="absolute inset-0 bg-gradient-to-br from-[#3E2718] to-[#2C1A0E] flex items-center justify-center skeleton-loader" style="z-index: 1;">
                                <div class="absolute inset-0 bg-black/20 animate-pulse"></div>
                                <div class="relative flex flex-col items-center gap-3 animate-pulse">
                                    <i class="fas fa-image text-[#D4A574]/30 text-3xl"></i>
                                    <div class="h-1.5 w-16 bg-[#D4A574]/20 rounded-full"></div>
                                </div>
                            </div>
                            <img src="{{ Str::startsWith($d['image_url'], 'http') ? $d['image_url'] : asset('storage/image_brand_details/' . $d['image_url']) }}"
                                class="showbrand-card-img w-full h-full {{ $isCover ? 'object-cover' : 'object-contain' }} relative" style="z-index: 2;"
                                onload="this.previousElementSibling.style.opacity='0'" loading="lazy"
                                alt="{{ \App\Helpers\SeoHelper::getImageAlt('brand', $dTitle ?: 'Brand Activity Detail') }}">
                        </div>
                        <div class="p-6 text-center flex flex-col flex-1">
                            @if($hasMain)
                                <h3 class="{{ $isCover ? 'showbrand-card-title-clamped' : '' }} text-xl font-bold text-white mb-2 uppercase tracking-tight leading-snug">{{ $dTitle }}</h3>
                            @else
                                <h2 class="{{ $isCover ? 'showbrand-card-title-clamped' : '' }} text-xl font-bold text-white mb-2 uppercase tracking-tight leading-snug">{{ $dTitle }}</h2>
                            @endif
                            <div class="showbrand-card-desc relative">
                                <p class="text-gray-300 font-light pb-2">{{ $dDesc }}</p>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
                @endforeach
            </div>
        </div>
        @elseif (!$hasMain && !empty($brand->is_ooh_priority))
        <div class="mt-4 max-w-2xl mx-auto text-center bg-gradient-to-br from-[#2C1A0E] via-[#3D2514] to-[#2C1A0E] rounded-3xl border border-white/10 p-10 shadow-xl">
            <i class="fa-solid fa-map-location-dot text-3xl text-[#D4A574]/60 mb-3"></i>
            <p class="text-gray-300 text-sm sm:text-base mb-5">
                {{ __('Belum ada lokasi OOH unggulan yang dipilih untuk provinsi ini.') }}
            </p>
            @if(!empty($brand->empty_url))
            <a href="{{ $brand->empty_url }}" class="inline-flex items-center justify-center px-6 py-3 bg-gradient-to-r from-[#C8902A] via-[#F0C97A] to-[#C8902A] text-[#1F1611] text-xs sm:text-sm font-bold uppercase tracking-wider rounded-full shadow-lg hover:scale-105 transition-transform">
                <i class="fa-solid fa-location-dot mr-2"></i>
                {{ __('Lihat Lokasi OOH') }}
            </a>
            @endif
        </div>
        @endif

        @php
            $portfolioUrl = $brand->portfolio_url ?? route('portofolio');
            $portfolioBtnLabel = app()->getLocale() === 'id' ? 'Lihat Portofolio' : 'View Portfolio';
        @endphp

        <!-- Portfolio CTA Button Below Small Cards -->
        <div class="mt-10 sm:mt-12 flex justify-center max-w-4xl mx-auto px-2 sm:px-0">
            <a href="{{ $portfolioUrl }}"
               class="inline-flex items-center justify-center w-full sm:w-auto sm:min-w-[240px] px-6 sm:px-10 py-3.5 sm:py-4 bg-gradient-to-r from-[#C8902A] via-[#F0C97A] to-[#C8902A] hover:from-[#F0C97A] hover:to-[#C8902A] text-[#1F1611] border-0 text-sm sm:text-base font-bold rounded-full shadow-[0_0_20px_rgba(212,165,105,0.45)] hover:shadow-[0_0_35px_rgba(240,201,122,0.7)] transform hover:-translate-y-1 transition-all duration-300 text-center">
                <span>{{ $portfolioBtnLabel }}</span>
            </a>
        </div>
    </div>
    @endforeach
</div>

<script>
    if (typeof switchTab !== 'function') {
        function switchTab(tabIndex) {
            document.querySelectorAll('.btn-tab').forEach(btn => {
                btn.classList.remove('bg-gradient-to-r', 'from-[#8B5E3C]', 'to-[#A0522D]', 'text-white', 'shadow-lg');
                btn.classList.add('bg-white', 'text-gray-500', 'shadow', 'hover:bg-gray-50');
                if (parseInt(btn.dataset.tab) === tabIndex) {
                    btn.classList.add('bg-gradient-to-r', 'from-[#8B5E3C]', 'to-[#A0522D]', 'text-white', 'shadow-lg');
                    btn.classList.remove('bg-white', 'text-gray-500', 'shadow', 'hover:bg-gray-50');
                }
            });

            document.querySelectorAll('.service-content').forEach(content => {
                content.classList.add('hidden');
                if (parseInt(content.dataset.content) === tabIndex) {
                    content.classList.remove('hidden');
                }
            });

            history.pushState(null, null, `?tab=${tabIndex}`);
        }
    }
</script>
