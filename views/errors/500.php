<?php $message = $message ?? 'Ocurrió un problema inesperado. El evento fue registrado en los logs.'; ?>
<div class="card" style="max-width:760px;margin:20px auto;">
    <div class="card-body">
        <div class="empty" style="padding:34px 10px;">
            <div class="empty-icon" style="width:72px;height:72px;font-size:28px;font-weight:800;color:var(--danger);">500</div>
            <h3>Error interno</h3>
            <p><?= e($message) ?></p>
            <a class="btn btn-primary" href="<?= url('') ?>">Ir al inicio</a>
        </div>
    </div>
</div>
