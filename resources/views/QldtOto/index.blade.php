@extends('PMGPLX.layouts.quan-ly')

@section('title', 'QLĐT Ô TÔ')

@section('content')
    @foreach ($tabs as $tab)
        <div class="card card-panel mb-3">
            <div class="card-header">{{ $tab['title'] }} — các bước của một khoá</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 3rem;" class="text-center">#</th>
                                <th>Mục</th>
                                <th style="min-width: 12rem;">Ghi chú</th>
                                <th style="width: 4.5rem;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @include('QldtOto.partials.cay-menu', [
                                'hang' => \App\Support\MenuQldt::hangBang($tab['children'] ?? []),
                            ])
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach
@endsection
