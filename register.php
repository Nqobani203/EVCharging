<?php include "db.php"; ?>
<!DOCTYPE html>
<html>

<head>
    <title>Register</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="EV.css">
</head>

<body>
    <div class="container">
        <h2>Register</h2>
        <form action="register_user.php" method="post">
            <label for="name">Name:</label>
            <input type="text" id="name" name="name" required>
            
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
            
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
            
            <input type="submit" value="Register">
        </form>
        <p class="prompt">Already have an account? <a href="login.php">Login here</a></p>
    </div>
</body>

</html>