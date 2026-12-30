<?php
// Saves every form on people.php.
include "connection.php";
require_admin();
csrf_verify();
include "lib/ui.php";
include "lib/people.php";

$do = isset($_POST['do']) ? (string) $_POST['do'] : '';
$society = isset($_POST['society']) ? (int) $_POST['society'] : 0;
$societies = societies();

function done($kind, $msg, $society = 0)
{
    flash($kind, $msg);
    redirect('people.php' . ($society ? '?society=' . $society : ''));
}

if ($do === 'society' || $do === 'rename') {
    $name = trim(preg_replace('/\s+/', ' ', isset($_POST['name']) ? (string) $_POST['name'] : ''));
    if ($name === '' || strlen($name) > 120) {
        done('error', 'Write a society name of up to 120 letters');
    }
    foreach ($societies as $s) {
        if (strcasecmp($s['name'], $name) === 0 && ($do === 'society' || (int) $s['id'] !== $society)) {
            done('error', 'A society with this name already exists');
        }
    }
    if ($do === 'society') {
        db_query("INSERT INTO societies (name) VALUES (?)", 's', [$name]);
        done('success', 'Society added');
    }
    db_query("UPDATE societies SET name = ? WHERE id = ?", 'si', [$name, $society]);
    done('success', 'Society renamed');
}

if (!isset($societies[$society])) {
    done('error', 'Pick a society');
}

if ($do === 'people') {
    $known = people();
    $added = $skipped = 0;
    $bad = [];
    foreach (preg_split('/\R/', isset($_POST['lines']) ? (string) $_POST['lines'] : '') as $n => $line) {
        if (trim($line) === '') {
            continue;
        }
        $parts = preg_split('/[,;\t]/', $line, 2);
        $id = trim($parts[0], " \"\t");
        $name = normalize_name(isset($parts[1]) ? trim($parts[1], " \",;\t") : '');
        if ($id === '' || $name === '' || strlen($id) > 64 || strlen($name) > 255) {
            $bad[] = $n + 1;
        } elseif (isset($known[id_key($id)])) {
            $skipped++;
        } else {
            db_query("INSERT INTO idtable (employee_id, name, society_id) VALUES (?, ?, ?)", 'ssi', [$id, $name, $society]);
            $known[id_key($id)] = true;
            $added++;
        }
    }
    if ($bad) {
        flash('error', t('These lines need an Employee ID, a comma and a name: %s', implode(', ', array_slice($bad, 0, 20))));
    }
    done('success', t('%s added, %s already on the list', $added, $skipped), $society);
}

if ($do === 'move') {
    $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? array_filter($_POST['ids'], 'is_string') : [];
    if (!$ids) {
        done('error', 'Tick at least one person');
    }
    foreach ($ids as $id) {
        db_query("UPDATE idtable SET society_id = ? WHERE employee_id = ?", 'is', [$society, $id]);
    }
    done('success', t('%s moved', count($ids)), $society);
}

done('error', 'Invalid request.');
