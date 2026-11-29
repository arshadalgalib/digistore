<?php
/**
 * DigiStore Support Desk — Email notifications
 *
 * @package DigiStore
 */

if (!defined('ABSPATH')) {
    exit;
}

function dsp_notifications_enabled($event) {
    return (bool)apply_filters('dsp_notify_' . $event, true);
}

function dsp_staff_ids() {
    $ids = get_users([
        'role__in' => ['administrator', 'shop_manager'],
        'fields'   => 'ID',
        'number'   => 50,
    ]);
    return array_map('intval', (array)$ids);
}

function dsp_display_name($user_id, $fallback = '') {
    $user = get_userdata((int)$user_id);
    if ($user && !empty($user->display_name)) {
        return $user->display_name;
    }
    return $fallback !== '' ? $fallback : __('Customer', 'digistore');
}

function dsp_notify_new_ticket($ticket_id) {
    if (!dsp_notifications_enabled('new')) return;
    $ticket = dsp_get_ticket((int)$ticket_id);
    if (!$ticket) return;

    $author = dsp_display_name($ticket['user_id'], $ticket['guest_name']);
    $first = $ticket['messages'][0]['message'] ?? '';
    foreach (dsp_staff_ids() as $staff_id) {
        $staff = get_userdata($staff_id);
        if (!$staff || empty($staff->user_email)) continue;
        wp_mail(
            $staff->user_email,
            sprintf('[%s] %s #%s: %s', get_bloginfo('name'), __('New ticket', 'digistore'), $ticket['number'], $ticket['subject']),
            sprintf(
                "%s #%s (%s)\n\n%s\n\n%s: %s",
                __('New ticket', 'digistore'),
                $ticket['number'],
                $author,
                wp_strip_all_tags($first),
                __('View', 'digistore'),
                admin_url('admin.php?page=digistore-support&ticket=' . $ticket_id)
            )
        );
    }
}

function dsp_notify_new_reply($ticket_id, $message_id) {
    global $wpdb;
    if (!dsp_notifications_enabled('reply')) return;
    $ticket = dsp_get_ticket((int)$ticket_id);
    if (!$ticket) return;

    $message = $wpdb->get_row($wpdb->prepare(
        'SELECT * FROM ' . dsp_table('messages') . ' WHERE id = %d',
        (int)$message_id
    ), ARRAY_A);
    if (!$message) return;

    $from_staff = !(int)$message['is_customer'];
    if ($from_staff) {
        // Staff replied → notify the customer (or guest).
        $email = '';
        $guest_email = sanitize_email($ticket['guest_email'] ?? '');
        if ($guest_email && is_email($guest_email)) {
            $email = $guest_email;
        } elseif ((int)$ticket['user_id']) {
            $customer = get_userdata((int)$ticket['user_id']);
            $email = $customer ? sanitize_email($customer->user_email) : '';
        }
        if (!$email || !is_email($email)) return;
        $link = (int)$ticket['user_id']
            ? dsp_account_url(['ticket' => $ticket_id])
            : dsp_share_url($ticket_id);
        wp_mail(
            $email,
            sprintf('[%s] %s #%s: %s', get_bloginfo('name'), __('New reply', 'digistore'), $ticket['number'], $ticket['subject']),
            sprintf(
                "%s #%s\n\n%s\n\n%s: %s",
                __('New reply on ticket', 'digistore'),
                $ticket['number'],
                wp_strip_all_tags($message['message']),
                __('View', 'digistore'),
                $link
            )
        );
    } else {
        // Customer replied → notify assigned agent, else all staff.
        $recipients = [];
        if ((int)$ticket['assigned_to']) {
            $agent = get_userdata((int)$ticket['assigned_to']);
            if ($agent && !empty($agent->user_email)) {
                $recipients[] = $agent->user_email;
            }
        }
        if (!$recipients) {
            foreach (dsp_staff_ids() as $staff_id) {
                $staff = get_userdata($staff_id);
                if ($staff && !empty($staff->user_email)) {
                    $recipients[] = $staff->user_email;
                }
            }
        }
        foreach (array_unique($recipients) as $email) {
            wp_mail(
                $email,
                sprintf('[%s] %s #%s: %s', get_bloginfo('name'), __('Customer reply', 'digistore'), $ticket['number'], $ticket['subject']),
                sprintf(
                    "%s #%s\n\n%s\n\n%s: %s",
                    __('Customer replied on ticket', 'digistore'),
                    $ticket['number'],
                    wp_strip_all_tags($message['message']),
                    __('View', 'digistore'),
                    admin_url('admin.php?page=digistore-support&ticket=' . $ticket_id)
                )
            );
        }
    }
}

function dsp_notify_status_change($ticket_id, $new_status) {
    if (!dsp_notifications_enabled('status')) return;
    $ticket = dsp_get_ticket((int)$ticket_id);
    if (!$ticket) return;

    $email = '';
    $guest_email = sanitize_email($ticket['guest_email'] ?? '');
    if ($guest_email && is_email($guest_email)) {
        $email = $guest_email;
    } elseif ((int)$ticket['user_id']) {
        $customer = get_userdata((int)$ticket['user_id']);
        $email = $customer ? sanitize_email($customer->user_email) : '';
    }
    if (!$email || !is_email($email)) return;

    $statuses = dsp_statuses();
    $label = $statuses[$new_status] ?? $new_status;
    $link = (int)$ticket['user_id']
        ? dsp_account_url(['ticket' => $ticket_id])
        : dsp_share_url($ticket_id);
    wp_mail(
        $email,
        sprintf('[%s] %s #%s: %s', get_bloginfo('name'), __('Ticket status', 'digistore'), $ticket['number'], $label),
        sprintf(
            "%s #%s: %s\n\n%s: %s",
            __('Your ticket status changed', 'digistore'),
            $ticket['number'],
            $label,
            __('View', 'digistore'),
            $link
        )
    );
}
