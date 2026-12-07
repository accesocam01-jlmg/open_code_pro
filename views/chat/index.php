<?php
$conversations = $conversations ?? [];
$active = $active ?? null;
$messages = $messages ?? [];
?>
<div class="section-grid" style="grid-template-columns:280px 1fr;gap:18px;align-items:start;">
  <article class="card">
    <div class="card-head"><div><h2>Conversaciones</h2></div></div>
    <div class="card-body">
      <form action="<?= url('chat') ?>" method="post" style="margin-bottom:12px;">
        <?= csrf_field() ?>
        <input type="hidden" name="title" value="Nueva conversación">
        <button class="btn btn-primary btn-sm" type="submit" style="width:100%"><?= icon('plus','icon icon-sm') ?> Nueva conversación</button>
      </form>
      <?php if ($conversations === []): ?>
        <p class="muted">Sin conversaciones.</p>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:6px;">
          <?php foreach ($conversations as $c): $is = $active && (int)$active['id']===(int)$c['id']; ?>
            <a class="chip" href="<?= url('chat?c='.(int)$c['id']) ?>" style="justify-content:flex-start;<?= $is?'border-color:var(--brand);background:var(--surface-2);':'' ?>">
              <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:210px;"><?= e($c['title']) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="divider"></div>
      <p class="muted tiny">Configura <span class="mono">CHAT_API_KEY</span> (y opcional <span class="mono">CHAT_API_BASE</span>, <span class="mono">CHAT_MODEL</span>) en el entorno del servidor. No se guardan en BD.</p>
    </div>
  </article>

  <article class="card">
    <div class="card-head">
      <div>
        <h2><?= e($active['title'] ?? 'Chat') ?></h2>
        <p><?= $active ? 'Conversación #'.(int)$active['id'] : 'Crea una conversación para comenzar.' ?></p>
      </div>
      <?php if ($active): ?>
        <form action="<?= url('chat/'.(int)$active['id'].'/delete') ?>" method="post" data-confirm="¿Eliminar esta conversación?">
          <?= csrf_field() ?>
          <button class="btn btn-danger btn-sm" type="submit">Eliminar</button>
        </form>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <?php if (!$active): ?>
        <div class="empty"><div class="empty-icon"><?= icon('terminal') ?></div><h3>Sin conversación activa</h3><p>Crea una nueva conversación.</p></div>
      <?php else: ?>
        <div id="chat-messages" style="display:flex;flex-direction:column;gap:12px;max-height:52vh;overflow:auto;padding:6px 2px;">
          <?php if ($messages === []): ?>
            <p class="muted">Envía un mensaje para comenzar.</p>
          <?php endif; ?>
          <?php foreach ($messages as $m): $mine = $m['role'] === 'user'; ?>
            <div style="display:flex;justify-content:<?= $mine?'flex-end':'flex-start' ?>;">
              <div style="max-width:78%;padding:12px 14px;border-radius:14px;border:1px solid var(--border);background:<?= $mine?'var(--brand-soft)':'var(--surface-2)' ?>;">
                <div class="muted tiny" style="margin-bottom:6px;"><?= $mine?'Tú':'Asistente' ?> · <?= e(format_datetime($m['created_at'])) ?></div>
                <div style="white-space:pre-wrap;line-height:1.55;"><?= e($m['content']) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="divider"></div>
        <form action="<?= url('chat/'.(int)$active['id'].'/send') ?>" method="post" data-loading>
          <?= csrf_field() ?>
          <div class="field">
            <label for="message">Mensaje</label>
            <textarea class="textarea" id="message" name="message" rows="4" required placeholder="Escribe tu mensaje..."></textarea>
          </div>
          <div style="display:flex;gap:10px;justify-content:flex-end;">
            <button class="btn btn-primary" type="submit"><?= icon('send','icon icon-sm') ?> Enviar</button>
          </div>
        </form>
        <script>const el=document.getElementById('chat-messages'); if(el) el.scrollTop=el.scrollHeight;</script>
      <?php endif; ?>
    </div>
  </article>
</div>
