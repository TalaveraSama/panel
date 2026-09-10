<?php
/**
 * PANEL-OS 2 — Router único de API (JSON)
 * =========================================
 * Todas las peticiones del frontend pasan por aquí:
 *     api.php?a=<accion>
 *
 * Seguridad: sesión + CSRF (POST) + solo-AJAX + rate limit + roles.
 */

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/Accounts.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function fail(string $msg, int $code = 400): void
{
    out(['error' => $msg], $code);
}

/* ---------------- LOGIN (única acción pública) ---------------- */
$action = $_GET['a'] ?? '';

if ($action === 'login') {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Método no permitido', 405);

    $_SESSION['tries'] = $_SESSION['tries'] ?? 0;
    if ($_SESSION['tries'] >= ($CFG['login_max_retries'] ?? 5)) {
        sleep(min(8, $_SESSION['tries'] - 3));
    }

    $u = trim($_POST['username'] ?? '');
    $p = trim($_POST['password'] ?? '');

    if (!$u || !$p) fail('Campos vacíos');

    $stmt = db()->prepare("SELECT * FROM operators WHERE username=? LIMIT 1");
    $stmt->bind_param('s', $u);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row || !password_verify($p, $row['password'])) {
        $_SESSION['tries']++;
        fail('Credenciales incorrectas', 401);
    }

    session_regenerate_id(true);

    $_SESSION['uid']   = (int)$row['id'];
    $_SESSION['uname'] = $row['username'];
    $_SESSION['role']  = $row['role'];
    $_SESSION['tries'] = 0;
    $_SESSION['csrf']  = bin2hex(random_bytes(32));
    $_SESSION['ua']    = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $_SESSION['ts']    = time();

    out(['ok' => true, 'role' => $row['role'], 'csrf' => $_SESSION['csrf']]);
}

/* ---------------- Middleware para el resto ---------------- */

if (!is_logged()) fail('No autorizado', 401);

/* timeout */
if (isset($_SESSION['ts']) && (time() - $_SESSION['ts'] > ($CFG['session_lifetime'] ?? 1800))) {
    session_unset();
    session_destroy();
    fail('Sesión expirada', 401);
}
$_SESSION['ts'] = time();

/* anti-hijack (User-Agent) */
if (($_SESSION['ua'] ?? '') !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
    session_unset();
    session_destroy();
    fail('Sesión inválida', 401);
}

/* solo AJAX */
if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'xmlhttprequest') {
    fail('Acceso inválido', 403);
}

/* CSRF en POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tok = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!$tok || !hash_equals(csrf_token(), $tok)) fail('CSRF inválido', 403);
}

/* rate limit por sesión */
if (!isset($_SESSION['rl']) || time() - $_SESSION['rl']['t'] > 60) {
    $_SESSION['rl'] = ['n' => 0, 't' => time()];
}
if (++$_SESSION['rl']['n'] > ($CFG['rate_limit'] ?? 150)) fail('Rate limit', 429);

$UID  = current_uid();
$ROLE = current_role();

function need_admin(): void
{
    if (current_role() !== 'admin') fail('Solo administradores', 403);
}

/** nombres de cuenta visibles para el operador actual (para filtrar datos OSCam) */
function my_account_names(): ?array
{
    if (current_role() === 'admin') return null;   // admin ve todo

    $stmt = db()->prepare("SELECT username FROM accounts WHERE owner_id=?");
    $uid = current_uid();
    $stmt->bind_param('i', $uid);
    $stmt->execute();

    $names = [];
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) $names[$row['username']] = true;
    return $names;
}

/* ================================================================
 * ACCIONES
 * ============================================================== */
