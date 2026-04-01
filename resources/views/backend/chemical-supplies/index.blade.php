@extends('backend.dashboard.layout')
@section('content')
@php
    $chemicalLangColCount = ($languages ?? collect())->filter(function ($lang) {
        return session('app_locale') !== $lang->canonical;
    })->count();
    $chemicalTableColspan = 4 + $chemicalLangColCount + 2;
@endphp
<style>
    .table-custom {
        border-radius: 12px;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        width: 100%;
    }

    /* Tránh cột mô tả chiếm width:100% + table-layout:fixed làm các cột phải co tới 0 */
    /* Dùng gần hết chiều ngang vùng main (bù padding #page-wrapper 15px hai bên) */
    .chemical-supplies-page {
        width: 100%;
        max-width: none;
        box-sizing: border-box;
        margin-left: -15px;
        margin-right: -15px;
        padding-left: 15px;
        padding-right: 15px;
    }

    @media (max-width: 767px) {
        .chemical-supplies-page {
            margin-left: 0;
            margin-right: 0;
            padding-left: 0;
            padding-right: 0;
        }
    }

    .chemical-supplies-page .chemical-inner {
        width: 100%;
        max-width: 100%;
    }

    .chemical-supplies-table {
        table-layout: auto;
        width: 100%;
        min-width: 920px;
    }

    .table-custom th, .table-custom td {
        vertical-align: middle !important;
        text-align: center;
        padding: 10px 12px;
    }

    /* Chỉ xuống dòng mạnh ở cột mô tả; các cột ngắn giữ chữ ngang (tránh "T r a n s l a t e d") */
    .table-custom th:not(.desc-col),
    .table-custom td:not(.desc-col) {
        word-break: normal;
        overflow-wrap: normal;
    }

    .table-custom th.desc-col, .table-custom td.desc-col {
        text-align: left;
        min-width: 240px;
        width: 40%;
        max-width: none;
        word-break: break-word;
        overflow-wrap: break-word;
    }
    .table-custom tbody tr:hover {
        background: #f6faff;
    }
    .badge-status {
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 0.95em;
        font-weight: 600;
    }
    .badge-show { background: #e6f9ed; color: #1a7f37; }
    .badge-hide { background: #ffeaea; color: #d32f2f; }
    .btn-action {
        min-width: 70px;
        margin: 0 2px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
    }
    @media (max-width: 768px) {
        .table-responsive { overflow-x: auto; }
        .table-custom th, .table-custom td { font-size: 13px; padding: 8px 10px; }
    }

    .chemical-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
    }

    .chemical-toolbar .search-box {
        margin-bottom: 0;
    }

    .search-box {
        max-width: 320px;
        flex: 1 1 260px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .chemical-actions-cell {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    .chemical-actions-cell .btn-action {
        margin: 0;
    }

    .chemical-table-wrap {
        margin-top: 4px;
        width: 100%;
    }

    .chemical-supplies-table th.chemical-col-id,
    .chemical-supplies-table td:first-child {
        width: 48px;
        min-width: 48px;
    }

    .chemical-supplies-table th.chemical-col-name,
    .chemical-supplies-table td:nth-child(2) {
        min-width: 160px;
    }

    .chemical-supplies-table th.chemical-col-price,
    .chemical-supplies-table td:nth-child(3) {
        min-width: 100px;
        white-space: nowrap;
    }

    .chemical-supplies-table th.chemical-col-lang {
        min-width: 96px;
    }

    .chemical-supplies-table tbody td.text-center {
        min-width: 100px;
    }

    .chemical-supplies-table td.text-center a[href*="language.translate"] {
        white-space: nowrap;
    }

    .chemical-supplies-table th.chemical-col-status,
    .chemical-supplies-table td:nth-last-child(2) {
        min-width: 120px;
    }

    .chemical-supplies-table th.chemical-col-actions,
    .chemical-supplies-table td:last-child {
        min-width: 130px;
    }
</style>
<div class="chemical-supplies-page">
<div class="container-fluid chemical-inner mt-4 px-0">
    <h2 class="mb-3">{{ __('chemical.backend.title') }}</h2>
    <div class="chemical-toolbar">
        <a href="{{ route('chemical-supplies.create') }}" class="btn btn-success"><i class="fa fa-plus"></i> {{ __('chemical.backend.add_new_package') }}</a>
        <form method="GET" class="search-box" action="{{ route('chemical-supplies.index') }}" autocomplete="off">
            <input type="text" name="q" class="form-control" placeholder="{{ __('chemical.backend.search_placeholder') }}" value="{{ request('q') }}">
            <button class="btn btn-outline-primary" type="submit"><i class="fa fa-search"></i></button>
        </form>
    </div>
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    <div class="table-responsive chemical-table-wrap">
    <table class="table table-bordered table-custom chemical-supplies-table">
        <thead class="thead-light">
            <tr>
                <th class="chemical-col-id">#</th>
                <th class="chemical-col-name">{{ __('chemical.backend.package_name') }}</th>
                <th class="chemical-col-price">{{ __('chemical.backend.price_vnd') }}</th>
                <th class="desc-col">{{ __('chemical.backend.description') }}</th>
                @foreach($languages as $language)
                    @if(session('app_locale') === $language->canonical)
                        @continue
                    @endif
                    <th class="text-center chemical-col-lang"><span class="image img-scaledown laguange-flag"><img src="{{ image($language->image) }}" alt=""></span></th>
                @endforeach
                <th class="chemical-col-status">{{ __('chemical.backend.status') }}</th>
                <th class="chemical-col-actions">{{ __('chemical.backend.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($supplies as $supply)
            <tr>
                <td>{{ $supply->id }}</td>
                <td>{{ $supply->translated_name ?? $supply->name }}</td>
                <td>{{ number_format($supply->price) }}</td>
                <td class="desc-col">{{ $supply->translated_description ?? $supply->description }}</td>
                @include('backend.dashboard.component.languageTd', ['model' => $supply, 'modeling' => 'ChemicalSupply'])
                <td>
                    @if($supply->status)
                        <span class="badge-status badge-show"><i class="fa fa-eye"></i> {{ __('chemical.backend.visible') }}</span>
                    @else
                        <span class="badge-status badge-hide"><i class="fa fa-eye-slash"></i> {{ __('chemical.backend.hidden') }}</span>
                    @endif
                </td>
                <td>
                    <div class="chemical-actions-cell">
                        <a href="{{ route('chemical-supplies.edit', $supply->id) }}" class="btn btn-sm btn-warning btn-action"><i class="fa fa-edit"></i> {{ __('chemical.backend.edit') }}</a>
                        <form action="{{ route('chemical-supplies.destroy', $supply->id) }}" method="POST" style="display:inline-block; margin:0;" onsubmit="return confirm('{{ __('chemical.backend.confirm_delete') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger btn-action"><i class="fa fa-trash"></i> {{ __('chemical.backend.delete') }}</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="{{ $chemicalTableColspan }}" class="text-center">{{ __('chemical.backend.empty') }}</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>
</div>
@endsection 