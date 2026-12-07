@extends('admin.template')

@section('content')
    <style>
        form {
            max-width: 100%;
            margin: auto;
            padding: 10px;

            border-radius: 7px;
            size: 15px;
        }

        input[type="text"] {
            width: 100;
            padding: 10px;
            margin: auto;

            border-radius: 5px;
        }

        input[type="submit"] {
            background-color: #4CAF50;
            color: white;
            padding: 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
    </style>
<section class="pcoded-main-container">
    <div class="pcoded-wrapper">
        <div class="pcoded-content">
            <div class="pcoded-inner-content">
                <div class="main-body">
                    <div class="page-wrapper">
                        @if (session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif

                        @if(session('error'))
                            <div class="alert alert-danger" style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
                                {{ session('error') }}
                            </div>
                        @endif
                        <div class="page-header">
                            <div class="page-block">
                                <div class="row align-items-center">
                                    <div class="col-md-12">
                                        <div class="page-header-title">
                                            <h3 class="m-b-10">OOH Billboard in Tokabe</h3>
                                        </div>
                                        <ul class="breadcrumb">
                                            <li class="breadcrumb-item"><a href="/admin"><i class="feather icon-home"></i></a></li>
                                            <li class="breadcrumb-item"><a href="{{ route('wilayah-list-ooh') }}">OOH Billboard list</a></li>
                                            <li class="breadcrumb-item"><a href="#!">Add New OOH Billboard</a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-sm-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h4>Add New OOH Billboard</h4>
                                    </div>
                                    <div class="card-body">
                                        <form action="{{ route('createLokasiooh') }}" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            <div class="row">
                                                <div class="col-md-12 mb-4">
                                                    <label class="form-label font-weight-bold">Informasi OOH (Multibahasa)</label>
                                                    <table class="table table-bordered">
                                                        <thead>
                                                            <tr>
                                                                <th>Field</th>
                                                                <th>English (EN)</th>
                                                                <th>Indonesia (ID)</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <tr>
                                                                <td><strong>Nama OOH / OOH Name</strong></td>
                                                                <td>
                                                                    <input type="text" name="nama_en" class="form-control" placeholder="ex: Setia Budi Street" value="{{ old('nama_en') }}">
                                                                    @error('nama_en') <div class="text-danger small">{{ $message }}</div> @enderror
                                                                </td>
                                                                <td>
                                                                    <input type="text" name="nama_id" class="form-control" placeholder="contoh: Jl. Setia Budi" value="{{ old('nama_id') }}">
                                                                    @error('nama_id') <div class="text-danger small">{{ $message }}</div> @enderror
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td><strong>Deskripsi / Description</strong></td>
                                                                <td>
                                                                    <textarea class="form-control" name="deskripsi_lokasi_en" rows="3" placeholder="Location description in English">{{ old('deskripsi_lokasi_en') }}</textarea>
                                                                    @error('deskripsi_lokasi_en') <div class="text-danger small">{{ $message }}</div> @enderror
                                                                </td>
                                                                <td>
                                                                    <textarea class="form-control" name="deskripsi_lokasi_id" rows="3" placeholder="Deskripsi lokasi dalam Bahasa Indonesia">{{ old('deskripsi_lokasi_id') }}</textarea>
                                                                    @error('deskripsi_lokasi_id') <div class="text-danger small">{{ $message }}</div> @enderror
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>

                                                <div class="col-lg-12"><hr></div>

                                                <div class="col-lg-6 mb-3">
                                                    <label class="form-label">Region (City/District)</label>
                                                    <input type="text" name="wilayah" class="form-control" placeholder="ex: Medan" value="{{ old('wilayah') }}">
                                                    @error('wilayah') <div class="text-danger small">{{ $message }}</div> @enderror
                                                </div>

                                                <div class="col-lg-6 mb-3">
                                                    <label class="form-label">Coordinate</label>
                                                    <input type="text" name="koordinat" class="form-control" placeholder="ex: -5.410211,105.266754" value="{{ old('koordinat') }}">
                                                    @error('koordinat') <div class="text-danger small">{{ $message }}</div> @enderror
                                                </div>

                                                <div class="col-lg-6 mb-3">
                                                    <label class="form-label">Province</label>
                                                    <select name="provinsi" class="form-control">
                                                        <option value="">-- Pilih Provinsi --</option>
                                                        @foreach(['Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau', 'Jambi', 'Sumatera Selatan', 'Bengkulu', 'Bangka Belitung', 'Lampung'] as $prov)
                                                            <option value="{{ $prov }}" {{ old('provinsi') == $prov ? 'selected' : '' }}>{{ $prov }}</option>
                                                        @endforeach
                                                    </select>
                                                    @error('provinsi') <div class="text-danger small">{{ $message }}</div> @enderror
                                                </div>

                                                <div class="col-lg-6 mb-3">
                                                    <label class="form-label">Media</label>
                                                    <input type="text" name="media" class="form-control" placeholder="ex: Billboard" value="{{ old('media') }}">
                                                    @error('media') <div class="text-danger small">{{ $message }}</div> @enderror
                                                </div>

                                                <div class="col-lg-6 mb-3">
                                                    <label class="form-label">OOH Size</label>
                                                    <input type="text" name="size" class="form-control" placeholder="ex: 8 x 16m" value="{{ old('size') }}">
                                                    @error('size') <div class="text-danger small">{{ $message }}</div> @enderror
                                                </div>

                                                <div class="col-lg-6 mb-3">
                                                    <label class="form-label">OOH Type</label>
                                                    <select name="type" class="form-control" required>
                                                        <option value="" disabled {{ old('type') ? '' : 'selected' }}>-- Select OOH Type --</option>
                                                        <option value="Horizontal" {{ old('type') == 'Horizontal' ? 'selected' : '' }}>Horizontal</option>
                                                        <option value="Vertical" {{ old('type') == 'Vertical' ? 'selected' : '' }}>Vertical</option>
                                                    </select>
                                                    @error('type') <div class="text-danger small">{{ $message }}</div> @enderror
                                                </div>

                                                <div class="col-lg-4 mb-3">
                                                    <label class="form-label">Motorcycle Traffic</label>
                                                    <input type="text" name="motor" id="input_motor" class="form-control" placeholder="ex: 84.902" value="{{ old('motor') }}">
                                                    @error('motor') <div class="text-danger small">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-lg-4 mb-3">
                                                    <label class="form-label">Car Traffic</label>
                                                    <input type="text" name="mobil" id="input_mobil" class="form-control" placeholder="ex: 102.221" value="{{ old('mobil') }}">
                                                    @error('mobil') <div class="text-danger small">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-lg-4 mb-3">
                                                    <label class="form-label">Total Kendaraan Harian</label>
                                                    <input type="text" name="daily_total_traffic" id="input_daily_total_traffic" class="form-control" placeholder="ex: 187.123" value="{{ old('daily_total_traffic') }}">
                                                    @error('daily_total_traffic') <div class="text-danger small">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-12 mb-3">
                                                    <small class="text-muted"><i class="fa-solid fa-circle-info me-1"></i> Data Traffic (Opsional Bersyarat): Anda dapat mengisi rincian (Motor & Mobil) atau hanya mengisi estimasi agregat (Total Kendaraan Harian).</small>
                                                </div>

                                                <div class="col-lg-12 mb-3">
                                                    <label class="form-label">Lighting</label>
                                                    <input type="text" name="lighting" class="form-control" placeholder="ex: Frontlite" value="{{ old('lighting') }}">
                                                    @error('lighting') <div class="text-danger small">{{ $message }}</div> @enderror
                                                </div>

                                                <div class="col-lg-6 mb-3">
                                                    <label class="form-label">Status</label>
                                                    <select class="form-control" name="status" id="createOohStatusSelect">
                                                        <option value="Aktif" {{ old('status') == 'Aktif' ? 'selected' : '' }}>Aktif</option>
                                                        <option value="Tidak aktif" {{ old('status') == 'Tidak aktif' ? 'selected' : '' }}>Tidak aktif</option>
                                                    </select>
                                                </div>

                                                <div class="col-lg-6 mb-3">
                                                    <label class="form-label">Availability</label>
                                                    <select class="form-control" name="availability" id="createOohAvailabilitySelect">
                                                        <option value="Available" {{ old('availability') == 'Available' ? 'selected' : '' }}>Available</option>
                                                        <option value="Not Available" {{ old('availability') == 'Not Available' ? 'selected' : '' }}>Not Available</option>
                                                    </select>
                                                    @error('availability') <div class="text-danger small">{{ $message }}</div> @enderror
                                                </div>

                                                <div class="col-lg-6 mb-3">
                                                    <label class="form-label d-block">Priority (Layanan Service OOH)</label>
                                                    <div class="form-check form-switch mt-2">
                                                        <input class="form-check-input" type="checkbox" role="switch" id="createIsPriority" name="is_priority" value="1" {{ old('is_priority') ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="createIsPriority">
                                                            Tampilkan di halaman Layanan Service OOH (Maks. 6 per provinsi)
                                                        </label>
                                                    </div>
                                                </div>

                                                <div class="col-lg-6 mb-3">
                                                    <label class="form-label">OOH Picture</label>
                                                    <input type="file" name="gambar" class="form-control" id="gambarInput" accept="image/*">
                                                    @error('gambar') <div class="text-danger small">{{ $message }}</div> @enderror
                                                    <div class="mt-2">
                                                        <img id="gambarPreview" src="#" alt="Image Preview" style="max-height: 150px; display: none; border-radius: 10px;">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mt-4 mb-3">
                                                <button class="btn btn-primary" type="submit">Save Data</button>
                                            </div>
                                        </form>
                                        <script>
                                            document.addEventListener('DOMContentLoaded', function() {
                                                const statusSelect = document.getElementById('createOohStatusSelect');
                                                const availabilitySelect = document.getElementById('createOohAvailabilitySelect');
                                                
                                                function checkAvailability() {
                                                    if (availabilitySelect.value === 'Not Available') {
                                                        statusSelect.value = 'Tidak aktif';
                                                        Array.from(statusSelect.options).forEach(opt => {
                                                            if (opt.value === 'Aktif') opt.disabled = true;
                                                        });
                                                    } else {
                                                        Array.from(statusSelect.options).forEach(opt => {
                                                            if (opt.value === 'Aktif') opt.disabled = false;
                                                        });
                                                    }
                                                }
                                                
                                                availabilitySelect.addEventListener('change', checkAvailability);
                                                checkAvailability();

                                                // Kalkulasi otomatis dua arah:
                                                // 1) Total diisi -> 80% Motor & 20% Mobil
                                                // 2) Motor / Mobil diisi -> Total = Motor + Mobil
                                                const inputTotal = document.getElementById('input_daily_total_traffic');
                                                const inputMotor = document.getElementById('input_motor');
                                                const inputMobil = document.getElementById('input_mobil');

                                                if (inputTotal && inputMotor && inputMobil) {
                                                    const fmtNum = (n, useDot) => useDot ? n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : n.toString();
                                                    const ensurePrefix = (el) => {
                                                        const v = el.value.replace(/\+-|±/g, '').trim();
                                                        if (v && v !== '-') {
                                                            el.value = '± ' + v;
                                                        }
                                                    };

                                                    inputTotal.addEventListener('input', function () {
                                                        const raw = this.value.trim();
                                                        const digits = raw.replace(/[^0-9]/g, '');
                                                        if (!digits) {
                                                            inputMotor.value = '';
                                                            inputMobil.value = '';
                                                            return;
                                                        }
                                                        const total = parseInt(digits, 10);
                                                        if (total > 0) {
                                                            const motor = Math.round(total * 0.80);
                                                            const mobil = total - motor;
                                                            const useDot = raw.includes('.');
                                                            inputMotor.value = '± ' + fmtNum(motor, useDot);
                                                            inputMobil.value = '± ' + fmtNum(mobil, useDot);
                                                        }
                                                    });

                                                    const updateTotalFromMotorMobil = function () {
                                                        const rawMotor = inputMotor.value.trim();
                                                        const rawMobil = inputMobil.value.trim();
                                                        const digitsMotor = rawMotor.replace(/[^0-9]/g, '');
                                                        const digitsMobil = rawMobil.replace(/[^0-9]/g, '');

                                                        if (!digitsMotor && !digitsMobil) {
                                                            inputTotal.value = '';
                                                            return;
                                                        }

                                                        const motor = digitsMotor ? parseInt(digitsMotor, 10) : 0;
                                                        const mobil = digitsMobil ? parseInt(digitsMobil, 10) : 0;
                                                        const total = motor + mobil;

                                                        if (total > 0) {
                                                            const useDot = rawMotor.includes('.') || rawMobil.includes('.');
                                                            inputTotal.value = '± ' + fmtNum(total, useDot);
                                                        }
                                                    };

                                                    inputMotor.addEventListener('input', updateTotalFromMotorMobil);
                                                    inputMobil.addEventListener('input', updateTotalFromMotorMobil);

                                                    [inputTotal, inputMotor, inputMobil].forEach(el => {
                                                        el.addEventListener('blur', function () {
                                                            ensurePrefix(this);
                                                        });
                                                    });
                                                }
                                            });
                                        </script>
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
    document.getElementById('gambarInput').addEventListener('change', function (event) {
        const [file] = event.target.files;
        const preview = document.getElementById('gambarPreview');
        if (file) {
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
        }
    });
</script>

@endsection