import { ValidationSchema } from "./schema";

function getValidationSchema(path) {
  return path
    .split(".")
    .reduce((schema, key) => schema?.[key], ValidationSchema);
}

export function CreateValidator(form) {
  let submitted = false;
  form.noValidate = true;
  
  const fields = {};
  const rules = {};
  const messages = {};

  const schemaPath = form.dataset.schema;
  let schema = {};
  if (schemaPath) {
    schema = getValidationSchema(schemaPath) ?? {};
  }

  for (const input of form.elements) {
    const name = input.name;

    if (!name) continue;

    const config = schema[name];

    if (!config) continue;

    const wrapper = input.closest(".form-field");

    let feedback = wrapper?.querySelector(".invalid-feedback");

    if (wrapper && !feedback) {
      feedback = document.createElement("div");
      feedback.className = "invalid-feedback";
      input.insertAdjacentElement("afterend", feedback);
    }

    fields[name] = {
      input,
      feedback,
    };

    rules[name] = config.rules ?? {};
    messages[name] = config.messages ?? {};
  }
  console.log({rules, messages});
  Object.keys(rules).forEach((name) => {
    const input = form.elements.namedItem(name);

    if (!input) return;

    fields[name] = {
      input,
      feedback: input
        .closest(".form-field")
        ?.querySelector(".invalid-feedback"),
    };
  });

  function getValues() {
    return Object.fromEntries(
      Object.keys(fields).map((name) => [name, fields[name].input.value]),
    );
  }

  function getMessage(field, rule, value) {
    const message = messages[field]?.[rule];

    if (!message) return `Invalid ${field}.`;

    return message.replace(/\{0\}/g, value);
  }

  function validateField(field, value, allValues = {}) {
    const fieldRules = rules[field] || {};
    const val = value ?? "";
    const stringValue = String(val).trim();

    let error = "";

    for (const [rule, ruleValue] of Object.entries(fieldRules)) {
      let valid = true;

      switch (rule) {
        case "required":
          valid = !ruleValue || stringValue !== "";
          break;

        case "minLength":
          valid = !stringValue || stringValue.length >= ruleValue;
          break;

        case "maxLength":
          valid = !stringValue || stringValue.length <= ruleValue;
          break;

        case "min":
          valid = !stringValue || Number(val) >= ruleValue;
          break;

        case "max":
          valid = !stringValue || Number(val) <= ruleValue;
          break;

        case "email":
          valid =
            !stringValue || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(stringValue);
          break;

        case "pattern": {
          const regex =
            ruleValue instanceof RegExp ? ruleValue : new RegExp(ruleValue);

          regex.lastIndex = 0;
          valid = !stringValue || regex.test(stringValue);
          break;
        }

        case "custom":
          valid = ruleValue(val, allValues) === true;
          break;
      }

      if (!valid) {
        error = getMessage(field, rule, ruleValue);
        break;
      }
    }

    const elements = fields[field];

    if (elements) {
      elements.input
        .closest(".form-field")
        ?.classList.toggle("is-invalid", !!error);

      elements.input.setAttribute("aria-invalid", String(!!error));

      if (elements.feedback) {
        elements.feedback.textContent = error;
      }
    }

    return !error;
  }

  function validate(values = getValues()) {
    submitted = true;

    let valid = true;

    Object.keys(fields).forEach((field) => {
      if (!validateField(field, values[field], values)) {
        valid = false;
      }
    });

    return valid;
  }

  function watch() {
    Object.keys(fields).forEach((field) => {
      fields[field].input.addEventListener("input", () => {
        if (!submitted) return;

        validateField(field, fields[field].input.value, getValues());
      });
    });
  }

  function clear() {
    submitted = false;

    Object.keys(fields).forEach((field) => {
      const elements = fields[field];

      elements.input.closest(".form-field")?.classList.remove("is-invalid");

      elements.input.removeAttribute("aria-invalid");

      if (elements.feedback) {
        elements.feedback.textContent = "";
      }
    });
  }

  return {
    validate,
    validateField,
    watch,
    clear,
  };
}
