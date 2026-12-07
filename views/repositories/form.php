<?php $repo = $repo ?? null; ?>
<div class="card" style="max-width:760px;">
    <div class="card-head"><div><h2>Registrar repositorio GitHub</h2><p>Solo se registra el catálogo. La integración/importación real requiere análisis y decisión explícita.</p></div></div>
    <div class="card-body">
        <form action="<?= url('repositories') ?>" method="post" data-loading>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field"><label for="full_name">Repositorio (owner/repo) <span class="req">*</span></label><input class="input mono" id="full_name" name="full_name" value="<?= e((string) old('full_name')) ?>" required placeholder="github/awesome-copilot"></div>
                <div class="field"><label for="category">Categoría</label><input class="input" id="category" name="category" value="<?= e((string) old('category')) ?>" placeholder="Agentes IA, DevOps, Seguridad..."></div>
            </div>
            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= url('repositories') ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary">Registrar</button>
            </div>
        </form>
    </div>
</div>
