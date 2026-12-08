<?php if (! empty($errors[$field])): ?>
    <small class="field-error mono" id="<?= esc($field) ?>-error"><?= esc($errors[$field]) ?></small>
<?php endif; ?>
