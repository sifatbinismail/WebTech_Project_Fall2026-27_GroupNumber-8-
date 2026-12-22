function checkEmailLive() {
    var email = document.getElementById("SuEmail").value.trim();
    var msgBox = document.getElementById("SuEmailAjax");

    if (email === "") {
        msgBox.innerHTML = "";
        return;
    }

    var xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function () {
        if (this.readyState === 4 && this.status === 200) {
            var res = this.responseText.trim();
            if (res === "TAKEN") {
                msgBox.innerHTML = "This email is already taken.";
                msgBox.style.color = "red";
            } else if (res === "AVAILABLE") {
                msgBox.innerHTML = "Email is available.";
                msgBox.style.color = "green";
            } else if (res === "INVALID") {
                msgBox.innerHTML = "Invalid email format.";
                msgBox.style.color = "red";
            } else {
                msgBox.innerHTML = "";
            }
        }
    };

    xhttp.open("POST", "../Controller/CheckEmailController.php", true);
    xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhttp.send("email=" + encodeURIComponent(email));
}