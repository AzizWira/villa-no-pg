<section class="villa-photo-group villa-photo-{{ $role }}" data-photo-role="{{ $role }}">
  <div class="villa-photo-heading"><div><h4>{{ $title }}</h4><p class="muted">{{ $description }}</p></div><span class="badge">{{ $photos->count() }} foto</span></div>
  <div class="form-group villa-photo-upload">
    <label for="villa-photo-{{ $role }}">{{ $role === 'gallery' ? 'Tambah foto galeri' : ($photos->isEmpty() ? 'Unggah foto' : 'Ganti foto') }}</label>
    <input id="villa-photo-{{ $role }}" class="form-control" type="file" name="{{ $field }}" {{ $role === 'gallery' ? 'multiple' : '' }} accept="image/jpeg,image/png,image/webp">
  </div>
  @if($photos->isNotEmpty())
    <div class="villa-photo-previews">
      @foreach($photos as $photo)
        <div class="villa-photo-preview">
          <img data-n2k-image loading="lazy" decoding="async" src="{{ upload_url($photo['path']) }}" alt="{{ $photo['alt_text'] ?: $title }}">
          <button class="btn btn-outline btn-sm villa-photo-delete" type="submit" form="delete-villa-photo-{{ $photo['id'] }}" data-confirm="Hapus foto ini dari {{ strtolower($title) }}?">@include('components.nav-icon',['icon'=>'trash'])<span>Hapus</span></button>
        </div>
      @endforeach
    </div>
  @else
    <div class="villa-photo-empty"><span>Belum ada foto {{ $role === 'gallery' ? 'galeri' : ($role === 'primary' ? 'display' : 'banner') }}</span></div>
  @endif
</section>
