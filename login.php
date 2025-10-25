<!DOCTYPE html>
<html>

<head>
    <title>Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="EV.css">
</head>

<body>
    <div class="container">
        <h2>Login</h2>
        <form action="login_user.php" method="post">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
            
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
            
            <input type="submit" value="Login">
        </form>
        <p class="prompt">Don't have an account? <a href="register.php">Register here</a></p>
    </div>
</body>

</html>