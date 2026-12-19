<?php if (!isset($product)) exit; ?>
      <span class="snc-stock-photo">
        <?php if ($product['has_image']): ?>
          <img src="../api/menu-image.php?id=<?= (int)$product['id'] ?>" alt="" loading="lazy">
        <?php elseif (stripos($product['name'],'fries')!==false): ?>
          <svg viewBox="0 0 32 36" aria-hidden="true"><path d="M6 17 4 8l4-1 2 11M10 16V4h4v14M14 16V1h4v16M18 16l1-11 4 1-1 12M23 17l2-8 4 1-3 8M4 15h6q6 8 12 0h6l-4 18H8z"/></svg>
        <?php else: ?>
          <svg viewBox="0 0 32 36" aria-hidden="true"><path d="M3 11 16 4l13 7v14l-13 7-13-7zM3 11l13 7 13-7M16 18v14M10 8l13 7"/></svg>
        <?php endif; ?>
      </span>
