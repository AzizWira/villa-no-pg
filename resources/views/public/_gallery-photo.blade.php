<button type="button" class="gallery-open" data-gallery-open="<?= $index ?>" aria-label="Buka foto <?= $index+1 ?>">
  <img loading="lazy" decoding="async" src="<?= upload_url($media['path']) ?>" alt="<?= e($media['alt_text'] ?: 'Galeri '.$villa['name']) ?>">
  <?php if($isIllustration($media['path'])): ?><span class="label-photo-illustration">Foto ilustrasi</span><?php endif; ?>
</button>
