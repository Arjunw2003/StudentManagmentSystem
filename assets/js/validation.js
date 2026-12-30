document.addEventListener("DOMContentLoaded", function () {
  const forms = document.querySelectorAll(".validation-form");

  forms.forEach(function (form) {
    form.addEventListener("submit", function (event) {
      let errors = [];

      const getValue = function (fieldName) {
        const field = form.querySelector(`[name="${fieldName}"]`);
        return field ? field.value.trim() : null;
      };

      // Name validation
      const name = getValue("name");

      if (name !== null && name === "") {
        errors.push("Name is required.");
      } else if (name !== null && !/^[\p{L}\p{M} .'-]{2,100}$/u.test(name)) {
        errors.push("Enter a valid name.");
      }

      // First Name validation
      const firstName = getValue("first_name");

      if (firstName !== null && firstName === "") {
        errors.push("First name is required.");
      } else if (
        firstName !== null &&
        !/^[\p{L}\p{M} .'-]{2,100}$/u.test(firstName)
      ) {
        errors.push("Enter a valid first name.");
      }

      // Last Name validation
      const lastName = getValue("last_name");

      if (lastName !== null && lastName === "") {
        errors.push("Last name is required.");
      } else if (
        lastName !== null &&
        !/^[\p{L}\p{M} .'-]{2,100}$/u.test(lastName)
      ) {
        errors.push("Enter a valid last name.");
      }

      // Email validation
      const email = getValue("email");

      if (email !== null && email === "") {
        errors.push("Email is required.");
      } else if (email !== null && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        errors.push("Enter a valid email address.");
      }

      // Password validation
      const password = getValue("password");

      if (password !== null && password.length > 0 && password.length < 8) {
        errors.push("Password must contain at least 8 characters.");
      }

      // Phone validation
      const phone = getValue("phone");

      if (phone !== null && phone !== "") {
        if (!/^(?:\+91[- ]?)?[0-9]{10}$/.test(phone)) {
          errors.push("Enter a valid 10-digit phone number.");
        }
      }

      // Course validation
      const course = getValue("course_id");

      if (course !== null && course === "") {
        errors.push("Please select a course.");
      }

      // Role validation
      const role = getValue("role_id");

      if (role !== null && role === "") {
        errors.push("Please select a role.");
      }

      // Status validation
      const status = getValue("status");

      if (status !== null && !["Active", "Inactive"].includes(status)) {
        errors.push("Please select a valid status.");
      }

      // Gender validation
      const gender = getValue("gender");

      if (
        gender !== null &&
        gender !== "" &&
        !["Male", "Female", "Other"].includes(gender)
      ) {
        errors.push("Please select a valid gender.");
      }

      // Date of Birth validation
      const dob = getValue("dob");

      if (dob !== null && dob !== "") {
        const selectedDate = new Date(dob + "T00:00:00");
        const today = new Date();
        today.setHours(0, 0, 0, 0);

        if (isNaN(selectedDate.getTime()) || selectedDate > today) {
          errors.push("Date of birth cannot be in the future.");
        }
      }

      // Stop form submission when errors exist
      if (errors.length > 0) {
        event.preventDefault();

        alert(errors.join("\n"));
      }
    });
  });
});
