@extends('layouts.app')

@section('title', $brand->exists ? 'Edit Merek' : 'Tambah Merek')

@section('content')
@include('partials.errors')

{{-- <div class="alert">
    @if()
</div> --}}
<div class="row justify-content-center">
    <div class="col-md-6">
        <h3>{{ $brand->exists ? 'Edit Merek' : 'Tambah Merek' }}</h3>
        @include('partials.errors')

        <div class="card shadow-sm border-0">
            <div class="card-body">
                {{-- Satu form untuk tambah & edit: method PUT ditambahkan saat edit --}}
                <form method="POST" action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}">
                    @csrf
                    @if ($brand->exists) @method('PUT') @endif

                    <div class="mb-3">
                        <label class="form-label">Nama merek</label>
                        <input type="text" name="name" value="{{ old('name', $brand->name) }}" class="form-control" required>
                    </div>
                    <button class="btn btn-primary">Simpan</button>
                    <a href="{{ route('admin.brands.index') }}" class="btn btn-link">Batal</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