switch ($action) {

/* ---------- sesión ---------- */
case 'me':
    $stmt = db()->prepare("SELECT username, role, credits FROM operators WHERE id=?");
    $stmt->bind_param('i', $UID);
    $stmt->execute();
    $me = $stmt->get_result()->fetch_assoc() ?: [];
    out(['ok' => true, 'me' => $me, 'csrf' => csrf_token(), 'version' => PANEL2_VERSION]);

case 'logout':
    session_unset();
    session_destroy();
    out(['ok' => true]);

/* ---------- OSCam: estado global ---------- */
case 'oscam_status': {
    $st = oscam()->status();
    $mine = my_account_names();

    $clients = $st['clients'];
    if ($mine !== null) $clients = array_intersect_key($clients, $mine);

    out([
        'ok'      => true,
        'alive'   => $st['alive'],
        'version' => $st['version'],
        'error'   => $st['error'],
        'online'  => count($clients),
        'clients' => array_values($clients),
        'readers' => $ROLE === 'admin' ? $st['readers'] : [],
    ]);
}

/* ---------- OSCam: estadísticas por usuario ---------- */
case 'userstats': {
    need_admin();
    out(['ok' => true, 'stats' => oscam()->userStats()]);
}

/* ---------- OSCam: log en vivo ---------- */
case 'log': {
    need_admin();
    out(['ok' => true, 'lines' => oscam()->log(150)]);
}

/* ---------- OSCam: reiniciar reader ---------- */
case 'restart_reader': {
    need_admin();
    $label = trim($_POST['label'] ?? '');
    if ($label === '' || strlen($label) > 64) fail('Label inválido');
    out(['ok' => oscam()->restartReader($label)]);
}

/* ---------- OSCam: kill sesión ---------- */
case 'kill': {
    $user = trim($_POST['user'] ?? '');
    if (!OscamApi::validUsername($user)) fail('Usuario inválido');

    $mine = my_account_names();
    if ($mine !== null && !isset($mine[$user])) fail('No autorizado para este usuario', 403);

    $r = oscam()->killUser($user);
    out(['ok' => $r['ok'], 'msg' => $r['msg']]);
}

/* ---------- dashboard ---------- */
case 'dashboard': {
    if ($ROLE === 'admin') {
        $total  = (int)db()->query("SELECT COUNT(*) c FROM accounts")->fetch_assoc()['c'];
        $active = (int)db()->query("SELECT COUNT(*) c FROM accounts WHERE enabled=1")->fetch_assoc()['c'];
        $exp    = (int)db()->query("SELECT COUNT(*) c FROM accounts WHERE expire_at IS NOT NULL AND expire_at < CURDATE()")->fetch_assoc()['c'];
    } else {
        $q = db()->prepare("SELECT
            COUNT(*) t,
            SUM(enabled=1) a,
            SUM(expire_at IS NOT NULL AND expire_at < CURDATE()) e
            FROM accounts WHERE owner_id=?");
        $q->bind_param('i', $UID);
        $q->execute();
        $row = $q->get_result()->fetch_assoc();
        $total = (int)$row['t']; $active = (int)($row['a'] ?? 0); $exp = (int)($row['e'] ?? 0);
    }

    $stmt = db()->prepare("SELECT credits FROM operators WHERE id=?");
    $stmt->bind_param('i', $UID);
    $stmt->execute();
    $credits = (int)($stmt->get_result()->fetch_assoc()['credits'] ?? 0);

    $st = oscam()->status();
    $mine = my_account_names();
    $clients = $st['clients'];
    if ($mine !== null) $clients = array_intersect_key($clients, $mine);

    out([
        'ok' => true,
        'total' => $total, 'active' => $active, 'expired' => $exp,
        'credits' => $credits,
        'online' => count($clients),
        'oscam_alive' => $st['alive'],
        'oscam_version' => $st['version'],
    ]);
}

/* ---------- cuentas: listar ---------- */
case 'accounts': {
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = (int)($_GET['limit'] ?? 15);
    if (!in_array($limit, [15, 30, 50, 100], true)) $limit = 15;
    $search = trim($_GET['q'] ?? '');
    $offset = ($page - 1) * $limit;

    $where = ''; $params = []; $types = '';

    if ($ROLE !== 'admin') {
        $where = 'WHERE owner_id=?';
        $params[] = $UID; $types .= 'i';
    }
    if ($search !== '') {
        $where .= ($where ? ' AND ' : 'WHERE ') . 'username LIKE ?';
        $params[] = "%$search%"; $types .= 's';
    }

    $stmt = db()->prepare("SELECT COUNT(*) c FROM accounts $where");
    if ($types) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $total = (int)$stmt->get_result()->fetch_assoc()['c'];

    $sql = "SELECT a.id, a.username, a.expire_at, a.max_connections, a.enabled, a.owner_id, o.username owner
            FROM accounts a LEFT JOIN operators o ON o.id=a.owner_id
            $where ORDER BY a.id DESC LIMIT ? OFFSET ?";
    $params[] = $limit; $params[] = $offset; $types .= 'ii';

    $stmt = db()->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    $rows = [];
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) $rows[] = $row;

    out(['ok' => true, 'rows' => $rows, 'total' => $total]);
}

/* ---------- cuentas: crear ---------- */
case 'account_create': {
    $u    = trim($_POST['username'] ?? '');
    $p    = trim($_POST['password'] ?? '');
    $days = max(1, (int)($_POST['days'] ?? 30));
    $maxc = max(1, (int)($_POST['max_connections'] ?? 1));

    if (!OscamApi::validUsername($u)) fail('Usuario inválido (letras, números, . _ -, 2-64)');
    if (!OscamApi::validPassword($p)) fail('Password inválido (sin espacios, =, [, ], #)');

    $stmt = db()->prepare("SELECT id FROM accounts WHERE username=?");
    $stmt->bind_param('s', $u);
    $stmt->execute();
    if ($stmt->get_result()->fetch_assoc()) fail('El usuario ya existe');

    /* créditos: descuento atómico para resellers */
    if ($ROLE !== 'admin') {
        $stmt = db()->prepare("UPDATE operators SET credits=credits-1 WHERE id=? AND credits>0");
        $stmt->bind_param('i', $UID);
        $stmt->execute();
        if ($stmt->affected_rows === 0) fail('Sin créditos');
    }

    $exp = date('Y-m-d', strtotime("+$days days"));

    $stmt = db()->prepare("INSERT INTO accounts (username,password,expire_at,max_connections,enabled,owner_id) VALUES (?,?,?,?,1,?)");
    $stmt->bind_param('sssii', $u, $p, $exp, $maxc, $UID);

    if (!$stmt->execute()) {
        if ($ROLE !== 'admin') {
            db()->query("UPDATE operators SET credits=credits+1 WHERE id=" . $UID);
        }
        fail('No se pudo crear');
    }

    $pub = Accounts::publish();
    out(['ok' => true, 'publish' => $pub['msg']]);
}

/* ---------- cuentas: editar ---------- */
case 'account_update': {
    $id   = (int)($_POST['id'] ?? 0);
    $u    = trim($_POST['username'] ?? '');
    $p    = trim($_POST['password'] ?? '');
    $days = (int)($_POST['days'] ?? 0);
    $maxc = max(1, (int)($_POST['max_connections'] ?? 1));

    if ($id <= 0 || !OscamApi::validUsername($u)) fail('Datos inválidos');
    if ($p !== '' && !OscamApi::validPassword($p)) fail('Password inválido');

    $sql = "UPDATE accounts SET username=?, max_connections=?";
    $params = [$u, $maxc]; $types = 'si';

    if ($days > 0) {
        $sql .= ", expire_at = DATE_ADD(GREATEST(IFNULL(expire_at, CURDATE()), CURDATE()), INTERVAL ? DAY)";
        $params[] = $days; $types .= 'i';
    }
    if ($p !== '') {
        $sql .= ", password=?";
        $params[] = $p; $types .= 's';
    }

    if ($ROLE !== 'admin') {
        $sql .= " WHERE id=? AND owner_id=?";
        $params[] = $id; $params[] = $UID; $types .= 'ii';
    } else {
        $sql .= " WHERE id=?";
        $params[] = $id; $types .= 'i';
    }

    $stmt = db()->prepare($sql);
    $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) fail('No se pudo actualizar (¿duplicado?)');

    $pub = Accounts::publish();
    out(['ok' => true, 'publish' => $pub['msg']]);
}

