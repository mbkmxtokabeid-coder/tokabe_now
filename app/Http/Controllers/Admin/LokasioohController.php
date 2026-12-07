<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Service;
use App\Models\Lokasi;
use App\Models\Lokasiooh;
use App\Models\Heroe;
use Illuminate\Support\Facades\DB;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class LokasioohController extends Controller
{
    public const MAX_PRIORITY_PER_PROVINCE = 6;

    public const PROVINCE_ORDER = [
        'Aceh',
        'Sumatera Utara',
        'Sumatera Barat',
        'Riau',
        'Kepulauan Riau',
        'Bengkulu',
        'Jambi',
        'Sumatera Selatan',
        'Bangka Belitung',
        'Lampung',
    ];

    public function index($wilayah)
    {
        $first = Lokasiooh::whereRaw('LOWER(TRIM(wilayah)) = ?', [strtolower(trim($wilayah))])->first();
        if ($first && !empty($first->provinsi)) {
            return redirect()->route('provinsi-list-ooh', [
                'provinsi' => trim($first->provinsi),
                'wilayah' => trim($first->wilayah),
            ]);
        }

        return redirect()->route('wilayah-list-ooh');
    }

    public function byProvinsi(Request $request, $provinsi)
    {
        $provinsiParam = trim(urldecode($provinsi));

        $lokasiooh = Lokasiooh::whereRaw('LOWER(TRIM(provinsi)) = ?', [strtolower($provinsiParam)])
            ->orderByDesc('is_priority')
            ->orderByRaw('CASE WHEN priority_order IS NULL THEN 999 ELSE priority_order END ASC')
            ->orderBy('wilayah')
            ->orderByDesc('id')
            ->get();

        $provinsiDisplay = $lokasiooh->first()?->provinsi
            ? trim($lokasiooh->first()->provinsi)
            : $provinsiParam;

        $wilayahList = $lokasiooh
            ->groupBy(fn ($item) => strtolower(trim((string) $item->wilayah)))
            ->map(function ($group) {
                $label = trim((string) ($group->first()->wilayah ?? ''));
                return (object) [
                    'wilayah' => $label !== '' ? $label : 'Lainnya',
                    'jumlah' => $group->count(),
                    'priority_count' => $group->where('is_priority', true)->count(),
                ];
            })
            ->sortBy('wilayah', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $priorityCount = $lokasiooh->where('is_priority', true)->count();
        $maxPriority = self::MAX_PRIORITY_PER_PROVINCE;
        $selectedWilayah = trim((string) $request->query('wilayah', ''));

        return view('admin.lokasiooh.index', compact(
            'lokasiooh',
            'provinsiDisplay',
            'wilayahList',
            'priorityCount',
            'maxPriority',
            'selectedWilayah'
        ));
    }

    /**
     * Re-sequence priority_order (1..N) for all active priority items in a province.
     * Returns an associative array of [id => priority_order].
     */
    private function normalizeProvincePriorityOrder(string $provinsi): array
    {
        $provinsiKey = strtolower(trim($provinsi));
        if ($provinsiKey === '') {
            return [];
        }

        $items = Lokasiooh::whereRaw('LOWER(TRIM(provinsi)) = ?', [$provinsiKey])
            ->where('is_priority', true)
            ->orderByRaw('CASE WHEN priority_order IS NULL THEN 999 ELSE priority_order END ASC')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        $orders = [];
        $rank = 1;
        foreach ($items as $item) {
            if ((int) $item->priority_order !== $rank) {
                $item->priority_order = $rank;
                $item->save();
            }
            $orders[$item->id] = $rank;
            $rank++;
        }

        // Ensure non-priority rows in this province have null priority_order
        Lokasiooh::whereRaw('LOWER(TRIM(provinsi)) = ?', [$provinsiKey])
            ->where('is_priority', false)
            ->whereNotNull('priority_order')
            ->update(['priority_order' => null]);

        return $orders;
    }

    public function togglePriority(Request $request, $id)
    {
        $maxPriority = self::MAX_PRIORITY_PER_PROVINCE;

        $result = DB::transaction(function () use ($request, $id, $maxPriority) {
            $lokasiooh = Lokasiooh::lockForUpdate()->findOrFail($id);
            $provinsiKey = strtolower(trim((string) $lokasiooh->provinsi));

            $targetState = $request->has('is_priority')
                ? filter_var($request->input('is_priority'), FILTER_VALIDATE_BOOLEAN)
                : !$lokasiooh->is_priority;

            if ($targetState) {
                $existingPriorities = Lokasiooh::whereRaw('LOWER(TRIM(provinsi)) = ?', [$provinsiKey])
                    ->where('is_priority', true)
                    ->where('id', '!=', $lokasiooh->id)
                    ->lockForUpdate()
                    ->get();

                $currentCount = $existingPriorities->count();

                if ($currentCount >= $maxPriority) {
                    return [
                        'status' => 422,
                        'body' => [
                            'success' => false,
                            'is_priority' => false,
                            'priority_order' => null,
                            'priority_count' => $currentCount,
                            'max_priority' => $maxPriority,
                            'message' => "Maksimal {$maxPriority} item OOH priority untuk provinsi {$lokasiooh->provinsi}. Nonaktifkan salah satu terlebih dahulu.",
                        ],
                    ];
                }

                $maxOrder = (int) ($existingPriorities->max('priority_order') ?? $currentCount);
                $lokasiooh->is_priority = true;
                $lokasiooh->priority_order = $lokasiooh->priority_order ?: ($maxOrder + 1);
                $lokasiooh->save();
            } else {
                $lokasiooh->is_priority = false;
                $lokasiooh->priority_order = null;
                $lokasiooh->save();
            }

            $priorityOrders = $this->normalizeProvincePriorityOrder((string) $lokasiooh->provinsi);
            $newCount = count($priorityOrders);
            $assignedOrder = $priorityOrders[$lokasiooh->id] ?? null;

            return [
                'status' => 200,
                'body' => [
                    'success' => true,
                    'is_priority' => (bool) $lokasiooh->is_priority,
                    'priority_order' => $assignedOrder,
                    'priority_orders' => $priorityOrders,
                    'priority_count' => $newCount,
                    'max_priority' => $maxPriority,
                    'message' => $targetState
                        ? "Lokasi OOH diaktifkan sebagai Priority #{$assignedOrder} ({$newCount}/{$maxPriority})."
                        : "Lokasi OOH dinonaktifkan dari Priority ({$newCount}/{$maxPriority}).",
                ],
            ];
        });

        return response()->json($result['body'], $result['status']);
    }

    public function edit($id)
    {
        $lokasiooh = Lokasiooh::findOrFail($id);
        return view('admin.lokasiooh.update-lokasiooh', compact('lokasiooh'));
    }

    public function wilayah()
    {
        $rows = Lokasiooh::select('provinsi', 'wilayah', 'is_priority')->get();

        $grouped = $rows
            ->filter(fn ($row) => trim((string) $row->provinsi) !== '')
            ->groupBy(fn ($row) => strtolower(trim((string) $row->provinsi)))
            ->map(function ($items) {
                $provinsiName = trim((string) $items->first()->provinsi);
                $wilayahNames = $items
                    ->map(fn ($i) => trim((string) $i->wilayah))
                    ->filter()
                    ->unique(fn ($w) => strtolower($w))
                    ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                    ->values();

                return (object) [
                    'provinsi' => $provinsiName,
                    'jumlah' => $items->count(),
                    'jumlah_wilayah' => $wilayahNames->count(),
                    'jumlah_priority' => $items->where('is_priority', true)->count(),
                    'wilayah_names' => $wilayahNames,
                ];
            });

        $orderLookup = array_flip(array_map('strtolower', self::PROVINCE_ORDER));

        $provinces = $grouped->sortBy(function ($item) use ($orderLookup) {
            $key = strtolower($item->provinsi);
            return isset($orderLookup[$key]) ? sprintf('%03d', $orderLookup[$key]) : '999_' . $key;
        })->values();

        $maxPriority = self::MAX_PRIORITY_PER_PROVINCE;
        $totalOoh = $rows->count();

        return view('admin.lokasiooh.list-wilayah', compact('provinces', 'maxPriority', 'totalOoh'));
    }

    public function create()
    {
        $lokasioohs = new Lokasiooh(); 
        return view('admin.lokasiooh.create-lokasiooh', compact('lokasioohs'));
    }

    public function createLokasiooh(Request $request)
    {
        $request->validate([
            'nama_id' => 'required|min:3',
            'nama_en' => 'required|min:3',
            'deskripsi_lokasi_id' => 'required|min:10',
            'deskripsi_lokasi_en' => 'required|min:10',
            'koordinat' => 'required',
            'media' => 'required',
            'size' => 'required',
            'type' => 'required|in:Horizontal,Vertical',
            'motor' => 'nullable|string|max:255',
            'mobil' => 'nullable|string|max:255',
            'daily_total_traffic' => 'nullable|string|max:255',
            'wilayah' => 'required',
            'lighting' => 'required',
            'provinsi' => 'required',
            'gambar' => 'required|image|max:10240',
        ]);

        if ($request->status === 'Aktif') {
            $activeCount = Lokasiooh::where('status', 'Aktif')->count();
            if ($activeCount >= 3) {
                return redirect()->back()->withInput()->with('error', 'Maksimal 3 lokasi OOH yang dapat diaktifkan untuk ditampilkan di halaman beranda.');
            }
        }

        $isPriority = $request->boolean('is_priority');
        $nextPriorityOrder = null;
        if ($isPriority) {
            $provinsiKey = strtolower(trim((string) $request->provinsi));
            $priorityCount = Lokasiooh::whereRaw('LOWER(TRIM(provinsi)) = ?', [$provinsiKey])
                ->where('is_priority', true)
                ->count();
            if ($priorityCount >= self::MAX_PRIORITY_PER_PROVINCE) {
                return redirect()->back()->withInput()->with('error', 'Maksimal ' . self::MAX_PRIORITY_PER_PROVINCE . ' lokasi OOH priority per provinsi untuk halaman Layanan Service OOH.');
            }
            $maxOrder = (int) (Lokasiooh::whereRaw('LOWER(TRIM(provinsi)) = ?', [$provinsiKey])
                ->where('is_priority', true)
                ->max('priority_order') ?? $priorityCount);
            $nextPriorityOrder = $maxOrder + 1;
        }

        $lokasiooh = new Lokasiooh();
        
        $lokasiooh->nama = [
            'id' => $request->nama_id,
            'en' => $request->nama_en
        ];
        $lokasiooh->deskripsi_lokasi = [
            'id' => $request->deskripsi_lokasi_id,
            'en' => $request->deskripsi_lokasi_en
        ];

        $lokasiooh->koordinat = $request->koordinat;
        $lokasiooh->wilayah = trim($request->wilayah);
        $lokasiooh->provinsi = trim($request->provinsi);
        $lokasiooh->media = $request->media;
        $lokasiooh->size = $request->size;
        $lokasiooh->type = $request->type;
        [$lokasiooh->motor, $lokasiooh->mobil, $lokasiooh->daily_total_traffic] = $this->resolveTrafficProportion($request);
        $lokasiooh->lighting = $request->lighting;
        $lokasiooh->status = $request->status ?? 'Tidak aktif';
        $lokasiooh->is_priority = $isPriority;
        $lokasiooh->priority_order = $nextPriorityOrder;
        $lokasiooh->availability = $request->availability ?? 'Available';

        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $fileName = uniqid() . '.webp';
            
            // Proses gambar menggunakan Intervention Image v3
            $manager = new ImageManager(new Driver());
            $image = $manager->read($file->getRealPath());
            
            // Resize jika lebar lebih dari 1920px (mencegah gambar raksasa)
            $image->scaleDown(width: 1920);
            
            // Convert ke WebP dengan kualitas 80%
            $encoded = $image->toWebp(80);
            
            // Simpan file ke storage/app/public/image_lokasiooh
            Storage::disk('public')->put('image_lokasiooh/' . $fileName, (string) $encoded);
            
            $lokasiooh->gambar = $fileName;
        }

        $lokasiooh->save();
        if ($isPriority) {
            DB::transaction(fn () => $this->normalizeProvincePriorityOrder((string) $lokasiooh->provinsi));
        }
        \Illuminate\Support\Facades\Cache::forget('homepage_data');
        return redirect()->route('provinsi-list-ooh', ['provinsi' => trim($lokasiooh->provinsi)])->with('success', 'Kamu berhasil menambahkan Lokasi baru!');
    }

    public function updateLokasiooh(Request $request, $id)
    {
        $lokasiooh = Lokasiooh::findOrFail($id);

        $request->validate([
            'nama_id' => 'required|min:3',
            'nama_en' => 'required|min:3',
            'deskripsi_lokasi_id' => 'required|min:10',
            'deskripsi_lokasi_en' => 'required|min:10',
            'koordinat' => 'required',
            'wilayah' => 'required',
            'media' => 'required',
            'size' => 'required',
            'type' => 'required|in:Horizontal,Vertical',
            'motor' => 'nullable|string|max:255',
            'mobil' => 'nullable|string|max:255',
            'daily_total_traffic' => 'nullable|string|max:255',
            'lighting' => 'required',
            'provinsi' => 'required',
            'gambar' => 'nullable|image|max:10240',
        ]);

        if ($request->status === 'Aktif') {
            $activeCount = Lokasiooh::where('status', 'Aktif')->where('id', '!=', $id)->count();
            if ($activeCount >= 3) {
                return redirect()->back()->withInput()->with('error', 'Maksimal 3 lokasi OOH yang dapat diaktifkan untuk ditampilkan di halaman beranda.');
            }
        }

        $oldProvinsi = trim((string) $lokasiooh->provinsi);
        $newProvinsi = trim((string) $request->provinsi);
        $provinsiChanged = strtolower($oldProvinsi) !== strtolower($newProvinsi);
        $wasPriority = (bool) $lokasiooh->is_priority;

        $isPriority = $request->boolean('is_priority');
        $newPriorityOrder = $lokasiooh->priority_order;
        if ($isPriority) {
            $provinsiKey = strtolower($newProvinsi);
            $priorityCount = Lokasiooh::whereRaw('LOWER(TRIM(provinsi)) = ?', [$provinsiKey])
                ->where('is_priority', true)
                ->where('id', '!=', $id)
                ->count();
            if ($priorityCount >= self::MAX_PRIORITY_PER_PROVINCE) {
                return redirect()->back()->withInput()->with('error', 'Maksimal ' . self::MAX_PRIORITY_PER_PROVINCE . ' lokasi OOH priority per provinsi untuk halaman Layanan Service OOH.');
            }
            if (!$wasPriority || $provinsiChanged || !$newPriorityOrder) {
                $maxOrder = (int) (Lokasiooh::whereRaw('LOWER(TRIM(provinsi)) = ?', [$provinsiKey])
                    ->where('is_priority', true)
                    ->where('id', '!=', $id)
                    ->max('priority_order') ?? $priorityCount);
                $newPriorityOrder = $maxOrder + 1;
            }
        } else {
            $newPriorityOrder = null;
        }

        $lokasiooh->nama = [
            'id' => $request->nama_id,
            'en' => $request->nama_en
        ];
        $lokasiooh->deskripsi_lokasi = [
            'id' => $request->deskripsi_lokasi_id,
            'en' => $request->deskripsi_lokasi_en
        ];

        $lokasiooh->koordinat = $request->koordinat;
        $lokasiooh->wilayah = trim($request->wilayah);
        $lokasiooh->media = $request->media;
        $lokasiooh->size = $request->size;
        $lokasiooh->type = $request->type;
        [$lokasiooh->motor, $lokasiooh->mobil, $lokasiooh->daily_total_traffic] = $this->resolveTrafficProportion($request, $lokasiooh);
        $lokasiooh->status = $request->status ?? 'Tidak aktif';
        $lokasiooh->is_priority = $isPriority;
        $lokasiooh->priority_order = $newPriorityOrder;
        $lokasiooh->availability = $request->availability ?? 'Available';
        $lokasiooh->provinsi = $newProvinsi;
        $lokasiooh->lighting = $request->lighting;

        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $fileName = uniqid() . '.webp';

            if ($lokasiooh->gambar) {
                Storage::disk('public')->delete('image_lokasiooh/' . $lokasiooh->gambar);
            }

            // Proses gambar menggunakan Intervention Image v3
            $manager = new ImageManager(new Driver());
            $image = $manager->read($file->getRealPath());
            
            // Resize jika lebar lebih dari 1920px
            $image->scaleDown(width: 1920);
            
            // Convert ke WebP dengan kualitas 80%
            $encoded = $image->toWebp(80);
            
            // Simpan file ke storage/app/public/image_lokasiooh
            Storage::disk('public')->put('image_lokasiooh/' . $fileName, (string) $encoded);
            
            $lokasiooh->gambar = $fileName;
        }

        $lokasiooh->save();
        if ($wasPriority || $isPriority) {
            DB::transaction(function () use ($oldProvinsi, $newProvinsi, $provinsiChanged) {
                if ($provinsiChanged && $oldProvinsi !== '') {
                    $this->normalizeProvincePriorityOrder($oldProvinsi);
                }
                if ($newProvinsi !== '') {
                    $this->normalizeProvincePriorityOrder($newProvinsi);
                }
            });
        }
        \Illuminate\Support\Facades\Cache::forget('homepage_data');
        return redirect()->route('provinsi-list-ooh', ['provinsi' => trim($lokasiooh->provinsi)])->with('success', 'Kamu berhasil meng-update lokasi!');
    }

    public function delete($id)
    {
        $lokasiooh = Lokasiooh::find($id);

        if (!$lokasiooh) {
            return redirect()->back()->with('delete', 'Data lokasi tidak ditemukan.');
        }

        $provinsi = trim((string) $lokasiooh->provinsi);
        $wasPriority = (bool) $lokasiooh->is_priority;

        if ($lokasiooh->gambar && Storage::disk('public')->exists('image_lokasiooh/' . $lokasiooh->gambar)) {
            Storage::disk('public')->delete('image_lokasiooh/' . $lokasiooh->gambar);
        }

        $lokasiooh->delete();
        if ($wasPriority && $provinsi !== '') {
            DB::transaction(fn () => $this->normalizeProvincePriorityOrder($provinsi));
        }
        \Illuminate\Support\Facades\Cache::forget('homepage_data');

        $remainingInProvince = Lokasiooh::whereRaw('LOWER(TRIM(provinsi)) = ?', [strtolower($provinsi)])->exists();

        if ($remainingInProvince && $provinsi !== '') {
            return redirect()->route('provinsi-list-ooh', ['provinsi' => $provinsi])->with('delete', 'Kamu berhasil menghapus lokasi!');
        } else {
            return redirect()->route('wilayah-list-ooh')->with('delete', 'Kamu berhasil menghapus lokasi, dan provinsi tersebut kini kosong!');
        }
    }

    public function show($id)
{
    $lokasiooh = Lokasiooh::findOrFail($id);

    // Kasih pengaman di sini: Cek dulu datanya ada atau nggak
    $service = Service::find(16);
    if ($service) {
        $service->increment('click_count');
    }

    // Sisanya tetap sama
    [$latitude, $longitude] = explode(',', $lokasiooh->koordinat);
    return view('pages.lokasiooh.periklanan', compact('lokasiooh', 'latitude', 'longitude'));
}

    public function showwilayah()
    {
        $wilayah = Lokasiooh::selectRaw('LOWER(wilayah) as wilayah, COUNT(*) as jumlah')
            ->groupBy('wilayah')
            ->get();
        $LokasiOOHCount = Lokasiooh::count();
        return view('pages.lokasiooh.wilayah', compact('wilayah', 'LokasiOOHCount'));
    }

    public function search(Request $request)
    {
        $search = $request->input('search');

        // Untuk pencarian pada kolom JSON (Spatie), Laravel mendukung 'where' langsung
        $lokasiooh = Lokasiooh::where(function ($query) use ($search) {
            $query->where('nama', 'like', "%{$search}%")
                  ->orWhere('deskripsi_lokasi', 'like', "%{$search}%")
                  ->orWhere('wilayah', 'like', "%{$search}%");
        })->get();

        foreach ($lokasiooh as $l) {
            $l->formattedLokasi = substr($l->deskripsi_lokasi, 0, 300) . '...';
        }

        return view('pages.our-locationooh', compact('lokasiooh'));
    }

    public function search2(Request $request)
    {
        $search = $request->input('search');

        if (!$search) {
            return redirect()->back()->with('status', 'error')->with('message', 'Masukkan kata kunci pencarian');
        }

        $lokasioohList = Lokasiooh::where('nama', 'like', "%{$search}%")
            ->orWhere('deskripsi_lokasi', 'like', "%{$search}%")
            ->orWhere('wilayah', 'like', "%{$search}%")
            ->get();

        return view('pages.our-locationooh', compact('lokasioohList', 'search'));
    }

    public function pilihOOH()
    {
        $tampil = Lokasiooh::where('status', 'aktif')->get();
        return view('admin.lokasiooh.index', compact('tampil'));
    }

    /**
     * Hitung otomatis dua arah:
     * 1) Jika Motor/Mobil diisi -> Total Kendaraan Harian = Motor + Mobil
     * 2) Jika Total Kendaraan Harian diisi -> Motor = 80%, Mobil = 20% (tanpa desimal, akurat 100%)
     */
    private function resolveTrafficProportion(Request $request, ?Lokasiooh $existing = null): array
    {
        $totalRaw = trim((string) ($request->daily_total_traffic ?? ''));
        $motorRaw = trim((string) ($request->motor ?? ''));
        $mobilRaw = trim((string) ($request->mobil ?? ''));

        $isTotalEmpty = $totalRaw === '' || $totalRaw === '-';
        $isMotorEmpty = $motorRaw === '' || $motorRaw === '-';
        $isMobilEmpty = $mobilRaw === '' || $mobilRaw === '-';

        $motorOrMobilChanged = $existing
            && ($motorRaw !== trim((string) ($existing->motor ?? '')) || $mobilRaw !== trim((string) ($existing->mobil ?? '')))
            && $totalRaw === trim((string) ($existing->daily_total_traffic ?? ''));

        $totalChanged = $existing
            && $totalRaw !== trim((string) ($existing->daily_total_traffic ?? ''))
            && $motorRaw === trim((string) ($existing->motor ?? ''))
            && $mobilRaw === trim((string) ($existing->mobil ?? ''));

        // Arah 1: Motor atau Mobil diisi/diubah -> Hitung Total = Motor + Mobil
        if ((!$isMotorEmpty || !$isMobilEmpty) && ($isTotalEmpty || $motorOrMobilChanged)) {
            $motorDigits = preg_replace('/[^0-9]/', '', $motorRaw);
            $mobilDigits = preg_replace('/[^0-9]/', '', $mobilRaw);
            $motorNum = $motorDigits !== '' ? (int) $motorDigits : 0;
            $mobilNum = $mobilDigits !== '' ? (int) $mobilDigits : 0;
            $totalNum = $motorNum + $mobilNum;

            if ($totalNum > 0) {
                $useDotSeparator = str_contains($motorRaw, '.') || str_contains($mobilRaw, '.');
                $totalRaw = '± ' . ($useDotSeparator ? number_format($totalNum, 0, ',', '.') : (string) $totalNum);
            }
        }
        // Arah 2: Total diisi/diubah -> Hitung 80% Motor & 20% Mobil
        elseif (!$isTotalEmpty && (($isMotorEmpty && $isMobilEmpty) || $totalChanged)) {
            $digits = preg_replace('/[^0-9]/', '', $totalRaw);
            $totalNum = $digits !== '' ? (int) $digits : 0;

            if ($totalNum > 0) {
                $motorNum = (int) round($totalNum * 0.80);
                $mobilNum = $totalNum - $motorNum;

                $useDotSeparator = str_contains($totalRaw, '.');

                $motorRaw = '± ' . ($useDotSeparator ? number_format($motorNum, 0, ',', '.') : (string) $motorNum);
                $mobilRaw = '± ' . ($useDotSeparator ? number_format($mobilNum, 0, ',', '.') : (string) $mobilNum);
            }
        }

        $ensurePlusMinus = function (string $val): string {
            $val = trim(str_replace('+-', '', $val));
            if ($val === '' || $val === '-') {
                return '';
            }
            $val = ltrim(str_replace('±', '', $val));
            return '± ' . $val;
        };

        $motorRaw = $ensurePlusMinus($motorRaw);
        $mobilRaw = $ensurePlusMinus($mobilRaw);
        $totalRaw = $ensurePlusMinus($totalRaw);

        return [$motorRaw, $mobilRaw, $totalRaw !== '' ? $totalRaw : null];
    }
}