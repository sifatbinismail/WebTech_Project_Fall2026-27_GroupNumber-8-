console.log("ReceptionistAjax.js Connected");

const API = "../Controller/ReceptionistController.php";
let roomTypes = [];      
let rooms = [];          
let reservations = [];   
let actionLog = [];     
let editResId = 0;

document.addEventListener("DOMContentLoaded", function ()
{
    document.getElementById("SearchRes").value = "";
    document.getElementById("FilterRes").value = "All";
    document.getElementById("FilterDesk").value = "All";
    loadData();
});

function handleResponse(res) {
    if (res.status == 403) {                 
        window.location.href = "ReceptionistLogin.php";
        throw new Error("Session ended");
    }
    return res.json();
}

function apiPost(action, data) {
    let body = new URLSearchParams(data);
    body.append("action", action);
    return fetch(API, { method: "POST", headers: { "X-CSRF-Token": CSRF_TOKEN }, body: body }).then(handleResponse);
}

function loadData() {
    return fetch(API + "?action=list").then(handleResponse).then(function (data) {
        if (!data.ok) {
            return;
        }
        rooms = data.rooms;
        reservations = data.reservations;
        actionLog = data.log;
        buildRoomTypes();
        loadTypeOptions();
        refreshAll();
    });
}

function buildRoomTypes() {
    roomTypes = [];
    for (let i = 0; i < rooms.length; i++) {
        let found = false;
        for (let j = 0; j < roomTypes.length; j++) {
            if (roomTypes[j] == rooms[i].type) {
                found = true;
            }
        }
        if (!found) {
            roomTypes.push(rooms[i].type);
        }
    }
}

function refreshAll() {
    loadRoomOptions();
    showReservationSummary();
    showReservations();
    showCheckSummary();
    showDesk();
    showLog();
}

function showSection(name) {
    document.getElementById("reservationSection").style.display = "none";
    document.getElementById("checkSection").style.display = "none";
    document.getElementById("menuReservations").className = "";
    document.getElementById("menuCheck").className = "";
    if (name == "check") {
        document.getElementById("checkSection").style.display = "block";
        document.getElementById("menuCheck").className = "active";
    } else {
        document.getElementById("reservationSection").style.display = "block";
        document.getElementById("menuReservations").className = "active";
    }
    return false;
}

function formatDate(d) {
    let month = d.getMonth() + 1;
    let day = d.getDate();
    if (month < 10) {
        month = "0" + month;
    }
    if (day < 10) {
        day = "0" + day;
    }
    return d.getFullYear() + "-" + month + "-" + day;
}

function dayFromToday(n) {
    let d = new Date();
    d.setDate(d.getDate() + n);
    return formatDate(d);
}

function today() {
    return dayFromToday(0);
}

function nightsBetween(inDate, outDate) {
    let a = inDate.split("-");
    let b = outDate.split("-");
    let d1 = new Date(a[0], a[1] - 1, a[2]);
    let d2 = new Date(b[0], b[1] - 1, b[2]);
    return Math.round((d2 - d1) / 86400000);
}

function money(n) {
    n = Number(n);
    return (n % 1 === 0) ? String(n) : n.toFixed(2);
}

function findRoom(number) {
    for (let i = 0; i < rooms.length; i++) {
        if (rooms[i].number == number) {
            return rooms[i];
        }
    }
    return null;
}

function getRoomType(number) {
    let r = findRoom(number);
    return r ? r.type : "";
}

function getRoomPrice(number) {
    let r = findRoom(number);
    return r ? r.price : 0;
}

function getRate(r) {
    return (r.rate !== null) ? r.rate : getRoomPrice(r.room);
}

function getTotal(r) {
    if (r.total !== null) {
        return r.total;
    }
    return nightsBetween(r.checkIn, r.checkOut) * getRoomPrice(r.room);
}

function findReservationIndex(id) {
    for (let i = 0; i < reservations.length; i++) {
        if (reservations[i].id == id) {
            return i;
        }
    }
    return -1;
}

function findConflict(number, inDate, outDate, ignoreId) {
    for (let i = 0; i < reservations.length; i++) {
        let r = reservations[i];
        if (r.room == number && r.id != ignoreId && (r.status == "Reserved" || r.status == "Checked-in")) {
            if (inDate < r.checkOut && outDate > r.checkIn) {
                return i;
            }
        }
    }
    return -1;
}

