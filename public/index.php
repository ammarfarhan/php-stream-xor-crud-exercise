<?php
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/crypto.php';
$config = require __DIR__ . '/../src/config.php';
$key = $config['xor_key'];

$action = $_GET['action'] ?? 'list';

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $enc_name = encrypt_for_db($name, $key);
    $enc_email = encrypt_for_db($email, $key);
    $enc_password = encrypt_for_db($password, $key);

    $stmt = $pdo->prepare('INSERT INTO users (name_enc, email_enc, password_enc) VALUES (?, ?, ?)');
    $stmt->execute([$enc_name, $enc_email, $enc_password]);

    header('Location: ?action=list');
    exit;
}

if ($action === 'delete') {
    $id = intval($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
    }
    header('Location: ?action=list');
    exit;
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';


    $enc_name = encrypt_for_db($name, $key);
    $enc_email = encrypt_for_db($email, $key);
    $enc_password = encrypt_for_db($password, $key);


    $stmt = $pdo->prepare('UPDATE users SET name_enc = ?, email_enc = ?, password_enc = ? WHERE id = ?');
    $stmt->execute([$enc_name, $enc_email, $enc_password, $id]);


    header('Location: ?action=list');
    exit;
}

// Fetch list
$rows = $pdo->query('SELECT id, name_enc, email_enc, password_enc FROM users ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
?>

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>PHP Stream XOR CRUD</title>
    <style>
        body{
            max-width:900px;
            margin:20px auto}
        table{
            width:100%;
            border-collapse:collapse
        }
        td,th{
            border:1px solid #ddd;
            padding:8px
        }
    </style>
</head>
<body>
    <h1>PHP Native - Stream XOR CRUD</h1>
    <h2>Create</h2>
    <form method="post" action="?action=create">
        <label>Name: <input name="name" required></label><br>
        <label>Email: <input name="email" required></label><br>
        <label>Password: <input name="password"></label><br>
        <button>Insert</button>
    </form>

    <h2>Records</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>Name (decrypted)</th>
            <th>Email (decrypted)</th>
            <th>Password (decrypted)</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($rows as $r):
            $id = $r['id'];
            $name = decrypt_from_db($r['name_enc'], $key);
            $email = decrypt_from_db($r['email_enc'], $key);
            $password = decrypt_from_db($r['password_enc'], $key);
        ?>
        <tr>
            <td><?=htmlspecialchars($id)?></td>
            <td><?=htmlspecialchars($name)?></td>
            <td><?=htmlspecialchars($email)?></td>
            <td><?=htmlspecialchars($password)?></td>
            <td>
                <form style="display:inline" method="post" action="?action=delete&id=<?=$id?>" onsubmit="return confirm('Delete?')">
                    <button type="submit" formaction="?action=delete&id=<?=$id?>">Delete</button>
                </form>
                <button onclick="showEdit(<?=$id?>,'<?=rawurlencode($name)?>','<?=rawurlencode($email)?>','<?=rawurlencode($password)?>')">Edit</button>
            </td>
        </tr>
        <?php endforeach; ?>
</table>

<div id="editModal" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.3);">
    <div style="background:#fff; margin:100px auto; padding:20px; width:300px; position:relative;">
        <form id="editForm" method="post" action="?action=update">
            <input type="hidden" name="id" id="edit_id">
            <label>Name: <input name="name" id="edit_name" required></label><br>
            <label>Email: <input name="email" id="edit_email" required></label><br>
            <label>Password: <input name="password" id="edit_password"></label><br>
            <button type="submit">Update</button>
            <button type="button" onclick="hideEdit()">Cancel</button>
        </form>
    </div>
</div>

<script>
function showEdit(id, name, email, password) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = decodeURIComponent(name);
    document.getElementById('edit_email').value = decodeURIComponent(email);
    document.getElementById('edit_password').value = decodeURIComponent(password);
    document.getElementById('editModal').style.display = 'block';
}
function hideEdit() {
    document.getElementById('editModal').style.display = 'none';
}
</script>
</body>
</html>