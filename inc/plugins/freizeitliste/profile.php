<?php
/**
 * Freizeitliste - activities of a character in the member profile.
 *
 * Variable for the member_profile templates:
 *   {$freizeit_profile}  heading and list of the activities (templates
 *                        freizeit_profile and freizeit_profile_item)
 * It stays empty if the account takes part in nothing or the viewer may not see
 * participant lists.
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

function freizeitliste_profile_build()
{
    global $db, $lang, $templates, $memprofile, $freizeit_profile;

    $freizeit_profile = '';
    $uid = empty($memprofile['uid']) ? 0 : (int)$memprofile['uid'];
    if ($uid <= 0 || !FreizeitlisteCore::can_view_participants() || !$db->table_exists('freizeit_entries')) {
        return;
    }

    $p = TABLE_PREFIX;
    $query = $db->query("SELECT e.id, e.category_id, e.title, e.ort, e.zeit, c.name AS category,
            t.rolle, t.id AS participant_id, k.id AS contact_id
        FROM {$p}freizeit_entries e
        INNER JOIN {$p}freizeit_categories c ON (c.id = e.category_id)
        LEFT JOIN {$p}freizeit_participants t ON (t.entry_id = e.id AND t.user_id = {$uid})
        LEFT JOIN {$p}freizeit_contacts k ON (k.entry_id = e.id AND k.user_id = {$uid})
        WHERE e.status = 'approved' AND (t.id IS NOT NULL OR k.id IS NOT NULL)
        ORDER BY c.displayorder, c.name, e.title");

    FreizeitlisteCore::load_language();
    $items = '';
    $previous = null;
    while ($row = $db->fetch_array($query)) {
        $roles = array();
        if (trim((string)$row['rolle']) !== '') {
            $roles[] = htmlspecialchars_uni(trim((string)$row['rolle']));
        }
        if ($row['contact_id']) {
            $roles[] = $lang->freizeit_profile_contact;
        }
        $activity_role = implode(', ', $roles);
        // A dash or nothing stands for "no fixed value".
        $when = array();
        foreach (array('zeit', 'ort') as $key) {
            $value = trim((string)$row[$key]);
            if ($value !== '' && $value !== '-') {
                $when[$key] = htmlspecialchars_uni($value);
            }
        }
        $activity_time = isset($when['zeit']) ? $when['zeit'] : '';
        $activity_place = isset($when['ort']) ? $when['ort'] : '';
        $activity_title = htmlspecialchars_uni((string)$row['title']);
        // Named once per group; "<wbr>" lets names such as "A/B" wrap after the slash.
        $activity_category = '';
        if ($row['category_id'] !== $previous) {
            $activity_category = str_replace('/', '/<wbr>', htmlspecialchars_uni((string)$row['category']));
            $previous = $row['category_id'];
        }
        $activity_url = 'freizeit.php?cat=' . (int)$row['category_id'];

        eval('$items .= "' . $templates->get('freizeit_profile_item') . '";');
    }

    if ($items !== '') {
        eval('$freizeit_profile = "' . $templates->get('freizeit_profile') . '";');
    }
}