function loadTypeOptions() {
    let select = document.getElementById("AvailType");
    let old = select.value;
    let text = "<option value='All'>All types</option>";
    for (let i = 0; i < roomTypes.length; i++) {
        text += "<option value='" + safeText(roomTypes[i]) + "'>" + safeText(roomTypes[i]) + "</option>";
    }
    select.innerHTML = text;
    select.value = (old == "") ? "All" : old;
}

function firstBookableRoom() {
    for (let i = 0; i < rooms.length; i++) {
        if (rooms[i].status != "Maintenance") {
            return rooms[i].number;
        }
    }
    return "";
}

function loadRoomOptions() {
    let select = document.getElementById("ResRoom");
    let old = select.value;
    let text = "";
    for (let i = 0; i < rooms.length; i++) {
        if (rooms[i].status != "Maintenance") {
            text += "<option value='" + safeText(rooms[i].number) + "'>" + safeText(rooms[i].number) + " (" + safeText(rooms[i].type) + ", $" + money(rooms[i].price) + "/night)</option>";
        }
    }
    select.innerHTML = text;
    if (old != "") {
        select.value = old;
    }
}

function validateStayDates(inId, outId, inErrorId, outErrorId) {
    let ok = true;
    let inDate = document.getElementById(inId).value;
    let outDate = document.getElementById(outId).value;
    clearError(inErrorId);
    clearError(outErrorId);
    if (inDate == "") {
        showError(inErrorId, "Select the check-in date");
        ok = false;
    } else if (inDate < today()) {
        showError(inErrorId, "Check-in date cannot be in the past");
        ok = false;
    }
    if (outDate == "") {
        showError(outErrorId, "Select the check-out date");
        ok = false;
    } else if (inDate != "" && outDate <= inDate) {
        showError(outErrorId, "Check-out must be after the check-in date");
        ok = false;
    } else if (inDate != "" && nightsBetween(inDate, outDate) > 30) {
        showError(outErrorId, "Maximum stay is 30 nights");
        ok = false;
    }
    return ok;
}

function checkAvailability() {
    let box = document.getElementById("AvailResult");
    box.className = "rec-avail";
    box.innerHTML = "";
    if (validateStayDates("AvailIn", "AvailOut", "AvailInError", "AvailOutError") == false) {
        return;
    }
    
    loadData().then(function () {
        let inDate = document.getElementById("AvailIn").value;
        let outDate = document.getElementById("AvailOut").value;
        let type = document.getElementById("AvailType").value;
        let nights = nightsBetween(inDate, outDate);
        let text = "";
        let count = 0;
        for (let i = 0; i < rooms.length; i++) {
            let r = rooms[i];
            if (r.status != "Maintenance" && (type == "All" || r.type == type)) {
                if (findConflict(r.number, inDate, outDate, 0) == -1) {
                    text += "Room " + safeText(r.number) + " - " + safeText(r.type) + " - $" + money(r.price) + " per night (total $" + money(r.price * nights) + ")<br>";
                    count++;
                }
            }
        }
        if (count == 0) {
            box.className = "rec-avail rec-busy";
            box.innerHTML = "No room is free from " + inDate + " to " + outDate + ".";
        } else {
            box.className = "rec-avail rec-free";
            box.innerHTML = "<b>" + count + " room(s) free for " + nights + " night(s) (" + inDate + " to " + outDate + "):</b><br>" + text;
        }
    });
}

function clearAvailability() {
    document.getElementById("AvailIn").value = "";
    document.getElementById("AvailOut").value = "";
    document.getElementById("AvailType").value = "All";
    clearError("AvailInError");
    clearError("AvailOutError");
    document.getElementById("AvailResult").className = "rec-avail";
    document.getElementById("AvailResult").innerHTML = "";
}

