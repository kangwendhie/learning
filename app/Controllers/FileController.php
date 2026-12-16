<?php

class FileController
{
    /** Unduh/tampilkan berkas privat dengan pemeriksaan hak akses. */
    public function show($id)
    {
        require_login();
        $f = db_one('SELECT * FROM files WHERE id = ?', [(int) $id]);
        if (!$f || !$this->canAccess($f)) {
            abort(404);
        }
        $path = BASE_PATH . '/storage/uploads/' . $f['stored_name'];
        if (strpos($f['stored_name'], '..') !== false || !is_file($path)) {
            abort(404, 'Berkas tidak ditemukan di server.');
        }
        $inlineTypes = ['application/pdf', 'image/png', 'image/jpeg', 'image/gif', 'image/webp', 'video/mp4', 'video/webm', 'audio/mpeg', 'audio/mp4', 'audio/wav', 'audio/x-wav'];
        $mime = $f['mime'] ?: 'application/octet-stream';
        $inline = in_array($mime, $inlineTypes, true) && !isset($_GET['download']);
        $name = str_replace(['"', "\r", "\n"], '', $f['original_name']);

        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . ($inline ? $mime : 'application/octet-stream'));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode($f['original_name']));
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        if ($mime !== 'application/pdf') {
            header("Content-Security-Policy: default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'");
        }
        readfile($path);
        exit;
    }

    private function canAccess($f)
    {
        $u = user();
        if ($u['role'] === 'admin' || (int) $f['user_id'] === (int) $u['id']) {
            return true;
        }
        // Lampiran materi
        $courseIds = array_column(db_all('SELECT course_id FROM lessons WHERE file_id = ?', [$f['id']]), 'course_id');
        $courseIds = array_merge($courseIds, array_column(db_all('SELECT course_id FROM assignments WHERE file_id = ?', [$f['id']]), 'course_id'));
        foreach (array_unique($courseIds) as $cid) {
            $c = db_one('SELECT * FROM courses WHERE id = ?', [$cid]);
            if ($c && (can_manage_course($c) || is_enrolled($cid))) {
                return true;
            }
        }
        // Berkas pengumpulan tugas: pemilik atau pengelola kelas
        $sub = db_one('SELECT s.user_id, a.course_id FROM submissions s JOIN assignments a ON a.id = s.assignment_id WHERE s.file_id = ?', [$f['id']]);
        if ($sub) {
            if ((int) $sub['user_id'] === (int) $u['id']) {
                return true;
            }
            $c = db_one('SELECT * FROM courses WHERE id = ?', [$sub['course_id']]);
            return $c && can_manage_course($c);
        }
        return false;
    }
}
