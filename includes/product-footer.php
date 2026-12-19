<?php if (!isset($stockHint,$pageFilters)) exit; ?>
<footer class="snc-stock-footer">
  <span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 11v6M12 7v.5"/></svg><?= htmlspecialchars($stockHint,ENT_QUOTES,'UTF-8') ?></span>
  <nav aria-label="Product pages">
    <?php foreach ([-1=>'Previous',1=>'Next'] as $step=>$text):
        $target=$page+$step;
        if ($step===1): ?><span>Page <?= $page ?> of <?= $pages ?></span><?php endif; ?>
        <a aria-label="<?= $text ?> page" <?php if ($target>=1 && $target<=$pages): ?>href="?<?= htmlspecialchars(http_build_query($pageFilters+['page'=>$target]),ENT_QUOTES,'UTF-8') ?>"<?php else: ?>aria-disabled="true"<?php endif; ?>>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $step===1?'M9 6l6 6-6 6':'M15 6l-6 6 6 6' ?>"/></svg>
        </a>
    <?php endforeach; ?>
  </nav>
</footer>
