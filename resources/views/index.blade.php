<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Catat Kas - Keuangan UMKM</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background-color: #f4f7f6;
            font-family: Arial, sans-serif;
        }

        .navbar {
            background-color: #123b30;
        }

        .navbar-brand {
            font-weight: 700;
        }

        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .summary-card {
            min-height: 140px;
        }

        .income-card {
            background-color: #15803d;
        }

        .expense-card {
            background-color: #b91c1c;
        }

        .balance-card {
            background-color: #1f2937;
        }

        .form-control,
        .form-select,
        .btn {
            border-radius: 8px;
        }

        .table td,
        .table th {
            vertical-align: middle;
            padding: 14px;
        }

        .table th {
            background-color: #f8f9fa;
        }

        .section-title {
            font-weight: 700;
        }

        footer {
            color: #6b7280;
            font-size: 14px;
        }
    </style>
</head>

<body>

    <!-- Navbar -->
    <nav class="navbar navbar-dark py-3">
        <div class="container">
            <span class="navbar-brand">
                Catat Kas
            </span>

            <span class="text-white small">
                Keuangan UMKM
            </span>
        </div>
    </nav>

    <main class="container py-4">

        <!-- Judul Dashboard -->
        <div class="mb-4">
            <h2 class="section-title">
                Dashboard Keuangan
            </h2>

            <p class="text-secondary">
                Kelola pemasukan dan pengeluaran usaha
                dengan mudah dan teratur.
            </p>
        </div>

        <!-- Notifikasi Berhasil -->
        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <!-- Notifikasi Kesalahan -->
        @if($errors->any())
            <div class="alert alert-danger">
                <strong>Periksa kembali data transaksi.</strong>

                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Ringkasan Keuangan -->
        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="card summary-card income-card text-white p-4">
                    <p>Total Pemasukan</p>

                    <h3 class="fw-bold">
                        Rp {{ number_format($totalMasuk, 0, ',', '.') }}
                    </h3>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card summary-card expense-card text-white p-4">
                    <p>Total Pengeluaran</p>

                    <h3 class="fw-bold">
                        Rp {{ number_format($totalKeluar, 0, ',', '.') }}
                    </h3>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card summary-card balance-card text-white p-4">
                    <p>Saldo Akhir</p>

                    <h3 class="fw-bold">
                        Rp {{ number_format($saldo, 0, ',', '.') }}
                    </h3>
                </div>
            </div>

        </div>

        <!-- Form Tambah Transaksi -->
        <div class="card p-4 mb-4">

            <h5 class="section-title mb-4">
                Tambah Transaksi
            </h5>

            <form action="{{ route('transaksi.store') }}"
                  method="POST">

                @csrf

                <div class="row g-3">

                    <div class="col-md-3">
                        <label for="tanggal" class="form-label">
                            Tanggal
                        </label>

                        <input type="date"
                               id="tanggal"
                               name="tanggal"
                               class="form-control"
                               value="{{ old('tanggal', now('Asia/Jakarta')->format('Y-m-d')) }}"
                               required>
                    </div>

                    <div class="col-md-3">
                        <label for="keterangan" class="form-label">
                            Keterangan
                        </label>

                        <input type="text"
                               id="keterangan"
                               name="keterangan"
                               class="form-control"
                               placeholder="Contoh: Penjualan harian"
                               value="{{ old('keterangan') }}"
                               maxlength="255"
                               required>
                    </div>

                    <div class="col-md-3">
                        <label for="jenis" class="form-label">
                            Jenis Transaksi
                        </label>

                        <select id="jenis"
                                name="jenis"
                                class="form-select"
                                required>

                            <option value="masuk"
                                @selected(old('jenis') === 'masuk')>
                                Pemasukan
                            </option>

                            <option value="keluar"
                                @selected(old('jenis') === 'keluar')>
                                Pengeluaran
                            </option>

                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="nominal" class="form-label">
                            Nominal (Rp)
                        </label>

                        <input type="number"
                               id="nominal"
                               name="nominal"
                               class="form-control"
                               placeholder="0"
                               value="{{ old('nominal') }}"
                               min="1"
                               max="2147483647"
                               required>
                    </div>

                    <div class="col-12">
                        <button type="submit"
                                class="btn btn-success px-4">
                            + Simpan Transaksi
                        </button>
                    </div>

                </div>

            </form>
        </div>

        <!-- Riwayat Transaksi -->
        <div class="card p-4">

            <h5 class="section-title mb-4">
                Riwayat Transaksi
            </h5>

            <div class="table-responsive">

                <table class="table table-hover">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Jenis</th>
                            <th>Nominal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($transaksi as $item)

                            <tr>
                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    {{ date('d-m-Y', strtotime($item->tanggal)) }}
                                </td>

                                <td>{{ $item->keterangan }}</td>

                                <td>
                                    @if($item->jenis === 'masuk')
                                        <span class="badge bg-success">
                                            Pemasukan
                                        </span>
                                    @else
                                        <span class="badge bg-danger">
                                            Pengeluaran
                                        </span>
                                    @endif
                                </td>

                                <td class="{{ $item->jenis === 'masuk' ? 'text-success' : 'text-danger' }}">

                                    {{ $item->jenis === 'masuk' ? '+' : '-' }}

                                    Rp {{ number_format($item->nominal, 0, ',', '.') }}
                                </td>

                                <td>
                                    <form action="{{ route('transaksi.destroy', $item->id) }}"
                                          method="POST"
                                          onsubmit="return confirm('Apakah kamu yakin ingin menghapus transaksi ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn btn-outline-danger btn-sm">
                                            Hapus
                                        </button>

                                    </form>
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="6"
                                    class="text-center text-secondary py-5">

                                    Belum ada transaksi.
                                    Silakan tambahkan transaksi pertama.

                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </main>

    <!-- Footer -->
    <footer class="text-center py-4">
        &copy; {{ date('Y') }} Catat Kas —
        Sistem Pencatatan Arus Kas UMKM
    </footer>

</body>
</html>
