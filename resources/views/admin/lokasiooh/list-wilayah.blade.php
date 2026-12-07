@extends ('admin.template')
@section('content')
    @if (session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: {!! json_encode(session('success')) !!},
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'OK'
                });
            });
        </script>
    @endif

    @if (session('delete'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil Hapus',
                    text: {!! json_encode(session('delete') ?? session('success')) !!},
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'OK'
                });
            });
        </script>
    @endif

    <style>
        .province-card {
            background-color: #ffffff;
            border-radius: 16px;
            padding: 22px 18px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border: 1px solid #eef2f7;
            transition: all 0.25s ease-in-out;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .province-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 24px rgba(0, 123, 255, 0.14);
            border-color: #cfe2ff;
        }
        .province-card .province-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: #e8f2ff;
            color: #0d6efd;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            margin-bottom: 12px;
        }
        .province-card h5 {
            font-size: 1.05rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 6px;
        }
        .province-card .ooh-count {
            font-size: 1.45rem;
            font-weight: 800;
            color: #111827;
            line-height: 1.2;
            margin-bottom: 4px;
        }
        .province-card .wilayah-meta {
            font-size: 0.8rem;
            color: #6b7280;
            margin-bottom: 10px;
        }
        .province-card .priority-pill {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .province-card .priority-pill.has-priority {
            background-color: #d1fae5;
            color: #065f46;
        }
        .province-card .priority-pill.no-priority {
            background-color: #f3f4f6;
            color: #6b7280;
        }
    </style>

    <section class="pcoded-main-container">
        <div class="pcoded-wrapper">
            <div class="pcoded-content">
                <div class="pcoded-inner-content">
                    <div class="main-body">
                        <div class="page-wrapper">
                            <!-- [ breadcrumb ] start -->
                            <div class="page-header">
                                <div class="page-block">
                                    <div class="row align-items-center">
                                        <div class="col-md-12">
                                            <div class="page-header-title">
                                                <h3 class="m-b-10">Tokabe Billboard List</h3>
                                            </div>
                                            <ul class="breadcrumb">
                                                <li class="breadcrumb-item"><a href="/admin">
                                                        <i class="feather icon-home"></i></a></li>
                                                <li class="breadcrumb-item"><a href="#!">Billboard List (Provinsi)</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="container-fluid mt-3">
                                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 bg-white rounded-3 shadow-sm border-0 p-3">
                                    <div>
                                        <h4 class="mb-1">OOH Billboard List — Filter Provinsi</h4>
                                        <small class="text-muted">
                                            {{ $provinces->count() }} Provinsi &bull; {{ $totalOoh }} Total Lokasi OOH &bull; Pilih provinsi untuk melihat wilayah &amp; mengatur Priority (maks. {{ $maxPriority }} OOH per provinsi untuk Layanan Service OOH)
                                        </small>
                                    </div>
                                    <a href="{{ route('create-OOH') }}" class="btn btn-primary">
                                        <i class="feather icon-plus me-1"></i> Add New OOH Billboard
                                    </a>
                                </div>

                                <div class="row g-4">
                                    @forelse ($provinces as $province)
                                        <div class="col-6 col-sm-6 col-md-4 col-lg-2-4">
                                            <a href="{{ route('provinsi-list-ooh', ['provinsi' => $province->provinsi]) }}"
                                                class="card-link d-block h-100"
                                                title="Wilayah: {{ $province->wilayah_names->implode(', ') }}">
                                                <div class="province-card">
                                                    <div class="province-icon">
                                                        <i class="fas fa-map-marker-alt"></i>
                                                    </div>
                                                    <h5>{{ $province->provinsi }}</h5>
                                                    <div class="ooh-count">{{ $province->jumlah }}</div>
                                                    <div class="wilayah-meta">
                                                        {{ $province->jumlah_wilayah }} Wilayah
                                                    </div>
                                                    <span class="priority-pill {{ $province->jumlah_priority > 0 ? 'has-priority' : 'no-priority' }}">
                                                        <i class="fas fa-star"></i>
                                                        Priority: {{ $province->jumlah_priority }} / {{ $maxPriority }}
                                                    </span>
                                                </div>
                                            </a>
                                        </div>
                                    @empty
                                        <div class="col-12">
                                            <div class="card p-5 text-center">
                                                <p class="text-muted mb-0">Belum ada data lokasi OOH.</p>
                                            </div>
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
