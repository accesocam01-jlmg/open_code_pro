<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Services\ChatService;

final class ChatController extends BaseController
{
    public function index(): void
    {
        $uid = $this->currentUserId();
        $convs = Database::fetchAll('SELECT * FROM chat_conversations WHERE user_id=? ORDER BY updated_at DESC, id DESC LIMIT 50', [$uid]);
        $activeId = query_int('c', 0);
        $active = null; $messages = [];
        if ($activeId > 0) {
            $active = Database::fetch('SELECT * FROM chat_conversations WHERE id=? AND user_id=?', [$activeId, $uid]);
        }
        if (!$active && $convs !== []) {
            $active = $convs[0];
        }
        if ($active) {
            $messages = Database::fetchAll('SELECT * FROM chat_messages WHERE conversation_id=? ORDER BY id ASC LIMIT 200', [(int)$active['id']]);
        }
        $this->render('chat/index', [
            'title' => 'Chatbot · ' . config('app.name'),
            'pageTitle' => 'Chatbot',
            'pageSubtitle' => 'Asistente conversacional (usa API configurada por entorno; sin secretos en BD).',
            'conversations' => $convs,
            'active' => $active,
            'messages' => $messages,
        ]);
    }

    public function store(): void
    {
        verify_csrf();
        $uid = $this->currentUserId();
        $title = trim((string)($_POST['title'] ?? 'Nueva conversación'));
        if ($title === '') $title = 'Nueva conversación';
        $id = Database::insert('chat_conversations', [
            'user_id'=>$uid,'title'=>mb_substr($title,0,180),'model'=>trim((string)(getenv('CHAT_MODEL') ?: 'gpt-4o-mini')),
            'created_at'=>gmdate('Y-m-d H:i:s'),'updated_at'=>gmdate('Y-m-d H:i:s'),
        ]);
        redirect('chat?c='.$id);
    }

    public function send(array $params): void
    {
        verify_csrf();
        $uid = $this->currentUserId();
        $id = $this->id($params);
        $conv = Database::fetch('SELECT * FROM chat_conversations WHERE id=? AND user_id=?', [$id,$uid]);
        if (!$conv) abort(404,'Conversación no encontrada.');
        $content = trim((string)($_POST['message'] ?? ''));
        if ($content === '') { redirect('chat?c='.$id); }
        $now = gmdate('Y-m-d H:i:s');
        Database::insert('chat_messages', ['conversation_id'=>$id,'role'=>'user','content'=>$content,'created_at'=>$now]);
        // build context
        $rows = Database::fetchAll('SELECT role,content FROM chat_messages WHERE conversation_id=? ORDER BY id DESC LIMIT 20', [$id]);
        $rows = array_reverse($rows);
        $msgs = [['role'=>'system','content'=>'Eres el asistente de OpenCode Enterprise. Responde de forma clara, práctica y segura. No inventes credenciales ni ejecutes acciones destructivas.']];
        foreach ($rows as $r) $msgs[] = ['role'=>$r['role'], 'content'=>$r['content']];

        $res = ChatService::reply($msgs);
        if ($res['ok']) {
            Database::insert('chat_messages', ['conversation_id'=>$id,'role'=>'assistant','content'=>$res['content'],'meta'=>json_encode(['model'=>$res['model'] ?? null], JSON_UNESCAPED_UNICODE),'created_at'=>gmdate('Y-m-d H:i:s')]);
            // update title from first message
            if (($conv['title'] ?? '') === 'Nueva conversación') {
                $t = mb_substr(preg_replace('/\s+/', ' ', $content) ?? $content, 0, 60);
                Database::update('chat_conversations', ['title'=>$t,'updated_at'=>gmdate('Y-m-d H:i:s')], 'id=?', [$id]);
            } else {
                Database::update('chat_conversations', ['updated_at'=>gmdate('Y-m-d H:i:s')], 'id=?', [$id]);
            }
        } else {
            Database::insert('chat_messages', ['conversation_id'=>$id,'role'=>'assistant','content'=>'⚠️ '.$res['error'],'meta'=>json_encode(['error'=>true], JSON_UNESCAPED_UNICODE),'created_at'=>gmdate('Y-m-d H:i:s')]);
            Database::update('chat_conversations', ['updated_at'=>gmdate('Y-m-d H:i:s')], 'id=?', [$id]);
        }
        redirect('chat?c='.$id);
    }

    public function destroy(array $params): void
    {
        verify_csrf();
        $uid = $this->currentUserId();
        $id = $this->id($params);
        Database::delete('chat_conversations', 'id=? AND user_id=?', [$id,$uid]);
        redirect('chat');
    }
}