function showReservationSummary() {
    let reserved = 0;
    let checkedIn = 0;
    let cancelled = 0;
    for (let i = 0; i < reservations.length; i++) {
        switch (reservations[i].status) {
            case "Reserved":
                reserved++;
                break;
            case "Checked-in":
                checkedIn++;
                break;
            case "Cancelled":
                cancelled++;
                break;
        }
    }
    let text = "";
    text += "<div class='rec-stat'><b>" + reservations.length + "</b>Total Reservations</div>";
    text += "<div class='rec-stat'><b>" + reserved + "</b>Reserved</div>";
    text += "<div class='rec-stat'><b>" + checkedIn + "</b>Checked-in</div>";
    text += "<div class='rec-stat'><b>" + cancelled + "</b>Cancelled</div>";
    document.getElementById("reservationSummary").innerHTML = text;
}

function showReservations() {
    let search = document.getElementById("SearchRes").value.trim().toLowerCase();
    let filter = document.getElementById("FilterRes").value;
    let text = "<table class='datatable'>";
    text += "<tr><th>Guest</th><th>Phone</th><th>Room</th><th>Type</th><th>Check-in</th><th>Check-out</th><th>Nights</th><th>Total</th><th>Status</th><th>Action</th></tr>";
    let count = 0;
    for (let i = reservations.length - 1; i >= 0; i--) {
        let r = reservations[i];
        let show = true;
        if (filter != "All" && r.status != filter) {
            show = false;
        }
        if (search != "" && r.guest.toLowerCase().indexOf(search) == -1 && r.room.indexOf(search) == -1) {
            show = false;
        }
        if (show) {
            text += "<tr>";
            text += "<td>" + safeText(r.guest) + "</td>";
            text += "<td>" + safeText(r.phone) + "</td>";
            text += "<td>" + safeText(r.room) + "</td>";
            text += "<td>" + safeText(getRoomType(r.room)) + "</td>";
            text += "<td>" + r.checkIn + "</td>";
            text += "<td>" + r.checkOut + "</td>";
            text += "<td>" + nightsBetween(r.checkIn, r.checkOut) + "</td>";
            text += "<td>$" + money(getTotal(r)) + "</td>";
            text += "<td><span class='badge " + r.status + "'>" + r.status + "</span></td>";
            text += "<td>";
            if (r.status == "Reserved" || r.status == "Cancelled") {
                text += "<button onclick='editReservation(" + r.id + ")'>Edit</button>";
            }
            if (r.status == "Reserved") {
                text += "<button class='light' onclick='cancelReservation(" + r.id + ")'>Cancel</button>";
            }
            if (r.status == "Checked-out") {
                text += "<button onclick='viewInvoice(" + r.id + ")'>Invoice</button>";
            }
            text += "<button class='danger' onclick='deleteReservation(" + r.id + ")'>Delete</button>";
            text += "</td></tr>";
            count++;
        }
    }
    if (count == 0) {
        text += "<tr><td colspan='10'>No reservations found</td></tr>";
    }
    text += "</table>";
    document.getElementById("reservationTable").innerHTML = text;
}

function validateReservation() {
    let validName = validateName("ResGuest", "ResGuestError", "guest name");
    let validPhone = validatePhone("ResPhone", "ResPhoneError");
    let validDates = validateStayDates("ResIn", "ResOut", "ResInError", "ResOutError");
    let ok = validName && validPhone && validDates;
    let room = document.getElementById("ResRoom").value;
    let status = document.getElementById("ResStatus").value;
    clearError("ResRoomError");
    if (room == "") {
        showError("ResRoomError", "Select a room");
        ok = false;
    } else if (validDates && status == "Reserved") {
        let inDate = document.getElementById("ResIn").value;
        let outDate = document.getElementById("ResOut").value;
        let conflict = findConflict(room, inDate, outDate, editResId);
        if (conflict != -1) {
            let c = reservations[conflict];
            showError("ResRoomError", "Room " + room + " is already booked from " + c.checkIn + " to " + c.checkOut);
            ok = false;
        }
    }
    return ok;
}

function showServerErrors(res) {
    let map = { guest: "ResGuestError", phone: "ResPhoneError", room: "ResRoomError", checkIn: "ResInError", checkOut: "ResOutError" };
    let any = false;
    for (let key in res.errors) {
        if (map[key]) {
            showError(map[key], safeText(res.errors[key]));
            any = true;
        }
    }
    if (!any) {
        alert(res.message);
    }
}

