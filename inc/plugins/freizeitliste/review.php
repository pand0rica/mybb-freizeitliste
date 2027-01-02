<?php
/**
 * Freizeitliste - adapter for the character sheet review of the "steckbriefe" plugin.
 *
 * Hook steckbriefe_review_extra: shows the team what the account takes part in, is the
 * contact for, or has submitted. Display only; nothing here blocks a submission.
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

function freizeitliste_review_box($uid)
{
    global $db, $lang, $templates;

    $uid = (int)$uid;
    if ($uid <= 0 || !$db->table_exists('freizeit_entries')) {
        return '';
    }
    FreizeitlisteCore::load_language();
    $p = TABLE_PREFIX;
    $items = '';
    $open = false;

    $query = $db->query("SELECT e.title, t.rolle FROM {$p}freizeit_participants t
        INNER JOIN {$p}freizeit_entries e ON (e.id = t.entry_id)
        WHERE t.user_id = {$uid} ORDER BY e.title");
    while ($row = $db->fetch_array($query)) {
        $role = trim((string)$row['rolle']);
        $items .= '<li>' . htmlspecialchars_uni($row['title'])
            . ($role !== '' ? ' (' . htmlspecialchars_uni($role) . ')' : '') . '</li>';
    }

    $query = $db->query("SELECT e.title FROM {$p}freizeit_contacts c
        INNER JOIN {$p}freizeit_entries e ON (e.id = c.entry_id)
        WHERE c.user_id = {$uid} ORDER BY e.title");
    while ($row = $db->fetch_array($query)) {
        $items .= '<li>' . htmlspecialchars_uni($row['title']) . ' (' . $lang->freizeit_review_contact . ')</li>';
    }

    $query = $db->simple_select('freizeit_entries', 'title', "created_by = {$uid} AND status = 'pending'", array('order_by' => 'title'));
    while ($row = $db->fetch_array($query)) {
        $open = true;
        $items .= '<li>' . htmlspecialchars_uni($row['title']) . ' <strong>(' . $lang->freizeit_review_pending . ')</strong></li>';
    }

    $query = $db->query("SELECT e.title FROM {$p}freizeit_pending_changes c
        INNER JOIN {$p}freizeit_entries e ON (e.id = c.entry_id)
        WHERE c.created_by = {$uid} AND c.type = 'contact_change' ORDER BY e.title");
    while ($row = $db->fetch_array($query)) {
        $open = true;
        $items .= '<li>' . htmlspecialchars_uni($row['title']) . ' <strong>(' . $lang->freizeit_review_change . ')</strong></li>';
    }

    $content = $items !== '' ? '<ul>' . $items . '</ul>' : '<p>' . $lang->freizeit_review_empty . '</p>';
    $link = '<a href="freizeit.php">' . $lang->freizeit_review_open . '</a>';
    if ($open) {
        $link .= ' | <a href="modcp.php?action=freizeit_queue">' . $lang->freizeit_review_queue . '</a>';
    }

    $freizeit_review = '';
    eval('$freizeit_review = "' . $templates->get('freizeit_review') . '";');
    return $freizeit_review;
}