/* ---------- cuentas: toggle ---------- */
case 'account_toggle': {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) fail('ID inválido');

    if ($ROLE !== 'admin') {
        $stmt = db()->prepare("UPDATE accounts SET enabled=1-enabled WHERE id=? AND owner_id=?");
        $stmt->bind_param('ii', $id, $UID);
    } else {
        $stmt = db()->prepare("UPDATE accounts SET enabled=1-enabled WHERE id=?");
        $stmt->bind_param('i', $id);
    }
    $stmt->execute();
    if ($stmt->affected_rows === 0) fail('Cuenta no encontrada');

    $pub = Accounts::publish();
    out(['ok' => true, 'publish' => $pub['msg']]);
}

/* ---------- cuentas: renovar rápido ---------- */
case 'account_renew': {
    $id   = (int)($_POST['id'] ?? 0);
    $days = max(1, (int)($_POST['days'] ?? 30));
    if ($id <= 0) fail('ID inválido');

    /* resellers pagan 1 crédito por renovación */
    if ($ROLE !== 'admin') {
        $stmt = db()->prepare("SELECT id FROM accounts WHERE id=? AND owner_id=?");
        $stmt->bind_param('ii', $id, $UID);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) fail('Cuenta no encontrada', 404);

        $stmt = db()->prepare("UPDATE operators SET credits=credits-1 WHERE id=? AND credits>0");
        $stmt->bind_param('i', $UID);
        $stmt->execute();
        if ($stmt->affected_rows === 0) fail('Sin créditos');
    }

    $stmt = db()->prepare("UPDATE accounts SET expire_at = DATE_ADD(GREATEST(IFNULL(expire_at, CURDATE()), CURDATE()), INTERVAL ? DAY) WHERE id=?");
    $stmt->bind_param('ii', $days, $id);
    $stmt->execute();

    $pub = Accounts::publish();
    out(['ok' => true, 'publish' => $pub['msg']]);
}

