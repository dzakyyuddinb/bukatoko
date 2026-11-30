<span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold
    {{ match($status) {
        'pending' => 'bg-accent-100 text-accent-600',
        'paid' => 'bg-brand-100 text-brand-700',
        'processing' => 'bg-brand-100 text-brand-700',
        'done' => 'bg-green-100 text-green-700',
        default => 'bg-slate-100 text-slate-600',
    } }}">{{ \App\Models\Order::STATUS_LABELS[$status] ?? $status }}</span>
