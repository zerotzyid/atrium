@extends('templates/wrapper', ['css' => ['body' => 'bg-neutral-900']])
@section('container')
<div class="mx-auto max-w-3xl px-4 py-8 text-neutral-200">
    <h1 class="text-2xl font-header mb-4">Invoice #{{ $invoice->id }}</h1>
    <p>Type: {{ $invoice->type }}</p>
    <p>Amount: Rp {{ number_format($invoice->amount) }}</p>
    <p>Status: {{ $invoice->status }}</p>
    <p>Created: {{ $invoice->created_at }}</p>
    @if($invoice->payment_url)
        <a href="{{ $invoice->payment_url }}" class="inline-block mt-4 bg-white text-black px-4 py-2 rounded">Pay Now</a>
    @endif
    @if($invoice->status !== 'paid')
        <form method="POST" action="{{ route('billing.verify', $invoice) }}" class="mt-4">
            @csrf
            <button class="bg-neutral-700 px-4 py-2 rounded text-sm">Verify Payment</button>
        </form>
    @endif
    <a href="{{ route('billing.index') }}" class="block mt-6 underline text-sm">Back</a>
</div>
@endsection