/* ---------- cuentas: eliminar ---------- */
case 'account_delete': {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) fail('ID inválido');

    if ($ROLE !== 'admin') {
        $stmt = db()->prepare("DELETE FROM accounts WHERE id=? AND owner_id=?");
        $stmt->bind_param('ii', $id, $UID);
    } else {
        $stmt = db()->prepare("DELETE FROM accounts WHERE id=?");
        $stmt->bind_param('i', $id);
    }
    $stmt->execute();
    if ($stmt->affected_rows === 0) fail('Cuenta no encontrada');

    $pub = Accounts::publish();
    out(['ok' => true, 'publish' => $pub['msg']]);
}

/* ---------- sincronización con OSCam ---------- */
case 'publish': {
    need_admin();
    $r = Accounts::publish();
    out(['ok' => $r['ok'], 'msg' => $r['msg']]);
}

case 'import': {
    need_admin();
    $r = Accounts::import($UID);
    out(['ok' => $r['ok'], 'msg' => $r['msg']]);
}

/* ---------- operadores (admins/resellers) ---------- */
case 'operators': {
    need_admin();
    $res = db()->query("SELECT o.id, o.username, o.role, o.credits,
        (SELECT COUNT(*) FROM accounts a WHERE a.owner_id=o.id) accounts
        FROM operators o ORDER BY o.id ASC");
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    out(['ok' => true, 'rows' => $rows]);
}

case 'operator_create': {
    need_admin();
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    $role = ($_POST['role'] ?? 'reseller') === 'admin' ? 'admin' : 'reseller';
    $credits = max(0, (int)($_POST['credits'] ?? 0));

    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $u)) fail('Usuario inválido');
    if (strlen($p) < 6) fail('Password mínimo 6 caracteres');

    $hash = password_hash($p, PASSWORD_DEFAULT);
    $stmt = db()->prepare("INSERT INTO operators (username,password,role,credits) VALUES (?,?,?,?)");
    $stmt->bind_param('sssi', $u, $hash, $role, $credits);
    if (!$stmt->execute()) fail('No se pudo crear (¿duplicado?)');

    out(['ok' => true]);
}

case 'operator_update': {
    need_admin();
    $id = (int)($_POST['id'] ?? 0);
    $u  = trim($_POST['username'] ?? '');
    $p  = $_POST['password'] ?? '';
    $credits = max(0, (int)($_POST['credits'] ?? 0));

    if ($id <= 0 || !$u) fail('Datos inválidos');

    $stmt = db()->prepare("UPDATE operators SET username=?, credits=? WHERE id=?");
    $stmt->bind_param('sii', $u, $credits, $id);
    if (!$stmt->execute()) fail('No se pudo actualizar');

    if (!empty($p)) {
        if (strlen($p) < 6) fail('Password mínimo 6 caracteres');
        $hash = password_hash($p, PASSWORD_DEFAULT);
        $s2 = db()->prepare("UPDATE operators SET password=? WHERE id=?");
        $s2->bind_param('si', $hash, $id);
        $s2->execute();
    }
    out(['ok' => true]);
}

case 'operator_credits': {
    need_admin();
    $id = (int)($_POST['id'] ?? 0);
    $c  = (int)($_POST['credits'] ?? 0);
    if ($id <= 0 || $c === 0) fail('Datos inválidos');

    $stmt = db()->prepare("UPDATE operators SET credits=GREATEST(0, credits+?) WHERE id=?");
    $stmt->bind_param('ii', $c, $id);
    $stmt->execute();
    out(['ok' => true]);
}

case 'operator_delete': {
    need_admin();
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) fail('ID inválido');
    if ($id === $UID) fail('No puedes eliminar tu propia cuenta');

    $stmt = db()->prepare("SELECT role FROM operators WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $t = $stmt->get_result()->fetch_assoc();
    if (!$t) fail('No existe', 404);

    if ($t['role'] === 'admin') {
        $n = (int)db()->query("SELECT COUNT(*) c FROM operators WHERE role='admin'")->fetch_assoc()['c'];
        if ($n <= 1) fail('No puedes eliminar el último admin');
    }

    /* borrar sus cuentas también */
    $stmt = db()->prepare("DELETE FROM accounts WHERE owner_id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $deleted = $stmt->affected_rows;

    $stmt = db()->prepare("DELETE FROM operators WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();

    if ($deleted > 0) Accounts::publish();

    out(['ok' => true, 'deleted_accounts' => $deleted]);
}

default:
    fail('Acción desconocida', 404);
}
