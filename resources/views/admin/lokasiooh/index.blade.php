@extends ('admin.template')
@section('content')

    @if (session('success') || session('update'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: {!! json_encode(session('success') ?? session('update')) !!},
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
                    text: {!! json_encode(session('delete')) !!},
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'OK'
                });
            });
        </script>
    @endif

    <style>
        .wilayah-filter-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        .wilayah-filter-btn {
            border-radius: 999px;
            padding: 6px 14px;
            font-size: 0.84rem;
            font-weight: 600;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #374151;
            transition: all 0.2s ease;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .wilayah-filter-btn:hover {
            border-color: #0d6efd;
            color: #0d6efd;
            background: #eff6ff;
        }
        .wilayah-filter-btn.active {
            background: #0d6efd;
            border-color: #0d6efd;
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(13, 110, 253, 0.25);
        }
        .wilayah-filter-btn .count-badge {
            font-size: 0.72rem;
            padding: 2px 7px;
            border-radius: 999px;
            background: rgba(0, 0, 0, 0.08);
            color: inherit;
        }
        .wilayah-filter-btn.active .count-badge {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }
        .priority-counter-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .priority-counter-badge.is-full {
            background: #fef3c7;
            color: #92400e;
            border-color: #fde68a;
        }
        .priority-switch-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }
        .priority-switch-wrap .form-switch {
            padding-left: 2.5em;
            margin: 0;
        }
        .priority-switch-wrap .form-check-input {
            width: 3em;
            height: 1.5em;
            cursor: pointer;
        }
        .priority-switch-wrap .form-check-input:checked {
            background-color: #198754;
            border-color: #198754;
        }
        .priority-state-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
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
                                                <h3 class="m-b-10">Tokabe Billboard List — {{ $provinsiDisplay }}</h3>
                                            </div>
                                            <ul class="breadcrumb">
                                                <li class="breadcrumb-item"><a href="/admin">
                                                        <i class="feather icon-home"></i></a></li>
                                                <li class="breadcrumb-item"><a href="{{ route('wilayah-list-ooh') }}">Billboard List (Provinsi)</a></li>
                                                <li class="breadcrumb-item"><a href="#!">{{ $provinsiDisplay }}</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="container-fluid mt-3">
                                <div class="row">
                                    <div class="col-sm-12">
                                        <!-- Wilayah Filter Card -->
                                        <div class="card mb-3">
                                            <div class="card-body py-3">
                                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                                    <div>
                                                        <h6 class="mb-0 fw-bold text-dark">
                                                            <i class="fas fa-filter text-primary me-1"></i>
                                                            Filter Wilayah di Provinsi {{ $provinsiDisplay }}
                                                        </h6>
                                                        <small class="text-muted">Klik nama wilayah untuk memfilter daftar OOH di bawah.</small>
                                                    </div>
                                                    <span id="priority-counter-badge"
                                                          class="priority-counter-badge {{ $priorityCount >= $maxPriority ? 'is-full' : '' }}"
                                                          data-max="{{ $maxPriority }}">
                                                        <i class="fas fa-star"></i>
                                                        Priority Service OOH:
                                                        <span id="priority-count-number">{{ $priorityCount }}</span> / {{ $maxPriority }}
                                                    </span>
                                                </div>

                                                <div class="wilayah-filter-wrap mt-2" id="wilayahFilterButtons">
                                                    <button type="button"
                                                            class="wilayah-filter-btn {{ $selectedWilayah === '' ? 'active' : '' }}"
                                                            data-wilayah="">
                                                        <span>Semua Wilayah</span>
                                                        <span class="count-badge">{{ $lokasiooh->count() }}</span>
                                                    </button>

                                                    @foreach ($wilayahList as $w)
                                                        @php
                                                            $isActiveWilayah = strtolower($selectedWilayah) === strtolower($w->wilayah);
                                                        @endphp
                                                        <button type="button"
                                                                class="wilayah-filter-btn {{ $isActiveWilayah ? 'active' : '' }}"
                                                                data-wilayah="{{ strtolower($w->wilayah) }}">
                                                            <span>{{ $w->wilayah }}</span>
                                                            <span class="count-badge">{{ $w->jumlah }}</span>
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>

                                        <!-- OOH Table Card -->
                                        <div class="card">
                                            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                <div>
                                                    <h4 class="mb-0">Daftar OOH — {{ $provinsiDisplay }}</h4>
                                                    <small class="text-muted" id="active-filter-subtitle">
                                                        Menampilkan {{ $selectedWilayah ? 'wilayah ' . $selectedWilayah : 'semua wilayah (' . $lokasiooh->count() . ' lokasi)' }}
                                                    </small>
                                                </div>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <a href="{{ route('wilayah-list-ooh') }}" class="btn btn-outline-secondary">
                                                        <i class="feather icon-arrow-left me-1"></i> Semua Provinsi
                                                    </a>
                                                    <a href="{{ route('create-OOH') }}" class="btn btn-primary">
                                                        <i class="feather icon-plus me-1"></i> Add New OOH Billboard
                                                    </a>
                                                </div>
                                            </div>
                                            <div class="card-body">
                                                <div class="dt-responsive table-responsive">
                                                    <table id="ooh-province-table"
                                                        class="table table-striped table-bordered align-middle">
                                                        <thead>
                                                            <tr>
                                                                <th class="text-center">Priority<br><small class="text-muted fw-normal">(Service OOH)</small></th>
                                                                <th>No</th>
                                                                <th>Nama / Jalan</th>
                                                                <th>Deskripsi Lokasi</th>
                                                                <th>Wilayah</th>
                                                                <th>Detail OOH</th>
                                                                <th>Status &amp; Availability</th>
                                                                <th>Image</th>
                                                                <th>Action</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($lokasiooh as $item)
                                                                @php
                                                                    $namaDisplay = is_array($item->nama)
                                                                        ? ($item->nama['id'] ?? $item->nama['en'] ?? '')
                                                                        : ($item->nama ?: $item->getRawOriginal('nama'));
                                                                    $descDisplay = is_array($item->deskripsi_lokasi)
                                                                        ? ($item->deskripsi_lokasi['id'] ?? $item->deskripsi_lokasi['en'] ?? '')
                                                                        : ($item->deskripsi_lokasi ?: $item->getRawOriginal('deskripsi_lokasi'));
                                                                    $wilayahKey = strtolower(trim((string) $item->wilayah));
                                                                @endphp
                                                                <tr data-wilayah="{{ $wilayahKey }}">
                                                                    <td class="text-center" data-order="{{ $item->is_priority ? ($item->priority_order ?? 99) : 999 }}">
                                                                        <div class="priority-switch-wrap">
                                                                            <div class="form-check form-switch">
                                                                                <input class="form-check-input priority-switch-input"
                                                                                       type="checkbox"
                                                                                       role="switch"
                                                                                       id="prioritySwitch-{{ $item->id }}"
                                                                                       data-id="{{ $item->id }}"
                                                                                       data-url="{{ route('toggle-priority-ooh', $item->id) }}"
                                                                                       {{ $item->is_priority ? 'checked' : '' }}>
                                                                            </div>
                                                                            <span class="priority-state-label {{ $item->is_priority ? 'text-success' : 'text-muted' }}"
                                                                                  id="priorityLabel-{{ $item->id }}">
                                                                                {{ $item->is_priority ? ('Priority #' . ($item->priority_order ?? '')) : 'Off' }}
                                                                            </span>
                                                                        </div>
                                                                    </td>
                                                                    <td>{{ $loop->iteration }}</td>
                                                                    <td style="white-space: normal !important; word-wrap: break-word; min-width: 180px; max-width: 260px;">
                                                                        <strong>{{ $namaDisplay }}</strong>
                                                                    </td>
                                                                    <td style="white-space: normal !important; word-wrap: break-word; min-width: 200px; max-width: 280px;">
                                                                        {{ \Illuminate\Support\Str::limit($descDisplay, 140, '...') }}
                                                                    </td>
                                                                    <td style="white-space: normal !important; word-wrap: break-word; min-width: 110px;">
                                                                        <span class="badge bg-light text-dark border">{{ $item->wilayah }}</span>
                                                                        <div class="small text-muted mt-1">{{ $item->provinsi }}</div>
                                                                    </td>
                                                                    <td style="white-space: normal !important; min-width: 150px; font-size: 0.85em;">
                                                                        <div><strong>Media:</strong> {{ $item->media ?? '-' }}</div>
                                                                        <div><strong>Ukuran:</strong> {{ $item->size ?? '-' }}</div>
                                                                        <div><strong>Tipe:</strong> {{ $item->type ?? '-' }}</div>
                                                                        <div><strong>Lighting:</strong> {{ $item->lighting ?? '-' }}</div>
                                                                    </td>
                                                                    <td style="white-space: normal !important; min-width: 110px;">
                                                                        <div class="mb-1">
                                                                            <small class="text-muted d-block">Beranda:</small>
                                                                            <span class="badge {{ $item->status === 'Aktif' ? 'bg-info' : 'bg-secondary' }}">
                                                                                {{ $item->status ?? 'Tidak aktif' }}
                                                                            </span>
                                                                        </div>
                                                                        <div>
                                                                            @if(($item->availability ?? 'Available') === 'Available')
                                                                                <span style="background-color: #28a745; color: white; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 0.8em; display: inline-block;">Available</span>
                                                                            @else
                                                                                <span style="background-color: #dc3545; color: white; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 0.8em; display: inline-block;">Not Available</span>
                                                                            @endif
                                                                        </div>
                                                                    </td>
                                                                    <td>
                                                                        @if ($item->gambar)
                                                                            <img src="{{ \Illuminate\Support\Str::startsWith($item->gambar, 'http') ? $item->gambar : asset('storage/image_lokasiooh/' . $item->gambar) }}"
                                                                                alt="{{ $namaDisplay }}"
                                                                                style="max-width: 120px; max-height: 90px; object-fit: cover; border-radius: 6px;">
                                                                        @else
                                                                            <span class="text-muted small">No Image</span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="text-nowrap">
                                                                        <a class="btn drp-icon btn-outline-primary"
                                                                            href="{{ route('edit-OOH', $item->id) }}" title="Edit"><i
                                                                                class="feather icon-edit"></i></a>
                                                                        <button class="btn drp-icon btn-outline-danger"
                                                                            type="button" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal-{{ $item->id }}" title="Delete"><i
                                                                                class="feather icon-trash"></i></button>
                                                                        <div class="modal fade" id="confirmDeleteModal-{{ $item->id }}"
                                                                            tabindex="-1"
                                                                            aria-hidden="true">
                                                                            <div class="modal-dialog">
                                                                                <div class="modal-content">
                                                                                    <div class="modal-header">
                                                                                        <h5 class="modal-title">Confirm Delete</h5>
                                                                                        <button type="button"
                                                                                            class="btn-close"
                                                                                            data-bs-dismiss="modal"
                                                                                            aria-label="Close"></button>
                                                                                    </div>
                                                                                    <div class="modal-body" style="white-space: normal;">
                                                                                        Are you sure to delete this OOH Billboard?
                                                                                    </div>
                                                                                    <div class="modal-footer">
                                                                                        <button type="button"
                                                                                            class="btn btn-secondary"
                                                                                            data-bs-dismiss="modal">Cancel</button>
                                                                                        <form action="{{ route('delete-OOH', $item->id) }}" method="POST">
                                                                                            @csrf
                                                                                            @method('DELETE')
                                                                                            <button type="submit"
                                                                                                class="btn btn-danger">Delete</button>
                                                                                        </form>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
        window.addEventListener('load', function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            const filterContainer = document.getElementById('wilayahFilterButtons');
            const filterSubtitle = document.getElementById('active-filter-subtitle');
            const priorityCounterBadge = document.getElementById('priority-counter-badge');
            const priorityCountNumber = document.getElementById('priority-count-number');
            const maxPriority = parseInt(priorityCounterBadge?.dataset.max || '6', 10);
            const totalProvinceRows = {{ $lokasiooh->count() }};

            let activeWilayah = {!! json_encode(strtolower($selectedWilayah)) !!};
            let dataTable = null;

            // Initialize DataTable with custom exact-match wilayah filter
            if (window.jQuery && jQuery.fn && jQuery.fn.DataTable) {
                jQuery.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
                    if (settings.nTable.id !== 'ooh-province-table') {
                        return true;
                    }
                    if (!activeWilayah) {
                        return true;
                    }
                    const rowNode = settings.aoData[dataIndex].nTr;
                    const rowWilayah = (rowNode?.getAttribute('data-wilayah') || '').trim().toLowerCase();
                    return rowWilayah === activeWilayah;
                });

                dataTable = jQuery('#ooh-province-table').DataTable({
                    order: [],
                    pageLength: 25,
                    language: {
                        emptyTable: 'Tidak ada data OOH untuk filter ini.',
                        zeroRecords: 'Tidak ada lokasi OOH yang cocok.'
                    }
                });

                if (activeWilayah) {
                    dataTable.draw();
                }
            } else {
                // Fallback plain DOM filter if DataTables is unavailable
                const applyPlainFilter = () => {
                    document.querySelectorAll('#ooh-province-table tbody tr').forEach(tr => {
                        const rowWilayah = (tr.getAttribute('data-wilayah') || '').trim().toLowerCase();
                        tr.style.display = (!activeWilayah || rowWilayah === activeWilayah) ? '' : 'none';
                    });
                };
                if (activeWilayah) applyPlainFilter();
            }

            // Wilayah filter button clicks
            if (filterContainer) {
                filterContainer.addEventListener('click', function (e) {
                    const btn = e.target.closest('.wilayah-filter-btn');
                    if (!btn) return;

                    filterContainer.querySelectorAll('.wilayah-filter-btn').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');

                    activeWilayah = (btn.getAttribute('data-wilayah') || '').trim().toLowerCase();
                    const labelText = btn.querySelector('span')?.textContent?.trim() || '';

                    if (filterSubtitle) {
                        filterSubtitle.textContent = activeWilayah
                            ? 'Menampilkan wilayah ' + labelText
                            : 'Menampilkan semua wilayah (' + totalProvinceRows + ' lokasi)';
                    }

                    // Sync query string without reload
                    const url = new URL(window.location.href);
                    if (activeWilayah) {
                        url.searchParams.set('wilayah', labelText);
                    } else {
                        url.searchParams.delete('wilayah');
                    }
                    window.history.replaceState({}, '', url.toString());

                    if (dataTable) {
                        dataTable.draw();
                    } else {
                        document.querySelectorAll('#ooh-province-table tbody tr').forEach(tr => {
                            const rowWilayah = (tr.getAttribute('data-wilayah') || '').trim().toLowerCase();
                            tr.style.display = (!activeWilayah || rowWilayah === activeWilayah) ? '' : 'none';
                        });
                    }
                });
            }

            // Priority Switch AJAX Toggle (delegated so it works across DataTables pages)
            document.addEventListener('change', async function (e) {
                const input = e.target.closest('.priority-switch-input');
                if (!input) return;

                const itemId = input.getAttribute('data-id');
                const url = input.getAttribute('data-url');
                const desiredState = input.checked;
                const stateLabel = document.getElementById('priorityLabel-' + itemId);

                input.disabled = true;

                try {
                    const response = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ is_priority: desiredState })
                    });

                    const payload = await response.json();

                    if (!response.ok || !payload.success) {
                        input.checked = !desiredState;
                        Swal.fire({
                            icon: 'warning',
                            title: 'Batas Priority Tercapai',
                            text: payload.message || 'Maksimal ' + maxPriority + ' item OOH priority per provinsi.',
                            confirmButtonColor: '#3085d6',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    const isNowPriority = Boolean(payload.is_priority);
                    input.checked = isNowPriority;

                    // Sync all priority rank labels (#1..#6) across rows (including off-page DataTables rows)
                    const ordersMap = payload.priority_orders || {};
                    const allSwitches = dataTable
                        ? dataTable.rows().nodes().to$().find('.priority-switch-input').toArray()
                        : Array.from(document.querySelectorAll('.priority-switch-input'));

                    allSwitches.forEach(sw => {
                        const swId = sw.getAttribute('data-id');
                        const rank = ordersMap[swId];
                        const lbl = sw.closest('.priority-switch-wrap')?.querySelector('.priority-state-label');
                        const cell = sw.closest('td');

                        if (rank) {
                            sw.checked = true;
                            if (lbl) {
                                lbl.textContent = 'Priority #' + rank;
                                lbl.classList.add('text-success');
                                lbl.classList.remove('text-muted');
                            }
                            if (cell) cell.setAttribute('data-order', String(rank));
                        } else {
                            sw.checked = false;
                            if (lbl) {
                                lbl.textContent = 'Off';
                                lbl.classList.remove('text-success');
                                lbl.classList.add('text-muted');
                            }
                            if (cell) cell.setAttribute('data-order', '999');
                        }
                    });

                    if (typeof payload.priority_count !== 'undefined' && priorityCountNumber) {
                        priorityCountNumber.textContent = payload.priority_count;
                        if (priorityCounterBadge) {
                            priorityCounterBadge.classList.toggle('is-full', payload.priority_count >= maxPriority);
                        }
                    }

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: payload.message,
                        showConfirmButton: false,
                        timer: 2200,
                        timerProgressBar: true
                    });
                } catch (err) {
                    input.checked = !desiredState;
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menyimpan',
                        text: 'Terjadi kesalahan jaringan saat mengubah status priority. Silakan coba lagi.',
                        confirmButtonColor: '#3085d6'
                    });
                } finally {
                    input.disabled = false;
                }
            });
        });
    </script>
@endsection
