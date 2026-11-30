<div class="space-y-3 text-sm">
    <div>
        <label class="label">Label</label>
        <input class="input" name="label" value="{{ $p->label }}" placeholder="mis. Bawa kertas sendiri" required>
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="label">Jenis hitung</label>
            <select name="calc_type" class="input">
                <option value="per_unit" @selected($p->calc_type === 'per_unit')>Harga x jumlah</option>
                <option value="trip_km" @selected($p->calc_type === 'trip_km')>Trip + per km</option>
            </select>
        </div>
        <div>
            <label class="label">Harga (Rp)</label>
            <input class="input" type="number" min="0" name="price" value="{{ $p->price }}" required>
        </div>
    </div>
    <div class="grid grid-cols-3 gap-3">
        <div>
            <label class="label">Satuan</label>
            <input class="input" name="unit" value="{{ $p->unit }}" placeholder="lembar / km / pcs" required>
        </div>
        <div>
            <label class="label">Gratis km</label>
            <input class="input" type="number" min="0" step="0.1" name="free_km" value="{{ $p->free_km }}" placeholder="3">
        </div>
        <div>
            <label class="label">Per km lebih</label>
            <input class="input" type="number" min="0" name="extra_price" value="{{ $p->extra_price }}" placeholder="1500">
        </div>
    </div>
    <p class="text-xs text-slate-500">Isi "Gratis km" dan "Per km lebih" hanya untuk jenis Trip + per km: harga dipakai sampai batas km, selebihnya ditambah tarif per km.</p>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($p->is_active)> Aktif</label>
</div>
