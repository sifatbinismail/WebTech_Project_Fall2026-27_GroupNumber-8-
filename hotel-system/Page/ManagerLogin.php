<?php
$pageRole = "manager";
$activeTab = "login";

include "../Controller/LoginController.php";
include "../Controller/SignupController.php";
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Login</title>
    <link rel="stylesheet" href="../Design/Style.css">
    <script src="../JS/CheckEmail.js"></script>
    <script>
        function switchTab(tab) {
            if (tab == "signup") {
                document.getElementById("loginForm").style.display = "none";
                document.getElementById("signupForm").style.display = "block";
                document.getElementById("tabLogin").className = "tab";
                document.getElementById("tabSignup").className = "tab on";
            } else {
                document.getElementById("loginForm").style.display = "block";
                document.getElementById("signupForm").style.display = "none";
                document.getElementById("tabLogin").className = "tab on";
                document.getElementById("tabSignup").className = "tab";
            }
        }
    </script>
</head>
<body>
<div class="authbox">

    <a class="backlink" href="../index.html">← Choose another user</a>

    <div class="authhead">
        <h1>Manager Portal</h1>
        <p>Login to your account or create a new one</p>
    </div>

    <div style="text-align:center; margin-bottom:14px;">
        <button type="button" class="tab <?php if ($activeTab == 'login') echo 'on'; ?>" id="tabLogin" onclick="switchTab('login')">Login</button>
        <button type="button" class="tab <?php if ($activeTab == 'signup') echo 'on'; ?>" id="tabSignup" onclick="switchTab('signup')">Sign Up</button>
    </div>

    <form class="card" id="loginForm" method="post" style="<?php if ($activeTab != 'login') echo 'display:none'; ?>" novalidate>
        <h2>Login</h2>
        <p class="sub">Enter your email and password.</p>
        <fieldset>
            <legend>Account Information</legend>
            <table class="formtable">
                <tr>
                    <td><label for="LoginEmail">Email:</label></td>
                    <td>
                        <input type="email" id="LoginEmail" name="login_email" value="<?php echo htmlspecialchars($loginEmail); ?>" placeholder="Enter your email">
                        <p class="error"><?php echo $loginEmailErr; ?></p>
                    </td>
                </tr>
                <tr>
                    <td><label for="LoginPassword">Password:</label></td>
                    <td>
                        <input type="password" id="LoginPassword" name="login_password" placeholder="Enter your password">
                        <p class="error"><?php echo $loginPassErr; ?></p>
                    </td>
                </tr>
                <tr>
                    <td></td>
                    <td>
                        <label style="font-weight:normal;">
                            <input type="checkbox" name="remember_me" value="1" <?php if ($rememberChecked) echo "checked"; ?>> Remember Me
                        </label>
                    </td>
                </tr>
            </table>
        </fieldset>
        <br>
        <?php if ($loginMessage != "") { ?>
            <div class="resultbox"><p class="<?php echo $loginMsgClass; ?>"><?php echo htmlspecialchars($loginMessage); ?></p></div>
        <?php } ?>
        <button type="submit" name="loginSubmit">Login</button>
        <button type="reset" class="light">Reset</button>
        <p class="hint">Test account: manager@hotel.com / manager123</p>
    </form>

    <form class="card" id="signupForm" method="post" style="<?php if ($activeTab != 'signup') echo 'display:none'; ?>" novalidate>
        <h2>Sign Up</h2>
        <p class="sub">Create a new <b>Manager</b> account.</p>
        <fieldset>
            <legend>Personal Information</legend>
            <table class="formtable">
                <tr>
                    <td><label for="SuFirst">First Name:</label></td>
                    <td>
                        <input type="text" id="SuFirst" name="first_name" value="<?php echo htmlspecialchars($suFirst); ?>" placeholder="Enter first name">
                        <p class="error"><?php echo $suFirstErr; ?></p>
                    </td>
                </tr>
                <tr>
                    <td><label for="SuLast">Last Name:</label></td>
                    <td>
                        <input type="text" id="SuLast" name="last_name" value="<?php echo htmlspecialchars($suLast); ?>" placeholder="Enter last name">
                        <p class="error"><?php echo $suLastErr; ?></p>
                    </td>
                </tr>
                <tr>
                    <td><label for="SuEmail">Email:</label></td>
                    <td>
                        <input type="email" id="SuEmail" name="email" value="<?php echo htmlspecialchars($suEmail); ?>" onkeyup="checkEmailLive()" onblur="checkEmailLive()" placeholder="Enter your email">
                        <p class="error" id="SuEmailAjax"><?php echo $suEmailErr; ?></p>
                    </td>
                </tr>
                <tr>
                    <td><label for="SuBirthday">Birthday:</label></td>
                    <td>
                        <input type="date" id="SuBirthday" name="birthday" value="<?php echo htmlspecialchars($suBirthday); ?>">
                        <p class="error"><?php echo $suBirthdayErr; ?></p>
                    </td>
                </tr>
                <tr>
                    <td><label for="SuPhone">Phone Number:</label></td>
                    <td>
                        <input type="text" id="SuPhone" name="phone" value="<?php echo htmlspecialchars($suPhone); ?>" placeholder="e.g. 01712345678">
                        <p class="error"><?php echo $suPhoneErr; ?></p>
                    </td>
                </tr>
                <tr>
                    <td><label for="SuPassword">Password:</label></td>
                    <td>
                        <input type="password" id="SuPassword" name="password" placeholder="8+ chars, upper, lower, number, @#$%">
                        <p class="error"><?php echo $suPassErr; ?></p>
                    </td>
                </tr>
                <tr>
                    <td><label for="SuConfirm">Retype Password:</label></td>
                    <td>
                        <input type="password" id="SuConfirm" name="confirm_password" placeholder="Type the password again">
                        <p class="error"><?php echo $suConfirmErr; ?></p>
                    </td>
                </tr>
            </table>
        </fieldset>
        <br>
        <?php if ($signupMessage != "") { ?>
            <div class="resultbox"><p class="<?php echo $signupMsgClass; ?>"><?php echo htmlspecialchars($signupMessage); ?></p></div>
        <?php } ?>
        <button type="submit" name="signupSubmit">Create Account</button>
        <button type="reset" class="light">Reset</button>
    </form>

</div>
</body>
</html>