<?php $message = $message ?? 'Tu sesión expiró o el formulario ya no es válido.'; ?>
<div class="card" style="max-width:760px;margin:20px auto;">
    <div class="card-body">
        <div class="empty" style="padding:34px 10px;">
            <div class="empty-icon" style="width:72px;height:72px;font-size:28px;font-weight:800;color:var(--warning);">419</div>
            <h3>Sesión expirada</h3>
            <p><?= e($message) ?></p>
            <a class="btn btn-primary" href="<?= url('login') ?>">Volver a iniciar sesión</a>
        </div>
    </div>
</div>
