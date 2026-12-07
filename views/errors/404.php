<?php $message = $message ?? 'La página que buscas no existe o fue movida.'; ?>
<div class="card" style="max-width:760px;margin:20px auto;">
    <div class="card-body">
        <div class="empty" style="padding:34px 10px;">
            <div class="empty-icon" style="width:72px;height:72px;font-size:28px;font-weight:800;color:var(--primary);">404</div>
            <h3>Página no encontrada</h3>
            <p><?= e($message) ?></p>
            <a class="btn btn-primary" href="<?= url('') ?>">Ir al dashboard</a>
        </div>
    </div>
</div>
