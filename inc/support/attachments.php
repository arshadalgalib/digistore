<?php
/**
 * DigiStore Support Desk — Attachments (validated, private storage)
 *
 * @package DigiStore
 */

if (!defined('ABSPATH')) {
    exit;
}

function dsp_max_upload_bytes() {
    return (int)apply_filters('dsp_max_upload_bytes', 10 * 1024 * 1024);
}

function dsp_allowed_extensions() {
    return apply_filters('dsp_allowed_extensions', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'zip']);
}

function dsp_upload_dir() {
    $uploads = wp_upload_dir();
    $dir = trailingslashit($uploads['basedir']) . 'digistore-support';
    if (!file_exists($dir)) {
        wp_mkdir_p($dir);
    }
    // Block direct web access on both Apache 2.2 and Apache 2.4+; files are served through the download handler.
    $htaccess = $dir . '/.htaccess';
    $ht_rules = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n";
    if (!file_exists($htaccess) || false === strpos((string)@file_get_contents($htaccess), 'Require all denied')) {
        @file_put_contents($htaccess, $ht_rules);
    }
    $index = $dir . '/index.php';
    if (!file_exists($index)) {
        @file_put_contents($index, "<?php\n// Silence is golden.\n");
    }
    return $dir;
}

/**
 * Validate + store uploaded files for a message. Returns attached count.
 */
function dsp_attach_files($message_id, array $files) {
    global $wpdb;
    $message_id = (int)$message_id;
    if (!$message_id) return 0;

    $max       = dsp_max_upload_bytes();
    $max_files = max(1, (int)apply_filters('dsp_max_files_per_message', 5));
    $allowed   = dsp_allowed_extensions();
    $dir       = dsp_upload_dir();
    $attached  = 0;

    // Build explicit MIME allowlist scoped to allowed extensions.
    $all_mimes     = wp_get_mime_types();
    $allowed_mimes = [];
    foreach ($all_mimes as $exts => $mime) {
        foreach (explode('|', $exts) as $e) {
            if (in_array(strtolower($e), $allowed, true)) {
                $allowed_mimes[$exts] = $mime;
                break;
            }
        }
    }

    foreach ($files as $file) {
        if ($attached >= $max_files) {
            break;
        }
        if (!is_array($file) || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            continue;
        }
        if (isset($file['error']) && (int)$file['error'] !== UPLOAD_ERR_OK) {
            continue;
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > $max) {
            continue;
        }
        $original = sanitize_file_name($file['name'] ?? '');
        // Reject empty names and executable / double extensions.
        if ($original === '' || preg_match('/\.(php\d*|phtml|phar|exe|sh|bat|cmd|js|mjs|html?|svg|xml|htaccess)\b/i', $original)) {
            continue;
        }
        // Verify file content / magic bytes alongside extension.
        $check = wp_check_filetype_and_ext($file['tmp_name'], $original, $allowed_mimes);
        $ext   = strtolower((string)($check['ext'] ?? ''));
        $mime  = (string)($check['type'] ?? '');
        if ($ext === '' || $mime === '' || !in_array($ext, $allowed, true)) {
            continue;
        }
        try {
            $rand = bin2hex(random_bytes(10));
        } catch (Exception $e) {
            $rand = wp_generate_password(20, false, false);
        }
        $stored = sprintf('dsp-%d-%s.%s', $message_id, $rand, $ext);
        $dest = $dir . '/' . $stored;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            continue;
        }
        @chmod($dest, 0600);

        $ok = $wpdb->insert(dsp_table('attachments'), [
            'message_id' => $message_id,
            'file_name'  => $original,
            'file_path'  => $dest,
            'mime_type'  => $mime,
            'file_size'  => $size,
            'created_at' => current_time('mysql'),
        ]);
        if ($ok) {
            $attached++;
        } else {
            @unlink($dest);
        }
    }
    return $attached;
}

/**
 * Fetch an attachment if the user may access its ticket.
 */
function dsp_get_attachment($attachment_id, $user_id = 0) {
    global $wpdb;
    $attachment = $wpdb->get_row($wpdb->prepare(
        'SELECT a.*, m.ticket_id FROM ' . dsp_table('attachments') . ' a
         JOIN ' . dsp_table('messages') . ' m ON m.id = a.message_id
         WHERE a.id = %d',
        (int)$attachment_id
    ), ARRAY_A);
    if (!$attachment) return false;

    $ticket = dsp_get_ticket((int)$attachment['ticket_id']);
    if (!$ticket) return false;

    $user_id = $user_id ?: get_current_user_id();
    if (!dsp_can_view($ticket, $user_id)) {
        return false;
    }
    return $attachment;
}

function dsp_delete_attachments($message_id) {
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare(
        'SELECT * FROM ' . dsp_table('attachments') . ' WHERE message_id = %d',
        (int)$message_id
    ), ARRAY_A);
    foreach ((array)$rows as $row) {
        if (!empty($row['file_path']) && file_exists($row['file_path'])) {
            @unlink($row['file_path']);
        }
    }
    $wpdb->delete(dsp_table('attachments'), ['message_id' => (int)$message_id]);
}

/**
 * Normalize a $_FILES['files'] group into a flat file list.
 */
function dsp_normalize_uploads($group) {
    $files = [];
    if (!is_array($group) || empty($group['name'])) {
        return $files;
    }
    if (is_array($group['name'])) {
        foreach ($group['name'] as $i => $name) {
            $files[] = [
                'name'     => $name,
                'type'     => $group['type'][$i] ?? '',
                'tmp_name' => $group['tmp_name'][$i] ?? '',
                'size'     => (int)($group['size'][$i] ?? 0),
                'error'    => (int)($group['error'][$i] ?? UPLOAD_ERR_NO_FILE),
            ];
        }
    } elseif (!empty($group['tmp_name'])) {
        $files[] = [
            'name'     => $group['name'] ?? '',
            'type'     => $group['type'] ?? '',
            'tmp_name' => $group['tmp_name'],
            'size'     => (int)($group['size'] ?? 0),
            'error'    => (int)($group['error'] ?? UPLOAD_ERR_OK),
        ];
    }
    return $files;
}
