const container = document.getElementById("container");
const registerBtn = document.getElementById("registerBtn");
const backBtn = document.getElementById("backBtn");

registerBtn.addEventListener("click", () => {
  container.classList.add("slide");
});

backBtn.addEventListener("click", () => {
  container.classList.remove("slide");
});
function togglePasswordVisibility() {
  var passwordField = document.getElementById("passwordField");
  var toggleIcon = document.querySelector(".toggle-password");
  if (passwordField.type === "password") {
    passwordField.type = "text";
    toggleIcon.textContent = "🔒"; // Change icon to a lock
  } else {
    passwordField.type = "password";
    toggleIcon.textContent = "👁️"; // Change icon back to an eye
  }
}