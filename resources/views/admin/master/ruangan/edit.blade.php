@extends('layouts.appui')

@section('title')
    <title>Ruangan</title>
@endsection

@section('content')
    <div class="app-main__inner">
        <div class="app-page-title">
            <div class="page-title-wrapper">
                <div class="page-title-heading">
                    <div class="page-title-icon text-white shadow-sm"
                        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 12px;">
                        <i class="pe-7s-home" style="color: white;"></i>
                    </div>
                    <div>
                        Perbarui Ruangan
                        <div class="page-title-subheading">
                            Perbarui data ruangan.
                        </div>
                    </div>
                </div>

                <div class="page-title-actions">
                    <a href="{{ route('admin.master.ruangan.index') }}" class="btn text-white shadow-sm"
                        style="background: linear-gradient(135deg, #ea580c 0%, #d97706 100%) !important; border-radius: 8px;">
                        <i class="fa fa-reply mr-1"></i> Kembali
                    </a>
                </div>
            </div>
        </div>

        <div class="main-card card">
            <div class="card-header">
                Update Data
            </div>
            <div class="card-body">
                <form method="post" action="{{ route('admin.master.ruangan.update', $ruangan) }}" id="editForm">
                    @csrf
                    @method('PUT')
                    @include('admin.master.ruangan._form')
                </form>
            </div>
        </div>
    </div>
@endsection

