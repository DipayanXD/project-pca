document.addEventListener("DOMContentLoaded", function () {
  // 1. Toast popup messages
  var toastBox = document.querySelector(".toast-region");
  window.showToast = function (message, type) {
    if (!toastBox) return;
    var box = document.createElement("div");
    box.className = "toast " + (type || "info");
    box.textContent = message;
    toastBox.appendChild(box);
    setTimeout(function () {
      box.remove();
    }, 3500);
  };

  // 2. Top-right user dropdown menu
  var menuBtn = document.getElementById("user-menu-button");
  var menu = document.getElementById("user-dropdown-menu");
  if (menuBtn && menu) {
    menuBtn.addEventListener("click", function (e) {
      e.stopPropagation();
      menu.classList.toggle("is-open");
    });
    document.addEventListener("click", function () {
      menu.classList.remove("is-open");
    });
  }

  // 3. Mobile sidebar toggle
  var mobileBtn = document.querySelector("[data-mobile-nav]");
  if (mobileBtn) {
    mobileBtn.addEventListener("click", function () {
      document.querySelector(".app-shell").classList.toggle("nav-open");
    });
  }

  // 4. Password strength meter on registration page
  var regPassword = document.getElementById("register-password");
  var meter = document.getElementById("password-strength-container");
  var label = document.getElementById("strength-label");
  if (regPassword && meter) {
    regPassword.addEventListener("input", function () {
      var val = regPassword.value;
      if (val === "") {
        meter.removeAttribute("data-score");
        if (label) {
          label.textContent = "";
          label.className = "strength-label";
        }
        return;
      }

      var score = 1;
      if (val.length >= 6) score = 2;
      if (val.length >= 8 && /[0-9]/.test(val)) score = 3;
      if (val.length >= 8 && /[A-Z]/.test(val) && /[0-9]/.test(val) && /[^A-Za-z0-9]/.test(val)) score = 4;

      meter.setAttribute("data-score", String(score));
      var names = ["", "Weak", "Fair", "Good", "Strong"];
      var classes = ["", "weak", "fair", "good", "strong"];
      if (label) {
        label.textContent = "· " + names[score];
        label.className = "strength-label " + classes[score];
      }
    });
  }

  // 5. Simple required-field error highlighting
  var forms = document.querySelectorAll("form[data-validate]");
  for (var i = 0; i < forms.length; i++) {
    forms[i].addEventListener("submit", function (event) {
      var inputs = this.querySelectorAll("[required]");
      var ok = true;
      for (var j = 0; j < inputs.length; j++) {
        var input = inputs[j];
        var field = input.closest(".field");
        var err = field ? field.querySelector(".error") : null;
        var msg = "";
        if (input.value.trim() === "") {
          msg = "This field is required.";
        } else if (input.type === "email" && input.value.indexOf("@") === -1) {
          msg = "Enter a valid email address.";
        }
        if (err) err.textContent = msg;
        if (msg !== "") ok = false;
      }
      if (!ok) {
        event.preventDefault();
      }
    });
  }
});
