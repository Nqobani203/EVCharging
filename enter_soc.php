<?php
include "db.php";

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $soc = intval($_POST['soc']);

    if ($soc < 0 || $soc > 100) {
        $error = "SOC must be between 0 and 100.";
    } else {
        // If table is empty, insert. Else, update.
        $check = $conn->query("SELECT * FROM global_soc");
        if ($check->num_rows == 0) {
            $stmt = $conn->prepare("INSERT INTO global_soc (soc) VALUES (?)");
            $stmt->bind_param("i", $soc);
        } else {
            $stmt = $conn->prepare("UPDATE global_soc SET soc = ? WHERE id = 1");
            $stmt->bind_param("i", $soc);
        }
        $stmt->execute();
        $success = "SOC updated successfully!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>SOC</title>
    <style>
        .soc-form {
            max-width: 400px;
            margin: 50px auto;
            padding: 30px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .soc-form h2 {
            color: #0a3d62;
            margin-bottom: 20px;
        }

        .soc-form input[type="number"],
        .soc-form input[type="submit"] {
            width: 100%;
            padding: 12px;
            font-size: 1rem;
            margin-bottom: 15px;
            border-radius: 8px;
            border: 1px solid #ccc;
        }

        .soc-form input[type="submit"] {
            background-color: #0a3d62;
            color: white;
            cursor: pointer;
        }

        .soc-form input[type="submit"]:hover {
            background-color: #3c6382;
        }

        .message {
            font-weight: bold;
            margin-top: 10px;
        }

        .success { color: green; }
        .error { color: red; }

        @media (max-width: 600px) {
            .soc-form {
                width: 90%;
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<div class="soc-form">
    <h2>Set Sate Of Charge(SOC)</h2>

    <?php if ($success): ?>
        <div class="message success"><?php echo $success; ?></div>
    <?php elseif ($error): ?>
        <div class="message error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="enter_soc.php">
        <input type="number" name="soc" placeholder="Enter SOC" min="0" max="100" required>
        <input type="submit" value="Update SOC">
    </form>
</div>

</body>
</html>
