<?php
if (!isset($esc) || !($esc instanceof Closure))
  $esc = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$cut = function ($v) use ($esc) {
  $limit = 200;
  $s = (string)$v;
  if (mb_strlen($s, 'UTF-8') <= $limit) return $esc($s);
  return '<details><summary>' . $esc(mb_substr($s, 0, $limit, 'UTF-8')) . '&hellip;</summary><div>' . $esc($s) . '</div></details>';
};
?>
<?php if ($show_error): ?>
      <br><b>Class:</b> <?= $esc($type) ?> [<?= $esc($code) ?>]
      <br><b>Message:</b> <?= $cut($message) ?><br>
      <b>File:</b> <?= $cut($file) ?><br>
      <b>Line:</b> <?= $esc($line) ?>
      <?php if (!empty($prev_errors)): ?>
      <br><details>
        <summary><b>Exception chain (<?= count($prev_errors) ?>)</b></summary>
        <ol style="margin: .5em 0 0 1.2em; padding: 0">
          <?php foreach ($prev_errors as $prev): ?>
          <li>
            <b><?= $esc($prev['type']) ?></b> [<?= $esc($prev['code']) ?>] <?= $cut($prev['message']) ?><br>
            <?= $cut($prev['file']) ?>:<?= $esc($prev['line']) ?>
          </li>
          <?php endforeach ?>
        </ol>
      </details>
      <?php endif ?>
      <?php if (!empty($trace)): ?>
      <br><details>
        <summary><b>Trace</b></summary>
        <pre style="margin: .5em 0; white-space: pre-wrap"><?= $esc($trace) ?></pre>
      </details>
      <?php endif ?>
<?php endif ?>