function saveReservation() {
    document.getElementById("ResMsg").innerHTML = "";
    if (validateReservation() == false) {
        return;
    }
    let data = {
        id: editResId,
        guest: document.getElementById("ResGuest").value.trim(),
        phone: document.getElementById("ResPhone").value.trim(),
        room: document.getElementById("ResRoom").value,
        checkIn: document.getElementById("ResIn").value,
        checkOut: document.getElementById("ResOut").value,
        status: document.getElementById("ResStatus").value
    };
    apiPost("save", data).then(function (res) {
        if (res.ok) {
            clearReservationForm();
            loadData().then(function () {
                document.getElementById("ResMsg").innerHTML = safeText(res.message);
            });
        } else {
            showServerErrors(res);
            loadData();
        }
    });
}

function editReservation(id) {
    let index = findReservationIndex(id);
    let r = reservations[index];
    editResId = id;
    document.getElementById("ResGuest").value = r.guest;
    document.getElementById("ResPhone").value = r.phone;
    document.getElementById("ResRoom").value = r.room;
    document.getElementById("ResIn").value = r.checkIn;
    document.getElementById("ResOut").value = r.checkOut;
    document.getElementById("ResStatus").value = r.status;
    document.getElementById("ResMode").innerHTML = "Mode: Editing reservation of " + safeText(r.guest);
    clearError("ResGuestError");
    clearError("ResPhoneError");
    clearError("ResRoomError");
    clearError("ResInError");
    clearError("ResOutError");
    document.getElementById("ResMsg").innerHTML = "";
}

function cancelReservation(id) {
    let index = findReservationIndex(id);
    let name = reservations[index].guest;
    if (confirm("Cancel the reservation of " + name + "?") == false) {
        return;
    }
    apiPost("cancel", { id: id }).then(function (res) {
        if (res.ok && editResId == id) {
            clearReservationForm();
        }
        loadData().then(function () {
            if (res.ok) {
                document.getElementById("ResMsg").innerHTML = safeText(res.message);
            } else {
                alert(res.message);
            }
        });
    });
}

function deleteReservation(id) {
    let index = findReservationIndex(id);
    let name = reservations[index].guest;
    if (reservations[index].status == "Checked-in") {
        alert(name + " is checked in. Check the guest out before deleting.");
        return;
    }
    if (confirm("Delete the reservation of " + name + "?") == false) {
        return;
    }
    apiPost("delete", { id: id }).then(function (res) {
        if (res.ok && editResId == id) {
            clearReservationForm();
        }
        loadData().then(function () {
            if (res.ok) {
                document.getElementById("ResMsg").innerHTML = safeText(res.message);
            } else {
                alert(res.message);
            }
        });
    });
}

function clearReservationForm() {
    editResId = 0;
    document.getElementById("ResGuest").value = "";
    document.getElementById("ResPhone").value = "";
    document.getElementById("ResRoom").value = firstBookableRoom();
    document.getElementById("ResIn").value = "";
    document.getElementById("ResOut").value = "";
    document.getElementById("ResStatus").value = "Reserved";
    clearError("ResGuestError");
    clearError("ResPhoneError");
    clearError("ResRoomError");
    clearError("ResInError");
    clearError("ResOutError");
    document.getElementById("ResMsg").innerHTML = "";
    document.getElementById("ResMode").innerHTML = "Mode: Add new reservation";
}

function showCheckSummary() {
    let arriving = 0;
    let departing = 0;
    let inHouse = 0;
    let revenue = 0;
    for (let i = 0; i < reservations.length; i++) {
        let r = reservations[i];
        if (r.status == "Reserved" && r.checkIn == today()) {
            arriving++;
        }
        if (r.status == "Checked-in") {
            inHouse++;
            if (r.checkOut == today()) {
                departing++;
            }
        }
        if (r.status == "Checked-out") {
            revenue += getTotal(r);
        }
    }
    let text = "";
    text += "<div class='rec-stat'><b>" + arriving + "</b>Arriving Today</div>";
    text += "<div class='rec-stat'><b>" + departing + "</b>Leaving Today</div>";
    text += "<div class='rec-stat'><b>" + inHouse + "</b>Guests In Hotel</div>";
    text += "<div class='rec-stat'><b>$" + money(revenue) + "</b>Billed Revenue</div>";
    document.getElementById("checkSummary").innerHTML = text;
}

