@extends('layouts.appui')

@section('title')
    <title>Data Barang</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <div class="app-page-title">
            <div class="page-title-wrapper">
                <div class="page-title-heading">
                    <div class="page-title-icon text-white shadow-sm"
                        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 12px;">
                        <i class="pe-7s-box2" style="color: white;"></i>
                    </div>
                    <div>
                        Create Data Barang
                        <div class="page-title-subheading">
                            Tambah data barang baru.
                        </div>
                    </div>
                </div>

                <div class="page-title-actions">
                    <a href="{{ route('admin.master.data-barang.index') }}" class="btn text-white shadow-sm"
                        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 8px;">
                        <i class="fa fa-reply mr-1"></i> Kembali
                    </a>
                </div>
            </div>
        </div>

        <div class="main-card card">
            <div class="card-body">
                <form method="post" action="{{ route('admin.master.data-barang.store') }}" id="createForm">
                    @csrf
                    @include('admin.master.dataBarang._form')
                </form>
            </div>
        </div>
    </div>
@endsection

