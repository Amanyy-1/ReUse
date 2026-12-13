/*jave script of login*/
document.addEventListener("DOMContentLoaded", function () {
  const loginForm = document.querySelector(".login-form");
  const emailInput = document.querySelector("#email");
  const passwordInput = document.querySelector("#password");
  const message = document.querySelector(".message");
  const togglePassword = document.querySelector("#togglePassword");

  loginForm.addEventListener("submit", function (event) {
    event.preventDefault();

    const email = emailInput.value.trim();
    const password = passwordInput.value.trim();

    message.textContent = "";
    message.style.color = "red";

    if (email === "" || password === "") {
      message.textContent = "Please fill in all fields";
      return;
    }

    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!emailPattern.test(email)) {
      message.textContent = "Please enter a valid email address";
      return;
    }

    if (password.length < 8) {
      message.textContent = "Password must be at least 8 characters";
      return;
    }

    message.style.color = "green";
    message.textContent = "Form validation successful!";

    loginForm.submit();
  });

  if (togglePassword) {
    togglePassword.addEventListener("click", function () {
      if (passwordInput.type === "password") {
        passwordInput.type = "text";
        togglePassword.textContent = "Hide";
      } else {
        passwordInput.type = "password";
        togglePassword.textContent = "Show";
      }
    });
  }
});


/* javescript of signup*/

/*const signupForm = document.querySelector(".signup-form");

if (signupForm) {
  signupForm.addEventListener("submit", function (event) {
    const name = document.getElementById("name").value.trim();
    const email = document.getElementById("email").value.trim();
    const phone = document.getElementById("phone").value.trim();
    const password = document.getElementById("password").value;
    const confirmPassword = document.getElementById("confirm-password").value;

    const namePattern = /^[a-zA-Z ]{3,}$/;
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const phonePattern = /^01[0125][0-9]{8}$/;

    if (!namePattern.test(name)) {
      event.preventDefault();
      alert("Please enter a valid name.");
      return;
    }

    if (!emailPattern.test(email)) {
      event.preventDefault();
      alert("Please enter a valid email address.");
      return;
    }

    if (!phonePattern.test(phone)) {
      event.preventDefault();
      alert("Please enter a valid Egyptian phone number.");
      return;
    }

    if (password.length < 8) {
      event.preventDefault();
      alert("Password must be at least 8 characters.");
      return;
    }

    if (password !== confirmPassword) {
      event.preventDefault();
      alert("Passwords do not match.");
      return;
    }

    alert("Form validation successful!");
  });
}*/


const signupForm = document.querySelector(".signup-form");

if (signupForm) {
  signupForm.addEventListener("submit", function (event) {
    const name = document.getElementById("name").value.trim();
    const email = document.getElementById("email").value.trim();
    const phone = document.getElementById("phone").value.trim();
    const password = document.getElementById("password").value;
    const confirmPassword = document.getElementById("confirm-password").value;

    const namePattern = /^[\p{L} ]{3,}$/u; // حروف عربي وإنجليزي ومسافات
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const phonePattern = /^01[0125][0-9]{8}$/;

    if (!namePattern.test(name)) {
      event.preventDefault();
      alert("Please enter a valid name.");
      return;
    }

    if (!emailPattern.test(email)) {
      event.preventDefault();
      alert("Please enter a valid email address.");
      return;
    }

    if (!phonePattern.test(phone)) {
      event.preventDefault();
      alert("Please enter a valid Egyptian phone number.");
      return;
    }

    if (password.length < 8) {
      event.preventDefault();
      alert("Password must be at least 8 characters.");
      return;
    }

    if (password !== confirmPassword) {
      event.preventDefault();
      alert("Passwords do not match.");
      return;
    }

    alert("Form validation successful!");
  });
}

