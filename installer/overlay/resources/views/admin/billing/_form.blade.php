@php $p = $package; @endphp
<div class="form-group">
    <label>Name</label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $p->name ?? '') }}" required>
</div>
<div class="form-group">
    <label>Description</label>
    <textarea name="description" class="form-control">{{ old('description', $p->description ?? '') }}</textarea>
</div>
<div class="form-group">
    <label>Egg</label>
    <select name="egg_id" class="form-control" required>
        @foreach($eggs as $e)
            <option value="{{ $e->id }}" {{ old('egg_id', $p->egg_id ?? '') == $e->id ? 'selected' : '' }}>{{ $e->name }}</option>
        @endforeach
    </select>
</div>
<div class="form-group">
    <label>Node (optional)</label>
    <select name="node_id" class="form-control">
        <option value="">Auto</option>
        @foreach($nodes as $n)
            <option value="{{ $n->id }}" {{ old('node_id', $p->node_id ?? '') == $n->id ? 'selected' : '' }}>{{ $n->name }}</option>
        @endforeach
    </select>
</div>
<div class="row">
    <div class="col-md-3"><div class="form-group"><label>Memory (MB)</label><input type="number" name="memory" class="form-control" value="{{ old('memory', $p->memory ?? 1024) }}" required></div></div>
    <div class="col-md-3"><div class="form-group"><label>Swap (MB)</label><input type="number" name="swap" class="form-control" value="{{ old('swap', $p->swap ?? 0) }}" required></div></div>
    <div class="col-md-3"><div class="form-group"><label>Disk (MB)</label><input type="number" name="disk" class="form-control" value="{{ old('disk', $p->disk ?? 10240) }}" required></div></div>
    <div class="col-md-3"><div class="form-group"><label>IO</label><input type="number" name="io" class="form-control" value="{{ old('io', $p->io ?? 500) }}" required></div></div>
</div>
<div class="row">
    <div class="col-md-3"><div class="form-group"><label>CPU (%)</label><input type="number" name="cpu" class="form-control" value="{{ old('cpu', $p->cpu ?? 100) }}" required></div></div>
    <div class="col-md-3"><div class="form-group"><label>Threads</label><input type="number" name="threads" class="form-control" value="{{ old('threads', $p->threads ?? '') }}"></div></div>
    <div class="col-md-3"><div class="form-group"><label>Databases</label><input type="number" name="databases" class="form-control" value="{{ old('databases', $p->databases ?? 0) }}" required></div></div>
    <div class="col-md-3"><div class="form-group"><label>Allocations</label><input type="number" name="allocations" class="form-control" value="{{ old('allocations', $p->allocations ?? 1) }}" required></div></div>
</div>
<div class="row">
    <div class="col-md-3"><div class="form-group"><label>Backups</label><input type="number" name="backups" class="form-control" value="{{ old('backups', $p->backups ?? 0) }}" required></div></div>
    <div class="col-md-3"><div class="form-group"><label>Price (IDR)</label><input type="number" name="price" class="form-control" value="{{ old('price', $p->price ?? 0) }}" required></div></div>
    <div class="col-md-3"><div class="form-group"><label>Period</label>
        <select name="period" class="form-control">
            <option value="monthly" {{ old('period', $p->period ?? 'monthly') === 'monthly' ? 'selected' : '' }}>Monthly</option>
        </select>
    </div>
    <div class="col-md-3"><div class="form-group"><label>Sort</label><input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $p->sort_order ?? 0) }}" required></div></div>
</div>
<div class="form-group">
    <label><input type="checkbox" name="is_active" value="1" {{ old('is_active', $p->is_active ?? true) ? 'checked' : '' }}> Active</label>
</div>