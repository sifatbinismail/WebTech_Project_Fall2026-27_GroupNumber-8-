// Sidebar button click korle section change hoy
function showSection(sectionId, buttonId) {
  document.getElementById("bookSection").style.display = "none";
  document.getElementById("bookingsSection").style.display = "none";
  document.getElementById("feedbackSection").style.display = "none";

  // jeta click korsi sheta show korbe
  document.getElementById(sectionId).style.display = "block";

  document.getElementById("btn1").className = "";
  document.getElementById("btn2").className = "";
  document.getElementById("btn3").className = "";
  document.getElementById(buttonId).className = "active";
}