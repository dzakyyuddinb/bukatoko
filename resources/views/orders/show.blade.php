@extends('layouts.app')
@section('title', 'Detail Pesanan')
@section('content')
<a href="{{ route('orders.index') }}" class="mb-3 inline-block text-sm text-brand-600">&larr; Semua pesanan</a>
@include('partials.order-detail')
@endsection
