<?php

class NotificationController
{
    public function index()
    {
        require_login();
        $total = (int) db_val('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [uid()]);
        $p = paginate($total, 25);
        $items = db_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . (int) $p['offset'] . ', ' . (int) $p['per'], [uid()]);
        view('notifications/index', ['title' => 'Notifikasi', 'items' => $items, 'p' => $p]);
    }

    public function open($id)
    {
        require_login();
        $n = db_one('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [(int) $id, uid()]);
        if (!$n) {
            abort(404);
        }
        db_update('notifications', ['is_read' => 1], 'id = ?', [$n['id']]);
        redirect($n['link'] && $n['link'][0] === '/' ? $n['link'] : '/notifications');
    }

    public function readAll()
    {
        require_login();
        db_query('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [uid()]);
        // hapus notifikasi lama (> 90 hari)
        db_query('DELETE FROM notifications WHERE user_id = ? AND created_at < ?', [uid(), date('Y-m-d H:i:s', time() - 86400 * 90)]);
        flash('success', 'Semua notifikasi ditandai sudah dibaca.');
        back('/notifications');
    }
}
