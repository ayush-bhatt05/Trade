<?php if ($message = flash('success')): ?>
    <div class="container mt-3">
        <div class="alert alert-success">
            <i class="fa fa-check-circle"></i>
            <?= e($message) ?>
        </div>
    </div>
<?php endif; ?>
<?php if ($message = flash('error')): ?>
    <div class="container mt-3">
        <div class="alert alert-danger">
            <i class="fa fa-exclamation-circle"></i>
            <?= e($message) ?>
        </div>
    </div>
<?php endif; ?>
