(() => {
  const forms = document.querySelectorAll('.needs-validation');

  forms.forEach((form) => {
    form.addEventListener('submit', (event) => {
      let valid = true;

      form.querySelectorAll('input, select, textarea').forEach((field) => {
        if (field.type === 'hidden' || field.disabled) {
          return;
        }

        if (!field.checkValidity()) {
          valid = false;
          field.classList.add('is-invalid');
        } else {
          field.classList.remove('is-invalid');
        }
      });

      if (!valid) {
        event.preventDefault();
        event.stopPropagation();
      }

      form.classList.add('was-validated');
    });
  });

  document.querySelectorAll('input, select, textarea').forEach((field) => {
    field.addEventListener('input', () => {
      if (field.checkValidity()) {
        field.classList.remove('is-invalid');
      }
    });
  });
})();