function showDesk() {
    let filter = document.getElementById("FilterDesk").value;
    let text = "<table class='datatable'>";
    text += "<tr><th>Guest</th><th>Room</th><th>Type</th><th>Check-in</th><th>Check-out</th><th>Status</th><th>Action</th></tr>";
    let count = 0;
    for (let i = 0; i < reservations.length; i++) {
        let r = reservations[i];
        if ((r.status == "Reserved" || r.status == "Checked-in") && (filter == "All" || r.status == filter)) {
            text += "<tr>";
            text += "<td>" + safeText(r.guest) + "</td>";
            text += "<td>" + safeText(r.room) + "</td>";
            text += "<td>" + safeText(getRoomType(r.room)) + "</td>";
            text += "<td>" + r.checkIn + "</td>";
            text += "<td>" + r.checkOut + "</td>";
            text += "<td><span class='badge " + r.status + "'>" + r.status + "</span></td>";
            text += "<td>";
            if (r.status == "Reserved") {
                text += "<button onclick='doCheckIn(" + r.id + ")'>Check-in</button>";
            } else {
                text += "<button class='danger' onclick='doCheckOut(" + r.id + ")'>Check-out</button>";
            }
            text += "</td></tr>";
            count++;
        }
    }
    if (count == 0) {
        text += "<tr><td colspan='7'>No guests waiting</td></tr>";
    }
    text += "</table>";
    document.getElementById("deskTable").innerHTML = text;
}

function doCheckIn(id) {
    document.getElementById("CheckMsg").innerHTML = "";
    apiPost("checkin", { id: id }).then(function (res) {
        loadData().then(function () {
            if (res.ok) {
                document.getElementById("CheckMsg").innerHTML = safeText(res.message);
            } else {
                alert(res.message);
            }
        });
    });
}

function doCheckOut(id) {
    let index = findReservationIndex(id);
    let r = reservations[index];
    if (confirm("Check out " + r.guest + " from room " + r.room + "?") == false) {
        return;
    }
    apiPost("checkout", { id: id }).then(function (res) {
        loadData().then(function () {
            if (res.ok) {
                showInvoice(findReservationIndex(id));
                document.getElementById("CheckMsg").innerHTML = safeText(res.message);
            } else {
                alert(res.message);
            }
        });
    });
}

function showInvoice(index) {
    let r = reservations[index];
    let type = getRoomType(r.room);
    let rate = getRate(r);
    let nights = nightsBetween(r.checkIn, r.checkOut);
    let text = "<h3>Invoice INV-" + (1000 + r.id) + "</h3>";
    text += "<table>";
    text += "<tr><td>Guest</td><td>" + safeText(r.guest) + "</td></tr>";
    text += "<tr><td>Phone</td><td>" + safeText(r.phone) + "</td></tr>";
    text += "<tr><td>Room</td><td>" + safeText(r.room) + " (" + safeText(type) + ")</td></tr>";
    text += "<tr><td>Check-in</td><td>" + r.checkIn + "</td></tr>";
    text += "<tr><td>Check-out</td><td>" + r.checkOut + "</td></tr>";
    text += "<tr><td>Nights</td><td>" + nights + "</td></tr>";
    text += "<tr><td>Rate per night</td><td>$" + money(rate) + "</td></tr>";
    text += "<tr class='rec-total'><td>Total Bill</td><td>$" + money(getTotal(r)) + "</td></tr>";
    text += "</table>";
    document.getElementById("invoiceBox").innerHTML = text;
}

function viewInvoice(id) {
    showInvoice(findReservationIndex(id));
    document.getElementById("CheckMsg").innerHTML = "";
    showSection("check");
}

function showLog() {
    let text = "";
    for (let i = 0; i < actionLog.length; i++) {
        text += "<p><b>" + actionLog[i].time + "</b> - " + safeText(actionLog[i].text) + "</p>";
    }
    if (text == "") {
        text = "<p>No check-in or check-out yet.</p>";
    }
    document.getElementById("logBox").innerHTML = text;
}