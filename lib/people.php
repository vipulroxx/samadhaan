<?php
/*
 * Societies and the people in them. Include it after connection.php.
 * A person's society is kept in idtable, the list of who may create an account.
 */

/** Upper-case, without Mr/Ms/Mrs/Dr in front, so "Mr. Ravi Kumar" and "RAVI KUMAR" match. */
function normalize_name($name)
{
    $name = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $name)));
    return trim(preg_replace('/^(?:(?:MRS|MR|MS|DR)(?:\.\s*|\s+))+/', '', $name));
}

/** All societies: id => ['id', 'name', 'acc_houses']. */
function societies()
{
    static $all = null;
    if ($all === null) {
        $all = [];
        foreach (mysqli_fetch_all(db_query("SELECT id, name, acc_houses FROM societies ORDER BY name"), MYSQLI_ASSOC) as $s) {
            $all[(int) $s['id']] = $s;
        }
    }
    return $all;
}

function id_key($employeeId)
{
    return strtoupper(trim((string) $employeeId));
}

/**
 * Everyone on the society list, with their society, account and number of concerns.
 * Matched here and not in SQL, because old tables can have different collations.
 */
function people()
{
    static $people = null;
    if ($people !== null) {
        return $people;
    }
    $raised = [];
    foreach (mysqli_fetch_all(db_query("SELECT userid, COUNT(*) AS n FROM concern GROUP BY userid"), MYSQLI_ASSOC) as $c) {
        $raised[(int) $c['userid']] = (int) $c['n'];
    }
    $people = [];
    foreach (mysqli_fetch_all(db_query("SELECT employee_id, name, society_id FROM idtable ORDER BY name"), MYSQLI_ASSOC) as $p) {
        $people[id_key($p['employee_id'])] = [
            'employee_id' => $p['employee_id'], 'name' => $p['name'], 'society' => (int) $p['society_id'],
            'users' => [], 'concerns' => 0,
        ];
    }
    foreach (mysqli_fetch_all(db_query("SELECT id, employee_id FROM users"), MYSQLI_ASSOC) as $u) {
        $k = id_key($u['employee_id']);
        if (isset($people[$k])) {
            $people[$k]['users'][] = (int) $u['id'];
            $people[$k]['concerns'] += isset($raised[(int) $u['id']]) ? $raised[(int) $u['id']] : 0;
        }
    }
    return $people;
}

/** Account id => society id (0 when the person is in no society). */
function user_societies()
{
    $map = [];
    foreach (people() as $p) {
        foreach ($p['users'] as $id) {
            $map[$id] = $p['society'];
        }
    }
    return $map;
}

/** The signed-in resident's society, or null. */
function my_society()
{
    $row = mysqli_fetch_assoc(db_query("SELECT society_id FROM idtable WHERE employee_id = ? LIMIT 1", 's', [$_SESSION['employee_id']]));
    $id = $row ? (int) $row['society_id'] : 0;
    $all = societies();
    return isset($all[$id]) ? $all[$id] : null;
}
