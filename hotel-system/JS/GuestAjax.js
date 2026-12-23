// Page reload chara room book kora
function bookRoomAjax() {
    let room = document.getElementById("RoomId").value;
    let checkIn = document.getElementById("CheckIn").value;
    let checkOut = document.getElementById("CheckOut").value;
    let response = document.getElementById("bookMessage");
    let xhttp = new XMLHttpRequest();

    xhttp.onreadystatechange = function () {
        if (this.readyState == 4 && this.status == 200) {
            response.innerHTML = this.responseText;
            loadBookingsAjax(); // My Bookings table notun kore anbe
        }
    };

    xhttp.open("POST", "../Controller/GuestController.php", true);
    xhttp.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhttp.send("book=1&room_id=" + room + "&check_in=" + checkIn + "&check_out=" + checkOut);
}

// My Bookings table er row gulo ana
function loadBookingsAjax() {
    let response = document.getElementById("bookingTableBody");
    let xhttp = new XMLHttpRequest();

    xhttp.onreadystatechange = function () {
        if (this.readyState == 4 && this.status == 200) {
            response.innerHTML = this.responseText;
        }
    };

    xhttp.open("POST", "../Controller/GuestController.php", true);
    xhttp.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhttp.send("loadBookings=1");
}

// Page reload chara feedback pathano
function sendFeedbackAjax() {
    let text = document.getElementById("FeedbackText").value;
    let response = document.getElementById("feedbackMessage");
    let xhttp = new XMLHttpRequest();

    xhttp.onreadystatechange = function () {
        if (this.readyState == 4 && this.status == 200) {
            response.innerHTML = this.responseText;
        }
    };

    xhttp.open("POST", "../Controller/GuestController.php", true);
    xhttp.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhttp.send("send_feedback=1&feedback=" + encodeURIComponent(text));
}