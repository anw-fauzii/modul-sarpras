@extends('layouts.appui')

@section('title')
    <title>Perbarui Inventaris Aset</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <div class="app-page-title">
            <div class="page-title-wrapper">
                <div class="page-title-heading">
                    <div class="page-title-icon text-white shadow-sm"
                        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 12px;">
                        <i class="pe-7s-albums" style="color: white;"></i>
                    </div>
                    <div>
                        Perbarui Inventaris Aset
                        <div class="page-title-subheading">
                            Perbarui lokasi ruangan, kondisi, status, atau detail unit aset.
                        </div>
                    </div>
                </div>

                <div class="page-title-actions">
                    <a href="{{ route('admin.inventaris.aset.index') }}" class="btn text-white shadow-sm"
                        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 8px;">
                        <i class="fa fa-reply mr-1"></i> Kembali
                    </a>
                </div>
            </div>
        </div>

        <div class="main-card card">
            <div class="card-header">
                Update Data ({{ $aset->kode_inventaris }})
            </div>
            <div class="card-body">
                <form method="post" action="{{ route('admin.inventaris.aset.update', $aset) }}" id="editForm">
                    @csrf
                    @method('PUT')
                    @include('admin.inventaris.aset._form')
                </form>
            </div>
        </div>
    </div>
@endsection

