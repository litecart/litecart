<article class="category" data-id="<?php echo $category_id; ?>" data-name="<?php echo functions::escape_html($name); ?>">
  <a class="link" href="<?php echo functions::escape_html($link); ?>">
    <img class="img-responsive hidden-xs hidden-sm" src="<?php echo document::href_rlink(FS_DIR_STORAGE . $image['thumbnail']); ?>" srcset="<?php echo document::href_rlink(FS_DIR_STORAGE . $image['thumbnail']); ?> 1x, <?php echo document::href_rlink(FS_DIR_STORAGE . $image['thumbnail_2x']); ?> 2x"<?php echo settings::get('image_lazyload') ? ' loading="lazy"' : ''; ?> style="aspect-ratio: <?php echo $image['ratio']; ?>;" alt="">

    <div class="caption">
      <div class="name"><?php echo functions::escape_html($name); ?></div>
      <div class="short-description"><?php echo functions::escape_html($short_description); ?></div>
    </div>
  </a>
</article>