@extends('templates/wrapper', ['css' => ['body' => 'bg-neutral-900']])
@section('container')
<div class="mx-auto max-w-5xl px-4 py-8 text-neutral-200">
    <h1 class="text-2xl font-header mb-4">Billing</h1>
    <p class="mb-6">Balance: <strong>Rp {{ number_format($balance) }}</strong></p>

    <h2 class="text-xl font-header mb-2">Packages</h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        @foreach($packages as $p)
        <div class="bg-neutral-800 border border-neutral-700 rounded p-4">
            <h3 class="font-medium">{{ $p->name }}</h3>
            <p class="text-neutral-400 text-sm">{{ $p->description }}</p>
            <p class="mt-2 font-mono">Rp {{ number_format($p->price) }}/mo</p>
            <form method="POST" action="{{ route('billing.purchase') }}" class="mt-3">
                @csrf
                <input type="hidden" name="package_id" value="{{ $p->id }}">
                <input type="text" name="promo_code" placeholder="Promo code" class="bg-neutral-900 border border-neutral-700 rounded px-2 py-1 text-sm w-full mb-2">
                <button class="bg-white text-black px-3 py-1 rounded text-sm">Buy</button>
            </form>
        </div>
        @endforeach
    </div>

    <h2 class="text-xl font-header mb-2">Topup Balance</h2>
    <form method="POST" action="{{ route('billing.topup') }}" class="flex gap-2 mb-8">
        @csrf
        <input type="number" name="amount" min="1000" placeholder="Amount (IDR)" class="bg-neutral-800 border border-neutral-700 rounded px-2 py-1">
        <button class="bg-white text-black px-3 py-1 rounded text-sm">Topup</button>
    </form>

    <h2 class="text-xl font-header mb-2">Invoices</h2>
    <table class="w-full text-sm">
        <thead><tr class="text-left border-b border-neutral-700"><th>ID</th><th>Type</th><th>Amount</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach($invoices as $inv)
        <tr class="border-b border-neutral-800">
            <td>{{ $inv->id }}</td>
            <td>{{ $inv->type }}</td>
            <td>Rp {{ number_format($inv->amount) }}</td>
            <td>{{ $inv->status }}</td>
            <td><a href="{{ route('billing.invoice', $inv) }}" class="underline">View</a></td>
        </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection