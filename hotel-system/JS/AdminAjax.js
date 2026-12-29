function showAccounts() {}
function showRooms() {}
function showTasks() {}

function filterRoomsAjax() {
    let search = document.getElementById("SearchRoom").value;
    let status = document.getElementById("FilterStatus").value;
    let response = document.getElementById("roomTableBody");
    let xhttp = new XMLHttpRequest();

    xhttp.onreadystatechange = function () {
        if (this.readyState == 4 && this.status == 200) {
            response.innerHTML = this.responseText;
        }
    };

    xhttp.open("POST", "../Controller/AdminController.php", true);
    xhttp.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhttp.send("filterRooms=1&search=" + encodeURIComponent(search) + "&status=" + encodeURIComponent(status));
}

function filterTasksAjax() {
    let status = document.getElementById("FilterTask").value;
    let response = document.getElementById("taskTableBody");
    let xhttp = new XMLHttpRequest();

    xhttp.onreadystatechange = function () {
        if (this.readyState == 4 && this.status == 200) {
            response.innerHTML = this.responseText;
        }
    };

    xhttp.open("POST", "../Controller/AdminController.php", true);
    xhttp.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhttp.send("filterTasks=1&status=" + encodeURIComponent(status));
}