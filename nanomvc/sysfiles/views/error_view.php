<?php if (!$outputed): ?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8">
    <title>NanoMVC Error</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="An unexpected error occurred while processing your request.">
    <style>
    body {
      font-family: system-ui, sans-serif;
      background-color: #fff;
      color: #000;
    }
    h1 {
      font-size: 1.5em;
      color: #600;
      margin-bottom: 1em;
    }
    </style>
  </head>
  <body>
    <h1>NanoMVC Error</h1>
<?php endif ?>

<?php
$esc = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
    <div style="display: block; margin: 1em 0; padding: .33em 6px; background-color: #fcc; border: 1px solid #600; color: #600; text-align: left; overflow-wrap: anywhere">
      <b><?= $esc($err_kind) ?> error:</b> <?= $esc($code_val) ?>
      <?php $view->sysview('error_diag', get_defined_vars()) ?>
    </div>

<?php if (!$outputed): ?>
  </body>
</html>
<?php endif ?>
