@extends('layouts.main')
<style>
    td {
        font-size: 16px;
        padding-bottom: 5px;
    }
</style>

@section('content')
    <div class="section-header">
        <h1>Detail Pelaporan</h1>
        <div class="ml-auto">
            <a href="/pelaporan-masuk" class="btn btn-secondary"><i class="fa fa-back"></i> Kembali</a>
        </div>
    </div>

    <div class="section-body">
        @if (session()->has('success'))
            <div class="alert alert-success" role="alert">
                {{ session('success') }}
            </div>
        @endif
        <div class="row">
            <div class="col-lg-8">
                <div class="card card-primary">
                    <div class="card-header">
                        Pelaporan Inventaris
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-4">
                                <div class="form-group">
                                    <label for="nm_aset">Nama Aset</label>
                                    <input type="text" name="nm_aset" class="form-control"
                                        value="{{ $pelaporan->aset->nm_aset }}" disabled>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <div class="form-group">
                                    <label for="kd_aset">Kode Aset</label>
                                    <input type="text" name="kd_aset" class="form-control"
                                        value="{{ $pelaporan->aset->kd_aset }}" disabled>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <label for="status">Status Pelaporan</label>
                                @if ($pelaporan->status == 'menunggu')
                                    <div class="alert alert-warning">
                                        {{ $pelaporan->status }}
                                    </div>
                                @elseif($pelaporan->status == 'sedang diperbaiki')
                                    <div class="alert alert-primary">
                                        {{ $pelaporan->status }}
                                    </div>
                                @elseif($pelaporan->status == 'selesai')
                                    <div class="alert alert-success">
                                        {{ $pelaporan->status }}
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-4">
                                <div class="form-group">
                                    <label for="kategori">Kategori Aset</label>
                                    <input type="text" name="kategori" class="form-control"
                                        value="{{ $pelaporan->aset->kategori->kategori }}" disabled>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <div class="form-group">
                                    <label for="lokasi">Lokasi Aset</label>
                                    <input type="text" name="lokasi" class="form-control"
                                        value="{{ $pelaporan->aset->lokasi->lokasi }}" disabled>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="form-group">
                            <label for="judul">Judul Laporan</label>
                            <input type="text" name="judul" class="form-control" value="{{ $pelaporan->judul }}"
                                disabled>
                        </div>
                        <div class="form-group">
                            <label for="titik_koordinat">Titik Koordinat</label>
                            <input type="text" name="titik_koordinat" class="form-control" value="{{ $pelaporan->titik_koordinat ?? '-' }}"
                                disabled>
                        </div>
                        <div class="form-group">
                            <label for="deskripsi">Kondisi Aset</label>
                            <textarea class="form-control" name="deskripsi" id="deskripsi" cols="30" rows="10" disabled>{{ $pelaporan->deskripsi }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-primary">
                    <div class="card-header">
                        Aksi
                    </div>
                    <div class="card-body">
                        @if ($pelaporan->status == 'menunggu')
                            <div class="alert alert-light mb-4">
                                <i class="fa-solid fa-angles-right"></i> Button "Perbaiki" menandakan bahwa aset sedang
                                diperbaiki <br><br>
                                <i class="fa-solid fa-angles-right"></i> Button "Selesai" menandakan bahwa aset sudah
                                diperbaiki
                            </div>
                            <form id="perbaikiForm{{ $pelaporan->id }}"
                                action="/pelaporan-masuk/detail/{{ $pelaporan->id }}/perbaiki" class="d-inline float-right"
                                method="POST">
                                @method('put')
                                @csrf
                                <button type="button" class="btn btn-primary"
                                    onclick="confirmPerbaiki('{{ $pelaporan->id }}')">
                                    <i class="fas fa-solid fa-screwdriver-wrench"></i> Perbaiki
                                </button>
                            </form>
                        @elseIf($pelaporan->status == 'sedang diperbaiki')
                            <div class="alert alert-light mb-4">
                                <i class="fa-solid fa-angles-right"></i> Button "Perbaiki" menandakan bahwa aset sedang
                                diperbaiki <br><br>
                                <i class="fa-solid fa-angles-right"></i> Button "Selesai" menandakan bahwa aset sudah
                                diperbaiki
                            </div>
                            <form id="selesaiForm{{ $pelaporan->id }}"
                                action="/pelaporan-masuk/detail/{{ $pelaporan->id }}/selesai" method="POST">
                                @method('put')
                                @csrf
                                <input type="hidden" name="pelaporan_id" value="{{ $pelaporan->id }}">
                                <div class="form-group">
                                    <label for="analisis_perbaikan">Analisis Perbaikan</label>
                                    <textarea class="form-control" name="analisis_perbaikan" id="analisis_perbaikan" cols="30" rows="10" required></textarea>
                                </div>
                                <button type="button" class="btn btn-success"
                                    onclick="confirmSelesai('{{ $pelaporan->id }}')">
                                    <i class="fas fa-check"></i> Kirim & Selesai
                                </button>
                            </form>
                        @elseif($pelaporan->status == 'selesai')
                            @php
                                $analisisPerbaikan = $feedback?->analisis_perbaikan ?: $feedback?->komentar;
                            @endphp
                            @if ($analisisPerbaikan)
                                <label for="analisis_perbaikan">Analisis Perbaikan (Manager)</label><br>
                                <div class="alert alert-light">
                                    {{ $analisisPerbaikan }}
                                </div>
                            @else
                                <div class="alert alert-light text-muted">
                                    Belum ada analisis perbaikan.
                                </div>
                            @endif

                            @if ($feedbackReply && $feedbackReply->feedback_replies)
                                <label for="feedback_replies">Balasan Admin</label><br>
                                <div class="alert alert-primary">
                                    {{ $feedbackReply->feedback_replies }}
                                </div>
                            @endif
                        @endif

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript for SweetAlert -->
    <script>
        function confirmPerbaiki(id) {
            Swal.fire({
                title: 'Konfirmasi',
                text: 'Apakah Anda yakin ingin mengubah status pelaporan menjadi Sedang Diperbaiki?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Perbaiki!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('perbaikiForm' + id).submit();
                }
            });
        }

        function confirmSelesai(id) {
            Swal.fire({
                title: 'Konfirmasi',
                text: 'Apakah Anda yakin pelaporan ini sudah selesai?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Selesai!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('selesaiForm' + id).submit();
                }
            });
        }
    </script>
@endsection
